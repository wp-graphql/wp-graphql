<?php

use WPGraphQL\Cache\CachePolicy;

/**
 * How a request builds its cache policies: the restrictions core adds by itself, the ones a
 * resolver adds, nested graphql() calls, batches, and what code running after an operation sees.
 *
 * @see https://github.com/wp-graphql/wp-graphql/issues/4738
 */
class RequestCachePolicyTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * Operation cache policies seen on graphql_return_response, in order.
	 *
	 * @var CachePolicy[]
	 */
	private $returned_policies = [];

	/**
	 * The last request seen on graphql_return_response.
	 *
	 * @var \WPGraphQL\Request|null
	 */
	private $returned_request;

	public function setUp(): void {
		parent::setUp();

		$this->returned_policies = [];
		$this->returned_request  = null;

		add_action( 'graphql_return_response', [ $this, 'capture_policy' ], 10, 7 );

		register_graphql_field(
			'RootQuery',
			'cachePolicyGuestCart',
			[
				'type'    => 'String',
				'resolve' => static function ( $source, $args, \WPGraphQL\AppContext $context ) {
					$context->cache_policy()->no_store( 'guest cart' );
					return 'cart';
				},
			]
		);

		register_graphql_field(
			'RootQuery',
			'cachePolicyLocale',
			[
				'type'    => 'String',
				'resolve' => static function ( $source, $args, \WPGraphQL\AppContext $context ) {
					$context->cache_policy()
						->vary( 'X-GraphQL-Locale', 'locale' )
						->add_key_part( 'locale', 'fr_FR' )
						->max_age( 120, 'locale' );
					return 'fr_FR';
				},
			]
		);

		register_graphql_field(
			'RootQuery',
			'cachePolicyNested',
			[
				'type'    => 'String',
				'resolve' => static function () {
					$nested = graphql( [ 'query' => '{ cachePolicyGuestCart }' ] );
					return $nested['data']['cachePolicyGuestCart'] ?? null;
				},
			]
		);

		$this->clearSchema();
	}

	public function tearDown(): void {
		remove_action( 'graphql_return_response', [ $this, 'capture_policy' ], 10 );
		wp_set_current_user( 0 );
		$this->clearSchema();
		parent::tearDown();
	}

	/**
	 * Records the operation policy every graphql_return_response sees.
	 */
	public function capture_policy( $filtered_response, $response, $schema, $operation, $query, $variables, $request ): void {
		$this->returned_request = $request;
		$policy                 = $request->get_operation_cache_policy();

		if ( $policy instanceof CachePolicy ) {
			$this->returned_policies[] = $policy;
		}
	}

	public function testAnAnonymousQueryIsCacheable() {
		$response = $this->graphql( [ 'query' => '{ generalSettings { title } }' ] );

		$this->assertQuerySuccessful( $response, [] );
		$this->assertCount( 1, $this->returned_policies );

		$policy = $this->returned_policies[0];
		$this->assertTrue( $policy->is_final(), 'The policy is final by the time the response is returned' );
		$this->assertTrue( $policy->is_storable() );
		$this->assertTrue( $policy->is_shared_cacheable() );
		$this->assertArrayNotHasKey( 'cachePolicy', $response['extensions'] ?? [], 'A cacheable response has nothing to explain' );
	}

	public function testAnAuthenticatedViewerIsPrivateAndNotStorable() {
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );

		$response = $this->graphql( [ 'query' => '{ viewer { databaseId } }' ] );

		$policy = $this->returned_policies[0];
		$this->assertFalse( $policy->is_storable() );
		$this->assertTrue( $policy->is_private() );
		$this->assertContains( 'authenticated viewer', array_column( $policy->get_reasons(), 'reason' ) );

		// With debug on, the response says why it can't be cached.
		$this->assertSame(
			[
				'storable'        => false,
				'sharedCacheable' => false,
				'reasons'         => [ 'no-store: authenticated viewer', 'private: authenticated viewer' ],
			],
			$response['extensions']['cachePolicy']
		);
	}

	public function testAResolverCanAddARestriction() {
		$response = $this->graphql( [ 'query' => '{ cachePolicyGuestCart }' ] );

		$this->assertSame( 'cart', $response['data']['cachePolicyGuestCart'] );

		$policy = $this->returned_policies[0];
		$this->assertFalse( $policy->is_storable() );
		$this->assertFalse( $policy->is_private() );
		$this->assertSame( [ 'no-store: guest cart' ], $response['extensions']['cachePolicy']['reasons'] );

		// The response policy has it too.
		$this->assertFalse( $this->returned_request->get_cache_policy()->is_storable() );
	}

	public function testVaryKeyPartsAndLifetimesReachTheOperationPolicy() {
		$this->graphql( [ 'query' => '{ cachePolicyLocale }' ] );

		$policy = $this->returned_policies[0];
		$this->assertTrue( $policy->is_shared_cacheable() );
		$this->assertSame( [ 'X-GraphQL-Locale' ], $policy->get_vary() );
		$this->assertSame( [ 'locale' => [ 'fr_FR' ] ], $policy->get_key_parts() );
		$this->assertSame( 120, $policy->get_max_age() );
	}

	public function testAnErrorResponseIsNotStorable() {
		$this->graphql( [ 'query' => '{ notAField }' ] );

		$policy = $this->returned_policies[0];
		$this->assertFalse( $policy->is_storable() );
		$this->assertContains( 'response has errors', array_column( $policy->get_reasons(), 'reason' ) );
	}

	public function testErrorResponsesCanBeAllowedByFilter() {
		add_filter( 'graphql_cache_error_responses', '__return_true' );

		$this->graphql( [ 'query' => '{ notAField }' ] );

		remove_filter( 'graphql_cache_error_responses', '__return_true' );

		$this->assertTrue( $this->returned_policies[0]->is_storable() );
	}

	public function testPreviewContextIsNotStorable() {
		add_action(
			'graphql_before_execute',
			$set_preview = static function ( \WPGraphQL\Request $request ) {
				$request->app_context->preview = [
					'databaseId'              => 1,
					'revisionDatabaseId'      => 0,
					'featuredImageDatabaseId' => null,
					'postFormat'              => null,
					'nonce'                   => null,
				];
			}
		);

		$this->graphql( [ 'query' => '{ generalSettings { title } }' ] );

		remove_action( 'graphql_before_execute', $set_preview );

		$policy = $this->returned_policies[0];
		$this->assertFalse( $policy->is_storable() );
		$this->assertTrue( $policy->is_private() );
		$this->assertContains( 'preview', array_column( $policy->get_reasons(), 'reason' ) );
	}

	public function testANestedGraphqlCallsRestrictionsReachTheOuterOperation() {
		$response = $this->graphql( [ 'query' => '{ cachePolicyNested }' ] );

		$this->assertSame( 'cart', $response['data']['cachePolicyNested'] );

		// The nested call returns first, then the outer one.
		$this->assertCount( 2, $this->returned_policies );
		$this->assertFalse( $this->returned_policies[0]->is_storable(), 'The nested operation restricted itself' );
		$this->assertFalse( $this->returned_policies[1]->is_storable(), 'The outer operation carries the nested restriction' );
		$this->assertContains( 'guest cart', array_column( $this->returned_policies[1]->get_reasons(), 'reason' ) );
	}

	public function testAGraphqlCallAfterExecutionIsNotNested() {
		$this->graphql( [ 'query' => '{ generalSettings { title } }' ] );
		$this->graphql( [ 'query' => '{ cachePolicyGuestCart }' ] );

		$this->assertTrue( $this->returned_policies[0]->is_storable(), 'A later request does not restrict an earlier one' );
		$this->assertFalse( $this->returned_policies[1]->is_storable() );
	}

	public function testOperationsInAGraphqlBatchHaveTheirOwnPolicies() {
		$responses = graphql(
			[
				[ 'query' => '{ cachePolicyGuestCart }' ],
				[ 'query' => '{ generalSettings { title } }' ],
			]
		);

		$this->assertCount( 2, $responses );
		$this->assertCount( 2, $this->returned_policies );
		$this->assertFalse( $this->returned_policies[0]->is_storable() );
		$this->assertTrue( $this->returned_policies[1]->is_storable(), 'One operation\'s restriction does not stop another being stored' );

		// The response as a whole carries the restriction.
		$this->assertFalse( $this->returned_request->get_cache_policy()->is_storable() );
	}

	public function testDebugOutputIsLeftOutWhenDebugIsOff() {
		add_filter( 'graphql_debug_enabled', '__return_false' );

		$response = $this->graphql( [ 'query' => '{ cachePolicyGuestCart }' ] );

		remove_filter( 'graphql_debug_enabled', '__return_false' );

		$this->assertArrayNotHasKey( 'cachePolicy', $response['extensions'] ?? [] );
	}
}
