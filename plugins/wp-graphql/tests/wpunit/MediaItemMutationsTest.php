<?php

class MediaItemMutationsTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {


	public $altText;
	public $authorId;
	public $caption;
	public $commentStatus;
	public $current_date_gmt;
	public $date;
	public $dateGmt;
	public $description;
	public $filePath;
	public $fileType;
	public $slug;
	public $status;
	public $title;
	public $parentId;
	public $updated_title;
	public $updated_description;
	public $updated_altText;
	public $updated_caption;
	public $updated_commentStatus;
	public $updated_date;
	public $updated_dateGmt;
	public $updated_slug;
	public $updated_status;

	public $create_variables;
	public $update_variables;
	public $delete_variables;

	public $subscriber;
	public $subscriber_name;
	public $author;
	public $author_name;
	public $admin;
	public $admin_name;

	public $attachment_id;
	public $media_item_id;

	/**
	 * URLs intercepted by preHttpRequestMock() during the current test, in
	 * the order they reached the HTTP layer. Asserting against this is how
	 * SSRF tests prove that wp_http_validate_url() rejected the URL before
	 * any HTTP call was attempted.
	 *
	 * @var string[]
	 */
	public $intercepted_urls = [];

	/**
	 * Test fixture setup. Creates users, populates input variables, and
	 * registers the pre_http_request mock that handles outbound HTTP for
	 * every test in this class.
	 */
	public function setUp(): void {
		// before
		parent::setUp();

		$this->intercepted_urls = [];

		// We don't want this funking with our tests
		remove_image_size( 'twentyseventeen-thumbnail-avatar' );

		/**
		 * Set up different user roles for permissions testing
		 */
		$this->subscriber      = $this->factory()->user->create(
			[
				'role' => 'subscriber',
			]
		);
		$this->subscriber_name = 'User ' . $this->subscriber;

		$this->author      = $this->factory()->user->create(
			[
				'role' => 'author',
			]
		);
		$this->author_name = 'User ' . $this->author;

		$this->admin      = $this->factory()->user->create(
			[
				'role' => 'administrator',
			]
		);
		$this->admin_name = 'User ' . $this->admin;

		/**
		 * Populate the mediaItem input fields
		 */
		$this->altText       = 'A gif of Shia doing Magic.';
		$this->authorId      = $this->admin;
		$this->caption       = 'Shia shows off some magic in this caption.';
		$this->commentStatus = 'closed';
		$this->date          = '2017-08-01T15:00:00';
		$this->dateGmt       = '2017-08-01T21:00:00';
		$this->description   = 'This is a magic description.';
		$this->filePath      = 'https://raw.githubusercontent.com/wp-graphql/wp-graphql/refs/heads/main/plugins/wp-graphql/tests/_data/images/test-mgc.gif';
		$this->fileType      = 'IMAGE_GIF';
		$this->slug          = 'magic-shia';
		$this->status        = 'INHERIT';
		$this->title         = 'Magic Shia Gif';
		$this->parentId      = null;

		/**
		 * Set up the updateMediaItem variables
		 */
		$this->updated_title         = 'Updated Magic Shia Gif';
		$this->updated_description   = 'This is an updated magic description.';
		$this->updated_altText       = 'Some updated alt text';
		$this->updated_caption       = 'Shia shows off some magic in this updated caption.';
		$this->updated_commentStatus = 'open';
		$this->updated_date          = '2017-08-01T16:00:00';
		$this->updated_dateGmt       = '2017-08-01T22:00:00';
		$this->updated_slug          = 'updated-shia-magic';
		$this->updated_status        = 'INHERIT';

		/**
		 * Create a mediaItem to update and store it's WordPress post ID
		 * and it's WPGraphQL ID for using in our updateMediaItem mutation
		 */
		$this->attachment_id = $this->factory()->attachment->create(
			[
				'post_mime_type' => 'image/gif',
				'post_author'    => $this->admin,
			]
		);
		$this->media_item_id = \GraphQLRelay\Relay::toGlobalId( 'post', $this->attachment_id );

		/**
		 * Set the createMediaItem mutation input variables
		 */
		$this->create_variables = [
			'input' => [
				'filePath'      => $this->filePath,
				'fileType'      => $this->fileType,
				'title'         => $this->title,
				'description'   => $this->description,
				'altText'       => $this->altText,
				'parentId'      => $this->parentId,
				'caption'       => $this->caption,
				'commentStatus' => $this->commentStatus,
				'date'          => $this->date,
				'dateGmt'       => $this->dateGmt,
				'slug'          => $this->slug,
				'status'        => $this->status,
				'authorId'      => $this->authorId,
			],
		];

		/**
		 * Set the updateMediaItem mutation input variables
		 */
		$this->update_variables = [
			'input' => [
				'id'            => $this->media_item_id,
				'title'         => $this->updated_title,
				'description'   => $this->updated_description,
				'altText'       => $this->updated_altText,
				'caption'       => $this->updated_caption,
				'commentStatus' => $this->updated_commentStatus,
				'date'          => $this->updated_date,
				'dateGmt'       => $this->updated_dateGmt,
				'slug'          => $this->updated_slug,
				'status'        => $this->updated_status,
				'fileType'      => $this->fileType,
			],
		];

		/**
		 * Set the deleteMediaItem input variables
		 */
		$this->delete_variables = [
			'input' => [
				'id'          => $this->media_item_id,
				'forceDelete' => true,
			],
		];

		add_filter( 'pre_http_request', [ $this, 'preHttpRequestMock' ], 10, 3 );
	}

	/**
	 * Test fixture teardown. Removes the pre_http_request mock registered
	 * in setUp().
	 */
	public function tearDown(): void {
		remove_filter( 'pre_http_request', [ $this, 'preHttpRequestMock' ], 10 );

		// then
		parent::tearDown();
	}

	/**
	 * Short-circuits download_url() for the GitHub raw fixture URL used by
	 * setUp() and blocks all other outbound HTTP so tests never depend on
	 * real network access.
	 *
	 * Two responsibilities:
	 *   1. The canonical fixture URL receives a synthetic 200 response and
	 *      the local test-mgc.gif fixture is copied into download_url()'s
	 *      streamed temp file. This is what makes the happy-path tests
	 *      deterministic.
	 *   2. Every URL that reaches this filter is recorded in
	 *      $this->intercepted_urls. SSRF tests assert that their target
	 *      URL is NOT present in that list — proving wp_http_validate_url()
	 *      rejected the URL before any HTTP attempt.
	 *   3. Any non-fixture URL is short-circuited with a WP_Error so a
	 *      validation gap can never silently turn into a real network call.
	 *
	 * @param false|array<string,mixed>|\WP_Error $preempt Whether to preempt the request.
	 * @param array<string,mixed>                 $args    HTTP request arguments.
	 * @param string                              $url     The request URL.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function preHttpRequestMock( $preempt, $args, $url ) {
		$this->intercepted_urls[] = $url;

		$fixture_marker = 'raw.githubusercontent.com/wp-graphql/wp-graphql';
		$fixture_path   = __DIR__ . '/../_data/images/test-mgc.gif';

		if ( false !== strpos( $url, $fixture_marker ) && is_readable( $fixture_path ) ) {
			if ( ! empty( $args['filename'] ) ) {
				copy( $fixture_path, $args['filename'] );
			}

			return [
				'headers'  => [],
				'body'     => '',
				'response' => [
					'code'    => 200,
					'message' => 'OK',
				],
				'cookies'  => [],
				'filename' => $args['filename'] ?? null,
			];
		}

		return new \WP_Error(
			'test_http_blocked',
			'pre_http_request: external URLs are blocked in tests: ' . $url
		);
	}

	/**
	 * This function tests the createMediaItem mutation
	 * and is reused throughout the createMediaItem tests
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemCreate.php
	 * @return array $actual
	 */
	public function createMediaItemMutation() {
		/**
		 * Set up the createMediaItem mutation
		 */
		$query = '
			mutation createMediaItem( $input: CreateMediaItemInput! ){
				createMediaItem(input: $input){
					mediaItem{
						id
						databaseId
						mediaType
						date
						dateGmt
						slug
						status
						title
						commentStatus
						altText
						caption
						description
						mimeType
						parent {
							node {
							... on Post {
								id
							}
							}
						}
						sourceUrl
						mediaDetails {
								file
								height
								meta {
									aperture
									credit
									camera
									caption
									createdTimestamp
									copyright
									focalLength
									iso
									shutterSpeed
									title
									orientation
								}
								width
								sizes {
									name
									file
									width
									height
									mimeType
									sourceUrl
								}
							}
					}
				}
			}
		';

		return $this->graphql(
			[
				'query'     => $query,
				'variables' => $this->create_variables,
			]
		);
	}

	/**
	 * Set the current user to subscriber (someone who can't create posts)
	 * and test whether they can create posts
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemCreate.php:54
	 * @return void
	 */
	public function testCreateMediaItemAsSubscriber(): void {
		wp_set_current_user( $this->subscriber );
		$actual = $this->createMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
	}

	/**
	 * Test with a local file path. This is going to fail because the file
	 * does not exist on the test server.
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemCreate.php:89
	 * @return void
	 */
	public function testCreateMediaItemFilePath(): void {
		wp_set_current_user( $this->admin );
		$this->create_variables['input']['filePath'] = 'file:///Users/hdevore/Desktop/Current/colorado_lake.jpeg';
		$actual                                      = $this->createMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
		$this->create_variables['input']['filePath'] = $this->filePath;
	}

	/**
	 * Set the input variables to an empty array and then
	 * make the request with those empty input variables. We should
	 * get an error back from the source because they are required.
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemCreate.php:211
	 * @return void
	 */
	public function testCreateMediaItemNoInput(): void {

		/**
		 * Set up the createMediaItem mutation
		 */
		$query = '
		mutation createMediaItem( $input: CreateMediaItemInput! ){
			createMediaItem(input: $input){
				mediaItem{
					id
				}
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => '',
			]
		);
		$this->assertArrayHasKey( 'errors', $actual );
	}

	/**
	 * Test whether the current can create posts with someone else's id
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemCreate.php:61
	 * @return void
	 */
	public function testCreateMediaItemOtherAuthor(): void {

		/**
		 * Set up the createMediaItem mutation
		 */
		$query = '
		mutation createMediaItem( $input: CreateMediaItemInput! ){
			createMediaItem(input: $input){
				mediaItem{
					id
					author {
						node {
							name
							databaseId
						}
					}
				}
			}
		}
		';

		/**
		 * Set the createMediaItem mutation input variables
		 */
		$variables = [
			'input' => [
				'filePath'      => $this->filePath,
				'fileType'      => $this->fileType,
				'title'         => $this->title,
				'description'   => $this->description,
				'altText'       => $this->altText,
				'parentId'      => $this->parentId,
				'caption'       => $this->caption,
				'commentStatus' => $this->commentStatus,
				'date'          => $this->date,
				'dateGmt'       => $this->dateGmt,
				'slug'          => $this->slug,
				'status'        => $this->status,
				'authorId'      => $this->admin,
			],
		];

		wp_set_current_user( $this->author );
		$actual = graphql( compact( 'query', 'variables' ) );

		codecept_debug(
			[
				'$actual'    => $actual,
				'$variables' => $variables,
			]
		);

		$this->assertArrayHasKey( 'errors', $actual );

		// Test with permissions
		wp_set_current_user( $this->admin );

		// test with database Id
		$variables['input']['authorId'] = $this->author;

		$actual = graphql( compact( 'query', 'variables' ) );

		codecept_debug(
			[
				'$actual'    => $actual,
				'$variables' => $variables,
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( $this->author, $actual['data']['createMediaItem']['mediaItem']['author']['node']['databaseId'] );

		// test with global Id
		$variables['input']['authorId'] = \GraphQLRelay\Relay::toGlobalId( 'user', $this->author );

		$actual = $this->graphql( compact( 'query', 'variables' ) );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( $this->author, $actual['data']['createMediaItem']['mediaItem']['author']['node']['databaseId'] );
	}

	/**
	 * Set the filePath to a URL that isn't valid to test whether the mediaItem will
	 * still get created
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemCreate.php:89
	 * @return void
	 */
	public function testCreateMediaItemWithInvalidUrl(): void {
		wp_set_current_user( $this->author );
		$this->create_variables['input']['filePath'] = 'htt://vice.co.um/images/2016/09/16/bill-murray-has-a-couple-of-shifts-at-a-brooklyn-bar-this-weekend-body-image-1473999364.jpg?crop=1xw:1xh;center,center&resize=1440:*';
		$actual                                      = $this->createMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
		$this->create_variables['input']['filePath'] = $this->filePath;
	}

	/**
	 * Set the filePath to a URL that isn't valid to test whether the mediaItem will
	 * still get created
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemCreate.php:121
	 * @return void
	 */
	public function testCreateMediaItemWithNoFile(): void {
		wp_set_current_user( $this->author );
		$this->create_variables['input']['filePath'] = 'https://i-d-images.vice.com/images/2016/09/16/bill-murray-has-a-couple-of-shifts-at-a-brooklyn-bar-this-weekend-body-image-1473999364.jpg?crop=1xw:1xh;center,center&resize=1440:*';
		$actual                                      = $this->createMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
		$this->create_variables['input']['filePath'] = $this->filePath;
	}

	/**
	 * Create a post as the admin and then attach the media item
	 * it should fail at first when we try as an author but then
	 * succeed as an admin
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemCreate.php:142
	 * @return void
	 */
	public function testCreateMediaItemAttachToParentAsAuthor(): void {
		$post                                        = $this->factory()->post->create(
			[
				'post_author' => $this->admin,
				'post_status' => 'publish',
			]
		);
		$this->create_variables['input']['parentId'] = absint( $post );

		/**
		 * Test the mutation as someone who can't edit the parent post,
		 * this should fail
		 */
		wp_set_current_user( $this->author );
		$actual = $this->createMediaItemMutation();

		$this->assertArrayHasKey( 'errors', $actual );
	}

	public function testCreateMediaItemAttachToParentAsAdmin(): void {

		$post                                        = $this->factory()->post->create(
			[
				'post_author' => $this->admin,
				'post_status' => 'publish',
			]
		);
		$this->create_variables['input']['parentId'] = absint( $post );

		wp_set_current_user( $this->admin );
		// Test with databaseId
		$actual = $this->createMediaItemMutation();

		codecept_debug( $actual );

		$media_item_id      = $actual['data']['createMediaItem']['mediaItem']['id'];
		$attachment_id      = $actual['data']['createMediaItem']['mediaItem']['databaseId'];
		$attachment_url     = wp_get_attachment_url( $attachment_id );
		$attachment_details = wp_get_attachment_metadata( $attachment_id );

		$expected = [
			'createMediaItem' => [
				'mediaItem' => [
					'id'            => $media_item_id,
					'databaseId'    => $attachment_id,
					'title'         => $this->title,
					'description'   => apply_filters( 'the_content', $this->description ),
					'altText'       => $this->altText,
					'caption'       => apply_filters( 'the_content', $this->caption ),
					'commentStatus' => $this->commentStatus,
					'date'          => $this->date,
					'dateGmt'       => $this->dateGmt,
					'slug'          => $this->slug,
					'status'        => strtolower( $this->status ),
					'mimeType'      => 'image/gif',
					'parent'        => [
						'node' => [
							'id' => \GraphQLRelay\Relay::toGlobalId( 'post', $post ),
						],
					],
					'mediaType'     => 'image',
					'sourceUrl'     => $attachment_url,
					'mediaDetails'  => [
						'file'   => basename( $attachment_details['file'] ),
						'height' => $attachment_details['height'],
						'meta'   => [
							'aperture'         => 0.0,
							'credit'           => '',
							'camera'           => '',
							'caption'          => '',
							'createdTimestamp' => null,
							'copyright'        => '',
							'focalLength'      => null,
							'iso'              => 0,
							'shutterSpeed'     => null,
							'title'            => '',
							'orientation'      => '0',
						],
						'width'  => $attachment_details['width'],
						'sizes'  => [
							0 => [
								'name'      => 'thumbnail',
								'file'      => $attachment_details['sizes']['thumbnail']['file'],
								'width'     => (int) $attachment_details['sizes']['thumbnail']['width'],
								'height'    => (int) $attachment_details['sizes']['thumbnail']['height'],
								'mimeType'  => $attachment_details['sizes']['thumbnail']['mime-type'],
								'sourceUrl' => wp_get_attachment_image_src( $attachment_id, 'thumbnail' )[0],
							],
						],
					],
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );

		// Test with globalId
		$this->create_variables['input']['parentId'] = \GraphQLRelay\Relay::toGlobalId( 'post', (string) $post );

		$actual = $this->createMediaItemMutation();
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( $post, get_post( $actual['data']['createMediaItem']['mediaItem']['databaseId'] )->post_parent );

		$this->create_variables['input']['parentId'] = $this->parentId;
	}

	/**
	 * Create a post as the admin and then try to upload a mediaItem
	 * to that post as an author. It should error out since Authors can't
	 * edit other users posts.
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemCreate.php:151
	 * @return void
	 */
	public function testCreateMediaItemEditOthersPosts(): void {
		$post = $this->factory()->post->create(
			[
				'post_author' => $this->admin,
			]
		);
		wp_set_current_user( $this->author );
		$this->create_variables['input']['parentId'] = $post;
		$actual                                      = $this->createMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
		$this->create_variables['input']['parentId'] = $this->parentId;
	}

	/**
	 * Test the MediaItemMutation by setting the default values: post_status
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemMutation.php:136
	 *
	 * post_title
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemMutation.php:142
	 *
	 * post_author
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemMutation.php:148
	 *
	 * post_content
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemMutation.php:165
	 *
	 * post_mime_type
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemMutation.php:171
	 *
	 * @return void
	 */
	public function testCreateMediaItemDefaultValues(): void {
		/**
		 * Set the current user as the admin role so we
		 * can properly test the mutation
		 */
		wp_set_current_user( $this->admin );

		/**
		 * Set up the createMediaItem mutation
		 */
		$query = '
		mutation createMediaItem( $input: CreateMediaItemInput! ){
			createMediaItem(input: $input){
				mediaItem{
					id
					databaseId
					status
					title
					author {
						node {
							id
						}
					}
					description
					mimeType
					parent {
						node {
								... on Post {
									id
							}
						}
					}
					sourceUrl
					mediaDetails {
							file
							height
							meta {
								aperture
								credit
								camera
								caption
								createdTimestamp
								copyright
								focalLength
								iso
								shutterSpeed
								title
								orientation
							}
							width
							sizes {
								name
								file
								width
								height
								mimeType
								sourceUrl
							}
						}
				}
			}
		}
		';

		/**
		 * Set new input variables without changing defaults
		 */
		$variables = [
			'input' => [
				'filePath' => $this->filePath,
			],
		];

		/**
		 * Do the graphQL request using the above variables for input in the above mutation
		 */
		$actual = $this->graphql( compact( 'query', 'variables' ) );

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );

		$media_item_id      = $actual['data']['createMediaItem']['mediaItem']['id'];
		$attachment_id      = $actual['data']['createMediaItem']['mediaItem']['databaseId'];
		$attachment_data    = get_post( $attachment_id );
		$attachment_title   = $attachment_data->post_title;
		$attachment_url     = wp_get_attachment_url( $attachment_id );
		$attachment_details = wp_get_attachment_metadata( $attachment_id );

		$expected = [
			'createMediaItem' => [
				'mediaItem' => [
					'id'           => $media_item_id,
					'databaseId'   => $attachment_id,
					'status'       => strtolower( $this->status ),
					'title'        => $attachment_title,
					'description'  => '',
					'mimeType'     => 'image/gif',
					'author'       => [
						'node' => [
							'id' => \GraphQLRelay\Relay::toGlobalId( 'user', $this->admin ),
						],
					],
					'parent'       => null,
					'sourceUrl'    => $attachment_url,
					'mediaDetails' => [
						'file'   => basename( $attachment_details['file'] ),
						'height' => $attachment_details['height'],
						'meta'   => [
							'aperture'         => 0.0,
							'credit'           => '',
							'camera'           => '',
							'caption'          => '',
							'createdTimestamp' => null,
							'copyright'        => '',
							'focalLength'      => null,
							'iso'              => 0,
							'shutterSpeed'     => null,
							'title'            => '',
							'orientation'      => '0',
						],
						'width'  => $attachment_details['width'],
						'sizes'  => [
							0 => [
								'name'      => 'thumbnail',
								'file'      => $attachment_details['sizes']['thumbnail']['file'],
								'width'     => (int) $attachment_details['sizes']['thumbnail']['width'],
								'height'    => (int) $attachment_details['sizes']['thumbnail']['height'],
								'mimeType'  => $attachment_details['sizes']['thumbnail']['mime-type'],
								'sourceUrl' => wp_get_attachment_image_src( $attachment_id, 'thumbnail' )[0],
							],
						],
					],
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * This function tests the createMediaItem mutation
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemCreate.php
	 * @return void
	 */
	public function testCreateMediaItemMutation(): void {

		/**
		 * Set the current user as the admin role so we
		 * can properly test the mutation
		 */
		wp_set_current_user( $this->admin );

		/**
		 * Create the createMediaItem
		 */
		$actual = $this->createMediaItemMutation();

		codecept_debug( $actual );

		$media_item_id      = $actual['data']['createMediaItem']['mediaItem']['id'];
		$attachment_id      = $actual['data']['createMediaItem']['mediaItem']['databaseId'];
		$attachment_url     = wp_get_attachment_url( $attachment_id );
		$attachment_details = wp_get_attachment_metadata( $attachment_id );

		$expected = [
			'createMediaItem' => [
				'mediaItem' => [
					'id'            => $media_item_id,
					'databaseId'    => $attachment_id,
					'title'         => $this->title,
					'description'   => apply_filters( 'the_content', $this->description ),
					'altText'       => $this->altText,
					'caption'       => apply_filters( 'the_content', $this->caption ),
					'commentStatus' => $this->commentStatus,
					'date'          => $this->date,
					'dateGmt'       => $this->dateGmt,
					'slug'          => $this->slug,
					'status'        => strtolower( $this->status ),
					'mimeType'      => 'image/gif',
					'parent'        => null,
					'mediaType'     => 'image',
					'sourceUrl'     => $attachment_url,
					'mediaDetails'  => [
						'file'   => basename( $attachment_details['file'] ),
						'height' => $attachment_details['height'],
						'meta'   => [
							'aperture'         => 0.0,
							'credit'           => '',
							'camera'           => '',
							'caption'          => '',
							'createdTimestamp' => null,
							'copyright'        => '',
							'focalLength'      => null,
							'iso'              => 0,
							'shutterSpeed'     => null,
							'title'            => '',
							'orientation'      => '0',
						],
						'width'  => $attachment_details['width'],
						'sizes'  => [
							0 => [
								'name'      => 'thumbnail',
								'file'      => $attachment_details['sizes']['thumbnail']['file'],
								'width'     => (int) $attachment_details['sizes']['thumbnail']['width'],
								'height'    => (int) $attachment_details['sizes']['thumbnail']['height'],
								'mimeType'  => $attachment_details['sizes']['thumbnail']['mime-type'],
								'sourceUrl' => wp_get_attachment_image_src( $attachment_id, 'thumbnail' )[0],
							],
						],
					],
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * This function tests the updateMediaItem mutation
	 * and is reused throughout the updateMediaItem tests
	 *
	 * @return array $actual
	 */
	public function updateMediaItemMutation() {

		/**
		 * Prepare the updateMediaItem mutation
		 */
		$query = '
		mutation updateMediaItem( $input: UpdateMediaItemInput! ){
			updateMediaItem (input: $input){
				mediaItem {
					id
					databaseId
					date
					dateGmt
					slug
					status
					title
					commentStatus
					altText
					caption
					description
					mimeType
					author {
						node {
							databaseId
						}
					}
				}
			}
		}
		';

		return $this->graphql(
			[
				'query'     => $query,
				'variables' => $this->update_variables,
			]
		);
	}

	/**
	 * Execute the request with a fake mediaItem id. An error
	 * should occur because we didn't pass the id of the mediaItem we
	 * wanted to update.
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemUpdate.php:57
	 * @return void
	 */
	public function testUpdateMediaItemInvalidId(): void {
		$this->update_variables['input']['id'] = \GraphQLRelay\Relay::toGlobalId( 'post', 123456 );
		$actual                                = $this->updateMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
		$this->update_variables['input']['id'] = $this->media_item_id;
	}

	/**
	 * Test whether the mediaItem we're updating is actually a mediaItem
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemUpdate.php:67
	 * @return void
	 */
	public function testUpdateMediaItemUpdatePost(): void {
		$test_post                             = $this->factory()->post->create();
		$this->update_variables['input']['id'] = \GraphQLRelay\Relay::toGlobalId( 'post', $test_post );
		$actual                                = $this->updateMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
		$this->update_variables['input']['id'] = $this->media_item_id;
	}

	/**
	 * Set the current user to a subscriber (someone who can't create posts)
	 * and test whether they can create posts
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemUpdate.php:74
	 * @return void
	 */
	public function testUpdateMediaItemAsSubscriber(): void {
		wp_set_current_user( $this->subscriber );
		$actual = $this->updateMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
	}

	/**
	 * Create a post as the admin and then try to upload a mediaItem
	 * to that post as an author. It should error out since Authors can't
	 * edit other users posts.
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemUpdate.php:91
	 * @return void
	 */
	public function testUpdateMediaItemEditOthersPosts(): void {
		$post = $this->factory()->post->create(
			[
				'post_author' => $this->admin,
			]
		);
		wp_set_current_user( $this->author );
		$this->update_variables['input']['parentId'] = $post;
		$actual                                      = $this->updateMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
		$this->update_variables['input']['parentId'] = $this->parentId;
	}

	/**
	 * Create a post as the admin and then try to upload a mediaItem
	 * to that post as an author. It should error out since Authors can't
	 * edit other users posts.
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemUpdate.php:91
	 * @return void
	 */
	public function testUpdateMediaItemAddOtherAuthorsAsAuthor(): void {
		wp_set_current_user( $this->author );
		$this->update_variables['input']['authorId'] = $this->admin;
		$actual                                      = $this->updateMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
		$this->update_variables['input']['authorId'] = false;
	}

	/**
	 * Create a post as the admin and then try to upload a mediaItem
	 * to that post as an admin. It should be created.
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemUpdate.php:91
	 * @return void
	 */
	public function testUpdateMediaItemAddOtherAuthorsAsAdmin(): void {
		wp_set_current_user( $this->admin );

		// Test as databaseId
		$this->update_variables['input']['authorId'] = $this->author;
		$actual                                      = $this->updateMediaItemMutation();

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( $this->author, $actual['data']['updateMediaItem']['mediaItem']['author']['node']['databaseId'] );

		// Test as global Id
		$this->update_variables['input']['authorId'] = \GraphQLRelay\Relay::toGlobalId( 'user', $this->author );
		$actual                                      = $this->updateMediaItemMutation();

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( $this->author, $actual['data']['updateMediaItem']['mediaItem']['author']['node']['databaseId'] );
	}

	/**
	 * This function tests the updateMediaItem mutation
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemUpdate.php
	 * @return void
	 */
	public function testUpdateMediaItemMutation(): void {

		/**
		 * Set the current user as the admin role so we
		 * successfully run the mutation
		 */
		wp_set_current_user( $this->admin );

		$actual = $this->updateMediaItemMutation();

		/**
		 * Define the expected output.
		 */
		$expected = [
			'updateMediaItem' => [
				'mediaItem' => [
					'id'            => $this->media_item_id,
					'title'         => $this->updated_title,
					'description'   => apply_filters( 'the_content', $this->updated_description ),
					'databaseId'    => $this->attachment_id,
					'altText'       => $this->updated_altText,
					'caption'       => apply_filters( 'the_content', $this->updated_caption ),
					'commentStatus' => $this->updated_commentStatus,
					'date'          => $this->updated_date,
					'dateGmt'       => $this->updated_dateGmt,
					'slug'          => $this->updated_slug,
					'status'        => strtolower( $this->updated_status ),
					'mimeType'      => 'image/gif',
					'author'        => [
						'node' => [
							'databaseId' => $this->admin,
						],
					],
				],
			],
		];

		get_post( $this->attachment_id );

		/**
		 * Compare the actual output vs the expected output
		 */
		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * This function tests the deleteMediaItem mutation
	 * and is reused throughout the deleteMediaItem tests
	 *
	 * @return array $actual
	 */
	public function deleteMediaItemMutation() {

		/**
		 * Prepare the deleteMediaItem mutation
		 */
		$mutation = '
		mutation deleteMediaItem( $input: DeleteMediaItemInput! ){
			deleteMediaItem(input: $input) {
				deletedId
				mediaItem{
					id
					databaseId
				}
			}
		}
		';

		return $this->graphql(
			[
				'query'     => $mutation,
				'variables' => $this->delete_variables,
			]
		);
	}

	/**
	 * Builds one of every target shape the oracle in GHSA-r7m4-3v6c-3435 could distinguish: an ID
	 * that holds nothing, posts and pages in public and non-public statuses, and a real attachment.
	 *
	 * @return array<string,int> Label mapped to the database ID to send.
	 */
	public function mediaItemOracleTargets() {
		$targets = [ 'nonexistent' => 99999999 ];

		foreach (
			[
				'published post' => [ 'post', 'publish' ],
				'draft post'     => [ 'post', 'draft' ],
				'private post'   => [ 'post', 'private' ],
				'pending post'   => [ 'post', 'pending' ],
				'trashed post'   => [ 'post', 'trash' ],
				'published page' => [ 'page', 'publish' ],
			] as $label => $args
		) {
			list( $post_type, $post_status ) = $args;

			$targets[ $label ] = $this->factory()->post->create(
				[
					'post_author' => $this->admin,
					'post_type'   => $post_type,
					'post_status' => $post_status,
					'post_title'  => 'Oracle target: ' . $label,
				]
			);
		}

		$targets['attachment'] = $this->attachment_id;

		return $targets;
	}

	/**
	 * An anonymous caller must not be able to tell these targets apart. Every distinct error
	 * message is a state in a post existence oracle, and the connections deliberately hide the
	 * non-public ones. @see GHSA-r7m4-3v6c-3435
	 */
	public function testDeleteMediaItemDoesNotDiscloseWhichIdsExist(): void {
		$targets = $this->mediaItemOracleTargets();

		wp_set_current_user( 0 );

		$messages = [];

		foreach ( $targets as $label => $target_id ) {
			$this->delete_variables['input']['id'] = $target_id;

			$actual = $this->deleteMediaItemMutation();

			$this->assertArrayHasKey( 'errors', $actual, sprintf( 'An anonymous caller must not delete the %s.', $label ) );
			$messages[ $label ] = $actual['errors'][0]['message'];
		}

		$this->delete_variables['input']['id'] = $this->media_item_id;

		$this->assertCount(
			1,
			array_unique( $messages ),
			'An anonymous caller must get the same response for every target: ' . wp_json_encode( $messages )
		);
	}

	/**
	 * @see GHSA-r7m4-3v6c-3435
	 */
	public function testUpdateMediaItemDoesNotDiscloseWhichIdsExist(): void {
		$targets = $this->mediaItemOracleTargets();

		wp_set_current_user( 0 );

		$messages = [];

		foreach ( $targets as $label => $target_id ) {
			$this->update_variables['input']['id'] = $target_id;

			$actual = $this->updateMediaItemMutation();

			$this->assertArrayHasKey( 'errors', $actual, sprintf( 'An anonymous caller must not update the %s.', $label ) );
			$messages[ $label ] = $actual['errors'][0]['message'];
		}

		$this->update_variables['input']['id'] = $this->media_item_id;

		$this->assertCount(
			1,
			array_unique( $messages ),
			'An anonymous caller must get the same response for every target: ' . wp_json_encode( $messages )
		);
	}

	/**
	 * A caller who can edit posts but cannot read someone else's unpublished content must not be
	 * able to use the shape of the error to find it. @see GHSA-r7m4-3v6c-3435
	 */
	public function testDeleteMediaItemDoesNotDiscloseOthersContentToContributors(): void {
		$contributor = $this->factory()->user->create( [ 'role' => 'contributor' ] );
		$targets     = $this->mediaItemOracleTargets();

		// The attachment belongs to someone else, so its own error is a capability answer.
		unset( $targets['attachment'] );

		wp_set_current_user( $contributor );
		$this->assertTrue( current_user_can( 'delete_posts' ), 'A contributor must hold delete_posts for this test to be meaningful.' );

		$messages = [];

		foreach ( $targets as $label => $target_id ) {
			$this->delete_variables['input']['id'] = $target_id;

			$actual = $this->deleteMediaItemMutation();

			$this->assertArrayHasKey( 'errors', $actual, sprintf( 'A contributor must not delete the %s.', $label ) );
			$messages[ $label ] = $actual['errors'][0]['message'];
		}

		$this->delete_variables['input']['id'] = $this->media_item_id;

		$this->assertCount(
			1,
			array_unique( $messages ),
			'A contributor must get the same response for a nonexistent ID and for content they cannot read: ' . wp_json_encode( $messages )
		);
	}

	/**
	 * `updateMediaItem` carries the same residual `deleteMediaItem` does. A contributor
	 * holds edit_posts, so the blanket capability check lets them through to the lookup,
	 * where the answer for an ID that holds nothing and the answer for an ID holding
	 * someone else's unpublished content have to stay identical.
	 *
	 * @see GHSA-r7m4-3v6c-3435
	 */
	public function testUpdateMediaItemDoesNotDiscloseOthersContentToContributors(): void {
		$contributor = $this->factory()->user->create( [ 'role' => 'contributor' ] );
		$targets     = $this->mediaItemOracleTargets();

		// The attachment belongs to someone else, so its own error is a capability answer.
		unset( $targets['attachment'] );

		wp_set_current_user( $contributor );
		$this->assertTrue( current_user_can( 'edit_posts' ), 'A contributor must hold edit_posts for this test to be meaningful.' );

		$messages = [];

		foreach ( $targets as $label => $target_id ) {
			$this->update_variables['input']['id'] = $target_id;

			$actual = $this->updateMediaItemMutation();

			$this->assertArrayHasKey( 'errors', $actual, sprintf( 'A contributor must not update the %s.', $label ) );
			$messages[ $label ] = $actual['errors'][0]['message'];
		}

		$this->update_variables['input']['id'] = $this->media_item_id;

		$this->assertCount(
			1,
			array_unique( $messages ),
			'A contributor must get the same response for a nonexistent ID and for content they cannot read: ' . wp_json_encode( $messages )
		);
	}

	/**
	 * Regression guard: an administrator can still delete a mediaItem.
	 */
	public function testDeleteMediaItemStillWorksForAdmin(): void {
		wp_set_current_user( $this->admin );

		$this->delete_variables['input']['id'] = $this->media_item_id;

		$actual = $this->deleteMediaItemMutation();

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( $this->media_item_id, $actual['data']['deleteMediaItem']['deletedId'] );
	}

	/**
	 * Set the mediaItem id to a fake id and the mutation should fail
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemDelete.php:79
	 * @return void
	 */
	public function testDeleteMediaItemInvalidId(): void {
		$this->delete_variables['input']['id'] = 12345;
		$actual                                = $this->deleteMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
		$this->delete_variables['input']['id'] = $this->media_item_id;
	}

	/**
	 * Set the current user as the subscriber role and
	 * the deletion should fail because we're a subscriber.
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/MediaItemDelete.php:86
	 * @return void
	 */
	public function testDeleteMediaItemAsSubscriber(): void {
		wp_set_current_user( $this->subscriber );
		$actual = $this->deleteMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );
	}

	/**
	 * Set the force delete input to false and the
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemDelete.php:92
	 * @return array $actual
	 */
	public function testDeleteMediaItemAlreadyInTrash(): void {

		$deleted_media_item = $this->factory()->attachment->create( [ 'post_status' => 'trash' ] );
		$post               = get_post( $deleted_media_item );

		/**
		 * Prepare the deleteMediaItem mutation
		 */
		$mutation = '
		mutation deleteMediaItem( $input: DeleteMediaItemInput! ){
			deleteMediaItem(input: $input) {
				deletedId
				mediaItem {
					id
					databaseId
				}
			}
		}
		';

		/**
		 * Set the deleteMediaItem input variables
		 */
		$delete_trash_variables = [
			'input' => [
				'id'          => \GraphQLRelay\Relay::toGlobalId( 'post', $deleted_media_item ),
				'forceDelete' => false,
			],
		];

		wp_set_current_user( $this->admin );
		$actual = do_graphql_request( $mutation, 'deleteMediaItem', $delete_trash_variables );

		$this->assertArrayHasKey( 'errors', $actual );
	}

	/**
	 * Set the force delete input to false and the
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemDelete.php:92
	 * @return array $actual
	 */
	public function testForceDeleteMediaItemAlreadyInTrash(): void {

		$deleted_media_item = $this->factory()->attachment->create( [ 'post_status' => 'trash' ] );

		/**
		 * Prepare the deleteMediaItem mutation
		 */
		$mutation = '
		mutation deleteMediaItem( $input: DeleteMediaItemInput! ){
			deleteMediaItem(input: $input) {
				deletedId
				mediaItem {
					id
					databaseId
				}
			}
		}
		';

		/**
		 * Set the deleteMediaItem input variables
		 */
		$delete_trash_variables = [
			'input' => [
				'id'          => \GraphQLRelay\Relay::toGlobalId( 'post', $deleted_media_item ),
				'forceDelete' => false,
			],
		];

		wp_set_current_user( $this->admin );

		$delete_trash_variables['input']['forceDelete'] = true;
		$actual              = do_graphql_request( $mutation, 'deleteMediaItem', $delete_trash_variables );
		$actual_deleted_item = $actual['data']['deleteMediaItem'];
		$this->assertArrayHasKey( 'deletedId', $actual_deleted_item );
	}

	/**
	 * This function tests the deleteMediaItem mutation by trying to delete a post
	 * instead of an attachment
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemDelete.php:103
	 * @return void
	 */
	public function testDeleteMediaItemAsPost(): void {

		/**
		 * Set the user to an admin
		 */
		wp_set_current_user( $this->admin );

		/**
		 * Create a post that we can try to delete with the deleteMediaItem mutaton
		 */
		$args = [
			'post_type'    => 'post',
			'post_status'  => 'publish',
			'post_title'   => 'Original Title for MediaItemMutationsTest',
			'post_content' => 'Original Content',
		];

		/**
		 * Create a page to test against and set the post id in the mutation variables
		 */
		$post_to_delete                        = $this->factory->post->create( $args );
		$this->delete_variables['input']['id'] = \GraphQLRelay\Relay::toGlobalId( 'post', $post_to_delete );

		/**
		 * Define the expected output
		 */
		$actual = $this->deleteMediaItemMutation();

		/*
		 * Compare it to the actual output and reset the id delete variable
		 */
		$this->assertArrayHasKey( 'errors', $actual );
		$this->delete_variables['input']['id'] = $this->media_item_id;
	}

	/**
	 * This function tests the deleteMediaItem mutation
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/MediaItem/Mutation/MediaItemDelete.php
	 * @return void
	 */
	public function testDeleteMediaItemMutation(): void {

		/**
		 * Set the user to an admin and try again
		 */
		wp_set_current_user( $this->admin );
		$actual = $this->deleteMediaItemMutation();

		/**
		 * Define the expected output.
		 */
		$expected = [
			'deleteMediaItem' => [
				'deletedId' => $this->media_item_id,
				'mediaItem' => [
					'id'         => $this->media_item_id,
					'databaseId' => $this->attachment_id,
				],
			],
		];

		/**
		 * Compare the actual output vs the expected output
		 */
		$this->assertEquals( $expected, $actual['data'] );

		/**
		 * Try to delete again but we should have errors, because there's nothing to be deleted
		 */
		$actual = $this->deleteMediaItemMutation();
		$this->assertArrayHasKey( 'errors', $actual );

		// test global Id
		$deleted_media_item                    = $this->factory()->attachment->create();
		$this->delete_variables['input']['id'] = \GraphQLRelay\Relay::toGlobalId( 'post', $deleted_media_item );

		$actual = $this->deleteMediaItemMutation();
		$this->assertArrayNotHasKey( 'error', $actual );
		$this->assertEquals( $deleted_media_item, $actual['data']['deleteMediaItem']['mediaItem']['databaseId'] );

		$this->delete_variables['input']['id'] = $this->media_item_id;
	}

	public function testUpdateMediaItemOwnedByUserUpdatingIt(): void {

		$media_item_1 = $this->factory()->attachment->create(
			[
				'post_mime_type' => 'image/gif',
				'post_author'    => $this->author,
			]
		);

		wp_set_current_user( $this->author );

		$this->update_variables = [
			'input' => [
				'id'    => \GraphQLRelay\Relay::toGlobalId( 'post', $media_item_1 ),
				'title' => 'Test update title...',
			],
		];

		$actual = $this->updateMediaItemMutation();

		$this->assertArrayNotHasKey( 'errors', $actual );
	}

	/**
	 * An update only changes the fields it was given. Omitting the description or the status
	 * must not reset them, or changing a title erases the description and exposes a private
	 * mediaItem.
	 */
	public function testUpdateMediaItemKeepsFieldsOmittedFromTheInput(): void {
		$media_item_id = $this->factory()->attachment->create(
			[
				'post_mime_type' => 'image/gif',
				'post_author'    => $this->admin,
				'post_status'    => 'private',
				'post_content'   => 'The original description',
				'post_excerpt'   => 'The original caption',
			]
		);
		update_post_meta( $media_item_id, '_wp_attachment_image_alt', 'The original alt text' );

		wp_set_current_user( $this->admin );

		$this->update_variables = [
			'input' => [
				'id'    => \GraphQLRelay\Relay::toGlobalId( 'post', $media_item_id ),
				'title' => 'Only the title changes',
			],
		];

		$actual = $this->updateMediaItemMutation();

		$this->assertArrayNotHasKey( 'errors', $actual );

		$media_item = get_post( $media_item_id );

		$this->assertSame( 'Only the title changes', $media_item->post_title );
		$this->assertSame( 'The original description', $media_item->post_content );
		$this->assertSame( 'The original caption', $media_item->post_excerpt );
		$this->assertSame( 'private', $media_item->post_status );
		$this->assertSame( 'The original alt text', get_post_meta( $media_item_id, '_wp_attachment_image_alt', true ) );
	}

	/**
	 * An explicit null is the same as omitting the field, so it leaves the stored value alone.
	 */
	public function testUpdateMediaItemTreatsNullAsOmitted(): void {
		$media_item_id = $this->factory()->attachment->create(
			[
				'post_mime_type' => 'image/gif',
				'post_author'    => $this->admin,
				'post_content'   => 'The original description',
				'post_excerpt'   => 'The original caption',
			]
		);
		update_post_meta( $media_item_id, '_wp_attachment_image_alt', 'The original alt text' );

		wp_set_current_user( $this->admin );

		$this->update_variables = [
			'input' => [
				'id'          => \GraphQLRelay\Relay::toGlobalId( 'post', $media_item_id ),
				'description' => null,
				'caption'     => null,
				'altText'     => null,
			],
		];

		$actual = $this->updateMediaItemMutation();

		$this->assertArrayNotHasKey( 'errors', $actual );

		$media_item = get_post( $media_item_id );

		$this->assertSame( 'The original description', $media_item->post_content );
		$this->assertSame( 'The original caption', $media_item->post_excerpt );
		$this->assertSame( 'The original alt text', get_post_meta( $media_item_id, '_wp_attachment_image_alt', true ) );
	}

	/**
	 * An empty string is an explicit request to clear the field.
	 */
	public function testUpdateMediaItemClearsFieldsGivenAnEmptyString(): void {
		$media_item_id = $this->factory()->attachment->create(
			[
				'post_mime_type' => 'image/gif',
				'post_author'    => $this->admin,
				'post_content'   => 'The original description',
				'post_excerpt'   => 'The original caption',
			]
		);
		update_post_meta( $media_item_id, '_wp_attachment_image_alt', 'The original alt text' );

		wp_set_current_user( $this->admin );

		$this->update_variables = [
			'input' => [
				'id'          => \GraphQLRelay\Relay::toGlobalId( 'post', $media_item_id ),
				'description' => '',
				'caption'     => '',
				'altText'     => '',
			],
		];

		$actual = $this->updateMediaItemMutation();

		$this->assertArrayNotHasKey( 'errors', $actual );

		$media_item = get_post( $media_item_id );

		$this->assertSame( '', $media_item->post_content );
		$this->assertSame( '', $media_item->post_excerpt );
		$this->assertSame( '', get_post_meta( $media_item_id, '_wp_attachment_image_alt', true ) );
	}

	/**
	 * @throws \Exception
	 */
	public function testCannotInputPharAsFilePath(): void {

		$query = '
		mutation CreateMediaItem( $input: CreateMediaItemInput! ) {
			createMediaItem(input: $input) {
				mediaItem {
					link
					sourceUrl
					uri
				}
			}
		}
		';

		$variables = [
			'input' => [
				'filePath' => 'php://filter/resource=phar://phar.jpeg',
			],
		];

		// set the user as admin, as they have privileges to create media items
		wp_set_current_user( $this->admin );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => $variables,
			]
		);

		codecept_debug( $actual );

		$expected = [
			$this->expectedErrorPath( 'createMediaItem' ),
			$this->expectedErrorMessage( 'Invalid filePath', self::MESSAGE_STARTS_WITH ),
			$this->expectedField( 'createMediaItem', self::IS_NULL ),
		];

		$this->assertQueryError( $actual, $expected );
	}

	public function testCannotInputLocalhostAsFilePath(): void {

		$query = '
		mutation CreateMediaItem( $input: CreateMediaItemInput! ) {
			createMediaItem(input: $input) {
				mediaItem {
					link
					sourceUrl
					uri
				}
			}
		}
		';

		$variables = [
			'input' => [
				'filePath' => 'http://127.0.0.1:8000/?t=img.png',
			],
		];

		// set the user as admin, as they have privileges to create media items
		wp_set_current_user( $this->admin );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => $variables,
			]
		);

		codecept_debug( $actual );

		$expected = [
			$this->expectedErrorPath( 'createMediaItem' ),
			$this->expectedErrorMessage( 'Invalid filePath', self::MESSAGE_STARTS_WITH ),
			$this->expectedField( 'createMediaItem', self::IS_NULL ),
		];

		$this->assertQueryError( $actual, $expected );
	}

	/**
	 * Asserts that a filePath using the file:// protocol is rejected and no
	 * media item is created. Regression test for the local file inclusion
	 * vector previously enabled by including 'file' in the default
	 * $allowed_protocols list.
	 */
	public function testFileProtocolIsRejected(): void {
		wp_set_current_user( $this->admin );

		$result = graphql(
			[
				'query'     => 'mutation($i:CreateMediaItemInput!){createMediaItem(input:$i){mediaItem{sourceUrl}}}',
				'variables' => [
					'i' => [
						'filePath' => 'file:///etc/hostname#.jpg',
						'title'    => 'LFI',
						'fileType' => 'IMAGE_JPG',
					],
				],
			]
		);

		$this->assertNotEmpty( $result['errors'] ?? [] );
		$this->assertStringNotContainsString( 'wp-content/uploads', wp_json_encode( $result ) );
	}

	/**
	 * Shared assertion for SSRF regression tests. Sends the createMediaItem
	 * mutation as an admin with the given filePath and asserts:
	 *   1. The mutation returns errors.
	 *   2. No media item was created.
	 *   3. The URL never reached the pre_http_request layer — proving
	 *      wp_http_validate_url() or the plugin's own validation rejected
	 *      the URL before any HTTP attempt was made.
	 *
	 * @param string $url   The filePath to submit.
	 * @param string $label Short label for failure messages.
	 */
	protected function assertSsrfTargetRejected( $url, $label ) {
		wp_set_current_user( $this->admin );
		$this->create_variables['input']['filePath'] = $url;

		$actual = $this->createMediaItemMutation();

		$this->assertArrayHasKey( 'errors', $actual, "$label should produce errors" );
		$this->assertNull(
			$actual['data']['createMediaItem']['mediaItem'] ?? null,
			"$label should not create a media item"
		);

		$host = wp_parse_url( $url, PHP_URL_HOST );
		$this->assertStringNotContainsString(
			(string) $host,
			implode( "\n", $this->intercepted_urls ),
			"$label ({$url}) reached the HTTP layer; validation should reject it earlier"
		);
	}

	/**
	 * AWS/GCP/Azure cloud instance metadata is exposed at 169.254.169.254
	 * (RFC 3927 link-local). An authenticated upload_files user must not be
	 * able to coerce the server into requesting it.
	 */
	public function testCannotInputCloudMetadataIp(): void {
		$this->assertSsrfTargetRejected(
			'http://169.254.169.254/latest/meta-data/instance-id.jpg',
			'Cloud metadata IP (169.254.169.254)'
		);
	}

	/**
	 * RFC1918 10.0.0.0/8 — private network. Must not be reachable from
	 * the createMediaItem mutation.
	 */
	public function testCannotInputPrivateIpv4Class10(): void {
		$this->assertSsrfTargetRejected(
			'http://10.0.0.1/test.jpg',
			'RFC1918 10/8 private range'
		);
	}

	/**
	 * RFC1918 172.16.0.0/12 — private network.
	 */
	public function testCannotInputPrivateIpv4Class172(): void {
		$this->assertSsrfTargetRejected(
			'http://172.16.0.1/test.jpg',
			'RFC1918 172.16/12 private range'
		);
	}

	/**
	 * RFC1918 192.168.0.0/16 — private network.
	 */
	public function testCannotInputPrivateIpv4Class192(): void {
		$this->assertSsrfTargetRejected(
			'http://192.168.1.1/test.jpg',
			'RFC1918 192.168/16 private range'
		);
	}

	/**
	 * IPv6 loopback [::1] must be rejected.
	 */
	public function testCannotInputIpv6Loopback(): void {
		$this->assertSsrfTargetRejected(
			'http://[::1]/test.jpg',
			'IPv6 loopback [::1]'
		);
	}

	/**
	 * IPv6 link-local [fe80::*] must be rejected.
	 */
	public function testCannotInputIpv6LinkLocal(): void {
		$this->assertSsrfTargetRejected(
			'http://[fe80::1]/test.jpg',
			'IPv6 link-local [fe80::1]'
		);
	}

	/**
	 * Regression for GHSA-3j5r-mp5g-4wrw through the guard itself, driven by URL rather
	 * than by reflection on is_public_ip(). The advisory is about IPv6 notations that
	 * carry an IPv4 address: the host text does not look internal, so a check that reads
	 * the string lets an internal address through.
	 *
	 * The redirect guard is the surface where these forms are reachable. A bracketed IPv6
	 * literal cannot get this far through `filePath`: WordPress's own wp_http_validate_url()
	 * matches the host against `/^[a-zA-Z0-9-.]+$/`, which no bracketed IPv6 literal can
	 * satisfy, so it refuses all of them structurally before the mutation's guard runs. A
	 * public IPv6 address is refused the same way. That is also why testCannotInputIpv6Loopback() and
	 * testCannotInputIpv6LinkLocal() pass: they pin the user-facing outcome, not this
	 * logic. A redirect is checked by reject_unsafe_redirect() instead, so a public host
	 * that answers with a redirect to an internal IPv6 address lands here, with no network
	 * and no DNS involved.
	 *
	 * The dotted-quad row is the one that needs watching: PHP's own
	 * FILTER_FLAG_NO_PRIV_RANGE check skips the IPv6 ranges entirely when an address ends
	 * in a dotted quad, up to PHP 8.2. There it is the explicit prefix list that rejects
	 * it, and filter_var() from 8.3 on, so this has to hold across the whole supported
	 * matrix.
	 *
	 * @dataProvider dataIpv6FormsCarryingAnInternalAddress
	 *
	 * @param string $url   The redirect target to check.
	 * @param string $label What the address is, for the failure message.
	 */
	public function testRedirectToAnIpv6FormCarryingAnInternalAddressIsBlocked( string $url, string $label ): void {
		if ( ! class_exists( \WpOrg\Requests\Exception::class ) ) {
			$this->markTestSkipped( 'Redirect-chain guard requires Requests 2.x (WP 6.2+).' );
		}

		$threw = false;

		try {
			\WPGraphQL\Mutation\MediaItemCreate::reject_unsafe_redirect( $url );
		} catch ( \Throwable $e ) {
			$threw = true;
		}

		$this->assertTrue( $threw, sprintf( 'A redirect to %s must be blocked', $label ) );
	}

	/**
	 * @return array<string,array{0:string,1:string}>
	 */
	public function dataIpv6FormsCarryingAnInternalAddress(): array {
		return [
			'IPv4-mapped cloud metadata'     => [ 'http://[::ffff:169.254.169.254]/latest/meta-data/', 'IPv4-mapped (::ffff:169.254.169.254)' ],
			'IPv4-mapped loopback'           => [ 'http://[::ffff:127.0.0.1]/x.jpg', 'IPv4-mapped (::ffff:127.0.0.1)' ],
			'IPv4-compatible cloud metadata' => [ 'http://[::169.254.169.254]/latest/meta-data/', 'IPv4-compatible (::169.254.169.254)' ],
			'NAT64 cloud metadata'           => [ 'http://[64:ff9b::169.254.169.254]/latest/meta-data/', 'NAT64 (64:ff9b::169.254.169.254)' ],
			'NAT64 local-use prefix'         => [ 'http://[64:ff9b:1::1]/x.jpg', 'RFC 8215 local-use NAT64 (64:ff9b:1::1)' ],
			'6to4 cloud metadata'            => [ 'http://[2002:a9fe:a9fe::]/latest/meta-data/', '6to4 (2002:a9fe:a9fe:: carries 169.254.169.254)' ],
			'unique local address'           => [ 'http://[fd00::1]/x.jpg', 'Unique local address (fd00::1)' ],
			'unique local, dotted-quad tail' => [ 'http://[fd00::0.0.0.1]/x.jpg', 'Unique local written with a dotted-quad tail (fd00::0.0.0.1)' ],
		];
	}

	/**
	 * Regression for GHSA-p8rh-c2gc-j42m. The cloud-metadata address
	 * 169.254.169.254 can be written as its 32-bit decimal integer
	 * (2852039166); the host text does not begin with "169.254." but the
	 * resolver still maps it to the link-local address. A guard that inspects
	 * the host string instead of the resolved address lets this through. The
	 * URL must be rejected before any HTTP request is attempted.
	 */
	public function testCannotInputDecimalEncodedLinkLocalIp(): void {
		$this->assertSsrfTargetRejected(
			'http://2852039166/latest/meta-data/instance-id.jpg',
			'Decimal-encoded link-local (2852039166 = 169.254.169.254)'
		);
	}

	/**
	 * Regression for GHSA-p8rh-c2gc-j42m. Same bypass as the decimal form,
	 * using dotted-octal octets (0251.0376.0251.0376 = 169.254.169.254). The
	 * resolver normalizes it to the link-local address, so it must be rejected
	 * before any HTTP request is attempted.
	 */
	public function testCannotInputOctalEncodedLinkLocalIp(): void {
		$this->assertSsrfTargetRejected(
			'http://0251.0376.0251.0376/latest/meta-data/instance-id.jpg',
			'Octal-encoded link-local (0251.0376.0251.0376 = 169.254.169.254)'
		);
	}

	/**
	 * Hardening for GHSA-p8rh-c2gc-j42m. FILTER_FLAG_NO_RES_RANGE treats
	 * CGNAT space (100.64.0.0/10, RFC 6598) as publicly routable, but it is
	 * used for internal networks such as EKS pod IPs and some metadata
	 * proxies. The guard's explicit denylist must reject it before any HTTP
	 * request is attempted.
	 */
	public function testCannotInputCarrierGradeNatIp(): void {
		$this->assertSsrfTargetRejected(
			'http://100.64.0.1/test.jpg',
			'Carrier-grade NAT (100.64.0.0/10)'
		);
	}

	/**
	 * Hardening for GHSA-p8rh-c2gc-j42m. 192.0.0.0/24 (IETF protocol
	 * assignments) is not publicly routable but passes FILTER_FLAG_NO_RES_RANGE.
	 * The guard's explicit denylist must reject it.
	 */
	public function testCannotInputIetfProtocolAssignmentIp(): void {
		$this->assertSsrfTargetRejected(
			'http://192.0.0.1/test.jpg',
			'IETF protocol assignments (192.0.0.0/24)'
		);
	}

	/**
	 * Hardening for GHSA-p8rh-c2gc-j42m. 198.18.0.0/15 (benchmarking, RFC
	 * 2544) is not publicly routable but passes FILTER_FLAG_NO_RES_RANGE. The
	 * guard's explicit denylist must reject it.
	 */
	public function testCannotInputBenchmarkingIp(): void {
		$this->assertSsrfTargetRejected(
			'http://198.18.0.1/test.jpg',
			'Benchmarking range (198.18.0.0/15)'
		);
	}

	/**
	 * Hardening for GHSA-p8rh-c2gc-j42m. download_url() follows redirects, so a
	 * public filePath can 302 to an internal address. The before_redirect guard
	 * must reject a redirect whose target resolves to a non-public address,
	 * including the numeric-encoded forms the initial-URL guard also covers.
	 */
	public function testRejectUnsafeRedirectBlocksInternalTargets(): void {
		if ( ! class_exists( \WpOrg\Requests\Exception::class ) ) {
			$this->markTestSkipped( 'Redirect-chain guard requires Requests 2.x (WP 6.2+).' );
		}

		$blocked = [
			'http://169.254.169.254/latest/meta-data/', // cloud metadata (literal)
			'http://2852039166/latest/meta-data/',       // decimal-encoded 169.254.169.254
			'http://10.0.0.1/x.jpg',                      // RFC1918 private
			'http://127.0.0.1/x.jpg',                     // loopback
		];

		foreach ( $blocked as $url ) {
			$threw = false;
			try {
				\WPGraphQL\Mutation\MediaItemCreate::reject_unsafe_redirect( $url );
			} catch ( \Throwable $e ) {
				$threw = true;
			}
			$this->assertTrue( $threw, "Redirect to {$url} should be blocked" );
		}
	}

	/**
	 * The before_redirect guard must not interfere with a redirect to a public
	 * host, and must ignore a non-string location.
	 */
	public function testRejectUnsafeRedirectAllowsPublicTargets(): void {
		// $this->filePath is a public raw.githubusercontent.com URL.
		$this->assertNull( \WPGraphQL\Mutation\MediaItemCreate::reject_unsafe_redirect( $this->filePath ) );
		$this->assertNull( \WPGraphQL\Mutation\MediaItemCreate::reject_unsafe_redirect( null ) );
	}

	/**
	 * Locks the exact Requests action name the guard is registered on. WP_Http
	 * dispatches the Requests before_redirect hook as this WordPress action, so
	 * firing it with an internal target must reach the guard and abort. A typo
	 * in the hook name would silently disable the protection while the direct
	 * unit tests still passed.
	 */
	public function testBeforeRedirectActionInvokesGuard(): void {
		if ( ! class_exists( \WpOrg\Requests\Exception::class ) ) {
			$this->markTestSkipped( 'Redirect-chain guard requires Requests 2.x (WP 6.2+).' );
		}

		$callback = [ \WPGraphQL\Mutation\MediaItemCreate::class, 'reject_unsafe_redirect' ];
		add_action( 'requests-requests.before_redirect', $callback );

		$threw = false;
		try {
			do_action( 'requests-requests.before_redirect', 'http://169.254.169.254/latest/meta-data/' );
		} catch ( \Throwable $e ) {
			$threw = true;
		}

		remove_action( 'requests-requests.before_redirect', $callback );

		$this->assertTrue( $threw, 'Firing the before_redirect action with an internal target must abort via the guard' );
	}

	/**
	 * Hardening for GHSA-p8rh-c2gc-j42m. The dual-stack SSRF vector lands on an
	 * internal IPv6 target, e.g. the IPv6 cloud-metadata endpoint fd00:ec2::254
	 * (unique-local, fc00::/7). The redirect guard leans only on
	 * is_safe_remote_url(), so this locks that an internal IPv6 literal is
	 * rejected there rather than relying on wp_http_validate_url().
	 */
	public function testRejectUnsafeRedirectBlocksInternalIpv6Target(): void {
		if ( ! class_exists( \WpOrg\Requests\Exception::class ) ) {
			$this->markTestSkipped( 'Redirect-chain guard requires Requests 2.x (WP 6.2+).' );
		}

		$threw = false;
		try {
			\WPGraphQL\Mutation\MediaItemCreate::reject_unsafe_redirect( 'http://[fd00:ec2::254]/latest/meta-data/' );
		} catch ( \Throwable $e ) {
			$threw = true;
		}

		$this->assertTrue( $threw, 'Redirect to an internal IPv6 (unique-local) target should be blocked' );
	}

	/**
	 * Hardening for GHSA-3j5r-mp5g-4wrw. Several IPv6 forms carry an IPv4 address
	 * and route to it, and PHP's FILTER_FLAG_NO_RES_RANGE does not treat them
	 * consistently: on PHP 8.3.35 it rejects ::ffff:7f00:1 while allowing
	 * ::7f00:1, 64:ff9b::7f00:1 and 2002:7f00:1::, and the behaviour differs
	 * across the PHP versions this plugin supports. is_public_ip() therefore
	 * unwraps the embedded IPv4 itself and rejects the IPv6 ranges the filter
	 * misses, rather than trusting the filter for IPv6.
	 *
	 * @param string $address The address to classify.
	 * @param string $why     The message shown when the assertion fails.
	 *
	 * @dataProvider dataInternalAddressesAreNotPublic
	 */
	public function testInternalAddressesAreNotPublic( string $address, string $why ): void {
		$method = new \ReflectionMethod( \WPGraphQL\Mutation\MediaItemCreate::class, 'is_public_ip' );
		$method->setAccessible( true );

		$this->assertFalse( $method->invoke( null, $address ), $why );
	}

	/**
	 * @return array<string,array{0:string,1:string}>
	 */
	public function dataInternalAddressesAreNotPublic(): array {
		return [
			// Forms that embed an IPv4 address and route to it.
			'IPv4-mapped loopback, dotted'     => [ '::ffff:127.0.0.1', 'IPv4-mapped loopback must be rejected' ],
			'IPv4-mapped loopback, hex'        => [ '::ffff:7f00:1', 'The hex spelling targets the same loopback address' ],
			'IPv4-mapped metadata, hex'        => [ '::ffff:a9fe:a9fe', 'The hex spelling targets 169.254.169.254' ],
			'IPv4-compatible loopback, hex'    => [ '::7f00:1', 'IPv4-compatible ::/96 routes to the embedded IPv4' ],
			'IPv4-compatible metadata, dotted' => [ '::169.254.169.254', 'IPv4-compatible ::/96 routes to the embedded IPv4' ],
			'NAT64 loopback'                   => [ '64:ff9b::7f00:1', 'NAT64 64:ff9b::/96 routes to the embedded IPv4' ],
			'NAT64 metadata'                   => [ '64:ff9b::a9fe:a9fe', 'NAT64 64:ff9b::/96 routes to the embedded IPv4' ],
			// RFC 8215 reserves 64:ff9b:1::/48 for a network's own NAT64 translator.
			// The embedded IPv4 sits at a different offset for each permitted prefix
			// length, so the range is rejected rather than decoded.
			'NAT64 local-use, loopback'        => [ '64:ff9b:1::7f00:1', 'The RFC 8215 local-use NAT64 prefix is not publicly routable' ],
			'NAT64 local-use, metadata'        => [ '64:ff9b:1::a9fe:a9fe', 'The RFC 8215 local-use NAT64 prefix is not publicly routable' ],
			'NAT64 local-use, plain'           => [ '64:ff9b:1::1', 'The RFC 8215 local-use NAT64 prefix is not publicly routable' ],
			'6to4 loopback'                    => [ '2002:7f00:1::', '6to4 2002::/16 carries the IPv4 in bytes 2-5' ],
			'6to4 metadata'                    => [ '2002:a9fe:a9fe::', '6to4 2002::/16 carries the IPv4 in bytes 2-5' ],
			// Native IPv6 ranges that are not publicly routable.
			'IPv6 loopback'                    => [ '::1', 'Loopback must be rejected' ],
			'IPv6 unspecified'                 => [ '::', 'The unspecified address must be rejected' ],
			'IPv6 link-local'                  => [ 'fe80::1', 'Link-local must be rejected' ],
			'IPv6 unique-local'                => [ 'fd00::1', 'Unique-local must be rejected' ],
			// The same addresses written with a dotted-quad tail. PHP's filter
			// flags skip their IPv6 range checks for this spelling up to 8.2, so
			// these passed as public while the hex spellings above did not.
			'IPv6 loopback, dotted tail'       => [ '::0.0.0.1', 'The dotted spelling is the same sixteen bytes as ::1' ],
			'IPv6 link-local, dotted tail'     => [ 'fe80::0.0.0.1', 'The dotted spelling is the same sixteen bytes as fe80::1' ],
			'IPv6 unique-local, dotted tail'   => [ 'fd00::0.0.0.1', 'The dotted spelling is the same sixteen bytes as fd00::1' ],
			'IPv6 ULA metadata, dotted tail'   => [ 'fd00:ec2::0.0.2.84', 'The dotted spelling is the same sixteen bytes as fd00:ec2::254' ],
			'IPv6 site-local, deprecated'      => [ 'fec0::1', 'Site-local is still routable inside a network' ],
			'IPv6 multicast'                   => [ 'ff02::1', 'Multicast must be rejected' ],
			'IPv6 discard-only'                => [ '100::1', 'The discard-only range must be rejected' ],
			'IPv6 documentation'               => [ '2001:db8::1', 'The documentation range must be rejected' ],
			// Nothing we cannot parse is vouched for.
			'not an address'                   => [ 'not-an-ip', 'An unparseable address must fail closed' ],
			'empty string'                     => [ '', 'An empty address must fail closed' ],
		];
	}

	/**
	 * The counterpart to testInternalAddressesAreNotPublic: an IPv6 form that
	 * embeds a *public* IPv4 address is still reachable and must keep working, so
	 * the hardening above does not cut off legitimate dual-stack hosts.
	 *
	 * @param string $address The address to classify.
	 * @param string $why     The message shown when the assertion fails.
	 *
	 * @dataProvider dataPublicAddressesStayPublic
	 */
	public function testPublicAddressesStayPublic( string $address, string $why ): void {
		$method = new \ReflectionMethod( \WPGraphQL\Mutation\MediaItemCreate::class, 'is_public_ip' );
		$method->setAccessible( true );

		$this->assertTrue( $method->invoke( null, $address ), $why );
	}

	/**
	 * @return array<string,array{0:string,1:string}>
	 */
	public function dataPublicAddressesStayPublic(): array {
		return [
			'public IPv4'        => [ '8.8.8.8', 'A public IPv4 address must stay allowed' ],
			'public IPv6'        => [ '2606:4700:4700::1111', 'A public IPv6 address must stay allowed' ],
			'IPv4-mapped public' => [ '::ffff:8.8.8.8', 'A mapped public IPv4 is still public' ],
			'NAT64 public'       => [ '64:ff9b::8.8.8.8', 'NAT64 to a public IPv4 is still public' ],
			'6to4 public'        => [ '2002:0808:0808::', '6to4 to a public IPv4 is still public' ],
		];
	}

	/**
	 * A failed AAAA lookup must not be mistaken for a host that has no IPv6.
	 *
	 * dns_get_record() answers `[]` for a host with no AAAA records and `false` when the
	 * lookup failed. Reading `false` as "no IPv6" would validate the A records, call the
	 * host safe, and leave curl free to connect over IPv6 to an address nothing checked.
	 *
	 * This covers the decision in isolation rather than through the resolver, because the
	 * only way to hand resolve_host_addresses() a controlled failure would be a filter
	 * over the SSRF guard's own resolution, and that is a bypass primitive we will not add
	 * to a security control. The same reasoning as testHostResolutionIncludesIpv6Addresses.
	 *
	 * @dataProvider dataAaaaAnswers
	 *
	 * @param array<int,array<string,mixed>>|false $records  The dns_get_record() answer.
	 * @param string[]|null                        $expected The addresses, or null for a failure.
	 * @param string                               $message  Why.
	 */
	public function testFailedAaaaLookupIsDistinguishedFromNoIpv6( $records, $expected, string $message ): void {
		$method = new \ReflectionMethod( \WPGraphQL\Mutation\MediaItemCreate::class, 'aaaa_addresses_from_records' );
		$method->setAccessible( true );

		$this->assertSame( $expected, $method->invoke( null, $records ), $message );
	}

	/**
	 * @return array<string,array{0:mixed,1:mixed,2:string}>
	 */
	public function dataAaaaAnswers(): array {
		return [
			'lookup failed'       => [ false, null, 'A failed lookup must be reported as a failure, so the host is refused.' ],
			'no AAAA records'     => [ [], [], 'A host with no IPv6 is not a failure and must not refuse the host.' ],
			'one AAAA record'     => [ [ [ 'ipv6' => '2606:4700:4700::1111' ] ], [ '2606:4700:4700::1111' ], 'An IPv6 address must be returned for checking.' ],
			'internal AAAA'       => [ [ [ 'ipv6' => 'fd00:ec2::254' ] ], [ 'fd00:ec2::254' ], 'An internal address must be returned so is_public_ip() can reject it.' ],
			'record missing ipv6' => [ [ [ 'type' => 'AAAA' ] ], [], 'A malformed record contributes no address.' ],
		];
	}

	/**
	 * Network-dependent smoke test (no teeth by design) for the dual-stack AAAA
	 * resolution added for GHSA-p8rh-c2gc-j42m. gethostbynamel() returns A
	 * records only, so an IPv4-only guard would miss an internal AAAA on a
	 * dual-stack host; resolve_host_addresses() also resolves AAAA so
	 * is_public_ip() can reject it. Where outbound AAAA resolution exists this
	 * confirms the resolver surfaces IPv6 addresses; it skips where none are.
	 *
	 * This is deliberately not a hermetic teeth test. The only way to feed
	 * resolve_host_addresses() a controlled dual-stack result would be a filter
	 * over its resolved addresses, and an override on the SSRF guard's own
	 * resolution is a bypass primitive we will not add to a security control. The
	 * security consequence (an internal IPv6 in the resolved set is rejected) is
	 * covered with teeth by testRejectUnsafeRedirectBlocksInternalIpv6Target and
	 * the is_public_ip() IPv6 handling. This entire URL-fetch path is slated for
	 * removal in favor of the Upload scalar (v3.0).
	 */
	public function testHostResolutionIncludesIpv6Addresses(): void {
		if ( ! function_exists( 'dns_get_record' ) ) {
			$this->markTestSkipped( 'dns_get_record() is unavailable.' );
		}

		$method = new \ReflectionMethod( \WPGraphQL\Mutation\MediaItemCreate::class, 'resolve_host_addresses' );
		$method->setAccessible( true );

		// one.one.one.one is a stable dual-stack host (1.1.1.1 / 2606:4700:4700::1111).
		$addresses = $method->invoke( null, 'one.one.one.one' );

		$has_ipv6 = false;
		foreach ( (array) $addresses as $address ) {
			if ( filter_var( $address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
				$has_ipv6 = true;
				break;
			}
		}

		if ( ! $has_ipv6 ) {
			$this->markTestSkipped( 'No outbound AAAA resolution in this environment.' );
		}

		$this->assertTrue( $has_ipv6, 'Host resolution must include IPv6 (AAAA) addresses' );
	}

	/**
	 * The mutation registers the before_redirect guard only for the duration of
	 * the download and removes it afterward, so it does not leak onto unrelated
	 * HTTP requests later in the same process.
	 */
	public function testCreateMediaItemRemovesRedirectGuardHook(): void {
		wp_set_current_user( $this->admin );

		$this->createMediaItemMutation();

		$this->assertFalse(
			has_action(
				'requests-requests.before_redirect',
				[ \WPGraphQL\Mutation\MediaItemCreate::class, 'reject_unsafe_redirect' ]
			),
			'createMediaItem must remove its before_redirect guard after the download'
		);
	}

	/**
	 * Teeth for the try/finally around download_url(): the before_redirect guard
	 * must be removed even when the download throws mid-flight, not only on the
	 * happy path (testCreateMediaItemRemovesRedirectGuardHook covers the happy
	 * path, which removes the guard with or without the finally).
	 *
	 * A public IP-literal filePath passes host validation without a DNS lookup,
	 * so the mutation reaches download_url(); a pre_http_request filter then
	 * throws from inside the guarded block, standing in for the WP < 6.2
	 * class-not-found fatal the finally exists to survive. Without the finally
	 * the guard would leak onto the worker for the rest of the process.
	 */
	public function testRedirectGuardRemovedWhenDownloadThrows(): void {
		wp_set_current_user( $this->admin );

		$hook     = 'requests-requests.before_redirect';
		$callback = [ \WPGraphQL\Mutation\MediaItemCreate::class, 'reject_unsafe_redirect' ];

		$this->create_variables['input']['filePath'] = 'http://1.1.1.1/throw-sentinel.gif';

		$thrower = static function ( $preempt, $args, $url ) {
			if ( false !== strpos( (string) $url, 'throw-sentinel' ) ) {
				throw new \RuntimeException( 'simulated download failure' );
			}
			return $preempt;
		};
		add_filter( 'pre_http_request', $thrower, 1, 3 );

		try {
			$this->createMediaItemMutation();
		} catch ( \Throwable $e ) {
			// The throw may surface out of the executor; either way the guard
			// must have been removed by the finally during unwinding.
			unset( $e );
		} finally {
			remove_filter( 'pre_http_request', $thrower, 1 );
		}

		$this->assertFalse(
			has_action( $hook, $callback ),
			'The before_redirect guard must be removed even when download_url() throws.'
		);
	}

	/**
	 * REST parity: createMediaItem must reject `attachment` post type as
	 * parent. Mirrors WP_REST_Attachments_Controller::create_item(), which
	 * rejects revision/attachment parents to prevent invalid nesting.
	 */
	public function testCannotUseAttachmentAsParent(): void {
		wp_set_current_user( $this->admin );

		// Use the existing attachment created in setUp() as the parent.
		$this->create_variables['input']['parentId'] = $this->attachment_id;

		$actual = $this->createMediaItemMutation();

		$this->assertArrayHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['createMediaItem']['mediaItem'] ?? null );
	}

	/**
	 * REST parity: createMediaItem must reject `revision` post type as
	 * parent.
	 */
	public function testCannotUseRevisionAsParent(): void {
		wp_set_current_user( $this->admin );

		// Create a post and then a revision of it; the revision's ID is the
		// parent we'll try to use.
		$post_id     = $this->factory()->post->create( [ 'post_author' => $this->admin ] );
		$revision_id = wp_save_post_revision( $post_id );
		$this->assertIsInt( $revision_id, 'Revision factory should yield an integer ID for the test setup.' );

		$this->create_variables['input']['parentId'] = $revision_id;

		$actual = $this->createMediaItemMutation();

		$this->assertArrayHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['createMediaItem']['mediaItem'] ?? null );
	}

	/**
	 * REST parity: createMediaItem must reject image types the server
	 * cannot generate sub-sizes for. We disable the image editor entirely
	 * via the wp_image_editors filter so wp_image_editor_supports() returns
	 * false for any MIME — proving the new guard fires when triggered.
	 */
	public function testRejectsImageTypesTheServerCannotResize(): void {
		wp_set_current_user( $this->admin );

		$disable_editors = static function (): array {
			return [];
		};
		add_filter( 'wp_image_editors', $disable_editors );

		$actual = $this->createMediaItemMutation();

		remove_filter( 'wp_image_editors', $disable_editors );

		$this->assertArrayHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['createMediaItem']['mediaItem'] ?? null );
	}

	/**
	 * Exercises the wp_handle_sideload error branch in MediaItemCreate.
	 * The URL passes wp_check_filetype (.jpg extension) and
	 * wp_http_validate_url (public IP), download_url succeeds, but the
	 * downloaded content is plaintext — so wp_handle_sideload's filetype
	 * check rejects it. The mutation must surface the error and create no
	 * attachment.
	 *
	 * Uses RFC 5737 documentation IP 203.0.113.42 (TEST-NET-3) to avoid any
	 * chance of real network traffic; a higher-priority pre_http_request
	 * filter fires before the setUp mock and serves the bad bytes.
	 *
	 * Since WordPress 7.1, wp_http_validate_url() rejects reserved and
	 * documentation IP ranges — including the RFC 5737 TEST-NET blocks
	 * (192.0.2.0/24, 198.51.100.0/24, 203.0.113.0/24) — so any test using a
	 * TEST-NET address must explicitly allow the host via the
	 * `http_request_host_is_external` filter. That keeps the no-real-traffic
	 * guarantee (pre_http_request still intercepts) while letting the URL
	 * reach the code under test. See docs/testing.md.
	 */
	public function testCreateMediaItemSideloadFailureIsSurfaced(): void {
		wp_set_current_user( $this->admin );

		$bad_url   = 'http://203.0.113.42/looks-like-jpeg-but-is-text.jpg';
		$delivered = false;

		$allow_test_net = static function ( $external, $host ) {
			return '203.0.113.42' === $host ? true : $external;
		};
		add_filter( 'http_request_host_is_external', $allow_test_net, 10, 2 );

		$bad_bytes_filter = static function ( $preempt, $args, $url ) use ( $bad_url, &$delivered ) {
			if ( $url !== $bad_url ) {
				return $preempt;
			}
			if ( ! empty( $args['filename'] ) ) {
				// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_file_put_contents -- $args['filename'] is wp_tempnam() output in /tmp.
				file_put_contents( $args['filename'], 'this is plaintext, not an image' );
			}
			$delivered = true;
			return [
				'headers'  => [],
				'body'     => '',
				'response' => [
					'code'    => 200,
					'message' => 'OK',
				],
				'cookies'  => [],
				'filename' => $args['filename'] ?? null,
			];
		};
		add_filter( 'pre_http_request', $bad_bytes_filter, 5, 3 );

		$this->create_variables['input']['filePath'] = $bad_url;

		$actual = $this->createMediaItemMutation();

		remove_filter( 'pre_http_request', $bad_bytes_filter, 5 );
		remove_filter( 'http_request_host_is_external', $allow_test_net, 10 );

		$this->assertTrue(
			$delivered,
			'Bad-bytes filter never fired; URL was rejected before reaching HTTP, so the wp_handle_sideload branch was not exercised'
		);
		$this->assertArrayHasKey( 'errors', $actual );
		$this->assertNull( $actual['data']['createMediaItem']['mediaItem'] ?? null );
	}

	/**
	 * Users who can edit their own posts can't take over another user's media item by setting
	 * themselves as its author.
	 */
	public function testUpdateMediaItemCannotTakeOverAnotherUsersMediaItem(): void {
		$contributor = $this->factory()->user->create( [ 'role' => 'contributor' ] );

		foreach ( [
			'author'      => $this->author,
			'contributor' => $contributor,
		] as $role => $user_id ) {
			wp_set_current_user( $user_id );

			$this->update_variables['input']['authorId'] = $user_id;
			$actual                                      = $this->updateMediaItemMutation();

			$this->assertArrayHasKey( 'errors', $actual, $role );
			$this->assertSame( $this->admin, (int) get_post( $this->attachment_id )->post_author, $role );
		}
	}

	/**
	 * After a refused takeover, the media item still can't be deleted by that user.
	 */
	public function testDeleteMediaItemIsDeniedAfterATakeoverAttempt(): void {
		wp_set_current_user( $this->author );

		$this->update_variables['input']['authorId'] = $this->author;
		$this->updateMediaItemMutation();

		$actual = $this->deleteMediaItemMutation();

		$this->assertArrayHasKey( 'errors', $actual );
		$this->assertInstanceOf( \WP_Post::class, get_post( $this->attachment_id ) );
	}

	/**
	 * Moving a media item to another parent requires permission to edit that parent, the same as
	 * when creating a media item.
	 */
	public function testUpdateMediaItemParentRequiresPermissionToEditTheParent(): void {
		$own_attachment = $this->factory()->attachment->create(
			[
				'post_mime_type' => 'image/gif',
				'post_author'    => $this->author,
			]
		);
		$admin_post     = $this->factory()->post->create( [ 'post_author' => $this->admin ] );
		$own_post       = $this->factory()->post->create( [ 'post_author' => $this->author ] );

		wp_set_current_user( $this->author );

		$this->update_variables['input']['id']       = \GraphQLRelay\Relay::toGlobalId( 'post', $own_attachment );
		$this->update_variables['input']['parentId'] = $admin_post;
		$actual                                      = $this->updateMediaItemMutation();

		$this->assertArrayHasKey( 'errors', $actual );
		$this->assertSame( 0, (int) get_post( $own_attachment )->post_parent );

		$this->update_variables['input']['parentId'] = $own_post;
		$actual                                      = $this->updateMediaItemMutation();

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( $own_post, (int) get_post( $own_attachment )->post_parent );
	}
}
