<?php

class EmailFieldTest extends \Tests\WPGraphQL\Acf\WPUnit\AcfFieldTestCase {

	public function setUp(): void {
		parent::setUp();
	}


	public function tearDown(): void {
		parent::tearDown();
	}

	public function get_field_type(): string {
		return 'email';
	}

	public function get_expected_field_resolve_type(): ?string {
		return 'String';
	}

	public function get_acf_clone_fragment(): string {
		return '
		fragment AcfTestGroupFragment on AcfTestGroup {
		  clonedTestEmail
		}
		';
	}

	public function get_clone_value_to_save():string {
		return 'test@example.com';
	}

	public function get_expected_clone_value():string {
		return 'test@example.com';
	}

	public function get_block_query_fragment(): string {
		return '
		fragment BlockQueryFragment on AcfTestGroup {
		  testEmail
		}
		';
	}

	public function get_block_data_to_store(): string {
		return 'test@example.com';
	}

	public function get_expected_block_fragment_response(): string {
		return 'test@example.com';
	}

}
