<?php

use GraphQLRelay\Relay;

class PostObjectConnectionQueriesTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {
	public $current_time;
	public $current_date;
	public $current_date_gmt;
	public $created_post_ids;
	public $admin;
	public $subscriber;

	public function setUp(): void {
		parent::setUp();
		$this->clearSchema();

		$this->current_time     = strtotime( '- 1 day' );
		$this->current_date     = date( 'Y-m-d H:i:s', $this->current_time );
		$this->current_date_gmt = gmdate( 'Y-m-d H:i:s', $this->current_time );
		$this->admin            = $this->factory()->user->create(
			[
				'role' => 'administrator',
			]
		);
		$this->subscriber       = $this->factory()->user->create(
			[
				'role' => 'subscriber',
			]
		);

		$this->created_post_ids = $this->create_posts();

		$this->app_context = new \WPGraphQL\AppContext();
	}

	public function tearDown(): void {
		$this->clearSchema();
		parent::tearDown();
	}

	public function createPostObject( $args ) {

		/**
		 * Set up the $defaults
		 */
		$defaults = [
			'post_author'   => $this->admin,
			'post_content'  => 'Test page content',
			'post_excerpt'  => 'Test excerpt',
			'post_status'   => 'publish',
			'post_title'    => 'Test Post for PostObjectConnectionQueriesTest',
			'post_type'     => 'post',
			'post_date'     => $this->current_date,
			'has_password'  => false,
			'post_password' => null,
		];

		/**
		 * Combine the defaults with the $args that were
		 * passed through
		 */
		$args = array_merge( $defaults, $args );

		/**
		 * Create the page
		 */
		$post_id = $this->factory->post->create( $args );

		/**
		 * Update the _edit_last and _edit_lock fields to simulate a user editing the page to
		 * test retrieving the fields
		 *
		 * @since 0.0.5
		 */
		update_post_meta( $post_id, '_edit_lock', $this->current_time . ':' . $this->admin );
		update_post_meta( $post_id, '_edit_last', $this->admin );

		/**
		 * Return the $id of the post_object that was created
		 */
		return $post_id;
	}

	/**
	 * Creates several posts (with different timestamps) for use in cursor query tests
	 *
	 * @param   int $count Number of posts to create.
	 *
	 * @return array
	 */
	public function create_posts( $count = 6 ) {

		// Create posts
		$created_posts = [];
		for ( $i = 1; $i <= $count; $i++ ) {
			// Set the date 1 minute apart for each post
			$date                = date( 'Y-m-d H:i:s', strtotime( "-1 day +{$i} minutes" ) );
			$created_posts[ $i ] = $this->createPostObject(
				[
					'post_type'   => 'post',
					'post_date'   => $date,
					'post_status' => 'publish',
					'post_title'  => 'Test post for PostObjectConnectionQueriesTest ' . $i,
				]
			);
		}

		return $created_posts;
	}

	public function getQuery() {
		return '
		query postsQuery($first:Int $last:Int $after:String $before:String $where:RootQueryToPostConnectionWhereArgs ){
			posts( first:$first last:$last after:$after before:$before where:$where ) {
				pageInfo {
					hasNextPage
					hasPreviousPage
					startCursor
					endCursor
				}
				edges {
					cursor
					node {
						id
						databaseId
						title
						date
						content
						excerpt
					}
				}
				nodes {
					id
					databaseId
				}
			}
		}
		';
	}

	private function getReturnField( $data, $post, $field = '' ) {

		$data = ( isset( $data['data']['posts']['edges'][ $post ]['node'] ) ) ? $data['data']['posts']['edges'][ $post ]['node'] : null;

		if ( empty( $field ) ) {
			return $data;
		} elseif ( ! empty( $data ) ) {
			$data = $data[ $field ];
		}

		return $data;
	}

	public function testMaxQueryAmount(): void {
		// Create some additional posts to test a large query.
		$post_ids = $this->create_posts( 150 );

		$query = $this->getQuery();

		$variables = [
			'first' => 150,
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );
		$this->assertNotEmpty( $actual );

		/**
		 * The max that can be queried by default is 100 items
		 */
		$this->assertCount( 100, $actual['data']['posts']['edges'] );
		$this->assertTrue( $actual['data']['posts']['pageInfo']['hasNextPage'] );

		/**
		 * Test the filter to make sure it's capping the results properly
		 */
		add_filter(
			'graphql_connection_max_query_amount',
			static function (): int {
				return 20;
			}
		);

		$variables = [
			'first' => 150,
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertCount( 20, $actual['data']['posts']['edges'] );
		$this->assertTrue( $actual['data']['posts']['pageInfo']['hasNextPage'] );
		$this->assertStringContainsString( 'The number of items requested by the connection (150) exceeds the max query amount.', $actual['extensions']['debug'][0]['message'] );

		// Cleanup
		remove_all_filters( 'graphql_connection_max_query_amount' );
		foreach ( $post_ids as $post_id ) {
			wp_delete_post( $post_id, true );
		}
	}

	/**
	 * The dateQuery before/after bounds should be able to constrain the time of day,
	 * not just the calendar day. WP_Query's date_query supports hour/minute/second on
	 * before/after natively, so exposing those fields on DateInput lets clients filter
	 * sub-day windows.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/1234
	 */
	public function testDateQueryAfterFiltersByHour(): void {
		// Two posts on the same calendar day, twelve hours apart. Use a fixed past
		// date so both remain `publish` (a future date would flip to `future`).
		$early = $this->createPostObject(
			[
				'post_title' => 'Early sub-day post',
				'post_date'  => '2020-01-15 08:30:00',
			]
		);
		$late = $this->createPostObject(
			[
				'post_title' => 'Late sub-day post',
				'post_date'  => '2020-01-15 20:30:00',
			]
		);

		$query = '
		query postsByHour($where:RootQueryToPostConnectionWhereArgs) {
			posts(first:100 where:$where) {
				nodes {
					databaseId
				}
			}
		}
		';

		$variables = [
			'where' => [
				'dateQuery' => [
					'column' => 'DATE',
					'after'  => [
						'year'  => 2020,
						'month' => 1,
						'day'   => 15,
						'hour'  => 12,
					],
				],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual, 'The hour bound should be a valid DateInput field' );

		$returned_ids = wp_list_pluck( $actual['data']['posts']['nodes'], 'databaseId' );

		// The 20:30 post is after the 12:00 bound, the 08:30 post is before it.
		$this->assertContains( $late, $returned_ids, 'The post published after the hour bound should be returned' );
		$this->assertNotContains( $early, $returned_ids, 'The post published before the hour bound should be filtered out' );

		wp_delete_post( $early, true );
		wp_delete_post( $late, true );
	}

	public function testDefaultQueryAmount(): void {
		// Create some additional posts to test a large query.
		$post_ids = $this->create_posts( 25 );

		$query = $this->getQuery();

		$variables = [
			'first' => null,
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );
		$this->assertNotEmpty( $actual );

		/**
		 * The default that can be queried by default is 10 items
		 */
		$this->assertCount( 10, $actual['data']['posts']['edges'], '10 items should be returned by default' );

		/**
		 * Test the filter to make sure it's defaulting the results properly
		 */
		add_filter(
			'graphql_connection_default_query_amount',
			static function (): int {
				return 20;
			}
		);

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertCount( 20, $actual['data']['posts']['edges'], '20 items should be returned by default' );

		add_filter(
			'graphql_connection_default_query_amount',
			static function (): int {
				return 5;
			}
		);

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertCount( 5, $actual['data']['posts']['edges'], '5 items should be returned by default' );

		// Cleanup
		remove_all_filters( 'graphql_connection_max_query_amount' );
		foreach ( $post_ids as $post_id ) {
			wp_delete_post( $post_id, true );
		}
	}

	/**
	 * Values passed as `after` or `before` that aren't cursors WPGraphQL issued.
	 *
	 * @return array<string,string>
	 */
	private function get_malformed_cursors(): array {
		return [
			'short string'                     => 'foo',
			'URL segment'                      => 'this-is-a-long-random-url-segment',
			'base64 without the cursor prefix' => base64_encode( 'not a cursor at all, really' ),
			'cursor prefix without an offset'  => base64_encode( 'arrayconnection:' ),
		];
	}

	/**
	 * Malformed cursors should return no results instead of the first page.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/2795
	 */
	public function testMalformedCursorReturnsNoResults(): void {
		$query = $this->getQuery();

		foreach ( $this->get_malformed_cursors() as $label => $cursor ) {
			foreach ( [ 'after', 'before' ] as $cursor_arg ) {
				$variables = [
					'first'     => 'after' === $cursor_arg ? 5 : null,
					'last'      => 'before' === $cursor_arg ? 5 : null,
					$cursor_arg => $cursor,
				];

				$actual = $this->graphql( compact( 'query', 'variables' ) );

				$this->assertArrayNotHasKey( 'errors', $actual );
				$this->assertEmpty( $actual['data']['posts']['nodes'], sprintf( 'A malformed `%s` cursor (%s) should return no nodes', $cursor_arg, $label ) );
			}
		}
	}

	/**
	 * A well-formed cursor for a post that doesn't exist, and an empty cursor, are ignored,
	 * so the connection returns results from the start.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/2795
	 */
	public function testCursorForMissingPostAndEmptyCursorAreIgnored(): void {
		$query = $this->getQuery();

		foreach ( [ base64_encode( 'arrayconnection:999999' ), '' ] as $cursor ) {
			$actual = $this->graphql(
				[
					'query'     => $query,
					'variables' => [
						'first' => 5,
						'after' => $cursor,
					],
				]
			);

			$this->assertArrayNotHasKey( 'errors', $actual );
			$this->assertCount( 5, $actual['data']['posts']['nodes'] );
		}
	}

	/**
	 * The documented way to ignore malformed cursors again, as earlier versions of WPGraphQL did.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/2795
	 */
	public function testMalformedCursorCanBeIgnoredWithConnectionArgsFilter(): void {
		add_filter(
			'graphql_connection_args',
			static function ( array $args, $resolver ): array {
				foreach ( [ 'after', 'before' ] as $cursor ) {
					if ( ! empty( $args[ $cursor ] ) && empty( $resolver->get_offset_for_cursor( $args[ $cursor ] ) ) ) {
						unset( $args[ $cursor ] );
					}
				}

				return $args;
			},
			10,
			2
		);

		foreach ( $this->get_malformed_cursors() as $label => $cursor ) {
			$actual = $this->graphql(
				[
					'query'     => $this->getQuery(),
					'variables' => [
						'first' => 5,
						'after' => $cursor,
					],
				]
			);

			$this->assertArrayNotHasKey( 'errors', $actual );
			$this->assertCount( 5, $actual['data']['posts']['nodes'], sprintf( 'A malformed cursor (%s) removed by the filter should be ignored', $label ) );
		}
	}

	/**
	 * Test to assert that the global post object is being set correctly
	 */
	public function testPostExcerptsAreDifferent(): void {

		$post_1_args = [
			'post_content' => 'Post content 1',
			'post_excerpt' => '',
		];

		$post_2_args = [
			'post_content' => 'Post content 2',
			'post_excerpt' => '',
		];

		$post_1_id = $this->createPostObject( $post_1_args );
		$post_2_id = $this->createPostObject( $post_2_args );

		$query = $this->getQuery();

		$variables = [
			'where' => [
				'in' => [ $post_1_id, $post_2_id ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertNotEmpty( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );

		$edges = $actual['data']['posts']['edges'];
		$this->assertNotEmpty( $edges );

		$this->assertNotEquals( $edges[0]['node']['excerpt'], $edges[1]['node']['excerpt'] );
		$this->assertNotEquals( $edges[0]['node']['content'], $edges[1]['node']['content'] );
	}

	public function testPrivatePostsWithoutProperCaps(): void {

		$private_post = $this->createPostObject(
			[
				'post_status' => 'private',
			]
		);
		$public_post  = $this->createPostObject(
			[
				'post_status' => 'publish',
			]
		);

		$query = $this->getQuery();

		$variables = [
			'where' => [
				'in'    => [ $private_post, $public_post ],
				'stati' => [ 'PUBLISH', 'PRIVATE' ],
			],
		];

		wp_set_current_user( $this->subscriber );
		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertCount( 1, $actual['data']['posts']['edges'] );
		$this->assertNotEmpty( $this->getReturnField( $actual, 0, 'id' ) );
		$this->assertEmpty( $this->getReturnField( $actual, 1 ) );
	}

	public function testPrivatePostsWithProperCaps(): void {

		$post_args = [
			'post_title'  => 'Private post WITH caps for PostObjectConnectionQueriesTest',
			'post_status' => 'private',
			'post_author' => $this->subscriber,
		];

		$post_id = $this->createPostObject( $post_args );

		$query = $this->getQuery();

		$variables = [
			'where' => [
				'in'    => [ $post_id ],
				'stati' => [ 'PUBLISH', 'PRIVATE' ],
			],
		];

		wp_set_current_user( $this->admin );
		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertEquals( $post_args['post_title'], $this->getReturnField( $actual, 0, 'title' ) );

		// Test with single status
		$variables = [
			'where' => [
				'status' => 'PRIVATE',
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $post_id, $actual['data']['posts']['nodes'][0]['databaseId'] );
	}

	public function testPrivatePostsForCurrentUser(): void {

		$post_args = [
			'post_title'  => 'Private post WITH caps',
			'post_status' => 'private',
			'post_author' => $this->subscriber,
		];

		$post_id = $this->createPostObject( $post_args );

		$query = $this->getQuery();

		$variables = [
			'where' => [
				'in'    => [ $post_id ],
				'stati' => [ 'PUBLISH', 'PRIVATE' ],
			],
		];

		wp_set_current_user( $this->subscriber );
		$actual = $this->graphql( compact( 'query', 'variables' ) );

		/**
		 * Since we're querying for a private post, we want to make sure a subscriber, even if they
		 * created the post, cannot access it.
		 *
		 * NOTE: Core handles this a bit different than the REST API.
		 *
		 * With core, a user can create a "private" post as an editor or admin, then the user can be
		 * demoted to a subscriber, and if that user is logged in, the subscriber can still visit
		 * the post and see the content on the front-end, but cannot visit the post in the back-end.
		 *
		 * The REST API however prevents subscribers (or non authenticated users) from querying
		 * posts with a "private" status at all.
		 *
		 * We're going in the direction of the REST API here. Where certain statuses can only be
		 * queried by users with certain capabilities.
		 */
		$this->assertEmpty( $actual['data']['posts']['edges'] );
		$this->assertEmpty( $actual['data']['posts']['nodes'] );
	}

	/**
	 * A post in a custom status registered with `public => true` should be queryable
	 * by anonymous users in a connection, the same way it is shown on the WordPress
	 * front-end and the REST single-post endpoint.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/2819
	 */
	public function testPublicCustomPostStatusIsQueryableByAnonymousUserInConnection(): void {
		register_post_status(
			'gqltest_public',
			[
				'label'                     => 'GQL Test Public',
				'public'                    => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
			]
		);
		$this->clearSchema();

		$post_id = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'gqltest_public',
				'post_title'  => 'Public custom status post',
			]
		);

		$query = '
		query ( $stati: [PostStatusEnum] ) {
			posts( where: { stati: $stati } ) {
				nodes { databaseId status }
			}
		}';

		wp_set_current_user( 0 );
		$actual = $this->graphql( [ 'query' => $query, 'variables' => [ 'stati' => [ 'GQLTEST_PUBLIC' ] ] ] );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$ids = wp_list_pluck( $actual['data']['posts']['nodes'], 'databaseId' );
		$this->assertContains( $post_id, $ids, 'Anonymous users should see posts in a public custom status.' );

		unset( $GLOBALS['wp_post_statuses']['gqltest_public'] );
		$this->clearSchema();
	}

	/**
	 * A post in a custom status that is NOT public must stay hidden from anonymous
	 * users in a connection. Locks in the correct behavior from #3248 so the #2819
	 * fix does not over-expose non-public statuses.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/3248
	 */
	public function testNonPublicCustomPostStatusIsHiddenFromAnonymousUserInConnection(): void {
		register_post_status(
			'gqltest_hidden',
			[
				'label'   => 'GQL Test Hidden',
				'public'  => false,
				'private' => false,
			]
		);
		$this->clearSchema();

		$post_id = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'gqltest_hidden',
				'post_title'  => 'Hidden custom status post',
			]
		);

		$query = '
		query ( $stati: [PostStatusEnum] ) {
			posts( where: { stati: $stati } ) {
				nodes { databaseId }
			}
		}';

		wp_set_current_user( 0 );
		$actual = $this->graphql( [ 'query' => $query, 'variables' => [ 'stati' => [ 'GQLTEST_HIDDEN' ] ] ] );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$ids = wp_list_pluck( $actual['data']['posts']['nodes'], 'databaseId' );
		$this->assertNotContains( $post_id, $ids, 'Anonymous users must not see posts in a non-public custom status.' );

		unset( $GLOBALS['wp_post_statuses']['gqltest_hidden'] );
		$this->clearSchema();
	}

	/**
	 * A user who can `read_private_posts` but cannot `edit_posts` should be able to
	 * query `private` posts in a connection. Previously the `private` status fell
	 * through to an `edit_posts` gate, so the status was stripped for these users.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/2859
	 */
	public function testReadPrivatePostsCapAllowsPrivateStatiWithoutEditPosts(): void {
		$reader = $this->factory()->user->create( [ 'role' => 'subscriber' ] );
		$reader_user = new WP_User( $reader );
		$reader_user->add_cap( 'read_private_posts' );

		// Confirm the capability shape this test depends on.
		$this->assertTrue( user_can( $reader, 'read_private_posts' ) );
		$this->assertFalse( user_can( $reader, 'edit_posts' ) );

		$private_post = $this->createPostObject(
			[
				'post_status' => 'private',
				'post_title'  => 'Private post for read_private_posts user',
			]
		);

		$query     = $this->getQuery();
		$variables = [
			'where' => [
				'in'    => [ $private_post ],
				'stati' => [ 'PRIVATE' ],
			],
		];

		wp_set_current_user( $reader );
		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'], 'A read_private_posts user should see private posts.' );
		$this->assertSame( $private_post, $actual['data']['posts']['nodes'][0]['databaseId'] );

		// A plain subscriber (no read_private_posts) must still have private stripped.
		wp_set_current_user( $this->subscriber );
		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEmpty( $actual['data']['posts']['nodes'], 'A plain subscriber must not see private posts.' );
	}

	/**
	 * @dataProvider dataProviderUserVariance
	 */
	public function testRevisionWithoutProperCaps( $role, $show_revisions ): void {

		$parent_post = $this->createPostObject( [] );
		$revision    = $this->createPostObject(
			[
				'post_type'   => 'revision',
				'post_parent' => $parent_post,
				'post_status' => 'inherit',
			]
		);

		$query = "
		{
			posts( where:{in:[\"{$parent_post}\"]}){
				edges{
					node{
						databaseId
						id
						title
						content
						revisions{
							edges {
								node{
									id
									databaseId
									title
									content
								}
							}
						}
					}
				}
			}
		}
		";

		wp_set_current_user( $this->{$role} );
		$actual = do_graphql_request( $query );

		codecept_debug( $actual );

		$this->assertNotEmpty( $actual['data']['posts']['edges'] );

		if ( true === $show_revisions ) {
			$this->assertEquals( $revision, $actual['data']['posts']['edges'][0]['node']['revisions']['edges'][0]['node']['databaseId'] );
		} else {
			$this->assertEmpty( $actual['data']['posts']['edges'][0]['node']['revisions']['edges'] );
		}
	}

	/**
	 * @dataProvider dataProviderUserVariance
	 */
	public function testDraftPosts( $role, $show_draft ): void {

		$public_post = $this->createPostObject( [] );
		$draft_args  = [
			'post_title'   => 'Draft Title for DraftPosts',
			'post_content' => 'Draft Post Content Here',
			'post_status'  => 'draft',
		];
		$draft_post  = $this->createPostObject( $draft_args );

		wp_set_current_user( $this->{$role} );

		$query = $this->getQuery();

		$variables = [
			'where' => [
				'in'    => [ $public_post, $draft_post ],
				'stati' => [ 'PUBLISH', 'DRAFT' ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		if ( 'admin' === $role ) {
			$this->assertNotEmpty( $actual['data']['posts']['edges'] );

			/**
			 * The admin should have access to 2 posts, one public and one draft
			 */
			$this->assertCount( 2, $actual['data']['posts']['edges'] );
			$this->assertNotNull( $this->getReturnField( $actual, 1, 'id' ) );
			$content_field = $this->getReturnField( $actual, 1, 'content' );
			$excerpt_field = $this->getReturnField( $actual, 1, 'excerpt' );

			if ( true === $show_draft ) {
				$this->assertNotNull( $content_field );
				$this->assertNotNull( $excerpt_field );
			} else {
				$this->assertNull( $content_field );
				$this->assertNull( $excerpt_field );
			}
		} elseif ( 'subscriber' === $role ) {

			/**
			 * The subscriber should only have access to 1 post, the public one.
			 */
			$this->assertNotEmpty( $actual['data']['posts']['edges'] );
			$this->assertCount( 1, $actual['data']['posts']['edges'] );
		}
	}

	/**
	 * @dataProvider dataProviderUserVariance
	 */
	public function testTrashPosts( $role, $show_trash ): void {

		$public_post = $this->createPostObject( [] );
		$draft_args  = [
			'post_title'   => 'Trash Title TrashPosts',
			'post_content' => 'Trash Post Content Here',
			'post_status'  => 'trash',
		];
		$draft_post  = $this->createPostObject( $draft_args );

		wp_set_current_user( $this->{$role} );

		$query = $this->getQuery();

		$variables = [
			'where' => [
				'in'    => [ $public_post, $draft_post ],
				'stati' => [ 'PUBLISH', 'TRASH' ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		if ( 'admin' === $role ) {
			/**
			 * The admin should be able to see 2 posts, the public post and the trashed post
			 */
			$this->assertNotEmpty( $actual['data']['posts']['edges'] );
			$this->assertCount( 2, $actual['data']['posts']['edges'] );
			$this->assertNotNull( $this->getReturnField( $actual, 1, 'id' ) );
			$content_field = $this->getReturnField( $actual, 1, 'content' );
			$excerpt_field = $this->getReturnField( $actual, 1, 'excerpt' );

			if ( true === $show_trash ) {
				$this->assertNotNull( $content_field );
				$this->assertNotNull( $excerpt_field );
			} else {
				$this->assertNull( $content_field );
				$this->assertNull( $excerpt_field );
			}
		} elseif ( 'subscriber' === $role ) {
			/**
			 * The subscriber should only be able to see 1 post, the public one, not the trashed post.
			 */
			$this->assertNotEmpty( $actual['data']['posts']['edges'] );
			$this->assertCount( 1, $actual['data']['posts']['edges'] );
		}
	}

	public function dataProviderUserVariance() {
		return [
			[
				'subscriber',
				false,
			],
			[
				'admin',
				true,
			],
		];
	}

	/**
	 * @throws \Exception
	 */
	public function testPrivatePostsNotReturnedToPublicUserInConnection(): void {

		$public_post_id = $this->factory()->post->create(
			[
				'post_type'   => 'Post',
				'post_status' => 'publish',
				'post_title'  => 'Public Post for PrivatePostsNotReturnedToPublicUserInConnection',
			]
		);

		$private_post_id = $this->factory()->post->create(
			[
				'post_type'   => 'Post',
				'post_status' => 'publish',
				'post_title'  => 'Private Post for PrivatePostsNotReturnedToPublicUserInConnection',
			]
		);

		update_post_meta( $private_post_id, '_private_key', true );

		$query = '
		{
			posts {
				nodes {
					id
					databaseId
					title
				}
			}
		}
		';

		$actual = graphql(
			[
				'query' => $query,
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$nodes = $actual['data']['posts']['nodes'];

		$ids = [];
		foreach ( $nodes as $node ) {
			$ids[ $node['databaseId'] ] = $node;
		}

		$this->assertArrayHasKey( $private_post_id, $ids );

		/**
		 * Filter posts with a certain meta key to be private. These posts
		 * should NOT be returned as nodes at all. They should be stripped before
		 * nodes array is returned.
		 */
		add_filter(
			'graphql_data_is_private',
			static function ( $is_private, $model_name, $data, $visibility, $owner, $current_user ) {
				if ( 'PostObject' === $model_name ) {
					$is_private_meta = get_post_meta( $data->ID, '_private_key' );
					if ( isset( $is_private_meta ) && true === (bool) $is_private_meta ) {
						$is_private = true;
					}
				}
				return $is_private;
			},
			10,
			6
		);

		$actual = graphql(
			[
				'query' => $query,
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );

		codecept_debug( $actual );

		$nodes = $actual['data']['posts']['nodes'];

		$ids = [];
		foreach ( $nodes as $node ) {
			$ids[ $node['databaseId'] ] = $node;
		}

		$this->assertArrayNotHasKey( $private_post_id, $ids );
	}

	public function testSuppressFiltersThrowsException(): void {

		$this->clearSchema();

		add_filter(
			'graphql_post_object_connection_query_args',
			static function ( $args ) {
				$args['suppress_filters'] = true;
				return $args;
			}
		);

		$actual = graphql(
			[
				'query' => '
			{
				posts {
					nodes {
						id
						title
					}
				}
			}
			',
			]
		);

		codecept_debug( $actual );

		$this->assertArrayHasKey( 'errors', $actual );
	}

	/**
	 * @see: https://github.com/wp-graphql/wp-graphql/issues/1477
	 */
	public function testPostInArgumentWorksWithCursors(): void {

		$post_1 = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Public Post for PostInArgumentWorksWithCursors',
			]
		);

		$post_2 = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Public Post for PostInArgumentWorksWithCursors',
			]
		);

		$post_3 = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Public Post for PostInArgumentWorksWithCursors',
			]
		);

		$post_4 = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Public Post for PostInArgumentWorksWithCursors',
			]
		);

		$post_ids = [ $post_3, $post_2, $post_4, $post_1 ];

		$query = '
		query GetPostsByIds($post_ids: [ID] $first: Int, $after: String, $last: Int, $before: String) {
			posts(where: {in: $post_ids} first: $first, after: $after, last: $last, before: $before) {
				edges {
					cursor
					node {
						databaseId
					}
				}
			}
		}
		';

		$actual = graphql(
			[
				'query'     => $query,
				'variables' => [
					'post_ids' => $post_ids,
					'after'    => null,
				],
			]
		);

		$actual_ids = [];

		codecept_debug( $post_ids );
		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );
		foreach ( $actual['data']['posts']['edges'] as $edge ) {
			$actual_ids[] = $edge['node']['databaseId'];
		}

		$this->assertSame( $post_ids, $actual_ids );

		$cursor = $actual['data']['posts']['edges'][1]['cursor'];

		$actual = graphql(
			[
				'query'     => $query,
				'variables' => [
					'post_ids' => $post_ids,
					'after'    => $cursor,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = [];
		foreach ( $actual['data']['posts']['edges'] as $edge ) {
			$actual_ids[] = $edge['node']['databaseId'];
		}

		$this->assertSame( [ $post_4, $post_1 ], $actual_ids );

		$cursor = $actual['data']['posts']['edges'][0]['cursor'];

		codecept_debug( $cursor );
		codecept_debug( base64_decode( $cursor ) );
		codecept_debug( 'line 932...' );

		$actual = graphql(
			[
				'query'     => $query,
				'variables' => [
					'post_ids' => $post_ids,
					'before'   => $cursor,
					'last'     => 1,
				],
			]
		);

		codecept_debug(
			[
				'variables' => [
					'post_ids' => $post_ids,
					'before'   => $cursor,
					'last'     => 1,
				],
			]
		);
		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = [];
		foreach ( $actual['data']['posts']['edges'] as $edge ) {
			$actual_ids[] = $edge['node']['databaseId'];
		}

		$this->assertSame( [ $post_ids[1] ], $actual_ids );
	}

	/**
	 * @see: https://github.com/wp-graphql/wp-graphql/issues/1477
	 */
	public function testCustomPostConnectionWithSetIdsWorksWithCursors(): void {

		$post_1 = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Public Post for CustomPostConnectionWithSetIdsWorksWithCursors',
			]
		);

		$post_2 = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Public Post for CustomPostConnectionWithSetIdsWorksWithCursors',
			]
		);

		$post_3 = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Public Post for CustomPostConnectionWithSetIdsWorksWithCursors',
			]
		);

		$post_4 = $this->factory()->post->create(
			[
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Public Post for CustomPostConnectionWithSetIdsWorksWithCursors',
			]
		);

		$post_ids = [ $post_3, $post_2, $post_4, $post_1 ];

		register_graphql_connection(
			[
				'connectionTypeName' => 'OrderbyDebug',
				'description'        => __( 'debugging', 'wp-graphql' ),
				'fromType'           => 'RootQuery',
				'toType'             => 'MediaItem',
				'fromFieldName'      => 'postOrderbyDebug',
				'resolve'            => static function ( $root, $args, $context, $info ) use ( $post_ids ) {
					$args['where']['in'] = $post_ids;
					$resolver            = new \WPGraphQL\Data\Connection\PostObjectConnectionResolver( $root, $args, $context, $info, 'post' );
					return $resolver->get_connection();
				},
			]
		);

		$query = '
		query GetPostsWithSpecificIdsInResolver($after:String $before:String) {
			posts: postOrderbyDebug(after:$after before:$before) {
				edges {
					cursor
					node {
						databaseId
					}
				}
			}
		}
		';

		$actual = graphql(
			[
				'query'     => $query,
				'variables' => [
					'after'  => null,
					'before' => null,
				],
			]
		);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = [];
		foreach ( $actual['data']['posts']['edges'] as $edge ) {
			$actual_ids[] = $edge['node']['databaseId'];
		}

		$this->assertSame( $post_ids, $actual_ids );

		$cursor_from_first_query = $actual['data']['posts']['edges'][1]['cursor'];

		$actual = graphql(
			[
				'query'     => $query,
				'variables' => [
					'after' => $cursor_from_first_query,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = [];
		foreach ( $actual['data']['posts']['edges'] as $edge ) {
			$actual_ids[] = $edge['node']['databaseId'];
		}

		$this->assertSame( [ $post_ids[2], $post_ids[3] ], $actual_ids );

		$actual = graphql(
			[
				'query'     => $query,
				'variables' => [
					'before' => $cursor_from_first_query,
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = [];
		foreach ( $actual['data']['posts']['edges'] as $edge ) {
			$actual_ids[] = $edge['node']['databaseId'];
		}

		$this->assertSame( [ $post_ids[0] ], $actual_ids );
	}

	/**
	 * Test the scenario where a post is assigned to an author
	 * who is not a user on the site. This could happen for instance,
	 * if the user was deleted, but their posts were never trashed
	 * or assigned to another user.
	 */
	public function testQueryPostsWithOrphanedAuthorDoesntThrowErrors(): void {
		global $wpdb;

		$highest_user_id     = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->users} ORDER BY ID DESC limit 0,1" );
		$nonexistent_user_id = $highest_user_id + 1;

		// Create a new post assigned to a nonexistent user ID.
		$post_id = wp_insert_post(
			[
				'post_title'   => 'Post assigned to a non-existent user',
				'post_content' => 'Post assigned to a non-existent user',
				'post_status'  => 'publish',
				'post_author'  => $nonexistent_user_id,
			]
		);

		$query = '
		{
			posts(first: 5) {
				nodes {
					databaseId
					author {
						node {
						userId
						name
						}
					}
				}
			}
		}
		';

		$actual = graphql( [ 'query' => $query ] );

		$this->assertTrue( $post_id && ! is_wp_error( $post_id ) );
		$this->assertArrayNotHasKey( 'errors', $actual );

		// Verify that the ID of the first post matches the one we just created.
		$this->assertEquals( $post_id, $actual['data']['posts']['nodes'][0]['databaseId'] );

		// Verify that the 'author' field is set to null, since the user ID is invalid.
		$this->assertEquals( null, $actual['data']['posts']['nodes'][0]['author'] );

		wp_delete_post( $post_id, true );
	}

	/**
	 * @throws \Exception
	 */
	public function testUriFieldAvailableForPublicQueries(): void {

		/**
		 * Create a password protected post
		 * so that we can query for it and make sure the link and uri fields are exposed
		 * to public requests.
		 *
		 * @see: https://github.com/wp-graphql/wp-graphql/issues/1338
		 */
		$post_id = $this->factory()->post->create(
			[
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_password' => 'test',
				'post_title'    => 'Post with password',
				'post_content'  => 'Protected content',
				'post_author'   => $this->admin,
			]
		);

		$query = '
		query {
			posts(first: 1, where: {status: PUBLISH}) {
				nodes {
					databaseId
					uri
					link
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
		$this->assertEquals( $post_id, $actual['data']['posts']['nodes'][0]['databaseId'] );
		$this->assertNotEmpty( $post_id, $actual['data']['posts']['nodes'][0]['uri'], 'Ensure the uri is not empty for public requests' );
		$this->assertNotEmpty( $post_id, $actual['data']['posts']['nodes'][0]['link'], 'Ensure the link field is not empty for public requests' );
	}

	public function testQueryPasswordProtectedPost(): void {

		$title   = 'Test Title for QueryPasswordProtectedPost' . uniqid();
		$content = 'Test Content for QueryPasswordProtectedPost' . uniqid();

		$this->factory()->post->create(
			[
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_password' => 'publish',
				'post_content'  => $content,
				'post_title'    => $title,
			]
		);

		$query = '
		{
			posts {
				nodes {
					id
					title
					content
				}
			}
		}
		';

		wp_set_current_user( 0 );

		$actual = graphql(
			[
				'query' => $query,
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['posts']['nodes'][0]['content'] );
		// The content should be null for public users because no password was entered
		$this->assertSame( $title, $actual['data']['posts']['nodes'][0]['title'] );

		wp_set_current_user( $this->admin );

		$actual = graphql(
			[
				'query' => $query,
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		// The content should be public for an admin
		$this->assertSame( apply_filters( 'the_content', $content ), $actual['data']['posts']['nodes'][0]['content'] );
		$this->assertSame( $title, $actual['data']['posts']['nodes'][0]['title'] );
	}

	public function testIsStickyFieldOnPost(): void {

		$sticky_post_id = $this->factory()->post->create(
			[
				'post_type'    => 'post',
				'post_status'  => 'publish',
				'post_title'   => 'Sticky Post',
				'post_content' => 'Sticky post content',
				'post_author'  => $this->admin,
			]
		);

		$nonsticky_post_id = $this->factory()->post->create(
			[
				'post_type'    => 'post',
				'post_status'  => 'publish',
				'post_title'   => 'Non-sticky Post',
				'post_content' => 'Non-sticky post content',
				'post_author'  => $this->admin,
			]
		);

		update_option( 'sticky_posts', [ $sticky_post_id ] );

		$query = '
		query testStickyPost($ids: [ID]) {
			posts(first: 2, where: { in: $ids }) {
				nodes {
					databaseId
					uri
					link
					isSticky
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'ids' => [
						$sticky_post_id,
						$nonsticky_post_id,
					],
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertTrue( $actual['data']['posts']['nodes'][0]['isSticky'] );
		$this->assertFalse( $actual['data']['posts']['nodes'][1]['isSticky'] );
	}

	/**
	 * The `isSticky` where arg filters the connection result set by sticky status,
	 * modeling the WP REST API `sticky` parameter. It does not float sticky posts.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/786
	 */
	public function testIsStickyWhereArgFiltersConnection(): void {
		// setUp() already created 6 non-sticky published posts.
		$sticky_one = $this->createPostObject( [ 'post_title' => 'Sticky One' ] );
		$sticky_two = $this->createPostObject( [ 'post_title' => 'Sticky Two' ] );

		update_option( 'sticky_posts', [ $sticky_one, $sticky_two ] );

		$query = $this->getQuery();

		// isSticky: true returns only the sticky posts.
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'first' => 100,
					'where' => [ 'isSticky' => true ],
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = wp_list_pluck( $actual['data']['posts']['nodes'], 'databaseId' );
		sort( $actual_ids );
		$expected_ids = [ $sticky_one, $sticky_two ];
		sort( $expected_ids );
		$this->assertEquals( $expected_ids, $actual_ids, 'isSticky: true should return only sticky posts.' );

		// isSticky: false excludes the sticky posts but keeps the rest.
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'first' => 100,
					'where' => [ 'isSticky' => false ],
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = wp_list_pluck( $actual['data']['posts']['nodes'], 'databaseId' );
		$this->assertNotContains( $sticky_one, $actual_ids, 'isSticky: false should exclude sticky posts.' );
		$this->assertNotContains( $sticky_two, $actual_ids, 'isSticky: false should exclude sticky posts.' );
		$this->assertContains( $this->created_post_ids[1], $actual_ids, 'isSticky: false should keep non-sticky posts.' );

		// isSticky: true intersects with an explicit `in` filter (REST parity).
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'first' => 100,
					'where' => [
						'isSticky' => true,
						'in'       => [ $sticky_one, $this->created_post_ids[1] ],
					],
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = wp_list_pluck( $actual['data']['posts']['nodes'], 'databaseId' );
		$this->assertEquals( [ $sticky_one ], $actual_ids, 'isSticky: true with `in` should return the intersection.' );
	}

	/**
	 * The `template` where arg is a ContentTemplateEnum built from the templates registered for the
	 * active theme. Each value maps a schema-friendly, kind-qualified name (e.g. a classic
	 * `full-width.php` -> `FULL_WIDTH_TEMPLATE`, a block `page-no-title` -> `PAGE_NO_TITLE_BLOCK_TEMPLATE`)
	 * to the underlying identifier, plus `DEFAULT_TEMPLATE` for content with no specific template assigned.
	 * Per-post template assignment uses the same storage for classic templates (a `.php` file name)
	 * and block-theme custom templates (a slug).
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/1638
	 *
	 * @throws \Exception
	 */
	public function testTemplateWhereArgFiltersConnection(): void {
		// Register templates for the active theme so they appear as ContentTemplateEnum values.
		// A `.php` file name models a classic template; a bare slug models a block-theme one.
		$register_templates = static function ( $templates ) {
			$templates['full-width.php'] = 'Full Width';
			$templates['page-no-title']  = 'No Title';
			return $templates;
		};
		add_filter( 'theme_page_templates', $register_templates );

		// Rebuild the schema so the enum picks up the registered templates.
		$this->clearSchema();

		$full_width_one = $this->createPostObject( [ 'post_type' => 'page', 'post_title' => 'Full Width One' ] );
		$full_width_two = $this->createPostObject( [ 'post_type' => 'page', 'post_title' => 'Full Width Two' ] );
		$block_template = $this->createPostObject( [ 'post_type' => 'page', 'post_title' => 'Block Template' ] );
		$no_template    = $this->createPostObject( [ 'post_type' => 'page', 'post_title' => 'No Template' ] );

		update_post_meta( $full_width_one, '_wp_page_template', 'full-width.php' );
		update_post_meta( $full_width_two, '_wp_page_template', 'full-width.php' );
		update_post_meta( $block_template, '_wp_page_template', 'page-no-title' );

		$query = '
		query PagesByTemplate( $template: ContentTemplateEnum ) {
			pages( first: 100, where: { template: $template } ) {
				nodes {
					databaseId
				}
			}
		}
		';

		// The classic template's value is suffixed `_TEMPLATE` and resolves to `full-width.php`.
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [ 'template' => 'FULL_WIDTH_TEMPLATE' ],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = wp_list_pluck( $actual['data']['pages']['nodes'], 'databaseId' );
		sort( $actual_ids );
		$expected_ids = [ $full_width_one, $full_width_two ];
		sort( $expected_ids );
		$this->assertEquals( $expected_ids, $actual_ids, 'template should return only pages assigned that template' );
		$this->assertNotContains( $block_template, $actual_ids, 'template should exclude pages with a different template' );
		$this->assertNotContains( $no_template, $actual_ids, 'template should exclude pages with no template' );

		// A block-theme template slug (no `.php`) is qualified as `_BLOCK_TEMPLATE` and filters the same way.
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [ 'template' => 'PAGE_NO_TITLE_BLOCK_TEMPLATE' ],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = wp_list_pluck( $actual['data']['pages']['nodes'], 'databaseId' );
		$this->assertEquals( [ $block_template ], $actual_ids, 'template should match a block-theme template slug' );

		// `DEFAULT_TEMPLATE` matches content with no specific template assigned.
		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [ 'template' => 'DEFAULT_TEMPLATE' ],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$actual_ids = wp_list_pluck( $actual['data']['pages']['nodes'], 'databaseId' );
		$this->assertContains( $no_template, $actual_ids, 'DEFAULT_TEMPLATE should include pages with no template' );
		$this->assertNotContains( $full_width_one, $actual_ids, 'DEFAULT_TEMPLATE should exclude templated pages' );
		$this->assertNotContains( $block_template, $actual_ids, 'DEFAULT_TEMPLATE should exclude templated pages' );

		remove_filter( 'theme_page_templates', $register_templates );
		$this->clearSchema();
	}

	/**
	 * Two templates that share a base name (e.g. a classic `my-layout.php` and a block-theme
	 * `my-layout`) each get a distinct, filterable enum value because every value is qualified
	 * by kind. Neither is silently dropped, and the qualifier never leaks the file extension.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/1638
	 *
	 * @throws \Exception
	 */
	public function testContentTemplateEnumDistinguishesTemplatesByKind(): void {
		// A classic `.php` template and a block-theme slug that collapse to the same base name.
		$register = static function ( $templates ) {
			$templates['my-layout.php'] = 'My Layout (classic)';
			$templates['my-layout']     = 'My Layout (block)';
			return $templates;
		};
		add_filter( 'theme_page_templates', $register );
		$this->clearSchema();

		$classic_page = $this->createPostObject( [ 'post_type' => 'page', 'post_title' => 'Classic Template' ] );
		$block_page   = $this->createPostObject( [ 'post_type' => 'page', 'post_title' => 'Block Template' ] );
		update_post_meta( $classic_page, '_wp_page_template', 'my-layout.php' );
		update_post_meta( $block_page, '_wp_page_template', 'my-layout' );

		$query = '
		query( $template: ContentTemplateEnum ) {
			pages( first: 100, where: { template: $template } ) {
				nodes { databaseId }
			}
		}
		';

		// Each template is qualified by its kind (never by the leaked file extension): the
		// block-theme template is `MY_LAYOUT_BLOCK_TEMPLATE` and the classic one
		// `MY_LAYOUT_TEMPLATE`. Both remain filterable.
		$block_result = $this->graphql( [ 'query' => $query, 'variables' => [ 'template' => 'MY_LAYOUT_BLOCK_TEMPLATE' ] ] );
		$this->assertArrayNotHasKey( 'errors', $block_result );
		$this->assertEquals( [ $block_page ], wp_list_pluck( $block_result['data']['pages']['nodes'], 'databaseId' ), 'MY_LAYOUT_BLOCK_TEMPLATE should resolve to the block-theme template' );

		$classic_result = $this->graphql( [ 'query' => $query, 'variables' => [ 'template' => 'MY_LAYOUT_TEMPLATE' ] ] );
		$this->assertArrayNotHasKey( 'errors', $classic_result );
		$this->assertEquals( [ $classic_page ], wp_list_pluck( $classic_result['data']['pages']['nodes'], 'databaseId' ), 'MY_LAYOUT_TEMPLATE should resolve to the classic template' );

		remove_filter( 'theme_page_templates', $register );
		$this->clearSchema();
	}

	/**
	 * Two templates of the *same* kind whose identifiers collapse to the same enum name (a classic
	 * `full-width.php` and a classic `full_width.php` both sanitize to `FULL_WIDTH_TEMPLATE`) must each
	 * get a distinct, filterable value. The first keeps the base name and the second is disambiguated
	 * with a numeric suffix (`FULL_WIDTH_TEMPLATE_2`) so neither template is silently dropped.
	 *
	 * Assignment order is deterministic because the templates are sorted by identifier before names are
	 * generated: `full-width.php` sorts before `full_width.php`, so it claims the un-suffixed name.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/1638
	 *
	 * @throws \Exception
	 */
	public function testContentTemplateEnumDisambiguatesSameKindNameCollisions(): void {
		$register = static function ( $templates ) {
			$templates['full-width.php'] = 'Full Width (hyphen)';
			$templates['full_width.php'] = 'Full Width (underscore)';
			return $templates;
		};
		add_filter( 'theme_page_templates', $register );
		$this->clearSchema();

		$hyphen_page     = $this->createPostObject( [ 'post_type' => 'page', 'post_title' => 'Hyphen Template' ] );
		$underscore_page = $this->createPostObject( [ 'post_type' => 'page', 'post_title' => 'Underscore Template' ] );
		update_post_meta( $hyphen_page, '_wp_page_template', 'full-width.php' );
		update_post_meta( $underscore_page, '_wp_page_template', 'full_width.php' );

		$query = '
		query( $template: ContentTemplateEnum ) {
			pages( first: 100, where: { template: $template } ) {
				nodes { databaseId }
			}
		}
		';

		// The first template (sorted by identifier) claims the un-suffixed name and resolves to
		// `full-width.php`.
		$first = $this->graphql( [ 'query' => $query, 'variables' => [ 'template' => 'FULL_WIDTH_TEMPLATE' ] ] );
		$this->assertArrayNotHasKey( 'errors', $first );
		$this->assertEquals( [ $hyphen_page ], wp_list_pluck( $first['data']['pages']['nodes'], 'databaseId' ), 'FULL_WIDTH_TEMPLATE should resolve to full-width.php' );

		// The colliding same-kind template is disambiguated with a numeric suffix and resolves to
		// `full_width.php`, so it is still filterable rather than dropped.
		$second = $this->graphql( [ 'query' => $query, 'variables' => [ 'template' => 'FULL_WIDTH_TEMPLATE_2' ] ] );
		$this->assertArrayNotHasKey( 'errors', $second );
		$this->assertEquals( [ $underscore_page ], wp_list_pluck( $second['data']['pages']['nodes'], 'databaseId' ), 'FULL_WIDTH_TEMPLATE_2 should resolve to full_width.php' );

		remove_filter( 'theme_page_templates', $register );
		$this->clearSchema();
	}

	public function testWhereArgs(): void {
		$query = $this->getQuery();

		// test id
		$variables = [
			'where' => [
				'id' => $this->created_post_ids[1],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $this->created_post_ids[1], $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test in with global + db id
		$global_id = Relay::toGlobalId( 'post', $this->created_post_ids[1] );

		$variables = [
			'where' => [
				'in' => [ $global_id, $this->created_post_ids[2] ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 2, $actual['data']['posts']['nodes'] );

		// test notIn with global + db id
		$variables = [
			'where' => [
				'notIn' => [ $global_id, $this->created_post_ids[2] ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 4, $actual['data']['posts']['nodes'] );

		// test name
		$post_one_name = get_post_field( 'post_name', $this->created_post_ids[1] );

		$variables = [
			'where' => [
				'name' => $post_one_name,
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $this->created_post_ids[1], $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test nameIn
		$post_two_name = get_post_field( 'post_name', $this->created_post_ids[2] );

		$variables = [
			'where' => [
				'nameIn' => [ $post_one_name, $post_two_name ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 2, $actual['data']['posts']['nodes'] );

		// test title
		$title = get_post_field( 'post_title', $this->created_post_ids[1] );

		$variables = [
			'where' => [
				'title' => $title,
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $this->created_post_ids[1], $actual['data']['posts']['nodes'][0]['databaseId'] );
	}

	public function testAuthorWhereArgs(): void {
		$author_one_id = $this->factory()->user->create(
			[
				'role'          => 'author',
				'user_nicename' => 'author-one',
			]
		);
		$author_two_id = $this->factory()->user->create(
			[
				'role'          => 'author',
				'user_nicename' => 'author-two',
			]
		);

		$post_one_id = $this->factory()->post->create(
			[
				'post_author' => $author_one_id,
				'post_status' => 'publish',
			]
		);
		$post_two_id = $this->factory()->post->create(
			[
				'post_author' => $author_two_id,
				'post_status' => 'publish',
			]
		);

		$query = $this->getQuery();

		// test author
		$variables = [
			'where' => [
				'author' => $author_one_id,
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $post_one_id, $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test authorName
		$variables = [
			'where' => [
				'authorName' => 'author-one',
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $post_one_id, $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test authorIn with global + db id
		$author_one_global_id = Relay::toGlobalId( 'user', $author_one_id );

		$variables = [
			'where' => [
				'authorIn' => [ $author_one_global_id, $author_two_id ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 2, $actual['data']['posts']['nodes'] );

		// test authorNotIn with global + db id
		$variables = [
			'where' => [
				'authorNotIn' => [ $author_one_global_id, $author_two_id ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 6, $actual['data']['posts']['nodes'] );
	}

	public function testCategoryWhereArgs(): void {
		$term_one_id = $this->factory()->term->create(
			[
				'taxonomy' => 'category',
				'name'     => 'term-one',
			]
		);
		$term_two_id = $this->factory()->term->create(
			[
				'taxonomy' => 'category',
				'name'     => 'term-two',
			]
		);

		wp_set_object_terms( $this->created_post_ids[1], [ $term_one_id ], 'category' );
		wp_set_object_terms( $this->created_post_ids[2], [ $term_two_id ], 'category' );

		$query = $this->getQuery();

		// test categoryId
		$variables = [
			'where' => [
				'categoryId' => $term_one_id,
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $this->created_post_ids[1], $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test categoryName
		$variables = [
			'where' => [
				'categoryName' => 'term-one',
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $this->created_post_ids[1], $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test categoryIn with global + db id
		$term_one_global_id = Relay::toGlobalId( 'term', $term_one_id );

		$variables = [
			'where' => [
				'categoryIn' => [ $term_one_global_id, $term_two_id ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 2, $actual['data']['posts']['nodes'] );

		// test categoryNotIn with global + db id
		$variables = [
			'where' => [
				'categoryNotIn' => [ $term_one_global_id, $term_two_id ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 4, $actual['data']['posts']['nodes'] );
	}

	public function testContentTypesWhereArgs(): void {
		$page_id = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
			]
		);

		$query = '
		query contentNodesQuery($first:Int $last:Int $after:String $before:String $where:RootQueryToContentNodeConnectionWhereArgs ){
			contentNodes( first:$first last:$last after:$after before:$before where:$where ) {
				nodes {
					id
					databaseId
				}
			}
		}
		';

		// test contentTypes
		$variables = [
			'where' => [
				'contentTypes' => [ 'PAGE' ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['contentNodes']['nodes'] );
		$this->assertEquals( $page_id, $actual['data']['contentNodes']['nodes'][0]['databaseId'] );

		// test contentTypes with post + page
		$variables = [
			'where' => [
				'contentTypes' => [ 'POST', 'PAGE' ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 7, $actual['data']['contentNodes']['nodes'] );
	}

	public function testParentWhereArgs(): void {
		$query = $this->getQuery();

		$parent_one_id = $this->created_post_ids[1];
		$parent_two_id = $this->created_post_ids[2];

		$child_one_id = $this->factory()->post->create(
			[
				'post_type'    => 'post',
				'post_status'  => 'publish',
				'post_title'   => 'Child Post',
				'post_content' => 'Child post content',
				'post_author'  => $this->admin,
				'post_parent'  => $parent_one_id,
			]
		);

		$child_two_id = $this->factory()->post->create(
			[
				'post_type'    => 'post',
				'post_status'  => 'publish',
				'post_title'   => 'Child Post',
				'post_content' => 'Child post content',
				'post_author'  => $this->admin,
				'post_parent'  => $parent_two_id,
			]
		);

		// test Parent with for top-level posts
		$variables = [
			'where' => [
				'parent' => 0,
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 6, $actual['data']['posts']['nodes'] );

		// test parent with database Id
		$variables = [
			'where' => [
				'parent' => $parent_one_id,
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $child_one_id, $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test parent with global Id
		$parent_one_global_id = Relay::toGlobalId( 'post', $parent_one_id );

		$variables = [
			'where' => [
				'parent' => $parent_one_global_id,
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $child_one_id, $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test parentIn with global + db ID
		$variables = [
			'where' => [
				'parentIn' => [ $parent_one_global_id, $parent_two_id ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 2, $actual['data']['posts']['nodes'] );

		// test parentNotIn with global + db ID
		$variables = [
			'where' => [
				'parentNotIn' => [ $parent_one_global_id, $parent_two_id ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 6, $actual['data']['posts']['nodes'] );
	}

	public function testPasswordWhereArgs(): void {
		// Create a test post with a password
		$this->createPostObject(
			[
				'post_title'    => 'Password protected',
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_password' => 'password',
			]
		);

		/**
		 * WP_Query posts with a password
		 */
		$wp_query_posts_with_password = new WP_Query(
			[
				'has_password' => true,
			]
		);

		$query = $this->getQuery();

		wp_set_current_user( $this->admin );

		/**
		 * GraphQL query posts that have a password
		 */
		$variables = [
			'where' => [
				'hasPassword' => true,
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertNotEmpty( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );

		$edges = $actual['data']['posts']['edges'];
		$this->assertNotEmpty( $edges );

		/**
		 * Loop through all the returned posts
		 */
		foreach ( $edges as $edge ) {

			/**
			 * Assert that all posts returned have a password, since we queried for
			 * posts using "has_password => true"
			 */
			$password = get_post( $edge['node']['databaseId'] )->post_password;
			$this->assertNotEmpty( $password );
		}

		// Test with specific password
		$variables = [
			'where' => [
				'password' => 'password',
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertNotEmpty( $actual );
		$this->assertArrayNotHasKey( 'errors', $actual );

		$edges = $actual['data']['posts']['edges'];
		$this->assertNotEmpty( $edges );

		/**
		 * Loop through all the returned posts
		 */
		foreach ( $edges as $edge ) {

			/**
			 * Assert that all posts returned have the correct password
			 */
			$password = get_post( $edge['node']['databaseId'] )->post_password;
			$this->assertEquals( $password, 'password' );
		}
	}

	public function testTagWhereArgs(): void {
		$query = $this->getQuery();

		$tag_one_id = $this->factory()->tag->create(
			[
				'name' => 'test',
			]
		);
		$tag_two_id = $this->factory()->tag->create(
			[
				'name' => 'test2',
			]
		);

		wp_set_object_terms( $this->created_post_ids[1], [ $tag_one_id ], 'post_tag' );
		wp_set_object_terms( $this->created_post_ids[2], [ $tag_two_id ], 'post_tag' );

		// test tag
		$variables = [
			'where' => [
				'tag' => 'test',
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $this->created_post_ids[1], $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test tagId with database Id
		$variables = [
			'where' => [
				'tagId' => (string) $tag_one_id, // the input expects a type 'string'.
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $this->created_post_ids[1], $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test tagId with global Id
		$tag_one_global_id = \GraphQLRelay\Relay::toGlobalId( 'term', $tag_one_id );

		$variables = [
			'where' => [
				'tagId' => $tag_one_global_id,
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $this->created_post_ids[1], $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test tagIn with global + db id
		$variables = [
			'where' => [
				'tagIn' => [ $tag_one_global_id, $tag_two_id ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 2, $actual['data']['posts']['nodes'] );

		// test tagNotIn with global + db id
		$variables = [
			'where' => [
				'tagNotIn' => [ $tag_one_global_id, $tag_two_id ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 4, $actual['data']['posts']['nodes'] );

		// test tagSlugAnd
		$variables = [
			'where' => [
				'tagSlugAnd' => [ 'test', 'test2' ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 0, $actual['data']['posts']['nodes'] );

		// add second tag to first post
		wp_set_object_terms( $this->created_post_ids[1], [ $tag_one_id, $tag_two_id ], 'post_tag' );

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 1, $actual['data']['posts']['nodes'] );
		$this->assertEquals( $this->created_post_ids[1], $actual['data']['posts']['nodes'][0]['databaseId'] );

		// test tagSlugIn
		$variables = [
			'where' => [
				'tagSlugIn' => [ 'test', 'test2' ],
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertCount( 2, $actual['data']['posts']['nodes'] );
	}

	public function testQueryForAncestorsIsInCorrectOrder(): void {

		$grandchild = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_parent' => 0,
				'post_author' => $this->admin,
				'post_title'  => 'Grandchild',
			]
		);

		$parent = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_parent' => 0,
				'post_author' => $this->admin,
				'post_title'  => 'Parent',
			]
		);

		$child = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_parent' => $parent,
				'post_author' => $this->admin,
				'post_title'  => 'Child',
				// make sure the child was published in the past
				'post_date'   => date( 'Y-m-d H:i:s', strtotime( '-1 day +10 minutes' ) ),
			]
		);

		wp_update_post(
			[
				'ID'          => $grandchild,
				'post_parent' => $child,
			]
		);

		codecept_debug(
			[
				'parent'     => $parent,
				'child'      => $child,
				'grandchild' => $grandchild,
			]
		);

		// update the parent post. the default ordering (by date) might

		$query = '
		query GetPageAncestors($id:ID!){
			page(id:$id idType:DATABASE_ID) {
				id
				databaseId
				ancestors {
					nodes {
						databaseId
					}
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'id' => $grandchild,
				],
			]
		);

		codecept_debug( $actual );

		self::assertQuerySuccessful(
			$actual,
			[
				$this->expectedNode(
					'page.ancestors.nodes',
					[
						'databaseId' => $parent,
					]
				),
				$this->expectedNode(
					'page.ancestors.nodes',
					[
						'databaseId' => $child,
					]
				),
			]
		);

		$actual_ancestor_ids = [];

		foreach ( $actual['data']['page']['ancestors']['nodes'] as $ancestor ) {
			$actual_ancestor_ids[] = $ancestor['databaseId'];
		}

		$expected_ancestor_ids = get_ancestors( $grandchild, '', 'post_type' );

		$this->assertSame( $actual_ancestor_ids, $expected_ancestor_ids );

		wp_delete_post( $parent );
		wp_delete_post( $child );
		wp_delete_post( $grandchild );
	}

	public function testIsValidModelFilter(): void {
		$query = '
		query {
			posts {
				nodes {
					__typename
				}
			}
		}
		';

		$actual = $this->graphql( compact( 'query' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertNotEmpty( $actual['data']['posts']['nodes'], 'The unfiltered connection should return posts' );

		add_filter( 'graphql_connection_is_valid_model', '__return_false' );

		$actual = $this->graphql( compact( 'query' ) );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertArrayHasKey( 'data', $actual );
		$this->assertEmpty( $actual['data']['posts']['nodes'], 'The filtered connection should not return posts' );

		// Reset the filter
		remove_filter( 'graphql_connection_is_valid_model', '__return_false' );
	}

	public function testConnectionArgsAsArrayAreMergedProperly(): void {

		$categoryId = $this->factory()->category->create( [ 'name' => 'Test Category' ] );
		$postId     = $this->factory()->post->create(
			[
				'post_title'    => 'Test Post',
				'post_category' => [ $categoryId ],
			]
		);

		add_action(
			'graphql_map_input_fields_to_wp_query',
			static function ( $query_args, $input_args ) {
				if ( isset( $input_args['postsWithoutTags'] ) ) {
					$query_args['tax_query'] = [
						[
							'taxonomy' => 'post_tag',
							'field'    => 'slug',
							'terms'    => [ 'test' ],
						],
					];
				}
				return $query_args;
			},
			10,
			2
		);

		$query_args = [];

		register_graphql_connection(
			[
				'fromType'       => 'Category',
				'toType'         => 'Post',
				'fromFieldName'  => 'testMergedArgs',
				'connectionArgs' => [
					'postsWithoutTags' => [
						'type' => 'Boolean',
					],
				],
				'resolve'        => static function ( \WPGraphQL\Model\Term $term, $args, $context, $info ) use ( &$query_args ) {
					$resolver     = new \WPGraphQL\Data\Connection\PostObjectConnectionResolver( $term, $args, $context, $info, 'post' );
					$current_args = $resolver->get_query_args();
					$tax_query    = $current_args['tax_query'] ?? [];
					$tax_query[]  = [
						'taxonomy'         => $term->taxonomyName,
						'terms'            => [ $term->term_id ],
						'field'            => 'term_id',
						'include_children' => false,
					];
					$resolver->set_query_arg( 'tax_query', $tax_query );
					$query_args = $resolver->get_query_args();
					return $resolver->get_connection();
				},
			]
		);

		$query = '
		query TestMergedArgs( $id: ID! ) {
		 category(id: $id idType: DATABASE_ID) {
		    testMergedArgs( where: { postsWithoutTags: true } ) {
		      nodes {
		        id
		        databaseId
		      }
		    }
		 }
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'id' => $categoryId,
				],
			]
		);

		$this->assertNotEmpty( $query_args['tax_query'] );
		$this->assertCount( 2, $query_args['tax_query'] );

		wp_delete_post( $postId, true );
		wp_delete_term( $categoryId, 'category' );
	}
}
