<?php

use GraphQLRelay\Relay;

/**
 * Mutations only accept a global ID that loads the kind of object they change or point at.
 *
 * An ID of another kind used to be read as the database ID inside it, so a user's ID passed as a
 * post's ID changed the post with the same number. It's now rejected the same way as a malformed
 * ID.
 *
 * @see https://github.com/wp-graphql/wp-graphql/issues/4788
 */
class MutationGlobalIdTypeTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * @var int
	 */
	private $admin;

	/**
	 * Logs in as an administrator, who may run every mutation here.
	 */
	public function setUp(): void {
		parent::setUp();

		$this->admin = $this->factory()->user->create( [ 'role' => 'administrator' ] );
		if ( is_multisite() ) {
			grant_super_admin( $this->admin );
		}

		wp_set_current_user( $this->admin );
		$this->clearSchema();
	}

	/**
	 * Runs a mutation with $input as its input variable.
	 *
	 * @param string              $mutation The mutation field, such as `updatePost`.
	 * @param string              $type     The mutation's input type, such as `UpdatePostInput`.
	 * @param array<string,mixed> $input    The input.
	 *
	 * @return array<string,mixed>
	 */
	private function mutate( string $mutation, string $type, array $input ): array {
		return $this->graphql(
			[
				'query'     => sprintf( 'mutation ( $input: %s! ) { %s( input: $input ) { clientMutationId } }', $type, $mutation ),
				'variables' => [ 'input' => $input ],
			]
		);
	}

	/**
	 * The ID of a post, comment, user or term, and a way to read back what the mutation would change.
	 *
	 * @return array<string,array{string,string,callable,callable,string,array<string,mixed>}>
	 *   [ mutation, input type, create(): int, read( $id ): mixed, another type, the rest of the input ]
	 */
	public function mutationProvider(): array {
		$post     = static function () {
			return self::factory()->post->create( [ 'post_title' => 'Original' ] );
		};
		$media    = static function () {
			return self::factory()->post->create(
				[
					'post_type'      => 'attachment',
					'post_title'     => 'Original',
					'post_mime_type' => 'image/jpeg',
				]
			);
		};
		$comment  = static function () {
			return self::factory()->comment->create(
				[
					'comment_post_ID'  => self::factory()->post->create(),
					'comment_content'  => 'Original',
					'comment_approved' => '1',
				]
			);
		};
		$trashed  = static function () use ( $comment ) {
			$id = $comment();
			wp_trash_comment( $id );
			return $id;
		};
		$user     = static function () {
			return self::factory()->user->create( [ 'first_name' => 'Original' ] );
		};
		$category = static function () {
			return self::factory()->term->create(
				[
					'taxonomy' => 'category',
					'name'     => 'Original',
				]
			);
		};

		$post_state     = static function ( int $id ): ?array {
			$post = get_post( $id );
			return $post ? [ $post->post_title, $post->post_status ] : null;
		};
		$comment_state  = static function ( int $id ): ?array {
			$comment = get_comment( $id );
			return $comment ? [ $comment->comment_content, $comment->comment_approved ] : null;
		};
		$user_state     = static function ( int $id ) {
			$user = get_userdata( $id );
			return $user ? $user->first_name : null;
		};
		$category_state = static function ( int $id ) {
			$term = get_term( $id, 'category' );
			return $term instanceof \WP_Term ? $term->name : null;
		};

		return [
			'updatePost'      => [ 'updatePost', 'UpdatePostInput', $post, $post_state, 'user', [ 'title' => 'Changed' ] ],
			'deletePost'      => [ 'deletePost', 'DeletePostInput', $post, $post_state, 'user', [ 'forceDelete' => true ] ],
			'updateMediaItem' => [ 'updateMediaItem', 'UpdateMediaItemInput', $media, $post_state, 'comment', [ 'title' => 'Changed' ] ],
			'deleteMediaItem' => [ 'deleteMediaItem', 'DeleteMediaItemInput', $media, $post_state, 'comment', [ 'forceDelete' => true ] ],
			'updateComment'   => [ 'updateComment', 'UpdateCommentInput', $comment, $comment_state, 'post', [ 'content' => 'Changed' ] ],
			'deleteComment'   => [ 'deleteComment', 'DeleteCommentInput', $comment, $comment_state, 'post', [ 'forceDelete' => true ] ],
			'restoreComment'  => [ 'restoreComment', 'RestoreCommentInput', $trashed, $comment_state, 'post', [] ],
			'updateUser'      => [ 'updateUser', 'UpdateUserInput', $user, $user_state, 'post', [ 'firstName' => 'Changed' ] ],
			'deleteUser'      => [ 'deleteUser', 'DeleteUserInput', $user, $user_state, 'post', [] ],
			'updateCategory'  => [ 'updateCategory', 'UpdateCategoryInput', $category, $category_state, 'post', [ 'name' => 'Changed' ] ],
			'deleteCategory'  => [ 'deleteCategory', 'DeleteCategoryInput', $category, $category_state, 'post', [] ],
		];
	}

	/**
	 * A global ID of another kind with the same number is rejected with the same error as a
	 * malformed ID, and the object with that number is left as it was.
	 *
	 * @dataProvider mutationProvider
	 *
	 * @param string              $mutation   The mutation.
	 * @param string              $type       Its input type.
	 * @param callable            $create     Creates the object and returns its database ID.
	 * @param callable            $read       Reads back what the mutation would change.
	 * @param string              $other_type A global ID type for a different kind of object.
	 * @param array<string,mixed> $input      The rest of the input.
	 */
	public function testGlobalIdOfAnotherTypeChangesNothing( string $mutation, string $type, callable $create, callable $read, string $other_type, array $input ): void {
		$id     = $create();
		$before = $read( $id );

		$actual = $this->mutate( $mutation, $type, array_merge( $input, [ 'id' => Relay::toGlobalId( $other_type, (string) $id ) ] ) );

		$this->assertArrayHasKey( 'errors', $actual, wp_json_encode( $actual ) );
		$this->assertNotNull( $before );
		$this->assertSame( $before, $read( $id ) );

		$malformed = $this->mutate( $mutation, $type, array_merge( $input, [ 'id' => 'not-a-global-id' ] ) );
		$this->assertSame( $malformed['errors'][0]['message'] ?? null, $actual['errors'][0]['message'] );
	}

	/**
	 * Global IDs built from a post type or taxonomy name, the format used before 1.0, are rejected
	 * like any other ID of an unknown type.
	 */
	public function testGlobalIdBuiltFromAPostTypeOrTaxonomyNameIsRejected(): void {
		$page     = $this->factory()->post->create(
			[
				'post_type'  => 'page',
				'post_title' => 'Original',
			]
		);
		$category = $this->factory()->term->create(
			[
				'taxonomy' => 'category',
				'name'     => 'Original',
			]
		);

		$actual = $this->mutate(
			'updatePage',
			'UpdatePageInput',
			[
				'id'    => Relay::toGlobalId( 'page', (string) $page ),
				'title' => 'Changed',
			]
		);
		$this->assertArrayHasKey( 'errors', $actual, wp_json_encode( $actual ) );
		clean_post_cache( $page );
		$this->assertSame( 'Original', get_post( $page )->post_title );

		$actual = $this->mutate(
			'updateCategory',
			'UpdateCategoryInput',
			[
				'id'   => Relay::toGlobalId( 'category', (string) $category ),
				'name' => 'Changed',
			]
		);
		$this->assertArrayHasKey( 'errors', $actual, wp_json_encode( $actual ) );
		clean_term_cache( $category, 'category' );
		$this->assertSame( 'Original', get_term( $category, 'category' )->name );
	}

	/**
	 * Creates a page with a parent and returns [ the page, its parent, another page ].
	 *
	 * @return int[]
	 */
	private function create_pages(): array {
		$parent = $this->factory()->post->create( [ 'post_type' => 'page' ] );
		$page   = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_parent' => $parent,
			]
		);
		$other  = $this->factory()->post->create( [ 'post_type' => 'page' ] );

		return [ $page, $parent, $other ];
	}

	/**
	 * A parentId that isn't a valid post ID is an error and leaves the parent alone. A malformed
	 * one used to move the page to the top level, and another kind's ID used the post with its number.
	 */
	public function testInvalidParentIdLeavesTheParentAlone(): void {
		[ $page, $parent, $other ] = $this->create_pages();

		foreach ( [ 'not-a-global-id', Relay::toGlobalId( 'user', (string) $other ) ] as $parent_id ) {
			$actual = $this->mutate(
				'updatePage',
				'UpdatePageInput',
				[
					'id'       => (string) $page,
					'parentId' => $parent_id,
				]
			);

			$this->assertSame( 'The parent ID is not a valid ID', $actual['errors'][0]['message'] ?? null, $parent_id );
			clean_post_cache( $page );
			$this->assertSame( $parent, get_post( $page )->post_parent, $parent_id );
		}
	}

	/**
	 * A parentId of another kind is rejected when creating a page too, and no page is created.
	 */
	public function testParentIdOfAnotherTypeIsRejectedOnCreate(): void {
		$other = $this->factory()->post->create( [ 'post_type' => 'page' ] );
		$count = (int) wp_count_posts( 'page' )->draft;

		$actual = $this->mutate(
			'createPage',
			'CreatePageInput',
			[
				'title'    => 'New',
				'parentId' => Relay::toGlobalId( 'user', (string) $other ),
			]
		);

		$this->assertSame( 'The parent ID is not a valid ID', $actual['errors'][0]['message'] ?? null );
		wp_cache_flush();
		$this->assertSame( $count, (int) wp_count_posts( 'page' )->draft );
	}

	/**
	 * A post's own global ID, its database ID, and 0 or an empty string for no parent, still work as a parentId.
	 */
	public function testValidParentIdStillMovesThePage(): void {
		[ $page, $parent, $other ] = $this->create_pages();

		$cases = [
			[ Relay::toGlobalId( 'post', (string) $other ), $other ],
			[ (string) $other, $other ],
			[ '0', 0 ],
			[ '', 0 ],
		];

		foreach ( $cases as [ $parent_id, $expected ] ) {
			wp_update_post(
				[
					'ID'          => $page,
					'post_parent' => $parent,
				]
			);

			$actual = $this->mutate(
				'updatePage',
				'UpdatePageInput',
				[
					'id'       => (string) $page,
					'parentId' => (string) $parent_id,
				]
			);

			$this->assertArrayNotHasKey( 'errors', $actual, wp_json_encode( $actual ) );
			clean_post_cache( $page );
			$this->assertSame( $expected, get_post( $page )->post_parent, $parent_id );
		}
	}

	/**
	 * An authorId of another kind is rejected, on create and on update.
	 */
	public function testAuthorIdOfAnotherTypeIsRejected(): void {
		$editor   = $this->factory()->user->create( [ 'role' => 'editor' ] );
		$post     = $this->factory()->post->create( [ 'post_author' => $this->admin ] );
		$wrong_id = Relay::toGlobalId( 'post', (string) $editor );

		$actual = $this->mutate(
			'updatePost',
			'UpdatePostInput',
			[
				'id'       => (string) $post,
				'authorId' => $wrong_id,
			]
		);
		$this->assertSame( 'The provided `authorId` is not a valid user', $actual['errors'][0]['message'] ?? null );
		clean_post_cache( $post );
		$this->assertSame( (string) $this->admin, get_post( $post )->post_author );

		$count  = (int) wp_count_posts()->draft;
		$actual = $this->mutate(
			'createPost',
			'CreatePostInput',
			[
				'title'    => 'New',
				'authorId' => $wrong_id,
			]
		);
		$this->assertSame( 'The provided `authorId` is not a valid user', $actual['errors'][0]['message'] ?? null );
		wp_cache_flush();
		$this->assertSame( $count, (int) wp_count_posts()->draft );
	}

	/**
	 * A comment parent that isn't a valid comment ID is an error, on create and on update.
	 */
	public function testInvalidCommentParentIsRejected(): void {
		$post   = $this->factory()->post->create();
		$parent = $this->factory()->comment->create( [ 'comment_post_ID' => $post ] );
		$other  = $this->factory()->comment->create( [ 'comment_post_ID' => $post ] );
		$reply  = $this->factory()->comment->create(
			[
				'comment_post_ID' => $post,
				'comment_parent'  => $parent,
			]
		);

		foreach ( [ 'not-a-global-id', Relay::toGlobalId( 'post', (string) $other ) ] as $parent_id ) {
			$actual = $this->mutate(
				'updateComment',
				'UpdateCommentInput',
				[
					'id'     => (string) $reply,
					'parent' => $parent_id,
				]
			);

			$this->assertSame( 'The parent ID is not a valid ID', $actual['errors'][0]['message'] ?? null, $parent_id );
			clean_comment_cache( $reply );
			$this->assertSame( (string) $parent, get_comment( $reply )->comment_parent, $parent_id );
		}

		$count  = count( get_comments( [ 'post_id' => $post ] ) );
		$actual = $this->mutate(
			'createComment',
			'CreateCommentInput',
			[
				'commentOn' => $post,
				'content'   => 'A reply',
				'parent'    => Relay::toGlobalId( 'post', (string) $other ),
			]
		);
		$this->assertSame( 'The parent ID is not a valid ID', $actual['errors'][0]['message'] ?? null );
		$this->assertCount( $count, get_comments( [ 'post_id' => $post ] ) );
	}

	/**
	 * A term parentId of another kind is rejected.
	 */
	public function testTermParentIdOfAnotherTypeIsRejected(): void {
		$parent = $this->factory()->term->create( [ 'taxonomy' => 'category' ] );
		$other  = $this->factory()->term->create( [ 'taxonomy' => 'category' ] );
		$child  = $this->factory()->term->create(
			[
				'taxonomy' => 'category',
				'parent'   => $parent,
			]
		);

		$actual = $this->mutate(
			'updateCategory',
			'UpdateCategoryInput',
			[
				'id'       => Relay::toGlobalId( 'term', (string) $child ),
				'parentId' => Relay::toGlobalId( 'post', (string) $other ),
			]
		);

		$this->assertSame( 'The parent ID is not a valid ID', $actual['errors'][0]['message'] ?? null );
		clean_term_cache( $child, 'category' );
		$this->assertSame( $parent, get_term( $child, 'category' )->parent );
	}

	/**
	 * A reassignId of another kind is rejected, and the user isn't deleted.
	 */
	public function testReassignIdOfAnotherTypeIsRejected(): void {
		$user  = $this->factory()->user->create();
		$other = $this->factory()->user->create();

		$actual = $this->mutate(
			'deleteUser',
			'DeleteUserInput',
			[
				'id'         => (string) $user,
				'reassignId' => Relay::toGlobalId( 'post', (string) $other ),
			]
		);

		$this->assertSame( 'The user ID passed to `reassignId` is invalid', $actual['errors'][0]['message'] ?? null );
		$this->assertNotFalse( get_userdata( $user ) );
	}

	/**
	 * A media item's parentId of another kind is rejected, and the media item stays where it is.
	 */
	public function testMediaItemParentIdOfAnotherTypeIsRejected(): void {
		$parent = $this->factory()->post->create();
		$other  = $this->factory()->post->create();
		$media  = $this->factory()->post->create(
			[
				'post_type'      => 'attachment',
				'post_mime_type' => 'image/jpeg',
				'post_parent'    => $parent,
			]
		);

		$actual = $this->mutate(
			'updateMediaItem',
			'UpdateMediaItemInput',
			[
				'id'       => (string) $media,
				'parentId' => Relay::toGlobalId( 'user', (string) $other ),
			]
		);

		$this->assertSame( 'The parent ID is not a valid ID', $actual['errors'][0]['message'] ?? null );
		clean_post_cache( $media );
		$this->assertSame( $parent, get_post( $media )->post_parent );
	}

	/**
	 * A term to connect by global ID has to be a term's ID. Another kind's ID used to connect the
	 * term with its number.
	 */
	public function testTermNodeIdOfAnotherTypeIsNotConnected(): void {
		$category = $this->factory()->term->create( [ 'taxonomy' => 'category' ] );
		$post     = $this->factory()->post->create();

		$actual = $this->graphql(
			[
				'query'     => 'mutation ( $id: ID!, $cat: ID! ) { updatePost( input: { id: $id, categories: { append: false, nodes: [ { id: $cat } ] } } ) { clientMutationId } }',
				'variables' => [
					'id'  => (string) $post,
					'cat' => Relay::toGlobalId( 'user', (string) $category ),
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual, wp_json_encode( $actual ) );
		$this->assertNotContains( $category, wp_get_post_categories( $post ) );
	}

	/**
	 * createMediaItem rejects an authorId or parentId of another kind before it downloads the file.
	 * The file URL can't resolve, so a download would fail with a different error.
	 */
	public function testCreateMediaItemRejectsIdsOfAnotherTypeBeforeDownloading(): void {
		$other = $this->factory()->post->create();
		$count = (int) wp_count_posts( 'attachment' )->inherit;

		$cases = [
			'authorId' => [ Relay::toGlobalId( 'post', (string) $this->admin ), 'The provided `authorId` is not a valid user' ],
			'parentId' => [ Relay::toGlobalId( 'user', (string) $other ), 'The parent ID is not a valid ID' ],
		];

		foreach ( $cases as $field => [ $value, $message ] ) {
			$actual = $this->mutate(
				'createMediaItem',
				'CreateMediaItemInput',
				[
					'filePath' => 'https://example.invalid/image.jpg',
					$field     => $value,
				]
			);

			$this->assertSame( $message, $actual['errors'][0]['message'] ?? null, $field );
		}

		wp_cache_flush();
		$this->assertSame( $count, (int) wp_count_posts( 'attachment' )->inherit );
	}

	/**
	 * A media item's parentId of 0 or an empty string leaves its parent unchanged, as before.
	 */
	public function testMediaItemParentIdZeroOrEmptyLeavesTheParent(): void {
		$parent = $this->factory()->post->create();
		$media  = $this->factory()->post->create(
			[
				'post_type'      => 'attachment',
				'post_mime_type' => 'image/jpeg',
				'post_parent'    => $parent,
			]
		);

		foreach ( [ '0', '' ] as $parent_id ) {
			$actual = $this->mutate(
				'updateMediaItem',
				'UpdateMediaItemInput',
				[
					'id'       => (string) $media,
					'parentId' => $parent_id,
				]
			);

			$this->assertArrayNotHasKey( 'errors', $actual, wp_json_encode( $actual ) );
			clean_post_cache( $media );
			$this->assertSame( $parent, get_post( $media )->post_parent, $parent_id );
		}
	}

	/**
	 * The right kind of global ID still works for authorId, a comment's parent, a term's parentId
	 * and reassignId.
	 */
	public function testOwnGlobalIdStillWorksForOtherIdInputs(): void {
		$editor = $this->factory()->user->create( [ 'role' => 'editor' ] );
		$post   = $this->factory()->post->create( [ 'post_author' => $this->admin ] );

		$actual = $this->mutate(
			'updatePost',
			'UpdatePostInput',
			[
				'id'       => (string) $post,
				'authorId' => Relay::toGlobalId( 'user', (string) $editor ),
			]
		);
		$this->assertArrayNotHasKey( 'errors', $actual, wp_json_encode( $actual ) );
		clean_post_cache( $post );
		$this->assertSame( (string) $editor, get_post( $post )->post_author );

		$parent  = $this->factory()->comment->create( [ 'comment_post_ID' => $post ] );
		$comment = $this->factory()->comment->create( [ 'comment_post_ID' => $post ] );
		$actual  = $this->mutate(
			'updateComment',
			'UpdateCommentInput',
			[
				'id'     => (string) $comment,
				'parent' => Relay::toGlobalId( 'comment', (string) $parent ),
			]
		);
		$this->assertArrayNotHasKey( 'errors', $actual, wp_json_encode( $actual ) );
		clean_comment_cache( $comment );
		$this->assertSame( (string) $parent, get_comment( $comment )->comment_parent );

		$term_parent = $this->factory()->term->create( [ 'taxonomy' => 'category' ] );
		$term        = $this->factory()->term->create( [ 'taxonomy' => 'category' ] );
		$actual      = $this->mutate(
			'updateCategory',
			'UpdateCategoryInput',
			[
				'id'       => Relay::toGlobalId( 'term', (string) $term ),
				'parentId' => Relay::toGlobalId( 'term', (string) $term_parent ),
			]
		);
		$this->assertArrayNotHasKey( 'errors', $actual, wp_json_encode( $actual ) );
		clean_term_cache( $term, 'category' );
		$this->assertSame( $term_parent, get_term( $term, 'category' )->parent );

		$user       = $this->factory()->user->create( [ 'role' => 'author' ] );
		$users_post = $this->factory()->post->create( [ 'post_author' => $user ] );
		$actual     = $this->mutate(
			'deleteUser',
			'DeleteUserInput',
			[
				'id'         => (string) $user,
				'reassignId' => Relay::toGlobalId( 'user', (string) $editor ),
			]
		);
		$this->assertArrayNotHasKey( 'errors', $actual, wp_json_encode( $actual ) );
		clean_post_cache( $users_post );
		$this->assertSame( (string) $editor, get_post( $users_post )->post_author );
	}
}
