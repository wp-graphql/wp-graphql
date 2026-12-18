<?php

/**
 * The HTTP headers the Router sends from the response's cache policy.
 *
 * @see https://github.com/wp-graphql/wp-graphql/issues/4738
 */
class RouterCachePolicyHeadersTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * @var \ReflectionProperty
	 */
	private $request_prop;

	/**
	 * @var \ReflectionMethod
	 */
	private $get_headers;

	/**
	 * @var \ReflectionProperty
	 */
	private $debug_message_prop;

	public function setUp(): void {
		parent::setUp();

		$router_ref         = new \ReflectionClass( \WPGraphQL\Router::class );
		$this->request_prop = $router_ref->getProperty( 'request' );
		$this->get_headers  = $router_ref->getMethod( 'get_response_headers' );

		$this->debug_message_prop = $router_ref->getProperty( 'cache_policy_debug_message' );

		if ( PHP_VERSION_ID < 80100 ) {
			$this->request_prop->setAccessible( true );
			$this->get_headers->setAccessible( true );
			$this->debug_message_prop->setAccessible( true );
		}

		wp_set_current_user( 0 );
	}

	public function tearDown(): void {
		$this->request_prop->setValue( null, null );
		$this->debug_message_prop->setValue( null, null );
		wp_set_current_user( 0 );
		parent::tearDown();
	}

	/**
	 * Builds the response headers for a request.
	 *
	 * @return array<string,string>
	 */
	private function headers_for( ?\WPGraphQL\Request $request ): array {
		$this->request_prop->setValue( null, $request );

		return $this->get_headers->invoke( null );
	}

	public function testAnUnrestrictedResponseSendsNoCacheControl() {
		$headers = $this->headers_for( new \WPGraphQL\Request() );

		$this->assertArrayNotHasKey( 'Cache-Control', $headers, 'Nothing restricted it, so core sends what it always has' );
		$this->assertSame( 'X-GraphQL-Preview', $headers['Vary'] );
	}

	public function testLifetimesAreSentFromThePolicy() {
		$request = new \WPGraphQL\Request();
		$request->get_cache_policy()->max_age( 60, 'saved document', 3600 );

		$headers = $this->headers_for( $request );

		$this->assertSame( 'max-age=60, s-maxage=3600', $headers['Cache-Control'] );
		$this->assertTrue( $request->get_cache_policy()->is_final(), 'Building the headers makes the response policy final' );
	}

	public function testNoStoreIsSentFromThePolicy() {
		$request = new \WPGraphQL\Request();
		$request->get_cache_policy()->no_store( 'guest cart' );

		$headers = $this->headers_for( $request );

		$this->assertSame( 'no-store', $headers['Cache-Control'] );
	}

	public function testVaryHeadersFromThePolicyFollowThePreviewHeader() {
		$request = new \WPGraphQL\Request();
		$request->get_cache_policy()
			->vary( 'X-GraphQL-Locale' )
			->vary( 'x-graphql-preview' );

		$headers = $this->headers_for( $request );

		$this->assertSame( 'X-GraphQL-Preview, X-GraphQL-Locale', $headers['Vary'] );
	}

	public function testTheNoCacheHeadersWinForAnAuthenticatedViewer() {
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );

		$request = new \WPGraphQL\Request();
		$request->get_cache_policy()->max_age( 600, 'saved document' );

		$headers = $this->headers_for( $request );

		$this->assertSame( wp_get_nocache_headers()['Cache-Control'], $headers['Cache-Control'], 'WordPress\'s no-cache headers are stricter than any lifetime' );
	}

	public function testAResponseCanBeQueriedAsStorableThroughTheAccessFunctions() {
		$request = new \WPGraphQL\Request();
		$this->request_prop->setValue( null, $request );

		$this->assertTrue( graphql_response_is_storable() );
		$this->assertTrue( graphql_response_is_shared_cacheable() );

		$request->get_cache_policy()->make_private( 'viewer-specific' );
		$this->assertTrue( graphql_response_is_storable() );
		$this->assertFalse( graphql_response_is_shared_cacheable() );

		$request->get_cache_policy()->no_store( 'guest cart' );
		$this->assertFalse( graphql_response_is_storable() );

		$this->request_prop->setValue( null, null );
		$this->assertFalse( graphql_response_is_storable(), 'No HTTP request, no response to store' );
		$this->assertFalse( graphql_response_is_shared_cacheable() );
	}

	public function testAFilterThatWeakensThePolicyIsReportedWhenDebugging() {
		$request = new \WPGraphQL\Request();
		$request->get_cache_policy()->no_store( 'guest cart' );

		$weaken = static function ( $headers ) {
			$headers['Cache-Control'] = 'max-age=600';
			return $headers;
		};
		add_filter( 'graphql_response_headers_to_send', $weaken );

		$headers = $this->headers_for( $request );

		remove_filter( 'graphql_response_headers_to_send', $weaken );

		$this->assertSame( 'max-age=600', $headers['Cache-Control'], 'The filter still has the last word' );

		$message = $this->debug_message_prop->getValue();
		$this->assertIsString( $message );
		$this->assertStringContainsString( 'no-store', $message );
		$this->assertStringContainsString( 'max-age=600', $message );
		$this->assertStringContainsString( 'guest cart', $message );
	}

	public function testAFilterThatKeepsThePolicyIsNotReported() {
		$request = new \WPGraphQL\Request();
		$request->get_cache_policy()->make_private( 'viewer-specific' );

		$stricter = static function ( $headers ) {
			$headers['Cache-Control'] = 'no-store';
			return $headers;
		};
		add_filter( 'graphql_response_headers_to_send', $stricter );

		$this->headers_for( $request );

		remove_filter( 'graphql_response_headers_to_send', $stricter );

		$this->assertNull( $this->debug_message_prop->getValue() );
	}
}
