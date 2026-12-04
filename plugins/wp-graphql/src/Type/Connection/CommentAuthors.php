<?php

namespace WPGraphQL\Type\Connection;

use WPGraphQL\Data\Connection\CommentAuthorConnectionResolver;

/**
 * Registers RootQuery connections to CommentAuthor.
 *
 * @package WPGraphQL\Type\Connection
 * @since x-release-please-version
 */
class CommentAuthors {

	/**
	 * Register connections to CommentAuthor.
	 *
	 * @return void
	 * @throws \Exception
	 * @since x-release-please-version
	 */
	public static function register_connections() {
		// Reuse the comment connection args, except userId: a CommentAuthor never has a user account.
		$connection_args = Comments::get_connection_args();
		unset( $connection_args['userId'] );

		register_graphql_connection(
			[
				'fromType'       => 'RootQuery',
				'toType'         => 'CommentAuthor',
				'fromFieldName'  => 'commentAuthors',
				'connectionArgs' => $connection_args,
				'description'    => static function () {
					return __( 'The authors of comments left without a user account, one per comment, so someone who left several comments appears once for each. Only includes comments the viewer can see.', 'wp-graphql' );
				},
				'resolve'        => static function ( $source, $args, $context, $info ) {
					$resolver = new CommentAuthorConnectionResolver( $source, $args, $context, $info );

					return $resolver->get_connection();
				},
			]
		);
	}
}
