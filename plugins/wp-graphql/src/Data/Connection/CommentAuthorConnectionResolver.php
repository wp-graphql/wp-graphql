<?php

namespace WPGraphQL\Data\Connection;

/**
 * Resolves connections to CommentAuthor nodes, the authors of comments left without a user account.
 *
 * Each node is the author of one comment (a CommentAuthor is modeled from the comment's own
 * author fields), so a person who left several comments appears once per comment.
 *
 * @package WPGraphQL\Data\Connection
 * @since x-release-please-version
 */
class CommentAuthorConnectionResolver extends CommentConnectionResolver {

	/**
	 * {@inheritDoc}
	 */
	protected function loader_name(): string {
		return 'comment_author';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param array<string,mixed> $args The GraphQL input args.
	 *
	 * @return array<string,mixed>
	 */
	protected function prepare_query_args( array $args ): array {
		$query_args = parent::prepare_query_args( $args );

		// CommentAuthor is only for guest (non-user) comment authors.
		$query_args['user_id'] = 0;

		return $query_args;
	}
}
