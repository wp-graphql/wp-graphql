<?php

use WPGraphQL\Admin\ReactJsxRuntime;

/**
 * The admin scripts are built with @wordpress/scripts, which declares the WordPress
 * script handles each bundle needs in its build/*.asset.php file. From
 * @wordpress/scripts 28 on that includes `react-jsx-runtime`, which WordPress only
 * registers from 6.6 on. A handle that isn't registered makes WordPress skip the
 * script entirely, which is how the GraphiQL IDE and Extensions page broke below
 * WordPress 6.6 in v1.30.0 (#3300).
 *
 * CI runs this suite on every WordPress version in the matrix, so the first test
 * checks the real built bundles against the oldest supported WordPress too.
 */
class ReactJsxRuntimeTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * The scripts registry before each test, restored afterwards.
	 *
	 * @var \WP_Scripts|null
	 */
	private $original_wp_scripts;

	public function setUp(): void {
		parent::setUp();
		$this->original_wp_scripts = $GLOBALS['wp_scripts'] ?? null;
	}

	public function tearDown(): void {
		$GLOBALS['wp_scripts'] = $this->original_wp_scripts;
		parent::tearDown();
	}

	/**
	 * Builds a fresh scripts registry, the way WordPress does on a new request.
	 */
	private function fresh_wp_scripts(): \WP_Scripts {
		$GLOBALS['wp_scripts'] = null;

		return wp_scripts();
	}

	public function testEveryHandleTheBuiltScriptsDependOnIsRegistered(): void {
		$asset_files = glob( WPGRAPHQL_PLUGIN_DIR . 'build/*.asset.php' );

		if ( empty( $asset_files ) ) {
			$this->markTestSkipped( 'The admin scripts are not built. Run `npm run -w @wpgraphql/wp-graphql build` first.' );
		}

		ReactJsxRuntime::init();
		$scripts = $this->fresh_wp_scripts();

		$missing = [];
		foreach ( $asset_files as $asset_file ) {
			$asset = include $asset_file;
			foreach ( $asset['dependencies'] as $handle ) {
				if ( ! $scripts->query( $handle, 'registered' ) ) {
					$missing[] = basename( $asset_file ) . ': ' . $handle;
				}
			}
		}

		$this->assertSame( [], $missing, 'Script handles the built admin scripts depend on but this WordPress version does not register.' );
	}

	public function testRegistersTheStandInWhenWordPressDoesNot(): void {
		if ( ! file_exists( WPGRAPHQL_PLUGIN_DIR . 'build/reactJsxRuntime.asset.php' ) ) {
			$this->markTestSkipped( 'The admin scripts are not built. Run `npm run -w @wpgraphql/wp-graphql build` first.' );
		}

		$scripts = $this->fresh_wp_scripts();
		$scripts->remove( ReactJsxRuntime::HANDLE );

		ReactJsxRuntime::register( $scripts );

		$registered = $scripts->query( ReactJsxRuntime::HANDLE, 'registered' );
		$this->assertInstanceOf( \_WP_Dependency::class, $registered );
		$this->assertSame( plugins_url( 'build/reactJsxRuntime.js', WPGRAPHQL_PLUGIN_FILE ), $registered->src );
		$this->assertSame( [ 'react' ], $registered->deps );
	}

	public function testLeavesAnExistingRegistrationAlone(): void {
		$scripts = $this->fresh_wp_scripts();
		$scripts->remove( ReactJsxRuntime::HANDLE );
		$scripts->add( ReactJsxRuntime::HANDLE, 'https://example.com/react-jsx-runtime.js', [ 'react' ], '1.0.0' );

		ReactJsxRuntime::register( $scripts );

		$registered = $scripts->query( ReactJsxRuntime::HANDLE, 'registered' );
		$this->assertInstanceOf( \_WP_Dependency::class, $registered );
		$this->assertSame( 'https://example.com/react-jsx-runtime.js', $registered->src );
	}
}
