<?php

/**
 * RootQuery entry points for CommentAuthor (#1757).
 */
class CommentAuthorQueriesTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/** @var int */
	public $admin;

	/** @var int */
	public $post_id;

	public function setUp(): void {
		parent::setUp();

		$this->admin = $this->factory()->user->create(
			[
				'role' => 'administrator',
			]
		);

		$this->post_id = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Post for CommentAuthorQueries',
				'post_author' => $this->admin,
			]
		);
	}

	public function tearDown(): void {
		parent::tearDown();
	}

	/**
	 * Create an approved guest comment (user_id = 0).
	 *
	 * @param array<string,mixed> $args Comment args.
	 */
	private function create_guest_comment( array $args = [] ): int {
		$defaults = [
			'comment_post_ID'      => $this->post_id,
			'comment_author'       => 'Guest Author',
			'comment_author_email' => 'guest@example.com',
			'comment_author_url'   => 'https://example.com/guest',
			'comment_content'      => 'Guest comment content',
			'comment_approved'     => '1',
			'user_id'              => 0,
			'comment_type'         => 'comment',
		];

		return (int) $this->factory()->comment->create( array_merge( $defaults, $args ) );
	}

	public function testCommentAuthorByDatabaseId(): void {
		$comment_id = $this->create_guest_comment();

		$query = '
			query GetCommentAuthor( $id: ID! ) {
				commentAuthor( id: $id, idType: DATABASE_ID ) {
					__typename
					databaseId
					name
					url
				}
			}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'id' => (string) $comment_id,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'CommentAuthor', $actual['data']['commentAuthor']['__typename'] );
		$this->assertSame( $comment_id, $actual['data']['commentAuthor']['databaseId'] );
		$this->assertSame( 'Guest Author', $actual['data']['commentAuthor']['name'] );
		$this->assertSame( 'https://example.com/guest', $actual['data']['commentAuthor']['url'] );
	}

	public function testCommentAuthorByGlobalId(): void {
		$comment_id = $this->create_guest_comment(
			[
				'comment_author' => 'Global Guest',
			]
		);

		$global_id = \GraphQLRelay\Relay::toGlobalId( 'comment_author', (string) $comment_id );

		$query = '
			query GetCommentAuthor( $id: ID! ) {
				commentAuthor( id: $id, idType: ID ) {
					databaseId
					name
				}
			}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'id' => $global_id,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( $comment_id, $actual['data']['commentAuthor']['databaseId'] );
		$this->assertSame( 'Global Guest', $actual['data']['commentAuthor']['name'] );
	}

	public function testCommentAuthorReturnsNullForMissingComment(): void {
		$query = '
			query GetCommentAuthor( $id: ID! ) {
				commentAuthor( id: $id, idType: DATABASE_ID ) {
					databaseId
				}
			}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'id' => '99999999',
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['commentAuthor'] );
	}

	public function testCommentAuthorReturnsNullForUserComments(): void {
		$comment_id = (int) $this->factory()->comment->create(
			[
				'comment_post_ID'  => $this->post_id,
				'comment_content'  => 'User comment',
				'comment_approved' => '1',
				'user_id'          => $this->admin,
				'comment_author'   => get_userdata( $this->admin )->display_name,
			]
		);

		$query = '
			query GetCommentAuthor( $id: ID! ) {
				commentAuthor( id: $id, idType: DATABASE_ID ) {
					databaseId
				}
			}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'id' => (string) $comment_id,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['commentAuthor'] );
	}

	public function testCommentAuthorsConnectionReturnsGuestAuthors(): void {
		$guest_one = $this->create_guest_comment(
			[
				'comment_author' => 'Guest One',
			]
		);
		$guest_two = $this->create_guest_comment(
			[
				'comment_author'       => 'Guest Two',
				'comment_author_email' => 'guest2@example.com',
			]
		);

		// User comment should not appear in commentAuthors.
		$this->factory()->comment->create(
			[
				'comment_post_ID'  => $this->post_id,
				'comment_content'  => 'User comment',
				'comment_approved' => '1',
				'user_id'          => $this->admin,
			]
		);

		$query = '
			query {
				commentAuthors(first: 10) {
					nodes {
						__typename
						databaseId
						name
					}
				}
			}
		';

		$actual = $this->graphql( [ 'query' => $query ] );

		$this->assertArrayNotHasKey( 'errors', $actual );

		$ids = wp_list_pluck( $actual['data']['commentAuthors']['nodes'], 'databaseId' );
		$this->assertContains( $guest_one, $ids );
		$this->assertContains( $guest_two, $ids );

		foreach ( $actual['data']['commentAuthors']['nodes'] as $node ) {
			$this->assertSame( 'CommentAuthor', $node['__typename'] );
		}
	}

	/**
	 * Comments a visitor can't see, as [ comment args, post status, the list's status filter ].
	 *
	 * Like the comments connection, the list only includes approved comments unless it's asked for
	 * another status.
	 *
	 * @return array<string,array{array<string,mixed>,string,string}>
	 */
	public function hiddenCommentProvider(): array {
		return [
			'held for moderation' => [ [ 'comment_approved' => '0' ], 'publish', 'hold' ],
			'spam'                => [ [ 'comment_approved' => 'spam' ], 'publish', 'spam' ],
			'trashed'             => [ [ 'comment_approved' => 'trash' ], 'publish', 'trash' ],
			'on a private post'   => [ [], 'private', 'approve' ],
			'on a draft'          => [ [], 'draft', 'approve' ],
		];
	}

	/**
	 * A comment author is hidden wherever its comment is, in both entry points, and an
	 * administrator still sees it.
	 *
	 * @dataProvider hiddenCommentProvider
	 *
	 * @param array<string,mixed> $comment_args The comment's args.
	 * @param string              $post_status  The status of the post it's on.
	 * @param string              $list_status  The comment status to ask the list for.
	 */
	public function testCommentAuthorIsHiddenWhereItsCommentIs( array $comment_args, string $post_status, string $list_status ): void {
		wp_update_post(
			[
				'ID'          => $this->post_id,
				'post_status' => $post_status,
			]
		);
		$comment_id = $this->create_guest_comment( $comment_args );

		$query = '
			query ( $id: ID!, $status: String ) {
				commentAuthor( id: $id, idType: DATABASE_ID ) {
					databaseId
				}
				commentAuthors( first: 100, where: { status: $status } ) {
					nodes {
						databaseId
					}
				}
			}
		';

		foreach ( [ 0 => false, $this->admin => true ] as $user_id => $visible ) {
			wp_set_current_user( $user_id );

			$actual = $this->graphql(
				[
					'query'     => $query,
					'variables' => [
						'id'     => (string) $comment_id,
						'status' => $list_status,
					],
				]
			);

			$this->assertArrayNotHasKey( 'errors', $actual, wp_json_encode( $actual ) );
			$this->assertSame( $visible ? $comment_id : null, $actual['data']['commentAuthor']['databaseId'] ?? null );

			$listed = in_array( $comment_id, wp_list_pluck( $actual['data']['commentAuthors']['nodes'], 'databaseId' ), true );
			$this->assertSame( $visible, $listed );
		}
	}

	/**
	 * Each node is one comment's author, so someone who commented twice is listed twice.
	 */
	public function testCommentAuthorsListsOneNodePerComment(): void {
		$first  = $this->create_guest_comment();
		$second = $this->create_guest_comment();

		$actual = $this->graphql( [ 'query' => '{ commentAuthors( first: 100 ) { nodes { databaseId name } } }' ] );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$ids = wp_list_pluck( $actual['data']['commentAuthors']['nodes'], 'databaseId' );
		$this->assertContains( $first, $ids );
		$this->assertContains( $second, $ids );
	}

	/**
	 * Filtering by email address needs permission to moderate comments, as on the comments
	 * connection, so a visitor can't use it to test which address a commenter used.
	 */
	public function testAuthorEmailFilterMatchesNothingForVisitors(): void {
		$comment_id = $this->create_guest_comment();
		$query      = '{ commentAuthors( where: { authorEmail: "guest@example.com" } ) { nodes { databaseId } } }';

		$actual = $this->graphql( [ 'query' => $query ] );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( [], $actual['data']['commentAuthors']['nodes'] );

		wp_set_current_user( $this->admin );
		$actual = $this->graphql( [ 'query' => $query ] );
		$this->assertContains( $comment_id, wp_list_pluck( $actual['data']['commentAuthors']['nodes'], 'databaseId' ) );
	}

	/**
	 * Only a comment author's own global ID is accepted. The ID of the comment, or of anything
	 * else with the same number, is rejected rather than read as the comment's ID.
	 */
	public function testCommentAuthorRejectsGlobalIdsOfOtherTypes(): void {
		$comment_id = $this->create_guest_comment();

		$query = '
			query ( $id: ID! ) {
				commentAuthor( id: $id ) {
					databaseId
				}
			}
		';

		foreach ( [ 'comment', 'post', 'user' ] as $type ) {
			$actual = $this->graphql(
				[
					'query'     => $query,
					'variables' => [ 'id' => \GraphQLRelay\Relay::toGlobalId( $type, (string) $comment_id ) ],
				]
			);

			$this->assertSame( 'The ID input is invalid', $actual['errors'][0]['message'] ?? null, $type );
		}
	}
}
