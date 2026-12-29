<?php

namespace WPGraphQL\SmartCache;

use WPGraphQL\SmartCache\Cache\Collection;

/**
 * Cached responses for post types registered as a GraphQL interface or union
 * are purged when an entry is published or edited.
 */
class AbstractPostTypeCacheInvalidationTest extends \Codeception\TestCase\WPTestCase {

	/**
	 * @var Collection
	 */
	private $collection;

	public function setUp(): void {
		parent::setUp();

		add_filter( 'wpgraphql_cache_enable_cache_maps', '__return_true' );
		add_option( 'graphql_cache_section', [ 'cache_toggle' => 'on' ] );

		register_post_type(
			'sc_event',
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'ScEvent',
				'graphql_plural_name'  => 'ScEvents',
				'graphql_kind'         => 'interface',
				'graphql_resolve_type' => static function () {
					return \WPGraphQL::get_type_registry()->get_type( 'ScVirtualEvent' );
				},
			]
		);

		register_post_type(
			'sc_listing',
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'ScListing',
				'graphql_plural_name'  => 'ScListings',
				'graphql_kind'         => 'union',
				'graphql_union_types'  => [ 'ScRentalListing' ],
				'graphql_resolve_type' => static function () {
					return \WPGraphQL::get_type_registry()->get_type( 'ScRentalListing' );
				},
			]
		);

		add_action( 'graphql_register_types', [ $this, 'register_types' ] );

		\WPGraphQL::clear_schema();

		$this->collection = new Collection();
		$this->collection->purge_all();
	}

	public function tearDown(): void {
		remove_action( 'graphql_register_types', [ $this, 'register_types' ] );
		unregister_post_type( 'sc_event' );
		unregister_post_type( 'sc_listing' );
		delete_option( 'graphql_cache_section' );

		\WPGraphQL::clear_schema();

		parent::tearDown();
	}

	public function register_types(): void {
		register_graphql_object_type(
			'ScVirtualEvent',
			[
				'interfaces' => [ 'ScEvent' ],
				'fields'     => [
					'streamUrl' => [ 'type' => 'String' ],
				],
			]
		);

		register_graphql_object_type(
			'ScRentalListing',
			[
				'interfaces' => [ 'Node', 'ContentNode', 'DatabaseIdentifier' ],
				'model'      => \WPGraphQL\Model\Post::class,
				'fields'     => [
					'rent' => [ 'type' => 'Int' ],
				],
			]
		);
	}

	/**
	 * Executes a query so its response is cached, and returns its cache key.
	 *
	 * @param string $query The query to cache.
	 */
	private function cache_query( string $query ): string {
		$actual = graphql( [ 'query' => $query ] );
		$this->assertArrayNotHasKey( 'errors', $actual );

		$cache_key = $this->collection->build_key( null, $query );
		$this->assertNotEmpty( $this->collection->get( $cache_key ) );

		return $cache_key;
	}

	public function testPublishingAnInterfacePostTypeEntryPurgesItsCachedLists(): void {
		$events        = $this->cache_query( '{ scEvents { nodes { title } } }' );
		$content_nodes = $this->cache_query( '{ contentNodes(where: { contentTypes: [ SC_EVENT ] }) { nodes { id } } }' );

		self::factory()->post->create(
			[
				'post_type'   => 'sc_event',
				'post_status' => 'publish',
			]
		);

		$this->assertEmpty( $this->collection->get( $events ) );
		$this->assertEmpty( $this->collection->get( $content_nodes ) );
	}

	public function testEditingAnInterfacePostTypeEntryPurgesItsCachedList(): void {
		$event_id = self::factory()->post->create(
			[
				'post_type'   => 'sc_event',
				'post_status' => 'publish',
			]
		);

		$events = $this->cache_query( '{ scEvents { nodes { title } } }' );

		wp_update_post(
			[
				'ID'         => $event_id,
				'post_title' => 'Updated event',
			]
		);

		$this->assertEmpty( $this->collection->get( $events ) );
	}

	public function testPublishingAUnionPostTypeEntryPurgesItsCachedLists(): void {
		$listings      = $this->cache_query( '{ scListings { nodes { __typename } } }' );
		$content_nodes = $this->cache_query( '{ contentNodes(where: { contentTypes: [ SC_LISTING ] }) { nodes { id } } }' );

		self::factory()->post->create(
			[
				'post_type'   => 'sc_listing',
				'post_status' => 'publish',
			]
		);

		$this->assertEmpty( $this->collection->get( $listings ) );
		$this->assertEmpty( $this->collection->get( $content_nodes ) );
	}

	public function testEditingAUnionPostTypeEntryPurgesItsCachedList(): void {
		$listing_id = self::factory()->post->create(
			[
				'post_type'   => 'sc_listing',
				'post_status' => 'publish',
			]
		);

		$listings = $this->cache_query( '{ scListings { nodes { __typename } } }' );

		wp_update_post(
			[
				'ID'         => $listing_id,
				'post_title' => 'Updated listing',
			]
		);

		$this->assertEmpty( $this->collection->get( $listings ) );
	}

	public function testPublishingAPostDoesNotPurgeAnInterfacePostTypeList(): void {
		$events = $this->cache_query( '{ scEvents { nodes { title } } }' );

		self::factory()->post->create( [ 'post_status' => 'publish' ] );

		$this->assertNotEmpty( $this->collection->get( $events ) );
	}

	public function testEditingAnInterfacePostTypeEntryPurgesCachedContentNodes(): void {
		$event_id = self::factory()->post->create(
			[
				'post_type'   => 'sc_event',
				'post_status' => 'publish',
			]
		);

		$content_nodes = $this->cache_query( '{ contentNodes(where: { contentTypes: [ SC_EVENT ] }) { nodes { id } } }' );

		wp_update_post(
			[
				'ID'         => $event_id,
				'post_title' => 'Updated event',
			]
		);

		$this->assertEmpty( $this->collection->get( $content_nodes ) );
	}

	public function testPublishingPurgesListsWhenConcreteTypesAreInTheSchema(): void {
		// Referencing the concrete type from another field puts it in the schema,
		// the way WooCommerce's product types are.
		add_action(
			'graphql_register_types',
			static function (): void {
				register_graphql_field(
					'RootQuery',
					'scFeaturedEvent',
					[
						'type'    => 'ScVirtualEvent',
						'resolve' => static function () {
							return null;
						},
					]
				);
			}
		);
		\WPGraphQL::clear_schema();

		$events        = $this->cache_query( '{ scEvents { nodes { title } } }' );
		$content_nodes = $this->cache_query( '{ contentNodes(where: { contentTypes: [ SC_EVENT ] }) { nodes { id } } }' );

		$this->assertContains( $events, $this->collection->get( 'list:scvirtualevent' ) );

		self::factory()->post->create(
			[
				'post_type'   => 'sc_event',
				'post_status' => 'publish',
			]
		);

		$this->assertEmpty( $this->collection->get( $events ) );
		$this->assertEmpty( $this->collection->get( $content_nodes ) );
	}
}
