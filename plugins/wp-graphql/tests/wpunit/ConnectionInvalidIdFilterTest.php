<?php

use GraphQLRelay\Relay;
use WPGraphQL\Type\WPEnumType;

/**
 * A connection filter given an ID it can't use must match nothing, and an exclusion given one must exclude nothing.
 */
class ConnectionInvalidIdFilterTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public $admin;
	public $page;
	public $child;
	public $other;
	public $posts = [];
	public $comments = [];
	public $category;
	public $location = 'invalid-id-location';
	public $menu_parent;

	public function setUp(): void {
		$this->clearSchema();
		parent::setUp();

		$this->admin = $this->factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $this->admin );

		$this->page  = $this->factory()->post->create( [ 'post_type' => 'page', 'post_status' => 'publish' ] );
		$this->child = $this->factory()->post->create( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $this->page ] );
		$this->other = $this->factory()->post->create( [ 'post_type' => 'page', 'post_status' => 'publish' ] );

		$this->category = $this->factory()->category->create();

		foreach ( [ 0, 1 ] as $i ) {
			$post_id         = $this->factory()->post->create( [ 'post_status' => 'publish', 'post_author' => $this->admin ] );
			$this->posts[]   = $post_id;
			$this->comments[] = $this->factory()->comment->create( [ 'comment_post_ID' => $post_id, 'user_id' => $this->admin, 'comment_approved' => 1 ] );
		}
		wp_set_post_categories( $this->posts[0], [ $this->category ] );
		$this->comments[] = $this->factory()->comment->create( [ 'comment_post_ID' => $this->posts[0], 'user_id' => 0, 'comment_author' => 'Guest', 'comment_author_email' => 'guest@example.com', 'comment_approved' => 1 ] );

		register_nav_menu( $this->location, 'Invalid ID location' );
		$menu_id           = wp_create_nav_menu( 'invalid-id-menu' );
		$this->menu_parent = wp_update_nav_menu_item( $menu_id, 0, [ 'menu-item-title' => 'Parent', 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-url' => 'https://example.com/p' ] );
		wp_update_nav_menu_item( $menu_id, 0, [ 'menu-item-title' => 'Child', 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-url' => 'https://example.com/c', 'menu-item-parent-id' => $this->menu_parent ] );
		set_theme_mod( 'nav_menu_locations', [ $this->location => $menu_id ] );
	}

	public function tearDown(): void {
		$this->clearSchema();
		parent::tearDown();
	}

	/**
	 * Runs a connection query and returns the sorted node IDs. Fails on any GraphQL error.
	 *
	 * @param string $field The connection field, such as `pages`.
	 * @param string $where The where arg body, such as `in: ["garbage"]`, or an empty string.
	 * @param string $extra Other args for the connection.
	 *
	 * @return string[]
	 */
	private function ids( string $field, string $where = '', string $extra = '' ): array {
		$args     = trim( ( '' !== $where ? "where: { {$where} }" : '' ) . ' ' . $extra );
		$response = $this->graphql( [ 'query' => "{ {$field}" . ( '' !== $args ? "( {$args} )" : '' ) . ' { nodes { id } } }' ] );

		$this->assertArrayNotHasKey( 'errors', $response, "{$field}( {$where} )" );

		$ids = wp_list_pluck( $response['data'][ explode( '(', $field )[0] ]['nodes'], 'id' );
		sort( $ids );

		return $ids;
	}

	/** @return string[] The "bad" values for a filter that expects the given loader type. */
	private function bad_values( string $type ): array {
		return [ 'garbage', Relay::toGlobalId( $type, (string) $this->page ) ];
	}

	/** @return array<string,array{0:string}> */
	public function postFilters(): array {
		$keys = [ 'in', 'parent', 'parentIn', 'authorIn', 'categoryIn', 'tagId', 'tagIn' ];
		return array_combine( $keys, array_map( static fn( $k ) => [ $k ], $keys ) );
	}

	/** @dataProvider postFilters */
	public function testPostFiltersWithRejectedIdReturnNothing( string $key ): void {
		// tagId is a string arg, so a bad value is not coerced to a list.
		$list = 'tagId' === $key || 'parent' === $key ? '%s' : '[%s]';
		foreach ( $this->bad_values( 'in' === $key || str_starts_with( $key, 'parent' ) ? 'user' : 'post' ) as $bad ) {
			$value = sprintf( $list, '"' . $bad . '"' );
			$this->assertSame( [], $this->ids( 'pages', "{$key}: {$value}" ), "pages {$key}: {$bad}" );
		}
	}

	public function testPostExclusionsIgnoreRejectedId(): void {
		$all = $this->ids( 'pages' );
		foreach ( [ 'notIn', 'parentNotIn' ] as $key ) {
			foreach ( $this->bad_values( 'user' ) as $bad ) {
				$this->assertSame( $all, $this->ids( 'pages', "{$key}: [\"{$bad}\"]" ), "pages {$key}: {$bad}" );
			}
		}

		$posts = $this->ids( 'posts' );
		foreach ( [ 'authorNotIn', 'categoryNotIn', 'tagNotIn' ] as $key ) {
			foreach ( $this->bad_values( 'post' ) as $bad ) {
				$this->assertSame( $posts, $this->ids( 'posts', "{$key}: [\"{$bad}\"]" ), "posts {$key}: {$bad}" );
			}
		}
	}

	public function testPostListKeepsUsableIds(): void {
		$page_id = Relay::toGlobalId( 'post', (string) $this->page );

		$this->assertSame( [ Relay::toGlobalId( 'post', (string) $this->child ) ], $this->ids( 'pages', "parentIn: [\"{$this->page}\", \"garbage\"]" ) );

		$expected = array_diff( $this->ids( 'pages' ), [ $page_id ] );
		$this->assertSame( array_values( $expected ), $this->ids( 'pages', "notIn: [\"garbage\", \"{$this->page}\"]" ) );
	}

	/** @return array<string,array{0:string,1:string}> filter => loader type */
	public function commentFilters(): array {
		return [
			'authorIn'        => [ 'authorIn', 'post' ],
			'commentIn'       => [ 'commentIn', 'user' ],
			'parentIn'        => [ 'parentIn', 'user' ],
			'contentAuthor'   => [ 'contentAuthor', 'post' ],
			'contentAuthorIn' => [ 'contentAuthorIn', 'post' ],
			'contentId'       => [ 'contentId', 'user' ],
			'contentIdIn'     => [ 'contentIdIn', 'user' ],
			'userId'          => [ 'userId', 'post' ],
		];
	}

	/** @dataProvider commentFilters */
	public function testCommentFiltersWithRejectedIdReturnNothing( string $key, string $type ): void {
		foreach ( $this->bad_values( $type ) as $bad ) {
			$this->assertSame( [], $this->ids( 'comments', "{$key}: \"{$bad}\"" ), "comments {$key}: {$bad}" );
		}
	}

	public function testCommentExclusionsIgnoreRejectedId(): void {
		$all = $this->ids( 'comments' );
		foreach ( [ 'authorNotIn', 'contentAuthorNotIn' ] as $key ) {
			foreach ( $this->bad_values( 'post' ) as $bad ) {
				$this->assertSame( $all, $this->ids( 'comments', "{$key}: [\"{$bad}\"]" ), "comments {$key}: {$bad}" );
			}
		}
		foreach ( [ 'commentNotIn' => 'user', 'parentNotIn' => 'user', 'contentIdNotIn' => 'user', 'includeUnapproved' => 'post' ] as $key => $type ) {
			foreach ( $this->bad_values( $type ) as $bad ) {
				$this->assertSame( $all, $this->ids( 'comments', "{$key}: [\"{$bad}\"]" ), "comments {$key}: {$bad}" );
			}
		}
	}

	public function testCommentInOrderWithRejectedIdReturnsNothing(): void {
		$response = $this->graphql( [ 'query' => '{ comments( where: { commentIn: ["garbage"], orderby: [ { field: COMMENT_IN, order: ASC } ] } ) { nodes { id } } }' ] );
		$this->assertArrayNotHasKey( 'errors', $response );
		$this->assertSame( [], $response['data']['comments']['nodes'] );
	}

	public function testCommentAuthorsWithRejectedContentIdReturnNothing(): void {
		$this->assertSame( [], $this->ids( 'commentAuthors', 'contentId: "garbage"' ) );
	}

	/** @return array<string,array{0:string}> */
	public function termFilters(): array {
		$keys = [ 'include', 'termTaxonomyId', 'termTaxonomId' ];
		return array_combine( $keys, array_map( static fn( $k ) => [ $k ], $keys ) );
	}

	/** @dataProvider termFilters */
	public function testTermFiltersWithRejectedIdReturnNothing( string $key ): void {
		foreach ( $this->bad_values( 'post' ) as $bad ) {
			$this->assertSame( [], $this->ids( 'categories', "{$key}: [\"{$bad}\"]" ), "categories {$key}: {$bad}" );
		}
		// objectIds accepts any object type, so only a malformed ID is rejected.
		$this->assertSame( [], $this->ids( 'categories', 'objectIds: ["garbage"]' ) );
	}

	public function testTermExclusionsIgnoreRejectedId(): void {
		$all = $this->ids( 'categories' );
		foreach ( [ 'exclude', 'excludeTree' ] as $key ) {
			foreach ( $this->bad_values( 'post' ) as $bad ) {
				$this->assertSame( $all, $this->ids( 'categories', "{$key}: [\"{$bad}\"]" ), "categories {$key}: {$bad}" );
			}
		}
	}

	public function testMenuItemParentIdWithRejectedIdReturnsNothing(): void {
		$location = WPEnumType::get_safe_name( $this->location );
		foreach ( $this->bad_values( 'user' ) as $bad ) {
			$this->assertSame( [], $this->ids( 'menuItems', "location: {$location}, parentId: \"{$bad}\"" ), "menuItems parentId: {$bad}" );
		}
	}
}
