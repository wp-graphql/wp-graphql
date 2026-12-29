<?php

namespace WPGraphQL\Acf\ThirdParty\AcfExtended\FieldType;

use GraphQL\Deferred;
use GraphQL\Type\Definition\ResolveInfo;
use WPGraphQL\AppContext;
use WPGraphQL\Data\Loader\UserRoleLoader;

class AcfeUserRoles {

	/**
	 * Register support for the ACF Extended acfe_user_roles field type
	 */
	public static function register_field_type(): void {
		register_graphql_acf_field_type(
			'acfe_user_roles',
			[
				'graphql_type' => [ 'list_of' => 'UserRole' ],
				'resolve'      => static function ( $root, $args, AppContext $context, ResolveInfo $info, $field_type, $field_config ) {
					$value = $field_config->resolve_field( $root, $args, $context, $info );
					if ( empty( $value ) ) {
						return null;
					}

					if ( ! is_array( $value ) ) {
						$value = [ $value ];
					}

					$loader = $context->get_loader( 'user_role' );
					if ( ! $loader instanceof UserRoleLoader ) {
						return [];
					}

					return new Deferred(
						static function () use ( $value, $loader ): array {
							return array_filter(
								array_map(
									static function ( $user_role ) use ( $loader ) {
										return $loader->load( $user_role );
									},
									$value
								)
							);
						}
					);
				},
			]
		);
	}
}
