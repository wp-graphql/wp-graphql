<?php

use WordPress\AiClient\AiClient;

/**
 * updateSettings checks AI provider API keys the way the REST settings
 * endpoint does: a key the provider does not accept is stored as an empty
 * string.
 *
 * Regression test for #4645.
 */
class SettingsMutationsConnectorKeysTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	private const AI_CONNECTOR     = 'wpgraphqltestai';
	private const AI_OPTION        = 'wpgraphql_test_ai_api_key';
	private const OTHER_CONNECTOR  = 'wpgraphqltestspam';
	private const OTHER_OPTION     = 'wpgraphql_test_spam_api_key';
	private const AI_INPUT_FIELD   = 'connectorsSettingsWpgraphqlTestAiApiKey';
	private const SPAM_INPUT_FIELD = 'connectorsSettingsWpgraphqlTestSpamApiKey';

	/**
	 * @var int
	 */
	public $admin;

	/**
	 * Connector IDs registered by the current test.
	 *
	 * @var string[]
	 */
	private $connectors = [];

	/**
	 * Settings registered by the current test.
	 *
	 * @var string[]
	 */
	private $settings = [];

	public function setUp(): void {
		parent::setUp();

		if ( ! function_exists( 'wp_get_connectors' ) || ! function_exists( '_wp_connectors_is_ai_api_key_valid' ) || ! class_exists( 'WP_Connector_Registry' ) || null === WP_Connector_Registry::get_instance() ) {
			$this->markTestSkipped( 'AI provider key checks require the WordPress 7.0 connectors API.' );
		}

		$this->admin = $this->factory->user->create( [ 'role' => 'administrator' ] );

		if ( is_multisite() ) {
			grant_super_admin( $this->admin );
		}

		wp_set_current_user( $this->admin );
	}

	public function tearDown(): void {
		$registry = class_exists( 'WP_Connector_Registry' ) ? WP_Connector_Registry::get_instance() : null;

		foreach ( $this->connectors as $id ) {
			if ( null !== $registry && $registry->is_registered( $id ) ) {
				$registry->unregister( $id );
			}
		}
		foreach ( $this->settings as $option ) {
			unregister_setting( 'connectors', $option );
			delete_option( $option );
		}
		$this->connectors = [];
		$this->settings   = [];

		wp_set_current_user( 0 );
		$this->clearSchema();
		parent::tearDown();
	}

	/**
	 * Registers a connector and its setting, as core does for connectors.
	 */
	private function register_connector( string $id, string $type, string $option ): void {
		$registered = WP_Connector_Registry::get_instance()->register(
			$id,
			[
				'name'           => 'WPGraphQL Test ' . $id,
				'type'           => $type,
				'authentication' => [
					'method'       => 'api_key',
					'setting_name' => $option,
				],
			]
		);

		$this->assertNotNull( $registered, 'The test connector should register.' );
		$this->connectors[] = $id;

		register_setting(
			'connectors',
			$option,
			[
				'type'         => 'string',
				'default'      => '',
				'show_in_rest' => true,
			]
		);
		$this->settings[] = $option;
		$this->clearSchema();
	}

	/**
	 * Registers a fake AI provider that accepts only `valid-test-key`.
	 *
	 * The AI client registry can't remove providers and caches availability per
	 * provider class, so the provider is registered once and kept. Each key
	 * check sets the request authentication itself, through
	 * `_wp_connectors_is_ai_api_key_valid()`, before asking the provider.
	 */
	private function register_fake_provider(): void {
		if ( ! class_exists( AiClient::class ) || ! class_exists( 'WordPress\\AiClient\\Providers\\AbstractProvider' ) ) {
			$this->markTestSkipped( 'The AI client is not available.' );
		}

		require_once __DIR__ . '/../_data/classes/FakeAiProvider.php';

		$registry = AiClient::defaultRegistry();
		if ( ! $registry->hasProvider( self::AI_CONNECTOR ) ) {
			$registry->registerProvider( WPGraphQLTestFakeAiProvider::class );
		}
	}

	/**
	 * @param array<string,string> $input
	 *
	 * @return array<string,mixed>
	 */
	private function update_settings( array $input ): array {
		$actual = $this->graphql(
			[
				'query'     => 'mutation ( $input: UpdateSettingsInput! ) { updateSettings( input: $input ) { clientMutationId } }',
				'variables' => [ 'input' => array_merge( [ 'clientMutationId' => 'keys' ], $input ) ],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual, isset( $actual['errors'] ) ? wp_json_encode( $actual['errors'] ) : '' );

		return $actual;
	}

	/**
	 * A key the AI provider accepts is stored.
	 */
	public function testValidAiKeyIsStored(): void {
		$this->register_fake_provider();
		$this->register_connector( self::AI_CONNECTOR, 'ai_provider', self::AI_OPTION );

		$this->update_settings( [ self::AI_INPUT_FIELD => 'valid-test-key' ] );

		$this->assertSame( 'valid-test-key', get_option( self::AI_OPTION ) );
	}

	/**
	 * A key the AI provider rejects is stored as an empty string, like REST.
	 */
	public function testInvalidAiKeyIsStoredEmpty(): void {
		$this->register_fake_provider();
		$this->register_connector( self::AI_CONNECTOR, 'ai_provider', self::AI_OPTION );
		update_option( self::AI_OPTION, 'valid-test-key' );

		$this->update_settings( [ self::AI_INPUT_FIELD => 'wrong-key' ] );

		$this->assertSame( '', get_option( self::AI_OPTION ) );
	}

	/**
	 * An AI connector whose provider is not registered in the AI client can't
	 * be checked, which counts as a rejected key.
	 */
	public function testAiKeyForUnregisteredProviderIsStoredEmpty(): void {
		$this->register_connector( 'wpgraphqltestunknown', 'ai_provider', self::AI_OPTION );
		$this->setExpectedIncorrectUsage( '_wp_connectors_is_ai_api_key_valid' );

		$this->update_settings( [ self::AI_INPUT_FIELD => 'valid-test-key' ] );

		$this->assertSame( '', get_option( self::AI_OPTION ) );
	}

	/**
	 * A connector that is not an AI provider keeps whatever it is given.
	 */
	public function testNonAiConnectorKeyIsStoredAsIs(): void {
		$this->register_connector( self::OTHER_CONNECTOR, 'spam_filtering', self::OTHER_OPTION );

		$this->update_settings( [ self::SPAM_INPUT_FIELD => 'anything-goes' ] );

		$this->assertSame( 'anything-goes', get_option( self::OTHER_OPTION ) );
	}

	/**
	 * A masked value still means "unchanged" and is not written.
	 */
	public function testMaskedValueIsNotWritten(): void {
		$this->register_fake_provider();
		$this->register_connector( self::AI_CONNECTOR, 'ai_provider', self::AI_OPTION );
		update_option( self::AI_OPTION, 'valid-test-key' );

		$this->update_settings( [ self::AI_INPUT_FIELD => "\u{2022}\u{2022}\u{2022}-key" ] );

		$this->assertSame( 'valid-test-key', get_option( self::AI_OPTION ) );
	}
}
