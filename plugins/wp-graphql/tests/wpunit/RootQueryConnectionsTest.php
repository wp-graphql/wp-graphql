<?php

class RootQueryConnectionsTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public $admin;

	public function setUp(): void {
		// before
		parent::setUp();

		$this->clearSchema();

		$this->admin = $this->factory()->user->create(
			[
				'role' => 'administrator',
			]
		);
		// your set up methods here
		if ( is_multisite() ) {
			grant_super_admin( $this->admin );
		}
	}

	public function tearDown(): void {
		// your tear down methods here
		$this->clearSchema();
		// then
		parent::tearDown();
	}

	public function testRootQueryToContentTypeConnection(): void {

		$query = '
		{
			contentTypes {
				nodes {
					__typename
					name
				}
			}
		}
		';

		$actual = graphql( [ 'query' => $query ] );

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedNode(
					'contentTypes.nodes',
					[
						'__typename' => 'ContentType',
						'name'       => 'post',
					]
				),
			]
		);
	}

	public function testRootQueryToPluginsConnection(): void {

		$query = '
		{
			plugins {
				nodes {
					__typename
				}
			}
		}
		';

		wp_set_current_user( $this->admin );

		$actual = graphql( [ 'query' => $query ] );

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedNode(
					'plugins.nodes',
					[
						'__typename' => 'Plugin',
					]
				),
			]
		);

		wp_set_current_user( 0 );

		$actual = graphql( [ 'query' => $query ] );

		$this->assertQuerySuccessful(
			$actual,
			[
				/**
				 * @todo 'nodes' should return null.
				 */
				$this->expectedField( 'plugins.nodes', self::IS_FALSY ),
			]
		);
	}

	public function testRootQueryToRegisteredScriptsConnection(): void {

		$query = '
		{
			registeredScripts {
				nodes {
					__typename
				}
			}
		}
		';

		$actual = graphql( [ 'query' => $query ] );

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedNode(
					'registeredScripts.nodes',
					[
						'__typename' => 'EnqueuedScript',
					]
				),
			]
		);
	}

	public function testRootQueryToRegisteredStylesheetsConnection(): void {

		$query = '
		{
			registeredStylesheets {
				nodes {
					__typename
				}
			}
		}
		';

		$actual = graphql( [ 'query' => $query ] );

		$this->assertQuerySuccessful(
			$actual,
			[
				$this->expectedNode(
					'registeredStylesheets.nodes',
					[
						'__typename' => 'EnqueuedStylesheet',
					]
				),
			]
		);
	}

	public function testRootQueryToThemesConnection(): void {
		// Check if themes are available in this environment
		$themes = wp_get_themes();
		if ( empty( $themes ) ) {
			$this->markTestSkipped( 'No themes available in this test environment.' );
		}

		// Themes require theme-related capabilities to view (except for active theme)
		wp_set_current_user( $this->admin );

		$query = '
		{
			themes {
				nodes {
					__typename
				}
			}
		}
		';

		$actual = graphql( [ 'query' => $query ] );

		codecept_debug( $actual );

		$this->assertResponseIsValid( $actual );
		$this->assertNotEmpty( $actual['data']['themes']['nodes'] );
		$this->assertEquals( 'Theme', $actual['data']['themes']['nodes'][0]['__typename'] );
	}

	public function testRootQueryToUserRolesConnection(): void {

		$query = '
		{
			userRoles {
				nodes {
					__typename
				}
			}
		}
		';

		$actual = graphql( [ 'query' => $query ] );

		$this->assertQuerySuccessful(
			$actual,
			[
				/**
				 * @todo 'nodes' should return null.
				 */
				$this->expectedField( 'userRoles.nodes', self::IS_FALSY ),
			]
		);
	}
}
