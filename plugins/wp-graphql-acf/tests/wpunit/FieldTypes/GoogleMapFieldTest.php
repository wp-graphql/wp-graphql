<?php

class GoogleMapFieldTest extends \Tests\WPGraphQL\Acf\WPUnit\AcfFieldTestCase {

	public function setUp(): void {
		parent::setUp();
	}


	public function tearDown(): void {
		parent::tearDown();
	}

	public function get_field_type(): string {
		return 'google_map';
	}

	public function get_expected_field_resolve_type(): ?string {
		return 'AcfGoogleMap';
	}

	public function get_expected_field_resolve_kind(): ?string {
		return 'OBJECT';
	}

}

