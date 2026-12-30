<?php

namespace WPGraphQL\Type\Enum;

use WPGraphQL\Type\WPEnumType;
use WPGraphQL\Utils\Utils;

class ContentTypeEnum {

	/**
	 * Register the ContentTypeEnum Type to the Schema
	 *
	 * @return void
	 */
	public static function register_type() {
		$values = [];

		// Get the allowed post types.
		$allowed_post_types = \WPGraphQL::get_allowed_post_types();

		/**
		 * Loop through the post types and create an array
		 * of values for use in the enum type.
		 */
		foreach ( $allowed_post_types as $allowed_post_type ) {
			$values[ WPEnumType::get_safe_name( $allowed_post_type ) ] = [
				'value'       => $allowed_post_type,
				'description' => static function () {
					return __( 'The Type of Content object', 'wp-graphql' );
				},
			];
		}

		register_graphql_enum_type(
			'ContentTypeEnum',
			[
				'description' => static function () {
					return __( 'Available content entity types that can be queried or filtered. Identifies the primary content structures available in the system.', 'wp-graphql' );
				},
				'values'      => $values,
			]
		);

		// Attachments are never published (they use the `inherit` status), so they can't be filtered by published status.
		$publishable_values = array_filter(
			$values,
			static function ( $value ): bool {
				return 'attachment' !== $value['value'];
			}
		);

		// An enum with no values would invalidate the schema (e.g. when only media is exposed).
		if ( ! empty( $publishable_values ) ) {
			register_graphql_enum_type(
				'PublishableContentTypeEnum',
				[
					'description' => static function () {
						return __( 'Content types that can have published content. Unlike ContentTypeEnum, media items are excluded since they are never published.', 'wp-graphql' );
					},
					'values'      => $publishable_values,
				]
			);
		}

		/**
		 * Register a ContentTypesOf${taxonomyName}Enum for each taxonomy.
		 */
		$allowed_taxonomies = \WPGraphQL::get_allowed_taxonomies( 'objects' );
		foreach ( $allowed_taxonomies as $tax_object ) {
			/**
			 * Loop through the taxonomy's object type and create an array
			 * of values for use in the enum type.
			 */
			$taxonomy_values = [];
			foreach ( $tax_object->object_type as $tax_object_type ) {
				// Skip object types that are not allowed by WPGraphQL
				if ( ! array_key_exists( $tax_object_type, $allowed_post_types ) ) {
					continue;
				}

				$taxonomy_values[ WPEnumType::get_safe_name( $tax_object_type ) ] = [
					'name'        => WPEnumType::get_safe_name( $tax_object_type ),
					'value'       => $tax_object_type,
					'description' => static function () {
						return __( 'The Type of Content object', 'wp-graphql' );
					},
				];
			}

			if ( ! empty( $taxonomy_values ) ) {
				register_graphql_enum_type(
					'ContentTypesOf' . Utils::format_type_name( $tax_object->graphql_single_name ) . 'Enum',
					[
						'description' => static function () use ( $tax_object ): string {
							return sprintf(
								// translators: %s is the taxonomy's GraphQL name.
								__( 'Allowed Content Types of the %s taxonomy.', 'wp-graphql' ),
								Utils::format_type_name( $tax_object->graphql_single_name )
							);
						},
						'values'      => $taxonomy_values,
					]
				);
			}
		}
	}
}
