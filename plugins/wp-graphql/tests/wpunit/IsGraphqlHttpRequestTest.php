<?php

class IsGraphqlHttpRequestTest extends \lucatume\WPBrowser\TestCase\WPTestCase {

	/**
	 * Must match with the one in the codeception config
	 */
	private $host = 'localhost';


	public function tearDown(): void {
		parent::tearDown();
		WPGraphQL::clear_schema();
	}

	public function testBasic(): void {
		$_SERVER['HTTP_HOST']   = $this->host;
		$_SERVER['REQUEST_URI'] = '/graphql';
		$this->assertEquals( true, is_graphql_http_request() );
	}

	/**
	 * Request from wp-graphqi comes to urls like
	 *  https://localhost/index.php?graphql
	 */
	public function testGraphiqlRequest(): void {
		$_SERVER['HTTP_HOST']   = $this->host;
		$_SERVER['REQUEST_URI'] = '/index.php';
		$_GET['graphql']        = '';
		$this->assertEquals( true, is_graphql_http_request() );
	}

	public function testUnknownPath(): void {
		$_SERVER['HTTP_HOST']   = $this->host;
		$_SERVER['REQUEST_URI'] = '/other';
		$this->assertEquals( false, is_graphql_http_request() );
	}

	public function testUnknownPathWithGraphqlString(): void {
		$_SERVER['HTTP_HOST']   = $this->host;
		$_SERVER['REQUEST_URI'] = '/other/graphql/ding';
		$this->assertEquals( false, is_graphql_http_request() );
	}

	public function testUnknownPathEndingWithGraphql(): void {
		$_SERVER['HTTP_HOST']   = $this->host;
		$_SERVER['REQUEST_URI'] = '/other/graphql';
		$this->assertEquals( false, is_graphql_http_request() );
	}
}
