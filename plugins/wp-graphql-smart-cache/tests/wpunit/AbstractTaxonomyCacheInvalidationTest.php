<?php

namespace WPGraphQL\SmartCache;

use WPGraphQL\SmartCache\Cache\Collection;

/**
 * Cached responses for taxonomies registered as a GraphQL interface or union
 * are purged when a term is created or edited.
 */
class AbstractTaxonomyCacheInvalidationTest extends \Codeception\TestCase\WPTestCase {

	/**
	 * @var Collection
	 */
	private $collection;

	public function setUp(): void {
		parent::setUp();

		add_filter( 'wpgraphql_cache_enable_cache_maps', '__return_true' );
		add_option( 'graphql_cache_section', [ 'cache_toggle' => 'on' ] );

		register_taxonomy(
			'sc_genre',
			[ 'post' ],
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'ScGenre',
				'graphql_plural_name'  => 'ScGenres',
				'graphql_kind'         => 'interface',
				'graphql_resolve_type' => static function () {
					return \WPGraphQL::get_type_registry()->get_type( 'ScFictionGenre' );
				},
			]
		);

		register_taxonomy(
			'sc_region',
			[ 'post' ],
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'ScRegion',
				'graphql_plural_name'  => 'ScRegions',
				'graphql_kind'         => 'union',
				'graphql_union_types'  => [ 'ScCityRegion' ],
				'graphql_resolve_type' => static function () {
					return \WPGraphQL::get_type_registry()->get_type( 'ScCityRegion' );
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
		unregister_taxonomy( 'sc_genre' );
		unregister_taxonomy( 'sc_region' );
		delete_option( 'graphql_cache_section' );

		\WPGraphQL::clear_schema();

		parent::tearDown();
	}

	public function register_types(): void {
		register_graphql_object_type(
			'ScFictionGenre',
			[
				'interfaces' => [ 'ScGenre' ],
				'fields'     => [
					'shelf' => [ 'type' => 'String' ],
				],
			]
		);

		register_graphql_object_type(
			'ScCityRegion',
			[
				'interfaces' => [ 'Node', 'TermNode', 'DatabaseIdentifier' ],
				'model'      => \WPGraphQL\Model\Term::class,
				'fields'     => [
					'population' => [ 'type' => 'Int' ],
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

	/**
	 * Regression test for #4785: creating a term of an interface taxonomy purges
	 * cached lists that can return it.
	 */
	public function testCreatingAnInterfaceTaxonomyTermPurgesItsCachedLists(): void {
		$genres = $this->cache_query( '{ scGenres { nodes { name } } }' );
		$terms  = $this->cache_query( '{ terms(where: { taxonomies: [ SCGENRE ] }) { nodes { id } } }' );

		self::factory()->term->create( [ 'taxonomy' => 'sc_genre' ] );

		$this->assertEmpty( $this->collection->get( $genres ) );
		$this->assertEmpty( $this->collection->get( $terms ) );
	}

	/**
	 * Editing a term of an interface taxonomy purges a cached list that returned it.
	 */
	public function testEditingAnInterfaceTaxonomyTermPurgesItsCachedList(): void {
		$term_id = self::factory()->term->create( [ 'taxonomy' => 'sc_genre' ] );

		$genres = $this->cache_query( '{ scGenres { nodes { name } } }' );

		wp_update_term( $term_id, 'sc_genre', [ 'name' => 'Updated genre' ] );

		$this->assertEmpty( $this->collection->get( $genres ) );
	}

	/**
	 * Regression test for #4785: creating a term of a union taxonomy purges cached
	 * lists that can return it.
	 */
	public function testCreatingAUnionTaxonomyTermPurgesItsCachedLists(): void {
		$regions = $this->cache_query( '{ scRegions { nodes { __typename } } }' );
		$terms   = $this->cache_query( '{ terms(where: { taxonomies: [ SCREGION ] }) { nodes { id } } }' );

		self::factory()->term->create( [ 'taxonomy' => 'sc_region' ] );

		$this->assertEmpty( $this->collection->get( $regions ) );
		$this->assertEmpty( $this->collection->get( $terms ) );
	}

	/**
	 * Creating a category leaves a cached interface taxonomy list alone.
	 */
	public function testCreatingACategoryDoesNotPurgeAnInterfaceTaxonomyList(): void {
		$genres = $this->cache_query( '{ scGenres { nodes { name } } }' );

		self::factory()->category->create();

		$this->assertNotEmpty( $this->collection->get( $genres ) );
	}
}
