<?php
/**
 * Fakes for the WordPress 7.0+ AI client, used by SettingsMutationsConnectorKeysTest.
 *
 * They live outside the test file because Codeception reflects every class declared in a
 * test file, so declaring them there fails the whole suite on WordPress versions without
 * the AI client. The test only loads this file when the AI client is available.
 * Signatures follow the php-ai-client bundled with WordPress 7.1.4.
 */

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
