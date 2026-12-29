<?php

class UserObjectMutationsTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public $first_name;
	public $last_name;

	public $author;
	public $admin;
	public $subscriber;

	public function setUp(): void {
		// before
		parent::setUp();

		WPGraphQL::clear_schema();

		// Allow new users to be created for multisite tests
		update_option( 'add_new_users', true );
		add_filter( 'map_meta_cap', [ $this, 'filter_multisite_edit_user_capabilities' ], 1, 4 );
		remove_all_filters( 'enable_edit_any_user_configuration' );
		add_filter( 'enable_edit_any_user_configuration', '__return_true' );

		$this->first_name = 'Test';
		$this->last_name  = 'User';

		$this->author = $this->factory->user->create(
			[
				'role' => 'author',
			]
		);

		$this->factory()->post->create(
			[
				'post_author' => $this->author,
			]
		);

		$this->admin = $this->factory->user->create(
			[
				'role' => 'administrator',
			]
		);

		// Grant super admin in multisite for user creation capabilities
		if ( is_multisite() ) {
			grant_super_admin( $this->admin );
		}

		$this->subscriber = $this->factory->user->create(
			[
				'role' => 'subscriber',
			]
		);
	}

	public function tearDown(): void {
		// your tear down methods here
		reset_phpmailer_instance();

		WPGraphQL::clear_schema();
		// then
		parent::tearDown();
	}

	/**
	 * This filters the capabilities so that our test user can create/edit/delete users in
	 * multisite.
	 *
	 * @param $caps
	 * @param $cap
	 * @param $user_id
	 * @param $args
	 *
	 * @return mixed
	 */
	function filter_multisite_edit_user_capabilities( $caps, $cap, $user_id, $args ) {

		foreach ( $caps as $key => $capability ) {
			if ( 'do_not_allow' !== $capability ) {
				continue;
			}

			switch ( $cap ) {
				case 'edit_user':
				case 'edit_users':
					$caps[ $key ] = 'edit_users';
					break;
				case 'delete_user':
				case 'delete_users':
					$caps[ $key ] = 'delete_users';
					break;
				case 'create_users':
					$caps[ $key ] = $cap;
					break;
			}
		}

		return $caps;
	}

	public function createUserMutation( $args ) {

		$query = '
		mutation createUser($input:CreateUserInput!) {
			createUser(input:$input){
				user{
					firstName
					lastName
					roles {
						nodes {
							name
						}
					}
					email
					username
				}
			}
		}';

		$variables = [
			'input' => [
				'username'  => $args['username'],
				'email'     => $args['email'],
				'firstName' => $this->first_name,
				'lastName'  => $this->last_name,
				'roles'     => [
					'administrator',
				],
			],
		];

		return $this->graphql( compact( 'query', 'variables' ) );
	}

	public function testCreateUserObjectWithoutProperCapabilities(): void {

		/**
		 * Set the current user as the subscriber role so we
		 * can test the mutation and make sure they cannot create a post
		 * since they don't have proper permissions
		 */
		wp_set_current_user( $this->subscriber );

		/**
		 * Run the mutation.
		 */
		$actual = $this->createUserMutation(
			[
				'username' => 'userDoesNotExist',
				'email'    => 'emailDoesNotExist@test.com',
			]
		);

		/**
		 * We're asserting that this will properly return an error
		 * because this user doesn't have permissions to create a user as a
		 * subscriber
		 */
		$this->assertArrayHasKey( 'errors', $actual );
	}

	public function testCreateUserObjectWithProperCapabilities(): void {

		wp_set_current_user( $this->admin );

		$username = 'rusercreatedbyadmin';
		$email    = 'UserCreatedByAdmin@test.com';

		$actual = $this->createUserMutation(
			[
				'username' => $username,
				'email'    => $email,
			]
		);

		codecept_debug( $actual );

		$expected = [
			'createUser' => [
				'user' => [
					'firstName' => $this->first_name,
					'lastName'  => $this->last_name,
					'roles'     => [
						'nodes' => [
							[
								'name' => 'administrator',
							],
						],
					],
					'email'     => $email,
					'username'  => $username,
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	public function testPreventDuplicateUsernames(): void {

		wp_set_current_user( $this->admin );

		$username = 'duplicateUsername';

		$this->factory->user->create(
			[
				'user_login' => $username,
			]
		);

		$second_user = $this->createUserMutation(
			[
				'username' => $username,
				'email'    => 'secondUsername@test.com',
			]
		);

		$this->assertArrayHasKey( 'errors', $second_user );
		$this->assertEquals( 'Sorry, that username already exists!', $second_user['errors'][0]['message'] );
	}

	public function testPreventDuplicateEmails(): void {

		wp_set_current_user( $this->admin );

		$email = 'duplicateEmailAddress@test.com';

		$this->factory->user->create(
			[
				'user_email' => $email,
			]
		);

		$second_user = $this->createUserMutation(
			[
				'username' => 'testDuplicateEmail2',
				'email'    => $email,
			]
		);

		$this->assertArrayHasKey( 'errors', $second_user );
		$this->assertEquals( 'Sorry, that email address is already used!', $second_user['errors'][0]['message'] );
	}

	public function testInvalidEmailAddress(): void {

		wp_set_current_user( $this->admin );

		$user = $this->createUserMutation(
			[
				'username' => 'testInvalidEmail',
				'email'    => 'notanemail',
			]
		);

		$this->assertEquals( $user['errors'][0]['message'], 'The email address you are trying to use is invalid' );
	}

	public function testUpdateUser(): void {

		wp_set_current_user( $this->admin );

		$user_login = 'test_user_update';
		$user_email = 'testUserUpdate@test.com';
		$user_role  = 'editor';
		$first_name = 'Test';
		$last_name  = 'User';

		$args = [
			'user_pass'  => null,
			'user_login' => $user_login,
			'user_email' => $user_email,
			'first_name' => $first_name,
			'last_name'  => $last_name,
			'role'       => $user_role,
		];

		$user_id = $this->factory->user->create( $args );
		$guid    = \GraphQLRelay\Relay::toGlobalId( 'user', $user_id );

		$user_object = get_user_by( 'ID', $user_id );

		$this->assertEquals( $user_object->user_login, $user_login );
		$this->assertEquals( $user_object->user_email, $user_email );
		$this->assertEquals( $user_object->roles[0], $user_role );
		$this->assertEquals( $user_object->first_name, $first_name );
		$this->assertEquals( $user_object->last_name, $last_name );

		$query = '
		mutation updateUser($input:UpdateUserInput!) {
			updateUser(input:$input){
				user{
					firstName
					lastName
					roles {
						nodes {
							name
						}
					}
					username
					email
					databaseId
					id
				}
			}
		}
		';

		$updated_email     = 'testUserUpdated@test.com';
		$updated_firstname = 'Testupdate';
		$updated_lastname  = 'Updatetest';

		// Test with no id
		$variables = [
			'input' => [
				'id'        => '',
				'email'     => $updated_email,
				'firstName' => $updated_firstname,
				'lastName'  => $updated_lastname,
				'roles'     => [
					'administrator',
				],
			],
		];

		$actual = graphql( compact( 'query', 'variables' ) );
		$this->assertArrayHasKey( 'errors', $actual );

		// Test with bad id
		$variables['input']['id'] = 999999;

		$actual = graphql( compact( 'query', 'variables' ) );
		$this->assertArrayHasKey( 'errors', $actual );

		// Test with database ID.
		$variables['input']['id'] = $user_id;

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$expected = [
			'updateUser' => [
				'user' => [
					'firstName'  => $updated_firstname,
					'lastName'   => $updated_lastname,
					'roles'      => [
						'nodes' => [
							[
								'name' => 'administrator',
							],
						],
					],
					'username'   => $user_login,
					'email'      => $updated_email,
					'databaseId' => $user_id,
					'id'         => $guid,
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );

		// Test with global ID.
		$updated_email = 'testUserUpdated2@test.com';

		$variables['input'] = [
			'id'    => $guid,
			'email' => $updated_email,
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );
		$this->assertEquals( $guid, $actual['data']['updateUser']['user']['id'] );
		$this->assertEquals( $user_id, $actual['data']['updateUser']['user']['databaseId'] );
		$this->assertEquals( $updated_email, $actual['data']['updateUser']['user']['email'] );
	}

	public function testUpdateUserDoesNotChangePasswordWhenNotProvided(): void {
		wp_set_current_user( $this->admin );

		$user_login    = 'test_user_password_update';
		$user_email    = 'testUserPasswordUpdate@test.com';
		$original_pass = 'originalPassword123';
		$user_role     = 'editor';

		// Create a user with a known password
		$user_id = $this->factory->user->create(
			[
				'user_login' => $user_login,
				'user_email' => $user_email,
				'user_pass'  => $original_pass,
				'role'       => $user_role,
			]
		);

		// Verify we can authenticate with the original password
		wp_set_current_user( 0 );
		$authenticated_user = wp_authenticate( $user_login, $original_pass );
		$this->assertNotInstanceOf( \WP_Error::class, $authenticated_user, 'User should be able to authenticate with original password before update' );
		$this->assertEquals( $user_id, $authenticated_user->ID );

		// Set admin user again for the mutation
		wp_set_current_user( $this->admin );

		$query = '
		mutation updateUser($input:UpdateUserInput!) {
			updateUser(input:$input){
				user{
					id
					databaseId
					username
					email
				}
			}
		}
		';

		// Update user WITHOUT providing password field
		$variables = [
			'input' => [
				'id'        => $user_id,
				'lastName'  => 'UpdatedLastName',
			],
		];

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		// Verify mutation succeeded
		$this->assertArrayNotHasKey( 'errors', $actual, 'Mutation should succeed without errors' );
		$this->assertEquals( $user_id, $actual['data']['updateUser']['user']['databaseId'] );

		// Verify password has NOT changed by trying to authenticate with original password
		wp_set_current_user( 0 );
		$authenticated_user_after = wp_authenticate( $user_login, $original_pass );
		$this->assertNotInstanceOf( \WP_Error::class, $authenticated_user_after, 'User should still be able to authenticate with original password after update without password field' );
		$this->assertEquals( $user_id, $authenticated_user_after->ID );
	}

	public function testDeleteUserWithoutCapability(): void {

		$username = 'user_to_delete_without_capability';

		$user_id = $this->factory->user->create(
			[
				'role'       => 'subscriber',
				'user_login' => $username,
			]
		);

		$guid = \GraphQLRelay\Relay::toGlobalId( 'user', $user_id );

		$query = '
		mutation deleteUser($input:DeleteUserInput!) {
			deleteUser(input:$input){
				user{
					username
					databaseId
					id
				}
			}
		}
		';

		$variables = [
			'input' => [
				'id' => $guid,
			],
		];

		$actual = graphql( compact( 'query', 'variables' ) );

		$this->assertEquals( 'Sorry, you are not allowed to delete users.', $actual['errors'][0]['message'] );

		$user_obj_after_delete = get_user_by( 'id', $user_id );

		/**
		 * Make sure the user didn't actually get deleted.
		 */
		$this->assertNotEquals( false, $user_obj_after_delete );
	}

	public function testDeleteUserWithCapability(): void {

		wp_set_current_user( $this->admin );

		$username = 'user_to_delete_with_capability';

		$query = '
		mutation deleteUser($input:DeleteUserInput!) {
			deleteUser(input:$input){
				deletedId
				user {
					username
					databaseId
					id
				}
			}
		}
		';

		// Test with no Id
		$variables = [
			'input' => [
				'id' => '',
			],
		];

		$actual = graphql( compact( 'query', 'variables' ) );

		$this->assertArrayHasKey( 'errors', $actual );

		// Test with bad Id
		$variables['input']['id'] = 999999;

		$actual = graphql( compact( 'query', 'variables' ) );

		$this->assertArrayHasKey( 'errors', $actual );

		// Test with databaseId
		$user_id = $this->factory->user->create(
			[
				'role'       => 'subscriber',
				'user_login' => $username,
			]
		);

		$guid = \GraphQLRelay\Relay::toGlobalId( 'user', $user_id );

		$variables['input']['id'] = $user_id;

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$expected = [
			'deleteUser' => [
				'deletedId' => $guid,
				'user'      => [
					'username'   => $username,
					'databaseId' => $user_id,
					'id'         => $guid,
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );

		$user_obj_after_delete = get_user_by( 'id', $user_id );

		/**
		 * Make sure the user actually got deleted.
		 */
		$this->assertEquals( false, $user_obj_after_delete );

		// Test with global Id
		$user_id = $this->factory->user->create(
			[
				'role'       => 'subscriber',
				'user_login' => $username,
			]
		);

		$guid = \GraphQLRelay\Relay::toGlobalId( 'user', $user_id );

		$variables['input']['id'] = $guid;

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$expected = [
			'deleteUser' => [
				'deletedId' => $guid,
				'user'      => [
					'username'   => $username,
					'databaseId' => $user_id,
					'id'         => $guid,
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );

		$user_obj_after_delete = get_user_by( 'id', $user_id );

		/**
		 * Make sure the user actually got deleted.
		 */
		$this->assertEquals( false, $user_obj_after_delete );
	}

	public function testDeleteUserWithReassign(): void {

		wp_set_current_user( $this->admin );

		$username = 'user_to_delete_with_reassign';

		$query = '
		mutation deleteUser($input:DeleteUserInput!) {
			deleteUser(input:$input){
				user {
					databaseId
				}
			}
		}
		';

		// Test with no Id
		$user_id = $this->factory->user->create(
			[
				'role'       => 'subscriber',
				'user_login' => $username,
			]
		);

		$post = $this->factory()->post->create(
			[
				'post_author' => $user_id,
			]
		);

		// Test with bad id.
		$variables = [
			'input' => [
				'reassignId' => 999999,
				'id'         => $user_id,
			],
		];

		$actual = graphql( compact( 'query', 'variables' ) );

		$this->assertArrayHasKey( 'errors', $actual );

		// Test with databaseId
		$variables['input']['reassignId'] = $this->admin;

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertEquals( $user_id, $actual['data']['deleteUser']['user']['databaseId'] );

		$post_obj_after_delete = get_post( $post );

		// Make sure the user actually got reassigned.
		$this->assertEquals( $this->admin, $post_obj_after_delete->post_author );

		// Test with global Id
		$user_id = $this->factory->user->create(
			[
				'role'       => 'subscriber',
				'user_login' => $username,
			]
		);
		wp_update_post(
			[
				'ID'          => $post,
				'post_author' => $user_id,
			]
		);

		$this->assertEquals( $user_id, get_post( $post )->post_author );

		$guid = \GraphQLRelay\Relay::toGlobalId( 'user', $this->admin );

		$variables['input']['id']         = $user_id;
		$variables['input']['reassignId'] = $guid;

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$this->assertEquals( $user_id, $actual['data']['deleteUser']['user']['databaseId'] );

		$post_obj_after_delete = get_post( $post );

		// Make sure the user actually got reassigned.
		$this->assertEquals( $this->admin, $post_obj_after_delete->post_author );
	}

	public function testCreateUserWithExtraFields(): void {

		$username    = 'userwithextrafields';
		$email       = 'userWithExtraFields@test.com';
		$nicename    = 'user NiceName';
		$url         = 'http://wpgraphql.com';
		$date        = date( 'Y-m-d H:i:s' );
		$displayName = 'User Display Name';
		$nickname    = 'User Nickname';
		$description = 'User Description';
		$locale      = 'en';

		wp_set_current_user( $this->admin );

		$variables = [
			'input' => [
				'firstName'   => $this->first_name,
				'lastName'    => $this->last_name,
				'username'    => $username,
				'email'       => $email,
				'password'    => 'somePassword',
				'websiteUrl'  => $url,
				'nicename'    => $nicename,
				'displayName' => $displayName,
				'nickname'    => $nickname,
				'description' => $description,
				'registered'  => $date,
				'locale'      => $locale,
				'roles'       => [
					'administrator',
				],
			],
		];

		$query = '
		mutation createAndGetUser( $input:CreateUserInput! ) {
			createUser( input: $input ) {
				user {
					firstName
					lastName
					email
					username
					nicename
					name
					nickname
					description
					locale
				}
			}
		}
		';

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$expected = [
			'createUser' => [
				'user' => [
					'firstName'   => $this->first_name,
					'lastName'    => $this->last_name,
					'email'       => $email,
					'username'    => $username,
					'nicename'    => strtolower( str_ireplace( ' ', '-', $nicename ) ),
					'name'        => $displayName,
					'nickname'    => $nickname,
					'description' => $description,
					'locale'      => $locale,
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	public function testCreateUserWithoutRoles(): void {

		$query = '
		mutation createUserWithoutRoles( $input:CreateUserInput! ) {
			createUser( input: $input ) {
				user {
					firstName
					lastName
					username
				}
			}
		}
		';

		$variables = [
			'input' => [
				'firstName' => $this->first_name,
				'lastName'  => $this->last_name,
				'username'  => 'createuserwithoutroles',
				'email'     => 'createuserwithoutroles@test.com', // Email required for multisite
			],
		];

		wp_set_current_user( $this->admin );

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		$expected = [
			'createUser' => [
				'user' => [
					'firstName' => $this->first_name,
					'lastName'  => $this->last_name,
					'username'  => 'createuserwithoutroles',
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	public function testUpdateUserWithInvalidRole(): void {

		$query = '
		mutation updateUserWithInvalidRole( $input:UpdateUserInput! ) {
			updateUser( input: $input )	{
				user {
					id
					name
				}
			}
		}
		';

		$variables = [
			'input' => [
				'id'    => \GraphQLRelay\Relay::toGlobalId( 'user', $this->author ),
				'roles' => [
					'invalidRole',
				],
			],
		];

		wp_set_current_user( $this->admin );

		$actual = graphql( compact( 'query', 'variables' ) );

		codecept_debug( $actual );

		$this->assertArrayHasKey( 'errors', $actual );
		$error_message = $actual['errors'][0]['message'];
		$valid_messages = [
			'Sorry, you are not allowed to give this the following role: invalidRole.',
			'The role invalidRole does not exist',
			'Internal server error',
		];
		$this->assertContains( $error_message, $valid_messages, "Unexpected error message: {$error_message}" );
	}

	/**
	 * A caller who can edit users but is not permitted to grant the administrator role
	 * (its editable_roles are constrained, e.g. by multisite or a role-management plugin)
	 * must not be able to escalate an existing user to administrator by placing that role
	 * first in the roles array.
	 *
	 * The `role` shortcut in UserMutation::prepare_user_object() feeds roles[0] straight to
	 * wp_update_user(), which applies it before verify_user_role() runs, so the privileged
	 * role would persist even though the mutation then reports an error. Regression for
	 * GHSA-66rg.
	 */
	public function testUpdateUserCannotEscalateRoleThroughFirstRoleShortcut(): void {

		$query = '
		mutation updateUser( $input:UpdateUserInput! ) {
			updateUser( input: $input ) {
				user {
					id
				}
			}
		}
		';

		$variables = [
			'input' => [
				'id'    => \GraphQLRelay\Relay::toGlobalId( 'user', $this->subscriber ),
				'roles' => [
					'administrator',
				],
			],
		];

		wp_set_current_user( $this->admin );

		// Constrain the current user so they are not allowed to assign the administrator
		// role. This is the canonical WordPress mechanism (used by multisite and role
		// plugins) for limiting which roles a user may grant.
		$remove_admin_role = static function ( $roles ) {
			unset( $roles['administrator'] );
			return $roles;
		};
		add_filter( 'editable_roles', $remove_admin_role );

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		remove_filter( 'editable_roles', $remove_admin_role );

		codecept_debug( $actual );

		// The mutation must reject the disallowed role.
		$this->assertArrayHasKey( 'errors', $actual );

		// And critically, the target user must NOT have been escalated to administrator.
		$updated = get_userdata( $this->subscriber );
		$this->assertNotContains(
			'administrator',
			(array) $updated->roles,
			'A user must not be escalated to administrator via the roles[0] shortcut when the caller cannot grant that role.'
		);
	}

	/**
	 * The same escalation must be impossible through createUser: a caller who cannot grant
	 * the administrator role must not be able to create an administrator by placing that role
	 * first in the roles array. Regression for GHSA-66rg.
	 */
	public function testCreateUserCannotEscalateRoleThroughFirstRoleShortcut(): void {

		$query = '
		mutation createUser( $input:CreateUserInput! ) {
			createUser( input: $input ) {
				user {
					id
				}
			}
		}
		';

		$variables = [
			'input' => [
				'username' => 'privesc_create',
				'email'    => 'privesc_create@test.com',
				'roles'    => [
					'administrator',
				],
			],
		];

		wp_set_current_user( $this->admin );

		$remove_admin_role = static function ( $roles ) {
			unset( $roles['administrator'] );
			return $roles;
		};
		add_filter( 'editable_roles', $remove_admin_role );

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		remove_filter( 'editable_roles', $remove_admin_role );

		codecept_debug( $actual );

		// The mutation must reject the disallowed role.
		$this->assertArrayHasKey( 'errors', $actual );

		// And no administrator may have been created as a side effect.
		$created  = get_user_by( 'login', 'privesc_create' );
		$is_admin = $created && in_array( 'administrator', (array) $created->roles, true );
		$this->assertFalse(
			$is_admin,
			'createUser must not persist an administrator role the caller is not allowed to grant.'
		);
	}

	/**
	 * Role validation must be atomic across the whole roles array: if any requested role is
	 * disallowed, none of them may be applied, even a role earlier in the array that the caller
	 * is allowed to grant. This proves the up-front, whole-array rejection rather than the
	 * previous behavior where roles[0] was written before the later roles were validated.
	 * Regression for GHSA-66rg.
	 */
	public function testUpdateUserRoleValidationIsAtomicAcrossTheArray(): void {

		$query = '
		mutation updateUser( $input:UpdateUserInput! ) {
			updateUser( input: $input ) {
				user {
					id
				}
			}
		}
		';

		// The subscriber starts with the "subscriber" role. We request "editor" (which the
		// caller IS allowed to grant) followed by "administrator" (which they are NOT). Because
		// one role is disallowed, neither may be applied.
		$variables = [
			'input' => [
				'id'    => \GraphQLRelay\Relay::toGlobalId( 'user', $this->subscriber ),
				'roles' => [
					'editor',
					'administrator',
				],
			],
		];

		wp_set_current_user( $this->admin );

		$remove_admin_role = static function ( $roles ) {
			unset( $roles['administrator'] );
			return $roles;
		};
		add_filter( 'editable_roles', $remove_admin_role );

		$actual = $this->graphql( compact( 'query', 'variables' ) );

		remove_filter( 'editable_roles', $remove_admin_role );

		codecept_debug( $actual );

		// The mutation must reject the disallowed role.
		$this->assertArrayHasKey( 'errors', $actual );

		// Neither the disallowed role NOR the allowed-but-not-applied role may have landed:
		// the user must be left with only their original role.
		$updated = get_userdata( $this->subscriber );
		$this->assertNotContains( 'administrator', (array) $updated->roles, 'The disallowed role must not be applied.' );
		$this->assertNotContains( 'editor', (array) $updated->roles, 'A grantable role earlier in the array must not be applied when a later role is rejected.' );
		$this->assertContains( 'subscriber', (array) $updated->roles, 'The user must retain their original role when the update is rejected.' );
	}

	public function registerUserMutation( $args ) {

		$query = '
		mutation registerUser($input:RegisterUserInput!) {
			registerUser(input:$input) {
				user {
					name
					slug
				}
			}
		}';

		$variables = [
			'input' => [
				'username' => $args['username'],
				'email'    => $args['email'],
			],
		];

		if ( ! empty( $args['password'] ) ) {
			$variables['input']['password'] = $args['password'];
		}

		return graphql( compact( 'query', 'variables' ) );
	}

	public function testRegisterUserWithRegistrationDisabled(): void {

		/**
		 * Disable new user registration.
		 */
		update_option( 'users_can_register', 0 );

		/**
		 * Run the mutation.
		 */
		$actual = $this->registerUserMutation(
			[
				'username' => 'userDoesNotExist',
				'email'    => 'emailDoesNotExist@test.com',
			]
		);

		/**
		 * We're asserting that this will properly return an error
		 * because registration is disabled.
		 */
		$this->assertNotEmpty( $actual['errors'] );
	}

	public function testRegisterUserWithRegistrationEnabled(): void {

		$username = 'userDoesNotExist';
		$email    = 'emailDoesNotExist@test.com';

		/**
		 * Enable new user registration.
		 */
		if ( is_multisite() ) {
			// multisite doesn't like uppercase letters in usernames 🤷‍️
			$username = strtolower( $username );
			update_site_option( 'registration', 'user' );
		} else {
			update_option( 'users_can_register', 1 );
		}

		/**
		 * Run the mutation.
		 */
		$actual = $this->registerUserMutation(
			[
				'username' => $username,
				'email'    => $email,
			]
		);

		$expected = [
			'registerUser' => [
				'user' => [
					'name' => $username,
					'slug' => strtolower( $username ),
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	public function resetUserPasswordMutation( $args ) {

		$query = '
		mutation resetUserPassword($input:ResetUserPasswordInput!) {
			resetUserPassword(input:$input){
				user {
					username
					email
					roles {
						nodes {
							name
						}
					}
				}
			}
		}';

		$variables = [
			'input' => [
				'key'      => $args['key'],
				'login'    => $args['login'],
				'password' => $args['password'],
			],
		];

		return $this->graphql( compact( 'query', 'variables' ) );
	}

	public function testResetUserPasswordWithInvalidLoginAndKey(): void {

		$args = [
			'login'    => 'invalidLogin',
			'key'      => 'invalidKey',
			'password' => 'newPassword123',
		];

		$actual = $this->resetUserPasswordMutation( $args );

		/**
		 * We're asserting that this will properly return an error
		 * because an invalid login and reset key were provided.
		 */
		$this->assertNotEmpty( $actual['errors'] );
	}

	public function testResetUserPasswordWithInvalidKey(): void {

		$user  = get_userdata( $this->subscriber );
		$login = $user->user_login;

		$args = [
			'key'      => 'invalidKey',
			'login'    => $login,
			'password' => 'newPassword123',
		];

		$actual = $this->resetUserPasswordMutation( $args );

		/**
		 * We're asserting that this will properly return an error
		 * because an invalid reset key was provided.
		 */
		$this->assertNotEmpty( $actual['errors'] );
	}

	public function testResetUserPasswordResponse(): void {

		$user         = get_userdata( $this->subscriber );
		$key          = get_password_reset_key( $user );
		$login        = $user->user_login;
		$email        = $user->user_email;
		$roles        = $user->roles;
		$new_password = 'newPassword123';

		$args = [
			'key'      => $key,
			'login'    => $login,
			'password' => $new_password,
		];

		// Ensure user is logged out
		wp_set_current_user( 0 );

		$actual = $this->resetUserPasswordMutation( $args );

		$role_nodes = [];
		foreach ( $roles as $role ) {
			$role_nodes[] = [
				'name' => $role,
			];
		}

		$expected = [
			'resetUserPassword' => [
				'user' => [
					'username' => $login,
					'email'    => $email,
					'roles'    => [
						'nodes' => $role_nodes,
					],
				],
			],
		];

		$this->assertEquals( $expected, $actual['data'] );
	}

	public function testResetUserPassword(): void {

		/**
		 * Initialize old password to ensure it's different from
		 * what we're resetting it to.
		 */
		wp_set_password( 'oldPassword123', $this->subscriber );

		$user         = get_userdata( $this->subscriber );
		$key          = get_password_reset_key( $user );
		$login        = $user->user_login;
		$new_password = 'newPassword123';

		$args = [
			'key'      => $key,
			'login'    => $login,
			'password' => $new_password,
		];

		$this->resetUserPasswordMutation( $args );

		// Try to authenticate user using new password.
		wp_set_current_user( 0 );

		$authenticated_user   = wp_authenticate( $login, $new_password );
		$was_reset_successful = ! is_wp_error( $authenticated_user );

		/**
		 * Assert that password was successfully reset.
		 */
		$this->assertTrue( $was_reset_successful );
	}

	/**
	 * Counts the emails a callable causes to be sent.
	 *
	 * @param callable $callback The code to run.
	 */
	protected function countEmailsSentBy( callable $callback ): int {
		$sent    = 0;
		$counter = static function () use ( &$sent ) {
			++$sent;
			return true; // short-circuit wp_mail so nothing is actually delivered
		};

		add_filter( 'pre_wp_mail', $counter, 10, 2 );
		$callback();
		remove_filter( 'pre_wp_mail', $counter, 10 );

		return $sent;
	}

	/**
	 * Makes wp_mail() report a successful send for the rest of the test.
	 *
	 * The test site's domain has no dot, so the default From address is invalid and a real
	 * wp_mail() call fails. Tests of the success path need the send to succeed.
	 */
	protected function stubSuccessfulEmailSend(): void {
		add_filter( 'pre_wp_mail', '__return_true' );
	}

	/**
	 * Hardening for GHSA-f5f8-v768-93c8. One operation can invoke the mutation many
	 * times with aliases, and the request layer's batch limit counts batch entries
	 * rather than aliases, so it cannot see them. Without a limit in the resolver,
	 * a single unauthenticated request sends an email per alias.
	 */
	public function testAliasedPasswordResetsSendOneEmailPerRequest(): void {
		$username = get_userdata( $this->subscriber )->user_login;

		$query = '
		mutation {
			a: sendPasswordResetEmail( input: { username: "' . $username . '" } ) { success }
			b: sendPasswordResetEmail( input: { username: "' . $username . '" } ) { success }
			c: sendPasswordResetEmail( input: { username: "' . $username . '" } ) { success }
		}
		';

		$actual = null;
		$sent   = $this->countEmailsSentBy(
			function () use ( $query, &$actual ): void {
				$actual = $this->graphql( [ 'query' => $query ] );
			}
		);

		$this->assertSame( 1, $sent, 'Three aliases must send one email, not three' );
		$this->assertCount( 2, $actual['errors'], 'The two surplus aliases must be rejected rather than silently dropped' );
	}

	/**
	 * The limit must not become the enumeration oracle it is meant to prevent. If
	 * the count were kept when an email is *sent* rather than when the mutation is
	 * *invoked*, the surplus aliases would error only for accounts that exist, and
	 * the error itself would answer "does this account exist".
	 */
	public function testAliasLimitBehavesTheSameForAccountsThatDoNotExist(): void {
		$username = get_userdata( $this->subscriber )->user_login;

		$aliased = function ( string $who ) {
			return $this->graphql(
				[
					'query' => '
					mutation {
						a: sendPasswordResetEmail( input: { username: "' . $who . '" } ) { success }
						b: sendPasswordResetEmail( input: { username: "' . $who . '" } ) { success }
					}
					',
				]
			);
		};

		$exists  = $aliased( $username );
		$missing = $aliased( 'no-such-user-at-all' );

		$messages = static function ( array $result ): array {
			return array_map(
				static function ( $error ) {
					return $error['message'];
				},
				$result['errors'] ?? []
			);
		};

		$this->assertSame( $messages( $exists ), $messages( $missing ), 'The alias limit must produce identical errors either way' );
		$this->assertSame( $exists['data'], $missing['data'], 'The payload must be identical either way' );
	}

	/**
	 * The limit is per request, so ordinary use is unaffected: a user who asks for
	 * a reset twice, or an administrator resending one, still gets an email each
	 * time. Only piling them into a single request is limited.
	 */
	public function testSeparateRequestsEachSendAnEmail(): void {
		$username = get_userdata( $this->subscriber )->user_login;

		$sent = $this->countEmailsSentBy(
			function () use ( $username ): void {
				$this->sendPasswordResetEmailMutation( $username );
				$this->sendPasswordResetEmailMutation( $username );
			}
		);

		$this->assertSame( 2, $sent, 'Separate requests must not be throttled against each other' );
	}

	/**
	 * The limit is filterable, so a site that genuinely wants several per request
	 * can raise it.
	 */
	public function testAliasLimitIsFilterable(): void {
		$username = get_userdata( $this->subscriber )->user_login;

		add_filter(
			'graphql_allowed_password_reset_emails_per_request',
			static function () {
				return 3;
			}
		);

		$sent = $this->countEmailsSentBy(
			function () use ( $username ): void {
				$this->graphql(
					[
						'query' => '
						mutation {
							a: sendPasswordResetEmail( input: { username: "' . $username . '" } ) { success }
							b: sendPasswordResetEmail( input: { username: "' . $username . '" } ) { success }
						}
						',
					]
				);
			}
		);

		remove_all_filters( 'graphql_allowed_password_reset_emails_per_request' );

		$this->assertSame( 2, $sent, 'Raising the limit must allow more emails in one request' );
	}

	public function sendPasswordResetEmailMutation( $username ) {
		$query = '
		mutation sendPasswordResetEmail( $input:SendPasswordResetEmailInput! ) {
			sendPasswordResetEmail( input: $input ) {
				user {
					databaseId
				}
				success
			}
		}
		';

		$variables = [
			'input' => [
				'username' => $username,
			],
		];

		return $this->graphql( compact( 'query', 'variables' ) );
	}

	public function testSendPasswordResetEmailWithInvalidUsername(): void {
		$username = 'userDoesNotExist';

		// A caller who can list users can already enumerate accounts, so they are told the reason.
		wp_set_current_user( $this->admin );

		$actual = $this->sendPasswordResetEmailMutation( $username );

		// This should return successful with a notice in the log.
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( true, $actual['data']['sendPasswordResetEmail']['success'] );
		$this->assertEquals( 'Invalid username.', $actual['extensions']['debug'][0]['message'] );
		$this->assertEmpty( $actual['data']['sendPasswordResetEmail']['user'] );
	}

	/**
	 * The mutation returns the same payload whether or not the account exists, so that the
	 * response cannot be used to discover who has an account. `extensions.debug` is attached to
	 * every response when debugging is on, anonymous ones included, so the debug output has to be
	 * the same too.
	 *
	 * @see GHSA-6xw5-35v5-2886
	 */
	public function testSendPasswordResetEmailDebugOutputDoesNotRevealWhetherAnAccountExists(): void {
		$subscriber = get_userdata( $this->subscriber );

		$targets = [
			'an account that does not exist' => 'userDoesNotExist',
			'an email that does not exist'   => 'nobody@example.test',
			'an existing username'           => $subscriber->user_login,
			'an existing email'              => $subscriber->user_email,
		];

		wp_set_current_user( 0 );

		$debug = [];

		foreach ( $targets as $label => $username ) {
			$actual = $this->sendPasswordResetEmailMutation( $username );

			$this->assertArrayNotHasKey( 'errors', $actual, sprintf( 'The mutation must succeed for %s.', $label ) );
			$this->assertTrue( $actual['data']['sendPasswordResetEmail']['success'], sprintf( 'The mutation must report success for %s.', $label ) );

			$debug[ $label ] = wp_json_encode( $actual['extensions']['debug'] ?? [] );
		}

		$this->assertCount(
			1,
			array_unique( $debug ),
			'An anonymous caller must get the same debug output whether or not the account exists: ' . wp_json_encode( $debug )
		);
	}

	/**
	 * A site that wants the reason in its public debug output can lower the capability.
	 *
	 * @see GHSA-6xw5-35v5-2886
	 */
	public function testSendPasswordResetEmailDebugCapabilityIsFilterable(): void {
		$lower_capability = static function () {
			return 'read';
		};
		add_filter( 'graphql_password_reset_debug_capability', $lower_capability );

		try {
			wp_set_current_user( $this->subscriber );

			$actual = $this->sendPasswordResetEmailMutation( 'userDoesNotExist' );

			$this->assertArrayNotHasKey( 'errors', $actual );
			$this->assertEquals( 'Invalid username.', $actual['extensions']['debug'][0]['message'] );
		} finally {
			remove_filter( 'graphql_password_reset_debug_capability', $lower_capability );
		}
	}

	/**
	 * The other two debug_reason() call sites are reached only after the account has been
	 * found, so a message on either proves the account exists. That is the enumeration
	 * oracle of GHSA-6xw5-35v5-2886 with its polarity reversed: silence would mean no
	 * account, a message would mean there is one. Each is pinned in both directions, silent
	 * for a caller who is not entitled to the reason and reported for one who is.
	 *
	 * This covers the key-generation branch. get_password_reset_key() returns a WP_Error
	 * when resets are not allowed for the account.
	 *
	 * @see GHSA-6xw5-35v5-2886
	 */
	public function testPasswordResetKeyFailureIsNotReportedToCallersWhoCannotListUsers(): void {
		$username = get_userdata( $this->subscriber )->user_login;

		add_filter( 'allow_password_reset', '__return_false' );

		try {
			wp_set_current_user( 0 );

			$anonymous = $this->sendPasswordResetEmailMutation( $username );

			$this->assertArrayNotHasKey( 'errors', $anonymous );
			$this->assertTrue( $anonymous['data']['sendPasswordResetEmail']['success'], 'The payload must look the same as a successful send.' );
			$this->assertEmpty(
				$anonymous['extensions']['debug'] ?? [],
				'A failure that can only happen for an account that exists must not be reported to an anonymous caller.'
			);

			// A caller who can already enumerate accounts is told what went wrong.
			wp_set_current_user( $this->admin );

			$entitled = $this->sendPasswordResetEmailMutation( $username );

			$this->assertSame(
				'Unable to generate a password reset key.',
				$entitled['extensions']['debug'][0]['message'] ?? null,
				'A caller who holds list_users must still be told why no email was sent.'
			);
		} finally {
			remove_filter( 'allow_password_reset', '__return_false' );
		}
	}

	/**
	 * The same for the send branch. wp_mail() is short-circuited with a WP_Error through
	 * `pre_wp_mail`, which is the reachable shape of this branch: core's wp_mail() returns
	 * `false` when sending fails, so `is_wp_error()` is true only when something has
	 * replaced the send, as a mail plugin or a host integration does.
	 *
	 * @see GHSA-6xw5-35v5-2886
	 */
	public function testEmailSendFailureIsNotReportedToCallersWhoCannotListUsers(): void {
		$username  = get_userdata( $this->subscriber )->user_login;
		$fail_mail = static function () {
			return new \WP_Error( 'wp_mail_failed', 'mail() is disabled on this host' );
		};

		add_filter( 'pre_wp_mail', $fail_mail );

		try {
			wp_set_current_user( 0 );

			$anonymous = $this->sendPasswordResetEmailMutation( $username );

			$this->assertArrayNotHasKey( 'errors', $anonymous );
			$this->assertTrue( $anonymous['data']['sendPasswordResetEmail']['success'], 'The payload must look the same as a successful send.' );
			$this->assertEmpty(
				$anonymous['extensions']['debug'] ?? [],
				'A send failure only happens for an account that exists, so it must not be reported to an anonymous caller.'
			);

			wp_set_current_user( $this->admin );

			$entitled = $this->sendPasswordResetEmailMutation( $username );

			$this->assertStringContainsString(
				'The email could not be sent.',
				$entitled['extensions']['debug'][0]['message'] ?? '',
				'A caller who holds list_users must still be told why no email was sent.'
			);
		} finally {
			remove_filter( 'pre_wp_mail', $fail_mail );
		}
	}

	/**
	 * Core's wp_mail() reports a failed send by returning `false`, so that has to count as a
	 * failure too. It is treated like any other: invisible to a caller who cannot list users,
	 * and explained to one who can.
	 *
	 * @see GHSA-6xw5-35v5-2886
	 */
	public function testEmailSendReturningFalseIsReportedAsAFailure(): void {
		$username = get_userdata( $this->subscriber )->user_login;

		add_filter( 'pre_wp_mail', '__return_false' );

		try {
			wp_set_current_user( 0 );

			$anonymous = $this->sendPasswordResetEmailMutation( $username );

			$this->assertArrayNotHasKey( 'errors', $anonymous );
			$this->assertTrue( $anonymous['data']['sendPasswordResetEmail']['success'], 'The payload must look the same as a successful send.' );
			$this->assertEmpty( $anonymous['extensions']['debug'] ?? [] );

			wp_set_current_user( $this->admin );

			$entitled = $this->sendPasswordResetEmailMutation( $username );

			$this->assertTrue( $entitled['data']['sendPasswordResetEmail']['success'] );
			$this->assertNull( $entitled['data']['sendPasswordResetEmail']['user'], 'No user is returned when no email was sent.' );
			$this->assertStringContainsString( 'The email could not be sent.', $entitled['extensions']['debug'][0]['message'] ?? '' );
		} finally {
			remove_filter( 'pre_wp_mail', '__return_false' );
		}
	}

	/**
	 * `retrieve_password_message` is documented, here and in core, as not sending the email when
	 * it is filtered to an empty message. Sites use it to turn the email off.
	 */
	public function testEmptyPasswordResetMessageDoesNotSendAnEmail(): void {
		$username = get_userdata( $this->subscriber )->user_login;

		add_filter( 'retrieve_password_message', '__return_empty_string' );

		try {
			wp_set_current_user( 0 );

			$anonymous = null;
			$sent      = $this->countEmailsSentBy(
				function () use ( $username, &$anonymous ): void {
					$anonymous = $this->sendPasswordResetEmailMutation( $username );
				}
			);

			$this->assertSame( 0, $sent );
			$this->assertArrayNotHasKey( 'errors', $anonymous );
			$this->assertTrue( $anonymous['data']['sendPasswordResetEmail']['success'], 'The payload must look the same as a successful send.' );
			$this->assertEmpty( $anonymous['extensions']['debug'] ?? [] );

			wp_set_current_user( $this->admin );

			$entitled = null;
			$sent     = $this->countEmailsSentBy(
				function () use ( $username, &$entitled ): void {
					$entitled = $this->sendPasswordResetEmailMutation( $username );
				}
			);

			$this->assertSame( 0, $sent );
			$this->assertNull( $entitled['data']['sendPasswordResetEmail']['user'], 'No user is returned when no email was sent.' );
			$this->assertStringContainsString( 'The password reset message is empty', $entitled['extensions']['debug'][0]['message'] ?? '' );
		} finally {
			remove_filter( 'retrieve_password_message', '__return_empty_string' );
		}
	}

	public function testSendPasswordResetEmailWithUsername(): void {
		$this->stubSuccessfulEmailSend();

		$user     = get_userdata( $this->subscriber );
		$username = $user->user_login;

		// Test when user is logged out.
		wp_set_current_user( 0 );
		$actual = $this->sendPasswordResetEmailMutation( $username );

		// No debug message means this was a real success.
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( true, $actual['data']['sendPasswordResetEmail']['success'] );
		$this->assertEmpty( $actual['extensions']['debug'] );
		$this->assertEmpty( $actual['data']['sendPasswordResetEmail']['user'] );

		// Test when user has permissions
		wp_set_current_user( $this->admin );

		$actual = $this->sendPasswordResetEmailMutation( $username );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( true, $actual['data']['sendPasswordResetEmail']['success'] );
		// @todo deprecate.
		$this->assertEquals( $this->subscriber, $actual['data']['sendPasswordResetEmail']['user']['databaseId'] );
	}

	public function testSendPasswordResetEmailWithEmail(): void {
		$this->stubSuccessfulEmailSend();

		$user  = get_userdata( $this->subscriber );
		$email = $user->user_email;
		// Run the mutation, passing in a valid email address.
		// Test when user is logged out.
		wp_set_current_user( 0 );
		$actual = $this->sendPasswordResetEmailMutation( $email );

		// No debug message means this was a real success.
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( true, $actual['data']['sendPasswordResetEmail']['success'] );
		$this->assertEmpty( $actual['extensions']['debug'] );
		$this->assertEmpty( $actual['data']['sendPasswordResetEmail']['user'] );

		// Test when user has permissions
		wp_set_current_user( $this->admin );

		$actual = $this->sendPasswordResetEmailMutation( $email );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertEquals( true, $actual['data']['sendPasswordResetEmail']['success'] );
		// @todo deprecate.
		$this->assertEquals( $this->subscriber, $actual['data']['sendPasswordResetEmail']['user']['databaseId'] );
	}

	/**
	 * The deprecated `user` field on the SendPasswordResetEmailPayload must not leak whether an
	 * account exists to unauthenticated callers. Author-class users (those with published posts)
	 * are "public" to the User model, so prior to the fix the field resolved to a full User object
	 * for them while resolving to null for non-existent accounts — an unauthenticated enumeration
	 * oracle keyed on email/login. The field must resolve to null for callers without the
	 * `list_users` capability regardless of whether the account exists.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/security/advisories
	 */
	public function testSendPasswordResetEmailUserFieldDoesNotLeakExistenceToPublic(): void {
		$user     = get_userdata( $this->author );
		$username = $user->user_login;
		$email    = $user->user_email;

		wp_set_current_user( 0 );

		// Existing author-class (public) user, by username.
		$actual = $this->sendPasswordResetEmailMutation( $username );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertTrue( $actual['data']['sendPasswordResetEmail']['success'] );
		$this->assertEmpty( $actual['extensions']['debug'], 'A real account should not produce a debug notice.' );
		$this->assertNull( $actual['data']['sendPasswordResetEmail']['user'], 'The deprecated user field must not expose an existing public user to unauthenticated callers.' );

		// Same existing user, by email.
		$actual = $this->sendPasswordResetEmailMutation( $email );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertTrue( $actual['data']['sendPasswordResetEmail']['success'] );
		$this->assertNull( $actual['data']['sendPasswordResetEmail']['user'], 'The deprecated user field must not expose an existing public user when looked up by email.' );

		// Non-existent account: the response must be indistinguishable from the existing-user case.
		$actual = $this->sendPasswordResetEmailMutation( 'thisUserDoesNotExist' );
		$this->assertTrue( $actual['data']['sendPasswordResetEmail']['success'] );
		$this->assertNull( $actual['data']['sendPasswordResetEmail']['user'], 'A non-existent account must also resolve user to null so the two cases cannot be told apart.' );
	}

	/**
	 * Requesters who can list users retain access to the deprecated `user` field — the fix closes
	 * the enumeration hole without removing the legitimate admin-side utility of the field.
	 */
	public function testSendPasswordResetEmailUserFieldVisibleToCapableUser(): void {
		$this->stubSuccessfulEmailSend();

		$user     = get_userdata( $this->author );
		$username = $user->user_login;

		wp_set_current_user( $this->admin );

		$actual = $this->sendPasswordResetEmailMutation( $username );
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertTrue( $actual['data']['sendPasswordResetEmail']['success'] );
		$this->assertEquals( $this->author, $actual['data']['sendPasswordResetEmail']['user']['databaseId'], 'A user with the list_users capability should still receive the resolved user.' );
	}

	public function testSendPasswordResetEmailActivationKeyWithUsername(): void {
		$user     = get_userdata( $this->subscriber );
		$username = $user->user_login;
		$old_key  = $this->get_user_activation_key( $username );
		// Run the mutation, passing in a valid username.
		$this->sendPasswordResetEmailMutation( $username );
		$new_key = $this->get_user_activation_key( $username );
		/**
		 * Assert that the user activation key in the DB was updated.
		 */
		$this->assertNotEquals( $old_key, $new_key );
	}

	public function testSendPasswordResetEmailActivationKeyWithEmail(): void {
		$user     = get_userdata( $this->subscriber );
		$username = $user->user_login;
		$email    = $user->user_email;
		$old_key  = $this->get_user_activation_key( $username );
		// Run the mutation, passing in a valid email.
		$this->sendPasswordResetEmailMutation( $email );
		$new_key = $this->get_user_activation_key( $username );
		/**
		 * Assert that the user activation key in the DB was updated.
		 */
		$this->assertNotEquals( $old_key, $new_key );
	}

	public function get_user_activation_key( $username ) {
		global $wpdb;

		/**
		 * We can't use the WP_User object here, since it returns the cached
		 * activation key. Run a fresh DB query instead.
		 */
		return $wpdb->get_var( $wpdb->prepare( 'SELECT user_activation_key FROM wp_users WHERE user_login = %s', $username ) );
	}

	public function testSendPasswordResetEmailSentWithUsername(): void {
		$user     = get_userdata( $this->subscriber );
		$username = $user->user_login;
		// Run the mutation, passing in a valid username.
		$email_sent = $this->runSendPasswordResetEmailSentTest( $username );
		/**
		 * Assert that the password reset email was sent (did not fail).
		 */
		$this->assertTrue( $email_sent );
	}

	public function testSendPasswordResetEmailSentWithEmail(): void {
		$user  = get_userdata( $this->subscriber );
		$email = $user->user_email;
		// Run the mutation, passing in a valid email.
		$email_sent = $this->runSendPasswordResetEmailSentTest( $email );
		/**
		 * Assert that the password reset email was sent (did not fail).
		 */
		$this->assertTrue( $email_sent );
	}

	public function runSendPasswordResetEmailSentTest( $mutation_arg ) {
		$email_sent = true;

		$update_email_sent = static function ( $error ) use ( &$email_sent ): void {
			codecept_debug( $error );
			$email_sent = false;
		};
		$update_email_from = static function () {
			return 'valid-email@site.test';
		};

		add_action( 'wp_mail_failed', $update_email_sent );
		add_action( 'wp_mail_from', $update_email_from );

		$this->sendPasswordResetEmailMutation( $mutation_arg );

		remove_action( 'wp_mail_failed', $update_email_sent );
		remove_action( 'wp_mail_from', $update_email_from );

		return $email_sent;
	}

	public function testDisablePasswordChangedEmailsOnRegistration(): void {
		$was_password_change_email_sent = false;

		// If this filter is run, we know the "Password Changed" email is being sent.
		add_filter(
			'password_change_email',
			static function ( $pass_change_email ) use ( &$was_password_change_email_sent ) {
				$was_password_change_email_sent = true;
				return $pass_change_email;
			}
		);

		$this->registerUserMutation(
			[
				'username' => 'password-changed-email-test-user',
				'email'    => 'password-changed-email-test-user@example.com',
				'password' => 'password-changed-email-test-user-password',
			]
		);

	/**
	 * Assert that the "Password Changed" email was not sent when the user was registered.
	 */
	$this->assertFalse( $was_password_change_email_sent );
}

	/**
	 * updateUser looked the account up before checking whether the caller may edit it, so the
	 * error said whether a user ID existed.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/security/advisories/GHSA-5292-vhjr-6cwg
	 */
	public function testUpdateUserDoesNotDiscloseWhichIdsExist(): void {
		$existing = $this->factory()->user->create( [ 'role' => 'author' ] );

		$query = 'mutation updateUser( $id: ID! ) { updateUser( input: { id: $id, firstName: "edited" } ) { user { databaseId } } }';

		wp_set_current_user( 0 );

		$messages = [];

		foreach ( [ 'nonexistent' => 99999999, 'exists' => $existing ] as $label => $id ) {
			$actual = $this->graphql( [ 'query' => $query, 'variables' => [ 'id' => (string) $id ] ] );

			$this->assertArrayHasKey( 'errors', $actual, sprintf( 'An anonymous caller must not update the %s user.', $label ) );
			$messages[ $label ] = $actual['errors'][0]['message'];
		}

		$this->assertCount(
			1,
			array_unique( $messages ),
			'An anonymous caller must get the same response for every user ID: ' . wp_json_encode( $messages )
		);
	}

	/**
	 * The `edit_user` capability resolves from the ID alone, so moving it above the lookup must
	 * not stop someone editing their own account.
	 */
	public function testUpdateUserStillLetsSomeoneEditTheirOwnAccount(): void {
		$subscriber = $this->factory()->user->create( [ 'role' => 'subscriber' ] );

		wp_set_current_user( $subscriber );

		$actual = $this->graphql(
			[
				'query'     => 'mutation updateUser( $id: ID! ) { updateUser( input: { id: $id, firstName: "Mine" } ) { user { databaseId firstName } } }',
				'variables' => [ 'id' => (string) $subscriber ],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual, 'A user must still be able to edit their own account.' );
		$this->assertSame( 'Mine', $actual['data']['updateUser']['user']['firstName'] );
	}
}
