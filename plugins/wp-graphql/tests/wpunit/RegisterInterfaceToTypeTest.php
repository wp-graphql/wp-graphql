<?php

class RegisterInterfaceToTypeTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public function setUp(): void {
		// before
		parent::setUp();
		// your set up methods here
		$this->clearSchema();
	}

	public function tearDown(): void {
		// your tear down methods here
		$this->clearSchema();
		// then
		parent::tearDown();
	}

	/**
	 * This test ensures that the `register_graphql_interfaces_to_types()` method
	 * works as expected.
	 *
	 * @throws \Exception
	 */
	public function testRegisterInterfaceToTypesAddsInterfacesToTypes(): void {

		register_graphql_object_type(
			'TestType',
			[
				'fields' => [
					'a' => [
						'type' => 'String',
					],
				],
			]
		);

		register_graphql_interface_type(
			'TestInterface',
			[
				'fields' => [
					'b' => [
						'type' => 'String',
					],
				],
			]
		);

		register_graphql_interfaces_to_types( [ 'TestInterface' ], [ 'TestType' ] );

		$type_name = 'TestType';

		$query = '
		query GetType($name:String!) {
			__type(name: $name) {
				name
				kind
				interfaces {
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
					'name' => $type_name,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedNode( '__type.interfaces', [ 'name' => 'TestInterface' ] ),
				$this->expectedNode( '__type.fields', [ 'name' => 'a' ] ),
				$this->expectedNode( '__type.fields', [ 'name' => 'b' ] ),
			]
		);
	}

	/**
	 * This test ensures that the `register_graphql_interfaces_to_types()` method
	 * works as expected.
	 *
	 * @throws \Exception
	 */
	public function testRegisterInterfaceToInterfaceAddsInterfacesToTypes(): void {

		register_graphql_object_type(
			'TestType',
			[
				'fields' => [
					'a' => [
						'type' => 'String',
					],
				],
			]
		);

		register_graphql_interface_type(
			'TestInterface',
			[
				'fields' => [
					'b' => [
						'type' => 'String',
					],
				],
			]
		);

		register_graphql_interface_type(
			'TestInterfaceTwo',
			[
				'fields' => [
					'c' => [
						'type' => 'String',
					],
				],
			]
		);

		register_graphql_interfaces_to_types( [ 'TestInterfaceTwo' ], [ 'TestInterface' ] );
		register_graphql_interfaces_to_types( [ 'TestInterfaceTwo', 'TestInterface' ], [ 'TestType' ] );

		$type_name = 'TestType';

		$query = '
		query GetType($name:String!) {
			__type(name: $name) {
				name
				kind
				interfaces {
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
					'name' => $type_name,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedNode( '__type.interfaces', [ 'name' => 'TestInterface' ] ),
				$this->expectedNode( '__type.fields', [ 'name' => 'a' ] ),
				$this->expectedNode( '__type.fields', [ 'name' => 'b' ] ),
				$this->expectedNode( '__type.fields', [ 'name' => 'c' ] ),
			]
		);

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'name' => 'TestInterface',
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedNode( '__type.interfaces', [ 'name' => 'TestInterfaceTwo' ] ),
				$this->expectedNode( '__type.fields', [ 'name' => 'b' ] ),
				$this->expectedNode( '__type.fields', [ 'name' => 'c' ] ),
			]
		);
	}

	/**
	 * Regression test for #4870: a type that implements no interfaces only runs
	 * the `graphql_type_interfaces` filter once, not on every getInterfaces()
	 * call. Plugins can add many callbacks to that filter, so running it
	 * repeatedly is slow.
	 *
	 * @dataProvider typesWithoutInterfacesProvider
	 *
	 * @param string $kind The kind of type to register: 'object' or 'interface'.
	 *
	 * @throws \Exception
	 */
	public function testGetInterfacesRunsFilterOnceForTypeWithoutInterfaces( string $kind ): void {
		$type_name = 'TypeWithoutInterfaces';

		register_graphql_type(
			$type_name,
			[
				'kind'   => $kind,
				'fields' => [
					'a' => [
						'type' => 'String',
					],
				],
			]
		);

		$filter_calls = 0;
		add_filter(
			'graphql_type_interfaces',
			static function ( $interfaces, $config ) use ( $type_name, &$filter_calls ) {
				if ( isset( $config['name'] ) && $type_name === $config['name'] ) {
					++$filter_calls;
				}
				return $interfaces;
			},
			10,
			2
		);

		\WPGraphQL::get_schema();
		$type = \WPGraphQL::get_type_registry()->get_type( $type_name );

		$this->assertInstanceOf( \GraphQL\Type\Definition\ImplementingType::class, $type );

		$this->assertSame( [], $type->getInterfaces() );
		$this->assertSame( [], $type->getInterfaces() );

		// Once when the type was constructed, and never again.
		$this->assertSame( 1, $filter_calls );
	}

	/**
	 * A type's interfaces are resolved when the type is loaded, so a
	 * `graphql_type_interfaces` filter added after that doesn't change them.
	 *
	 * @throws \Exception
	 */
	public function testInterfacesFilterAddedAfterTypeIsLoadedDoesNotChangeInterfaces(): void {
		$type_name = 'TypeWithoutInterfaces';

		register_graphql_interface_type(
			'LateInterface',
			[
				'fields' => [
					'b' => [
						'type' => 'String',
					],
				],
			]
		);

		register_graphql_object_type(
			$type_name,
			[
				'fields' => [
					'a' => [
						'type' => 'String',
					],
				],
			]
		);

		\WPGraphQL::get_schema();
		$type = \WPGraphQL::get_type_registry()->get_type( $type_name );

		$this->assertInstanceOf( \WPGraphQL\Type\WPObjectType::class, $type );

		add_filter(
			'graphql_type_interfaces',
			static function ( $interfaces, $config ) use ( $type_name ) {
				if ( isset( $config['name'] ) && $type_name === $config['name'] ) {
					$interfaces[] = 'LateInterface';
				}
				return $interfaces;
			},
			10,
			2
		);

		$this->assertSame( [], $type->getInterfaces() );
	}

	/**
	 * Data provider for type kinds that can implement interfaces.
	 *
	 * @return array<string, array{0: string}>
	 */
	public function typesWithoutInterfacesProvider(): array {
		return [
			'object type'    => [ 'object' ],
			'interface type' => [ 'interface' ],
		];
	}
}
