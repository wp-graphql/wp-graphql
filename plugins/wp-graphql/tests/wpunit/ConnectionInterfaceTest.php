<?php

class ConnectionInterfaceTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public function setUp(): void {
		$this->clearSchema();
		parent::setUp();
	}

	public function tearDown(): void {
		$this->clearSchema();
		parent::tearDown();
	}

	public function interfaceQuery( string $name ) {

		return $this->graphql(
			[
				'query'     => '
				query GetTypeByName($name: String!) {
					__type(name: $name) {
						name
						interfaces {
							name
						}
					}
				}
			',
				'variables' => [
					'name' => $name,
				],
			]
		);
	}

	public function testCommentConnectionImplementsConnection(): void {

		$results = $this->interfaceQuery( 'CommentConnection' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Connection',
					]
				),
			]
		);
	}

	public function testCommentConnectionEdgeImplementsConnection(): void {

		$results = $this->interfaceQuery( 'CommentConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Edge',
					]
				),
			]
		);
	}

	public function testCommentToCommenterConnectionEdgeImplementsConnection(): void {

		$results = $this->interfaceQuery( 'CommentToCommenterConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'OneToOneConnection',
					]
				),
			]
		);
	}

	public function testContentNodeConnectionImplementsConnection(): void {

		$results = $this->interfaceQuery( 'ContentNodeConnection' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Connection',
					]
				),
			]
		);
	}

	public function testContentNodeConnectionEdgeImplementsConnection(): void {

		$results = $this->interfaceQuery( 'ContentNodeConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Edge',
					]
				),
			]
		);
	}

	public function testContentTypeConnectionImplementsConnection(): void {

		$results = $this->interfaceQuery( 'ContentTypeConnection' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Connection',
					]
				),
			]
		);
	}

	public function testContentTypeConnectionEdgeImplementsConnection(): void {

		$results = $this->interfaceQuery( 'ContentTypeConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Edge',
					]
				),
			]
		);
	}

	public function testMenuConnectionImplementsConnection(): void {

		$results = $this->interfaceQuery( 'MenuConnection' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Connection',
					]
				),
			]
		);
	}

	public function testMenuConnectionEdgeImplementsConnection(): void {

		$results = $this->interfaceQuery( 'MenuConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Edge',
					]
				),
			]
		);
	}

	public function testMenuItemConnectionImplementsConnection(): void {

		$results = $this->interfaceQuery( 'MenuItemConnection' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Connection',
					]
				),
			]
		);
	}

	public function testMenuItemConnectionEdgeImplementsConnection(): void {

		$results = $this->interfaceQuery( 'MenuItemConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Edge',
					]
				),
			]
		);
	}

	public function testMenuItemLinkableConnectionEdgeImplementsEdge(): void {

		$results = $this->interfaceQuery( 'MenuItemLinkableConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Edge',
					]
				),
			]
		);
	}

	public function testMenuItemLinkableConnectionEdgeImplementsConnection(): void {

		$results = $this->interfaceQuery( 'MenuItemLinkableConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Edge',
					]
				),
			]
		);
	}

	public function testTaxonomyConnectionImplementsConnection(): void {

		$results = $this->interfaceQuery( 'TaxonomyConnection' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Connection',
					]
				),
			]
		);
	}

	public function testTaxonomyEdgeConnectionImplementsConnection(): void {

		$results = $this->interfaceQuery( 'TaxonomyConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Edge',
					]
				),
			]
		);
	}

	public function testTermNodeConnectionEdgeImplementsConnection(): void {

		$results = $this->interfaceQuery( 'TermNodeConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Edge',
					]
				),
			]
		);
	}

	public function testTermNodeConnectionImplementsConnection(): void {

		$results = $this->interfaceQuery( 'TermNodeConnection' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Connection',
					]
				),
			]
		);
	}

	public function testUserConnectionImplementsConnection(): void {

		$results = $this->interfaceQuery( 'UserConnection' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Connection',
					]
				),
			]
		);
	}

	public function testUserConnectionEdgeImplementsEdge(): void {

		$results = $this->interfaceQuery( 'UserConnectionEdge' );

		$this->assertArrayNotHasKey( 'errors', $results );
		$this->assertQuerySuccessful(
			$results,
			[
				$this->expectedObject(
					'__type.interfaces',
					[
						'name' => 'Edge',
					]
				),
			]
		);
	}

	public function testPageInfoFragmentOnConnections(): void {

		$query = '
		{
			contentNodes {
				...PaginatedConnection
			}
			terms {
				...PaginatedConnection
			}
			users {
				...PaginatedConnection
			}
			mediaItems {
				...PaginatedConnection
			}
			comments {
				...PaginatedConnection
			}
			contentTypes {
				...PaginatedConnection
			}
			plugins {
				...PaginatedConnection
			}
			themes {
				...PaginatedConnection
			}
			menus {
				...PaginatedConnection
			}
			menuItems {
				...PaginatedConnection
			}
		}
		
		fragment PaginatedConnection on Connection {
			__typename
			pageInfo {
				startCursor
				endCursor
				hasNextPage
				hasPreviousPage
			}
			nodes {
				__typename
				id
			}
		}
		';

		$results = $this->graphql(
			[
				'query' => $query,
			]
		);

		$this->assertArrayNotHasKey( 'errors', $results );
	}
}
