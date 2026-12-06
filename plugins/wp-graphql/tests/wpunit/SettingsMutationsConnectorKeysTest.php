<?php

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Providers\AbstractProvider;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Contracts\RequestAuthenticationInterface;
use WordPress\AiClient\Providers\Http\Contracts\WithRequestAuthenticationInterface;
use WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Models\Contracts\ModelInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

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
		if ( ! class_exists( AiClient::class ) || ! class_exists( 'WPGraphQLTestFakeAiProvider' ) ) {
			$this->markTestSkipped( 'The AI client is not available.' );
		}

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

/*
 * Fakes for the WordPress 7.0+ AI client, declared only when it is loaded.
 * Signatures follow the php-ai-client bundled with WordPress 7.1.4.
 */
if ( class_exists( AbstractProvider::class ) && interface_exists( ProviderAvailabilityInterface::class ) && interface_exists( WithRequestAuthenticationInterface::class ) ) {
	/**
	 * Availability that is configured only for the key `valid-test-key`, so no
	 * network call or real key is involved.
	 */
	class WPGraphQLTestFakeAiAvailability implements ProviderAvailabilityInterface, WithRequestAuthenticationInterface {

		/**
		 * Starts with an empty key, so it is never null and never configured
		 * until a key is set.
		 *
		 * @var \WordPress\AiClient\Providers\Http\Contracts\RequestAuthenticationInterface
		 */
		private $authentication;

		public function __construct() {
			$this->authentication = new ApiKeyRequestAuthentication( '' );
		}

		public function setRequestAuthentication( RequestAuthenticationInterface $authentication ): void {
			$this->authentication = $authentication;
		}

		public function getRequestAuthentication(): RequestAuthenticationInterface {
			return $this->authentication;
		}

		public function isConfigured(): bool {
			return $this->authentication instanceof ApiKeyRequestAuthentication
				&& 'valid-test-key' === $this->authentication->getApiKey();
		}
	}

	/**
	 * A fake AI provider used by the tests above. Its ID matches the connector.
	 */
	class WPGraphQLTestFakeAiProvider extends AbstractProvider {

		protected static function createModel( ModelMetadata $modelMetadata, ProviderMetadata $providerMetadata ): ModelInterface {
			throw new \RuntimeException( 'Not used by the tests.' );
		}

		protected static function createProviderMetadata(): ProviderMetadata {
			return new ProviderMetadata(
				'wpgraphqltestai',
				'WPGraphQL Test AI',
				ProviderTypeEnum::cloud(),
				null,
				RequestAuthenticationMethod::apiKey()
			);
		}

		protected static function createProviderAvailability(): ProviderAvailabilityInterface {
			return new WPGraphQLTestFakeAiAvailability();
		}

		protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface {
			return new WPGraphQLTestFakeAiModelMetadataDirectory();
		}
	}

	/**
	 * An empty model directory. The registry reads it when the provider is
	 * registered, so it must not throw there.
	 */
	class WPGraphQLTestFakeAiModelMetadataDirectory implements ModelMetadataDirectoryInterface {

		/**
		 * @return \WordPress\AiClient\Providers\Models\DTO\ModelMetadata[]
		 */
		public function listModelMetadata(): array {
			return [];
		}

		public function hasModelMetadata( string $modelId ): bool {
			return false;
		}

		public function getModelMetadata( string $modelId ): ModelMetadata {
			throw new \InvalidArgumentException( sprintf( 'No model with ID %s.', $modelId ) );
		}
	}
}
