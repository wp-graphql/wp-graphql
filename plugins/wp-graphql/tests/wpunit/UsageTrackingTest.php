<?php

use WPGraphQL\Admin\UsageTracking;

/**
 * Tests the usage tracking opt-out toggle.
 */
class UsageTrackingTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	private const SECTION = 'graphql_usage_tracking_test';

	/**
	 * @var string
	 */
	private $slug;

	/**
	 * @var \WPGraphQL\Admin\UsageTracking
	 */
	private $tracker;

	/**
	 * URLs of the outgoing HTTP requests made during the test.
	 *
	 * @var string[]
	 */
	private $requests = [];

	/**
	 * Bodies of the outgoing HTTP requests made during the test, keyed like $requests.
	 *
	 * @var array<int,mixed>
	 */
	private $request_bodies = [];

	/**
	 * Headers of the outgoing HTTP requests made during the test, keyed like $requests.
	 *
	 * @var array<int,mixed>
	 */
	private $request_headers = [];

	public function setUp(): void {
		parent::setUp();

		// The plugin's own Appsero slug, with a settings section of its own so the real toggle is left alone.
		$client     = new \Appsero\Client( 'usage-tracking-test-hash', 'Usage Tracking Test', WPGRAPHQL_PLUGIN_FILE );
		$this->slug = $client->slug;

		$this->tracker = new UsageTracking( $client->insights(), $this->slug, self::SECTION );
		$this->tracker->init();

		$this->requests = [];
		add_filter( 'pre_http_request', [ $this, 'record_request' ], 1, 3 );

		// Opting in requires the capability Appsero's own notice requires.
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );

		delete_option( self::SECTION );
		delete_option( $this->slug . '_allow_tracking' );
		wp_clear_scheduled_hook( $this->slug . '_tracker_send_event' );
	}

	public function tearDown(): void {
		remove_filter( 'pre_http_request', [ $this, 'record_request' ], 1 );
		$this->unhook_tracker();

		unset( $_POST['nonce'], $_POST['reason_id'], $_REQUEST['reason_info'] );

		delete_option( self::SECTION );
		delete_option( $this->slug . '_allow_tracking' );
		wp_clear_scheduled_hook( $this->slug . '_tracker_send_event' );

		parent::tearDown();
	}

	/**
	 * Records the request and short-circuits it, so no test talks to the network.
	 *
	 * @param false|array<string,mixed>|\WP_Error $preempt Whether to preempt the request.
	 * @param array<string,mixed>                 $args    The request arguments.
	 * @param string                              $url     The request URL.
	 *
	 * @return array<string,mixed>
	 */
	public function record_request( $preempt, $args, $url ) {
		$this->requests[]        = $url;
		$this->request_bodies[]  = $args['body'] ?? null;
		$this->request_headers[] = $args['headers'] ?? [];

		return [
			'headers'  => [],
			'body'     => '',
			'response' => [
				'code'    => 200,
				'message' => 'OK',
			],
			'cookies'  => [],
		];
	}

	private function unhook_tracker(): void {
		remove_filter( 'pre_update_option_' . self::SECTION, [ $this->tracker, 'on_pre_update_option' ] );
		remove_action( 'add_option_' . $this->slug . '_allow_tracking', [ $this->tracker, 'sync_stored_value' ] );
		remove_action( 'update_option_' . $this->slug . '_allow_tracking', [ $this->tracker, 'sync_stored_value' ] );
		remove_action( 'delete_option_' . $this->slug . '_allow_tracking', [ $this->tracker, 'sync_stored_value' ] );
		remove_action( 'graphql_register_settings', [ $this->tracker, 'register_field' ] );
		remove_action( 'admin_footer', [ $this->tracker, 'maybe_deactivate_scripts' ] );
		remove_action( 'wp_ajax_' . $this->slug . '_submit-uninstall-reason', [ $this->tracker, 'maybe_uninstall_reason_submission' ] );
	}

	private function opt_in_via_notice(): void {
		update_option( $this->slug . '_allow_tracking', 'yes' );
		wp_schedule_event( time(), 'weekly', $this->slug . '_tracker_send_event' );
	}

	/**
	 * Changes the opt-in state while the toggle isn't listening, as when the plugin is inactive.
	 */
	private function set_allow_tracking_unsynced( string $value ): void {
		remove_action( 'update_option_' . $this->slug . '_allow_tracking', [ $this->tracker, 'sync_stored_value' ] );
		update_option( $this->slug . '_allow_tracking', $value );
		add_action( 'update_option_' . $this->slug . '_allow_tracking', [ $this->tracker, 'sync_stored_value' ] );
	}

	private function is_scheduled(): bool {
		return false !== wp_next_scheduled( $this->slug . '_tracker_send_event' );
	}

	/**
	 * @return array<string,mixed>
	 */
	private function registered_field(): array {
		$this->tracker->register_field();

		$registry = new \WPGraphQL\Admin\Settings\SettingsRegistry();
		do_action( 'graphql_init_settings', $registry );

		foreach ( $registry->get_settings_fields()[ self::SECTION ] ?? [] as $field ) {
			if ( UsageTracking::FIELD_NAME === $field['name'] ) {
				return $field;
			}
		}

		$this->fail( 'The usage tracking field was not registered.' );
	}

	public function testToggleShowsOptedInForSitesThatOptedInThroughTheNotice(): void {
		$this->opt_in_via_notice();

		$field = $this->registered_field();

		$this->assertSame( 'checkbox', $field['type'] );
		$this->assertSame( 'on', $field['value'] );
	}

	public function testToggleShowsOptedOutByDefault(): void {
		$this->assertSame( 'off', $this->registered_field()['value'] );
	}

	public function testUncheckingTheToggleOptsOutAndClearsTheSchedule(): void {
		$this->opt_in_via_notice();
		$opted_out = did_action( $this->slug . '_tracker_optout' );

		// The settings form posts every field in the section, the toggle included.
		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'off' ] );

		$this->assertFalse( $this->tracker->is_tracking_allowed() );
		$this->assertSame( 'no', get_option( $this->slug . '_allow_tracking' ) );
		$this->assertFalse( $this->is_scheduled() );
		$this->assertSame( $opted_out + 1, did_action( $this->slug . '_tracker_optout' ) );
	}

	public function testCheckingTheToggleOptsInAndSchedulesCheckIns(): void {
		$opted_in = did_action( $this->slug . '_tracker_optin' );

		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'on' ] );

		$this->assertTrue( $this->tracker->is_tracking_allowed() );
		$this->assertTrue( $this->is_scheduled() );
		$this->assertSame( $opted_in + 1, did_action( $this->slug . '_tracker_optin' ) );
	}

	public function testSavingTheCurrentStateDoesNothing(): void {
		$this->opt_in_via_notice();
		$opted_in = did_action( $this->slug . '_tracker_optin' );

		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'on' ] );

		$this->assertTrue( $this->tracker->is_tracking_allowed() );
		$this->assertSame( $opted_in, did_action( $this->slug . '_tracker_optin' ) );
	}

	public function testOptingOutThroughTheNoticeUpdatesTheStoredToggle(): void {
		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'on' ] );

		// The notice's "No thanks" and the opt-out URL both end in Insights::optout().
		( new \Appsero\Client( 'usage-tracking-test-hash', 'Usage Tracking Test', WPGRAPHQL_PLUGIN_FILE ) )->insights()->optout();

		$this->assertSame( 'off', get_option( self::SECTION )[ UsageTracking::FIELD_NAME ] );
	}

	public function testWritingTheOptionDirectlyUpdatesTheStoredToggle(): void {
		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'off' ] );

		// The first opt-in on a site adds the option, as WP-CLI or another plugin might.
		add_option( $this->slug . '_allow_tracking', 'yes' );
		$this->assertSame( 'on', get_option( self::SECTION )[ UsageTracking::FIELD_NAME ] );

		update_option( $this->slug . '_allow_tracking', 'no' );
		$this->assertSame( 'off', get_option( self::SECTION )[ UsageTracking::FIELD_NAME ] );

		update_option( $this->slug . '_allow_tracking', 'yes' );
		delete_option( $this->slug . '_allow_tracking' );
		$this->assertSame( 'off', get_option( self::SECTION )[ UsageTracking::FIELD_NAME ] );
	}

	public function testADirectWriteDoesNotLetAnUnrelatedSaveOptOut(): void {
		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'off' ] );
		update_option( $this->slug . '_allow_tracking', 'yes' );

		// Saving another field re-saves the stored copy of the toggle along with it.
		$stored                     = get_option( self::SECTION );
		$stored['some_other_field'] = 'changed';
		update_option( self::SECTION, $stored );

		$this->assertTrue( $this->tracker->is_tracking_allowed() );
	}

	public function testSavingTheToggleWritesTheSectionOnce(): void {
		update_option(
			self::SECTION,
			[
				UsageTracking::FIELD_NAME => 'off',
				'some_other_field'        => 'old',
			]
		);

		$writes = [];
		$record = static function ( $option, $old_value, $value ) use ( &$writes ): void {
			if ( self::SECTION === $option ) {
				$writes[] = $value;
			}
		};
		add_action( 'updated_option', $record, 10, 3 );

		// The settings form saves every field in the section at once.
		$saved = [
			UsageTracking::FIELD_NAME => 'on',
			'some_other_field'        => 'new',
		];
		update_option( self::SECTION, $saved );

		remove_action( 'updated_option', $record );

		$this->assertTrue( $this->tracker->is_tracking_allowed() );
		$this->assertSame( [ $saved ], $writes );
	}

	public function testUncheckingTheToggleWritesTheSectionOnce(): void {
		$this->opt_in_via_notice();
		update_option(
			self::SECTION,
			[
				UsageTracking::FIELD_NAME => 'on',
				'some_other_field'        => 'old',
			]
		);

		$writes = [];
		$record = static function ( $option, $old_value, $value ) use ( &$writes ): void {
			if ( self::SECTION === $option ) {
				$writes[] = $value;
			}
		};
		add_action( 'updated_option', $record, 10, 3 );

		// Opting out writes Appsero's option during this save, which must not save the section again.
		$saved = [
			UsageTracking::FIELD_NAME => 'off',
			'some_other_field'        => 'new',
		];
		update_option( self::SECTION, $saved );

		remove_action( 'updated_option', $record );

		$this->assertFalse( $this->tracker->is_tracking_allowed() );
		$this->assertSame( [ $saved ], $writes );
	}

	public function testOptingInRequiresManageOptions(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'editor' ] ) );

		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'on' ] );

		$this->assertFalse( $this->tracker->is_tracking_allowed() );
		$this->assertFalse( $this->is_scheduled() );
		$this->assertSame( [], $this->requests );
	}

	public function testAHeldBackOptInDoesNotBlockALaterAdminOptIn(): void {
		$admin = wp_get_current_user();
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'editor' ] ) );

		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'on' ] );

		// The opt-in was held back, so the stored toggle says so.
		$this->assertFalse( $this->tracker->is_tracking_allowed() );
		$this->assertSame( 'off', get_option( self::SECTION )[ UsageTracking::FIELD_NAME ] );

		wp_set_current_user( $admin->ID );
		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'on' ] );

		$this->assertTrue( $this->tracker->is_tracking_allowed() );
		$this->assertSame( 'on', get_option( self::SECTION )[ UsageTracking::FIELD_NAME ] );
	}

	public function testOptingInIsSkippedWithoutAUser(): void {
		wp_set_current_user( 0 );

		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'on' ] );

		$this->assertFalse( $this->tracker->is_tracking_allowed() );
	}

	public function testOptingOutDoesNotRequireManageOptions(): void {
		$this->opt_in_via_notice();
		wp_set_current_user( 0 );

		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'off' ] );

		$this->assertFalse( $this->tracker->is_tracking_allowed() );
	}

	public function testStaleStoredToggleNeverOptsIn(): void {
		// Stored "on", then opted out by a path that didn't update the stored copy.
		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'on' ] );
		$this->set_allow_tracking_unsynced( 'no' );

		// Re-saving the section for a different field carries the stale value along.
		update_option(
			self::SECTION,
			[
				UsageTracking::FIELD_NAME => 'on',
				'some_other_field'        => 'changed',
			]
		);

		$this->assertFalse( $this->tracker->is_tracking_allowed() );
	}

	public function testUncheckingOptsOutWhenTheStoredValueIsAlreadyOff(): void {
		// Stored "off", then opted in by a path that didn't update the stored copy.
		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'off' ] );
		$this->set_allow_tracking_unsynced( 'yes' );
		wp_schedule_event( time(), 'weekly', $this->slug . '_tracker_send_event' );

		// Saving the form posts the same value that's stored, so WordPress skips the update.
		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'off' ] );

		$this->assertFalse( $this->tracker->is_tracking_allowed() );
		$this->assertFalse( $this->is_scheduled() );
	}

	public function testSavingWithoutTheToggleLeavesTrackingAlone(): void {
		$this->opt_in_via_notice();

		update_option( self::SECTION, [ 'some_other_field' => 'on' ] );

		$this->assertTrue( $this->tracker->is_tracking_allowed() );
		$this->assertTrue( $this->is_scheduled() );
	}

	public function testNoCheckInsAreSentAfterOptingOut(): void {
		$this->opt_in_via_notice();
		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'off' ] );
		$this->requests = [];

		do_action( $this->slug . '_tracker_send_event' );

		$this->assertSame( [], $this->requests );
	}

	public function testTheOptOutRequestCarriesNoSiteData(): void {
		$this->opt_in_via_notice();
		$this->requests       = [];
		$this->request_bodies = [];

		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'off' ] );

		$this->assertCount( 1, $this->requests );
		$this->assertStringEndsWith( '/tracking-skipped', $this->requests[0] );
		$this->assertEqualsCanonicalizing( [ 'hash', 'previously_skipped', 'client' ], array_keys( $this->request_bodies[0] ) );
	}

	public function testTheRealOptOutRequestIsMirroredWithAHashedSiteIdentifier(): void {
		// The plugin's real hash, which the mirror filter in wp-graphql.php matches on.
		$client = new \Appsero\Client( 'cd0d1172-95a0-4460-a36a-2c303807c9ef', 'WPGraphQL', WPGRAPHQL_PLUGIN_FILE );

		$this->unhook_tracker();
		$this->tracker = new UsageTracking( $client->insights(), $client->slug, self::SECTION );
		$this->tracker->init();

		$this->opt_in_via_notice();
		$this->requests        = [];
		$this->request_bodies  = [];
		$this->request_headers = [];

		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'off' ] );

		$this->assertSame(
			[
				'https://api.appsero.com/tracking-skipped',
				'https://telemetry.wpgraphql.com/api/appsero/tracking-skipped',
			],
			$this->requests
		);

		foreach ( array_keys( $this->requests ) as $i ) {
			$this->assertEqualsCanonicalizing( [ 'hash', 'previously_skipped', 'client' ], array_keys( $this->request_bodies[ $i ] ) );
			$this->assertSame( 'Appsero/' . md5( esc_url( home_url() ) ) . ';', $this->request_headers[ $i ]['user-agent'] );
		}
	}

	public function testPluginNoLongerRegistersTheToggleOnTheGeneralSettings(): void {
		$registry = new \WPGraphQL\Admin\Settings\SettingsRegistry();
		do_action( 'graphql_init_settings', $registry );

		$names = wp_list_pluck( $registry->get_settings_fields()['graphql_general_settings'] ?? [], 'name' );

		// It's on the Data Sharing tab now, see DataSharingTest.
		$this->assertNotContains( UsageTracking::FIELD_NAME, $names );
	}

	public function testTheToggleKeepsItsLabelAndDescriptionOnASectionOfItsOwn(): void {
		$field = $this->registered_field();

		$this->assertSame( 'Share Usage Data', $field['label'] );
		$this->assertStringContainsString( 'help guide WPGraphQL development, when checked and then about once a week', $field['desc'] );
		$this->assertStringContainsString( 'https://appsero.com/privacy-policy/', $field['desc'] );
	}

	public function testACustomFieldNameIsTheOnlyFieldTheToggleReadsAndWrites(): void {
		$this->unhook_tracker();
		$client        = new \Appsero\Client( 'usage-tracking-test-hash', 'Usage Tracking Test', WPGRAPHQL_PLUGIN_FILE );
		$this->tracker = new UsageTracking( $client->insights(), $this->slug, self::SECTION, 'Usage Tracking Test', 'custom_toggle' );
		$this->tracker->init();

		$this->assertSame( 'custom_toggle', $this->tracker->get_field_name() );

		// The default field name is just another field in this section now.
		update_option( self::SECTION, [ UsageTracking::FIELD_NAME => 'on' ] );
		$this->assertFalse( $this->tracker->is_tracking_allowed() );

		update_option(
			self::SECTION,
			[
				UsageTracking::FIELD_NAME => 'on',
				'custom_toggle'           => 'on',
			]
		);
		$this->assertTrue( $this->tracker->is_tracking_allowed() );
		$this->assertSame( 'on', get_option( self::SECTION )['custom_toggle'] );
	}

	public function testDeactivationFeedbackHooksReplaceAppseroWhenTrackingIsOff(): void {
		$client   = new \Appsero\Client( 'usage-tracking-test-hash', 'Usage Tracking Test', WPGRAPHQL_PLUGIN_FILE );
		$insights = $client->insights();
		$insights->init();

		$this->unhook_tracker();
		$this->tracker = new UsageTracking( $insights, $client->slug, self::SECTION );
		$this->tracker->init();
		$this->slug = $client->slug;

		$this->assertFalse(
			has_action( 'admin_footer', [ $insights, 'deactivate_scripts' ] ),
			'Appsero should no longer render the form unconditionally.'
		);
		$this->assertNotFalse( has_action( 'admin_footer', [ $this->tracker, 'maybe_deactivate_scripts' ] ) );

		$ajax_hook = 'wp_ajax_' . $client->slug . '_submit-uninstall-reason';
		$this->assertFalse( has_action( $ajax_hook, [ $insights, 'uninstall_reason_submission' ] ) );
		$this->assertNotFalse( has_action( $ajax_hook, [ $this->tracker, 'maybe_uninstall_reason_submission' ] ) );
	}

	public function testDeactivationFormIsNotRenderedWhenTrackingIsOff(): void {
		global $pagenow;
		$pagenow = 'plugins.php';

		ob_start();
		$this->tracker->maybe_deactivate_scripts();
		$output = ob_get_clean();

		$this->assertSame( '', $output );
	}

	public function testDeactivationFormIsRenderedWhenTrackingIsOn(): void {
		$this->opt_in_via_notice();

		global $pagenow;
		$pagenow = 'plugins.php';

		ob_start();
		$this->tracker->maybe_deactivate_scripts();
		$output = ob_get_clean();

		$this->assertStringContainsString( 'Goodbyes are always hard', $output );
		$this->assertStringContainsString( $this->slug . '-wd-dr-modal', $output );
	}

	public function testUninstallReasonSubmissionIsBlockedWhenTrackingIsOff(): void {
		$_POST['nonce']     = wp_create_nonce( 'appsero-security-nonce' );
		$_POST['reason_id'] = 'other';
		$this->requests     = [];

		$this->with_ajax_die_handler(
			function (): void {
				try {
					$this->tracker->maybe_uninstall_reason_submission();
					$this->fail( 'Expected the submission to be rejected when tracking is off.' );
				} catch ( \WPDieException $e ) {
					// wp_send_json_error() ends the request before any telemetry is sent.
				}
			}
		);

		$this->assertSame( [], $this->requests );
	}

	public function testUninstallReasonSubmissionSendsWhenTrackingIsOn(): void {
		$this->opt_in_via_notice();

		$_POST['nonce']       = wp_create_nonce( 'appsero-security-nonce' );
		$_POST['reason_id']   = 'other';
		$this->requests       = [];
		$this->request_bodies = [];

		$this->with_ajax_die_handler(
			function (): void {
				try {
					$this->tracker->maybe_uninstall_reason_submission();
					$this->fail( 'Expected wp_send_json_success to end the request.' );
				} catch ( \WPDieException $e ) {
					// Appsero ends with wp_send_json_success().
				}
			}
		);

		$deactivate_index = null;
		foreach ( $this->requests as $i => $url ) {
			if ( false !== strpos( $url, '/deactivate' ) ) {
				$deactivate_index = $i;
				break;
			}
		}

		$this->assertNotNull( $deactivate_index, 'Expected a deactivate request to Appsero.' );
		$this->assertSame( 'other', $this->request_bodies[ $deactivate_index ]['reason_id'] ?? null );
		$this->assertArrayHasKey( 'admin_email', $this->request_bodies[ $deactivate_index ] );
	}

	/**
	 * Run a callback with wp_send_json_* ending in WPDieException instead of die().
	 *
	 * Outside an AJAX request, wp_send_json_error()/success() call die() and stop the suite.
	 *
	 * @param callable():void $callback The callback that may call wp_send_json_*.
	 */
	private function with_ajax_die_handler( callable $callback ): void {
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter(
			'wp_die_ajax_handler',
			static function (): \Closure {
				return static function ( $message = '' ): void {
					throw new \WPDieException( (string) $message );
				};
			}
		);

		try {
			$callback();
		} finally {
			remove_filter( 'wp_doing_ajax', '__return_true' );
			remove_all_filters( 'wp_die_ajax_handler' );
		}
	}

	/**
	 * The copy sent to telemetry.wpgraphql.com leaves out the site's admin email address and an
	 * administrator's name, and Appsero's own request is sent unchanged.
	 */
	public function testTheTelemetryCopyLeavesOutTheAdminEmailAndName(): void {
		$sent    = [];
		$capture = static function ( $preempt, $args, $url ) use ( &$sent ): array {
			if ( false !== strpos( $url, 'api.appsero.com' ) || false !== strpos( $url, 'telemetry.wpgraphql.com' ) ) {
				$sent[ $url ] = $args['body'] ?? null;
			}

			return [
				'headers'  => [],
				'body'     => '',
				'response' => [
					'code'    => 200,
					'message' => 'OK',
				],
				'cookies'  => [],
			];
		};
		add_filter( 'pre_http_request', $capture, 0, 3 );

		// The plugin's own hash, so its mirror sends a copy of the check-in.
		$client = new \Appsero\Client( 'cd0d1172-95a0-4460-a36a-2c303807c9ef', 'WPGraphQL', WPGRAPHQL_PLUGIN_FILE );
		$client->insights()->send_tracking_data( true );

		remove_filter( 'pre_http_request', $capture, 0 );

		$this->assertSame(
			[
				'https://api.appsero.com/track',
				'https://telemetry.wpgraphql.com/api/appsero/track',
			],
			array_keys( $sent )
		);

		$appsero = $sent['https://api.appsero.com/track'];
		$copy    = $sent['https://telemetry.wpgraphql.com/api/appsero/track'];

		$this->assertIsArray( $appsero );
		$this->assertSame( get_option( 'admin_email' ), $appsero['admin_email'] );
		$this->assertArrayHasKey( 'first_name', $appsero );
		$this->assertArrayHasKey( 'last_name', $appsero );

		// Everything else in the copy is the same as what Appsero received.
		unset( $appsero['admin_email'], $appsero['first_name'], $appsero['last_name'] );
		$this->assertSame( $appsero, $copy );
	}
}
