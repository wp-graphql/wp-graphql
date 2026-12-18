<?php

use WPGraphQL\Cache\CachePolicy;

/**
 * The cache policy's rules: restrictions only get stricter, merging keeps the strictest of
 * both, and the header it calls for matches what it decided.
 *
 * @see https://github.com/wp-graphql/wp-graphql/issues/4738
 */
class CachePolicyTest extends \Tests\WPGraphQL\TestCase\WPGraphQLTestCase {

	public function testANewPolicyIsCacheableAndSaysNothing() {
		$policy = new CachePolicy();

		$this->assertTrue( $policy->is_storable() );
		$this->assertTrue( $policy->is_shared_cacheable() );
		$this->assertFalse( $policy->is_private() );
		$this->assertNull( $policy->get_max_age() );
		$this->assertNull( $policy->get_shared_max_age() );
		$this->assertSame( [], $policy->get_vary() );
		$this->assertSame( [], $policy->get_key_parts() );
		$this->assertSame( [], $policy->get_reasons() );
		$this->assertNull( $policy->get_cache_control_header(), 'An unrestricted policy leaves Cache-Control alone' );
	}

	public function testNoStoreBeatsEverything() {
		$policy = ( new CachePolicy() )
			->max_age( 600, 'saved document' )
			->shared_max_age( 3600, 'purged on change' )
			->no_store( 'post password' );

		$this->assertFalse( $policy->is_storable() );
		$this->assertFalse( $policy->is_shared_cacheable() );
		$this->assertSame( 'no-store', $policy->get_cache_control_header() );

		$policy->make_private( 'viewer-specific' );
		$this->assertSame( 'no-store, private', $policy->get_cache_control_header() );
	}

	public function testPrivateBeatsShared() {
		$policy = ( new CachePolicy() )
			->max_age( 600, 'saved document' )
			->shared_max_age( 3600, 'purged on change' )
			->make_private( 'viewer-specific' );

		$this->assertTrue( $policy->is_storable(), 'The viewer\'s own cache may still store it' );
		$this->assertFalse( $policy->is_shared_cacheable() );
		$this->assertSame( 'private, max-age=600', $policy->get_cache_control_header(), 'A private response never advertises s-maxage' );
	}

	public function testTheShortestLifetimeWins() {
		$policy = ( new CachePolicy() )
			->max_age( 600, 'saved document' )
			->max_age( 60, 'resolver' )
			->max_age( 300, 'another resolver' );

		$this->assertSame( 60, $policy->get_max_age() );
		$this->assertSame( 60, $policy->get_shared_max_age(), 'Shared caches fall back to max-age' );
		$this->assertSame( 'max-age=60', $policy->get_cache_control_header() );
	}

	public function testSharedCachesCanKeepAResponseLongerThanBrowsers() {
		// A cache that is purged on change can keep a response longer than browsers, which can't be.
		$policy = ( new CachePolicy() )
			->max_age( 60, 'saved document', 3600 )
			->shared_max_age( 7200, 'longer' );

		$this->assertSame( 60, $policy->get_max_age() );
		$this->assertSame( 3600, $policy->get_shared_max_age() );
		$this->assertSame( 'max-age=60, s-maxage=3600', $policy->get_cache_control_header() );
	}

	public function testAMaxAgeWithoutASharedLifetimeLimitsSharedCachesToo() {
		// Data that goes stale on its own can't be kept longer by a cache that's purged on change.
		$policy = ( new CachePolicy() )
			->max_age( 60, 'saved document', 3600 )
			->max_age( 30, 'weather' );

		$this->assertSame( 30, $policy->get_max_age() );
		$this->assertSame( 30, $policy->get_shared_max_age() );
		$this->assertSame( 'max-age=30', $policy->get_cache_control_header() );
	}

	public function testASharedLifetimeDoesNotLimitBrowsers() {
		$policy = ( new CachePolicy() )
			->max_age( 600, 'saved document' )
			->shared_max_age( 60, 'short at the edge' );

		$this->assertSame( 600, $policy->get_max_age() );
		$this->assertSame( 60, $policy->get_shared_max_age() );
		$this->assertSame( 'max-age=600, s-maxage=60', $policy->get_cache_control_header() );
	}

	public function testABrowserLifetimeOfZeroStillLetsSharedCachesStore() {
		$policy = ( new CachePolicy() )->max_age( 0, 'browsers must revalidate', 3600 );

		$this->assertTrue( $policy->is_storable() );
		$this->assertTrue( $policy->is_shared_cacheable() );
		$this->assertSame( 'max-age=0, s-maxage=3600', $policy->get_cache_control_header() );
	}

	public function testSharedLifetimeIsNeverLongerThanMaxAgeWhenMaxAgeIsShorter() {
		$policy = ( new CachePolicy() )
			->shared_max_age( 60, 'short shared' )
			->max_age( 30, 'shorter everywhere' );

		$this->assertSame( 30, $policy->get_shared_max_age() );
		$this->assertSame( 'max-age=30', $policy->get_cache_control_header(), 's-maxage is only sent when it differs from max-age' );
	}

	public function testSharedLifetimeAloneIsSentAsSMaxage() {
		$policy = ( new CachePolicy() )->shared_max_age( 3600, 'purged on change' );

		$this->assertNull( $policy->get_max_age() );
		$this->assertSame( 's-maxage=3600', $policy->get_cache_control_header() );
	}

	public function testALifetimeOfZeroIsNotStorable() {
		$policy = ( new CachePolicy() )->max_age( 0, 'stale immediately' );

		$this->assertFalse( $policy->is_storable() );
		$this->assertFalse( $policy->is_shared_cacheable() );

		$shared_only = ( new CachePolicy() )->shared_max_age( -5, 'negative counts as zero' );

		$this->assertTrue( $shared_only->is_storable(), 'A browser may still store it' );
		$this->assertFalse( $shared_only->is_shared_cacheable() );
		$this->assertSame( 0, $shared_only->get_shared_max_age() );
	}

	public function testVaryAccumulatesWithoutDuplicates() {
		$policy = ( new CachePolicy() )
			->vary( 'X-GraphQL-Locale' )
			->vary( 'x-graphql-locale', 'locale' )
			->vary( ' ' )
			->vary( 'X-GraphQL-Variant' );

		$this->assertSame( [ 'X-GraphQL-Locale', 'X-GraphQL-Variant' ], $policy->get_vary() );
		$this->assertTrue( $policy->is_shared_cacheable(), 'Varying does not stop caching' );
	}

	public function testKeyPartsAccumulateSortedByName() {
		$policy = ( new CachePolicy() )
			->add_key_part( 'variant', 'b' )
			->add_key_part( 'locale', 'fr_FR' )
			->add_key_part( 'locale', 'fr_FR' )
			->add_key_part( 'locale', 'de_DE' );

		$this->assertSame(
			[
				'locale'  => [ 'fr_FR', 'de_DE' ],
				'variant' => [ 'b' ],
			],
			$policy->get_key_parts()
		);
	}

	public function testReasonsAreRecordedOncePerDirective() {
		$policy = ( new CachePolicy() )
			->no_store( 'post password' )
			->no_store( 'post password' )
			->make_private( 'post password' )
			->vary( 'X-GraphQL-Locale' );

		$this->assertSame(
			[
				[
					'directive' => 'no-store',
					'reason'    => 'post password',
				],
				[
					'directive' => 'private',
					'reason'    => 'post password',
				],
			],
			$policy->get_reasons(),
			'A vary without a reason records none'
		);
	}

	public function testMergeKeepsTheStrictestOfBoth() {
		$response = ( new CachePolicy() )
			->max_age( 600, 'saved document' )
			->shared_max_age( 3600, 'purged on change' )
			->vary( 'X-GraphQL-Locale' )
			->add_key_part( 'locale', 'fr_FR' );

		$operation = ( new CachePolicy() )
			->max_age( 60, 'resolver' )
			->make_private( 'viewer-specific' )
			->vary( 'X-GraphQL-Variant' )
			->add_key_part( 'locale', 'de_DE' );

		$response->merge( $operation );

		$this->assertTrue( $response->is_private() );
		$this->assertTrue( $response->is_storable() );
		$this->assertSame( 60, $response->get_max_age() );
		$this->assertSame( 60, $response->get_shared_max_age() );
		$this->assertSame( [ 'X-GraphQL-Locale', 'X-GraphQL-Variant' ], $response->get_vary() );
		$this->assertSame( [ 'locale' => [ 'fr_FR', 'de_DE' ] ], $response->get_key_parts() );
		$this->assertCount( 4, $response->get_reasons() );

		$response->merge( ( new CachePolicy() )->no_store( 'response has errors' ) );
		$this->assertFalse( $response->is_storable() );

		// Merging a cacheable policy in can never loosen anything.
		$response->merge( new CachePolicy() );
		$this->assertFalse( $response->is_storable() );
		$this->assertTrue( $response->is_private() );
	}

	public function testMergeKeepsAnUnsetLifetimeUnset() {
		$policy = new CachePolicy();
		$policy->merge( ( new CachePolicy() )->no_store( 'preview' ) );

		$this->assertNull( $policy->get_max_age() );
		$this->assertNull( $policy->get_shared_max_age() );
	}

	public function testAFinalPolicyIgnoresNewRestrictions() {
		$this->setExpectedIncorrectUsage( 'WPGraphQL\Cache\CachePolicy::no_store' );

		$policy = ( new CachePolicy() )->max_age( 600, 'saved document' )->finalize();
		$policy->no_store( 'too late' );

		$this->assertTrue( $policy->is_final() );
		$this->assertTrue( $policy->is_storable(), 'The late restriction was reported and ignored' );
		$this->assertSame( 'max-age=600', $policy->get_cache_control_header() );
	}

	public function testAFinalPolicyIgnoresMerges() {
		$this->setExpectedIncorrectUsage( 'WPGraphQL\Cache\CachePolicy::merge' );

		$policy = ( new CachePolicy() )->finalize();
		$policy->merge( ( new CachePolicy() )->no_store( 'too late' ) );

		$this->assertTrue( $policy->is_storable() );
	}
}
