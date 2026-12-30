<?php

class NodesTest extends \lucatume\WPBrowser\TestCase\WPTestCase {

	public $admin;

	public function setUp(): void {
		// before
		parent::setUp();

		$this->admin = $this->factory()->user->create(
			[
				'role' => 'administrator',
			]
		);

		if ( is_multisite() ) {
			grant_super_admin( $this->admin );
		}
	}

	public function tearDown(): void {

		// then
		parent::tearDown();
	}

	public function testNodeQueryWithVariables(): void {

		/**
		 * Set up the $args
		 */
		$args = [
			'post_status'  => 'publish',
			'post_content' => 'Test page content',
			'post_title'   => 'Test Page Title for NodeQueryWithVariables',
			'post_type'    => 'page',
			'post_author'  => $this->admin,
		];

		/**
		 * Create the page
		 */
		$page_id = $this->factory->post->create( $args );

		/**
		 * Create the global ID based on the post_type and the created $id
		 */
		$global_id = \GraphQLRelay\Relay::toGlobalId( 'post', $page_id );

		wp_set_current_user( $this->admin );

		/**
		 * Create the query string to pass to the $query
		 */
		$query = '
		query getPageByNode( $id:ID! ) {
			node( id:$id ) {
				__typename
				...on Page {
					pageId
				}
			}
		}';

		$variables = [
			'id' => $global_id,
		];

		/**
		 * Run the GraphQL query
		 */
		$actual = do_graphql_request( $query, 'getPageByNode', $variables );

		codecept_debug( $actual );

		/**
		 * Establish the expectation for the output of the query
		 */
		$expected = [
			'node' => [
				'__typename' => 'Page',
				'pageId'     => $page_id,
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * testPageNodeQuery
	 *
	 * @since 0.0.5
	 */
	public function testPageNodeQuery(): void {

		/**
		 * Set up the $args
		 */
		$args = [
			'post_status'  => 'publish',
			'post_content' => 'Test page content',
			'post_title'   => 'Test Page Title for PageNodeQuery',
			'post_type'    => 'page',
			'post_author'  => $this->admin,
		];

		/**
		 * Create the page
		 */
		$page_id = $this->factory->post->create( $args );

		/**
		 * Create the global ID based on the post_type and the created $id
		 */
		$global_id = \GraphQLRelay\Relay::toGlobalId( 'post', $page_id );

		/**
		 * Create the query string to pass to the $query
		 */
		$query = "
		query {
			node(id: \"{$global_id}\") {
				__typename
				...on Page {
					pageId
				}
			}
		}";

		/**
		 * Run the GraphQL query
		 */
		$actual = do_graphql_request( $query );

		/**
		 * Establish the expectation for the output of the query
		 */
		$expected = [
			'node' => [
				'__typename' => 'Page',
				'pageId'     => $page_id,
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * testPostNodeQuery
	 *
	 * @since 0.0.5
	 */
	public function testPostNodeQuery(): void {

		$args = [
			'post_status'  => 'publish',
			'post_content' => 'Test post content',
			'post_title'   => 'Test post Title for PostNodeQuery',
			'post_type'    => 'post',
			'post_author'  => $this->admin,
		];

		$post_id = $this->factory->post->create( $args );

		$global_id = \GraphQLRelay\Relay::toGlobalId( 'post', $post_id );

		$query  = "
		query {
			node(id: \"{$global_id}\") {
				__typename
				... on Post {
					postId
				}
			}
		}";
		$actual = do_graphql_request( $query );

		$expected = [
			'node' => [
				'__typename' => 'Post',
				'postId'     => $post_id,
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * testAttachmentNodeQuery
	 *
	 * @since 0.0.5
	 */
	public function testAttachmentNodeQuery(): void {

		$args = [
			'post_status'  => 'inherit',
			'post_content' => 'Test attachment content',
			'post_title'   => 'Test attachment Title for AttachmentNodeQuery',
			'post_type'    => 'attachment',
			'post_author'  => $this->admin,
		];

		$attachment_id = $this->factory->post->create( $args );
		$global_id     = \GraphQLRelay\Relay::toGlobalId( 'post', $attachment_id );
		$query         = "
		query {
			node(id: \"{$global_id}\") {
				__typename
				...on MediaItem {
					mediaItemId
				}
			}
		}";
		$actual        = do_graphql_request( $query );

		$expected = [
			'node' => [
				'__typename'  => 'MediaItem',
				'mediaItemId' => $attachment_id,
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * testPluginNodeQuery
	 *
	 * @since 0.0.5
	 */
	public function testPluginNodeQuery(): void {

		$plugin_path = 'wp-graphql/wp-graphql.php';
		$global_id   = \GraphQLRelay\Relay::toGlobalId( 'plugin', $plugin_path );
		$query       = "
		query {
			node(id: \"{$global_id}\") {
				__typename
				... on Plugin {
					path
				}
			}
		}";

		wp_set_current_user( $this->admin );
		$actual = graphql( [ 'query' => $query ] );

		codecept_debug( $actual );

		$expected = [
			'node' => [
				'__typename' => 'Plugin',
				'path'       => $plugin_path,
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * testThemeNodeQuery
	 *
	 * @since 0.0.5
	 */
	public function testThemeNodeQuery(): void {

		$themes       = wp_get_themes();
		$active_theme = $themes[ array_key_first( $themes ) ]->get_stylesheet();
		update_option( 'template', $active_theme );
		update_option( 'stylesheet', $active_theme );

		$global_id = \GraphQLRelay\Relay::toGlobalId( 'theme', $active_theme );
		$query     = "
		query {
			node(id: \"{$global_id}\") {
				__typename
				...on Theme{
					slug
				}
			}
		}";
		wp_set_current_user( $this->admin );
		$actual = do_graphql_request( $query );

		codecept_debug( $actual );

		$expected = [
			'node' => [
				'__typename' => 'Theme',
				'slug'       => $active_theme,
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * testUserNodeQuery
	 *
	 * @dataProvider dataProviderUserNode
	 *
	 * @param bool $has_posts whether or not the user has published posts
	 *
	 * @since 0.0.5
	 *
	 * @throws \Exception
	 */
	public function testUserNodeQuery( $has_posts, $user, $private ): void {

		$user_args = [
			'role'       => 'editor',
			'user_email' => 'graphqliscool@wpgraphql.com',
		];

		$user_id = $this->factory->user->create( $user_args );

		if ( true === $has_posts ) {
			$this->factory()->post->create(
				[
					'post_author' => $user_id,
				]
			);
		}

		if ( ! empty( $user ) ) {
			switch ( $user ) {
				case 'admin':
					$current_user = $this->admin;
					break;
				case 'owner':
					$current_user = $user_id;
					break;
				default:
					$current_user = 0;
					break;
			}

			wp_set_current_user( $current_user );
		}

		$global_id = \GraphQLRelay\Relay::toGlobalId( 'user', $user_id );
		$query     = "
		query {
			node(id: \"{$global_id}\") {
				__typename
				...on User{
					userId
				}
			}
		}
		";
		$actual    = do_graphql_request( $query );

		codecept_debug( $actual );

		$expected = [
			'node' => [
				'__typename' => 'User',
				'userId'     => $user_id,
			],
		];

		if ( true === $private ) {
			$expected['node'] = null;
		}

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( $expected, $actual['data'] );
	}

	public function dataProviderUserNode() {
		return [
			[
				'has_posts' => true,
				'user'      => '',
				'private'   => false,
			],
			[
				'has_posts' => false,
				'user'      => '',
				'private'   => true,
			],
			[
				'has_posts' => false,
				'user'      => 'admin',
				'private'   => false,
			],
			[
				'has_posts' => false,
				'user'      => 'owner',
				'private'   => false,
			],
		];
	}

	/**
	 * testCommentNodeQuery
	 *
	 * @since 0.0.5
	 */
	public function testCommentNodeQuery(): void {

		$user_args = [
			'role'       => 'editor',
			'user_email' => 'graphqliscool@wpgraphql.com',
		];

		$user_id = $this->factory->user->create( $user_args );

		$post_id = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Post for CommentNodeQuery',
				'post_author' => $this->admin,
			]
		);

		$comment_args = [
			'user_id'         => $user_id,
			'comment_content' => 'GraphQL is really awesome, dude!',
			'comment_post_ID' => $post_id,
		];
		$comment_id   = $this->factory()->comment->create( $comment_args );

		$global_id = \GraphQLRelay\Relay::toGlobalId( 'comment', $comment_id );
		$query     = "
		query {
			node(id: \"{$global_id}\") {
				__typename
				...on Comment{
					commentId
				}
			}
		}
		";
		$actual    = do_graphql_request( $query );

		$expected = [
			'node' => [
				'__typename' => 'Comment',
				'commentId'  => $comment_id,
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * Test that a comment author can be retrieved in a single node
	 */
	public function testCommentAuthorQuery(): void {

		// A comment author is only visible where its comment is, and a comment needs a
		// published post to be visible.
		$comment_args = [
			'comment_post_ID'      => $this->factory->post->create( [ 'post_status' => 'publish' ] ),
			'comment_author_email' => 'yoyoyo@wpgraphql.com',
			'comment_author'       => 'Test Author',
			'comment_author_url'   => 'wpgraphql.com',
			'comment_content'      => 'JsOnB00l smellz',
		];

		$comment_id = $this->factory->comment->create( $comment_args );
		$global_id  = \GraphQLRelay\Relay::toGlobalId( 'comment_author', $comment_id );

		$query = "
		query {
			node(id: \"{$global_id}\") {
				__typename
				...on CommentAuthor {
					id
				}
			}
		}
		";

		$actual = do_graphql_request( $query );

		$expected = [
			'node' => [
				'__typename' => 'CommentAuthor',
				'id'         => $global_id,
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * Tests querying for a single post node
	 */
	public function testSuccessfulPostTypeResolver(): void {

		$query = '
		{
			node(id:"cG9zdF90eXBlOnBvc3Q="){
			...on ContentType {
				name
			}
			}
		}
		';

		$actual = do_graphql_request( $query );

		$expected = [
			'node' => [
				'name' => 'post',
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * Tests querying for a single post node where the post id doesn't exist
	 */
	public function testUnsuccessfulPostTypeResolver(): void {

		$id = \GraphQLRelay\Relay::toGlobalId( 'post_type', 'non-existent-type' );

		$query = "
		{
			node(id:\"$id\"){
			...on ContentType {
				name
			}
			}
		}
		";

		$actual = do_graphql_request( $query );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['node'] );
	}

	/**
	 * Tests querying for a single taxonomy node
	 */
	public function testSuccessfulTaxonomyResolver(): void {

		$query = '
		{
			node(id:"dGF4b25vbXk6Y2F0ZWdvcnk="){
			...on Taxonomy {
				name
			}
			}
		}
		';

		$actual = do_graphql_request( $query );

		$expected = [
			'node' => [
				'name' => 'category',
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * Tests querying for a single taxonomy node where the ID doesn't exist
	 */
	public function testUnsuccessfulTaxonomyResolver(): void {

		$query = '
		{
			node(id:"dGF4b25vbXk6dGVzdA=="){
			...on Taxonomy {
				name
			}
			}
		}
		';

		$actual = do_graphql_request( $query );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['node'] );
	}

	/**
	 * Tests querying for a single comment node where the comment ID doesn't exist
	 */
	public function testUnsuccessfulCommentResolver(): void {

		$query = '
		{
			node(id:"nonExistentId"){
			...on Comment {
				id
			}
			}
		}
		';

		$actual = do_graphql_request( $query );

		$this->assertArrayHasKey( 'errors', $actual );
	}
}
