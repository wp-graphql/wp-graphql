<?php

use WPGraphQL\Server\WPHelper;

class WPHelperTest extends \lucatume\WPBrowser\TestCase\WPTestCase {

	private function get_example_params() {
		return [
			'operationName' => 'TestQuery',
			'query'         => '
				query TestQuery {
					posts {
						nodes {
							id
						}
					}
				}
			',
			'variables'     => [
				'foo' => 'bar',
			],
		];
	}

	/**
	 * Test parsing of empty request params to verify that we are proxying to parent class.
	 */
	public function testParseEmptyRequestParams(): void {
		$helper = new WPHelper();
		$params = $helper->parseRequestParams( 'POST', [], [] );

		$this->assertEquals( null, $params->operation );
		$this->assertEquals( null, $params->query );
		$this->assertEquals( null, $params->queryId );
		$this->assertEquals( null, $params->variables );
	}

	/**
	 * Test parsing of POST request params.
	 */
	public function testParsePostRequestParams(): void {
		$body_params = $this->get_example_params();

		$helper = new WPHelper();
		$params = $helper->parseRequestParams( 'POST', $body_params, [] );

		$this->assertEquals( $body_params['operationName'], $params->operation );
		$this->assertEquals( $body_params['query'], $params->query );
		$this->assertEquals( null, $params->queryId );
		$this->assertEquals( $body_params['variables'], $params->variables );
	}

	/**
	 * Test parsing of GET request params.
	 */
	public function testParseGetRequestParams(): void {
		$query_params = $this->get_example_params();

		$helper = new WPHelper();
		$params = $helper->parseRequestParams( 'GET', [], $query_params );

		$this->assertEquals( $query_params['operationName'], $params->operation );
		$this->assertEquals( $query_params['query'], $params->query );
		$this->assertEquals( null, $params->queryId );
		$this->assertEquals( $query_params['variables'], $params->variables );
	}

	/**
	 * Test parsing of batched POST request params.
	 */
	public function testParseBatchPostRequestParams(): void {
		$body_params = [
			$this->get_example_params(),
			$this->get_example_params(),
		];

		$helper         = new WPHelper();
		$batched_params = $helper->parseRequestParams( 'POST', $body_params, [] );

		$this->assertEquals( true, is_array( $batched_params ) );
		foreach ( $batched_params as $index => $params ) {
			$this->assertEquals( $body_params[ $index ]['operationName'], $params->operation );
			$this->assertEquals( $body_params[ $index ]['query'], $params->query );
			$this->assertEquals( null, $params->queryId );
			$this->assertEquals( $body_params[ $index ]['variables'], $params->variables );
		}
	}

	/**
	 * Test the Apollo method of passing a persisted query ID on POST.
	 */
	public function testApolloPersistedQueryIdOnPost(): void {
		$body_params = [
			'extensions'    => [
				'persistedQuery' => [
					'sha256Hash' => 'fake hash',
				],
			],
			'operationName' => 'ApolloPersistedQueryIdTest',
		];

		$helper = new WPHelper();
		$params = $helper->parseRequestParams( 'POST', $body_params, [] );

		$this->assertEquals( $body_params['operationName'], $params->operation );
		$this->assertEquals( null, $params->query );
		$this->assertEquals( 'fake hash', $params->queryId );
		$this->assertEquals( null, $params->variables );
	}

	/**
	 * Test the Apollo method of passing a persisted query ID on GET.
	 */
	public function testApolloPersistedQueryIdOnGet(): void {
		$query_params = [
			'extensions'    => '{"persistedQuery":{"sha256Hash":"fake hash"}}',
			'operationName' => 'ApolloPersistedQueryIdTest',
		];

		$helper = new WPHelper();
		$params = $helper->parseRequestParams( 'GET', [], $query_params );

		$this->assertEquals( $query_params['operationName'], $params->operation );
		$this->assertEquals( null, $params->query );
		$this->assertEquals( 'fake hash', $params->queryId );
		$this->assertEquals( null, $params->variables );
	}

	/**
	 * Test that POST params can be filtered with graphql_request_data.
	 */
	public function testRequestPostDataFilter(): void {
		$body_params = $this->get_example_params();

		add_filter(
			'graphql_request_data',
			static function (): array {
				return [ 'query' => 'fake post' ];
			}
		);

		$helper = new WPHelper();
		$params = $helper->parseRequestParams( 'POST', $body_params, [] );

		$this->assertEquals( 'fake post', $params->query );
	}

	/**
	 * Test that POST request can access query params
	 */
	public function testRequestContext(): void {
		$body_params = $this->get_example_params();

		add_filter(
			'graphql_request_data',
			static function ( $params, $context ): array {
				return [ 'query' => $context['query_params']['querything'] ];
			},
			10,
			2
		);

		$helper = new WPHelper();
		$params = $helper->parseRequestParams( 'POST', $body_params, [ 'querything' => 'queryvalue' ] );

		$this->assertEquals( 'queryvalue', $params->query );
	}

	/**
	 * Test that GET params can be filtered with graphql_request_data.
	 */
	public function testRequestGetDataFilter(): void {
		$query_params = $this->get_example_params();

		add_filter(
			'graphql_request_data',
			static function (): array {
				return [ 'query' => 'fake get' ];
			}
		);

		$helper = new WPHelper();
		$params = $helper->parseRequestParams( 'GET', [], $query_params );

		$this->assertEquals( 'fake get', $params->query );
	}
}
