<?php

/**
 * Regression test for #4538: a Clone field with "Prefix Field Names" turned on and no fields
 * selected crashed the schema build, because ACF stores the empty "Fields" setting as an empty
 * string and the clone field type passed it to `array_map()`.
 *
 * The empty clone adds nothing to the schema, and the rest of its field group still works.
 */
class EmptyPrefixedCloneFieldTest extends \Tests\WPGraphQL\Acf\WPUnit\WPGraphQLAcfTestCase {

	public function setUp(): void {
		parent::setUp();

		if ( ! $this->is_acf_pro ) {
			$this->markTestSkipped( 'ACF Pro is not active so this test will not run.' );
		}
	}

	public function empty_clone_cases(): array {
		return [
			'empty string, registered in PHP'        => [ 'local', '' ],
			'empty list, registered in PHP'          => [ 'local', [] ],
			'empty string, stored in the database'   => [ 'database', '' ],
		];
	}

	/**
	 * @dataProvider empty_clone_cases
	 *
	 * @param string       $storage Where the field group lives: 'local' or 'database'.
	 * @param string|array $clone   The clone field's "Fields" setting.
	 */
	public function testEmptyPrefixedCloneDoesNotBreakTheSchema( string $storage, $clone ): void {
		// Unique keys, so a database-stored group from one case is never served from ACF's caches in the next.
		$suffix = uniqid();

		$field_group = [
			'key'                => "group_empty_prefixed_clone_{$suffix}",
			'title'              => 'Empty Prefixed Clone',
			'location'           => [ [ [ 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ] ] ],
			'show_in_graphql'    => 1,
			'graphql_field_name' => 'emptyPrefixedClone',
			'fields'             => [
				[
					'key'                => "field_empty_prefixed_clone_text_{$suffix}",
					'name'               => 'empty_prefixed_clone_text',
					'label'              => 'Text',
					'type'               => 'text',
					'show_in_graphql'    => 1,
					'graphql_field_name' => 'text',
				],
				[
					'key'                => "field_empty_prefixed_clone_clone_{$suffix}",
					'name'               => 'empty_prefixed_clone_clone',
					'label'              => 'Clone',
					'type'               => 'clone',
					'clone'              => $clone,
					'display'            => 'seamless',
					'prefix_label'       => 0,
					'prefix_name'        => 1,
					'show_in_graphql'    => 1,
					'graphql_field_name' => 'emptyClone',
				],
			],
		];

		if ( 'local' === $storage ) {
			acf_add_local_field_group( $field_group );
		} else {
			acf_import_field_group( $field_group );
			acf_get_store( 'fields' )->reset();
		}

		update_field( "field_empty_prefixed_clone_text_{$suffix}", 'still here', $this->published_post->ID );

		$actual = $this->graphql(
			[
				'query'     => '
				query ( $id: ID! ) {
					post( id: $id, idType: DATABASE_ID ) {
						emptyPrefixedClone {
							text
						}
					}
				}',
				'variables' => [ 'id' => $this->published_post->ID ],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'still here', $actual['data']['post']['emptyPrefixedClone']['text'] );

		$type = $this->graphql( [ 'query' => '{ __type( name: "EmptyPrefixedClone" ) { fields { name } } }' ] );

		$this->assertArrayNotHasKey( 'errors', $type );
		$this->assertNotContains( 'emptyClone', wp_list_pluck( $type['data']['__type']['fields'], 'name' ) );
	}
}
