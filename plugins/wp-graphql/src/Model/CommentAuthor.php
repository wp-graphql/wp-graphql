<?php

namespace WPGraphQL\Model;

use WP_Comment;

/**
 * Class CommentAuthor - Models the CommentAuthor object
 *
 * @property ?int    $databaseId
 * @property ?string $email
 * @property ?string $id
 * @property ?string $name
 * @property ?string $url
 *
 * @package WPGraphQL\Model
 *
 * @extends \WPGraphQL\Model\Model<\WP_Comment>
 */
class CommentAuthor extends Model {

	/**
	 * {@inheritDoc}
	 *
	 * @var string
	 */
	protected static $global_id_type = 'comment_author';

	/**
	 * CommentAuthor constructor.
	 *
	 * @param \WP_Comment $comment_author The incoming comment author array to be modeled
	 */
	public function __construct( WP_Comment $comment_author ) {
		$this->data = $comment_author;
		parent::__construct();
	}

	/**
	 * A comment's author is private wherever the comment is.
	 *
	 * A comment author can be loaded on its own, for example through node(id:), without
	 * going through the comment it belongs to, so it applies the comment's visibility
	 * itself: held, spam and trashed comments, comments on content the viewer can't see,
	 * and anything the comment's visibility filters hide.
	 *
	 * @since x-release-please-version
	 *
	 * @return bool
	 */
	protected function is_private() {
		return 'private' === ( new Comment( $this->data ) )->get_visibility();
	}

	/**
	 * {@inheritDoc}
	 */
	protected function init() {
		if ( empty( $this->fields ) ) {
			$this->fields = [
				'databaseId' => function () {
					return ! empty( $this->data->comment_ID ) ? absint( $this->data->comment_ID ) : null;
				},
				'email'      => function () {
					return current_user_can( 'moderate_comments' ) && ! empty( $this->data->comment_author_email ) ? $this->data->comment_author_email : null;
				},
				'id'         => function () {
					return ! empty( $this->databaseId ) ? self::to_global_id( (string) $this->databaseId ) : null;
				},
				'name'       => function () {
					return ! empty( $this->data->comment_author ) ? $this->data->comment_author : null;
				},
				'url'        => function () {
					return ! empty( $this->data->comment_author_url ) ? $this->data->comment_author_url : '';
				},
			];
		}
	}
}
