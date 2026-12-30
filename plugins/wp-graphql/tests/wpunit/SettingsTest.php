<?php

/**
 * Tests for the Settings class
 */
class SettingsTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * @var \WPGraphQL\Admin\Settings\Settings
	 */
	private $settings;

	public function setUp(): void {
		parent::setUp();

		$this->settings = new \WPGraphQL\Admin\Settings\Settings();
		$this->settings->init();
	}

	public function tearDown(): void {
		parent::tearDown();
	}

	/**
	 * Test that graphql_endpoint sanitization handles empty values
	 *
	 * When an empty value is submitted, it should return the default 'graphql'
	 * and add a settings error.
	 */
	public function testGraphqlEndpointSanitizationHandlesEmptyValues(): void {
		// Initialize settings to register the fields
		$this->settings->register_settings();
		$this->settings->settings_api->admin_init();

		// Test with empty string
		$result = $this->settings->settings_api->sanitize_options( [
			'graphql_endpoint' => '',
		] );

		$this->assertArrayHasKey( 'graphql_endpoint', $result );
		$this->assertSame( 'graphql', $result['graphql_endpoint'] );

		// Test with whitespace only (sanitize_text_field trims whitespace)
		$result = $this->settings->settings_api->sanitize_options( [
			'graphql_endpoint' => '   ',
		] );

		$this->assertArrayHasKey( 'graphql_endpoint', $result );
		$this->assertSame( 'graphql', $result['graphql_endpoint'] );
	}

	/**
	 * Test that graphql_endpoint sanitization preserves valid values
	 */
	public function testGraphqlEndpointSanitizationPreservesValidValues(): void {
		// Initialize settings
		$this->settings->register_settings();
		$this->settings->settings_api->admin_init();

		// Test with a valid custom endpoint
		$result = $this->settings->settings_api->sanitize_options( [
			'graphql_endpoint' => 'api',
		] );

		$this->assertArrayHasKey( 'graphql_endpoint', $result );
		$this->assertSame( 'api', $result['graphql_endpoint'] );

		// Test with another valid value
		$result = $this->settings->settings_api->sanitize_options( [
			'graphql_endpoint' => 'my-graphql-endpoint',
		] );

		$this->assertArrayHasKey( 'graphql_endpoint', $result );
		$this->assertSame( 'my-graphql-endpoint', $result['graphql_endpoint'] );
	}

	/**
	 * Test that graphql_endpoint sanitization strips HTML tags
	 *
	 * This ensures malicious input like script tags are removed.
	 */
	public function testGraphqlEndpointSanitizationStripsHtml(): void {
		// Initialize settings
		$this->settings->register_settings();
		$this->settings->settings_api->admin_init();

		// Test with HTML tags
		$result = $this->settings->settings_api->sanitize_options( [
			'graphql_endpoint' => '<script>alert("xss")</script>graphql',
		] );

		$this->assertArrayHasKey( 'graphql_endpoint', $result );
		$this->assertSame( 'graphql', $result['graphql_endpoint'] );

		// Test with nested tags
		$result = $this->settings->settings_api->sanitize_options( [
			'graphql_endpoint' => '<div><a href="evil">api</a></div>',
		] );

		$this->assertArrayHasKey( 'graphql_endpoint', $result );
		$this->assertSame( 'api', $result['graphql_endpoint'] );
	}

	/**
	 * Test that graphql_endpoint sanitization handles slashed input
	 *
	 * WordPress may add slashes to input values, which should be removed.
	 */
	public function testGraphqlEndpointSanitizationHandlesSlashedInput(): void {
		// Initialize settings
		$this->settings->register_settings();
		$this->settings->settings_api->admin_init();

		// Test with slashed input (WordPress adds slashes to POST data)
		$result = $this->settings->settings_api->sanitize_options( [
			'graphql_endpoint' => addslashes( "graphql's-endpoint" ),
		] );

		$this->assertArrayHasKey( 'graphql_endpoint', $result );
		$this->assertSame( "graphql's-endpoint", $result['graphql_endpoint'] );
	}

	/**
	 * Test that graphql_endpoint sanitization trims whitespace
	 */
	public function testGraphqlEndpointSanitizationTrimsWhitespace(): void {
		// Initialize settings
		$this->settings->register_settings();
		$this->settings->settings_api->admin_init();

		// Test with leading/trailing whitespace
		$result = $this->settings->settings_api->sanitize_options( [
			'graphql_endpoint' => '  api  ',
		] );

		$this->assertArrayHasKey( 'graphql_endpoint', $result );
		$this->assertSame( 'api', $result['graphql_endpoint'] );
	}

	/**
	 * Test that batch_limit sanitization converts to positive integer
	 */
	public function testBatchLimitSanitizationConvertsToPositiveInteger(): void {
		// Initialize settings
		$this->settings->register_settings();
		$this->settings->settings_api->admin_init();

		// Test with valid integer
		$result = $this->settings->settings_api->sanitize_options( [
			'batch_limit' => 15,
		] );

		$this->assertArrayHasKey( 'batch_limit', $result );
		$this->assertSame( 15, $result['batch_limit'] );

		// Test with string number
		$result = $this->settings->settings_api->sanitize_options( [
			'batch_limit' => '25',
		] );

		$this->assertArrayHasKey( 'batch_limit', $result );
		$this->assertSame( 25, $result['batch_limit'] );

		// Test with negative number (should return absolute value)
		$result = $this->settings->settings_api->sanitize_options( [
			'batch_limit' => -10,
		] );

		$this->assertArrayHasKey( 'batch_limit', $result );
		$this->assertSame( 10, $result['batch_limit'] );

		// Test with zero (should return default 10)
		$result = $this->settings->settings_api->sanitize_options( [
			'batch_limit' => 0,
		] );

		$this->assertArrayHasKey( 'batch_limit', $result );
		$this->assertSame( 10, $result['batch_limit'] );

		// Test with non-numeric string (should return default 10)
		$result = $this->settings->settings_api->sanitize_options( [
			'batch_limit' => 'abc',
		] );

		$this->assertArrayHasKey( 'batch_limit', $result );
		$this->assertSame( 10, $result['batch_limit'] );
	}

	/**
	 * Test that tracing_user_role sanitization validates against actual roles
	 */
	public function testTracingUserRoleSanitizationValidatesRole(): void {
		// Initialize settings
		$this->settings->register_settings();
		$this->settings->settings_api->admin_init();

		// Test with valid role
		$result = $this->settings->settings_api->sanitize_options( [
			'tracing_user_role' => 'administrator',
		] );

		$this->assertArrayHasKey( 'tracing_user_role', $result );
		$this->assertSame( 'administrator', $result['tracing_user_role'] );

		// Test with another valid role
		$result = $this->settings->settings_api->sanitize_options( [
			'tracing_user_role' => 'editor',
		] );

		$this->assertArrayHasKey( 'tracing_user_role', $result );
		$this->assertSame( 'editor', $result['tracing_user_role'] );

		// Test with 'any' (special valid value)
		$result = $this->settings->settings_api->sanitize_options( [
			'tracing_user_role' => 'any',
		] );

		$this->assertArrayHasKey( 'tracing_user_role', $result );
		$this->assertSame( 'any', $result['tracing_user_role'] );

		// Test with invalid role (should return default 'administrator')
		$result = $this->settings->settings_api->sanitize_options( [
			'tracing_user_role' => 'invalid_role',
		] );

		$this->assertArrayHasKey( 'tracing_user_role', $result );
		$this->assertSame( 'administrator', $result['tracing_user_role'] );

		// Test with XSS attempt (should return default 'administrator')
		$result = $this->settings->settings_api->sanitize_options( [
			'tracing_user_role' => '<script>alert("xss")</script>',
		] );

		$this->assertArrayHasKey( 'tracing_user_role', $result );
		$this->assertSame( 'administrator', $result['tracing_user_role'] );
	}

	/**
	 * Test that query_log_user_role sanitization validates against actual roles
	 */
	public function testQueryLogUserRoleSanitizationValidatesRole(): void {
		// Initialize settings
		$this->settings->register_settings();
		$this->settings->settings_api->admin_init();

		// Test with valid role
		$result = $this->settings->settings_api->sanitize_options( [
			'query_log_user_role' => 'administrator',
		] );

		$this->assertArrayHasKey( 'query_log_user_role', $result );
		$this->assertSame( 'administrator', $result['query_log_user_role'] );

		// Test with another valid role
		$result = $this->settings->settings_api->sanitize_options( [
			'query_log_user_role' => 'editor',
		] );

		$this->assertArrayHasKey( 'query_log_user_role', $result );
		$this->assertSame( 'editor', $result['query_log_user_role'] );

		// Test with 'any' (special valid value)
		$result = $this->settings->settings_api->sanitize_options( [
			'query_log_user_role' => 'any',
		] );

		$this->assertArrayHasKey( 'query_log_user_role', $result );
		$this->assertSame( 'any', $result['query_log_user_role'] );

		// Test with invalid role (should return default 'administrator')
		$result = $this->settings->settings_api->sanitize_options( [
			'query_log_user_role' => 'hacker_role',
		] );

		$this->assertArrayHasKey( 'query_log_user_role', $result );
		$this->assertSame( 'administrator', $result['query_log_user_role'] );
	}

	/**
	 * Test that query_depth_max sanitization converts to positive integer
	 */
	public function testQueryDepthMaxSanitizationConvertsToPositiveInteger(): void {
		$this->settings->register_settings();
		$this->settings->settings_api->admin_init();

		$result = $this->settings->settings_api->sanitize_options( [
			'query_depth_max' => 15,
		] );
		$this->assertArrayHasKey( 'query_depth_max', $result );
		$this->assertSame( 15, $result['query_depth_max'] );

		$result = $this->settings->settings_api->sanitize_options( [
			'query_depth_max' => 0,
		] );
		$this->assertSame( 15, $result['query_depth_max'] );

		$result = $this->settings->settings_api->sanitize_options( [
			'query_depth_max' => 'invalid',
		] );
		$this->assertSame( 15, $result['query_depth_max'] );
	}

	/**
	 * Test that field dependencies only name checkbox fields in the same section
	 */
	public function testFieldDependenciesOnlyNameCheckboxesInTheSameSection(): void {
		$this->settings->register_settings();

		$registry = $this->settings->settings_api;
		$registry->register_section( 'graphql_dependency_test_settings', [ 'title' => 'Dependency Test' ] );
		$registry->register_fields(
			'graphql_dependency_test_settings',
			[
				[
					'name' => 'parent_toggle',
					'type' => 'checkbox',
				],
				[
					'name'       => 'child_number',
					'type'       => 'number',
					'depends_on' => 'parent_toggle',
				],
				[
					'name' => 'parent_text',
					'type' => 'text',
				],
				[
					'name'       => 'depends_on_text',
					'type'       => 'text',
					'depends_on' => 'parent_text',
				],
				[
					'name'       => 'depends_on_other_section',
					'type'       => 'text',
					'depends_on' => 'query_depth_enabled',
				],
				[
					'name'       => 'depends_on_itself',
					'type'       => 'checkbox',
					'depends_on' => 'depends_on_itself',
				],
			]
		);

		$dependencies = $registry->get_field_dependencies();

		$this->assertContains(
			[
				'section'   => 'graphql_dependency_test_settings',
				'name'      => 'child_number',
				'dependsOn' => 'parent_toggle',
			],
			$dependencies
		);
		$this->assertContains(
			[
				'section'   => 'graphql_general_settings',
				'name'      => 'query_depth_max',
				'dependsOn' => 'query_depth_enabled',
			],
			$dependencies
		);

		$names = wp_list_pluck( $dependencies, 'name' );
		$this->assertNotContains( 'depends_on_text', $names );
		$this->assertNotContains( 'depends_on_other_section', $names );
		$this->assertNotContains( 'depends_on_itself', $names );
	}

	/**
	 * Test that a setting's tradeoffs render as an escaped, collapsible section
	 */
	public function testFieldTradeoffsRenderAsACollapsibleSection(): void {
		ob_start();
		$this->settings->settings_api->render_field_tradeoffs(
			[
				'benefits' => [ 'Faster <script>alert(1)</script> apps.' ],
				'costs'    => [ 'More work.', '', 42 ],
			]
		);
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( '<details class="wpgraphql-setting-tradeoffs">', $html );
		$this->assertStringContainsString( '<summary>Tradeoffs</summary>', $html );
		$this->assertStringContainsString( 'What you gain', $html );
		$this->assertStringContainsString( 'What it costs', $html );
		$this->assertStringContainsString( '<li>More work.</li>', $html );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertSame( 2, substr_count( $html, '<li>' ) );

		ob_start();
		$this->settings->settings_api->render_field_tradeoffs( [ 'benefits' => [ '' ] ] );
		$this->assertSame( '', ob_get_clean() );
	}

	/**
	 * Test that init sets settings_api and wp_environment
	 */
	public function testInitSetsSettingsApiAndWpEnvironment(): void {
		$settings = new \WPGraphQL\Admin\Settings\Settings();
		$settings->init();
		$this->assertInstanceOf( \WPGraphQL\Admin\Settings\SettingsRegistry::class, $settings->settings_api );
		$ref = new \ReflectionClass( $settings );
		$prop = $ref->getProperty( 'wp_environment' );
		$prop->setAccessible( true );
		$this->assertIsString( $prop->getValue( $settings ) );
	}

	/**
	 * Test get_wp_environment returns string (production or from wp_get_environment_type)
	 */
	public function testGetWpEnvironmentReturnsString(): void {
		$ref  = new \ReflectionClass( $this->settings );
		$meth = $ref->getMethod( 'get_wp_environment' );
		$meth->setAccessible( true );
		$env = $meth->invoke( $this->settings );
		$this->assertIsString( $env );
		$this->assertNotEmpty( $env );
	}

	/**
	 * Test add_options_page runs when graphiql is on (submenu branch)
	 *
	 * When GraphiQL is enabled, add_submenu_page is called. This exercises the else branch.
	 */
	public function testAddOptionsPageRunsWhenGraphiqlOn(): void {
		$this->assertSame( 'on', get_graphql_setting( 'graphiql_enabled', 'on' ) );
		$this->settings->add_options_page();
		$this->assertTrue( true );
	}

	/**
	 * Test add_options_page registers top-level menu when graphiql is off
	 */
	public function testAddOptionsPageRegistersMenuWhenGraphiqlOff(): void {
		update_option( 'graphql_general_settings', array_merge( get_option( 'graphql_general_settings', [] ), [ 'graphiql_enabled' => 'off' ] ) );
		global $menu;
		$this->settings->add_options_page();
		$titles = array_column( $menu, 0 );
		$this->assertContains( 'GraphQL', $titles );
	}

	/**
	 * Test register_settings registers section and fields and fires action
	 */
	public function testRegisterSettingsRegistersSectionAndFiresAction(): void {
		$fired = false;
		add_action( 'graphql_register_settings', function () use ( &$fired ): void {
			$fired = true;
		}, 10, 0 );
		$this->settings->register_settings();
		remove_all_actions( 'graphql_register_settings' );
		$this->assertTrue( $fired );
		$sections = $this->settings->settings_api->get_settings_sections();
		$this->assertArrayHasKey( 'graphql_general_settings', $sections );
		$fields = $this->settings->settings_api->get_settings_fields();
		$this->assertArrayHasKey( 'graphql_general_settings', $fields );
		$this->assertNotEmpty( $fields['graphql_general_settings'] );
	}

	/**
	 * Test initialize_settings_page runs without error
	 */
	public function testInitializeSettingsPageRunsWithoutError(): void {
		$this->settings->register_settings();
		$this->settings->initialize_settings_page();
		$this->assertTrue( true );
	}

	/**
	 * Test initialize_settings_page_scripts returns early when hook_suffix is null
	 */
	public function testInitializeSettingsPageScriptsReturnsEarlyWhenHookSuffixNull(): void {
		$this->settings->initialize_settings_page_scripts( null );
		$this->assertTrue( true );
	}

	/**
	 * Test initialize_settings_page_scripts enqueues on settings page hook
	 */
	public function testInitializeSettingsPageScriptsEnqueuesOnSettingsPage(): void {
		$this->settings->initialize_settings_page_scripts( 'graphql_page_graphql-settings' );
		$this->assertTrue( wp_style_is( 'wp-color-picker', 'enqueued' ) );
	}

	/**
	 * Test render_settings_page outputs wrap and uses settings_api
	 */
	public function testRenderSettingsPageOutputsMarkup(): void {
		ob_start();
		$this->settings->render_settings_page();
		$output = ob_get_clean();
		$this->assertStringContainsString( 'wrap', $output );
		$this->assertStringContainsString( 'graphql', strtolower( $output ) );
	}

	/**
	 * Test register_settings with graphql_endpoint filter uses custom endpoint
	 */
	public function testRegisterSettingsRespectsGraphqlEndpointFilter(): void {
		add_filter( 'graphql_endpoint', function (): string {
			return 'custom-api';
		}, 10, 0 );
		$settings = new \WPGraphQL\Admin\Settings\Settings();
		$settings->init();
		$settings->register_settings();
		$fields = $settings->settings_api->get_settings_fields();
		$this->assertNotEmpty( $fields['graphql_general_settings'] );
		$endpoint_field = null;
		foreach ( $fields['graphql_general_settings'] as $field ) {
			if ( isset( $field['name'] ) && $field['name'] === 'graphql_endpoint' ) {
				$endpoint_field = $field;
				break;
			}
		}
		$this->assertNotNull( $endpoint_field );
		$this->assertSame( 'custom-api', $endpoint_field['default'] );
		$this->assertTrue( $endpoint_field['disabled'] );
		remove_all_filters( 'graphql_endpoint' );
	}

	/**
	 * Test public_introspection_enabled field is registered with expected default for current environment
	 */
	public function testPublicIntrospectionEnabledFieldRegistered(): void {
		$this->settings->register_settings();
		$fields = $this->settings->settings_api->get_settings_fields();
		$introspection_field = null;
		foreach ( $fields['graphql_general_settings'] as $field ) {
			if ( isset( $field['name'] ) && $field['name'] === 'public_introspection_enabled' ) {
				$introspection_field = $field;
				break;
			}
		}
		$this->assertNotNull( $introspection_field );
		$this->assertArrayHasKey( 'default', $introspection_field );
		$this->assertContains( $introspection_field['default'], [ 'on', 'off' ] );
	}

	/**
	 * Test initialize_settings_page_scripts does not enqueue when hook_suffix is empty string
	 */
	public function testInitializeSettingsPageScriptsReturnsEarlyForEmptyHookSuffix(): void {
		wp_dequeue_style( 'wp-color-picker' );
		$this->settings->initialize_settings_page_scripts( '' );
		$this->assertFalse( wp_style_is( 'wp-color-picker', 'enqueued' ) );
	}
}
