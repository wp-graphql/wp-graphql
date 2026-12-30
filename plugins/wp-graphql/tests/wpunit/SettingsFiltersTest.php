<?php

class SettingsFiltersTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * Section filters receive the stored fields before the option is selected.
	 */
	public function testFilterGetSettingSectionFields(): void {
		$section = 'graphql_test_settings';
		$stored  = [ 'color' => 'blue' ];
		update_option( $section, $stored );

		$calls  = [];
		$filter = static function ( ...$args ) use ( &$calls ) {
			$calls[] = $args;
			return [ 'color' => 'green' ];
		};

		add_filter( 'graphql_get_setting_section_fields', $filter, 10, 3 );
		try {
			$value = get_graphql_setting( 'color', 'red', $section );
		} finally {
			remove_filter( 'graphql_get_setting_section_fields', $filter );
			delete_option( $section );
		}

		$this->assertSame( [ [ $stored, $section, 'red' ] ], $calls );
		$this->assertSame( 'green', $value );
	}

	/**
	 * The value filter sees the filtered section and has the final say.
	 */
	public function testFilterGetSettingSectionFieldValue(): void {
		$fields  = [ 'enabled' => false ];
		$section = 'graphql_test_settings';
		$replace = static function () use ( $fields ) {
			return $fields;
		};
		$calls   = [];
		$filter  = static function ( ...$args ) use ( &$calls ) {
			$calls[] = $args;
			return 'override';
		};

		add_filter( 'graphql_get_setting_section_fields', $replace );
		add_filter( 'graphql_get_setting_section_field_value', $filter, 10, 5 );
		try {
			$value = get_graphql_setting( 'enabled', true, $section );
		} finally {
			remove_filter( 'graphql_get_setting_section_field_value', $filter );
			remove_filter( 'graphql_get_setting_section_fields', $replace );
		}

		$this->assertSame( [ [ false, true, 'enabled', $fields, $section ] ], $calls );
		$this->assertSame( 'override', $value );
	}

	/**
	 * A non-array section is treated as empty before the value filter runs.
	 */
	public function testInvalidSectionFallsBackToDefaultBeforeFilteringValue(): void {
		$calls  = [];
		$filter = static function ( ...$args ) use ( &$calls ) {
			$calls[] = $args;
			return $args[0];
		};

		add_filter( 'graphql_get_setting_section_fields', '__return_false' );
		add_filter( 'graphql_get_setting_section_field_value', $filter, 10, 5 );
		try {
			$value = get_graphql_setting( 'color', 'red', 'graphql_test_settings' );
		} finally {
			remove_filter( 'graphql_get_setting_section_field_value', $filter );
			remove_filter( 'graphql_get_setting_section_fields', '__return_false' );
		}

		$this->assertSame( [ [ 'red', 'red', 'color', [], 'graphql_test_settings' ] ], $calls );
		$this->assertSame( 'red', $value );
	}
}
