<?php

class AcfeTaxonomiesFieldTest extends \Tests\WPGraphQL\Acf\WPUnit\AcfeFieldTestCase {

	public function setUp(): void {
		parent::setUp();
	}


	public function tearDown(): void {
		parent::tearDown();
	}

	public function get_field_type(): string {
		return 'acfe_taxonomies';
	}

	public function get_expected_field_resolve_kind(): ?string {
		return 'LIST';
	}

	public function get_expected_field_resolve_type(): ?string {
		return null;
	}

	public function get_expected_field_of_type(): ?array {
		return [
			'name' => 'Taxonomy',
		];
	}

	public function get_block_query_fragment(): string {
		return '
		fragment BlockQueryFragment on AcfTestGroup {
		  testAcfeTaxonomies {
		    __typename
		    name
		  }
		}
		';
	}

	public function get_block_data_to_store(): array {
		return [
			'category',
			'post_tag'
		];
	}

	public function get_expected_block_fragment_response(): array {
		return [
			[
				'__typename' => 'Taxonomy',
				'name' => 'category',
			],
			[
				'__typename' => 'Taxonomy',
				'name' => 'post_tag',
			],
		];
	}

	public function testFieldExists(): void {
		$field_types = acf_get_field_types();
		$this->assertArrayHasKey( $this->get_field_type(), $field_types );
	}

}
