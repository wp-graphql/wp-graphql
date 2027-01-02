<?php

use WPGraphQL\Acf\FieldConfig;
use WPGraphQL\Acf\Registry;

/**
 * Regression tests for wp-graphql/wp-graphql#4537.
 *
 * Building the schema looked up every ACF field by its key with its own query, including the
 * generated keys of cloned fields, which ACF never stores.
 */
class FieldConfigBatchLookupTest extends \Tests\WPGraphQL\Acf\WPUnit\WPGraphQLAcfTestCase {

	/**
	 * Keeps keys unique, so ACF's caches never serve a field of an earlier test.
	 *
	 * @var string
	 */
	protected $suffix;

	/**
	 * @var array<string,bool>
	 */
	protected $acf_filters;

	/**
	 * @var int[]
	 */
	protected $imported = [];

	/**
	 * Keys looked up one by one, and the key lists looked up in a batch.
	 *
	 * @var array{single: string[], batch: array[]}
	 */
	protected $lookups = [ 'single' => [], 'batch' => [] ];

	public function setUp(): void {
		parent::setUp();

		$this->suffix      = uniqid();
		$this->acf_filters = acf_get_filters();

		add_action(
			'pre_get_posts',
			function ( \WP_Query $query ): void {
				if ( 'acf-field' !== $query->get( 'post_type' ) ) {
					return;
				}
				if ( $query->get( 'acf_field_key' ) && false !== strpos( $query->get( 'acf_field_key' ), $this->suffix ) ) {
					$this->lookups['single'][] = $query->get( 'acf_field_key' );
				}
				if ( isset( $query->query['post_name__in'] ) ) {
					$this->lookups['batch'][] = array_values(
						array_filter(
							(array) $query->get( 'post_name__in' ),
							function ( $key ): bool {
								return false !== strpos( $key, $this->suffix );
							}
						)
					);
				}
			}
		);
	}

	public function tearDown(): void {
		foreach ( $this->imported as $id ) {
			acf_delete_field_group( $id );
		}
		acf_set_filters( $this->acf_filters );

		parent::tearDown();
	}

	protected function field( string $name, array $config = [] ): array {
		return array_merge(
			[
				'key'                => "field_batch_{$name}_{$this->suffix}",
				'name'               => "batch_{$name}",
				'label'              => $name,
				'type'               => 'text',
				'show_in_graphql'    => 1,
				'graphql_field_name' => $name,
			],
			$config
		);
	}

	protected function group( string $name, array $fields, array $config = [] ): array {
		return array_merge(
			[
				'key'                => "group_batch_{$name}_{$this->suffix}",
				'title'              => $name,
				'location'           => [ [ [ 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ] ] ],
				'show_in_graphql'    => 1,
				'graphql_field_name' => $name,
				'fields'             => $fields,
			],
			$config
		);
	}

	protected function store( array $group ): array {
		$group            = acf_import_field_group( $group );
		$this->imported[] = $group['ID'];

		return $group;
	}

	/**
	 * Forget what ACF loaded while the fields were stored, as at the start of a request.
	 */
	protected function forget_loaded_fields(): void {
		acf_get_store( 'fields' )->reset();
		wp_cache_flush();
		$this->lookups = [ 'single' => [], 'batch' => [] ];
	}

	public function testStoredFieldsAreLoadedInOneBatch(): void {
		$this->store( $this->group( 'batchOne', [ $this->field( 'one' ), $this->field( 'two', [ 'type' => 'group', 'sub_fields' => [ $this->field( 'nested' ) ] ] ) ] ) );
		$this->store( $this->group( 'batchTwo', [ $this->field( 'three' ), $this->field( 'four' ) ] ) );
		$this->store( $this->group( 'batchHidden', [ $this->field( 'hidden' ) ], [ 'show_in_graphql' => 0 ] ) );
		$this->forget_loaded_fields();

		$loaded = [];
		add_filter(
			'acf/load_field',
			static function ( $field ) use ( &$loaded ) {
				$loaded[]                     = $field['key'];
				$field['graphql_description'] = 'Filtered ' . $field['label'];
				return $field;
			}
		);

		$actual = $this->graphql( [ 'query' => '{ one: __type( name: "BatchOne" ) { fields { name description } } two: __type( name: "BatchTwo" ) { fields { name } } }' ] );

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( [], $this->lookups['single'] );
		$this->assertCount( 1, $this->lookups['batch'] );
		$this->assertContains( 'Filtered one', wp_list_pluck( $actual['data']['one']['fields'], 'description' ) );
		$this->assertContains( 'four', wp_list_pluck( $actual['data']['two']['fields'], 'name' ) );
		$this->assertNotContains( $this->field( 'hidden' )['key'], $loaded );
	}

	public function testOnlyFieldsThatNeedALookupAreBatched(): void {
		$registry = new Registry();
		$this->store( $this->group( 'batchStored', [ $this->field( 'held' ), $this->field( 'unnamed' ), $this->field( 'skipped' ) ] ) );
		acf_add_local_field_group( $this->group( 'batchLocal', [ $this->field( 'local' ) ] ) );
		$this->forget_loaded_fields();
		acf_get_field( $this->field( 'held' )['key'] );
		$registry->register_field_group( 'BatchRegistered', [] );

		$registry->register_acf_field_groups_to_graphql(
			[
				$this->group(
					'batchMixed',
					[],
					[
						'sub_fields' => [
							$this->field( 'held' ),
							$this->field( 'local' ),
							$this->field( 'unnamed', [ 'name' => '', 'label' => '', 'graphql_field_name' => '' ] ),
							$this->field( 'custom', [ 'key' => "custom_{$this->suffix}" ] ),
						],
					]
				),
				// These groups are skipped: no type name, a type name already taken, a type already registered.
				$this->group( '', [], [ 'sub_fields' => [ $this->field( 'skipped' ) ] ] ),
				$this->group( 'batchMixed', [], [ 'sub_fields' => [ $this->field( 'skipped' ) ] ] ),
				$this->group( 'batchRegistered', [], [ 'sub_fields' => [ $this->field( 'skipped' ) ] ] ),
			]
		);
		$this->assertSame( [], $this->lookups['batch'] );

		// A key without a stored field is tried once.
		foreach ( [ 'batchFirst', 'batchSecond' ] as $name ) {
			$registry->register_acf_field_groups_to_graphql( [ $this->group( $name, [], [ 'sub_fields' => [ $this->field( 'missing' ) ] ] ) ] );
		}
		$this->assertSame( [ [ $this->field( 'missing' )['key'] ] ], $this->lookups['batch'] );
	}

	public function testBatchFindsTheSamePostAsAcf(): void {
		global $wpdb;

		$group = $this->store( $this->group( 'batchShared', [ $this->field( 'shared', [ 'label' => 'Zed' ] ), $this->field( 'other', [ 'label' => 'Alpha' ] ) ] ) );
		$key   = $this->field( 'shared' )['key'];
		$wpdb->update( $wpdb->posts, [ 'post_name' => $key ], [ 'post_parent' => $group['ID'], 'post_excerpt' => 'batch_other' ] );
		$wpdb->update( $wpdb->posts, [ 'menu_order' => 0 ], [ 'post_name' => $key ] );
		$this->forget_loaded_fields();
		$expected = acf_get_field( $key );
		$this->forget_loaded_fields();

		( new Registry() )->register_acf_field_groups_to_graphql( [ $this->group( 'batchShared', [], [ 'sub_fields' => [ $this->field( 'shared' ), $this->field( 'missing' ) ] ] ) ] );

		$this->assertSame( [ $this->field( 'missing' )['key'] ], $this->lookups['single'] );
		$this->assertSame( 'Alpha', $expected['label'] );
		$this->assertSame( $expected['ID'], acf_get_store( 'fields' )->get( $key )['ID'] );
	}

	public function testGeneratedCloneKeysAreNotLookedUp(): void {
		if ( ! $this->is_acf_pro ) {
			$this->markTestSkipped( 'ACF Pro is not active so this test will not run.' );
		}

		$target = $this->store( $this->group( 'batchTarget', [ $this->field( 'cloned' ) ], [ 'show_in_graphql' => 0 ] ) );
		$clone  = $this->field( 'clone', [ 'type' => 'clone', 'clone' => [ $target['key'] ], 'display' => 'seamless' ] );
		$host   = $this->field( 'host', [ 'type' => 'group', 'sub_fields' => [ $clone ] ] );
		$this->store( $this->group( 'batchHost', [ $host ] ) );
		acf_get_store( 'fields' )->reset();

		update_field( $host['key'], [ 'batch_cloned' => 'cloned value' ], $this->published_post->ID );
		$this->forget_loaded_fields();

		$actual = $this->graphql(
			[
				'query'     => 'query ( $id: ID! ) { post( id: $id, idType: DATABASE_ID ) { batchHost { host { cloned } } } }',
				'variables' => [ 'id' => $this->published_post->ID ],
			]
		);

		$this->assertArrayNotHasKey( 'errors', $actual );
		$this->assertSame( 'cloned value', $actual['data']['post']['batchHost']['host']['cloned'] );
		$this->assertSame( [], $this->lookups['single'] );
		$this->assertSame( [ [ $host['key'] ] ], $this->lookups['batch'] );
	}

	public function testClonedFieldThatKeepsItsKeyIsStillLookedUp(): void {
		$group = $this->group( 'batchKept', [ $this->field( 'kept', [ 'instructions' => 'Stored' ] ) ] );
		acf_add_local_field_group( $group );

		// The shape ACF gives a field in a group display clone.
		$key    = $this->field( 'kept' )['key'];
		$cloned = array_merge( acf_get_field( $key ), [ '_clone' => $this->field( 'clone' )['key'], '__key' => $key, 'instructions' => 'Cloned' ] );

		$config = new FieldConfig( $cloned, $group, new Registry() );

		$this->assertSame( 'Stored', $config->get_acf_field()['instructions'] );
	}
}
