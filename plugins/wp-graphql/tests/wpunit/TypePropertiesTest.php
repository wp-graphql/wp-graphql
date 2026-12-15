<?php

use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\SchemaConfig;
use WPGraphQL\Type\WPInterfaceType;
use WPGraphQL\Type\WPObjectType;

/**
 * WPGraphQL's type and schema classes extend graphql-php's, and since
 * graphql-php 15.52 the parent classes declare their own typed `$fields`,
 * `$interfaces` and `$config`. These tests cover that the subclasses and the
 * parents don't overwrite each other's values.
 */
class TypePropertiesTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * Removes the filters a test added.
	 */
	public function tearDown(): void {
		remove_all_filters( 'graphql_schema_config' );
		$this->clearSchema();
		parent::tearDown();
	}

	/**
	 * Object and interface types return field definitions, including fields
	 * they inherit from their interfaces.
	 */
	public function testFieldsAreFieldDefinitions(): void {
		$schema = \WPGraphQL::get_schema();

		foreach ( [ 'Post', 'ContentNode', 'NodeWithTitle' ] as $type_name ) {
			$type = $schema->getType( $type_name );

			$this->assertNotNull( $type, $type_name );
			$this->assertInstanceOf( FieldDefinition::class, $type->getField( 'id' ), $type_name );

			foreach ( $type->getFields() as $field ) {
				$this->assertInstanceOf( FieldDefinition::class, $field, $type_name );
			}
		}

		$this->assertInstanceOf( WPObjectType::class, $schema->getType( 'Post' ) );
		$this->assertInstanceOf( WPInterfaceType::class, $schema->getType( 'ContentNode' ) );
		$this->assertInstanceOf( FieldDefinition::class, $schema->getType( 'Post' )->getField( 'title' ) );
	}

	/**
	 * A type implements the interfaces it declares and the ones they inherit.
	 */
	public function testInterfacesIncludeInheritedOnes(): void {
		$schema = \WPGraphQL::get_schema();
		$post   = $schema->getType( 'Post' );

		$names = array_map(
			static function ( $interface_type ) {
				return $interface_type->name;
			},
			array_values( $post->getInterfaces() )
		);

		$this->assertContains( 'ContentNode', $names );
		$this->assertContains( 'Node', $names );
		$this->assertTrue( $post->implementsInterface( $schema->getType( 'Node' ) ) );
		$this->assertFalse( $post->implementsInterface( $schema->getType( 'TermNode' ) ) );
	}

	/**
	 * The schema's config is the config after the graphql_schema_config
	 * filter, the one the schema was built from.
	 */
	public function testSchemaConfigIsTheFilteredConfig(): void {
		$captured = new \stdClass();

		add_filter(
			'graphql_schema_config',
			static function ( SchemaConfig $config ) use ( $captured ) {
				$captured->config = clone $config;
				return $captured->config;
			}
		);

		$this->clearSchema();
		$schema = \WPGraphQL::get_schema();

		$this->assertInstanceOf( SchemaConfig::class, $schema->config );
		$this->assertSame( $captured->config, $schema->config );
		$this->assertSame( $captured->config, $schema->getConfig() );
	}
}
