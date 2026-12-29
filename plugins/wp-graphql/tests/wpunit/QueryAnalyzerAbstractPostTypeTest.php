<?php

use GraphQLRelay\Relay;
use WPGraphQL\Model\Post;

/**
 * Cache keys for post types registered as a GraphQL interface or union.
 *
 * Smart Cache purges `list:` plus the post type's graphql_single_name when an
 * entry is published, and the entry's node key when it is edited, so queries
 * that can return these entries need to carry both.
 */
class QueryAnalyzerAbstractPostTypeTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public function _setUp(): void {
		parent::_setUp();

		register_post_type(
			'qa_event',
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'QaEvent',
				'graphql_plural_name'  => 'QaEvents',
				'graphql_kind'         => 'interface',
				'graphql_resolve_type' => static function ( $post ) {
					$type = 'virtual' === get_post_meta( $post->databaseId, 'format', true ) ? 'QaVirtualEvent' : 'QaInPersonEvent';

					return \WPGraphQL::get_type_registry()->get_type( $type );
				},
			]
		);

		register_post_type(
			'qa_listing',
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'QaListing',
				'graphql_plural_name'  => 'QaListings',
				'graphql_kind'         => 'union',
				'graphql_union_types'  => [ 'QaRentalListing' ],
				'graphql_resolve_type' => static function () {
					return \WPGraphQL::get_type_registry()->get_type( 'QaRentalListing' );
				},
			]
		);

		add_action( 'graphql_register_types', [ $this, 'register_types' ] );

		$this->clearSchema();
	}

	public function _tearDown(): void {
		remove_action( 'graphql_register_types', [ $this, 'register_types' ] );
		unregister_post_type( 'qa_event' );
		unregister_post_type( 'qa_listing' );

		$this->clearSchema();

		parent::_tearDown();
	}

	/**
	 * The object types are only reachable through graphql_resolve_type, so on a
	 * normal request they aren't part of the schema.
	 */
	public function register_types(): void {
		register_graphql_object_type(
			'QaInPersonEvent',
			[
				'interfaces' => [ 'QaEvent' ],
				'fields'     => [
					'venue' => [ 'type' => 'String' ],
				],
			]
		);

		register_graphql_object_type(
			'QaVirtualEvent',
			[
				'interfaces' => [ 'QaEvent' ],
				'fields'     => [
					'streamUrl' => [ 'type' => 'String' ],
				],
			]
		);

		register_graphql_object_type(
			'QaRentalListing',
			[
				'interfaces' => [ 'Node', 'ContentNode', 'DatabaseIdentifier' ],
				'model'      => Post::class,
				'fields'     => [
					'rent' => [ 'type' => 'Int' ],
				],
			]
		);
	}

	/**
	 * Executes a query and returns its query analyzer.
	 *
	 * @param string $query The query to execute.
	 */
	private function analyze( string $query ): \WPGraphQL\Utils\QueryAnalyzer {
		$request = $this->graphql( [ 'query' => $query ], true );
		$actual  = $request->execute();

		$this->assertArrayNotHasKey( 'errors', $actual );

		return $request->get_query_analyzer();
	}

	public function testInterfacePostTypeConnectionIsTaggedWithItsListKey(): void {
		$analyzer = $this->analyze( '{ qaEvents { nodes { title } } }' );

		$this->assertContains( 'list:qaevent', $analyzer->get_list_types() );
	}

	public function testInterfacePostTypeConnectionRecordsItsEntries(): void {
		$event_id = self::factory()->post->create(
			[
				'post_type'   => 'qa_event',
				'post_status' => 'publish',
			]
		);

		$analyzer = $this->analyze( '{ qaEvents { nodes { title } } }' );

		$this->assertContains( Post::class, $analyzer->get_query_models() );
		$this->assertContains( Relay::toGlobalId( 'post', (string) $event_id ), $analyzer->get_runtime_nodes() );
	}

	public function testUnionPostTypeConnectionIsTaggedWithItsListKeyAndRecordsItsEntries(): void {
		$listing_id = self::factory()->post->create(
			[
				'post_type'   => 'qa_listing',
				'post_status' => 'publish',
			]
		);

		$analyzer = $this->analyze( '{ qaListings { nodes { __typename } } }' );

		$this->assertContains( 'list:qalisting', $analyzer->get_list_types() );
		$this->assertContains( Relay::toGlobalId( 'post', (string) $listing_id ), $analyzer->get_runtime_nodes() );
	}

	public function testContentNodesIsTaggedWithInterfaceAndUnionPostTypeListKeys(): void {
		$analyzer   = $this->analyze( '{ contentNodes { nodes { id } } }' );
		$list_types = $analyzer->get_list_types();

		$this->assertContains( 'list:qaevent', $list_types );
		$this->assertContains( 'list:qalisting', $list_types );
		$this->assertContains( 'list:post', $list_types );
	}

	public function testConcreteTypesInTheSchemaKeepTheirListKeys(): void {
		// Referencing a concrete type from another field puts it in the schema, the
		// way WooCommerce's product types are.
		register_graphql_field(
			'RootQuery',
			'qaFeaturedEvent',
			[
				'type'    => 'QaInPersonEvent',
				'resolve' => static function () {
					return null;
				},
			]
		);

		$list_types = $this->analyze( '{ qaEvents { nodes { title } } }' )->get_list_types();

		$this->assertContains( 'list:qaevent', $list_types );
		$this->assertContains( 'list:qainpersonevent', $list_types );
	}

	public function testInterfaceWithoutAPostTypeIsNotTaggedWithItsOwnName(): void {
		register_graphql_interface_type(
			'QaShape',
			[
				'fields'      => [
					'sides' => [ 'type' => 'Int' ],
				],
				'resolveType' => static function (): string {
					return 'QaSquare';
				},
			]
		);

		register_graphql_object_type(
			'QaSquare',
			[
				'interfaces' => [ 'QaShape' ],
				'fields'     => [
					'sides' => [ 'type' => 'Int' ],
				],
			]
		);

		register_graphql_field(
			'RootQuery',
			'qaShapes',
			[
				'type'    => [ 'list_of' => 'QaShape' ],
				'resolve' => static function (): array {
					return [ [ 'sides' => 4 ] ];
				},
			]
		);

		$list_types = $this->analyze( '{ qaShapes { sides } }' )->get_list_types();

		$this->assertNotContains( 'list:qashape', $list_types );
	}
}
