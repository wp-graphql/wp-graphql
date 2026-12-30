<?php

class CustomTaxonomyTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public function setUp(): void {
		parent::setUp();

		register_post_type(
			'test_custom_tax_cpt',
			[
				'show_in_graphql'     => true,
				'graphql_single_name' => 'bootstrapPost',
				'graphql_plural_name' => 'bootstrapPosts',
				'hierarchical'        => true,
				'taxonomies'          => [ 'test_custom_tax' ],
			]
		);
		register_taxonomy(
			'test_custom_tax',
			[ 'test_custom_tax_cpt' ],
			[
				'show_in_graphql'     => true,
				'graphql_single_name' => 'bootstrapTerm',
				'graphql_plural_name' => 'bootstrapTerms',
				'hierarchical'        => true,
			]
		);

		$this->clearSchema();
	}

	public function tearDown(): void {
		unregister_post_type( 'test_custom_tax_cpt' );
		unregister_taxonomy( 'test_custom_tax' );
		$this->clearSchema();

		parent::tearDown();
	}

	/**
	 * @throws \Exception
	 */
	public function testQueryCustomTaxomomy(): void {

		$id = $this->factory()->term->create(
			[
				'taxonomy' => 'test_custom_tax',
				'name'     => 'Honda',
			]
		);

		$query = '
		query GET_CUSTOM_TAX_TERMS {
			bootstrapTerms {
				nodes {
					bootstrapTermId
				}
				edges {
					node {
						bootstrapTermId
					}
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);

		$this->assertEquals( $id, $actual['data']['bootstrapTerms']['nodes'][0]['bootstrapTermId'] );
		$this->assertEquals( $id, $actual['data']['bootstrapTerms']['edges'][0]['node']['bootstrapTermId'] );
	}
	public function testQueryCustomTaxomomyChildren(): void {

		// Just create a post of the same cpt to expose issue #905
		$this->factory()->post->create(
			[
				'post_content' => 'Test post content',
				'post_excerpt' => 'Test excerpt',
				'post_status'  => 'publish',
				'post_title'   => 'Test Post QueryCustomTaxomomyChildren',
				'post_type'    => 'test_custom_tax_cpt',
			]
		);

		$parent_id = $this->factory()->term->create(
			[
				'taxonomy' => 'test_custom_tax',
				'name'     => 'parent',
			]
		);

		$child_id = $this->factory()->term->create(
			[
				'taxonomy' => 'test_custom_tax',
				'name'     => 'child',
				'parent'   => $parent_id,
			]
		);

		$query = '
		query TaxonomyChildren {
			bootstrapTerms(where:{parent:0}) {
				nodes {
			name
				children {
					nodes {
						name
					}
				}
				}
			}
			bootstrapPosts {
				nodes {
					title
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);

		$this->assertEquals( 'child', $actual['data']['bootstrapTerms']['nodes'][0]['children']['nodes'][0]['name'] );
	}

	public function testQueryCustomTaxonomyWithSameValueForGraphqlSingleNameAndGraphqlPluralName(): void {
		register_taxonomy(
			'aircraft',
			[ 'test_custom_tax_cpt' ],
			[
				'show_in_graphql'     => true,
				'graphql_single_name' => 'aircraft',
				'graphql_plural_name' => 'aircraft',
				'hierarchical'        => true,
			]
		);

		$term_id = $this->factory()->term->create(
			[
				'taxonomy' => 'aircraft',
				'name'     => 'Boeing 767',
			]
		);

		$query = '
		query GET_CUSTOM_TAX_TERMS( $id: ID! ) {
			aircraft( id: $id idType: DATABASE_ID ) {
				databaseId
			}
			allAircraft {
				nodes {
					databaseId
				}
				edges {
					node {
					databaseId
					}
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'id' => $term_id,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );

		$this->assertEquals( $term_id, $actual['data']['aircraft']['databaseId'] );
		$this->assertEquals( $term_id, $actual['data']['allAircraft']['nodes'][0]['databaseId'] );
		$this->assertEquals( $term_id, $actual['data']['allAircraft']['edges'][0]['node']['databaseId'] );

		unregister_taxonomy( 'aircraft' );
	}

	public function testRegisterTaxonomyWithoutRootField(): void {
		register_taxonomy(
			'non_root_field',
			[ 'test_custom_tax_cpt' ],
			[
				'show_in_graphql'             => true,
				'graphql_single_name'         => 'NonRoot',
				'graphql_plural_name'         => 'NonRoots',
				'graphql_register_root_field' => false,
			]
		);

		$query = '
		query GetType( $typeName: String! ){
			__type(name: $typeName) {
				name
				fields {
					name
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'typeName' => 'RootQuery',
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$names = wp_list_pluck( $actual['data']['__type']['fields'], 'name' );
		codecept_debug( [ 'names' => $names ] );

		// assert that other common fields are in the rootQuery
		$this->assertContains( 'terms', $names );
		$this->assertContains( 'category', $names );

		// assert that the connection field is there
		$this->assertContains( 'nonRoots', $names );

		// but the singular root field is not there
		$this->assertNotContains( 'nonRoot', $names );

		unregister_taxonomy( 'non_root_field' );
	}

	public function testRegisterTaxonomyWithoutRootConnection(): void {
		register_taxonomy(
			'non_root_connection',
			[ 'test_custom_tax_cpt' ],
			[
				'show_in_graphql'                  => true,
				'graphql_single_name'              => 'NonRoot',
				'graphql_plural_name'              => 'NonRoots',
				'graphql_register_root_connection' => false,
			]
		);

		$query = '
		query GetType( $typeName: String! ){
			__type(name: $typeName) {
				name
				fields {
					name
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'typeName' => 'RootQuery',
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$names = wp_list_pluck( $actual['data']['__type']['fields'], 'name' );
		codecept_debug( [ 'names' => $names ] );

		// assert that other common fields are in the rootQuery
		$this->assertContains( 'terms', $names );
		$this->assertContains( 'category', $names );

		// assert that the connection field is there
		$this->assertContains( 'nonRoot', $names );

		// but the singular root field is not there
		$this->assertNotContains( 'nonRoots', $names );

		unregister_taxonomy( 'non_root_connection' );
	}

	public function testRegisterCustomTaxonomyWithCustomInterfaces(): void {
		$value = uniqid( 'testField', true );

		register_graphql_interface_type(
			'TestInterface',
			[
				'fields' => [
					'testField' => [
						'type'    => 'String',
						'resolve' => static function () use ( $value ): string {
							return $value;
						},
					],
				],
			]
		);

		register_taxonomy(
			'custom_interface',
			[ 'test_custom_tax_cpt' ],
			[
				'show_in_graphql'     => true,
				'public'              => true,
				'graphql_single_name' => 'CustomInterface',
				'graphql_plural_name' => 'CustomInterfaces',
				'graphql_interfaces'  => [ 'TestInterface' ],
			]
		);

		$term_id = self::factory()->term->create(
			[
				'taxonomy' => 'custom_interface',
				'name'     => 'my test term',
			]
		);

		$query = '
		query getCustomInterfacePost($id:ID!){
			customInterface( id: $id idType:DATABASE_ID ) {
				__typename
				databaseId
				# We can successfully query for the testField, which is part of the interface and
				# was added to the post type via the registry utils
				testField
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'id' => $term_id,
				],
			]
		);

		$this->assertResponseIsValid( $actual );
		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'customInterface.__typename', 'CustomInterface' ),
				$this->expectedField( 'customInterface.databaseId', $term_id ),
				$this->expectedField( 'customInterface.testField', $value ),
			]
		);

		// now we want to query type from the schema and assert that it
		// has the interface applied and the field from the interface
		$query = '
		query GetType( $typeName: String! ){
			__type(name: $typeName) {
				name
				interfaces {
					name
				}
				possibleTypes {
					name
				}
				fields {
					name
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'typeName' => 'CustomInterface',
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedObject(
					'__type.fields',
					[
						'name' => 'testField',
					]
				),
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'TestInterface',
					]
				),
			]
		);

		// Now, query for the TestInterface type
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'typeName' => 'TestInterface',
				],
			]
		);

		// assert that it has the testField field, and that the CustomInterface is the
		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedObject(
					'__type.fields',
					[
						'name' => 'testField',
					]
				),
				$this->expectedObject(
					'__type.possibleTypes',
					[
						'name' => 'CustomInterface',
					]
				),
			]
		);

		// assert that the only Type that implements the TestInterface is the CustomInterface type
		// i.e. it hasn't accidentally leaked into being applied to other post types
		$this->assertEqualSets(
			[
				[ 'name' => 'CustomInterface' ],
			],
			$actual['data']['__type']['possibleTypes']
		);

		unregister_taxonomy( 'custom_interface' );
	}

	public function testRegisterCustomTaxonomyWithExcludedInterfaces(): void {
		register_taxonomy(
			'removed_interfaces',
			[ 'test_custom_tax_cpt' ],
			[
				'show_in_graphql'            => true,
				'public'                     => true,
				'hierarchical'               => true,
				'show_in_nav_menus'          => true,
				'graphql_single_name'        => 'CustomInterfaceExcluded',
				'graphql_plural_name'        => 'CustomInterfacesExcluded',
				'graphql_exclude_interfaces' => [ 'HierarchicalTermNode' ],
			]
		);

		$term_id = self::factory()->term->create(
			[
				'taxonomy' => 'removed_interfaces',
				'name'     => 'my test term',
			]
		);

		$query = '
		query getCustomInterfaceExcludedPost($id:ID!){
			customInterfaceExcluded( id: $id idType:DATABASE_ID ) {
				parentDatabaseId
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'id' => $term_id,
				],
			]
		);

		$this->assertResponseIsValid( $actual );
		$this->assertArrayHasKey( 'errors', $actual );
		$this->assertStringStartsWith( 'Cannot query field "parentDatabaseId"', $actual['errors'][0]['message'] );

		// now we want to query type from the schema and assert that it
		// has the interface applied and the field from the interface
		$query = '
		query GetType( $typeName: String! ){
			__type(name: $typeName) {
				name
				interfaces {
					name
				}
				possibleTypes {
					name
				}
				fields {
					name
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'typeName' => 'CustomInterfaceExcluded',
				],
			]
		);

		$this->assertResponseIsValid( $actual );
		$this->assertNotContains(
			$actual['data']['__type']['interfaces'],
			[
				[ 'name' => 'HierarchicalTermNode' ],
			]
		);
		$this->assertNotContains(
			$actual['data']['__type']['fields'],
			[
				[ 'name' => 'parentDatabaseId' ],
			]
		);

		// Now, query for the HierarchicalTermNode type
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'typeName' => 'HierarchicalTermNode',
				],
			]
		);

		$this->assertResponseIsValid( $actual );
		$this->assertNotContains(
			$actual['data']['__type']['possibleTypes'],
			[
				[ 'name' => 'CustomInterfaceExcluded' ],
			]
		);

		unregister_taxonomy( 'removed_interfaces' );
	}

	public function testRegisterCustomTaxonomyWithConnections(): void {
		register_taxonomy(
			'with_connections',
			[ 'test_custom_tax_cpt' ],
			[
				'public'              => true,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'WithConnection',
				'graphql_plural_name' => 'WithConnections',
				'graphql_connections' => [
					'connectionFieldName' => [
						'toType'  => 'Post',
						'resolve' => static function () {
							return null;
						},
					],
				],
			]
		);

		$query = '
		{
			withConnections {
				nodes {
					__typename
					databaseId
					connectionFieldName {
						nodes {
							__typename
						}
					}
				}
			}
		}
		';

		$response = $this->graphql(
			[
				'query' => $query,
			]
		);

		// assert that the query is valid
		$this->assertResponseIsValid( $response );
		$this->assertArrayNotHasKey( 'errors', $response );

		$query = '
		query GetType( $typeName: String! ){
			__type(name: $typeName) {
				name
				fields {
					name
				}
			}
		}
		';

		// query the WithConnection type
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'typeName' => 'WithConnection',
				],
			]
		);

		$names = wp_list_pluck( $actual['data']['__type']['fields'], 'name' );
		codecept_debug( [ 'names' => $names ] );

		// assert that other common fields are in the rootQuery
		$this->assertContains( 'id', $names );
		$this->assertContains( 'databaseId', $names );

		// assert that the connection field is there
		$this->assertContains( 'connectionFieldName', $names );

		unregister_taxonomy( 'with_connections' );
	}

	public function testRegisterTaxonomyWithExcludedConnections(): void {
		register_taxonomy(
			'missing_connections',
			[ 'test_custom_tax_cpt' ],
			[
				'public'                      => true,
				'show_in_graphql'             => true,
				'graphql_single_name'         => 'ExcludedConnection',
				'graphql_plural_name'         => 'ExcludedConnections',
				'graphql_exclude_connections' => [ 'contentNodes' ],
			]
		);

		$query = '
		{
			excludedConnections {
				nodes {
					__typename
					databaseId
					contentNodes {
						nodes {
							__typename
						}
					}
				}
			}
		}
		';

		$actual = $this->graphql( [ 'query' => $query ] );

		$this->assertArrayHasKey( 'errors', $actual );
		$this->assertStringStartsWith( 'Cannot query field "contentNodes"', $actual['errors'][0]['message'] );

		unregister_taxonomy( 'missing_connections' );
	}

	public function testRegisterTaxonomyWithGraphQLKindNoResolver(): void {
		$query = '{
			taxonomies {
				nodes {
					__typename
				}
			}
		}';

		register_taxonomy(
			'with_interface_kind',
			[ 'test_custom_tax_cpt' ],
			[
				'public'              => true,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'WithInterfaceKind',
				'graphql_plural_name' => 'WithInterfaceKinds',
				'graphql_kind'        => 'interface',
			]
		);
		register_taxonomy(
			'with_union_kind_one',
			[ 'test_custom_tax_cpt' ],
			[
				'public'              => true,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'WithUnionKindOne',
				'graphql_plural_name' => 'WithUnionKindOnes',
				'graphql_kind'        => 'union',
			]
		);

		register_taxonomy(
			'with_union_kind_two',
			[ 'test_custom_tax_cpt' ],
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'WithUnionKindTwo',
				'graphql_plural_name'  => 'WithUnionKindTwos',
				'graphql_kind'         => 'union',
				'graphql_resolve_type' => $this->resolve_type(),
			]
		);

		// Don't clutter up the log.
		$actual = graphql( [ 'query' => $query ] );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNotEmpty( $actual['data']['taxonomies']['nodes'] );

		$error_object_names = array_map(
			static function ( $obj ) {
				return $obj->name;
			},
			array_column( $actual['extensions']['debug'], 'registered_taxonomy_object' )
		);

		codecept_debug( $error_object_names );

		$this->assertEquals( 'with_interface_kind', $error_object_names[0] );
		$this->assertEquals( 'with_union_kind_one', $error_object_names[1] );
		$this->assertEquals( 'with_union_kind_two', $error_object_names[2] );

		unregister_taxonomy( 'with_interface_kind' );
		unregister_taxonomy( 'with_union_kind_one' );
		unregister_taxonomy( 'with_union_kind_two' );
	}

	public function testRegisterTaxonomyWithInterfaceKind(): void {
		register_taxonomy(
			'with_interface_kind',
			[ 'test_custom_tax_cpt' ],
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'WithInterfaceKind',
				'graphql_plural_name'  => 'WithInterfaceKinds',
				'graphql_kind'         => 'interface',
				'graphql_resolve_type' => $this->resolve_type(),
			]
		);

		register_graphql_object_type(
			'ChildTypeOne',
			[
				'eagerlyLoadType' => true,
				'interfaces'      => [ 'WithInterfaceKind' ],
				'fields'          => [
					'isTypeOne' => [
						'type'    => 'Boolean',
						'resolve' => static function ( $term ): bool {
							return 'ChildTypeOne' === get_term_meta( $term->databaseId, 'child_type', true );
						},
					],
				],
			]
		);

		register_graphql_object_type(
			'ChildTypeTwo',
			[
				'eagerlyLoadType' => true,
				'interfaces'      => [ 'WithInterfaceKind' ],
				'fields'          => [
					'isTypeTwo' => [
						'type'    => 'Boolean',
						'resolve' => static function ( $term ): bool {
							return 'ChildTypeTwo' === get_term_meta( $term->databaseId, 'child_type', true );
						},
					],
				],
			]
		);

		$term_one_id = $this->factory()->term->create(
			[
				'taxonomy' => 'with_interface_kind',
				'name'     => 'Interface child 1',
			]
		);
		add_term_meta( $term_one_id, 'child_type', 'ChildTypeOne' );

		$term_two_id = $this->factory()->term->create(
			[
				'taxonomy' => 'with_interface_kind',
				'name'     => 'Interface child 2',
			]
		);
		add_term_meta( $term_two_id, 'child_type', 'ChildTypeTwo' );

		$this->clearSchema();

		$query = '
		{
			withInterfaceKinds {
				nodes {
					__typename
						databaseId
					... on ChildTypeOne{
						isTypeOne
					}
					... on ChildTypeTwo {
						isTypeTwo
					}
				}
			}
		}
		';

		$actual = $this->graphql( [ 'query' => $query ] );
		$this->assertArrayNotHasKey( 'errors', $actual );

		$this->assertEquals( $term_one_id, $actual['data']['withInterfaceKinds']['nodes'][0]['databaseId'] );
		$this->assertArrayNotHasKey( 'isTypeTwo', $actual['data']['withInterfaceKinds']['nodes'][0] );
		$this->assertTrue( $actual['data']['withInterfaceKinds']['nodes'][0]['isTypeOne'] );

		$this->assertEquals( $term_two_id, $actual['data']['withInterfaceKinds']['nodes'][1]['databaseId'] );
		$this->assertArrayNotHasKey( 'isTypeOne', $actual['data']['withInterfaceKinds']['nodes'][1] );
		$this->assertTrue( $actual['data']['withInterfaceKinds']['nodes'][1]['isTypeTwo'] );

		unregister_taxonomy( 'with_interface_kind' );
	}

	/**
	 * A taxonomy with a GraphQL name but without show_in_graphql never gets the
	 * default GraphQL args. Resolving its type name must not warn about the missing
	 * graphql_kind property.
	 */
	public function testTermResolveTypeNameWithoutDefaultGraphqlArgs(): void {
		register_taxonomy(
			'no_gql_args_4784',
			[],
			[
				'show_in_graphql'     => false,
				'graphql_single_name' => 'NoGraphqlArgs4784',
			]
		);
		set_error_handler(
			static function ( $severity, $message, $file, $line ): void {
				throw new \ErrorException( $message, 0, $severity, $file, $line );
			}
		);
		try {
			$this->assertSame(
				'NoGraphqlArgs4784',
				\WPGraphQL\Registry\Utils\TermObject::resolve_type_name( get_taxonomy( 'no_gql_args_4784' ), null )
			);
			$this->assertNull( \WPGraphQL\Registry\Utils\TermObject::resolve_type_name( null, null ) );
		} finally {
			restore_error_handler();
			unregister_taxonomy( 'no_gql_args_4784' );
		}
	}

	/**
	 * Registers a taxonomy as an interface or union, with two concrete types and a term of each.
	 *
	 * @param string   $kind GraphQL kind of the taxonomy.
	 * @param callable $resolve_type Callback resolving the concrete type.
	 * @return int[] Term IDs, in child-type order.
	 */
	private function registerAbstractTaxonomy( $kind, $resolve_type ) {
		register_taxonomy(
			'kind_4784',
			[ 'test_custom_tax_cpt' ],
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'Kind4784',
				'graphql_plural_name'  => 'Kinds4784',
				'graphql_kind'         => $kind,
				'graphql_resolve_type' => $resolve_type,
				'graphql_union_types'  => [ 'Kind4784One', 'Kind4784Two' ],
			]
		);

		$ids = [];
		foreach ( [ 'Kind4784One', 'Kind4784Two' ] as $name ) {
			register_graphql_object_type(
				$name,
				[
					'eagerlyLoadType' => true,
					'interfaces'      => 'interface' === $kind ? [ 'Kind4784' ] : [ 'TermNode', 'MenuItemLinkable' ],
					'fields'          => [
						'kindName' => [ 'type' => 'String' ],
					],
				]
			);
			$id = $this->factory()->term->create(
				[
					'taxonomy' => 'kind_4784',
					'name'     => $name,
				]
			);
			add_term_meta( $id, 'child_type', $name );
			$ids[] = $id;
		}
		$this->clearSchema();

		return $ids;
	}

	/**
	 * Every combination of taxonomy kind, shared-interface root field, and callback return value.
	 *
	 * @return array<string,array{string,string,bool}>
	 */
	public function abstractTaxonomyQueryProvider(): array {
		$cases = [];
		foreach ( [ 'interface', 'union' ] as $kind ) {
			foreach ( [ 'node', 'termNode', 'terms', 'nodeByUri' ] as $field ) {
				foreach ( [ false, true ] as $as_string ) {
					$cases[ $kind . '-' . $field . ( $as_string ? '-string' : '-object' ) ] = [ $kind, $field, $as_string ];
				}
			}
		}
		return $cases;
	}

	/**
	 * Regression test for #4784: interface and union taxonomies resolve to the concrete
	 * type their graphql_resolve_type callback picks through node, termNode, terms and
	 * nodeByUri, and the callback receives the request context and info.
	 *
	 * @dataProvider abstractTaxonomyQueryProvider
	 * @param string $kind Taxonomy kind.
	 * @param string $field Shared-interface query field.
	 * @param bool   $as_string Whether the callback returns a name instead of an object.
	 */
	public function testAbstractTaxonomyThroughSharedInterfaces( $kind, $field, $as_string ): void {
		$permalink_structure = get_option( 'permalink_structure' );
		try {
			$this->set_permalink_structure( '/%year%/%monthnum%/%day%/%postname%/' );
			$ids = $this->registerAbstractTaxonomy(
				$kind,
				function ( $term, $context, $info ) use ( $as_string ) {
					$this->assertInstanceOf( \WPGraphQL\AppContext::class, $context );
					$this->assertInstanceOf( \GraphQL\Type\Definition\ResolveInfo::class, $info );
					$name = get_term_meta( $term->databaseId, 'child_type', true );
					return $as_string ? $name : WPGraphQL::get_type_registry()->get_type( $name );
				}
			);
			flush_rewrite_rules( true );

			foreach ( $ids as $index => $id ) {
				switch ( $field ) {
					case 'node':
						$query = '{ node(id:"' . \GraphQLRelay\Relay::toGlobalId( 'term', (string) $id ) . '") { __typename } }';
						break;
					case 'termNode':
						$query = '{ termNode(id:"' . $id . '", idType:DATABASE_ID, taxonomy:KIND4784) { __typename } }';
						break;
					case 'terms':
						$query = '{ terms(where:{taxonomies:[KIND4784], include:[' . $id . ']}) { nodes { __typename } } }';
						break;
					case 'nodeByUri':
						$query = '{ nodeByUri(uri:"' . wp_make_link_relative( get_term_link( $id ) ) . '") { __typename } }';
						break;
				}
				$actual = $this->graphql( [ 'query' => $query ] );
				$this->assertArrayNotHasKey( 'errors', $actual );
				$node = 'terms' === $field ? $actual['data'][ $field ]['nodes'][0] : $actual['data'][ $field ];
				$this->assertSame( [ 'Kind4784One', 'Kind4784Two' ][ $index ], $node['__typename'] );
			}
		} finally {
			$this->set_permalink_structure( $permalink_structure );
			unregister_taxonomy( 'kind_4784' );
			$this->clearSchema();
		}
	}

	/**
	 * Regression test for #4784: a menu item linked to a term of an interface taxonomy
	 * resolves its connected node to the concrete type.
	 */
	public function testAbstractTaxonomyThroughMenuItemLinkable(): void {
		$ids     = $this->registerAbstractTaxonomy( 'interface', $this->resolve_type() );
		$menu_id = wp_create_nav_menu( 'Kind 4784 menu' );
		try {
			wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );
			$item_id = wp_update_nav_menu_item(
				$menu_id,
				0,
				[
					'menu-item-object-id' => $ids[0],
					'menu-item-object'    => 'kind_4784',
					'menu-item-status'    => 'publish',
					'menu-item-type'      => 'taxonomy',
				]
			);
			$actual  = $this->graphql( [ 'query' => '{ menuItem(id:"' . $item_id . '", idType:DATABASE_ID) { connectedNode { node { __typename } } } }' ] );
			$this->assertArrayNotHasKey( 'errors', $actual );
			$this->assertSame( 'Kind4784One', $actual['data']['menuItem']['connectedNode']['node']['__typename'] );
		} finally {
			wp_delete_nav_menu( $menu_id );
			unregister_taxonomy( 'kind_4784' );
		}
	}

	/**
	 * Plugins that already patch around #4784 with filters, with and without a callback result.
	 *
	 * @return array<string,array{string,bool}>
	 */
	public function abstractTaxonomyFilterProvider(): array {
		return [
			'null callback with node filter'      => [ 'node', true ],
			'node filter overrides callback'      => [ 'node', false ],
			'interface filter overrides callback' => [ 'termNode', false ],
		];
	}

	/**
	 * Plugins that patch around #4784 with the graphql_resolve_node_type or
	 * graphql_interface_resolve_type filters still get the last word on the type.
	 *
	 * @dataProvider abstractTaxonomyFilterProvider
	 * @param string $field Query field.
	 * @param bool   $null_callback Whether the taxonomy callback returns null.
	 */
	public function testAbstractTaxonomyFiltersStillOverride( $field, $null_callback ): void {
		$ids    = $this->registerAbstractTaxonomy(
			'interface',
			static function () use ( $null_callback ) {
				return $null_callback ? null : WPGraphQL::get_type_registry()->get_type( 'Kind4784One' );
			}
		);
		$hook   = 'node' === $field ? 'graphql_resolve_node_type' : 'graphql_interface_resolve_type';
		$seen   = [];
		$filter = static function ( $type, $term ) use ( &$seen, $field ) {
			if ( $term instanceof \WPGraphQL\Model\Term && 'kind_4784' === $term->taxonomyName ) {
				$seen[] = $type;
				return 'node' === $field ? 'Kind4784Two' : WPGraphQL::get_type_registry()->get_type( 'Kind4784Two' );
			}
			return $type;
		};
		add_filter( $hook, $filter, 10, 2 );
		try {
			$query  = 'node' === $field
				? '{ node(id:"' . \GraphQLRelay\Relay::toGlobalId( 'term', (string) $ids[0] ) . '") { __typename } }'
				: '{ termNode(id:"' . $ids[0] . '", idType:DATABASE_ID, taxonomy:KIND4784) { __typename } }';
			$actual = $this->graphql( [ 'query' => $query ] );
			$this->assertArrayNotHasKey( 'errors', $actual );
			$this->assertSame( 'Kind4784Two', $actual['data'][ $field ]['__typename'] );
			$this->assertNotEmpty( $seen );
			if ( $null_callback ) {
				$this->assertSame( [ 'Kind4784' ], $seen );
			}
		} finally {
			remove_filter( $hook, $filter, 10 );
			unregister_taxonomy( 'kind_4784' );
		}
	}

	public function testRegisterTaxonomyWithUnionKind(): void {
		register_taxonomy(
			'with_union_kind',
			[ 'test_custom_tax_cpt' ],
			[
				'public'               => true,
				'show_in_graphql'      => true,
				'graphql_single_name'  => 'WithUnionKind',
				'graphql_plural_name'  => 'WithUnionKinds',
				'graphql_kind'         => 'union',
				'graphql_resolve_type' => $this->resolve_type(),
				'graphql_union_types'  => [
					'ChildTypeOne',
					'ChildTypeTwo',
				],
			]
		);

		register_graphql_object_type(
			'ChildTypeOne',
			[
				'eagerlyLoadType' => true,
				'interfaces'      => [ 'TermNode' ],
				'fields'          => [
					'isTypeOne' => [
						'type'    => 'Boolean',
						'resolve' => static function ( $term ): bool {
							return 'ChildTypeOne' === get_term_meta( $term->databaseId, 'child_type', true );
						},
					],
				],
			]
		);

		register_graphql_object_type(
			'ChildTypeTwo',
			[
				'eagerlyLoadType' => true,
				'interfaces'      => [ 'TermNode' ],
				'fields'          => [
					'isTypeTwo' => [
						'type'    => 'Boolean',
						'resolve' => static function ( $term ): bool {
							return 'ChildTypeTwo' === get_term_meta( $term->databaseId, 'child_type', true );
						},
					],
				],
			]
		);

		$term_one_id = $this->factory()->term->create(
			[
				'taxonomy' => 'with_union_kind',
				'name'     => 'Union child 1',
			]
		);
		add_term_meta( $term_one_id, 'child_type', 'ChildTypeOne' );

		$term_two_id = $this->factory()->term->create(
			[
				'taxonomy' => 'with_union_kind',
				'name'     => 'Union child 2',
			]
		);
		add_term_meta( $term_two_id, 'child_type', 'ChildTypeTwo' );

		$this->clearSchema();

		$query = '
		{
			withUnionKinds {
				nodes {
					__typename
					... on ChildTypeOne {
						databaseId
						isTypeOne
					}
					... on ChildTypeTwo {
						databaseId
						isTypeTwo
					}
				}
			}
		}
		';

		$actual = $this->graphql( [ 'query' => $query ] );
		$this->assertArrayNotHasKey( 'errors', $actual );

		$this->assertEquals( $term_one_id, $actual['data']['withUnionKinds']['nodes'][0]['databaseId'] );
		$this->assertArrayNotHasKey( 'isTypeTwo', $actual['data']['withUnionKinds']['nodes'][0] );
		$this->assertTrue( $actual['data']['withUnionKinds']['nodes'][0]['isTypeOne'] );

		$this->assertEquals( $term_two_id, $actual['data']['withUnionKinds']['nodes'][1]['databaseId'] );
		$this->assertArrayNotHasKey( 'isTypeOne', $actual['data']['withUnionKinds']['nodes'][1] );
		$this->assertTrue( $actual['data']['withUnionKinds']['nodes'][1]['isTypeTwo'] );

		unregister_taxonomy( 'with_union_kind' );
	}


	public function resolve_type() {
		return static function ( $value ) {
			$type_registry = WPGraphQL::get_type_registry();

			$type = null;

			$child_type_name = get_term_meta( $value->databaseId, 'child_type', true );

			if ( ! empty( $child_type_name ) ) {
				$type = $type_registry->get_type( $child_type_name );
			}

			return ! empty( $type ) ? $type : null;
		};
	}

	public function testExcludeCreateMutation(): void {

		register_taxonomy(
			'without_create',
			'post',
			[
				'public'                    => true,
				'show_in_graphql'           => true,
				'graphql_single_name'       => 'WithoutCreate',
				'graphql_plural_name'       => 'WithoutCreates',
				'graphql_exclude_mutations' => [ 'create' ],
			]
		);

		$this->clearSchema();

		$query = '
		query {
			__type(name:"RootMutation") {
				fields {
					name
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);

		$field_names = wp_list_pluck( $actual['data']['__type']['fields'], 'name' );

		$this->assertNotEmpty( $actual['data']['__type']['fields'] );
		$this->assertContains( 'deleteWithoutCreate', $field_names );
		$this->assertContains( 'updateWithoutCreate', $field_names );

		// we excluded this mutation
		$this->assertNotContains( 'createWithoutCreate', $field_names );

		unregister_taxonomy( 'without_create' );
	}

	public function testExcludeDeleteMutation(): void {

		register_taxonomy(
			'without_delete',
			'post',
			[
				'public'                    => true,
				'show_in_graphql'           => true,
				'graphql_single_name'       => 'WithoutDelete',
				'graphql_plural_name'       => 'WithoutDeletes',
				'graphql_exclude_mutations' => [ 'delete' ],
			]
		);

		$this->clearSchema();

		$query = '
		query {
			__type(name:"RootMutation") {
				fields {
					name
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);

		$field_names = wp_list_pluck( $actual['data']['__type']['fields'], 'name' );
		$this->assertNotEmpty( $actual['data']['__type']['fields'] );
		$this->assertContains( 'createWithoutDelete', $field_names );
		$this->assertContains( 'updateWithoutDelete', $field_names );

		// we excluded this mutation
		$this->assertNotContains( 'deleteWithoutDelete', $field_names );

		unregister_taxonomy( 'without_delete' );
	}

	public function testExcludeUpdateMutation(): void {

		register_taxonomy(
			'without_update',
			'post',
			[
				'public'                    => true,
				'show_in_graphql'           => true,
				'graphql_single_name'       => 'WithoutUpdate',
				'graphql_plural_name'       => 'WithoutUpdates',
				'graphql_exclude_mutations' => [ 'update' ],
			]
		);

		$this->clearSchema();

		$query = '
		query {
			__type(name:"RootMutation") {
				fields {
					name
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);

		$this->assertNotEmpty( $actual['data']['__type']['fields'] );

		$field_names = wp_list_pluck( $actual['data']['__type']['fields'], 'name' );
		$this->assertContains( 'createWithoutUpdate', $field_names );
		$this->assertContains( 'deleteWithoutUpdate', $field_names );

		// we excluded this mutation
		$this->assertNotContains( 'updateWithoutUpdate', $field_names );

		unregister_taxonomy( 'without_update' );
	}

	public function testRegisterTaxonomyWithGraphqlFields(): void {

		register_taxonomy(
			'gql_fields',
			'post',
			[
				'public'              => true,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'GraphqlField',
				'graphql_plural_name' => 'GraphqlFields',

				// we're testing that this field was added to the Schema when
				// registering a post type
				'graphql_fields'      => [
					'testField' => [
						'type'        => 'String',
						'description' => 'test field',
						'resolve'     => static function (): string {
							return 'test value';
						},
					],
				],
			]
		);

		$this->clearSchema();

		$term_id = $this->factory()->term->create(
			[
				'taxonomy' => 'gql_fields',
				'name'     => 'Test GraphQL Fields',
			]
		);

		$post_id = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
			]
		);

		wp_set_object_terms( $post_id, [ $term_id ], 'gql_fields' );

		$query = '
		{
			graphqlFields {
				nodes {
					id
					databaseId
					name
					testField
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'test value', $actual['data']['graphqlFields']['nodes'][0]['testField'] );
		$this->assertSame( $term_id, $actual['data']['graphqlFields']['nodes'][0]['databaseId'] );

		wp_delete_term( $term_id, 'gql_fields' );
		unregister_taxonomy( 'gql_fields' );
	}

	public function testRegisterTaxonomyWithGraphqlExcludeFields(): void {

		register_taxonomy(
			'gql_exclude_fields',
			'post',
			[
				'public'                 => true,
				'show_in_graphql'        => true,
				'graphql_single_name'    => 'GraphqlExcludeField',
				'graphql_plural_name'    => 'GraphqlExcludeFields',

				// we're testing that this field was added to the Schema when
				// registering a post type
				'graphql_fields'         => [
					'testField'    => [
						'type'        => 'String',
						'description' => 'test field',
						'resolve'     => static function (): string {
							return 'test value';
						},
					],
					'testFieldTwo' => [
						'type'        => 'String',
						'description' => 'test field',
						'resolve'     => static function (): string {
							return 'test value';
						},
					],
				],
				'graphql_exclude_fields' => [ 'testField' ],
			]
		);

		$this->clearSchema();

		$query = '
		query {
			__type(name:"GraphqlExcludeField") {
				fields {
					name
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);

		$this->assertNotEmpty( $actual['data']['__type']['fields'] );

		$field_names = wp_list_pluck( $actual['data']['__type']['fields'], 'name' );

		// we included 2 fields, then excluded 1

		// the excluded field should not be present
		$this->assertNotContains( 'testField', $field_names );

		// the included field that was not excluded should still remain
		$this->assertContains( 'testFieldTwo', $field_names );

		unregister_taxonomy( 'gql_exclude_fields' );
	}

	public function testRegisterCustomPostTypeWithUnderscoresInGraphqlNameHasValidSchema(): void {

		$args = [
			'public'              => true,
			'hierarchical'        => true,
			'show_ui'             => true,
			'graphql_single_name' => 'tax_with_underscore',
			'graphql_plural_name' => 'tax_with_underscores',
			'show_in_graphql'     => true,
			'label'               => 'Taxonomy with Underscores',
		];

		// register the taxonomy with underscore in the graphql_single_name / graphql_plural_name
		register_taxonomy( 'with_underscore', [ 'post' ], $args );

		$request = new \WPGraphQL\Request();

		unregister_taxonomy( 'with_underscore' );

		$schema = WPGraphQL::get_schema();
		$schema->assertValid();

		// Assert true upon success.
		$this->assertTrue( true );
	}

	public function testRegisterTaxonomyWithoutGraphqlPluralNameIsValid(): void {

		register_taxonomy(
			'tax_no_plural',
			'post',
			[
				'show_in_graphql'     => true,
				'graphql_single_name' => 'taxNoPlural',
			]
		);

//		$request = new \WPGraphQL\Request();
		$schema  = WPGraphQL::get_schema();
		unregister_taxonomy( 'tax_no_plural' );
		$schema->assertValid();

		$query = '
		{
			allTaxNoPlural {
				nodes {
					id
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);


		self::assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'allTaxNoPlural.nodes', self::IS_FALSY ),
			]
		);


	}

	/**
	 * @throws Exception
	 */
	/**
	 * `publiclyQueryable` mirrors the registered value, as it already does on
	 * ContentType. It is the flag that actually governs whether terms are
	 * reachable from the front end, so a client deciding whether to build archive
	 * routes needs it, and it was the one member of the visibility set missing
	 * from Taxonomy.
	 *
	 * Queried as an administrator because the Taxonomy model restricts fields
	 * outside its allow list for viewers without `edit_terms`.
	 *
	 * @dataProvider dataProviderPubliclyQueryable
	 */
	public function testTaxonomyReportsPubliclyQueryable( bool $registered, bool $expected ): void {
		register_taxonomy(
			'pq_tax',
			[ 'test_custom_tax_cpt' ],
			[
				'public'              => false,
				'publicly_queryable'  => $registered,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'PqTerm',
				'graphql_plural_name' => 'PqTerms',
			]
		);

		$this->clearSchema();
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );

		$actual = $this->graphql(
			[
				'query'     => '
					query PubliclyQueryable( $id: ID! ) {
						taxonomy( id: $id, idType: NAME ) {
							publiclyQueryable
						}
					}
				',
				'variables' => [ 'id' => 'pq_tax' ],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( $expected, $actual['data']['taxonomy']['publiclyQueryable'] );

		unregister_taxonomy( 'pq_tax' );
	}

	/**
	 * @return array<string,array{bool,bool}>
	 */
	public function dataProviderPubliclyQueryable(): array {
		return [
			// Registered explicitly, so it does not inherit the `public => false` above.
			'publicly queryable'     => [ true, true ],
			'not publicly queryable' => [ false, false ],
		];
	}

	public function testRegisterTaxonomyWithoutGraphqlSingleOrPluralNameDoesntInvalidateSchema(): void {

		register_taxonomy(
			'tax_no_single_plural',
			'post',
			[
				'show_in_graphql' => true,
			// no graphql_single_name
			// no graphql_plural_name
			]
		);

		// assert that the schema is still valid, even though the tax
		// didn't provide the single/plural name (it will be left out of the schema)

//		$request = new \WPGraphQL\Request();
		$schema  = WPGraphQL::get_schema();
		$schema->assertValid();


		unregister_taxonomy( 'tax_no_single_plural' );

		$schema->assertValid();



	}

	/**
	 * A taxonomy registered with `public => false` must report `public: false`,
	 * not fall back to `true`.
	 */
	public function testNonPublicTaxonomyReportsPublicFalse(): void {
		register_taxonomy(
			'non_public_tax',
			[ 'test_custom_tax_cpt' ],
			[
				'public'              => false,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'NonPublicTax',
				'graphql_plural_name' => 'NonPublicTaxes',
			]
		);

		$this->clearSchema();

		try {
			wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );

			$query = '
			query GetTaxonomy( $id: ID! ) {
				taxonomy( id: $id, idType: NAME ) {
					name
					public
				}
			}
			';

			$actual = $this->graphql(
				[
					'query'     => $query,
					'variables' => [
						'id' => 'non_public_tax',
					],
				]
			);

			$this->assertQuerySuccessful(
				$actual,
				[
					$this->expectedField( 'taxonomy.name', 'non_public_tax' ),
					$this->expectedField( 'taxonomy.public', false ),
				]
			);

			// Strict check: a null response must not pass as false.
			$this->assertFalse( $actual['data']['taxonomy']['public'] );
		} finally {
			unregister_taxonomy( 'non_public_tax' );
			$this->clearSchema();
		}
	}

	/**
	 * A non-public taxonomy's own node must resolve for anonymous viewers.
	 *
	 * `Taxonomy::is_private()` treated `public => false` as a reason to hide the
	 * taxonomy from anyone without `edit_terms`, while the terms inside it were
	 * served to everyone, because the Term model has no privacy rule at all. So
	 * the contents were public and the label on them was not.
	 *
	 * Field-level restriction still applies: a viewer without `edit_terms` sees
	 * the model's allowed fields and null for the rest, which is already how a
	 * `public => true` taxonomy behaves. This only stops the node itself
	 * disappearing.
	 */
	public function testNonPublicTaxonomyNodeResolvesForAnonymousViewers(): void {
		register_taxonomy(
			'np_node_tax',
			[ 'test_custom_tax_cpt' ],
			[
				'public'              => false,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'NpNodeTerm',
				'graphql_plural_name' => 'NpNodeTerms',
			]
		);
		$term = self::factory()->term->create( [ 'taxonomy' => 'np_node_tax', 'name' => 'A term' ] );

		$this->clearSchema();
		wp_set_current_user( 0 );

		$actual = $this->graphql(
			[
				'query'     => '
					query NonPublicTaxonomyNode( $id: ID! ) {
						taxonomy( id: $id, idType: NAME ) {
							name
							graphqlSingleName
						}
						npNodeTerms {
							nodes { name }
						}
					}
				',
				'variables' => [ 'id' => 'np_node_tax' ],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );

		// The terms were always visible. Assert it, so the premise of this fix
		// is pinned and not quietly changed later.
		$this->assertSame( 'A term', $actual['data']['npNodeTerms']['nodes'][0]['name'] );

		// The taxonomy describing them must be visible too.
		$this->assertNotNull( $actual['data']['taxonomy'] );
		$this->assertSame( 'np_node_tax', $actual['data']['taxonomy']['name'] );
		$this->assertSame( 'NpNodeTerm', $actual['data']['taxonomy']['graphqlSingleName'] );

		wp_delete_term( $term, 'np_node_tax' );
		unregister_taxonomy( 'np_node_tax' );
	}
}
