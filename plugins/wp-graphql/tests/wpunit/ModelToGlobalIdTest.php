<?php

/**
 * Tests the static `to_global_id()` and `from_global_id()` helpers on the Model layer.
 *
 * @see https://github.com/wp-graphql/wp-graphql/issues/842
 */
class ModelToGlobalIdTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	/**
	 * Each model encodes the type its `id` field uses.
	 */
	public function testToGlobalIdEncodesTheModelType(): void {
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'post', '1' ), \WPGraphQL\Model\Post::to_global_id( 1 ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'term', '2' ), \WPGraphQL\Model\Term::to_global_id( 2 ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'term', '3' ), \WPGraphQL\Model\Menu::to_global_id( 3 ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'post', '4' ), \WPGraphQL\Model\MenuItem::to_global_id( 4 ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'user', '5' ), \WPGraphQL\Model\User::to_global_id( 5 ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'comment', '6' ), \WPGraphQL\Model\Comment::to_global_id( 6 ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'post_type', 'page' ), \WPGraphQL\Model\PostType::to_global_id( 'page' ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'taxonomy', 'category' ), \WPGraphQL\Model\Taxonomy::to_global_id( 'category' ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'comment_author', '7' ), \WPGraphQL\Model\CommentAuthor::to_global_id( 7 ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'plugin', 'hello.php' ), \WPGraphQL\Model\Plugin::to_global_id( 'hello.php' ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'setting_group', 'general' ), \WPGraphQL\Model\SettingGroup::to_global_id( 'general' ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'theme', 'twentytwentyone' ), \WPGraphQL\Model\Theme::to_global_id( 'twentytwentyone' ) );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'user_role', 'editor' ), \WPGraphQL\Model\UserRole::to_global_id( 'editor' ) );
	}

	/**
	 * The helper returns the same ID the model resolves for its `id` field.
	 *
	 * @throws \Exception
	 */
	public function testToGlobalIdMatchesTheResolvedIdField(): void {
		$post_id = $this->factory()->post->create( [ 'post_status' => 'publish' ] );
		$term_id = $this->factory()->term->create( [ 'taxonomy' => 'category' ] );
		$user_id = $this->factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $user_id );

		$this->assertSame( ( new \WPGraphQL\Model\Post( get_post( $post_id ) ) )->id, \WPGraphQL\Model\Post::to_global_id( $post_id ) );
		$this->assertSame( ( new \WPGraphQL\Model\Term( get_term( $term_id ) ) )->id, \WPGraphQL\Model\Term::to_global_id( $term_id ) );
		$this->assertSame( ( new \WPGraphQL\Model\User( get_user_by( 'id', $user_id ) ) )->id, \WPGraphQL\Model\User::to_global_id( $user_id ) );
	}

	/**
	 * A subclass that sets its own type gets it from the helper and from the `id` field it inherits.
	 *
	 * @throws \Exception
	 */
	public function testSubclassWithItsOwnTypeUsesIt(): void {
		$post_id = $this->factory()->post->create( [ 'post_status' => 'publish' ] );
		$model   = new class( get_post( $post_id ) ) extends \WPGraphQL\Model\Post {
			/**
			 * {@inheritDoc}
			 *
			 * @var string
			 */
			protected static $global_id_type = 'custom_post';
		};

		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'custom_post', (string) $post_id ), $model::to_global_id( $post_id ) );
		$this->assertSame( $model::to_global_id( $post_id ), $model->id );
		$this->assertSame( \GraphQLRelay\Relay::toGlobalId( 'post', (string) $post_id ), \WPGraphQL\Model\Post::to_global_id( $post_id ) );
	}

	/**
	 * Models without a global ID refuse to build one.
	 */
	public function testToGlobalIdThrowsForModelsWithoutAGlobalId(): void {
		$this->expectException( \LogicException::class );
		\WPGraphQL\Model\Avatar::to_global_id( 1 );
	}

	/**
	 * Every model with a global ID, and an ID of the kind it encodes.
	 *
	 * @return array<string,array{class-string<\WPGraphQL\Model\Model>,string}>
	 */
	public function modelProvider(): array {
		return [
			'Post'          => [ \WPGraphQL\Model\Post::class, '1' ],
			'Term'          => [ \WPGraphQL\Model\Term::class, '2' ],
			'Menu'          => [ \WPGraphQL\Model\Menu::class, '3' ],
			'MenuItem'      => [ \WPGraphQL\Model\MenuItem::class, '4' ],
			'User'          => [ \WPGraphQL\Model\User::class, '5' ],
			'Comment'       => [ \WPGraphQL\Model\Comment::class, '6' ],
			'CommentAuthor' => [ \WPGraphQL\Model\CommentAuthor::class, '7' ],
			'PostType'      => [ \WPGraphQL\Model\PostType::class, 'page' ],
			'Taxonomy'      => [ \WPGraphQL\Model\Taxonomy::class, 'category' ],
			'Plugin'        => [ \WPGraphQL\Model\Plugin::class, 'akismet/akismet.php' ],
			'SettingGroup'  => [ \WPGraphQL\Model\SettingGroup::class, 'general' ],
			'Theme'         => [ \WPGraphQL\Model\Theme::class, 'twentytwentyone' ],
			'UserRole'      => [ \WPGraphQL\Model\UserRole::class, 'editor' ],
		];
	}

	/**
	 * Decoding a model's own global ID returns the ID it was built from.
	 *
	 * @dataProvider modelProvider
	 *
	 * @param class-string<\WPGraphQL\Model\Model> $model The model class.
	 * @param string                               $id    The ID to encode.
	 */
	public function testFromGlobalIdReturnsTheIdOfTheModelsOwnType( $model, $id ): void {
		$this->assertSame( $id, $model::from_global_id( $model::to_global_id( $id ) ) );
	}

	/**
	 * A global ID of a different type is rejected rather than read as this model's ID.
	 */
	public function testFromGlobalIdRejectsADifferentType(): void {
		$user_id = \WPGraphQL\Model\User::to_global_id( 5 );

		$this->assertNull( \WPGraphQL\Model\Post::from_global_id( $user_id ) );
		$this->assertNull( \WPGraphQL\Model\Comment::from_global_id( $user_id ) );
		$this->assertNull( \WPGraphQL\Model\CommentAuthor::from_global_id( \WPGraphQL\Model\Comment::to_global_id( 7 ) ) );
		$this->assertNull( \WPGraphQL\Model\Comment::from_global_id( \WPGraphQL\Model\CommentAuthor::to_global_id( 7 ) ) );
	}

	/**
	 * Models that share a type accept each other's global IDs, as documented, since the
	 * global ID alone can't tell them apart.
	 */
	public function testFromGlobalIdAcceptsModelsThatShareAType(): void {
		$this->assertSame( '4', \WPGraphQL\Model\MenuItem::from_global_id( \WPGraphQL\Model\Post::to_global_id( 4 ) ) );
		$this->assertSame( '3', \WPGraphQL\Model\Menu::from_global_id( \WPGraphQL\Model\Term::to_global_id( 3 ) ) );
	}

	/**
	 * Malformed global IDs.
	 *
	 * @return array<string,array{string}>
	 */
	public function malformedGlobalIdProvider(): array {
		return [
			'empty string'          => [ '' ],
			'not base64'            => [ 'not a global id!' ],
			'unencoded type and id' => [ 'post:1' ],
			'no delimiter'          => [ base64_encode( 'post' ) ],
			'empty id'              => [ base64_encode( 'post:' ) ],
			'empty type'            => [ base64_encode( ':1' ) ],
		];
	}

	/**
	 * Malformed global IDs decode to null instead of to a partial ID.
	 *
	 * @dataProvider malformedGlobalIdProvider
	 *
	 * @param string $global_id The malformed global ID.
	 */
	public function testFromGlobalIdRejectsMalformedIds( $global_id ): void {
		$this->assertNull( \WPGraphQL\Model\Post::from_global_id( $global_id ) );
	}

	/**
	 * A subclass that sets its own type decodes only global IDs of that type.
	 */
	public function testFromGlobalIdUsesASubclassesOwnType(): void {
		$model = new class( get_post( $this->factory()->post->create() ) ) extends \WPGraphQL\Model\Post {
			/**
			 * {@inheritDoc}
			 *
			 * @var string
			 */
			protected static $global_id_type = 'custom_post';
		};

		$this->assertSame( '9', $model::from_global_id( \GraphQLRelay\Relay::toGlobalId( 'custom_post', '9' ) ) );
		$this->assertNull( $model::from_global_id( \WPGraphQL\Model\Post::to_global_id( 9 ) ) );
	}

	/**
	 * Models without a global ID refuse to decode one.
	 */
	public function testFromGlobalIdThrowsForModelsWithoutAGlobalId(): void {
		$this->expectException( \LogicException::class );
		\WPGraphQL\Model\Avatar::from_global_id( \WPGraphQL\Model\Post::to_global_id( 1 ) );
	}
}
