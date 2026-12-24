<?php

use GraphQLRelay\Relay;
use WPGraphQL\Model\Term;

/**
 * Cache keys for taxonomies registered as a GraphQL interface or union.
 *
 * Smart Cache purges `list:` plus the taxonomy's graphql_single_name when a term
 * is created, and the term's node key when it is edited, so queries that can
 * return these terms need to carry both.
 */
class QueryAnalyzerAbstractTaxonomyTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public function _setUp(): void {
		parent::_setUp();

		register_taxonomy(
			'qa_genre',
			[ 'post' ],
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'QaGenre',
				'graphql_plural_name'  => 'QaGenres',
				'graphql_kind'         => 'interface',
				'graphql_resolve_type' => static function () {
					return \WPGraphQL::get_type_registry()->get_type( 'QaFictionGenre' );
				},
			]
		);

		register_taxonomy(
			'qa_region',
			[ 'post' ],
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'QaRegion',
				'graphql_plural_name'  => 'QaRegions',
				'graphql_kind'         => 'union',
				'graphql_union_types'  => [ 'QaCityRegion' ],
				'graphql_resolve_type' => static function () {
					return \WPGraphQL::get_type_registry()->get_type( 'QaCityRegion' );
				},
			]
		);

		add_action( 'graphql_register_types', [ $this, 'register_types' ] );

		$this->clearSchema();
	}

	public function _tearDown(): void {
		remove_action( 'graphql_register_types', [ $this, 'register_types' ] );
		unregister_taxonomy( 'qa_genre' );
		unregister_taxonomy( 'qa_region' );

		$this->clearSchema();

		parent::_tearDown();
	}

	/**
	 * The object types are only reachable through graphql_resolve_type, so on a
	 * normal request they aren't part of the schema.
	 */
	public function register_types(): void {
		register_graphql_object_type(
			'QaFictionGenre',
			[
				'interfaces' => [ 'QaGenre' ],
				'fields'     => [
					'shelf' => [ 'type' => 'String' ],
				],
			]
		);

		register_graphql_object_type(
			'QaCityRegion',
			[
				'interfaces' => [ 'Node', 'TermNode', 'DatabaseIdentifier' ],
				'model'      => Term::class,
				'fields'     => [
					'population' => [ 'type' => 'Int' ],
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

	/**
	 * Regression test for #4785: a list of an interface taxonomy's terms is tagged
	 * with the key Smart Cache purges when a term is created.
	 */
	public function testInterfaceTaxonomyConnectionIsTaggedWithItsListKey(): void {
		$analyzer = $this->analyze( '{ qaGenres { nodes { name } } }' );

		$this->assertContains( 'list:qagenre', $analyzer->get_list_types() );
	}

	/**
	 * The terms of an interface taxonomy are recorded, so editing one purges the list.
	 */
	public function testInterfaceTaxonomyConnectionRecordsItsTerms(): void {
		$term_id = self::factory()->term->create( [ 'taxonomy' => 'qa_genre' ] );

		$analyzer = $this->analyze( '{ qaGenres { nodes { name } } }' );

		$this->assertContains( Term::class, $analyzer->get_query_models() );
		$this->assertContains( Relay::toGlobalId( 'term', (string) $term_id ), $analyzer->get_runtime_nodes() );
	}

	/**
	 * Regression test for #4785: the same for a union taxonomy.
	 */
	public function testUnionTaxonomyConnectionIsTaggedWithItsListKeyAndRecordsItsTerms(): void {
		$term_id = self::factory()->term->create( [ 'taxonomy' => 'qa_region' ] );

		$analyzer = $this->analyze( '{ qaRegions { nodes { __typename } } }' );

		$this->assertContains( 'list:qaregion', $analyzer->get_list_types() );
		$this->assertContains( Relay::toGlobalId( 'term', (string) $term_id ), $analyzer->get_runtime_nodes() );
	}

	/**
	 * Regression test for #4785: `terms` can return terms of any taxonomy, so it carries
	 * the list keys of interface and union taxonomies too.
	 */
	public function testTermsIsTaggedWithInterfaceAndUnionTaxonomyListKeys(): void {
		$list_types = $this->analyze( '{ terms { nodes { id } } }' )->get_list_types();

		$this->assertContains( 'list:qagenre', $list_types );
		$this->assertContains( 'list:qaregion', $list_types );
		$this->assertContains( 'list:category', $list_types );
	}

	/**
	 * Concrete types that are in the schema keep their own list keys.
	 */
	public function testConcreteTypesInTheSchemaKeepTheirListKeys(): void {
		// Referencing a concrete type from another field puts it in the schema.
		register_graphql_field(
			'RootQuery',
			'qaFeaturedGenre',
			[
				'type'    => 'QaFictionGenre',
				'resolve' => static function () {
					return null;
				},
			]
		);

		$list_types = $this->analyze( '{ qaGenres { nodes { name } } }' )->get_list_types();

		$this->assertContains( 'list:qagenre', $list_types );
		$this->assertContains( 'list:qafictiongenre', $list_types );
	}

	/**
	 * A list of posts is not tagged with a taxonomy's list key.
	 */
	public function testContentNodesIsNotTaggedWithTaxonomyListKeys(): void {
		$list_types = $this->analyze( '{ contentNodes { nodes { id } } }' )->get_list_types();

		$this->assertNotContains( 'list:qagenre', $list_types );
		$this->assertNotContains( 'list:qaregion', $list_types );
	}
}
