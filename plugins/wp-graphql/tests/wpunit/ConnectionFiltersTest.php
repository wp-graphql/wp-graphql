<?php

class ConnectionFiltersTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * Exercise one connection filter on a query limited to a single published post.
	 *
	 * @param string   $hook   Name of the connection filter.
	 * @param callable $filter Callback that replaces the filter value.
	 * @return array{0: int, 1: array<array-key, mixed>, 2: array<string, mixed>} Post ID, original value and query result.
	 */
	private function queryFilteredPosts( string $hook, callable $filter ): array {
		$post_id = $this->factory()->post->create( [ 'post_status' => 'publish' ] );
		$calls   = [];
		$capture = static function ( $value, $resolver ) use ( &$calls, $filter ) {
			$calls[] = [ $value, $resolver ];
			return $filter( $value );
		};

		add_filter( $hook, $capture, 10, 2 );
		try {
			$result = graphql(
				[
					'query'     => '
						query Posts($ids: [ID]) {
							posts(where: { in: $ids }) {
								nodes { databaseId }
								edges { cursor node { databaseId } }
								pageInfo { hasNextPage }
							}
						}',
					'variables' => [ 'ids' => [ $post_id ] ],
				]
			);
		} finally {
			remove_filter( $hook, $capture );
		}

		$this->assertArrayNotHasKey( 'errors', $result );
		$this->assertCount( 1, $calls );
		$this->assertInstanceOf( \WPGraphQL\Data\Connection\PostObjectConnectionResolver::class, $calls[0][1] );

		return [ $post_id, $calls[0][0], $result['data']['posts'] ];
	}

	/**
	 * Filtering out the post leaves no nodes in the response.
	 */
	public function testFilterConnectionNodes(): void {
		[ $post_id, $nodes, $posts ] = $this->queryFilteredPosts(
			'graphql_connection_nodes',
			static function (): array {
				return [];
			}
		);

		$this->assertCount( 1, $nodes );
		$this->assertSame( $post_id, reset( $nodes )->databaseId );
		$this->assertSame( [], $posts['nodes'] );
	}

	/**
	 * A single edge can carry a custom cursor without changing its node.
	 */
	public function testFilterConnectionEdge(): void {
		[ $post_id, $edge, $posts ] = $this->queryFilteredPosts(
			'graphql_connection_edge',
			static function ( $edge ) {
				$edge['cursor'] = 'filtered-cursor';
				return $edge;
			}
		);

		$this->assertSame( $post_id, $edge['node']->databaseId );
		$this->assertNotEmpty( $edge['cursor'] );
		$this->assertSame( 'filtered-cursor', $posts['edges'][0]['cursor'] );
		$this->assertSame( $post_id, $posts['edges'][0]['node']['databaseId'] );
	}

	/**
	 * Removing edges leaves the node list intact.
	 */
	public function testFilterConnectionEdges(): void {
		[ $post_id, $edges, $posts ] = $this->queryFilteredPosts(
			'graphql_connection_edges',
			static function (): array {
				return [];
			}
		);

		$this->assertCount( 1, $edges );
		$this->assertSame( $post_id, $edges[0]['node']->databaseId );
		$this->assertSame( [], $posts['edges'] );
		$this->assertSame( $post_id, $posts['nodes'][0]['databaseId'] );
	}

	/**
	 * A filter can override the pagination flag for a single result.
	 */
	public function testFilterConnectionPageInfo(): void {
		[ , $page_info, $posts ] = $this->queryFilteredPosts(
			'graphql_connection_page_info',
			static function ( $page_info ) {
				$page_info['hasNextPage'] = true;
				return $page_info;
			}
		);

		$this->assertFalse( $page_info['hasNextPage'] );
		$this->assertTrue( $posts['pageInfo']['hasNextPage'] );
	}
}
