<?php

class SettingsMutationsTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public $clientMutationId;
	public $defaultCategory;
	public $discussionSettingsDefaultCommentStatus;
	public $discussionSettingsDefaultPingStatus;
	public $generalSettingsDateFormat;
	public $generalSettingsDescription;
	public $generalSettingsEmail;
	public $generalSettingsLanguage;
	public $generalSettingsStartOfWeek;
	public $generalSettingsTimeFormat;
	public $generalSettingsTitle;
	public $readingSettingsPostsPerPage;
	public $writingSettingsDefaultCategory;
	public $writingSettingsUseSmilies;
	public $writingSettingsDefaultPostFormat;

	public $update_variables;

	public $subscriber;
	public $subscriber_name;
	public $author;
	public $editor;
	public $author_name;
	public $admin;
	public $admin_name;

	public function setUp(): void {
		// before
		parent::setUp();

		$this->clearSchema();

		$this->subscriber      = $this->factory->user->create(
			[
				'role' => 'subscriber',
			]
		);
		$this->subscriber_name = 'User ' . $this->subscriber;

		$this->author = $this->factory->user->create(
			[
				'role' => 'author',
			]
		);

		$this->editor = $this->factory->user->create(
			[
				'role' => 'editor',
			]
		);

		$this->author_name = 'User ' . $this->author;

		$this->admin      = $this->factory->user->create(
			[
				'role' => 'administrator',
			]
		);
		$this->admin_name = 'User ' . $this->admin;

		/**
		 * Set up the updateSettings variables
		 */
		$this->clientMutationId                       = 'testMutationId';
		$this->discussionSettingsDefaultCommentStatus = 'closed';
		$this->discussionSettingsDefaultPingStatus    = 'closed';
		$this->generalSettingsDateFormat              = 'Y-m-d';
		$this->generalSettingsDescription             = 'Local Testing Site';
		$this->generalSettingsEmail                   = 'hdevore@medianewsgroup.com';
		$this->generalSettingsLanguage                = 'en_US';
		$this->generalSettingsStartOfWeek             = 2;
		$this->generalSettingsTimeFormat              = 'g:i:s a';
		$this->generalSettingsTimezone                = 'America/Denver';
		$this->generalSettingsTitle                   = 'WPGraphQL Site Title';
		$this->readingSettingsPostsPerPage            = 20;
		$this->writingSettingsDefaultCategory         = $this->factory()->category->create();
		$this->writingSettingsDefaultPostFormat       = 'quote';
		$this->writingSettingsUseSmilies              = false;

		/**
		 * Set the createMediaItem mutation input variables
		 */
		if ( is_multisite() ) {
			$this->update_variables = [
				'input' => [
					'clientMutationId'                    => $this->clientMutationId,
					'discussionSettingsDefaultCommentStatus' => $this->discussionSettingsDefaultCommentStatus,
					'discussionSettingsDefaultPingStatus' => $this->discussionSettingsDefaultPingStatus,
					'generalSettingsDateFormat'           => $this->generalSettingsDateFormat,
					'generalSettingsDescription'          => $this->generalSettingsDescription,
					'generalSettingsLanguage'             => $this->generalSettingsLanguage,
					'generalSettingsStartOfWeek'          => $this->generalSettingsStartOfWeek,
					'generalSettingsTimeFormat'           => $this->generalSettingsTimeFormat,
					'generalSettingsTimezone'             => $this->generalSettingsTimezone,
					'generalSettingsTitle'                => $this->generalSettingsTitle,
					'readingSettingsPostsPerPage'         => $this->readingSettingsPostsPerPage,
					'writingSettingsDefaultCategory'      => $this->writingSettingsDefaultCategory,
					'writingSettingsDefaultPostFormat'    => $this->writingSettingsDefaultPostFormat,
					'writingSettingsUseSmilies'           => $this->writingSettingsUseSmilies,
				],
			];
		} else {
			$this->update_variables = [
				'input' => [
					'clientMutationId'                    => $this->clientMutationId,
					'discussionSettingsDefaultCommentStatus' => $this->discussionSettingsDefaultCommentStatus,
					'discussionSettingsDefaultPingStatus' => $this->discussionSettingsDefaultPingStatus,
					'generalSettingsDateFormat'           => $this->generalSettingsDateFormat,
					'generalSettingsDescription'          => $this->generalSettingsDescription,
					'generalSettingsEmail'                => $this->generalSettingsEmail,
					'generalSettingsLanguage'             => $this->generalSettingsLanguage,
					'generalSettingsStartOfWeek'          => $this->generalSettingsStartOfWeek,
					'generalSettingsTimeFormat'           => $this->generalSettingsTimeFormat,
					'generalSettingsTimezone'             => $this->generalSettingsTimezone,
					'generalSettingsTitle'                => $this->generalSettingsTitle,
					'readingSettingsPostsPerPage'         => $this->readingSettingsPostsPerPage,
					'writingSettingsDefaultCategory'      => $this->writingSettingsDefaultCategory,
					'writingSettingsDefaultPostFormat'    => $this->writingSettingsDefaultPostFormat,
					'writingSettingsUseSmilies'           => $this->writingSettingsUseSmilies,
				],
			];
		}

		/**
		* Manually Register a setting for testing
		*
		* This registers a setting as a number to see if it gets the correct type
		* associated with it and returned through WPGraphQL
		*/
		register_setting(
			'Zool',
			'points',
			[
				'type'            => 'number',
				'description'     => __( 'Test how many points we have in Zool.' ),
				'show_in_graphql' => true,
				'default'         => 4.5,
			]
		);
	}

	public function tearDown(): void {
		parent::tearDown();
	}

	/**
	 * This function tests the updateSettings mutation
	 * and is reused throughout the updateSettings tests
	 *
	 * @return array $actual
	 */
	public function updateSettingsMutation() {

		/**
		 * Prepare the updateSettings mutation
		 */
		if ( is_multisite() ) {
			$mutation = '
				mutation updateSettings( $input: UpdateSettingsInput! ){
					updateSettings( input: $input ) {
						clientMutationId
						allSettings {
							discussionSettingsDefaultCommentStatus
							discussionSettingsDefaultPingStatus
							generalSettingsDateFormat
							generalSettingsDescription
							generalSettingsLanguage
							generalSettingsStartOfWeek
							generalSettingsTimeFormat
							generalSettingsTimezone
							generalSettingsTitle
							readingSettingsPostsPerPage
							writingSettingsDefaultCategory
							writingSettingsDefaultPostFormat
							writingSettingsUseSmilies
						}
						discussionSettings {
							defaultCommentStatus
							defaultPingStatus
						}
						generalSettings {
							dateFormat
							description
							language
							startOfWeek
							timeFormat
							timezone
							title
						}
						readingSettings {
							postsPerPage
						}
						writingSettings {
							defaultCategory
							defaultPostFormat
							useSmilies
						}
					}
				}
			';
		} else {
			$mutation = '
				mutation updateSettings( $input: UpdateSettingsInput! ){
					updateSettings( input: $input ) {
						clientMutationId
						allSettings {
							discussionSettingsDefaultCommentStatus
							discussionSettingsDefaultPingStatus
							generalSettingsDateFormat
							generalSettingsDescription
							generalSettingsEmail
							generalSettingsLanguage
							generalSettingsStartOfWeek
							generalSettingsTimeFormat
							generalSettingsTimezone
							generalSettingsTitle
							generalSettingsUrl
							readingSettingsPostsPerPage
							writingSettingsDefaultCategory
							writingSettingsDefaultPostFormat
							writingSettingsUseSmilies
						}
						discussionSettings {
							defaultCommentStatus
							defaultPingStatus
						}
						generalSettings {
							dateFormat
							description
							email
							language
							startOfWeek
							timeFormat
							timezone
							title
							url
						}
						readingSettings {
							postsPerPage
						}
						writingSettings {
							defaultCategory
							defaultPostFormat
							useSmilies
						}
					}
				}
			';
		}

		return $this->graphql(
			[
				'query'     => $mutation,
				'variables' => $this->update_variables,
			]
		);
	}

	/**
	 * This function tests whether a user can update settings if they don't have the right credentials
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/Settings/Mutation/SettingsUpdate.php:51
	 * @return void
	 */
	public function testUpdateSettingsAsAuthor(): void {
		/**
		 * Set the current user as the author role so we
		 * receive an auth error back
		 */
		wp_set_current_user( $this->author );

		$actual = $this->updateSettingsMutation();

		$this->assertArrayHasKey( 'errors', $actual );
	}

	/**
	 * Restricted settings return null when queried without manage_options.
	 *
	 * @return void
	 */
	public function testSettingsQueryAsEditor(): void {
		if ( is_multisite() ) {
			$this->markTestSkipped( 'The admin_email setting is not registered on multisite.' );
		}

		wp_set_current_user( $this->editor );

		$query  = '
			query {
				allSettings {
					generalSettingsEmail
				}
			}
		';
		$actual = $this->graphql( compact( 'query' ) );
		$this->assertArrayNotHasKey( 'errors', $actual, isset( $actual['errors'] ) ? wp_json_encode( $actual['errors'] ) : '' );
		$this->assertNull( $actual['data']['allSettings']['generalSettingsEmail'] );
	}

	/**
	 * A setting registered with `graphql_readonly` must reject updates through
	 * the updateSettings mutation and leave the stored option untouched.
	 */
	public function testReadonlySettingCannotBeUpdated(): void {
		wp_set_current_user( $this->admin );

		register_setting(
			'vault',
			'locked_value',
			[
				'type'             => 'string',
				'description'      => __( 'Test a readonly setting.' ),
				'show_in_graphql'  => true,
				'graphql_readonly' => true,
			]
		);

		update_option( 'locked_value', 'original' );

		$query = '
		mutation UpdateReadonlySetting( $input: UpdateSettingsInput! ) {
			updateSettings( input: $input ) {
				clientMutationId
			}
		}
		';

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'input' => [
						'clientMutationId'         => 'readonlyTest',
						'vaultSettingsLockedValue' => 'changed',
					],
				],
			]
		);

		unregister_setting( 'vault', 'locked_value' );

		$this->assertArrayHasKey( 'errors', $actual );
		$this->assertSame( 'original', get_option( 'locked_value' ) );

		delete_option( 'locked_value' );
	}

	/**
	 * This function tests whether we receive an error or success
	 * when trying to update the site's URL
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/Settings/Mutation/SettingsUpdate.php:63
	 * @return void
	 */
	public function testUpdateSettingsSiteURLMutation(): void {
		/**
		 * Set the current user as the admin role so we
		 * successfully run the mutation
		 */
		wp_set_current_user( $this->admin );

		$this->update_variables['input']['generalSettingsUrl'] = 'http://exampleTEST.org';

		$actual = $this->updateSettingsMutation();

		$this->assertArrayHasKey( 'errors', $actual );
	}

	/**
	 * This function tests the updateSettings mutation
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/Settings/Mutation/SettingsUpdate.php
	 * @return void
	 */
	public function testUpdateSettingsMutation(): void {

		/**
		 * Set the current user as the admin role so we
		 * successfully run the mutation
		 */
		wp_set_current_user( $this->admin );

		$actual = $this->updateSettingsMutation();

		/**
		 * Define the expected output.
		 */

		if ( is_multisite() ) {
			$expected = [
				'updateSettings' => [
					'clientMutationId'   => $this->clientMutationId,
					'allSettings'        => [
						'discussionSettingsDefaultCommentStatus' => $this->discussionSettingsDefaultCommentStatus,
						'discussionSettingsDefaultPingStatus' => $this->discussionSettingsDefaultPingStatus,
						'generalSettingsDateFormat'        => $this->generalSettingsDateFormat,
						'generalSettingsDescription'       => $this->generalSettingsDescription,
						'generalSettingsLanguage'          => $this->generalSettingsLanguage,
						'generalSettingsStartOfWeek'       => $this->generalSettingsStartOfWeek,
						'generalSettingsTimeFormat'        => $this->generalSettingsTimeFormat,
						'generalSettingsTimezone'          => $this->generalSettingsTimezone,
						'generalSettingsTitle'             => $this->generalSettingsTitle,
						'readingSettingsPostsPerPage'      => $this->readingSettingsPostsPerPage,
						'writingSettingsDefaultCategory'   => $this->writingSettingsDefaultCategory,
						'writingSettingsDefaultPostFormat' => $this->writingSettingsDefaultPostFormat,
						'writingSettingsUseSmilies'        => $this->writingSettingsUseSmilies,
					],
					'discussionSettings' => [
						'defaultCommentStatus' => $this->discussionSettingsDefaultCommentStatus,
						'defaultPingStatus'    => $this->discussionSettingsDefaultPingStatus,
					],
					'generalSettings'    => [
						'dateFormat'  => $this->generalSettingsDateFormat,
						'description' => $this->generalSettingsDescription,
						'language'    => $this->generalSettingsLanguage,
						'startOfWeek' => $this->generalSettingsStartOfWeek,
						'timeFormat'  => $this->generalSettingsTimeFormat,
						'timezone'    => $this->generalSettingsTimezone,
						'title'       => $this->generalSettingsTitle,
					],
					'readingSettings'    => [
						'postsPerPage' => $this->readingSettingsPostsPerPage,
					],
					'writingSettings'    => [
						'defaultCategory'   => $this->writingSettingsDefaultCategory,
						'defaultPostFormat' => $this->writingSettingsDefaultPostFormat,
						'useSmilies'        => $this->writingSettingsUseSmilies,
					],
				],
			];
		} else {
			$expected = [
				'updateSettings' => [
					'clientMutationId'   => $this->clientMutationId,
					'allSettings'        => [
						'discussionSettingsDefaultCommentStatus' => $this->discussionSettingsDefaultCommentStatus,
						'discussionSettingsDefaultPingStatus' => $this->discussionSettingsDefaultPingStatus,
						'generalSettingsDateFormat'        => $this->generalSettingsDateFormat,
						'generalSettingsDescription'       => $this->generalSettingsDescription,
						'generalSettingsEmail'             => $this->generalSettingsEmail,
						'generalSettingsLanguage'          => $this->generalSettingsLanguage,
						'generalSettingsStartOfWeek'       => $this->generalSettingsStartOfWeek,
						'generalSettingsTimeFormat'        => $this->generalSettingsTimeFormat,
						'generalSettingsTimezone'          => $this->generalSettingsTimezone,
						'generalSettingsTitle'             => $this->generalSettingsTitle,
						'generalSettingsUrl'               => untrailingslashit( get_site_url() ),
						'readingSettingsPostsPerPage'      => $this->readingSettingsPostsPerPage,
						'writingSettingsDefaultCategory'   => $this->writingSettingsDefaultCategory,
						'writingSettingsDefaultPostFormat' => $this->writingSettingsDefaultPostFormat,
						'writingSettingsUseSmilies'        => $this->writingSettingsUseSmilies,
					],
					'discussionSettings' => [
						'defaultCommentStatus' => $this->discussionSettingsDefaultCommentStatus,
						'defaultPingStatus'    => $this->discussionSettingsDefaultPingStatus,
					],
					'generalSettings'    => [
						'dateFormat'  => $this->generalSettingsDateFormat,
						'description' => $this->generalSettingsDescription,
						'email'       => $this->generalSettingsEmail,
						'language'    => $this->generalSettingsLanguage,
						'startOfWeek' => $this->generalSettingsStartOfWeek,
						'timeFormat'  => $this->generalSettingsTimeFormat,
						'timezone'    => $this->generalSettingsTimezone,
						'title'       => $this->generalSettingsTitle,
						'url'         => untrailingslashit( get_site_url() ),
					],
					'readingSettings'    => [
						'postsPerPage' => $this->readingSettingsPostsPerPage,
					],
					'writingSettings'    => [
						'defaultCategory'   => $this->writingSettingsDefaultCategory,
						'defaultPostFormat' => $this->writingSettingsDefaultPostFormat,
						'useSmilies'        => $this->writingSettingsUseSmilies,
					],
				],
			];
		}

		/**
		 * Compare the actual output vs the expected output
		 */
		$this->assertEquals( $expected, $actual['data'] );
	}

	/**
	 * This function tests whether we can update and successfully retrieve
	 * StartOfWeek = 0 (Sunday)
	 *
	 * @source wp-content/plugins/wp-graphql/src/Type/Settings/Mutation/SettingsUpdate.php:63
	 * @return void
	 */
	public function testUpdateSettingsStartOfWeekMutation(): void {
		/**
		 * Set the current user as the admin role so we
		 * successfully run the mutation
		 */
		wp_set_current_user( $this->admin );

		/*
		 * start updating settings with start_of_week=2, then set to 0 and check
		 */
		$this->updateSettingsMutation();

		$this->update_variables['input']['generalSettingsStartOfWeek'] = 0;

		$actual = $this->updateSettingsMutation();

		$start_of_week = $actual['data']['updateSettings']['generalSettings']['startOfWeek'];

		$this->assertEquals( 0, $start_of_week );
	}

	public function testRegisteringSettingWithUnderscoresAllowsSettingToBeMutated(): void {

		register_setting(
			'my_setting_group',
			'my_setting_field',
			[
				'show_in_rest' => true,
				'type'         => 'string',
			]
		);

		wp_set_current_user( $this->admin );

		$query = '
		mutation updateSettings( $input: UpdateSettingsInput! ) {
			updateSettings( input: $input ) {
				allSettings {
					mySettingGroupSettingsMySettingField
				}
				mySettingGroupSettings {
					mySettingField
				}
			}
		}
		';

		$unique_value = uniqid( 'test', true );

		$actual = $this->graphql(
			[
				'query'     => $query,
				'variables' => [
					'input' => [
						'mySettingGroupSettingsMySettingField' => $unique_value,
					],
				],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( $unique_value, $actual['data']['updateSettings']['allSettings']['mySettingGroupSettingsMySettingField'] );
		$this->assertSame( $unique_value, $actual['data']['updateSettings']['mySettingGroupSettings']['mySettingField'] );
	}

	/**
	 * Read-only settings seeded as shims (the Site Address, the permalink options)
	 * are not writable, so they never appear in the updateSettings input.
	 *
	 * The pre-existing `generalSettingsUrl` (siteurl) input is kept for backward
	 * compatibility (marked deprecated) and still rejects writes at runtime, rather
	 * than being removed from the schema. That is asserted behaviorally below on
	 * single-site installs (siteurl is only registered on single-site).
	 *
	 * @return void
	 */
	public function testReadonlyShimsAreAbsentFromMutationInput(): void {
		wp_set_current_user( $this->admin );

		$introspection = $this->graphql(
			[
				'query' => '
					{
						__type(name: "UpdateSettingsInput") {
							inputFields { name }
						}
					}
				',
			]
		);

		$this->assertArrayNotHasKey( 'errors', $introspection );
		$input_field_names = wp_list_pluck( $introspection['data']['__type']['inputFields'], 'name' );

		$this->assertNotContains( 'generalSettingsHomeUrl', $input_field_names );
		$this->assertNotContains( 'permalinkSettingsStructure', $input_field_names );
		$this->assertNotContains( 'permalinkSettingsCategoryBase', $input_field_names );
		$this->assertNotContains( 'permalinkSettingsTagBase', $input_field_names );

		// Back-compat: on single-site the deprecated generalSettingsUrl input is
		// still present (not removed) and rejects at runtime, rather than failing as
		// an unknown field.
		if ( ! is_multisite() ) {
			$mutation = $this->graphql(
				[
					'query' => 'mutation {
						updateSettings( input: { generalSettingsUrl: "https://example.test" } ) {
							generalSettings { url }
						}
					}',
				]
			);

			$this->assertArrayHasKey( 'errors', $mutation );
			$this->assertStringContainsStringIgnoringCase( 'cannot be changed', $mutation['errors'][0]['message'] );
		}
	}
}
