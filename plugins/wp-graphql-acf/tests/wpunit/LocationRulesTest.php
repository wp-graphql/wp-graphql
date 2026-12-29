<?php

/**
 * Class LocationRulesTest
 *
 * These tests are intended to test ACF Field groups that are assigned locations
 * but not explicitly assigned "graphql_types"
 */
class LocationRulesTest extends \Tests\WPGraphQL\Acf\WPUnit\WPGraphQLAcfTestCase {

	public function setUp(): void {
		$this->clearSchema();
		parent::setUp();

	}

	public function tearDown(): void {
		parent::tearDown();
	}

	public function testFieldGroupAssignedToPostTypeWithoutGraphqlTypesFieldShowsInSchema(): void {

		$this->register_acf_field([], [
			'location'              => [
				[
					[
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'postFieldsTest',
		]);

		$query = '
		{
		  posts {
		    nodes {
		      id
		      title
		      postFieldsTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );

		acf_remove_local_field_group( $this->group_key );

	}

	public function testFieldGroupAssignedToTagWithoutGraphqlTypesFieldShowsInSchema(): void {

		/**
		 * Register a field group to a specific post type
		 */
		$this->register_acf_field_group([
			'key' => 'tagFieldsTest',
			'location'              => [
				[
					[
						'param'    => 'taxonomy',
						'operator' => '==',
						'value'    => 'post_tag',
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'tagFieldsTest',
		]);


		$query = '
		{
		  tags {
		    nodes {
		      id
		      name
		      tagFieldsTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );

		acf_remove_local_field_group( 'tagFieldsTest' );

	}

	public function testFieldGroupAssignedToCategoryWithoutGraphqlTypesFieldShowsInSchema(): void {

		/**
		 * Register a field group to a specific post type
		 */
		$this->register_acf_field_group([
			'key' => 'categoryFieldTest',
			'location'              => [
				[
					[
						'param'    => 'taxonomy',
						'operator' => '==',
						'value'    => 'category',
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'categoryFieldTest',
		]);


		$query = '
		{
		  categories {
		    nodes {
		      id
		      name
		      categoryFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );

		acf_remove_local_field_group( 'tagFieldsTest' );

	}

	public function testFieldGroupAssignedToCommentsWithoutGraphqlTypesFieldShowsInSchema(): void {

		/**
		 * Register a field group to a specific post type
		 */
		$this->register_acf_field_group([
			'key' => 'commentFieldTest',
			'location'              => [
				[
					[
						'param'    => 'comment',
						'operator' => '==',
						'value'    => 'all',
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'commentFieldTest',
		]);


		$query = '
		{
		  comments {
		    nodes {
		      id
		      commentFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );

		acf_remove_local_field_group( 'commentFieldTest' );

	}

	public function testFieldGroupAssignedToMenusWithoutGraphqlTypesFieldShowsInSchema(): void {

		/**
		 * Register a field group to a specific post type
		 */
		$this->register_acf_field_group([
			'key' => 'menuFieldTest',
			'location'              => [
				[
					[
						'param'    => 'nav_menu',
						'operator' => '==',
						'value'    => 'all',
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'menuFieldTest',
		]);


		$query = '
		{
		  menus {
		    nodes {
		      id
		      menuFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );

	}

	public function testFieldGroupAssignedToMenuItemsWithoutGraphqlTypesFieldShowsInSchema(): void {

		/**
		 * Register a field group to a specific post type
		 */
		$this->register_acf_field_group([
			'key' => 'menuItemFieldTest',
			'location'              => [
				[
					[
						'param'    => 'nav_menu_item',
						'operator' => '==',
						'value'    => 'all',
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'menuItemFieldTest',
		]);


		$query = '
		{
		  menuItems {
		    nodes {
		      id
		      menuItemFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual, 'If this fails, see https://github.com/wp-graphql/wp-graphql/issues/1844' );

		acf_remove_local_field_group( 'menuItemFieldTest' );

	}

	public function testFieldGroupAssignedToMediaWithoutGraphqlTypesFieldShowsInSchema(): void {

		/**
		 * Register a field group to a specific post type
		 */
		$this->register_acf_field_group([
			'key' => 'mediaItemFieldTest',
			'location'              => [
				[
					[
						'param'    => 'attachment',
						'operator' => '==',
						'value'    => 'all',
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'mediaItemFieldTest',
		]);


		$query = '
		{
		  mediaItems {
		    nodes {
		      id
		      mediaItemFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );

		acf_remove_local_field_group( 'mediaItemFieldTest' );

	}

	public function testFieldGroupAssignedToIndividualPostWithoutGraphqlTypesFieldShowsInSchema(): void {

		/**
		 * Register a field group to a specific post type
		 */
		$this->register_acf_field_group([
			'key' => 'singlePostFieldTest',
			'location'              => [
				[
					[
						'param'    => 'post',
						'operator' => '==',
						'value'    => $this->published_post->ID,
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'singlePostFieldTest',
		]);


		$query = '
		{
		  posts {
		    nodes {
		      id
		      singlePostFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );

		$query = '
		{
		  comments {
		    nodes {
		      id
		      singlePostFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayHasKey( 'errors', $actual );

		acf_remove_local_field_group( 'singlePostFieldTest' );

	}

	public function testFieldGroupAssignedToUserEditWithoutGraphqlTypesFieldShowsInSchema(): void {

		/**
		 * Register a field group to a specific post type
		 */
		$this->register_acf_field_group([
			'key' => 'userEditFieldTest',
			'location'              => [
				[
					[
						'param'    => 'user_form',
						'operator' => '==',
						'value'    => 'edit',
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'userEditFieldTest',
		]);


		$query = '
		{
		  users {
		    nodes {
		      id
		      userEditFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );

		$query = '
		{
		  comments {
		    nodes {
		      id
		      userEditFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayHasKey( 'errors', $actual );

		acf_remove_local_field_group( 'userEditFieldTest' );

	}

	public function testFieldGroupAssignedToUserRegisterWithoutGraphqlTypesFieldShowsInSchema(): void {

		/**
		 * Register a field group to a specific post type
		 */
		$this->register_acf_field_group([
			'key' => 'userRegisterFieldTest',
			'location'              => [
				[
					[
						'param'    => 'user_form',
						'operator' => '==',
						'value'    => 'register',
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'userRegisterFieldTest',
		]);


		$query = '
		{
		  users {
		    nodes {
		      id
		      userRegisterFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayNotHasKey( 'errors', $actual );

		$query = '
		{
		  comments {
		    nodes {
		      id
		      userRegisterFieldTest {
		        fieldGroupName
		      }
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query
		]);

		codecept_debug( $actual );

		$this->assertArrayHasKey( 'errors', $actual );

		acf_remove_local_field_group( 'userRegisterFieldTest' );

	}

	public function testNoErrorIfFieldGroupIsAssignedToOrphanedOptionsPage(): void {

		if ( ! defined( 'ACF_PRO' ) ) {
			$this->markTestSkipped( 'Only test for ACF Pro' );
		}

		$interfaces = [];

		add_filter( 'wpgraphql/acf/get_all_possible_types/interfaces', function( $default_interfaces ) use ( &$interfaces ) {
			$interfaces = $default_interfaces;
			return $default_interfaces;
		} );

		$options_pages = acf_get_options_pages();

		// Register an ACF Field Group to an orphaned options page location
		$this->register_acf_field_group([
			'key' => 'orphanedOptionsPage',
			'location'              => [
				[
					[
						'param'    => 'options_page',
						'operator' => '==',
						'value'    => 'non_existing_page',
					],
				],
			],
			'show_in_graphql'       => 1,
			'graphql_field_name'    => 'orphanedOptionsPageTest',
		]);

		$all_graphql_types = \WPGraphQL\Acf\Utils::get_all_graphql_types();

		codecept_debug( [
			'$interfaces' => $interfaces,
		]);

		$this->assertTrue( ! array_key_exists( 'AcfOptionsPage', $interfaces ) );

		// Assert there is no options page
		$this->assertTrue( empty( $options_pages ) );

		// Assert that we get an array of graphql_types even if options pages aren't registered
		$this->assertTrue( is_array( $all_graphql_types ) && ! empty( $all_graphql_types ) );

		acf_add_options_page(array(
			'page_title'    => __('Theme General Settings'),
			'menu_title'    => __('Theme Settings'),
			'menu_slug'     => 'theme-general-settings',
			'capability'    => 'edit_posts',
			'redirect'      => false,
			'show_in_graphql' => 1
		));

		$this->clearSchema();
		$options_pages = acf_get_options_pages();
		$all_graphql_types = \WPGraphQL\Acf\Utils::get_all_graphql_types();

		$this->assertTrue( array_key_exists( 'AcfOptionsPage', $interfaces ) );

		// Assert there is no options page
		$this->assertTrue( ! empty( $options_pages ) );

		// Assert that we get an array of graphql_types even if options pages aren't registered
		$this->assertTrue( is_array( $all_graphql_types ) && ! empty( $all_graphql_types ) );

	}

//	public function testFieldGroupAssignedToAcfOptionsPageShowsInSchema() {
//
//		$this->markTestIncomplete();
//		/**
//		 * Register a field group to a specific post type
//		 */
//		$this->register_acf_field_group([
//			'key' => 'settingsFieldsTest',
//			'location'              => [
//				[
//					[
//						'param'    => 'options_page',
//						'operator' => '==',
//						'value'    => 'theme-general-settings',
//					],
//				],
//				[
//					[
//						'param'    => 'options_page',
//						'operator' => '==',
//						'value'    => 'theme-footer-settings',
//					],
//				],
//			],
//			'show_in_graphql'       => 1,
//			'graphql_field_name'    => 'settingsFieldsTest',
//		]);
//
//		$this->register_acf_field([
//			'parent' => 'settingsFieldsTest',
//			'name' => 'text',
//			'key' => 'settingsFieldTextField'
//		]);
//
//		$expected = 'this is a test value for the settings field';
//
//		update_field( 'settingsFieldTextField', $expected, 'option' );
//
//		acf_add_options_page(array(
//			'page_title' 	=> 'Theme General Settings',
//			'menu_title'	=> 'Theme Settings',
//			'menu_slug' 	=> 'theme-general-settings',
//			'capability'	=> 'edit_posts',
//			'redirect'		=> false,
//			'show_in_graphql' => true,
//			'graphql_field_name' => 'ThemeGeneralSettings',
//		));
//
//		acf_add_options_sub_page(array(
//			'page_title' 	=> 'Theme Header Settings',
//			'menu_title'	=> 'Header',
//			'parent_slug'	=> 'theme-general-settings',
//			'menu_slug' 	=> 'theme-header-settings',
//			'show_in_graphql' => true,
//			'graphql_field_name' => 'ThemeHeaderSettings',
//		));
//
//		acf_add_options_sub_page(array(
//			'page_title' 	=> 'Theme Footer Settings',
//			'menu_title'	=> 'Footer',
//			'parent_slug'	=> 'theme-general-settings',
//			'menu_slug' 	=> 'theme-footer-settings',
//			'show_in_graphql' => true,
//			'graphql_field_name' => 'ThemeFooterSettings',
//		));
//
//
//		$query = '
//		{
//		  themeGeneralSettings {
//		    settingsFieldsTest {
//		      __typename
//		      text
//		    }
//		  }
//		  themeFooterSettings {
//		    settingsFieldsTest {
//		      __typename
//		      text
//		    }
//		  }
//		}
//		';
//
//		$actual = graphql([
//			'query' => $query
//		]);
//
//		codecept_debug( $actual );
//
//		$this->assertArrayNotHasKey( 'errors', $actual );
//		$this->assertSame( $expected, $actual['data']['themeGeneralSettings']['settingsFieldsTest']['text'] );
//
//		acf_remove_local_field_group( 'settingsFieldsTest' );
//
//	}

	/**
	 * @see: https://github.com/wp-graphql/wp-graphql-acf/issues/251
	 * @throws Exception
	 */
	public function testOnlyFieldGroupsSetToShowInGraphqlAreInTheSchema(): void {



		/**
		 * Register a field group to a specific post type
		 */
		$this->register_acf_field_group([
			'key' => 'doNotShowInGraphQL',
			'location'              => [
				[
					[
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					],
				],
			],
			'show_in_graphql'       => false,
			'graphql_field_name'    => 'doNotShowInGraphQL',
			'graphql_types'         => [ 'Post' ]
		]);

		$this->register_acf_field_group([
			'key' => 'showInGraphqlTest',
			'location'              => [
				[
					[
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					],
				],
			],
			'show_in_graphql'       => true,
			'graphql_field_name'    => 'showInGraphqlTest',
			'graphql_types'         => [ 'Post' ]
		]);

		$query = '
		query GetPost($id:ID!) {
		  post(id:$id idType:DATABASE_ID) {
		    databaseId
		    doNotShowInGraphQL {
		      __typename
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query,
			'variables' => [
				'id' => $this->published_post->ID,
			],
		]);

		codecept_debug( $actual );

		// doNotShowInGraphQL should not be in the Schema, so this should be an error
		$this->assertArrayHasKey( 'errors', $actual );

		$query = '
		query GetPost($id:ID!) {
		  post(id:$id idType:DATABASE_ID) {
		    databaseId
		    showInGraphqlTest {
		      __typename
		    }
		  }
		}
		';

		$actual = graphql([
			'query' => $query,
			'variables' => [
				'id' => $this->published_post->ID,
			],
		]);

		codecept_debug( $actual );

		// showInGraphqlTest should be queryable against the Post type in the Schema
		$this->assertSame( $this->published_post->ID, $actual['data']['post']['databaseId'] );
		$this->assertSame( 'ShowInGraphqlTest', $actual['data']['post']['showInGraphqlTest']['__typename'] );

		acf_remove_local_field_group( 'doNotShowInGraphQL' );
		acf_remove_local_field_group( 'showInGraphqlTest' );

	}

	/**
	 * A field group with the location rule "Post Type is not equal to Post" should show
	 * on other post types, but not on Post.
	 *
	 * @see https://github.com/wp-graphql/wp-graphql/issues/4398
	 */
	public function testFieldGroupWithPostTypeNotEqualToPostDoesNotShowOnPost(): void {

		$this->register_acf_field_group([
			'key'                => 'notOnPostTest',
			'title'              => 'Not On Post Test',
			'location'           => [
				[
					[
						'param'    => 'post_type',
						'operator' => '!=',
						'value'    => 'post',
					],
				],
			],
			'show_in_graphql'    => 1,
			'graphql_field_name' => 'notOnPostTest',
		]);

		$actual = graphql([
			'query' => '
			query GetPage($id:ID!) {
			  page(id:$id idType:DATABASE_ID) {
			    databaseId
			    notOnPostTest {
			      __typename
			    }
			  }
			}
			',
			'variables' => [
				'id' => $this->published_page->ID,
			],
		]);

		codecept_debug( $actual );

		// The field group should still show on the other post types
		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( $this->published_page->ID, $actual['data']['page']['databaseId'] );
		$this->assertSame( 'NotOnPostTest', $actual['data']['page']['notOnPostTest']['__typename'] );

		$actual = graphql([
			'query' => '
			query GetPost($id:ID!) {
			  post(id:$id idType:DATABASE_ID) {
			    databaseId
			    notOnPostTest {
			      __typename
			    }
			  }
			}
			',
			'variables' => [
				'id' => $this->published_post->ID,
			],
		]);

		codecept_debug( $actual );

		// The field group should not be in the Schema for Post, so this should be an error
		$this->assertArrayHasKey( 'errors', $actual );
		$this->assertStringContainsString( 'Cannot query field "notOnPostTest" on type "Post"', $actual['errors'][0]['message'] );

		acf_remove_local_field_group( 'notOnPostTest' );

	}

	/**
	 * Test LocationRules::get_rules() returns empty when no mapped field groups.
	 */
	public function testGetRulesReturnsEmptyWhenNoMappedFieldGroups(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_location_rules();
		$this->assertSame( [], $rules->get_rules() );
	}

	/**
	 * Test LocationRules::set_graphql_type() and get_rules() return mapped types.
	 */
	public function testSetGraphqlTypeAndGetRules(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->set_graphql_type( 'MyGroup', 'Post' );
		$rules->set_graphql_type( 'MyGroup', 'Page' );
		$this->assertSame( [ 'mygroup' => [ 'Post', 'Page' ] ], $rules->get_rules() );
	}

	/**
	 * Test LocationRules::get_rules() when unset_types has no matching mapped group returns as-is.
	 */
	public function testGetRulesUnsetWithNoMatchingMappedGroupReturnsAsIs(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->set_graphql_type( 'GroupA', 'Post' );
		$rules->unset_graphql_type( 'GroupB', 'Post' );
		$this->assertSame( [ 'groupa' => [ 'Post' ] ], $rules->get_rules() );
	}

	/**
	 * Test LocationRules::get_rules() when unset_types matches mapped group removes type.
	 */
	public function testGetRulesUnsetRemovesTypeWhenMatchingGroup(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->set_graphql_type( 'mygroup', 'Post' );
		$rules->set_graphql_type( 'mygroup', 'Page' );
		$rules->unset_graphql_type( 'mygroup', 'Page' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertSame( [ 'Post' ], array_values( $result['mygroup'] ) );
	}

	// --- check_for_conflicts ---

	public function testCheckForConflictsReturnsFalseWhenAndParamsEmpty(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$this->assertFalse( $rules->check_for_conflicts( [], 'post_type', [] ) );
	}

	public function testCheckForConflictsReturnsFalseWhenOtherParamsAllowed(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$this->assertFalse( $rules->check_for_conflicts( [ 'post_type', 'post_status' ], 'post_type', [ 'post_status', 'post_format' ] ) );
	}

	public function testCheckForConflictsReturnsTrueWhenOtherParamNotAllowed(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$this->assertTrue( $rules->check_for_conflicts( [ 'post_type', 'taxonomy' ], 'post_type', [ 'post_status', 'post_format' ] ) );
	}

	// --- check_params_for_conflicts ---

	public function testCheckParamsForConflictsPostTypeNoConflict(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$this->assertFalse( $rules->check_params_for_conflicts( [ 'post_type', 'post_status' ], 'post_type' ) );
	}

	public function testCheckParamsForConflictsPostTypeWithConflict(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$this->assertTrue( $rules->check_params_for_conflicts( [ 'post_type', 'taxonomy' ], 'post_type' ) );
	}

	public function testCheckParamsForConflictsTaxonomyDefault(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$this->assertFalse( $rules->check_params_for_conflicts( [ 'taxonomy' ], 'taxonomy' ) );
	}

	public function testCheckParamsForConflictsPageAllowed(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$this->assertFalse( $rules->check_params_for_conflicts( [ 'page', 'page_type' ], 'page' ) );
	}

	// --- determine_post_type_rules ---

	public function testDeterminePostTypeRulesEqualsPost(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_post_type_rules( 'MyGroup', 'post_type', '==', 'post' );
		$this->assertSame( [ 'mygroup' => [ 'Post' ] ], $rules->get_rules() );
	}

	public function testDeterminePostTypeRulesEqualsAll(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_post_type_rules( 'MyGroup', 'post_type', '==', 'all' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertContains( 'Post', $result['mygroup'] );
		$this->assertContains( 'Page', $result['mygroup'] );
	}

	public function testDeterminePostTypeRulesNotEqualsPost(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_post_type_rules( 'MyGroup', 'post_type', '!=', 'post' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertContains( 'Page', $result['mygroup'] );
		$this->assertNotContains( 'Post', $result['mygroup'] );
	}

	public function testDeterminePostTypeRulesNotEqualsPostWithMultiWordGroupName(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_post_type_rules( 'My Field Group', 'post_type', '!=', 'post' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'myfieldgroup', $result );
		$this->assertContains( 'Page', $result['myfieldgroup'] );
		$this->assertNotContains( 'Post', $result['myfieldgroup'] );
	}

	/**
	 * A field group whose removal has nothing to remove from must not stop
	 * removals for the field groups processed after it.
	 */
	public function testGetRulesUnsetForUnmappedGroupDoesNotSkipOtherGroups(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		// "Attachment != all" only removes, so groupa has a removal but no mapped types.
		// Lowercase names keep this independent of the add/remove key casing.
		$rules->determine_attachment_rules( 'groupa', 'attachment', '!=', 'all' );
		$rules->determine_post_type_rules( 'groupb', 'post_type', '!=', 'post' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'groupb', $result );
		$this->assertContains( 'Page', $result['groupb'] );
		$this->assertNotContains( 'Post', $result['groupb'] );
	}

	// --- determine_post_template_rules ---

	public function testDeterminePostTemplateRulesEqualsDefault(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_post_template_rules( 'MyGroup', 'page_template', '==', 'default' );
		$this->assertSame( [ 'mygroup' => [ 'DefaultTemplate' ] ], $rules->get_rules() );
	}

	public function testDeterminePostTemplateRulesNotEquals(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_post_template_rules( 'MyGroup', 'page_template', '!=', 'default' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertNotContains( 'DefaultTemplate', $result['mygroup'] );
	}

	// --- determine_page_type_rules ---

	public function testDeterminePageTypeRulesFrontPage(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_page_type_rules( 'MyGroup', 'page_type', '==', 'front_page' );
		$this->assertSame( [ 'mygroup' => [ 'Page' ] ], $rules->get_rules() );
	}

	public function testDeterminePageTypeRulesPostsPage(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_page_type_rules( 'MyGroup', 'page_type', '==', 'posts_page' );
		$this->assertSame( [ 'mygroup' => [ 'Page' ] ], $rules->get_rules() );
	}

	// --- determine_attachment_rules ---

	public function testDetermineAttachmentRulesEquals(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_attachment_rules( 'MyGroup', 'attachment', '==', 'all' );
		$this->assertSame( [ 'mygroup' => [ 'MediaItem' ] ], $rules->get_rules() );
	}

	public function testDetermineAttachmentRulesNotEqualsAll(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->set_graphql_type( 'MyGroup', 'MediaItem' );
		$rules->determine_attachment_rules( 'MyGroup', 'attachment', '!=', 'all' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertNotContains( 'MediaItem', $result['mygroup'] );
	}

	// --- determine_comment_rules ---

	public function testDetermineCommentRulesEquals(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_comment_rules( 'MyGroup', 'comment', '==', 'all' );
		$this->assertSame( [ 'mygroup' => [ 'Comment' ] ], $rules->get_rules() );
	}

	public function testDetermineCommentRulesNotEqualsAll(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->set_graphql_type( 'MyGroup', 'Comment' );
		$rules->determine_comment_rules( 'MyGroup', 'comment', '!=', 'all' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertNotContains( 'Comment', $result['mygroup'] );
	}

	public function testDetermineCommentRulesNotEqualsOther(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_comment_rules( 'MyGroup', 'comment', '!=', 'post' );
		$this->assertSame( [ 'mygroup' => [ 'Comment' ] ], $rules->get_rules() );
	}

	// --- determine_nav_menu_rules ---

	public function testDetermineNavMenuRulesEquals(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_nav_menu_rules( 'MyGroup', 'nav_menu', '==', 'all' );
		$this->assertSame( [ 'mygroup' => [ 'Menu' ] ], $rules->get_rules() );
	}

	public function testDetermineNavMenuRulesNotEqualsOther(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_nav_menu_rules( 'MyGroup', 'nav_menu', '!=', 'location/primary' );
		$this->assertSame( [ 'mygroup' => [ 'Menu' ] ], $rules->get_rules() );
	}

	public function testDetermineNavMenuRulesNotEqualsAll(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->set_graphql_type( 'MyGroup', 'Menu' );
		$rules->determine_nav_menu_rules( 'MyGroup', 'nav_menu', '!=', 'all' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertNotContains( 'Menu', $result['mygroup'] );
	}

	// --- determine_nav_menu_item_item_rules ---

	public function testDetermineNavMenuItemRulesEquals(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_nav_menu_item_item_rules( 'MyGroup', 'nav_menu_item', '==', 'all' );
		$this->assertSame( [ 'mygroup' => [ 'MenuItem' ] ], $rules->get_rules() );
	}

	public function testDetermineNavMenuItemRulesNotEqualsOther(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_nav_menu_item_item_rules( 'MyGroup', 'nav_menu_item', '!=', '123' );
		$this->assertSame( [ 'mygroup' => [ 'MenuItem' ] ], $rules->get_rules() );
	}

	public function testDetermineNavMenuItemRulesNotEqualsAll(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->set_graphql_type( 'MyGroup', 'MenuItem' );
		$rules->determine_nav_menu_item_item_rules( 'MyGroup', 'nav_menu_item', '!=', 'all' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertNotContains( 'MenuItem', $result['mygroup'] );
	}

	// --- determine_taxonomy_rules ---

	public function testDetermineTaxonomyRulesEqualsPostTag(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_taxonomy_rules( 'MyGroup', 'taxonomy', '==', 'post_tag' );
		$this->assertSame( [ 'mygroup' => [ 'Tag' ] ], $rules->get_rules() );
	}

	public function testDetermineTaxonomyRulesEqualsCategory(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_taxonomy_rules( 'MyGroup', 'taxonomy', '==', 'category' );
		$this->assertSame( [ 'mygroup' => [ 'Category' ] ], $rules->get_rules() );
	}

	public function testDetermineTaxonomyRulesEqualsAll(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_taxonomy_rules( 'MyGroup', 'taxonomy', '==', 'all' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertContains( 'Tag', $result['mygroup'] );
		$this->assertContains( 'Category', $result['mygroup'] );
	}

	public function testDetermineTaxonomyRulesNotEqualsCategory(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_taxonomy_rules( 'MyGroup', 'taxonomy', '!=', 'category' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertContains( 'Tag', $result['mygroup'] );
		$this->assertNotContains( 'Category', $result['mygroup'] );
	}

	// --- determine_block_rules ---

	public function testDetermineBlockRulesNotEqualsBlock(): void {
		if ( ! function_exists( 'acf_register_block_type' ) ) {
			$this->markTestSkipped( 'ACF Blocks are not available in this test environment' );
		}

		foreach ( [ 'not-equal-block-one' => 'NotEqualBlockOne', 'not-equal-block-two' => 'NotEqualBlockTwo' ] as $name => $graphql_name ) {
			// The block registry persists across tests, so only register once
			if ( ! \WP_Block_Type_Registry::get_instance()->is_registered( 'acf/' . $name ) ) {
				acf_register_block_type( [
					'name'               => $name,
					'title'              => $graphql_name,
					'show_in_graphql'    => true,
					'graphql_field_name' => $graphql_name,
				] );
			}
		}

		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_block_rules( 'MyGroup', 'block', '!=', 'acf/not-equal-block-one' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertContains( 'NotEqualBlockTwo', $result['mygroup'] );
		$this->assertNotContains( 'NotEqualBlockOne', $result['mygroup'] );
	}

	/**
	 * Registers one ACF block type shown in GraphQL and one hidden from it, for the "All" rule tests.
	 */
	private function register_all_rule_block_types(): void {
		$blocks = [
			'all-rule-visible-block' => [ 'AllRuleVisibleBlock', true ],
			'all-rule-hidden-block'  => [ 'AllRuleHiddenBlock', false ],
		];

		foreach ( $blocks as $name => [ $graphql_name, $show_in_graphql ] ) {
			// The block registry persists across tests, so only register once
			if ( ! \WP_Block_Type_Registry::get_instance()->is_registered( 'acf/' . $name ) ) {
				acf_register_block_type( [
					'name'               => $name,
					'title'              => $graphql_name,
					'show_in_graphql'    => $show_in_graphql,
					'graphql_field_name' => $graphql_name,
				] );
			}
		}
	}

	public function testDetermineBlockRulesEqualsAll(): void {
		if ( ! function_exists( 'acf_register_block_type' ) ) {
			$this->markTestSkipped( 'ACF Blocks are not available in this test environment' );
		}

		$this->register_all_rule_block_types();

		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_block_rules( 'MyGroup', 'block', '==', 'all' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertContains( 'AllRuleVisibleBlock', $result['mygroup'] );
		$this->assertNotContains( 'AllRuleHiddenBlock', $result['mygroup'] );
	}

	public function testDetermineBlockRulesNotEqualsAll(): void {
		if ( ! function_exists( 'acf_register_block_type' ) ) {
			$this->markTestSkipped( 'ACF Blocks are not available in this test environment' );
		}

		$this->register_all_rule_block_types();

		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_block_rules( 'MyGroup', 'block', '!=', 'all' );
		$this->assertSame( [], $rules->get_rules() );
	}

	// --- determine_options_rules ---

	public function testDetermineOptionsRulesNotEqualsOptionsPage(): void {
		if ( ! function_exists( 'acf_add_options_page' ) ) {
			$this->markTestSkipped( 'ACF Options Pages are not available in this test environment' );
		}

		foreach ( [ 'not-equal-options-one' => 'NotEqualOptionsOne', 'not-equal-options-two' => 'NotEqualOptionsTwo' ] as $slug => $graphql_name ) {
			acf_add_options_page( [
				'page_title'        => $graphql_name,
				'menu_slug'         => $slug,
				'show_in_graphql'   => true,
				'graphql_type_name' => $graphql_name,
			] );
		}

		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_options_rules( 'MyGroup', 'options_page', '!=', 'not-equal-options-one' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertContains( 'NotEqualOptionsTwo', $result['mygroup'] );
		$this->assertNotContains( 'NotEqualOptionsOne', $result['mygroup'] );
	}

	// --- determine_post_rules ---

	public function testDeterminePostRulesEqualsValidPost(): void {
		$post_id = self::factory()->post->create( [ 'post_type' => 'post' ] );
		$rules   = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_post_rules( 'MyGroup', 'post', '==', (string) $post_id );
		$this->assertSame( [ 'mygroup' => [ 'Post' ] ], $rules->get_rules() );
	}

	public function testDeterminePostRulesNotEquals(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_post_rules( 'MyGroup', 'post', '!=', '1' );
		$this->assertSame( [], $rules->get_rules() );
	}

	// --- determine_rules (page, user_form) ---

	public function testDetermineRulesPage(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_rules( 'MyGroup', 'page', '==', '1' );
		$this->assertSame( [ 'mygroup' => [ 'Page' ] ], $rules->get_rules() );
	}

	public function testDetermineRulesUserForm(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_rules( 'MyGroup', 'user_form', '==', 'all' );
		$this->assertSame( [ 'mygroup' => [ 'User' ] ], $rules->get_rules() );
	}

	public function testDetermineRulesTaxonomy(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_rules( 'MyGroup', 'taxonomy', '==', 'post_tag' );
		$this->assertSame( [ 'mygroup' => [ 'Tag' ] ], $rules->get_rules() );
	}

	// --- determine_location_rules ---

	public function testDetermineLocationRulesSkipsWhenActiveFalse(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [
			[
				'title'    => 'Inactive',
				'active'   => false,
				'location' => [
					[
						[
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'post',
						],
					],
				],
			],
		] );
		$rules->determine_location_rules();
		$this->assertSame( [], $rules->get_rules() );
	}

	public function testDetermineLocationRulesSkipsEmptyParamOrValue(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [
			[
				'title'    => 'Group',
				'location' => [
					[
						[
							'param'    => '',
							'operator' => '==',
							'value'    => 'post',
						],
						[
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => '',
						],
					],
				],
			],
		] );
		$rules->determine_location_rules();
		$this->assertSame( [], $rules->get_rules() );
	}

	public function testDetermineLocationRulesSkipsWhenConflict(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [
			[
				'title'    => 'Group',
				'graphql_field_name' => 'MyGroup',
				'location' => [
					[
						[
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'post',
						],
						[
							'param'    => 'taxonomy',
							'operator' => '==',
							'value'    => 'post_tag',
						],
					],
				],
			],
		] );
		$rules->determine_location_rules();
		// Conflict: post_type + taxonomy. Rule set not applied.
		$this->assertSame( [], $rules->get_rules() );
	}

	public function testDetermineLocationRulesAppliesPostType(): void {
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [
			[
				'title'             => 'Group',
				'graphql_field_name' => 'MyGroup',
				'location'          => [
					[
						[
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'post',
						],
					],
				],
			],
		] );
		$rules->determine_location_rules();
		$this->assertSame( [ 'mygroup' => [ 'Post' ] ], $rules->get_rules() );
	}

	// --- get_graphql_post_template_types ---

	public function testGetGraphqlPostTemplateTypes(): void {
		$rules  = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$templates = $rules->get_graphql_post_template_types();
		$this->assertIsArray( $templates );
		$this->assertArrayHasKey( 'default', $templates );
		$this->assertSame( 'DefaultTemplate', $templates['default'] );
	}

	// --- determine_post_format_rules ---

	public function testDeterminePostFormatRulesWhenPostSupportsFormat(): void {
		$tax = get_taxonomy( 'post_format' );
		if ( ! $tax || empty( $tax->object_type ) || ! in_array( 'post', $tax->object_type, true ) ) {
			$this->markTestSkipped( 'post_format taxonomy or post type support not available' );
		}
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_post_format_rules( 'MyGroup', 'post_format', '==', 'post' );
		$result = $rules->get_rules();
		$this->assertArrayHasKey( 'mygroup', $result );
		$this->assertContains( 'Post', $result['mygroup'] );
	}

	// --- determine_rules default / do_action ---

	public function testDetermineRulesDefaultFiresMatchLocationRuleAction(): void {
		$fired = false;
		add_action( 'wpgraphql/acf/match_location_rule', function ( $fg_name, $param, $operator, $value, $rules_instance ) use ( &$fired ): void {
			$fired = true;
			$this->assertSame( 'MyGroup', $fg_name );
			$this->assertSame( 'custom_param', $param );
			$this->assertSame( '==', $operator );
			$this->assertSame( 'custom_value', $value );
			$this->assertInstanceOf( \WPGraphQL\Acf\LocationRules\LocationRules::class, $rules_instance );
		}, 10, 5 );
		$rules = new \WPGraphQL\Acf\LocationRules\LocationRules( [] );
		$rules->determine_rules( 'MyGroup', 'custom_param', '==', 'custom_value' );
		remove_all_filters( 'wpgraphql/acf/match_location_rule' );
		$this->assertTrue( $fired, 'wpgraphql/acf/match_location_rule should fire for unknown param' );
	}

}
