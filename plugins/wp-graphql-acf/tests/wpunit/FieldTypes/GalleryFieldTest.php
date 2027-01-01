<?php

class GalleryFieldTest extends \Tests\WPGraphQL\Acf\WPUnit\AcfFieldTestCase {

	public function setUp(): void {
		parent::setUp();
	}


	public function tearDown(): void {
		parent::tearDown();
	}

	public function get_field_type(): string {
		return 'gallery';
	}

	public function get_expected_field_resolve_type(): ?string {
		return 'AcfMediaItemConnection';
	}

	public function get_expected_field_resolve_kind(): ?string {
		return 'OBJECT';
	}

	public function get_block_query_fragment(): string {
		return '
		fragment BlockQueryFragment on AcfTestGroup {
		  testGallery {
		    nodes {
		      __typename
		      databaseId
		    }
		  }
		}
		';
	}

	public function get_block_data_to_store(): array {
		return [ $this->imageId ];
	}

	public function get_expected_block_fragment_response(): array {
		return [
			'nodes' => [
				[
					'__typename' => 'MediaItem',
					'databaseId' => $this->imageId
				]
			]
		];
	}

}
