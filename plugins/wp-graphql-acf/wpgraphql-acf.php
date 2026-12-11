<?php
/**
 * Plugin Name: WPGraphQL for ACF
 * Description: WPGraphQL for ACF seamlessly integrates Advanced Custom Fields with WPGraphQL.
 * Author: WPGraphQL
 * Author URI: https://www.wpgraphql.com
 * Version: 3.3.0
 * Text Domain: wpgraphql-acf
 * Requires PHP: 7.3
 * Requires at least: 5.9
 * Tested up to: 7.0
 * License: GPL-3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Requires Plugins: wp-graphql
 * Requires WPGraphQL: 1.29
 * WPGraphQL tested up to: 2.0.0
 *
 * @package  WPGraphQL\ACF
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WPGraphQLAcf' ) ) {
	require_once __DIR__ . '/src/WPGraphQLAcf.php';
}

// If this file doesn't exist, the plugin was likely installed from Composer
// and the autoloader is included in the parent project
if ( file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';
}

if ( ! defined( 'WPGRAPHQL_FOR_ACF_VERSION' ) ) {
	define( 'WPGRAPHQL_FOR_ACF_VERSION', '3.3.0' );
}

if ( ! defined( 'WPGRAPHQL_FOR_ACF_VERSION_WPGRAPHQL_REQUIRED_MIN_VERSION' ) ) {
	define( 'WPGRAPHQL_FOR_ACF_VERSION_WPGRAPHQL_REQUIRED_MIN_VERSION', '1.14.4' );
}

if ( ! defined( 'WPGRAPHQL_FOR_ACF_VERSION_PLUGIN_DIR' ) ) {
	define( 'WPGRAPHQL_FOR_ACF_VERSION_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! function_exists( 'graphql_acf_init' ) ) {
	/**
	 * Function that instantiates the plugins main class
	 *
	 * @return void
	 */
	function graphql_acf_init() {
		$wp_graphql_acf = new \WPGraphQLAcf();
		// Check for ACF once the active theme is loaded, so ACF bundled in a theme is found too.
		// Priority 5 is before WPGraphQL fires graphql_init (after_setup_theme, priority 10),
		// and every other hook init() adds fires on init or later, so none of them is missed.
		add_action( 'after_setup_theme', [ $wp_graphql_acf, 'init' ], 5 );
	}

	/**
	 * Load plugin text domain at init so translations are loaded at the correct time (WordPress 6.7+).
	 * Prevents _load_textdomain_just_in_time "triggered too early" notice.
	 *
	 * @return void
	 */
	function graphql_acf_load_textdomain() {
		load_plugin_textdomain(
			'wpgraphql-acf',
			false,
			dirname( plugin_basename( __FILE__ ) ) . '/languages'
		);
	}
	add_action( 'init', 'graphql_acf_load_textdomain', 0 );
}
graphql_acf_init();

/**
 * Initialize the plugin tracker
 *
 * @return void
 */
function graphql_acf_init_appsero_telemetry() {
	// If the class doesn't exist, or code is being scanned by PHPSTAN, move on.
	if ( ! class_exists( 'Appsero\Client' ) || defined( 'PHPSTAN' ) ) {
		return;
	}

	$client   = new Appsero\Client( '4988d797-77ee-4201-84ce-1d610379f843', 'WPGraphQL for Advanced Custom Fields', __FILE__ );
	$insights = $client->insights();

	// If the Appsero client has the add_plugin_data method, use it
	if ( method_exists( $insights, 'add_plugin_data' ) ) {
		// @phpstan-ignore-next-line
		$insights->add_plugin_data();
	}

	// @phpstan-ignore-next-line
	$insights->init();

	// Gate with this plugin's own Appsero client so an older WPGraphQL (which may already
	// define UsageTracking without gate_deactivation_feedback) cannot fatal the site.
	// @phpstan-ignore-next-line
	graphql_acf_gate_deactivation_feedback( $insights, $client->slug );
}

/**
 * Only show Appsero's deactivation feedback form (and only accept its AJAX submit) when this
 * plugin's `{slug}_allow_tracking` option is opted in.
 *
 * @param \Appsero\Insights $insights The initialized Appsero insights instance.
 * @param string            $slug     The Appsero client slug.
 */
function graphql_acf_gate_deactivation_feedback( $insights, string $slug ): void {
	remove_action( 'admin_footer', [ $insights, 'deactivate_scripts' ] );
	add_action(
		'admin_footer',
		static function () use ( $insights ): void {
			if ( $insights->tracking_allowed() ) {
				$insights->deactivate_scripts();
			}
		}
	);

	$ajax_hook = 'wp_ajax_' . $slug . '_submit-uninstall-reason';
	remove_action( $ajax_hook, [ $insights, 'uninstall_reason_submission' ] );
	add_action(
		$ajax_hook,
		static function () use ( $insights ): void {
			if ( ! $insights->tracking_allowed() ) {
				wp_send_json_error( 'Usage tracking is not enabled for this site.' );
			}

			$insights->uninstall_reason_submission();
		}
	);
}

graphql_acf_init_appsero_telemetry();

/**
 * Mirror the Appsero API requests to our own telemetry server.
 *
 * @param bool|\WP_Error $preempt Whether to preempt the request.
 * @param array          $args    The arguments for the request.
 * @param string         $url     The URL for the request.
 * @return bool|\WP_Error Whether to preempt the request.
 */
add_filter(
	'pre_http_request',
	static function ( $preempt, $args, $url ) {
		if ( strpos( $url, 'api.appsero.com' ) === false ) {
			return $preempt;
		}

		// Scope: only mirror this plugin's payloads, not other Appsero plugins on the site.
		$body = is_array( $args['body'] ?? null ) ? $args['body'] : [];
		if ( ( $body['hash'] ?? null ) !== '4988d797-77ee-4201-84ce-1d610379f843' ) {
			return $preempt;
		}

		$mirror = str_replace(
			'https://api.appsero.com/',
			'https://telemetry.wpgraphql.com/api/appsero/',
			$url
		);

		// The copy sent to the WPGraphQL team leaves out the site's admin email address and an
		// administrator's name. Usage data doesn't need them, and nothing on telemetry.wpgraphql.com
		// should treat them as contact details. Appsero's own request is sent unchanged.
		unset( $body['admin_email'], $body['first_name'], $body['last_name'] );

		wp_remote_post(
			$mirror,
			array_merge(
				$args,
				[
					'body'     => $body,
					'blocking' => false,
					'timeout'  => 3,
				]
			)
		);

		return $preempt; // let the real Appsero request proceed
	},
	10,
	3
);
