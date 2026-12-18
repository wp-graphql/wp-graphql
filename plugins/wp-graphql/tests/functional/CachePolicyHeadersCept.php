<?php

/**
 * The Cache-Control header a real HTTP response gets from its cache policy.
 *
 * Over HTTP is the only place to prove the whole path: the request executes, each operation's
 * policy is settled and merged into the response's, and the Router sends the header from it.
 *
 * @see https://github.com/wp-graphql/wp-graphql/issues/4738
 */

$I = new FunctionalTester( $scenario );
$I->wantTo( 'Test the Cache-Control header the cache policy sends' );

$I->haveOptionInDatabase(
	'graphql_general_settings',
	[
		'batch_queries_enabled' => 'on',
	]
);

/**
 * TEST 1: A successful anonymous query is not restricted.
 */
$I->wantTo( 'verify a successful anonymous query is not marked no-store' );

$I->sendGet( TEST_GRAPHQL_ENDPOINT, [ 'query' => '{ generalSettings { title } }' ] );

$I->seeResponseCodeIs( 200 );
$I->seeResponseIsJson();

$response_array = json_decode( $I->grabResponse(), true );
$I->assertArrayNotHasKey( 'errors', $response_array );

$cache_control = $I->grabHttpHeader( 'Cache-Control' );
$I->assertTrue(
	null === $cache_control || false === strpos( (string) $cache_control, 'no-store' ),
	'A successful anonymous response must not be forced to no-store'
);

/**
 * TEST 2: A response with errors is not stored by any cache, so one failure isn't served to
 * every other visitor until it expires.
 */
$I->wantTo( 'verify an error response is marked no-store' );

$I->sendGet( TEST_GRAPHQL_ENDPOINT, [ 'query' => '{ notAField }' ] );

$I->seeResponseIsJson();
$response_array = json_decode( $I->grabResponse(), true );
$I->assertNotEmpty( $response_array['errors'] );

$I->assertStringContainsString( 'no-store', (string) $I->grabHttpHeader( 'Cache-Control' ), 'An error response must be no-store' );

/**
 * TEST 3: In a batch, one operation's error restricts the whole response, since it has one
 * Cache-Control header.
 */
$I->wantTo( 'verify one failing operation makes a batch response no-store' );

$I->haveHttpHeader( 'Content-Type', 'application/json' );
$I->sendPost(
	TEST_GRAPHQL_ENDPOINT,
	json_encode(
		[
			[ 'query' => '{ generalSettings { title } }' ],
			[ 'query' => '{ notAField }' ],
		]
	)
);

$I->seeResponseCodeIs( 200 );
$response_array = json_decode( $I->grabResponse(), true );
$I->assertArrayNotHasKey( 'errors', $response_array[0] );
$I->assertNotEmpty( $response_array[1]['errors'] );

$I->assertStringContainsString( 'no-store', (string) $I->grabHttpHeader( 'Cache-Control' ), 'A batch with a failing operation must be no-store' );
