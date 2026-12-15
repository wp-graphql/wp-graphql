<?php

namespace WPGraphQL\Data;

use GraphQL\Error\UserError;
use GraphQL\Type\Definition\ResolveInfo;
use WPGraphQL\AppContext;
use WPGraphQL\Data\DataSource;
use WP_Post_Type;

/**
 * Class MediaItemMutation
 *
 * @package WPGraphQL\Type\MediaItem
 */
class MediaItemMutation {

	/**
	 * This prepares the media item for insertion
	 *
	 * @param array<string,mixed>       $input            The input for the mutation from the GraphQL request
	 * @param \WP_Post_Type             $post_type_object The post_type_object for the mediaItem (attachment)
	 * @param string                    $mutation_name    The name of the mutation being performed (create, update, etc.)
	 * @param array<string,mixed>|false $file             The mediaItem (attachment) file, or false when updating an existing mediaItem
	 * @param ?\WPGraphQL\AppContext    $context          The AppContext of the request. A new one is created when it isn't passed.
	 *
	 * @return array<string,mixed>
	 * @throws \GraphQL\Error\UserError If authorId or parentId is not a valid ID for a user or a post.
	 */
	public static function prepare_media_item( array $input, WP_Post_Type $post_type_object, string $mutation_name, $file, ?AppContext $context = null ) {
		$insert_post_args = [];

		/**
		 * The args of an update are merged over the stored mediaItem, so anything set here
		 * overwrites it. The defaults below are only for a new mediaItem. On an update, a field
		 * left out of the input has to stay left out of the args to keep its stored value.
		 */
		$is_update = false === $file;

		/**
		 * Set the post_type (attachment) for the insert
		 */
		$insert_post_args['post_type'] = $post_type_object->name;

		/**
		 * Prepare the data for inserting the mediaItem
		 * NOTE: These are organized in the same order as: http://v2.wp-api.org/reference/media/#schema-meta
		 */
		if ( ! empty( $input['date'] ) && false !== strtotime( $input['date'] ) ) {
			$insert_post_args['post_date'] = gmdate( 'Y-m-d H:i:s', strtotime( $input['date'] ) );
		}

		if ( ! empty( $input['dateGmt'] ) && false !== strtotime( $input['dateGmt'] ) ) {
			$insert_post_args['post_date_gmt'] = gmdate( 'Y-m-d H:i:s', strtotime( $input['dateGmt'] ) );
		}

		if ( ! empty( $input['slug'] ) ) {
			$insert_post_args['post_name'] = $input['slug'];
		}

		if ( ! empty( $input['status'] ) ) {
			$insert_post_args['post_status'] = $input['status'];
		} elseif ( ! $is_update ) {
			$insert_post_args['post_status'] = 'inherit';
		}

		if ( ! empty( $input['title'] ) ) {
			$insert_post_args['post_title'] = $input['title'];
		} elseif ( ! empty( $file['file'] ) ) {
			$insert_post_args['post_title'] = basename( $file['file'] );
		}

		if ( ! empty( $input['authorId'] ) ) {
			$insert_post_args['post_author'] = DataSource::get_database_id_from_id( $input['authorId'], $context ?? \WPGraphQL::get_app_context(), 'user' );

			if ( false === $insert_post_args['post_author'] ) {
				throw new UserError( esc_html__( 'The provided `authorId` is not a valid user', 'wp-graphql' ) );
			}
		}

		if ( ! empty( $input['commentStatus'] ) ) {
			$insert_post_args['comment_status'] = $input['commentStatus'];
		}

		if ( ! empty( $input['pingStatus'] ) ) {
			$insert_post_args['ping_status'] = $input['pingStatus'];
		}

		if ( isset( $input['caption'] ) ) {
			$insert_post_args['post_excerpt'] = $input['caption'];
		}

		if ( isset( $input['description'] ) ) {
			$insert_post_args['post_content'] = $input['description'];
		} elseif ( ! $is_update ) {
			$insert_post_args['post_content'] = '';
		}

		if ( ! empty( $file['type'] ) ) {
			$insert_post_args['post_mime_type'] = $file['type'];
		} elseif ( ! empty( $input['fileType'] ) ) {
			$insert_post_args['post_mime_type'] = $input['fileType'];
		}

		if ( ! empty( $input['parentId'] ) ) {
			$insert_post_args['post_parent'] = DataSource::get_database_id_from_id( $input['parentId'], $context ?? \WPGraphQL::get_app_context(), 'post' );

			if ( false === $insert_post_args['post_parent'] ) {
				throw new UserError( esc_html__( 'The parent ID is not a valid ID', 'wp-graphql' ) );
			}
		}

		/**
		 * Filter the $insert_post_args
		 *
		 * @param array<string,mixed> $insert_post_args The array of $input_post_args that will be passed to wp_insert_attachment
		 * @param array<string,mixed> $input            The data that was entered as input for the mutation
		 * @param \WP_Post_Type       $post_type_object The post_type_object that the mutation is affecting
		 * @param string              $mutation_type    The type of mutation being performed (create, update, delete)
		 *
		 * @hookGroup models
		 * @since 0.0.5
		 */
		$insert_post_args = apply_filters( 'graphql_media_item_insert_post_args', $insert_post_args, $input, $post_type_object, $mutation_name );

		return $insert_post_args;
	}

	/**
	 * This updates additional data related to a mediaItem, such as postmeta.
	 *
	 * @param int                                  $media_item_id    The ID of the media item being mutated
	 * @param array<string,mixed>                  $input            The input on the mutation
	 * @param \WP_Post_Type                        $post_type_object The Post Type Object for the item being mutated
	 * @param string                               $mutation_name    The name of the mutation
	 * @param \WPGraphQL\AppContext                $context The AppContext that is passed down the resolve tree
	 * @param \GraphQL\Type\Definition\ResolveInfo $info The ResolveInfo that is passed down the resolve tree
	 *
	 * @return void
	 */
	public static function update_additional_media_item_data( int $media_item_id, array $input, WP_Post_Type $post_type_object, string $mutation_name, AppContext $context, ResolveInfo $info ) {

		/**
		 * Update alt text postmeta for the mediaItem
		 */
		if ( isset( $input['altText'] ) ) {
			update_post_meta( $media_item_id, '_wp_attachment_image_alt', $input['altText'] );
		}

		/**
		 * Run an action after the additional data has been updated. This is a great spot to hook into to
		 * update additional data related to mediaItems, such as updating additional postmeta,
		 * or sending emails to Kevin. . .whatever you need to do with the mediaItem.
		 *
		 * @param int                                  $media_item_id    The ID of the mediaItem being mutated
		 * @param array<string,mixed>                  $input            The input for the mutation
		 * @param \WP_Post_Type                        $post_type_object The Post Type Object for the type of post being mutated
		 * @param string                               $mutation_name    The name of the mutation (ex: create, update, delete)
		 * @param \WPGraphQL\AppContext                $context The AppContext that is passed down the resolve tree
		 * @param \GraphQL\Type\Definition\ResolveInfo $info The ResolveInfo that is passed down the resolve tree
		 *
		 * @hookGroup models
		 * @since 0.0.5
		 */
		do_action( 'graphql_media_item_mutation_update_additional_data', $media_item_id, $input, $post_type_object, $mutation_name, $context, $info );
	}
}
