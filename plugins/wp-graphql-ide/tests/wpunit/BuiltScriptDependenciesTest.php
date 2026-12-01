<?php
/**
 * Tests that the IDE's built scripts can load on every WordPress version it supports.
 *
 * The IDE's bundles are built with @wordpress/scripts, which declares the WordPress
 * script handles each one needs in its build/*.asset.php file, such as
 * `react-jsx-runtime` (WordPress 6.6+). WordPress skips a script whose dependency
 * isn't registered, so a handle the oldest supported WordPress doesn't have leaves
 * the IDE blank there. CI runs this suite on the oldest WordPress the IDE supports,
 * so a missing handle fails the build instead of shipping.
 *
 * @package WPGraphQLIDE
 */

namespace Tests\WPGraphQLIDE;

class BuiltScriptDependenciesTest extends \Codeception\TestCase\WPTestCase {

	public function test_every_handle_the_built_scripts_depend_on_is_registered(): void {
		$asset_files = array_merge(
			glob( WPGRAPHQL_IDE_PLUGIN_DIR_PATH . 'build/*.asset.php' ) ?: [],
			glob( WPGRAPHQL_IDE_PLUGIN_DIR_PATH . 'plugins/*/build/*.asset.php' ) ?: []
		);

		if ( empty( $asset_files ) ) {
			$this->markTestSkipped( 'The IDE is not built. Run `npm run -w @wpgraphql/wp-graphql-ide build` first.' );
		}

		$scripts = wp_scripts();

		$missing = [];
		foreach ( $asset_files as $asset_file ) {
			$asset = include $asset_file;
			foreach ( $asset['dependencies'] as $handle ) {
				if ( ! $scripts->query( $handle, 'registered' ) ) {
					$missing[] = str_replace( WPGRAPHQL_IDE_PLUGIN_DIR_PATH, '', $asset_file ) . ': ' . $handle;
				}
			}
		}

		$this->assertSame( [], $missing, 'Script handles the built IDE scripts depend on but this WordPress version does not register.' );
	}
}
