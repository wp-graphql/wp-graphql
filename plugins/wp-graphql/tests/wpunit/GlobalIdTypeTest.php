<?php

use GraphQLRelay\Relay;

/**
 * Root fields that take a global ID return the object it points to only when the ID is one
 * for that kind of object.
 *
 * A global ID of another type used to be read as if it were the right type, so `post:5`
 * passed to comment(id:) returned comment 5.
 *
 * @see https://github.com/wp-graphql/wp-graphql/issues/4788
 */
class GlobalIdTypeTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * @var array<string,int|string>
	 */
	private $ids = [];

	/**
	 * Creates one object of each kind, as an administrator so every root field can return it.
	 */
	public function setUp(): void {
		parent::setUp();

		$admin = $this->factory()->user->create( [ 'role' => 'administrator' ] );
		if ( is_multisite() ) {
			// On multisite, only a network administrator can see plugins.
			grant_super_admin( $admin );
		}
		$post  = $this->factory()->post->create(
			[
				'post_status' => 'publish',
				'post_author' => $admin,
			]
		);
		$page  = $this->factory()->post->create(
			[
				'post_type'   => 'page',
				'post_status' => 'publish',
			]
		);
		$menu  = wp_create_nav_menu( 'Global ID Test Menu' );

		$this->ids = [
			'admin'     => $admin,
			'post'      => $post,
			'page'      => $page,
			'category'  => $this->factory()->term->create( [ 'taxonomy' => 'category' ] ),
			'tag'       => $this->factory()->term->create( [ 'taxonomy' => 'post_tag' ] ),
			'comment'   => $this->factory()->comment->create(
				[
					'comment_post_ID'  => $post,
					'comment_approved' => '1',
				]
			),
			'menu'      => $menu,
			'menu_item' => wp_update_nav_menu_item(
				$menu,
				0,
				[
					'menu-item-title'  => 'Item',
					'menu-item-url'    => 'https://example.com',
					'menu-item-status' => 'publish',
				]
			),
			'plugin'    => 'wp-graphql/wp-graphql.php',
			'theme'     => get_stylesheet(),
		];

		wp_set_current_user( $admin );
		$this->clearSchema();
	}

	/**
	 * Removes the loaders a test registered.
	 */
	public function tearDown(): void {
		remove_all_filters( 'graphql_data_loader_classes' );
		$this->clearSchema();
		parent::tearDown();
	}

	/**
	 * Each root field, the type its global IDs use, the setUp() ID to use, and a different type.
	 *
	 * @return array<string,array{string,string,string,string}>
	 */
	public function fieldProvider(): array {
		return [
			'comment'     => [ 'comment', 'comment', 'comment', 'post' ],
			'contentNode' => [ 'contentNode', 'post', 'post', 'user' ],
			'post'        => [ 'post', 'post', 'post', 'comment' ],
			'page'        => [ 'page', 'post', 'page', 'term' ],
			'postBy'      => [ 'postBy', 'post', 'post', 'user' ],
			'termNode'    => [ 'termNode', 'term', 'category', 'user' ],
			'category'    => [ 'category', 'term', 'category', 'post' ],
			'tag'         => [ 'tag', 'term', 'tag', 'comment' ],
			'menu'        => [ 'menu', 'term', 'menu', 'post' ],
			'menuItem'    => [ 'menuItem', 'post', 'menu_item', 'term' ],
			'user'        => [ 'user', 'user', 'admin', 'comment' ],
			'contentType' => [ 'contentType', 'post_type', 'page', 'taxonomy' ],
			'taxonomy'    => [ 'taxonomy', 'taxonomy', 'category', 'post_type' ],
			'plugin'      => [ 'plugin', 'plugin', 'plugin', 'theme' ],
			'theme'       => [ 'theme', 'theme', 'theme', 'plugin' ],
			'userRole'    => [ 'userRole', 'user_role', 'editor', 'theme' ],
		];
	}

	/**
	 * Returns the ID setUp() created for $key, or $key itself for names like `page` and `editor`.
	 *
	 * @param string $key   The setUp() key or a literal ID.
	 * @param string $field The root field, since `contentType` and `taxonomy` take names.
	 */
	private function id_for( string $key, string $field ): string {
		if ( in_array( $field, [ 'contentType', 'taxonomy', 'userRole' ], true ) ) {
			return $key;
		}

		return (string) $this->ids[ $key ];
	}

	/**
	 * Queries $field with $global_id.
	 *
	 * @param string $field     The root field.
	 * @param string $global_id The global ID.
	 *
	 * @return array<string,mixed>
	 */
	private function query_field( string $field, string $global_id ): array {
		$query = sprintf( 'query ($id: ID!) { %s(id: $id) { __typename } }', $field );

		return $this->graphql(
			[
				'query'     => $query,
				'variables' => [ 'id' => $global_id ],
			]
		);
	}

	/**
	 * The object's own global ID returns it.
	 *
	 * @dataProvider fieldProvider
	 *
	 * @param string $field      The root field.
	 * @param string $type       The type its global IDs use.
	 * @param string $key        The setUp() ID to use.
	 * @param string $other_type A different type.
	 */
	public function testOwnGlobalIdReturnsTheObject( string $field, string $type, string $key, string $other_type ): void {
		$response = $this->query_field( $field, Relay::toGlobalId( $type, $this->id_for( $key, $field ) ) );

		$this->assertArrayNotHasKey( 'errors', $response, wp_json_encode( $response ) );
		$this->assertNotNull( $response['data'][ $field ], sprintf( '%s(id:) returned null for %s', $field, $this->id_for( $key, $field ) ) );
	}

	/**
	 * A global ID of another type with the same ID returns null, not the object with that ID.
	 *
	 * @dataProvider fieldProvider
	 *
	 * @param string $field      The root field.
	 * @param string $type       The type its global IDs use.
	 * @param string $key        The setUp() ID to use.
	 * @param string $other_type A different type.
	 */
	public function testGlobalIdOfAnotherTypeReturnsNull( string $field, string $type, string $key, string $other_type ): void {
		$response = $this->query_field( $field, Relay::toGlobalId( $other_type, $this->id_for( $key, $field ) ) );

		$this->assertArrayNotHasKey( 'errors', $response, wp_json_encode( $response ) );
		$this->assertNull( $response['data'][ $field ] );
	}

	/**
	 * A global ID whose type has no loader returns null, as one that points at nothing does.
	 */
	public function testGlobalIdOfAnUnknownTypeReturnsNull(): void {
		$response = $this->query_field( 'comment', Relay::toGlobalId( 'not_a_type', (string) $this->ids['comment'] ) );

		$this->assertArrayNotHasKey( 'errors', $response, wp_json_encode( $response ) );
		$this->assertNull( $response['data']['comment'] );
	}

	/**
	 * Menu items used to have `nav_menu_item:<id>` global IDs, and those still work.
	 */
	public function testLegacyMenuItemGlobalIdStillWorks(): void {
		$response = $this->query_field( 'menuItem', Relay::toGlobalId( 'nav_menu_item', (string) $this->ids['menu_item'] ) );

		$this->assertArrayNotHasKey( 'errors', $response, wp_json_encode( $response ) );
		$this->assertSame( 'MenuItem', $response['data']['menuItem']['__typename'] ?? null );
	}

	/**
	 * A type an extension registers for its own loader works wherever that loader's objects can
	 * be returned, and a type registered for a different kind of loader doesn't.
	 */
	public function testExtensionTypesFollowTheirLoader(): void {
		add_filter(
			'graphql_data_loader_classes',
			static function ( $loaders ) {
				$loaders['custom_post'] = GlobalIdTypeTestPostLoader::class;
				$loaders['custom_user'] = \WPGraphQL\Data\Loader\UserLoader::class;
				return $loaders;
			}
		);

		$post_id = (string) $this->ids['post'];

		$response = $this->query_field( 'post', Relay::toGlobalId( 'custom_post', $post_id ) );
		$this->assertArrayNotHasKey( 'errors', $response, wp_json_encode( $response ) );
		$this->assertSame( 'Post', $response['data']['post']['__typename'] ?? null );

		$response = $this->query_field( 'post', Relay::toGlobalId( 'custom_user', $post_id ) );
		$this->assertArrayNotHasKey( 'errors', $response, wp_json_encode( $response ) );
		$this->assertNull( $response['data']['post'] );
	}

	/**
	 * Malformed IDs still return the same error they did.
	 */
	public function testMalformedGlobalIdStillErrors(): void {
		$response = $this->query_field( 'comment', 'not-a-global-id' );

		$this->assertSame( 'The ID input is invalid', $response['errors'][0]['message'] ?? null );
	}

	/**
	 * Theme and user role IDs used to be passed on undecoded, so a malformed one returned an
	 * error. It now returns null, and a well-formed ID for a theme that doesn't exist still errors.
	 */
	public function testMalformedThemeAndUserRoleIdsReturnNull(): void {
		foreach ( [ 'theme', 'userRole' ] as $field ) {
			$response = $this->query_field( $field, 'not-a-global-id' );

			$this->assertArrayNotHasKey( 'errors', $response, wp_json_encode( $response ) );
			$this->assertNull( $response['data'][ $field ] );
		}

		$response = $this->query_field( 'theme', Relay::toGlobalId( 'theme', 'not-an-installed-theme' ) );
		$this->assertArrayHasKey( 'errors', $response );
	}

	/**
	 * The node(id:) field, which already loaded by type, is unchanged.
	 */
	public function testNodeStillLoadsByType(): void {
		$response = $this->query_field( 'node', Relay::toGlobalId( 'comment', (string) $this->ids['comment'] ) );
		$this->assertSame( 'Comment', $response['data']['node']['__typename'] ?? null );
	}
}

/**
 * A post loader an extension registers under its own global ID type.
 */
class GlobalIdTypeTestPostLoader extends \WPGraphQL\Data\Loader\PostObjectLoader {}
