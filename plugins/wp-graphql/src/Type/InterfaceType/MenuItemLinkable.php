<?php

namespace WPGraphQL\Type\InterfaceType;

use WPGraphQL\Model\Post;
use WPGraphQL\Model\Term;
use WPGraphQL\Registry\TypeRegistry;
use WPGraphQL\Registry\Utils\PostObject;
use WPGraphQL\Registry\Utils\TermObject;

class MenuItemLinkable {

	/**
	 * Registers the MenuItemLinkable Interface Type
	 *
	 * @param \WPGraphQL\Registry\TypeRegistry $type_registry Instance of the WPGraphQL Type Registry
	 *
	 * @throws \Exception
	 */
	public static function register_type( TypeRegistry $type_registry ): void {
		register_graphql_interface_type(
			'MenuItemLinkable',
			[
				'description' => static function () {
					return __( 'Content that can be referenced by navigation menu items. Provides the essential fields needed to create links within navigation structures.', 'wp-graphql' );
				},
				'interfaces'  => [ 'Node', 'UniformResourceIdentifiable', 'DatabaseIdentifier' ],
				'fields'      => [],
				'resolveType' => static function ( $node, $context = null, $info = null ) use ( $type_registry ) {
					switch ( true ) {
						case $node instanceof Post && isset( $node->post_type ):
							/** @var \WP_Post_Type $post_type_object */
							$post_type_object = get_post_type_object( $node->post_type );
							$type_name        = PostObject::resolve_type_name( $post_type_object, $node, $context, $info );
							$type             = null !== $type_name ? $type_registry->get_type( $type_name ) : null;
							break;
						case $node instanceof Term && isset( $node->taxonomyName ):
							/** @var \WP_Taxonomy $tax_object */
							$tax_object = get_taxonomy( $node->taxonomyName );
							$type_name  = TermObject::resolve_type_name( $tax_object ?: null, $node, $context, $info );
							$type       = null !== $type_name ? $type_registry->get_type( $type_name ) : null;
							break;
						default:
							$type = null;
					}

					return $type;
				},
			]
		);
	}
}
