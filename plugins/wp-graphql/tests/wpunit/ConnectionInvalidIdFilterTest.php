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
	public $tag;
	public $post_id;
	public $parent_comment;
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
		$this->tag      = $this->factory()->tag->create();

		foreach ( [ 0, 1 ] as $i ) {
			$post_id         = $this->factory()->post->create( [ 'post_status' => 'publish', 'post_author' => $this->admin ] );
			$this->posts[]   = $post_id;
			$this->comments[] = $this->factory()->comment->create( [ 'comment_post_ID' => $post_id, 'user_id' => $this->admin, 'comment_approved' => 1 ] );
		}
		$this->post_id        = $this->posts[0];
		$this->parent_comment = $this->comments[0];

		wp_set_post_categories( $this->posts[0], [ $this->category ] );
		// wp_set_object_terms reads integers as term IDs; wp_set_post_tags would read them as names.
		wp_set_object_terms( $this->posts[0], [ $this->tag ], 'post_tag' );

		$this->comments[] = $this->factory()->comment->create( [ 'comment_post_ID' => $this->posts[0], 'user_id' => 0, 'comment_author' => 'Guest', 'comment_author_email' => 'guest@example.com', 'comment_approved' => 1 ] );
		// A reply, so parentIn and parentNotIn have a real parent to match.
		$this->comments[] = $this->factory()->comment->create( [ 'comment_post_ID' => $this->posts[0], 'comment_parent' => $this->parent_comment, 'user_id' => $this->admin, 'comment_approved' => 1 ] );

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

	/**
	 * Values a filter must reject: a malformed ID, and the global ID of another type that holds the number of a real object.
	 * Before the fix the second decoded to that number, so a filter matched the object and an exclusion removed it.
	 *
	 * @return string[]
	 */
	private function bad_values( string $wrong_type, int $id ): array {
		return [ 'garbage', Relay::toGlobalId( $wrong_type, (string) $id ) ];
	}

	/** @return array<string,array{0:string,1:string,2:string,3:string,4:string}> field, query field, id property, wrong type, arg kind */
	public function postFilters(): array {
		return [
			'in'         => [ 'in', 'pages', 'page', 'user', 'list' ],
			'parent'     => [ 'parent', 'pages', 'page', 'user', 'scalar' ],
			'parentIn'   => [ 'parentIn', 'pages', 'page', 'user', 'list' ],
			// pages has no category or tag args in core, so these are queried on posts.
			'authorIn'   => [ 'authorIn', 'posts', 'admin', 'post', 'list' ],
			'categoryIn' => [ 'categoryIn', 'posts', 'category', 'post', 'list' ],
			'tagId'      => [ 'tagId', 'posts', 'tag', 'post', 'scalar' ],
			'tagIn'      => [ 'tagIn', 'posts', 'tag', 'post', 'list' ],
		];
	}

	/** @dataProvider postFilters */
	public function testPostFiltersWithRejectedIdReturnNothing( string $key, string $field, string $prop, string $wrong_type, string $kind ): void {
		foreach ( $this->bad_values( $wrong_type, $this->$prop ) as $bad ) {
			$value = 'scalar' === $kind ? "\"{$bad}\"" : "[\"{$bad}\"]";
			$this->assertSame( [], $this->ids( $field, "{$key}: {$value}" ), "{$field} {$key}: {$bad}" );
		}
	}

	public function testPostExclusionsIgnoreRejectedId(): void {
		$pages = $this->ids( 'pages' );
		foreach ( [ 'notIn', 'parentNotIn' ] as $key ) {
			foreach ( $this->bad_values( 'user', $this->page ) as $bad ) {
				$this->assertSame( $pages, $this->ids( 'pages', "{$key}: [\"{$bad}\"]" ), "pages {$key}: {$bad}" );
			}
		}

		$posts = $this->ids( 'posts' );
		foreach ( [ 'authorNotIn' => 'admin', 'categoryNotIn' => 'category', 'tagNotIn' => 'tag' ] as $key => $prop ) {
			foreach ( $this->bad_values( 'post', $this->$prop ) as $bad ) {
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

	/** @return array<string,array{0:string,1:string,2:string}> filter, id property, wrong type */
	public function commentFilters(): array {
		return [
			'authorIn'        => [ 'authorIn', 'admin', 'post' ],
			'commentIn'       => [ 'commentIn', 'parent_comment', 'user' ],
			'parentIn'        => [ 'parentIn', 'parent_comment', 'user' ],
			'contentAuthor'   => [ 'contentAuthor', 'admin', 'post' ],
			'contentAuthorIn' => [ 'contentAuthorIn', 'admin', 'post' ],
			'contentId'       => [ 'contentId', 'post_id', 'user' ],
			'contentIdIn'     => [ 'contentIdIn', 'post_id', 'user' ],
			'userId'          => [ 'userId', 'admin', 'post' ],
		];
	}

	/** @dataProvider commentFilters */
	public function testCommentFiltersWithRejectedIdReturnNothing( string $key, string $prop, string $type ): void {
		$list = str_ends_with( $key, 'In' );
		foreach ( $this->bad_values( $type, $this->$prop ) as $bad ) {
			$value = $list ? "[\"{$bad}\"]" : "\"{$bad}\"";
			$this->assertSame( [], $this->ids( 'comments', "{$key}: {$value}" ), "comments {$key}: {$bad}" );
		}
	}

	public function testCommentExclusionsIgnoreRejectedId(): void {
		$all = $this->ids( 'comments' );
		$map = [
			'authorNotIn'        => [ 'admin', 'post' ],
			'contentAuthorNotIn' => [ 'admin', 'post' ],
			'commentNotIn'       => [ 'parent_comment', 'user' ],
			'parentNotIn'        => [ 'parent_comment', 'user' ],
			'contentIdNotIn'     => [ 'post_id', 'user' ],
			// Regression guard only: an administrator already sees every comment, so this passes before the fix too.
			'includeUnapproved'  => [ 'admin', 'post' ],
		];
		foreach ( $map as $key => [ $prop, $type ] ) {
			foreach ( $this->bad_values( $type, $this->$prop ) as $bad ) {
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
		foreach ( $this->bad_values( 'user', $this->post_id ) as $bad ) {
			$this->assertSame( [], $this->ids( 'commentAuthors', "contentId: \"{$bad}\"" ), "commentAuthors contentId: {$bad}" );
		}
	}

	/** @return array<string,array{0:string}> */
	public function termFilters(): array {
		$keys = [ 'include', 'termTaxonomyId', 'termTaxonomId' ];
		return array_combine( $keys, array_map( static fn( $k ) => [ $k ], $keys ) );
	}

	/** @dataProvider termFilters */
	public function testTermFiltersWithRejectedIdReturnNothing( string $key ): void {
		foreach ( $this->bad_values( 'post', $this->category ) as $bad ) {
			$this->assertSame( [], $this->ids( 'categories', "{$key}: [\"{$bad}\"]" ), "categories {$key}: {$bad}" );
		}
	}

	public function testTermObjectIdsWithMalformedIdReturnNothing(): void {
		// objectIds accepts any object type, so only a malformed ID can be rejected. Likely passes before the fix.
		$this->assertSame( [], $this->ids( 'categories', 'objectIds: ["garbage"]' ) );
	}

	public function testTermExclusionsIgnoreRejectedId(): void {
		$all = $this->ids( 'categories' );
		foreach ( [ 'exclude', 'excludeTree' ] as $key ) {
			foreach ( $this->bad_values( 'post', $this->category ) as $bad ) {
				$this->assertSame( $all, $this->ids( 'categories', "{$key}: [\"{$bad}\"]" ), "categories {$key}: {$bad}" );
			}
		}
	}

	public function testMenuItemParentIdWithRejectedIdReturnsNothing(): void {
		$location = WPEnumType::get_safe_name( $this->location );
		foreach ( $this->bad_values( 'user', $this->menu_parent ) as $bad ) {
			$this->assertSame( [], $this->ids( 'menuItems', "location: {$location}, parentId: \"{$bad}\"" ), "menuItems parentId: {$bad}" );
		}
	}
}
