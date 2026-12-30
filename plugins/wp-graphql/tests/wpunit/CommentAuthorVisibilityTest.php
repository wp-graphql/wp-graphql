<?php

/**
 * A comment author loaded on its own, through node(id:), is visible exactly when its
 * comment is.
 */
class CommentAuthorVisibilityTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * @var int
	 */
	public $admin;

	/**
	 * @var int
	 */
	public $commenter;

	/**
	 * @var int
	 */
	public $other_subscriber;

	public function setUp(): void {
		parent::setUp();

		$this->admin            = $this->factory()->user->create( [ 'role' => 'administrator' ] );
		$this->commenter        = $this->factory()->user->create( [ 'role' => 'subscriber' ] );
		$this->other_subscriber = $this->factory()->user->create( [ 'role' => 'subscriber' ] );

		$this->clearSchema();
	}

	public function tearDown(): void {
		wp_set_current_user( 0 );
		$this->clearSchema();

		parent::tearDown();
	}

	/**
	 * Comment status, the status of the post it's on, who wrote it, who's asking,
	 * and whether its author should be visible.
	 *
	 * @return array<string,array{string,string,string,string,bool}>
	 */
	public function visibilityProvider(): array {
		return [
			'approved, public post, anonymous'            => [ '1', 'publish', 'guest', 'anonymous', true ],
			'held, public post, anonymous'                => [ '0', 'publish', 'guest', 'anonymous', false ],
			'spam, public post, anonymous'                => [ 'spam', 'publish', 'guest', 'anonymous', false ],
			'trash, public post, anonymous'               => [ 'trash', 'publish', 'guest', 'anonymous', false ],
			'approved, private post, anonymous'           => [ '1', 'private', 'guest', 'anonymous', false ],
			'approved, draft post, anonymous'             => [ '1', 'draft', 'guest', 'anonymous', false ],
			'held, public post, subscriber'               => [ '0', 'publish', 'guest', 'other_subscriber', false ],
			'held, public post, administrator'            => [ '0', 'publish', 'guest', 'admin', true ],
			'approved, private post, administrator'       => [ '1', 'private', 'guest', 'admin', true ],
			'held, written by the viewer'                 => [ '0', 'publish', 'commenter', 'commenter', true ],
			'held, written by another user, as commenter' => [ '0', 'publish', 'other_subscriber', 'commenter', false ],
		];
	}

	/**
	 * Regression test: node(id:) must not return the name and website of a comment's
	 * author when the comment itself isn't visible to the viewer.
	 *
	 * @dataProvider visibilityProvider
	 *
	 * @param string $comment_status Comment approval status.
	 * @param string $post_status    Status of the post the comment is on.
	 * @param string $written_by     'guest', or the property naming the user who wrote it.
	 * @param string $viewer         'anonymous', or the property naming the user asking.
	 * @param bool   $visible        Whether the author should be visible.
	 */
	public function testCommentAuthorIsVisibleOnlyWhereItsCommentIs( $comment_status, $post_status, $written_by, $viewer, $visible ): void {
		$post_id = $this->factory()->post->create(
			[
				'post_status' => $post_status,
				'post_author' => $this->admin,
			]
		);

		$comment_args = [
			'comment_post_ID'      => $post_id,
			'comment_content'      => 'A comment',
			'comment_approved'     => $comment_status,
			'comment_author'       => 'Guest Commenter',
			'comment_author_email' => 'guest@example.com',
			'comment_author_url'   => 'https://guest.example.com',
		];

		if ( 'guest' !== $written_by ) {
			$comment_args['user_id']        = $this->{$written_by};
			$comment_args['comment_author'] = get_user_by( 'id', $this->{$written_by} )->display_name;
		}

		$comment_id = $this->factory()->comment->create( $comment_args );

		wp_set_current_user( 'anonymous' === $viewer ? 0 : $this->{$viewer} );

		$actual = $this->graphql(
			[
				'query'     => '
					query ($authorId: ID!, $commentId: ID!) {
						node(id: $authorId) {
							__typename
							... on CommentAuthor {
								name
								url
							}
						}
						comment(id: $commentId, idType: DATABASE_ID) {
							databaseId
						}
					}
				',
				'variables' => [
					'authorId'  => \GraphQLRelay\Relay::toGlobalId( 'comment_author', (string) $comment_id ),
					'commentId' => $comment_id,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );

		// The author is visible exactly when the comment is.
		$this->assertSame( null === $actual['data']['comment'], null === $actual['data']['node'] );

		if ( $visible ) {
			$this->assertSame( 'CommentAuthor', $actual['data']['node']['__typename'] );
			$this->assertSame( $comment_args['comment_author'], $actual['data']['node']['name'] );
		} else {
			$this->assertNull( $actual['data']['node'] );
		}
	}
}
