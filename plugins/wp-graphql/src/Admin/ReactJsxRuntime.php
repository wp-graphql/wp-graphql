<?php

namespace WPGraphQL\Admin;

/**
 * Registers the `react-jsx-runtime` script on WordPress versions that don't provide it.
 *
 * WPGraphQL's admin scripts are built with the automatic JSX runtime, so they depend on
 * the `react-jsx-runtime` script, which WordPress only registers from 6.6 on. On older
 * versions this registers a small stand-in built on `React.createElement()`, so the
 * scripts still load. When WordPress (or another plugin) has already registered the
 * handle, this does nothing.
 *
 * @package WPGraphQL\Admin
 * @since x-release-please-version
 */
class ReactJsxRuntime {

	/**
	 * The script handle WordPress registers the JSX runtime under.
	 *
	 * @since x-release-please-version
	 */
	public const HANDLE = 'react-jsx-runtime';

	/**
	 * Registers the stand-in after WordPress registers its default scripts.
	 *
	 * @since x-release-please-version
	 */
	public static function init(): void {
		// WordPress registers its own handle on this action at the default priority.
		add_action( 'wp_default_scripts', [ self::class, 'register' ], 20 );

		// If the default scripts are already set up, the action won't fire again for them.
		if ( did_action( 'wp_default_scripts' ) ) {
			self::register( wp_scripts() );
		}
	}

	/**
	 * Registers the stand-in script if the handle isn't registered yet.
	 *
	 * @param \WP_Scripts $scripts The scripts registry.
	 *
	 * @since x-release-please-version
	 */
	public static function register( \WP_Scripts $scripts ): void {
		if ( $scripts->query( self::HANDLE, 'registered' ) ) {
			return;
		}

		$asset_path = WPGRAPHQL_PLUGIN_DIR . 'build/reactJsxRuntime.asset.php';

		if ( ! file_exists( $asset_path ) ) {
			return;
		}

		// phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable -- Path is constructed from WPGRAPHQL_PLUGIN_DIR constant + hardcoded string, validated with file_exists()
		$asset_file = include $asset_path;

		// WPGRAPHQL_PLUGIN_URL isn't defined until `init`, and the default scripts can be set up before that.
		$scripts->add(
			self::HANDLE,
			plugins_url( 'build/reactJsxRuntime.js', WPGRAPHQL_PLUGIN_FILE ),
			$asset_file['dependencies'],
			$asset_file['version']
		);
	}
}
