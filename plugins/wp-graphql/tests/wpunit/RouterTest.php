<?php

use lucatume\WPBrowser\TestCase\WPTestCase;

class RouterTest extends WPTestCase {

	public function setUp(): void {
		parent::setUp();

		/**
		 * This function was deprecated in WP6.4, but is used by TT1.
		 * We unhook `the_block_template_skip_link`here so we don't need to litter the tests with `->setExpectedDeprecated()` calls that are irrelevant to the plugin's or tests' usage of apply_filters( 'wp_footer' ).
		 *
		 * @todo Remove this once we no longer need to test against twentytwentyone.
		 */
		if ( function_exists( 'the_block_template_skip_link' ) ) {
			remove_action( 'wp_footer', 'the_block_template_skip_link' );
		}
	}

	public function tearDown(): void {
		// your tear down methods here

		// then
		parent::tearDown();
	}

	public function testRouteEndpoint(): void {
		/**
		 * Test that the default route is set to "graphql"
		 */
		$this->assertEquals( 'graphql', apply_filters( 'graphql_endpoint', \WPGraphQL\Router::$route ) );
	}

	/**
	 * Test to make sure that the rewrite rules properly include the graphql route
	 */
	public function testGraphQLRewriteRule(): void {
		global $wp_rewrite;
		$route = apply_filters( 'graphql_endpoint', \WPGraphQL\Router::$route );
		$this->assertArrayHasKey( $route . '/?$', $wp_rewrite->extra_rules_top );
	}

	public function testAddQueryVar(): void {
		$query_vars = [];
		$actual     = \WPGraphQL\Router::add_query_var( $query_vars );
		$this->assertEquals( $actual, [ apply_filters( 'graphql_endpoint', \WPGraphQL\Router::$route ) ] );
	}

	public function testGetRawData(): void {
		$router = new \WPGraphQL\Router();
		global $HTTP_RAW_POST_DATA;
		$actual = $router->get_raw_data();
		$this->assertEquals( $actual, $HTTP_RAW_POST_DATA );
	}

	public function testGetRawDataEmptyGlobal(): void {
		$router = new \WPGraphQL\Router();
		global $HTTP_RAW_POST_DATA;
		$HTTP_RAW_POST_DATA = null;
		$actual             = $router->get_raw_data();
		$this->assertEquals( $actual, $HTTP_RAW_POST_DATA );
	}

	/**
	 * Test to make sure the router is setting the request variable
	 *
	 * @see: https://github.com/wp-graphql/wp-graphql/pull/452
	 */
	public function testRequestVariableIsSet(): void {
		/**
		 * Create the query string to pass to the $query
		 */
		$query = '
		{
			posts {
				edges {
					node {
						id
					}
				}
			}
		}';

		/**
		 * Run the GraphQL query
		 */
		$actual = do_graphql_request( $query );

		/**
		 * Filter the request data
		 */
		add_filter(
			'graphql_request_results',
			function ( $result, $schema, $operation, $request, $variables ) {
				$this->assertEquals( $query, $request );

				return true;
			}
		);

		// Cleanup
		remove_all_filters( 'graphql_request_results' );
	}

	/**
	 * Previously testSendHeader (xdebug_get_headers + @runInSeparateProcess) and testAddRewriteRule
	 * lived here; they were retired as fragile or redundant. Rewrite rules are covered by testGraphQLRewriteRule.
	 * Header content is tested below via get_response_headers() instead of sent headers.
	 */

	/**
	 * Default response headers include expected CORS, content-type, and security keys.
	 *
	 * Replaces the former testSetHeadersNoCache which relied on xdebug_get_headers() and @runInSeparateProcess.
	 */
	public function testDefaultResponseHeadersIncludeExpectedKeys(): void {
		$router_ref   = new \ReflectionClass( \WPGraphQL\Router::class );
		$request_prop = $router_ref->getProperty( 'request' );
		if ( PHP_VERSION_ID < 80100 ) {
			$request_prop->setAccessible( true );
		}
		$request_prop->setValue( null, null );

		$get_headers = $router_ref->getMethod( 'get_response_headers' );
		if ( PHP_VERSION_ID < 80100 ) {
			$get_headers->setAccessible( true );
		}
		$headers = $get_headers->invoke( null );

		$request_prop->setValue( null, null );

		$this->assertArrayHasKey( 'Access-Control-Allow-Origin', $headers );
		$this->assertSame( '*', $headers['Access-Control-Allow-Origin'] );
		$this->assertArrayHasKey( 'Content-Type', $headers );
		$this->assertStringContainsString( 'application/json', $headers['Content-Type'] );
		$this->assertArrayHasKey( 'X-Robots-Tag', $headers );
		$this->assertSame( 'noindex', $headers['X-Robots-Tag'] );
		$this->assertArrayHasKey( 'X-Content-Type-Options', $headers );
		$this->assertSame( 'nosniff', $headers['X-Content-Type-Options'] );
		$this->assertArrayHasKey( 'Access-Control-Allow-Headers', $headers );
		$this->assertStringContainsString( 'Authorization', $headers['Access-Control-Allow-Headers'] );
		$this->assertArrayHasKey( 'X-GraphQL-URL', $headers );
	}

	/**
	 * When graphql_send_nocache_headers filter returns true, response headers include Cache-Control no-cache.
	 *
	 * Replaces the former testSetHeadersWithCache which relied on xdebug_get_headers() and @runInSeparateProcess.
	 */
	public function testFilterGraphqlSendNocacheHeadersForcesNoCacheHeaders(): void {
		add_filter( 'graphql_send_nocache_headers', '__return_true' );

		$router_ref   = new \ReflectionClass( \WPGraphQL\Router::class );
		$request_prop = $router_ref->getProperty( 'request' );
		if ( PHP_VERSION_ID < 80100 ) {
			$request_prop->setAccessible( true );
		}
		$request_prop->setValue( null, null );

		$get_headers = $router_ref->getMethod( 'get_response_headers' );
		if ( PHP_VERSION_ID < 80100 ) {
			$get_headers->setAccessible( true );
		}
		$headers = $get_headers->invoke( null );

		$request_prop->setValue( null, null );
		remove_filter( 'graphql_send_nocache_headers', '__return_true' );

		$this->assertArrayHasKey( 'Cache-Control', $headers );
		$this->assertStringContainsString( 'no-cache', $headers['Cache-Control'] );
	}

	/**
	 * Every response varies on X-GraphQL-Preview, so caches key previewed and published
	 * responses separately, and a request carrying preview context is marked no-store,
	 * so no cache may hold a previewed response at all.
	 */
	public function testPreviewContextCacheHeaders(): void {
		$router_ref   = new \ReflectionClass( \WPGraphQL\Router::class );
		$request_prop = $router_ref->getProperty( 'request' );
		if ( PHP_VERSION_ID < 80100 ) {
			$request_prop->setAccessible( true );
		}
		$get_headers = $router_ref->getMethod( 'get_response_headers' );
		if ( PHP_VERSION_ID < 80100 ) {
			$get_headers->setAccessible( true );
		}

		// Without preview context: the Vary axis is always announced; no-store is not forced.
		$request_prop->setValue( null, null );
		$headers = $get_headers->invoke( null );

		$this->assertArrayHasKey( 'Vary', $headers );
		$this->assertStringContainsString( 'X-GraphQL-Preview', $headers['Vary'] );
		$this->assertTrue(
			! isset( $headers['Cache-Control'] ) || false === strpos( $headers['Cache-Control'], 'no-store' ),
			'A request without preview context must not be forced to no-store'
		);

		// With preview context on the request: the response must be no-store.
		$request                       = new \WPGraphQL\Request();
		$request->app_context->preview = [
			'databaseId'              => 1,
			'revisionDatabaseId'      => 0,
			'featuredImageDatabaseId' => null,
			'nonce'                   => null,
		];
		$request_prop->setValue( null, $request );

		$headers = $get_headers->invoke( null );

		$request_prop->setValue( null, null );

		$this->assertStringContainsString( 'X-GraphQL-Preview', $headers['Vary'] );
		$this->assertArrayHasKey( 'Cache-Control', $headers );
		$this->assertSame( 'no-store, private', $headers['Cache-Control'], 'A response to a request carrying preview context must never be stored by any cache' );
	}

	/**
	 * Test that content rendering still works correctly with Router-level output buffering
	 */
	public function testContentRenderingWorksWithRouterOutputBuffering(): void {
		// Add a filter that modifies content (this should still work)
		add_filter( 'the_content', function( $content ): string {
			return $content . '<p>This content was filtered and should appear in the response.</p>';
		});

		// Create a test post
		$post_id = $this->factory->post->create([
			'post_title' => 'Test Post for Content Rendering',
			'post_content' => 'Original content',
			'post_status' => 'publish'
		]);

		$query = '
		query postById( $id: ID! ) {
			post( id: $id, idType: DATABASE_ID ) {
				databaseId
				content
			}
		}
		';

		$actual = graphql([
			'query'     => $query,
			'variables' => [
				'id' => $post_id,
			],
		]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'post', $actual['data'] );

		// Verify content filtering still works (content should contain our filtered text)
		$content = $actual['data']['post']['content'];
		$this->assertStringContainsString( 'This content was filtered and should appear in the response.', $content );

		// Cleanup
		remove_all_filters( 'the_content' );
	}

	/**
	 * Test that plugins outputting HTML during wp_head action don't break GraphQL responses
	 * Some plugins hook into wp_head even during AJAX/API requests
	 */
	public function testWpHeadOutputDoesNotBreakGraphQLResponse(): void {
		add_action( 'wp_head', function(): void {
			echo '<meta name="test-plugin" content="should-not-break-graphql">';
			echo '<script>window.testPlugin = true;</script>';
		});

		// Trigger wp_head during GraphQL execution (some plugins do this)
		add_action( 'graphql_execute', function(): void {
			ob_start();
			do_action( 'wp_head' );
			$output = ob_get_clean();
			// Normally this would break the response, but Router-level buffering should handle it
			if ( $output ) {
				echo $output; // This would normally corrupt JSON
			}
		});

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );
	}

	/**
	 * Test that plugins outputting HTML during wp_footer action don't break GraphQL responses
	 */
	public function testWpFooterOutputDoesNotBreakGraphQLResponse(): void {
		add_action( 'wp_footer', function(): void {
			echo '<script>console.log("Footer script that should not break GraphQL");</script>';
			echo '<!-- Footer comment -->';
		});

		// Some plugins trigger wp_footer during API requests
		add_action( 'graphql_execute', function(): void {
			ob_start();
			do_action( 'wp_footer' );
			$output = ob_get_clean();
			if ( $output ) {
				echo $output; // This would normally corrupt JSON
			}
		});

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );
		remove_all_actions( 'wp_footer' );
		remove_all_actions( 'graphql_execute' );
	}

	/**
	 * Test that plugins outputting HTML during admin_notices don't break GraphQL responses
	 * Some plugins show admin notices even during AJAX/API requests
	 */
	public function testAdminNoticesOutputDoesNotBreakGraphQLResponse(): void {
		add_action( 'admin_notices', function(): void {
			echo '<div class="notice notice-error"><p>This admin notice should not break GraphQL!</p></div>';
		});

		// Some plugins trigger admin_notices during API requests
		add_action( 'graphql_execute', function(): void {
			ob_start();
			do_action( 'admin_notices' );
			$output = ob_get_clean();
			if ( $output ) {
				echo $output; // This would normally corrupt JSON
			}
		});

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'graphql_execute' );
	}

	/**
	 * Test that plugins outputting during WordPress shutdown don't break GraphQL responses
	 */
	public function testShutdownOutputDoesNotBreakGraphQLResponse(): void {
		add_action( 'shutdown', function(): void {
			echo '<!-- Shutdown output that should not break GraphQL -->';
			echo '<script>console.log("Shutdown script");</script>';
		});

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_actions( 'shutdown' );
	}

	/**
	 * Test multiple simultaneous sources of HTML output don't break GraphQL responses
	 */
	public function testMultipleOutputSourcesDoNotBreakGraphQLResponse(): void {
		// Multiple sources of unwanted output
		add_action( 'wp_enqueue_scripts', function(): void {
			wp_print_inline_script_tag( 'window.plugin1 = true;' );
			echo '<script>window.plugin2 = true;</script>';
			echo '<!-- Plugin comment -->';
		});

		add_action( 'graphql_execute', function(): void {
			echo '<div>Debug output from plugin</div>';
			wp_print_inline_script_tag( 'console.log("Debug script");' );
		});

		add_filter( 'wp_die_handler', function(): \Closure {
			return function( $message ): void {
				echo '<div class="wp-die-message">' . $message . '</div>';
			};
		});

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_actions( 'wp_enqueue_scripts' );
		remove_all_actions( 'graphql_execute' );
		remove_all_filters( 'wp_die_handler' );
	}

	/**
	 * Test plugins outputting HTML during WPGraphQL-specific lifecycle hooks
	 * These are the "hidden" cases where plugins think they're only affecting theme layer
	 */

	/**
	 * Test plugins outputting HTML during graphql_init action
	 */
	public function testGraphqlInitOutputDoesNotBreakResponse(): void {
		add_action( 'graphql_init', function(): void {
			echo '<script>console.log("Plugin initializing during GraphQL init");</script>';
			echo '<!-- Debug: GraphQL plugin loaded -->';
		});

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_actions( 'graphql_init' );
	}

	/**
	 * Test plugins outputting HTML during init_graphql_request action
	 */
	public function testInitGraphqlRequestOutputDoesNotBreakResponse(): void {
		add_action( 'init_graphql_request', function(): void {
			echo '<div class="graphql-debug">Initializing GraphQL request</div>';
			wp_print_inline_script_tag( 'window.graphqlRequestInit = true;' );
		});

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_actions( 'init_graphql_request' );
	}

	/**
	 * Test plugins outputting HTML during graphql_before_resolve_field action
	 */
	public function testGraphqlBeforeResolveFieldOutputDoesNotBreakResponse(): void {
		add_action( 'graphql_before_resolve_field', function( $source, $args, $context, $info ): void {
			// Plugin trying to debug field resolution
			if ( 'title' === $info->fieldName ) {
				echo '<span class="field-debug">Resolving title field</span>';
				echo '<!-- Field: ' . $info->fieldName . ' -->';
			}
		}, 10, 4);

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_actions( 'graphql_before_resolve_field' );
	}

	/**
	 * Test plugins outputting HTML during graphql_after_resolve_field action
	 */
	public function testGraphqlAfterResolveFieldOutputDoesNotBreakResponse(): void {
		add_action( 'graphql_after_resolve_field', function( $source, $args, $context, $info, $field_resolver, $type_name, $field_key, $field, $result ): void {
			// Plugin trying to log field resolution results
			if ( 'title' === $field_key ) {
				echo '<div class="field-result">Field resolved: ' . esc_html($result) . '</div>';
				wp_print_inline_script_tag( 'console.log("Field resolved: ' . $field_key . '");' );
			}
		}, 10, 9);

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_actions( 'graphql_after_resolve_field' );
	}

	/**
	 * Test plugins outputting HTML during graphql_execute action
	 */
	public function testGraphqlExecuteOutputDoesNotBreakResponse(): void {
		add_action( 'graphql_execute', function( $response, $schema, $operation, $query, $variables, $request ): void {
			// Plugin trying to log GraphQL execution
			echo '<div class="graphql-execution-log">';
			echo 'Operation: ' . esc_html($operation) . '<br>';
			echo 'Query: ' . esc_html(substr($query, 0, 50)) . '...<br>';
			echo '</div>';
			wp_print_inline_script_tag( 'console.log("GraphQL executed: ' . $operation . '");' );
		}, 10, 6);

		$query = '
		query TestQuery {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql([
			'query' => $query,
			'operationName' => 'TestQuery'
		]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_actions( 'graphql_execute' );
	}

	/**
	 * Test plugins outputting HTML during graphql_process_http_request action
	 */
	public function testGraphqlProcessHttpRequestOutputDoesNotBreakResponse(): void {
		add_action( 'graphql_process_http_request', function(): void {
			// Plugin trying to add analytics or tracking during HTTP requests
			echo '<script async src="https://www.googletagmanager.com/gtag/js?id=GA_TRACKING_ID"></script>';
			echo '<script>window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag("js", new Date()); gtag("config", "GA_TRACKING_ID");</script>';
			echo '<!-- GraphQL HTTP request processed -->';
		});

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_actions( 'graphql_process_http_request' );
	}

	/**
	 * Test plugins outputting HTML during graphql_response_set_headers action
	 */
	public function testGraphqlResponseSetHeadersOutputDoesNotBreakResponse(): void {
		add_action( 'graphql_response_set_headers', function( $headers ): void {
			// Plugin trying to add debugging info when headers are set
			echo '<div class="headers-debug">Setting GraphQL response headers</div>';
			echo '<pre>' . print_r($headers, true) . '</pre>';
		});

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_actions( 'graphql_response_set_headers' );
	}

	/**
	 * No-cache headers should be sent for authenticated requests.
	 *
	 * When the Router has a Request with an authenticated viewer, get_response_headers()
	 * should include no-cache headers so authenticated responses are not cached.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/3340
	 */
	public function testNoCacheHeadersSentWhenRequestHasAuthenticatedViewer(): void {
		$user_id = $this->factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $user_id );

		$request = new \WPGraphQL\Request( [ 'query' => '{ __typename }' ] );
		$request->app_context->viewer = wp_get_current_user();

		$router_ref   = new \ReflectionClass( \WPGraphQL\Router::class );
		$request_prop = $router_ref->getProperty( 'request' );
		if ( PHP_VERSION_ID < 80100 ) {
			$request_prop->setAccessible( true );
		}
		$request_prop->setValue( null, $request );

		$get_headers = $router_ref->getMethod( 'get_response_headers' );
		if ( PHP_VERSION_ID < 80100 ) {
			$get_headers->setAccessible( true );
		}
		$headers = $get_headers->invoke( null );

		$request_prop->setValue( null, null );
		wp_set_current_user( 0 );

		$this->assertArrayHasKey( 'Cache-Control', $headers );
		$this->assertStringContainsString( 'no-cache', $headers['Cache-Control'] );
	}

	/**
	 * When no Request exists, no-cache headers fall back to is_user_logged_in().
	 */
	public function testNoCacheHeadersFallbackToIsUserLoggedInWhenNoRequest(): void {
		$router_ref   = new \ReflectionClass( \WPGraphQL\Router::class );
		$request_prop = $router_ref->getProperty( 'request' );
		if ( PHP_VERSION_ID < 80100 ) {
			$request_prop->setAccessible( true );
		}
		$request_prop->setValue( null, null );

		$get_headers = $router_ref->getMethod( 'get_response_headers' );
		if ( PHP_VERSION_ID < 80100 ) {
			$get_headers->setAccessible( true );
		}

		wp_set_current_user( 0 );
		$headers_guest = $get_headers->invoke( null );
		$this->assertArrayNotHasKey( 'Cache-Control', $headers_guest );

		$user_id = $this->factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $user_id );
		$headers_auth = $get_headers->invoke( null );
		wp_set_current_user( 0 );

		$this->assertArrayHasKey( 'Cache-Control', $headers_auth );
		$this->assertStringContainsString( 'no-cache', $headers_auth['Cache-Control'] );

		$request_prop->setValue( null, null );
	}

	/**
	 * Test plugins outputting HTML using graphql_schema filter
	 */
	public function testGraphqlSchemaFilterOutputDoesNotBreakResponse(): void {
		add_filter( 'graphql_schema', function( $schema, $app_context ) {
			// Plugin trying to debug schema during filtering
			echo '<div class="schema-debug">Schema filtered for GraphQL</div>';
			echo '<!-- Schema types: ' . count($schema->getTypeMap()) . ' -->';
			return $schema;
		}, 10, 2);

		$query = '
		query {
			posts(first: 1) {
				nodes {
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Cleanup
		remove_all_filters( 'graphql_schema' );
	}

	/**
	 * Test plugins outputting HTML during mutation-specific hooks
	 */
	public function testGraphqlMutationHooksOutputDoesNotBreakResponse(): void {
		// Set up user with proper capabilities
		wp_set_current_user( $this->factory()->user->create( [
			'role' => 'administrator'
		] ) );

		// Hook into post mutation hooks that plugins might use for debugging
		add_action( 'graphql_post_object_mutation_update_additional_data', function( $post_id, $input, $post_type_object, $mutation_name ): void {
			echo '<div class="mutation-debug">Post mutation: ' . $mutation_name . ' for post ' . $post_id . '</div>';
			wp_print_inline_script_tag( 'console.log("Post mutated: ' . $post_id . '");' );
		}, 10, 4);

		// Create a simple post to test mutation
		$mutation = '
		mutation CreatePost($input: CreatePostInput!) {
			createPost(input: $input) {
				post {
					databaseId
					title
				}
			}
		}
		';

		$variables = [
			'input' => [
				'title' => 'Test Post for Mutation Output',
				'content' => 'Test content',
				'status' => 'PUBLISH',
				'clientMutationId' => 'test123'
			]
		];

		$actual = graphql([
			'query' => $mutation,
			'variables' => $variables
		]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'createPost', $actual['data'] );

		// Cleanup
		remove_all_actions( 'graphql_post_object_mutation_update_additional_data' );
	}

	/**
	 * Test plugins outputting HTML during complex nested scenarios
	 * This simulates real-world scenarios where multiple plugins might be outputting
	 */
	public function testComplexNestedWPGraphQLHooksOutputDoesNotBreakResponse(): void {
		// Create some test posts to ensure we have data to query
		$this->factory()->post->create_many( 3, [
			'post_status' => 'publish'
		] );

		// Multiple plugins hooking into various WPGraphQL lifecycle events
		add_action( 'init_graphql_request', function(): void {
			echo '<script>window.debugPlugin1 = "init_request";</script>';
		});

		add_action( 'graphql_before_resolve_field', function( $source, $args, $context, $info ): void {
			if ( 'posts' === $info->fieldName ) {
				echo '<div class="query-debug">Resolving posts connection</div>';
			}
		}, 10, 4);

		add_filter( 'graphql_pre_return_field_from_model', function( $result, $field_name, $model_name ) {
			if ( 'title' === $field_name ) {
				echo '<span class="field-filter">Filtering ' . $field_name . ' from ' . $model_name . '</span>';
			}
			return $result;
		}, 10, 3);

		add_action( 'graphql_after_resolve_field', function( $source, $args, $context, $info ): void {
			if ( 'title' === $info->fieldName ) {
				echo '<!-- Title field resolved -->';
				wp_print_inline_script_tag( 'console.log("Title resolved");' );
			}
		}, 10, 4);

		add_action( 'graphql_execute', function(): void {
			echo '<div class="execution-complete">GraphQL execution completed</div>';
		});

		$query = '
		query {
			posts(first: 2) {
				nodes {
					databaseId
					title
					content
				}
			}
		}
		';

		$actual = graphql(['query' => $query]);

		$this->assertIsArray( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertArrayHasKey( 'posts', $actual['data'] );

		// Verify we got the expected data structure despite all the HTML output
		$this->assertIsArray( $actual['data']['posts']['nodes'] );
		$this->assertGreaterThan( 0, count($actual['data']['posts']['nodes']) );

		// Cleanup
		remove_all_actions( 'init_graphql_request' );
		remove_all_actions( 'graphql_before_resolve_field' );
		remove_all_filters( 'graphql_pre_return_field_from_model' );
		remove_all_actions( 'graphql_after_resolve_field' );
		remove_all_actions( 'graphql_execute' );
	}

	/**
	 * This tests the WPGraphQL Router resolving HTTP requests.
	 */
	// public function testResolveRequest() {
	//
	// **
	// * Create a test a query
	// */
	// $this->factory->post->create( [
	// 'post_title'  => 'test',
	// 'post_status' => 'publish',
	// ] );
	//
	// **
	// * Filter the request data
	// */
	// add_filter( 'graphql_request_data', function( $data ) {
	// $data['query']         = 'query getPosts($first:Int){ posts(first:$first){ edges{ node{ id } } } }';
	// $data['variables']     = [ 'first' => 1 ];
	// $data['operationName'] = 'getPosts';
	//
	// return $data;
	// } );
	//
	// **
	// * Set the query var to "graphql" so we can mock like we're visiting the endpoint via
	// */
	// set_query_var( 'graphql', true );
	// $GLOBALS['wp']->query_vars['graphql'] = true;
	//
	// **
	// * Instantiate the router
	// */
	// $router = new \WPGraphQL\Router();
	//
	// **
	// * Process the request using our filtered data
	// */
	// $router::resolve_http_request();
	//
	// **
	// * Make sure the constant gets defined when it's a GraphQL Request
	// */
	// $this->assertTrue( defined( 'GRAPHQL_HTTP_REQUEST' ) );
	// $this->assertEquals( true, GRAPHQL_HTTP_REQUEST );
	//
	// **
	// * Make sure the actions we expect to be firing are firing
	// */
	// $this->assertNotFalse( did_action( 'graphql_process_http_request' ) );
	// $this->assertNotFalse( did_action( 'graphql_process_http_request_response' ) );
	//
	// }
	//
	// public function testResolveHttpRequestWithJsonVariables() {
	//
	// **
	// * Create a test a query
	// */
	// $this->factory->post->create( [
	// 'post_title'  => 'test',
	// 'post_status' => 'publish',
	// ] );
	//
	// **
	// * Filter the request data
	// */
	// add_filter( 'graphql_request_data', function( $data ) {
	// $data['query']         = 'query getPosts($first:Int){ posts(first:$first){ edges{ node{ id } } } }';
	// $data['variables']     = wp_json_encode( [ 'first' => 1 ] );
	// $data['operationName'] = 'getPosts';
	//
	// return $data;
	// } );
	//
	// **
	// * Set the query var to "graphql" so we can mock like we're visiting the endpoint via
	// */
	// set_query_var( 'graphql', true );
	// $GLOBALS['wp']->query_vars['graphql'] = true;
	//
	// **
	// * Instantiate the router
	// */
	// $router = new \WPGraphQL\Router();
	//
	// **
	// * Process the request using our filtered data
	// */
	// $router::resolve_http_request();
	//
	// **
	// * Make sure the constant gets defined when it's a GraphQL Request
	// */
	// $this->assertTrue( defined( 'GRAPHQL_HTTP_REQUEST' ) );
	// $this->assertEquals( true, GRAPHQL_HTTP_REQUEST );
	//
	// **
	// * Make sure the actions we expect to be firing are firing
	// */
	// $this->assertNotFalse( did_action( 'graphql_process_http_request' ) );
	// $this->assertNotFalse( did_action( 'graphql_process_http_request_response' ) );
	//
	// }
	//
	// **
	// * This tests the resolve_http_request method for a route that's not the
	// * /graphql endpoint to make sure that graphql isn't improperly initiated
	// * when it's not supposed to be.
	// */
	// public function testResolveHttpRequestWrongQueryVars() {
	//
	// set_query_var( 'graphql', false );
	// $GLOBALS['wp']->query_vars['graphql'] = false;
	//
	// **
	// * Instantiate the router
	// */
	// $router = new \WPGraphQL\Router();
	//
	// **
	// * Process the request using our filtered data
	// */
	// $this->assertNull( $router::resolve_http_request() );
	//
	// }
	//
	// public function testResolveHttpRequestWithEmptyQuery() {
	//
	// **
	// * Filter the request data
	// */
	// add_filter( 'graphql_request_data', function( $data ) {
	// $data['query']         = null;
	// $data['variables']     = null;
	// $data['operationName'] = null;
	//
	// return $data;
	// } );
	//
	// **
	// * Set the query var to "graphql" so we can mock like we're visiting the endpoint via
	// */
	// set_query_var( 'graphql', true );
	// $GLOBALS['wp']->query_vars['graphql'] = true;
	//
	// **
	// * Instantiate the router
	// */
	// $router = new \WPGraphQL\Router();
	//
	// **
	// * Process the request using our filtered data
	// */
	// $router::resolve_http_request();
	//
	// **
	// * Make sure the constant gets defined when it's a GraphQL Request
	// */
	// $this->assertTrue( defined( 'GRAPHQL_HTTP_REQUEST' ) );
	// $this->assertEquals( true, GRAPHQL_HTTP_REQUEST );
	//
	// **
	// * Make sure the actions we expect to be firing are firing
	// */
	// $this->assertNotFalse( did_action( 'graphql_process_http_request' ) );
	// $this->assertNotFalse( did_action( 'graphql_process_http_request_response' ) );
	//
	// }
}
