<?php

class AcfeLanguagesFieldTest extends \Tests\WPGraphQL\Acf\WPUnit\AcfeFieldTestCase {

	public function setUp(): void {
		parent::setUp();
	}


	public function tearDown(): void {
		parent::tearDown();
	}

	public function get_field_type(): string {
		return 'acfe_languages';
	}

	public function get_expected_field_resolve_kind(): ?string {
		return 'LIST';
	}

	public function get_expected_field_resolve_type(): ?string {
		return null;
	}

	public function get_expected_field_of_type(): ?array {
		return [
			'name' => 'ACFE_Language',
		];
	}

	public function get_block_query_fragment(): string {
		return '
		fragment BlockQueryFragment on AcfTestGroup {
		  testAcfeLanguages {
		     __typename
            name
		  }
		}
		';
	}

	public function get_block_data_to_store(): string {
		return 'pt_AO';
	}

	public function get_expected_block_fragment_response(): array {
		return [
			[
				'__typename' => 'ACFE_Language',
				'name' => 'Portuguese',
			]
		];
	}

	public function testFieldExists(): void {
		$field_types = acf_get_field_types();
		if ( class_exists('ACFE_Pro') ) {
			$this->assertArrayHasKey( $this->get_field_type(), $field_types );
		} else {
			$this->assertArrayNotHasKey( $this->get_field_type(), $field_types );
		}
	}

}
