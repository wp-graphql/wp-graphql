<?php

class NodeByUriTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public $post;
	public $page;
	public $user;

	public function setUp(): void {
		parent::setUp();
		// Set category base to empty string to avoid issues with the test

		$this->set_permalink_structure( '/%year%/%monthnum%/%day%/%postname%/' );
		create_initial_taxonomies();

		register_post_type(
			'by_uri_cpt',
			[
				'show_in_graphql'     => true,
				'graphql_single_name' => 'CustomType',
				'graphql_plural_name' => 'CustomTypes',
				'public'              => true,
				'has_archive'         => true,
			]
		);

		register_taxonomy(
			'by_uri_tax',
			'by_uri_cpt',
			[
				'show_in_graphql'     => true,
				'graphql_single_name' => 'CustomTax',
				'graphql_plural_name' => 'CustomTaxes',
				'default_term'        => [
					'name' => 'Default Term',
					'slug' => 'default-term',
				],
			]
		);

		flush_rewrite_rules( true );

		$this->clearSchema();

		$this->user = $this->factory()->user->create(
			[
				'role' => 'administrator',
			]
		);
	}

	public function tearDown(): void {
		wp_delete_user( $this->user );
		unregister_post_type( 'by_uri_cpt' );
		unregister_taxonomy( 'by_uri_tax' );

		$this->clearSchema();
		$this->set_permalink_structure( '/%year%/%monthnum%/%day%/%postname%/' );

		parent::tearDown();
	}

	public function getQuery(): string {
		return '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				...on DatabaseIdentifier {
					databaseId
				}
				uri
				isPostsPage
				isFrontPage
			}
		}
		';
	}

	/**
	 * When WordPress is installed in a subdirectory, the full home URL (e.g.
	 * `/blog/`) must resolve to the home page, not return null. Previously only a
	 * literal `/` resolved the home page; the full home URL was left unresolved
	 * because parse_request() strips the home path, leaving an empty request that
	 * the resolver did not recognize as the home page.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/3775
	 */
	public function testHomePageResolvesByFullUrlInSubdirectoryInstall(): void {
		$page_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Subdir Front Page',
			]
		);
		update_option( 'page_on_front', $page_id );
		update_option( 'show_on_front', 'page' );

		$child = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'About',
				'post_name'   => 'about',
			]
		);

		// The detection must not be coupled to any particular subdirectory name, so
		// exercise several arbitrary names including a nested path.
		foreach ( [ 'blog', 'wp-in-subdirectory', 'cms/site' ] as $subdir ) {
			$this->assertSubdirectoryHomeResolves( $subdir, $page_id, $child );
		}
	}

	/**
	 * Asserts that, with WordPress simulated as installed under the given
	 * subdirectory, the full home URL resolves to the front page and a real page
	 * below the home still resolves normally.
	 *
	 * @param string $subdir   The subdirectory the install is simulated under (no surrounding slashes).
	 * @param int    $page_id  The page set as the static front page.
	 * @param int    $child_id A non-home page used to confirm normal resolution still works.
	 */
	protected function assertSubdirectoryHomeResolves( string $subdir, int $page_id, int $child_id ): void {
		$subdir_home = home_url() . '/' . $subdir;
		$home_filter = static function () use ( $subdir_home ) {
			return $subdir_home;
		};
		add_filter( 'home_url', $home_filter );
		add_filter( 'option_home', $home_filter );

		$GLOBALS['wp_rewrite']->init();
		flush_rewrite_rules( true );

		$query = $this->getQuery();

		// The full subdirectory home URL must resolve the front page, with and
		// without a trailing slash.
		foreach ( [ "/{$subdir}", "/{$subdir}/" ] as $uri ) {
			$actual = $this->graphql( [ 'query' => $query, 'variables' => [ 'uri' => $uri ] ] );

			$this->assertArrayNotHasKey( 'errors', $actual, "Errors for uri {$uri}" );
			$this->assertNotNull( $actual['data']['nodeByUri'], "Expected the home page to resolve for uri {$uri}" );
			$this->assertSame( 'Page', $actual['data']['nodeByUri']['__typename'], "Wrong typename for uri {$uri}" );
			$this->assertSame( $page_id, $actual['data']['nodeByUri']['databaseId'], "Wrong node for uri {$uri}" );
			$this->assertTrue( $actual['data']['nodeByUri']['isFrontPage'], "Expected isFrontPage for uri {$uri}" );
		}

		// A real page below the subdirectory home must still resolve normally
		// (the home detection must not swallow non-home requests).
		$actual = $this->graphql( [ 'query' => $query, 'variables' => [ 'uri' => "/{$subdir}/about/" ] ] );
		$this->assertArrayNotHasKey( 'errors', $actual, "Errors resolving child for subdir {$subdir}" );
		$this->assertSame( $child_id, $actual['data']['nodeByUri']['databaseId'], "Child page should resolve under subdir {$subdir}" );
		$this->assertFalse( $actual['data']['nodeByUri']['isFrontPage'], "Child page should not be the front page under subdir {$subdir}" );

		remove_filter( 'home_url', $home_filter );
		remove_filter( 'option_home', $home_filter );
	}

	/**
	 * Test Comment URIs
	 */
	public function testCommentByUri(): void {
		$post_one_id = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Test commentByUri 1',
				'post_author' => $this->user,
			]
		);

		$post_two_id = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Test commentByUri 2',
				'post_author' => $this->user,
			]
		);

		$comment_one_id = $this->factory()->comment->create(
			[
				'comment_post_ID'      => $post_one_id,
				'comment_content'      => 'Test comment 1',
				'comment_author'       => 'Test Author 1',
				'comment_author_email' => 'info@test-comment-author1.test',
			]
		);

		$comment_two_id = $this->factory()->comment->create(
			[
				'comment_post_ID'      => $post_one_id,
				'comment_content'      => 'Test comment 2',
				'comment_author'       => 'Test Author 2',
				'comment_author_email' => 'info@test-comment-author2.test',
			]
		);

		$comment_three_id = $this->factory()->comment->create(
			[
				'comment_post_ID'      => $post_two_id,
				'comment_content'      => 'Test comment 3',
				'comment_author'       => 'Test Author 3',
				'comment_author_email' => 'info@test-comment-author3.test',
			]
		);

		$child_comment_id = $this->factory()->comment->create(
			[
				'comment_post_ID' => $post_two_id,
				'comment_content' => 'Test child comment',
				'comment_author'  => 'Test Child Author',
				'comment_parent'  => $comment_three_id,
			]
		);

		$query = $this->getQuery();

		// Test bad URI should return null.
		$uri = '/2022/12/31/bad-uri/#comment-99999999';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['nodeByUri'], 'nodeByUri should return null when no comment is found' );

		// Test Bad comment on good Post returns null.
		$uri = wp_make_link_relative( get_permalink( $post_one_id ) ) . '#comment-99999999';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['nodeByUri'], 'nodeByUri should return null when no comment is found, even if the post is valid' );

		// Test Fake comment on good post returns Post.
		$uri = wp_make_link_relative( get_permalink( $post_one_id ) ) . '#comment-NaN';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'Post', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $post_one_id, $actual['data']['nodeByUri']['databaseId'] );
		$this->assertSame( wp_make_link_relative( get_permalink( $post_one_id ) ), $actual['data']['nodeByUri']['uri'] );

		// Test with good comment on good post.
		$uri = wp_make_link_relative( get_comment_link( $comment_one_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'Comment', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $comment_one_id, $actual['data']['nodeByUri']['databaseId'] );
		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'] );

		// Test multiple comments on the same post.
		$uri = wp_make_link_relative( get_comment_link( $comment_two_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'Comment', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $comment_two_id, $actual['data']['nodeByUri']['databaseId'] );
		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'] );

		// Test comments on another post.
		$uri = wp_make_link_relative( get_comment_link( $comment_three_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'Comment', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $comment_three_id, $actual['data']['nodeByUri']['databaseId'] );
		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'] );

		// Test child comment on another post.
		$uri = wp_make_link_relative( get_comment_link( $child_comment_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'Comment', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $child_comment_id, $actual['data']['nodeByUri']['databaseId'] );
		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'] );

		// Clean up
		wp_delete_comment( $comment_one_id, true );
		wp_delete_comment( $comment_two_id, true );
		wp_delete_comment( $comment_three_id, true );
		wp_delete_comment( $child_comment_id, true );
		wp_delete_post( $post_one_id, true );
		wp_delete_post( $post_two_id, true );
	}

	/**
	 * Test Post URIs
	 */
	public function testPostByUri(): void {
		$post_id = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Test postByUri',
				'post_author' => $this->user,
			]
		);

		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				...on Post {
					databaseId
				}
				isContentNode
				isTermNode
				uri
			}
		}
		';

		$expected_graphql_type = ucfirst( get_post_type_object( 'post' )->graphql_single_name );

		// Test with bad URI
		$uri = '/2022/12/31/bad-uri/';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['nodeByUri'], 'nodeByUri should return null when no post is found' );

		$uri = wp_make_link_relative( get_permalink( $post_id ) );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 *  uri => /{year}/{month}/{day}/test-postbyuri/
		 * 'page' => '',
		 * 'year => {year},
		 * 'monthnum' => {month},
		 * 'day' => {day},
		 * 'name' => 'test-postbyuri',
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $post_id, $actual );
		$this->assertTrue( $actual['data']['nodeByUri']['isContentNode'] );
		$this->assertFalse( $actual['data']['nodeByUri']['isTermNode'] );

		// A paged post should return the same results.
		$expected = $actual;

		$uri = $uri . user_trailingslashit( 1, 'single_paged' );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertEquals( $expected, $actual, 'Paged post should return the same results as the first page' );

		// A post with an anchor should return the same results.
		$uri = wp_make_link_relative( get_permalink( $post_id ) );
		// Test with /#anchor
		$uri = $uri . '#anchor';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertEquals( $expected, $actual, 'Post with anchor should return the same results as the first page' );

		// Test with #anchor
		$uri = str_replace( '/#', '#', $uri );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertEquals( $expected, $actual, 'Post with anchor should return the same results as the first page' );

		// Test with fixed base.
		$this->set_permalink_structure( '/blog/%year%/%monthnum%/%day%/%postname%/' );

		$uri = wp_make_link_relative( get_permalink( $post_id ) );

		codecept_debug( $uri );

		// Querying without the base should return null.
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => str_replace( '/blog', '', $uri ),
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['nodeByUri'], 'nodeByUri should return null if no base was included' );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri => /blog/{year}/{month}/{day}/test-postbyuri/
		 * 'page' => '',
		 * 'year => {year},
		 * 'monthnum' => {month},
		 * 'day' => {day},
		 * 'name' => 'test-postbyuri',
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $post_id, $actual );
	}

	public function testPostWithSlugConflicts(): void {
		$post_args = [
			'post_type'   => 'post',
			'post_status' => 'publish',
			'post_title'  => 'Test postWithSlugConflictsByUri',
			'post_author' => $this->user,
		];

		$post_1_id = $this->factory()->post->create( $post_args );
		$post_2_id = $this->factory()->post->create( $post_args );

		$query = $this->getQuery();

		$expected_graphql_type = ucfirst( get_post_type_object( 'post' )->graphql_single_name );

		// Test first post resolution
		$uri = wp_make_link_relative( get_permalink( $post_1_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $post_1_id, $actual );

		// Test second post resolution
		$uri = wp_make_link_relative( get_permalink( $post_2_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $post_2_id, $actual );
	}

	/**
	 * Test Page URIs
	 */
	public function testPageByUri(): void {
		$page_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Test pageByUri',
				'post_author' => $this->user,
			]
		);

		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				...on Page {
					databaseId
				}
				isTermNode
				isContentNode
				uri
			}
		}
		';

		$expected_graphql_type = ucfirst( get_post_type_object( 'page' )->graphql_single_name );

		// Test with a bad URI.
		$uri = '/bad-uri/';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['nodeByUri'] );

		// Test with valid uri.
		$uri = wp_make_link_relative( get_permalink( $page_id ) );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri => /test-pagebyuri/
		 * page => '',
		 * pagename => 'test-pagebyuri',
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $page_id, $actual );
		$this->assertTrue( $actual['data']['nodeByUri']['isContentNode'] );
		$this->assertFalse( $actual['data']['nodeByUri']['isTermNode'] );

		// Test with fixed base.
		$this->set_permalink_structure( '/blog/%year%/%monthnum%/%day%/%postname%/' );

		$uri = wp_make_link_relative( get_permalink( $page_id ) );

		// Test without base.
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => '/not-real',
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['nodeByUri'] );

		// Test with unwanted base.
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => '/blog' . $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['nodeByUri'] );

		// Test with actual uri
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $page_id, $actual );
	}

	public function testPageWithIdenticalSlugs(): void {
		$parent_1_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Test Parent 1 Page',
				'post_author' => $this->user,
			]
		);
		$parent_2_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Test Parent 2 Page',
				'post_author' => $this->user,
			]
		);

		$child_page_args = [
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Test Child Page With Identical Slugs',
			'post_author' => $this->user,
		];

		$child_1_id = $this->factory()->post->create( $child_page_args + [ 'post_parent' => $parent_1_id ] );
		$child_2_id = $this->factory()->post->create( $child_page_args + [ 'post_parent' => $parent_2_id ] );

		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				... on Page {
					databaseId
					uri
					parentDatabaseId
				}
			}
		}
		';

		$expected_graphql_type = ucfirst( get_post_type_object( 'page' )->graphql_single_name );

		// Test first child
		$uri = wp_make_link_relative( get_permalink( $child_1_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $child_1_id, $actual );
		$this->assertSame( $parent_1_id, $actual['data']['nodeByUri']['parentDatabaseId'] );

		// Test second child
		$uri = wp_make_link_relative( get_permalink( $child_2_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $child_2_id, $actual );
		$this->assertSame( $parent_2_id, $actual['data']['nodeByUri']['parentDatabaseId'] );
	}

	public function testPageWithUpdatedUri(): void {
		$page_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Test Page With Updated Uri',
				'post_author' => $this->user,
			]
		);

		$query = $this->getQuery();

		$expected_graphql_type = ucfirst( get_post_type_object( 'page' )->graphql_single_name );

		$original_uri = wp_make_link_relative( get_permalink( $page_id ) );

		// Update page slug
		$updated_slug = 'new-uri';
		wp_update_post(
			[
				'ID'        => $page_id,
				'post_name' => $updated_slug,
			]
		);

		$uri = wp_make_link_relative( get_permalink( $page_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $page_id, $actual );

		// Test original uri should fail.
		codecept_debug( $original_uri );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $original_uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['nodeByUri'], 'Original URI should not resolve to a node' );

		// Test page moved to child.
		$parent_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Test Parent Page',
				'post_author' => $this->user,
			]
		);
		wp_update_post(
			[
				'ID'          => $page_id,
				'post_parent' => $parent_id,
			]
		);

		// Check old uri doesnt work
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['nodeByUri'], 'Old URI should not resolve to a node' );

		// Check new uri.
		$uri = wp_make_link_relative( get_permalink( $page_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $page_id, $actual );
	}

	/**
	 * Test Attachment URIs
	 */
	public function testAttachmentByUri(): void {
		$attachment_id = $this->factory()->attachment->create_object(
			[
				'file'           => 'example.jpg',
				'post_title'     => 'Example Image',
				'post_mime_type' => 'image/jpeg',
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_parent'    => 0,
			]
		);

		$query = $this->getQuery();

		$uri = wp_make_link_relative( get_permalink( $attachment_id ) );

		codecept_debug( $uri );

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri => /{slug}/
		 * page => ''
		 * pagename => {slug}
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'MediaItem', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $attachment_id, $actual['data']['nodeByUri']['databaseId'] );
		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'] );
	}

	public function testAttachmentWithParent(): void {
		$post_id       = $this->factory()->post->create(
			[
				'post_title'  => 'Example Post',
				'post_type'   => 'post',
				'post_status' => 'publish',
			]
		);
		$attachment_id = $this->factory()->attachment->create_object(
			[
				'file'           => 'example.jpg',
				'post_title'     => 'Example Image',
				'post_mime_type' => 'image/jpeg',
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_parent'    => $post_id,
			]
		);

		$query = $this->getQuery();

		$uri = wp_make_link_relative( get_permalink( $attachment_id ) );

		codecept_debug( $uri );

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri => /{year}{monthnum}{day}/{postslug}/{slug}
		 * attachment => {slug}
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'MediaItem', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $attachment_id, $actual['data']['nodeByUri']['databaseId'] );
		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'] );
	}

	/**
	 * Test CPT Uris
	 */
	public function testCptByUri(): void {
		$cpt_id = $this->factory()->post->create(
			[
				'post_type'   => 'by_uri_cpt',
				'post_status' => 'publish',
				'post_title'  => 'Test customPostTypeByUri',
				'post_author' => $this->user,
			]
		);

		$query = $this->getQuery();

		$expected_graphql_type = ucfirst( get_post_type_object( 'by_uri_cpt' )->graphql_single_name );

		$uri = wp_make_link_relative( get_permalink( $cpt_id ) );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri => /by_uri_cpt/test-customposttypebyuri/
		 * page => '',
		 * by_uri_cpt => test-customposttypebyuri,
		 * post_type => by_uri_cpt,
		 * name => test-customposttypebyuri,
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $cpt_id, $actual );
	}

	public function testCptWithIdenticalSlugs(): void {
		$post_args = [
			'post_status' => 'publish',
			'post_title'  => 'Test slug conflict',
			'post_author' => $this->user,
		];

		$post_id = $this->factory()->post->create( $post_args + [ 'post_type' => 'post' ] );
		$page_id = $this->factory()->post->create( $post_args + [ 'post_type' => 'page' ] );
		$cpt_id  = $this->factory()->post->create( $post_args + [ 'post_type' => 'by_uri_cpt' ] );

		$query = $this->getQuery();

		// Test post
		$uri = wp_make_link_relative( get_permalink( $post_id ) );

		codecept_debug( $uri );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, 'Post', $post_id, $actual );

		// Test cpt
		$uri = wp_make_link_relative( get_permalink( $cpt_id ) );

		codecept_debug( $uri );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri        => /by_uri_cpt/test-slug-conflict/
		 * page       => ''
		 * by_uri_cpt => test-slug-conflict
		 * post_type  => by_uri_cpt
		 * name       => test-slug-conflict
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, ucfirst( get_post_type_object( 'by_uri_cpt' )->graphql_single_name ), $cpt_id, $actual );

		// Test page
		$uri = wp_make_link_relative( get_permalink( $page_id ) );

		codecept_debug( $uri );

		/**
		 * NodeResolver::parse_request() sets the following query vars:
		 * uri => test-slug-conflict
		 * page => ''
		 * pagename => 'test-slug-conflict'
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, 'Page', $page_id, $actual );
	}

	public function testHierarchicalCpt(): void {

		register_post_type(
			'test_hierarchical',
			[
				'public'              => true,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'query_var'           => true,
				'rewrite'             => [
					'slug'       => 'test_hierarchical',
					'with_front' => false,
				],
				'capability_type'     => 'page',
				'has_archive'         => false,
				'hierarchical'        => true,
				'menu_position'       => null,
				'supports'            => [ 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'page-attributes' ],
				'show_in_rest'        => true,
				'rest_base'           => 'test-hierarchical',
				'show_in_graphql'     => true,
				'graphql_single_name' => 'testHierarchical',
				'graphql_plural_name' => 'testHierarchicals',
			]
		);

		flush_rewrite_rules( true );

		$parent = $this->factory()->post->create(
			[
				'post_type'    => 'test_hierarchical',
				'post_title'   => 'Test for HierarchicalCptNodesByUri',
				'post_content' => 'test',
				'post_status'  => 'publish',
			]
		);

		$child = $this->factory()->post->create(
			[
				'post_type'    => 'test_hierarchical',
				'post_title'   => 'Test child for HierarchicalCptNodesByUri',
				'post_content' => 'child',
				'post_parent'  => $parent,
				'post_status'  => 'publish',
			]
		);

		// Test all nodes return
		$query = '
		{
			testHierarchicals {
				nodes {
					id
					databaseId
					title
					uri
				}
			}
		}
		';

		$actual = $this->graphql( [ 'query' => $query ] );
		codecept_debug( wp_make_link_relative( get_permalink( $child ) ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$database_ids = wp_list_pluck( $actual['data']['testHierarchicals']['nodes'], 'databaseId' );

		$this->assertTrue( in_array( $child, $database_ids, true ) );
		$this->assertTrue( in_array( $parent, $database_ids, true ) );

		$query = $this->getQuery();

		$child_uri = wp_make_link_relative( get_permalink( $child ) );

		codecept_debug( $child_uri );

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri => /test_hierarchical/test-for-hierarchicalcptnodesbyuri/test-child-for-hierarchicalcptnodesbyuri/
		 * page => ''
		 * test_hierarchical => test-for-hierarchicalcptnodesbyuri/test-child-for-hierarchicalcptnodesbyuri/
		 * 'post_type' => 'test_hierarchical'
		 * 'name' => 'test-for-hierarchicalcptnodesbyuri/test-child-for-hierarchicalcptnodesbyuri'
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $child_uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( $child_uri, $actual['data']['nodeByUri']['uri'], 'Makes sure the uri of the node matches the uri queried with' );
		$this->assertSame( 'TestHierarchical', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $child, $actual['data']['nodeByUri']['databaseId'] );

		$parent_uri = wp_make_link_relative( get_permalink( $parent ) );

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri => /test_hierarchical/test-for-hierarchicalcptnodesbyuri/
		 * page => ''
		 * test_hierarchical => test-for-hierarchicalcptnodesbyuri
		 * 'post_type' => 'test_hierarchical'
		 * 'name' => 'test-for-hierarchicalcptnodesbyuri'
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $parent_uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( $parent_uri, $actual['data']['nodeByUri']['uri'], 'Makes sure the uri of the node matches the uri queried with' );
		$this->assertSame( 'TestHierarchical', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $parent, $actual['data']['nodeByUri']['databaseId'] );

		// cleanup.
		unregister_post_type( 'test_hierarchical' );
	}

	public function testCptArchiveUri(): void {
		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				...on ContentType {
					name
				}
				uri
			}
		}
		';

		$uri = wp_make_link_relative( get_post_type_archive_link( 'by_uri_cpt' ) );

		codecept_debug( $uri );

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri => /by_uri_cpt/
		 * post_type => by_uri_cpt
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'] );
		$this->assertSame( 'ContentType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( 'by_uri_cpt', $actual['data']['nodeByUri']['name'] );
	}

	public function testCptWithFront(): void {
		// Set the permalink structure to include a base
		$this->set_permalink_structure( '/blog/%year%/%monthnum%/%day%/%postname%/' );

		register_post_type(
			'test_with_front',
			[
				'public'              => true,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'query_var'           => true,
				'rewrite'             => [
					'slug'       => 'my-custom-slug',
					'with_front' => true,
				],
				'capability_type'     => 'page',
				'has_archive'         => true,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'testWithFront',
				'graphql_plural_name' => 'testWithFronts',
			]
		);
		flush_rewrite_rules( true );
		$this->clearSchema();

		$post_id = $this->factory()->post->create(
			[
				'post_type'    => 'test_with_front',
				'post_title'   => 'Test for testCptWithNoFront',
				'post_content' => 'test',
				'post_status'  => 'publish',
			]
		);

		$query = $this->getQuery();

		$uri = wp_make_link_relative( get_permalink( $post_id ) );

		// Test the post.
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, 'TestWithFront', $post_id, $actual );

		// Test the archive
		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				...on ContentType {
					name
				}
				uri
			}
		}
		';

		$uri = wp_make_link_relative( get_post_type_archive_link( 'test_with_front' ) );
		codecept_debug( $uri );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'] );
		$this->assertSame( 'ContentType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( 'test_with_front', $actual['data']['nodeByUri']['name'] );

		// cleanup
		unregister_post_type( 'test_with_front' );
	}

	public function testCptWithCustomRewriteRule(): void {
		add_rewrite_rule( 'custom_rewrite_rule/([^/]+)/?$', 'index.php?post_type=by_uri_cpt&p=$matches[1]', 'top' );
		flush_rewrite_rules( true );

		$post_id = $this->factory()->post->create(
			[
				'post_type'    => 'by_uri_cpt',
				'post_title'   => 'Test for testCptWithCustomRewriteRule',
				'post_content' => 'test',
				'post_status'  => 'publish',
			]
		);

		$query = $this->getQuery();

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri => /custom_rewrite_rule/{post_id}
		 * p   => {post_id}
		 * post_type => by_uri_cpt
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => '/custom_rewrite_rule/' . $post_id,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNotEmpty( $actual['data']['nodeByUri'] );
		$this->assertSame( 'CustomType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $post_id, $actual['data']['nodeByUri']['databaseId'] );

		// The custom rule doesnt override the actual cpt permalink.
		$this->assertSame( wp_make_link_relative( get_permalink( $post_id ) ), $actual['data']['nodeByUri']['uri'] );
	}

	/**
	 * Test Category URIs
	 */
	public function testCategoryByUri(): void {
		$category_id = $this->factory()->term->create(
			[
				'taxonomy' => 'category',
				'name'     => 'Test categoryByUri',
			]
		);

		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				...on Category {
					databaseId
				}
				isTermNode
				isContentNode
				uri
			}
		}
		';

		$expected_graphql_type = ucfirst( get_taxonomy( 'category' )->graphql_single_name );

		$uri = wp_make_link_relative( get_category_link( $category_id ) );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri => /category/test-categorybyuri/
		 * category_name => test-categorybyuri,
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $category_id, $actual );
		$this->assertFalse( $actual['data']['nodeByUri']['isContentNode'] );
		$this->assertTrue( $actual['data']['nodeByUri']['isTermNode'] );
	}

	public function testUncategorizedCategoryByUri(): void {
		$category    = get_term_by( 'slug', 'uncategorized', 'category' );
		$category_id = $category->term_id;

		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				...on Category {
					databaseId
				}
				isTermNode
				isContentNode
				uri
			}
		}
		';

		$expected_graphql_type = ucfirst( get_taxonomy( 'category' )->graphql_single_name );

		$uri = wp_make_link_relative( get_category_link( $category_id ) );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri => /category/uncategorized/
		 * category_name => uncategorized
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $category_id, $actual );
		$this->assertFalse( $actual['data']['nodeByUri']['isContentNode'] );
		$this->assertTrue( $actual['data']['nodeByUri']['isTermNode'] );
	}

	/**
	 * Test Tag URIs
	 */
	public function testTagByUri(): void {
		$tag_id = $this->factory()->term->create(
			[
				'taxonomy' => 'post_tag',
				'name'     => 'Test tagByUri',
			]
		);

		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				...on Tag {
					databaseId
				}
				isTermNode
				isContentNode
				uri
			}
		}
		';

		$expected_graphql_type = ucfirst( get_taxonomy( 'post_tag' )->graphql_single_name );

		$uri = wp_make_link_relative( get_term_link( $tag_id ) );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri => /tag/test-tagbyuri/
		 * tag => test-tagbyuri,
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $tag_id, $actual );
		$this->assertFalse( $actual['data']['nodeByUri']['isContentNode'] );
		$this->assertTrue( $actual['data']['nodeByUri']['isTermNode'] );
	}

	/**
	 * Test Post Format URIs
	 */
	public function testPostFormatByUri(): void {
		$post_id = $this->factory()->post->create(
			[
				'post_title'  => 'Test postFormatByUri',
				'post_type'   => 'post',
				'post_status' => 'publish',
			]
		);

		set_post_format( $post_id, 'aside' );

		$query = $this->getQuery();

		$uri = wp_make_link_relative( get_post_format_link( 'aside' ) );

		codecept_debug( $uri );

		$term = get_term_by( 'slug', 'post-format-aside', 'post_format' );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri => /type/aside/
		 * post_format => post-format-aside
		 * post_type => [ post ]
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );

		$this->assertValidURIResolution( $uri, 'PostFormat', $term->term_id, $actual );
	}

	/**
	 * Test Custom Tax term URIs
	 */
	public function testDefaultTaxTermByUri(): void {
		$term    = get_term_by( 'slug', 'default-term', 'by_uri_tax' );
		$term_id = $term->term_id;

		$query = $this->getQuery();

		$expected_graphql_type = ucfirst( get_taxonomy( 'by_uri_tax' )->graphql_single_name );

		$uri = wp_make_link_relative( get_term_link( $term_id ) );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri => /by_uri_tax/default-term/
		 * by_uri_tax => default-term
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $term_id, $actual );
	}

	public function testCustomTaxTermByUri(): void {
		$term_id = $this->factory()->term->create(
			[
				'taxonomy' => 'by_uri_tax',
				'name'     => 'Test customTaxTermByUri',
			]
		);

		$query = $this->getQuery();

		$expected_graphql_type = ucfirst( get_taxonomy( 'by_uri_tax' )->graphql_single_name );

		$uri = wp_make_link_relative( get_term_link( $term_id ) );

		/**
		 * NodeResolver::parse_request() will generate the following query vars:
		 * uri => /by_uri_tax/test-customtaxtermbyuri/
		 * by_uri_tax => test-customtaxtermbyuri
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $term_id, $actual );
	}

	public function testCustomTaxTermWithIdenticalSlugs(): void {
		register_taxonomy(
			'identical_slugs_tax',
			'by_uri_cpt',
			[
				'hierarchical'        => true,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'identicalSlugType',
				'graphql_plural_name' => 'identicalSlugTypes',
				'public'              => true,
				'rewrite'             => [ 'hierarchical' => true ],
			]
		);

		flush_rewrite_rules( true );

		$category_term_id = $this->factory()->term->create(
			[
				'taxonomy' => 'category',
				'name'     => 'Test identicalSlugs',
			]
		);

		$by_uri_term_id = $this->factory()->term->create(
			[
				'taxonomy' => 'by_uri_tax',
				'name'     => 'Test identicalSlugs',
			]
		);

		$identical_slugs_term_1_id = $this->factory()->term->create(
			[
				'taxonomy' => 'identical_slugs_tax',
				'name'     => 'Test identicalSlugs',
			]
		);

		$_parent_id = $this->factory()->term->create(
			[
				'taxonomy' => 'identical_slugs_tax',
				'name'     => 'Test identicalSlugs Parent',
			]
		);

		$identical_slugs_term_2_child_id = $this->factory()->term->create(
			[
				'taxonomy' => 'identical_slugs_tax',
				'name'     => 'Test identicalSlugs',
				'parent'   => $_parent_id,
			]
		);

		$query = $this->getQuery();

		// Test category
		$uri = wp_make_link_relative( get_term_link( $category_term_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, 'Category', $category_term_id, $actual );

		// Test by_uri_tax
		$uri = wp_make_link_relative( get_term_link( $by_uri_term_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, 'CustomTax', $by_uri_term_id, $actual );

		// Test first identical_slugs_tax
		$uri = wp_make_link_relative( get_term_link( $identical_slugs_term_1_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, 'IdenticalSlugType', $identical_slugs_term_1_id, $actual );

		// Test child identical_slugs_tax
		$uri = wp_make_link_relative( get_term_link( $identical_slugs_term_2_child_id ) );

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri => /identical_slugs_tax/test-identicalslugs-parent/test-identicalslugs-test-identicalslugs-parent/
	 * identical_slugs_tax => test-identicalslugs-parent/test-identicalslugs-test-identicalslugs-parent
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );

		$this->assertValidURIResolution( $uri, 'IdenticalSlugType', $identical_slugs_term_2_child_id, $actual );

		// cleanup
		unregister_taxonomy( 'identical_slugs_tax' );
	}

	public function testHierarchicalCustomTaxTerm(): void {
		register_taxonomy(
			'test_hierarchical',
			'by_uri_cpt',
			[
				'hierarchical'        => true,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'testHierarchicalType',
				'graphql_plural_name' => 'testHierarchicalTypes',
				'public'              => true,
				'rewrite'             => [ 'hierarchical' => true ],
			]
		);

		flush_rewrite_rules( true );

		$parent_id = $this->factory()->term->create(
			[
				'taxonomy' => 'test_hierarchical',
				'name'     => 'Test hierirchical parent',
			]
		);
		$child_id  = $this->factory()->term->create(
			[
				'taxonomy' => 'test_hierarchical',
				'name'     => 'Test hierirchical child',
				'parent'   => $parent_id,
			]
		);

		// Test all nodes return
		$query = '
		{
			testHierarchicalTypes {
				nodes {
					uri
					__typename
					...on TermNode {
						databaseId
					}
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$database_ids = wp_list_pluck( $actual['data']['testHierarchicalTypes']['nodes'], 'databaseId' );

		$this->assertContains( $parent_id, $database_ids );
		$this->assertContains( $child_id, $database_ids );

		// Test parent node returns
		$query = $this->getQuery();

		$uri = wp_make_link_relative( get_term_link( $parent_id, 'test_hierarchical' ) );

		codecept_debug( $uri );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );

		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'] );
		$this->assertSame( 'TestHierarchicalType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $parent_id, $actual['data']['nodeByUri']['databaseId'] );

		// Test child node returns
		$uri = wp_make_link_relative( get_term_link( $child_id, 'test_hierarchical' ) );

		codecept_debug( $uri );

		/**
		 * NodeResolver::resolve_uri() generates the following query vars:
		 * uri => /test_hierarchical/test-hierirchical-parent/test-hierirchical-child/
		 * test_hierarchical => test-hierirchical-parent/test-hierirchical-child
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );

		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'] );
		$this->assertSame( 'TestHierarchicalType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( $child_id, $actual['data']['nodeByUri']['databaseId'] );

		// cleanup
		unregister_taxonomy( 'test_hierarchical' );
	}

	public function testCustomTaxTermWithFront(): void {
		// Set the permalink structure to include a base
		$this->set_permalink_structure( '/blog/%year%/%monthnum%/%day%/%postname%/' );

		register_taxonomy(
			'test_tax_with_front',
			'by_uri_cpt',
			[
				'hierarchical'        => false,
				'show_in_graphql'     => true,
				'graphql_single_name' => 'testTaxWithFrontType',
				'graphql_plural_name' => 'testTaxWithFrontTypes',
				'public'              => true,
				'rewrite'             => [
					'slug'       => 'my-custom-term-slug',
					'with_front' => true,
				],
			]
		);
		flush_rewrite_rules();

		$term_id = $this->factory()->term->create(
			[
				'taxonomy' => 'test_tax_with_front',
				'name'     => 'Test Tax With Front',
			]
		);

		$query = $this->getQuery();

		$expected_graphql_type = ucfirst( get_taxonomy( 'test_tax_with_front' )->graphql_single_name );

		$uri = wp_make_link_relative( get_term_link( $term_id, 'test_tax_with_front' ) );

		// Test the term.
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, $expected_graphql_type, $term_id, $actual );

		// Cleanup.
		unregister_taxonomy( 'test_tax_with_front' );
	}

	/**
	 * @throws \Exception
	 */
	public function testAuthorByUri(): void {
		$post_id = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_author' => $this->user,
			]
		);

		$uri = wp_make_link_relative( get_author_posts_url( $this->user ) );

		codecept_debug( $uri );

		$query = $this->getQuery();

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri => /author/{user_name}/
		 * author_name => {user_name}
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertValidURIResolution( $uri, 'User', $this->user, $actual );
	}

	/**
	 * Test Date Archive Uris
	 */
	public function testDateYearArchiveByUri(): void {
		$query = '
			query GET_NODE_BY_URI( $uri: String! ) {
				nodeByUri( uri: $uri ) {
					__typename
					...on ContentType {
						name
					}
					uri
				}
			}
		';

		// Test year archive
		$uri = wp_make_link_relative( get_year_link( gmdate( 'Y' ) ) );

		codecept_debug( $uri );

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri => /{year}/
		 * year => {year}
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->markTestIncomplete( 'resolve_uri() doesnt check for `date archives`. See https://github.com/wp-graphql/wp-graphql/issues/2191' );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'ContentType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( 'post', $actual['data']['nodeByUri']['name'] );
	}

	public function testDateMonthArchiveByUri(): void {
		$query = '
			query GET_NODE_BY_URI( $uri: String! ) {
				nodeByUri( uri: $uri ) {
					__typename
					...on ContentType {
						name
					}
					uri
				}
			}
		';

		// Test month archive
		$uri = wp_make_link_relative( get_month_link( gmdate( 'Y' ), gmdate( 'm' ) ) );

		codecept_debug( $uri );

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri => /{year}/{month}/
		 * year => {year}
		 * monthnum => {month}
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->markTestIncomplete( 'resolve_uri() doesnt check for `date archives`. See https://github.com/wp-graphql/wp-graphql/issues/2191' );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'ContentType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( 'post', $actual['data']['nodeByUri']['name'] );
	}

	public function testDateDayArchiveByUri(): void {
		$query = '
			query GET_NODE_BY_URI( $uri: String! ) {
				nodeByUri( uri: $uri ) {
					__typename
					...on ContentType {
						name
					}
					uri
				}
			}
		';

		// Test day archive
		$uri = wp_make_link_relative( get_day_link( gmdate( 'Y' ), gmdate( 'm' ), gmdate( 'd' ) ) );

		codecept_debug( $uri );

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri => /{year}/{month}/{day}/
		 * year => {year}
		 * monthnum => {month}
		 * day => {day}
		 */
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->markTestIncomplete( 'resolve_uri() doesnt check for `date archives`. See https://github.com/wp-graphql/wp-graphql/issues/2191' );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'ContentType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertSame( 'post', $actual['data']['nodeByUri']['name'] );
	}

	/**
	 * Tests the Home Page URI
	 */
	public function testHomePageByUri(): void {

		$title   = 'Home Test' . uniqid();
		$post_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => $title,
			]
		);

		$query = '
		{
			nodeByUri(uri: "/") {
				__typename
				uri
				... on Page {
					title
					isPostsPage
					isFrontPage
				}
				... on ContentType {
					name
					isPostsPage
					isFrontPage
				}
			}
		}
		';

		update_option( 'page_on_front', 0 );
		update_option( 'page_for_posts', 0 );
		update_option( 'show_on_front', 'posts' );

		/**
		 * For _all_ homepage queries, NodeResolver::parse_request() only generates the following query var:
		 * uri => /
		 */
		$actual = $this->graphql( [ 'query' => $query ] );

		// When the page_on_front, page_for_posts and show_on_front are all not set, the `/` uri should return
		// the post ContentType as the homepage node
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNotNull( $actual['data']['nodeByUri'] );
		$this->assertSame( '/', $actual['data']['nodeByUri']['uri'] );
		$this->assertSame( 'ContentType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertTrue( $actual['data']['nodeByUri']['isPostsPage'] );
		$this->assertTrue( $actual['data']['nodeByUri']['isFrontPage'] );

		// if the "show_on_front" is set to page, but no page is specifically set, the
		// homepage should still be the Post ContentType
		update_option( 'show_on_front', 'page' );
		$actual = $this->graphql( [ 'query' => $query ] );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNotNull( $actual['data']['nodeByUri'] );
		$this->assertSame( '/', $actual['data']['nodeByUri']['uri'] );
		$this->assertSame( 'ContentType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertTrue( $actual['data']['nodeByUri']['isPostsPage'] );
		$this->assertTrue( $actual['data']['nodeByUri']['isFrontPage'] );

		// If the "show_on_front" and "page_on_front" value are both set,
		// the node should be the Page that is set
		update_option( 'page_on_front', $post_id );
		$actual = $this->graphql( [ 'query' => $query ] );

		$this->assertSame( $title, $actual['data']['nodeByUri']['title'] );
		$this->assertSame( 'Page', $actual['data']['nodeByUri']['__typename'] );
		$this->assertTrue( $actual['data']['nodeByUri']['isFrontPage'] );
		$this->assertFalse( $actual['data']['nodeByUri']['isPostsPage'] );
	}

	public function testPageQueryWhenPageIsSetToHomePage(): void {

		$page_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
			]
		);

		update_option( 'page_on_front', $page_id );
		update_option( 'show_on_front', 'page' );

		$query = '
		{
			page( id:"/" idType: URI ) {
				__typename
				databaseId
				isPostsPage
				isFrontPage
				title
				uri
			}
		}
		';

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * post_type => page
		 * archive => ''
		 * nodeType => ContentNode
		 * uri = /
		 */
		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNotEmpty( $actual['data']['page'] );
		$this->assertSame( $page_id, $actual['data']['page']['databaseId'] );
		$this->assertTrue( $actual['data']['page']['isFrontPage'] );
		$this->assertSame( '/', $actual['data']['page']['uri'] );

		update_option( 'page_on_front', $page_id );
		update_option( 'show_on_front', 'posts' );

		$actual = $this->graphql(
			[
				'query' => $query,
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( null, $actual['data']['page'] );
	}

	/**
	 * Tests the Posts Archive Page URI
	 */
	public function testPageForPostsByUri(): void {

		$page_id = self::factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Blog',
			]
		);

		update_option( 'page_for_posts', $page_id );
		update_option( 'show_on_front', 'page' );

		$query = $this->getQuery();

		/**
		 * NodeResolver::parse_request() generates the following query vars:
		 * uri: /blog
		 * page => ''
		 * pagename => 'blog'
		 */
		$actual = graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => '/blog',
				],
			]
		);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'ContentType', $actual['data']['nodeByUri']['__typename'] );
		$this->assertTrue( $actual['data']['nodeByUri']['isPostsPage'] );

		delete_option( 'page_for_posts' );

		$actual = graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => '/blog',
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'Page', $actual['data']['nodeByUri']['__typename'] );
	}

	public function testExternalUriReturnsNull(): void {
		$query = $this->getQuery();

		$actual = graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => 'https://external-uri.com/path-to-thing',
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( null, $actual['data']['nodeByUri'] );
	}

	public function testMediaWithExternalUriReturnsNull(): void {

		$query = '
		query Media( $uri: ID! ){
			mediaItem(id: $uri, idType: URI) {
				id
				title
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => 'https://icd.wordsinspace.net/wp-content/uploads/2020/10/955000_2-scaled.jpg',
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( null, $actual['data']['mediaItem'] );

		$query = '
		query Media( $uri: ID! ){
			mediaItem(id: $uri, idType: SOURCE_URL) {
				id
				title
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => 'https://icd.wordsinspace.net/wp-content/uploads/2020/10/955000_2-scaled.jpg',
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( null, $actual['data']['mediaItem'] );
	}

	public function testParseRequestFilterExecutesOnNodeByUriQueries(): void {

		$value = null;

		// value should be null
		$this->assertNull( $value );

		// value should NOT be instance of Wp class
		$this->assertNotInstanceOf( 'Wp', $value );

		// We hook into parse_request
		// set the value of $value to the value of the $wp argument
		// that comes through the filter
		add_action(
			'parse_request',
			static function ( WP $wp ) use ( &$value ): void {
				if ( is_graphql_request() ) {
					$value = $wp;
				}
			}
		);

		$query = $this->getQuery();

		// execute a nodeByUri query
		graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => '/about',
				],
			]
		);

		codecept_debug( $value );

		// ensure the $value is now an instance of Wp class
		// as set by the filter in the node resolver
		$this->assertNotNull( $value );
		$this->assertInstanceOf( 'Wp', $value );
	}

	public function assertValidURIResolution( string $uri, string $expected_graphql_type, int $expected_database_id, array $actual ): void {
		codecept_debug( 'Validating URI: ' . $uri );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNotEmpty( $actual['data']['nodeByUri'], 'The nodeByUri data should not be empty' );
		$this->assertSame( $expected_graphql_type, $actual['data']['nodeByUri']['__typename'], 'The __typename should match the expected type' );
		$this->assertSame( $expected_database_id, $actual['data']['nodeByUri']['databaseId'], 'The databaseId should match the expected ID' );
		$this->assertSame( $uri, $actual['data']['nodeByUri']['uri'], 'The uri should match the expected URI' );
	}

	/**
	 * @see: https://github.com/wp-graphql/wp-graphql/issues/2751
	 */
	public function testNodeByUriWithCustomPermalinkStructure(): void {

		$this->set_permalink_structure( '/posts/%postname%/' );

		$query = '
		query NodeByUri($uri:String!) {
			nodeByUri( uri: $uri ) {
				__typename
				uri
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => '/whatever (something non-existing)',
				],
			]
		);

		// The query should succeed
		self::assertQuerySuccessful(
			$actual,
			[
				// the query should return a null value as the uri
				// cannot be found
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);
	}

	/**
	 * @see: https://github.com/wp-graphql/wp-graphql/issues/2751
	 */
	public function testNodeByUriWithCustomPermalinkStructureAndFrontPageSet(): void {

		$page_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
			]
		);

		update_option( 'page_on_front', $page_id );
		update_option( 'show_on_front', 'page' );

		$this->set_permalink_structure( '/posts/%postname%/' );

		$query = '
		query NodeByUri($uri:String!) {
			nodeByUri( uri: $uri ) {
				__typename
				uri
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => '/whatever (something non-existing)',
				],
			]
		);

		// The query should succeed
		self::assertQuerySuccessful(
			$actual,
			[
				// the query should return a null value as the uri
				// cannot be found
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// cleanup
		update_option( 'page_on_front', 0 );
		update_option( 'show_on_front', 0 );
		wp_delete_post( $page_id, true );
	}

	public function testQueryPostsPageByUriReturnsExpectedUriOnNode(): void {

		$page_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
			]
		);

		$page_for_posts = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Page for Posts',
			]
		);

		update_option( 'page_on_front', $page_id );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_for_posts', $page_for_posts );

		$query = '
		query GetPostsPage( $uri: String! ) {
			nodeByUri(uri: $uri) {
				__typename
				uri
			}
		}
		';

		$uri = parse_url( get_permalink( $page_for_posts ), PHP_URL_PATH );

		$variables = [
			'uri' => $uri,
		];

		codecept_debug(
			[
				'variables' => $variables,
			]
		);

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => $variables,
			]
		);

		self::assertQuerySuccessful(
			$actual,
			[
				// the query should return a null value as the uri
				// cannot be found
				$this->expectedField( 'nodeByUri.__typename', 'ContentType' ),
				$this->expectedField( 'nodeByUri.uri', $uri ),
			]
		);
	}

	public function testQueryPostBySlugWhenPermalinksAreSetCustom(): void {

		$this->set_permalink_structure( '/articles/%postname%/' );

		$slug = 'test-slug';

		$postId = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_name'   => $slug,
				'post_title'  => 'post-title',
			]
		);
		codecept_debug(
			[
				'slug' => $slug,
				'link' => get_permalink( $postId ),
			]
		);

		$query = '
		query GetPostsBySlug( $id: ID! ) {
			post(id: $id, idType: SLUG) {
				__typename
				slug
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'id' => $slug,
				],
			]
		);

		self::assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'post.__typename', 'Post' ),
				$this->expectedField( 'post.slug', $slug ),
			]
		);
	}

	public function testQueryPostsOfMultiplePostTypesBySameSlug(): void {

		$slug = 'duplicate-slug-test';

		/**
		 * Create an attachment with a post set as it's parent
		 */
		$image_description = 'some description';
		$attachment_id     = self::factory()->post->create(
			[
				'post_type'    => 'attachment',
				'post_parent'  => $this->post,
				'post_content' => $image_description,
				'post_name'    => $slug,
			]
		);

		$meta_data = [
			'width'      => 300,
			'height'     => 300,
			'file'       => 'example.jpg',
			'sizes'      => [
				'thumbnail' => [
					'file'       => 'example-thumbnail.jpg',
					'width'      => 150,
					'height'     => 150,
					'mime-type'  => 'image/jpeg',
					'source_url' => 'example-thumbnail.jpg',
				],
				'full'      => [
					'file'       => 'example-full.jpg',
					'width'      => 1500,
					'height'     => 1500,
					'mime-type'  => 'image/jpeg',
					'source_url' => 'example-full.jpg',
				],
			],
			'image_meta' => [
				'aperture'          => 0,
				'credit'            => 'some photographer',
				'camera'            => 'some camera',
				'caption'           => 'some caption',
				'created_timestamp' => strtotime( $this->current_date ),
				'copyright'         => 'Copyright WPGraphQL',
				'focal_length'      => 0,
				'iso'               => 0,
				'shutter_speed'     => 0,
				'title'             => 'some title',
				'orientation'       => 'some orientation',
				'keywords'          => [
					'keyword1',
					'keyword2',
				],
			],
		];

		update_post_meta( $attachment_id, '_wp_attachment_metadata', $meta_data );

		$post = self::factory()->post->create(
			[
				'post_type'   => 'post',
				'post_name'   => $slug,
				'post_status' => 'publish',
			]
		);

		$media_item =

		$query = '
		query PostAndPageBySlug($slug: ID!) {
			mediaItem(id: $slug, idType: SLUG) {
				__typename
				slug
			}
			post(id: $slug, idType: SLUG) {
				__typename
				slug
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'slug' => $slug,
				],
			]
		);

		self::assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'mediaItem.slug', $slug ),
				$this->expectedField( 'mediaItem.__typename', 'MediaItem' ),
				$this->expectedField( 'post.slug', $slug ),
				$this->expectedField( 'post.__typename', 'Post' ),
			]
		);
	}

	/**
	 * @see: https://github.com/wp-graphql/wp-graphql/issues/3240
	 * @return void
	 */
	public function testQueryPostWithCustomPermalinkStructure(): void {

		$post_id = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_name'   => 'test-post',
			]
		);

		$this->set_permalink_structure( '/news/%postname%/' );

		$query = '
		query GetNodeByUri($uri: String!) {
		  nodeByUri(uri: $uri) {
		    __typename
		    ... on Page {
		      id
		      title
		      slug
		    }
		    ... on Post {
		      id
		      title
		      slug
		    }
		    uri
		  }
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => '/news/test-post',
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri.__typename', 'Post' ),
				$this->expectedField( 'nodeByUri.slug', 'test-post' ),
			]
		);

		// query again with just the slug instead of full uri
		$query2 = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => 'test-post',
				],
			]
		);

		// The query should succeed, but should return null as no post should have been found.
		// WordPress will 404 here as there is no post at `/test` due to the permalink configuration,
		// so we should return null
		$this->assertArrayNotHasKey( 'errors', $query2 );
		$this->assertQuerySuccessful(
			$query2,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		wp_delete_post( $post_id, true );
	}

	/**
	 * Test that REST API URIs return null
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/3513
	 */
	public function testRestApiUriReturnsNull(): void {
		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				id
			}
		}
		';

		// Get the REST API prefix (default is 'wp-json', but can be customized)
		$rest_prefix = rest_get_url_prefix();

		// Test with an existing REST API endpoint (relative path)
		$uri = '/' . $rest_prefix . '/wp/v2/users';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		// Use assertQuerySuccessful to handle REST error JSON responses safely
		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test with absolute REST API URL
		$uri = rest_url( 'wp/v2/users' );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test with a non-existent REST API endpoint
		$uri = '/' . $rest_prefix . '/something-something';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test with REST API prefix only
		$uri = '/' . $rest_prefix;

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test with trailing slash
		$uri = '/' . $rest_prefix . '/';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test with query string (should strip query and match)
		$uri = '/' . $rest_prefix . '/wp/v2/users?foo=bar';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test with URL fragment (should strip fragment and match)
		$uri = '/' . $rest_prefix . '/wp/v2/users#something';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test with multiple slashes (should normalize correctly)
		$uri = '/' . $rest_prefix . '//wp/v2/users';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test boundary case: /wp-json-foo should NOT match (false positive prevention)
		// Create a page with slug that starts with REST prefix to verify it resolves correctly
		$page_slug = $rest_prefix . '-foo';
		$page_id   = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_name'   => $page_slug,
				'post_title'  => 'REST Prefix Test Page',
			]
		);

		// Verify the page was created
		$this->assertIsNumeric( $page_id );
		$page = get_post( $page_id );
		$this->assertNotNull( $page, 'Page should be created' );

		// Flush rewrite rules to ensure the page is accessible
		flush_rewrite_rules( false );

		// Get the actual permalink for the page
		$uri = wp_make_link_relative( get_permalink( $page_id ) );

		// Use a query that includes databaseId for boundary test assertions
		$boundary_query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				... on Page {
					databaseId
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $boundary_query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		// This should resolve to the page, not be treated as a REST API endpoint
		// Verify the query succeeds and nodeByUri resolves to the expected page
		// This proves our REST check isn't too broad and doesn't block valid pages
		$this->assertQuerySuccessful( $actual );
		$this->assertNotNull( $actual['data']['nodeByUri'], 'Boundary test: Page with slug starting with REST prefix should resolve' );
		$this->assertSame( 'Page', $actual['data']['nodeByUri']['__typename'], 'Should resolve to a Page' );
		$this->assertSame( $page_id, $actual['data']['nodeByUri']['databaseId'], 'Should resolve to the correct page' );

		// Cleanup
		wp_delete_post( $page_id, true );
	}

	/**
	 * Test that REST API endpoints return valid GraphQL responses (not REST API JSON)
	 *
	 * This test verifies the fix for the bug where nodeByUri queries with REST API endpoint URIs
	 * would return REST API JSON responses instead of proper GraphQL null responses.
	 *
	 * BUG BEHAVIOR (without fix):
	 * - WordPress's REST API would process the request during parse_request action
	 * - REST API would output JSON like: {"code":"rest_missing_callback_param","message":"...","data":{"status":400}}
	 * - This would break the GraphQL response, causing REST API JSON to be returned instead
	 *
	 * FIX:
	 * - When processing a GraphQL request, if WordPress identifies the URI as a REST API route
	 *   (rest_route is set in query_vars), we remove rest_route before the parse_request action fires
	 * - This prevents REST API from processing the request and allows GraphQL to return null properly
	 *
	 * EXPECTED BEHAVIOR (with fix):
	 * - GraphQL response: {"data":{"nodeByUri":null}}
	 * - No REST API JSON in the response
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/3513
	 */
	public function testRestApiEndpointReturnsValidGraphQLResponseNotRestApiJson(): void {
		// Flush rewrite rules to ensure REST API routes are properly registered
		// This is important for REST API prefix detection to work correctly
		flush_rewrite_rules( false );
		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				id
			}
		}
		';

		$rest_prefix = rest_get_url_prefix();
		
		// Test with REST API endpoint that would return error JSON without fix
		$uri = '/' . $rest_prefix . '/wp/v2/users';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		// Verify response is a valid GraphQL response structure
		$this->assertIsArray( $actual, 'Response should be an array' );
		$this->assertArrayHasKey( 'data', $actual, 'Response should have data key (GraphQL format)' );
		$this->assertArrayHasKey( 'nodeByUri', $actual['data'], 'Response data should have nodeByUri key' );

		// Verify nodeByUri is null (the expected behavior)
		$this->assertNull( $actual['data']['nodeByUri'], 'nodeByUri should be null for REST API endpoints' );

		// CRITICAL: Verify the response is NOT REST API JSON format
		// REST API error responses have: {"code":"rest_...","message":"...","data":{"status":400}}
		// REST API user objects have: {"id":1,"name":"...","_links":{...},"avatar_urls":{...}}
		// GraphQL responses have: {"data":{"nodeByUri":null}}
		
		// Check for REST API error structure at root level
		$this->assertArrayNotHasKey( 'code', $actual, 'Response should not contain REST API error code at root level' );
		$this->assertArrayNotHasKey( 'message', $actual, 'Response should not contain REST API error message at root level' );
		
		// Check that data.nodeByUri is not a REST API object structure
		if ( isset( $actual['data']['nodeByUri'] ) && is_array( $actual['data']['nodeByUri'] ) ) {
			// REST API user objects have these fields that GraphQL nodes don't
			$this->assertArrayNotHasKey( '_links', $actual['data']['nodeByUri'], 'nodeByUri should not be a REST API object with _links' );
			$this->assertArrayNotHasKey( 'avatar_urls', $actual['data']['nodeByUri'], 'nodeByUri should not be a REST API object with avatar_urls' );
			// REST API objects have numeric 'id', GraphQL nodes have string 'id' (but we're checking for null anyway)
		}

		// Verify no REST API errors leaked into GraphQL errors
		if ( isset( $actual['errors'] ) ) {
			foreach ( $actual['errors'] as $error ) {
				if ( is_array( $error ) ) {
					// REST API errors have 'code' field with 'rest_' prefix
					if ( isset( $error['code'] ) ) {
						$this->assertStringNotStartsWith( 'rest_', $error['code'], 'GraphQL errors should not contain REST API error codes' );
					}
					// REST API error messages often mention missing parameters
					if ( isset( $error['message'] ) ) {
						$this->assertStringNotContainsString( 'Missing parameter', $error['message'], 'Error message should not contain REST API parameter errors' );
						$this->assertStringNotContainsString( 'rest_', $error['message'], 'Error message should not contain REST API error codes' );
					}
				}
			}
		}

		// Verify the response structure matches GraphQL format exactly
		// GraphQL responses should have: {data: {nodeByUri: null}} or {data: {nodeByUri: null}, errors: [...]}
		// NOT: {code: "rest_...", message: "...", data: {...}}
		$response_keys = array_keys( $actual );
		$valid_graphql_keys = [ 'data', 'errors', 'extensions' ];
		foreach ( $response_keys as $key ) {
			$this->assertContains(
				$key,
				$valid_graphql_keys,
				sprintf( 'Response key "%s" should be a valid GraphQL response key, not REST API format', $key )
			);
		}
	}

	/**
	 * CRITICAL TEST: Verify that rest_route is removed from query_vars during GraphQL requests
	 *
	 * This test directly verifies the fix logic by using reflection to test the protected
	 * parse_request method. We manually set rest_route in query_vars to simulate what happens
	 * when WordPress identifies a URI as a REST API route, then verify the fix removes it.
	 *
	 * IMPORTANT: This test will FAIL if the fix is removed. It directly tests the fix logic
	 * by checking that rest_route is removed from query_vars before parse_request action fires.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/3513
	 */
	public function testRestRouteIsRemovedFromQueryVarsDuringGraphQLRequest(): void {
		// Flush rewrite rules to ensure REST API routes are properly registered
		flush_rewrite_rules( false );

		// Get the NodeResolver instance
		$context  = new \WPGraphQL\AppContext();
		$resolver = new \WPGraphQL\Data\NodeResolver( $context );
		$reflection = new \ReflectionClass( $resolver );

		// Get access to the protected $wp property
		$wp_property = $reflection->getProperty( 'wp' );
		$wp_property->setAccessible( true );
		$wp = $wp_property->getValue( $resolver );

		// CRITICAL: Set up GraphQL request context so is_graphql_request() returns true
		// This is what the fix checks for - if is_graphql_request() is false, the fix won't run
		// Store the original state so we can restore it
		$original_is_graphql_request = \WPGraphQL::is_graphql_request();
		$original_graphql_request_const = defined( 'GRAPHQL_REQUEST' ) ? GRAPHQL_REQUEST : null;

		$request = new \WPGraphQL\Request( [ 'query' => '{__typename}' ] );

		// Verify is_graphql_request() now returns true
		$this->assertTrue( is_graphql_request(), 'is_graphql_request() must be true for this test to work' );

		// Manually set rest_route in query_vars to simulate what happens when
		// WordPress identifies a URI as a REST API route during parsing
		$wp->query_vars['rest_route'] = '/wp/v2/users';
		$wp->query_vars['graphql']    = true; // Simulate GraphQL request context

		// Store the value before calling parse_request
		$rest_route_value_before = $wp->query_vars['rest_route'] ?? null;
		$this->assertNotNull( $rest_route_value_before, 'rest_route must be set before calling parse_request for this test to work' );

		$rest_prefix = rest_get_url_prefix();
		$uri         = '/' . $rest_prefix . '/wp/v2/users';

		// Get access to the protected parse_request method
		$parse_request_method = $reflection->getMethod( 'parse_request' );
		$parse_request_method->setAccessible( true );

		// Temporarily remove REST API's parse_request hook to prevent it from exiting
		// We only want to test that rest_route is removed, not that REST API processes it
		global $wp_filter;
		$rest_api_parse_request_hook = null;
		if ( isset( $wp_filter['parse_request'] ) ) {
			// Store the REST API hook so we can restore it
			$rest_api_parse_request_hook = $wp_filter['parse_request']->callbacks ?? null;
			// Remove REST API's hook (it's typically at priority 10)
			remove_all_actions( 'parse_request' );
		}

		try {
			// Call parse_request - the fix should remove rest_route before parse_request action fires
			$parse_request_method->invoke( $resolver, $uri );

			// CRITICAL ASSERTION: rest_route should NOT be present in query_vars
			// after parse_request is called during a GraphQL request
			// If this fails, the fix has been removed or broken
			$this->assertArrayNotHasKey(
				'rest_route',
				$wp->query_vars,
				sprintf(
					'CRITICAL REGRESSION: rest_route was NOT removed from query_vars! ' .
					'This means the fix in NodeResolver::parse_request() that removes ' .
					'rest_route from query_vars has been removed or broken. ' .
					'rest_route before: %s, after: %s. ' .
					'See: https://github.com/wp-graphql/wp-graphql/issues/3513',
					$rest_route_value_before ?? 'null',
					$wp->query_vars['rest_route'] ?? 'null'
				)
			);
		} finally {
			// Restore REST API's parse_request hook if we removed it
			if ( $rest_api_parse_request_hook !== null && isset( $wp_filter['parse_request'] ) ) {
				foreach ( $rest_api_parse_request_hook as $priority => $callbacks ) {
					foreach ( $callbacks as $callback ) {
						add_action( 'parse_request', $callback['function'], $priority, $callback['accepted_args'] ?? 1 );
					}
				}
			}

			// Clean up: restore original GraphQL request state
			\WPGraphQL::set_is_graphql_request( $original_is_graphql_request );
			if ( $original_graphql_request_const === null && defined( 'GRAPHQL_REQUEST' ) ) {
				// Can't undefine a constant, but Request constructor only defines it if not already defined
				// So this is fine - the constant will remain but the static property is reset
			}
		}
	}

	/**
	 * Test that REST API URIs with custom prefix return null
	 *
	 * Tests that custom REST API prefixes (via rest_url_prefix filter) are handled correctly.
	 */
	public function testRestApiUriWithCustomPrefixReturnsNull(): void {
		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				id
			}
		}
		';

		// Set a custom REST API prefix
		$custom_prefix   = 'api';
		$filter_callback = static function ( $prefix ) use ( $custom_prefix ) {
			return $custom_prefix;
		};
		add_filter( 'rest_url_prefix', $filter_callback );

		// Flush rewrite rules to apply the custom prefix
		flush_rewrite_rules( false );

		// Get the REST API prefix (should be our custom one)
		$rest_prefix = rest_get_url_prefix();
		$this->assertSame( $custom_prefix, $rest_prefix, 'Custom REST prefix should be applied' );

		// Test with custom REST API endpoint
		$uri = '/' . $rest_prefix . '/wp/v2/users';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test with absolute URL using custom prefix
		$uri = rest_url( 'wp/v2/users' );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Cleanup: Remove only the filter we added
		remove_filter( 'rest_url_prefix', $filter_callback );
		flush_rewrite_rules( false );
	}

	/**
	 * Test that MediaItem permalinks (not file paths) still resolve correctly
	 *
	 * MediaItem nodes have their own permalinks that should resolve, while direct file paths should not.
	 */
	public function testMediaItemPermalinkResolvesButFilePathDoesNot(): void {
		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				... on MediaItem {
					databaseId
					sourceUrl
				}
			}
		}
		';

		// Create a test image attachment
		$filename      = ( WPGRAPHQL_PLUGIN_DIR . 'tests/_data/images/test.png' );
		$attachment_id = $this->factory()->attachment->create_upload_object( $filename );

		$this->assertIsNumeric( $attachment_id, 'Attachment should be created' );

		// Get the MediaItem permalink (should resolve)
		$permalink = wp_make_link_relative( get_permalink( $attachment_id ) );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $permalink,
				],
			]
		);

		// MediaItem permalink should resolve to the MediaItem node
		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri.__typename', 'MediaItem' ),
				$this->expectedField( 'nodeByUri.databaseId', $attachment_id ),
			]
		);

		// Get the direct file path (should NOT resolve)
		$upload_dir    = wp_upload_dir();
		$attached_file = get_post_meta( $attachment_id, '_wp_attached_file', true );
		$file_path     = wp_make_link_relative( $upload_dir['baseurl'] ) . '/' . $attached_file;

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $file_path,
				],
			]
		);

		// Direct file path should return null (not a node)
		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Cleanup
		wp_delete_attachment( $attachment_id, true );
	}

	/**
	 * Test that static file paths (images, uploads) return null
	 *
	 * Tests that direct file paths in the uploads directory are not resolved as nodes.
	 * Note: MediaItem nodes have their own permalinks, but the direct file paths are not nodes.
	 */
	public function testStaticFilePathsReturnNull(): void {
		$query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				id
			}
		}
		';

		$upload_dir  = wp_upload_dir();
		$upload_path = wp_make_link_relative( $upload_dir['baseurl'] );

		// Test various image/file paths in uploads directory (relative paths)
		$file_paths = [
			$upload_path . '/2024/01/image.jpg',
			$upload_path . '/2024/01/image.png',
			$upload_path . '/2024/01/document.pdf',
			$upload_path . '/some-file.jpg',
			$upload_path . '/folder/subfolder/image.gif',
		];

		foreach ( $file_paths as $uri ) {
			$actual = $this->graphql(
				[
					'query'     => $query,
					'variables' => [
						'uri' => $uri,
					],
				]
			);

			$this->assertQuerySuccessful(
				$actual,
				[
					$this->expectedField( 'nodeByUri', self::IS_NULL ),
				]
			);
		}

		// Test with absolute uploads file URLs
		$absolute_file_paths = [
			$upload_dir['baseurl'] . '/2024/01/image.jpg',
			$upload_dir['baseurl'] . '/some-file.png',
		];

		foreach ( $absolute_file_paths as $uri ) {
			$actual = $this->graphql(
				[
					'query'     => $query,
					'variables' => [
						'uri' => $uri,
					],
				]
			);

			$this->assertQuerySuccessful(
				$actual,
				[
					$this->expectedField( 'nodeByUri', self::IS_NULL ),
				]
			);
		}

		// Test with trailing slash on uploads path
		$uri = $upload_path . '/';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test with query string on uploads path (should strip query and match)
		$uri = $upload_path . '/2024/01/image.jpg?foo=bar';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedField( 'nodeByUri', self::IS_NULL ),
			]
		);

		// Test boundary case: /wp-content/uploads-foo should NOT match (false positive prevention)
		// Create hierarchical pages to create a URI that starts with /wp-content/uploads-foo
		// This verifies the uploads path check doesn't incorrectly match
		$parent_page_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_name'   => 'wp-content',
				'post_title'  => 'WP Content',
			]
		);

		$child_page_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_name'   => 'uploads-foo',
				'post_title'  => 'Uploads Foo',
				'post_parent' => $parent_page_id,
			]
		);

		// Verify the pages were created
		$this->assertIsNumeric( $parent_page_id );
		$this->assertIsNumeric( $child_page_id );
		$child_page = get_post( $child_page_id );
		$this->assertNotNull( $child_page, 'Child page should be created' );

		// Flush rewrite rules to ensure the pages are accessible
		flush_rewrite_rules( false );

		// Get the actual permalink for the child page
		$uri = wp_make_link_relative( get_permalink( $child_page_id ) );

		// Use a query that includes databaseId for boundary test assertions
		$boundary_query = '
		query GET_NODE_BY_URI( $uri: String! ) {
			nodeByUri( uri: $uri ) {
				__typename
				... on Page {
					databaseId
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $boundary_query,
				'variables' => [
					'uri' => $uri,
				],
			]
		);

		// This should resolve to the child page, not be treated as an uploads path
		// Verify the query succeeds and nodeByUri resolves to the expected page
		// This proves our uploads check isn't too broad and doesn't block valid pages
		$this->assertQuerySuccessful( $actual );
		$this->assertNotNull( $actual['data']['nodeByUri'], 'Boundary test: Hierarchical page with path starting with uploads should resolve' );
		$this->assertSame( 'Page', $actual['data']['nodeByUri']['__typename'], 'Should resolve to a Page' );
		$this->assertSame( $child_page_id, $actual['data']['nodeByUri']['databaseId'], 'Should resolve to the correct child page' );

		// Cleanup
		wp_delete_post( $child_page_id, true );
		wp_delete_post( $parent_page_id, true );
	}
}
