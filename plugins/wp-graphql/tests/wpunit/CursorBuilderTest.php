<?php

use WPGraphQL\Data\Cursor\CursorBuilder;

/**
 * CursorBuilder escapes the ordering field's values the same way esc_sql()
 * does, including values a graphql_cursor_ordering_field filter returns.
 */
class CursorBuilderTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * Removes the filters a test added.
	 */
	public function tearDown(): void {
		remove_all_filters( 'graphql_cursor_ordering_field' );
		parent::tearDown();
	}

	/**
	 * Strings and numbers come out as escaped strings.
	 */
	public function testScalarValuesAreEscapedAsStrings(): void {
		$builder = new CursorBuilder();
		$builder->add_field( 'post_title', "it's", 'CHAR', 'ASC' );
		$builder->add_field( 'ID', 12, 'ID' );

		// add_field() escapes the value, then escapes the filtered field
		// again, so a value is escaped twice. to_sql() unslashes it once.
		$this->assertSame( esc_sql( esc_sql( "it's" ) ), $builder->fields[0]['value'] );
		$this->assertSame( '12', $builder->fields[1]['value'] );
	}

	/**
	 * Arrays, objects and null returned by the filter are escaped the way
	 * esc_sql() escapes them.
	 */
	public function testFilteredValuesAreEscapedLikeEscSql(): void {
		$object = new stdClass();

		add_filter(
			'graphql_cursor_ordering_field',
			static function ( $field ) use ( $object ) {
				$field['nested'] = [ "a'b", [ 3, 'c"d' ] ];
				$field['object'] = $object;
				$field['null']   = null;
				return $field;
			}
		);

		$builder = new CursorBuilder();
		$builder->add_field( 'post_title', "it's" );

		$field = $builder->fields[0];

		$this->assertSame( esc_sql( [ "a'b", [ 3, 'c"d' ] ] ), $field['nested'] );
		$this->assertSame( esc_sql( $object ), $field['object'] );
		$this->assertSame( '', $field['object'] );
		$this->assertSame( esc_sql( null ), $field['null'] );
	}
}
