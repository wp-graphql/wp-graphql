<?php
namespace WPGraphQL\SmartCache\Cache;

use Exception;
use GraphQLRelay\Relay;
use WP_Comment;
use WP_Post;
use WP_Term;
use WP_User;
use WPGraphQL\Model\Menu;
use WPGraphQL\SmartCache\Admin\Settings;

/**
 * This class handles the invalidation of the WPGraphQL Caches
 */
class Invalidation {

	/**
	 * @var Collection
	 */
	public $collection;

	/**
	 * @var array | null
	 */
	protected static $ignored_meta_keys = null;

	/**
	 * Memoized map of option name => settings-group invalidation info, built once
	 * per request from core's normalized settings map. Null until first built.
	 *
	 * @var array<string,array{group:string,purge_all:bool}>|null
	 */
	protected $setting_option_group_map = null;

	/**
	 * Instantiate the Cache Invalidation class
	 *
	 * @param Collection $collection
	 * @return void
	 */
	public function __construct( Collection $collection ) {
		$this->collection = $collection;
	}

	/**
	 * Initialize the actions to listen for
	 *
	 * @return void
	 */
	public function init() {
		// @phpcs:ignore
		do_action( 'graphql_cache_invalidation_init', $this );

		// Listen for purge all, purge now request
		add_action( 'wpgraphql_cache_purge_all', [ $this, 'on_purge_all_cb' ], 10, 0 );

		## Log Purge Events
		add_action( 'graphql_purge', [ $this, 'log_purge_events' ], 10, 3 );

		## POST ACTIONS

		// listen for posts to transition statuses, so we know when to purge
		add_action( 'transition_post_status', [ $this, 'on_transition_post_status_cb' ], 10, 3 );

		// listen for changes to the post author.
		// This will need to evict list queries.
		add_action( 'post_updated', [ $this, 'on_post_updated_cb' ], 10, 3 );

		// listen for posts to be deleted. Queries with deleted nodes should be purged.
		add_action( 'deleted_post', [ $this, 'on_deleted_post_cb' ], 10, 2 );

		// listen to updates to post meta
		add_action( 'updated_post_meta', [ $this, 'on_postmeta_change_cb' ], 10, 4 );

		// listen for when meta is inserted the first time
		// the updated_post_meta hook only runs when meta is being updated,
		// not when its being inserted (added) the first time
		add_action( 'added_post_meta', [ $this, 'on_postmeta_change_cb' ], 10, 4 );

		// listen for when meta is deleted
		add_action( 'deleted_post_meta', [ $this, 'on_postmeta_change_cb' ], 10, 4 );

		## TERM ACTIONS

		add_action( 'created_term', [ $this, 'on_created_term_cb' ], 10, 3 );
		add_action( 'delete_term', [ $this, 'on_deleted_term_cb' ], 10, 4 );
		add_action( 'added_term_meta', [ $this, 'on_updated_term_meta_cb' ], 10, 4 );
		add_action( 'updated_term_meta', [ $this, 'on_updated_term_meta_cb' ], 10, 4 );
		add_action( 'deleted_term_meta', [ $this, 'on_updated_term_meta_cb' ], 10, 4 );

		// When a term is saved, make sure it's an update, then purge nodes for that term
		add_action( 'saved_term', [ $this, 'on_saved_term_cb' ], 10, 5 );

		// When term relationships change
		add_action( 'added_term_relationship', [ $this, 'on_added_term_relationship_cb' ], 10, 3 );
		add_action( 'deleted_term_relationships', [ $this, 'on_deleted_term_relationship_cb' ], 10, 3 );

		## USER ACTIONS

		// user/author
		add_action( 'updated_user_meta', [ $this, 'on_user_meta_change_cb' ], 10, 4 );
		add_action( 'added_user_meta', [ $this, 'on_user_meta_change_cb' ], 10, 4 );
		add_action( 'deleted_user_meta', [ $this, 'on_user_meta_change_cb' ], 10, 4 );
		add_action( 'profile_update', [ $this, 'on_user_profile_update_cb' ], 10, 2 );
		add_action( 'deleted_user', [ $this, 'on_user_deleted_cb' ], 10, 2 );

		## MENU ACTIONS

		add_filter( 'pre_set_theme_mod_nav_menu_locations', [ $this, 'on_set_nav_menu_locations_cb' ], 10, 2 );
		add_action( 'wp_update_nav_menu', [ $this, 'on_update_nav_menu_cb' ], 10, 1 );
		add_action( 'wp_create_nav_menu', [ $this, 'on_create_nav_menu_cb' ], 10, 2 );

		add_action( 'added_term_meta', [ $this, 'on_updated_menu_meta_cb' ], 10, 4 );
		add_action( 'updated_term_meta', [ $this, 'on_updated_menu_meta_cb' ], 10, 4 );
		add_action( 'deleted_term_meta', [ $this, 'on_updated_menu_meta_cb' ], 10, 4 );

		// @todo: evict caches when meta on menu items are changed. This happens outside *_post_meta hooks as nav_menu_item is a "different" type of post type
		add_action( 'added_term_relationship', [ $this, 'on_menu_item_added_to_menu_cb' ], 10, 3 );
		add_action( 'wp_update_nav_menu_item', [ $this, 'on_menu_item_updated_cb' ], 10, 3 );
		add_action( 'deleted_post', [ $this, 'on_menu_item_deleted_cb' ], 10, 2 );

		add_action( 'updated_post_meta', [ $this, 'on_menu_item_change_cb' ], 10, 4 );
		add_action( 'added_post_meta', [ $this, 'on_menu_item_change_cb' ], 10, 4 );
		add_action( 'deleted_post_meta', [ $this, 'on_menu_item_change_cb' ], 10, 4 );

		## MEDIA ACTIONS

		add_action( 'add_attachment', [ $this, 'on_add_attachment_cb' ], 10, 1 );
		add_action( 'edit_attachment', [ $this, 'on_edit_attachment_cb' ], 10, 1 );
		add_action( 'delete_attachment', [ $this, 'on_delete_attachment' ], 10, 1 );
		add_action( 'wp_save_image_editor_file', [ $this, 'on_save_image_file_cb' ], 10, 5 );
		add_action( 'wp_save_image_file', [ $this, 'on_save_image_file_cb' ], 10, 5 );

		## Comment actions

		add_action( 'wp_insert_comment', [ $this, 'on_insert_comment_cb' ], 10, 2 );
		add_action( 'transition_comment_status', [ $this, 'on_comment_transition_cb' ], 10, 3 );

		## Settings actions

		// A single updated_option listener covers every write path (REST, wp-admin,
		// WP-CLI, and the updateSettings mutation all call update_option()).
		add_action( 'updated_option', [ $this, 'on_updated_option_cb' ], 10, 3 );

		// The option => settings-group map is memoized per request; drop it when the
		// type registry is (re)built so a schema change is reflected on the next
		// lookup (also keeps the map deterministic across a long-lived process).
		add_action( 'graphql_register_types', [ $this, 'reset_setting_option_group_map' ], 10, 0 );
	}

	/**
	 * Return a list of ignored meta keys
	 *
	 * @return array
	 */
	public static function get_ignored_meta_keys() {
		if ( null !== self::$ignored_meta_keys ) {
			return self::$ignored_meta_keys;
		}

		// Default list of ignored meta keys
		$ignored_meta_keys = [
			// see: https://github.com/wp-graphql/wp-graphql-smart-cache/issues/206
			'apple_news_notice',
			// The user's login sessions, written on every login and logout. No query can read them.
			'session_tokens',
		];

		$ignored_meta_keys = apply_filters( 'graphql_cache_ignored_meta_keys', $ignored_meta_keys );

		// make sure the filter returns an array
		self::$ignored_meta_keys = is_array( $ignored_meta_keys ) ? $ignored_meta_keys : [];

		// return the ignored meta keys array
		return self::$ignored_meta_keys;
	}

	/**
	 * Determines whether the meta should be tracked or not.
	 *
	 * By default, meta keys that start with an underscore are treated as
	 * private and are not tracked for cache evictions. They can be filtered to
	 * be allowed.
	 *
	 * @param string $meta_key Metadata key.
	 * @param mixed $meta_value Metadata value. Serialized if non-scalar.
	 * @param object $object The object the metadata is for.
	 *
	 * @return bool
	 */
	public function should_track_meta( $meta_key, $meta_value, $object ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.objectFound -- renaming a public method's parameter breaks callers that pass it by name.

		/**
		 * This filter allows plugins to opt-in or out of tracking for meta.
		 *
		 * @param null|bool $should_track Whether the meta key should be tracked.
		 * @param string    $meta_key Metadata key.
		 * @param mixed     $meta_value Metadata value. Serialized if non-scalar.
		 * @param mixed     $object The object the meta is being updated for.
		 */
		$should_track = apply_filters( 'graphql_cache_should_track_meta_key', null, $meta_key, $meta_value, $object );

		// If the filter has been applied return it
		if ( null !== $should_track ) {
			return (bool) $should_track;
		}

		// If the meta key is ignored, don't track it for cache purging
		if ( in_array( $meta_key, self::get_ignored_meta_keys(), true ) ) {
			return false;
		}

		// If the meta key starts with an underscore, don't track it
		if ( 0 === strpos( $meta_key, '_' ) ) {
			return false;
		}

		return true;
	}

	/**
	 * For the provided key, load the collected data elements from memory and trigger the purge action for said key,
	 * prodiving the list of nodes.
	 *
	 * The key represents either an individual url request, a list of nodes, list of types, etc.
	 *
	 * @param string $key An identifiers for data stored in memory.
	 * @param string $event The event that caused the purge
	 * @param array<string,mixed> $context Structured details about the event, passed to `graphql_purge` listeners
	 *
	 * @return void
	 */
	public function purge( $key, $event = 'undefined event', $context = [] ) {

		$graphql_endpoint = preg_replace( '#^.*?://#', '', graphql_get_endpoint_url() );

		/**
		 * Fires with a key to purge. Plugins can respond to this action to evict caches for that key.
		 *
		 * `$context` carries structured details about the event, so listeners can attribute a purge
		 * without parsing `$event`. Meta-change events pass `meta_key`, the key of the meta that
		 * changed. Other events pass an empty array. New keys may be added in future releases;
		 * existing keys keep their meaning.
		 *
		 * @param string              $key              The key to purge.
		 * @param string              $event            The event that caused the purge.
		 * @param string|null         $graphql_endpoint The GraphQL endpoint URL, without the scheme.
		 * @param array<string,mixed> $context          Structured details about the event.
		 *
		 * @since 0.2.0
		 * @since 2.4.0 Added the `$context` parameter.
		 *
		 * @hookGroup caching
		 */
		// phpcs:ignore
		do_action( 'graphql_purge', $key, $event, $graphql_endpoint, $context );

		$nodes = $this->collection->get( $key );
		if ( is_array( $nodes ) && ! empty( $nodes ) ) {
			do_action( 'wpgraphql_cache_purge_nodes', $key, $nodes );
		}
	}

	/**
	 * The 'runtime nodes' for a graphql queries are collected and stored into memory when requested by a client.
	 * This function allows those runtime nodes to be loaded from memory and invalidated.
	 *
	 * See the Collection class runtime_nodes.
	 *
	 * @param string $id_prefix The type name specific to the id to form the "global ID" that is unique among all types
	 * @param mixed|string|int $id The node entity identifier
	 * @param string $event The event that caused the purge
	 * @param array<string,mixed> $context Structured details about the event, passed to `graphql_purge` listeners
	 *
	 * @return void
	 */
	public function purge_nodes( $id_prefix, $id, $event = 'unknown event', $context = [] ) {
		if ( ! method_exists( Relay::class, 'toGlobalId' ) ) {
			return;
		}

		$relay_id = Relay::toGlobalId( $id_prefix, $id );

		// purge the node
		$this->purge( $relay_id, $event, $context );

		// purge caches that had skipped keys of the type
		// because of header limitations, WPGraphQL truncates the X-GraphQL-Key
		// header, then depending on the types of node IDs that were skipped,
		// skipped:$type_name keys are added to the list
		$this->purge( 'skipped:' . $id_prefix, $event, $context );
	}

	/**
	 * Log purge events, if enabled
	 *
	 * @param string $key The key to purge from teh cache
	 * @param string $event The Event that triggered the purge
	 * @param string $hostname   The url endpoint associated with the cache key. These match the Url and Key headers provided when the results were cached.
	 *
	 * @return void
	 */
	public function log_purge_events( $key, $event, $hostname ) {

		// If purge logging is not enabled, bail
		if ( ! Settings::purge_logging_enabled() ) {
			return;
		}

		$current_user_id = get_current_user_id();

		// @phpcs:ignore
		$uri          = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$current_page = ! empty( $uri ) ? wp_parse_url( $uri, PHP_URL_PATH ) : 'unknown page';
		$message      = sprintf( '(graphql_purge) key: %1$s, event: %2$s, user: %3$d, page: %4$s url: %5$s', $key, $event, $current_user_id, $current_page, $hostname );

		// @phpcs:ignore
		error_log( $message, 0 );
	}

	/**
	 * Listen for updates to a post so we can purge caches relevant to the change
	 *
	 * @param int     $post_id The ID of the post being updated
	 * @param WP_Post $post_after The Post Object after the update
	 * @param WP_Post $post_before The Post Object before the update
	 *
	 * @return void
	 */
	public function on_post_updated_cb( $post_id, WP_Post $post_after, WP_Post $post_before ) {

		// if the post author hasn't changed, do nothing
		if ( $post_after->post_author === $post_before->post_author ) {
			return;
		}

		// evict caches for the before and after post author (purge their archive pages)
		$this->purge_nodes( 'user', $post_after->post_author, 'post_updated' );

		// evict caches for the before and after post author (purge their archive pages)
		$this->purge_nodes( 'user', $post_before->post_author, 'post_updated' );

		// Delete the cached results associated with this post/key
		$this->purge_nodes( 'post', $post_id, 'post_updated' );
	}

	/**
	 * Listen for posts being deleted and purge relevant caches
	 *
	 * @param int     $post_id The ID of the post being deleted
	 * @param WP_Post $post The Post object that is being deleted
	 *
	 * @return void
	 */
	public function on_deleted_post_cb( $post_id, WP_Post $post ) {
		if ( ! in_array( $post->post_type, \WPGraphQL::get_allowed_post_types(), true ) ) {
			return;
		}

		if ( 'publish' !== $post->post_status ) {
			return;
		}

		$post_type_object = get_post_type_object( $post->post_type );

		// If the post type is not public and not publicly queryable
		// don't track it
		if ( ! $post_type_object instanceof \WP_Post_Type || ( false === $post_type_object->public && false === $post_type_object->publicly_queryable ) ) {
			return;
		}

		// Delete the cached results associated with this post/key
		$this->purge_nodes( 'post', $post->ID, 'post_deleted' );
	}

	/**
	 * Tracks creation of terms
	 *
	 * @param int    $term_id  Term ID.
	 * @param int    $tt_id    Taxonomy term ID.
	 * @param string $taxonomy Taxonomy name.
	 *
	 * @return void
	 */
	public function on_created_term_cb( $term_id, $tt_id, $taxonomy ) {
		$tax_object = get_taxonomy( $taxonomy );

		if ( false === $tax_object || ! in_array( $taxonomy, \WPGraphQL::get_allowed_taxonomies(), true ) ) {
			return;
		}

		$term = get_term( $term_id, $taxonomy );

		if ( ! $term instanceof WP_Term ) {
			return;
		}

		$type_name = strtolower( $tax_object->graphql_single_name );
		$this->purge( 'list:' . $type_name, 'term_created' );
	}

	/**
	 * Whether the taxonomy is tracked
	 *
	 * @param string $taxonomy The name of the taxonomy to check
	 *
	 * @return bool
	 */
	public function is_taxonomy_tracked( $taxonomy ) {
		return in_array( $taxonomy, \WPGraphQL::get_allowed_taxonomies(), true );
	}

	/**
	 * Tracks creation of terms
	 *
	 * @param int    $term_id      Term ID.
	 * @param int    $tt_id        Taxonomy term ID.
	 * @param string $taxonomy     Taxonomy name.
	 * @param mixed  $deleted_term Deleted term object.
	 *
	 * @return void
	 */
	public function on_deleted_term_cb( $term_id, $tt_id, $taxonomy, $deleted_term ) {
		$tax_object = get_taxonomy( $taxonomy );

		if ( false === $tax_object || ! $this->is_taxonomy_tracked( $taxonomy ) ) {
			return;
		}

		if ( ! $deleted_term instanceof WP_Term ) {
			return;
		}

		// Delete the cached results associated with this term/key
		$this->purge_nodes( 'term', $term_id, 'term_deleted' );
	}

	/**
	 * Evict caches when terms are updated
	 *
	 * @param int $meta_id ID of updated metadata entry.
	 * @param int $object_id ID of the object metadata is for.
	 * @param string $meta_key Metadata key.
	 * @param mixed $meta_value Metadata value. Serialized if non-scalar.
	 *
	 * @return void
	 */
	public function on_updated_term_meta_cb( $meta_id, $object_id, $meta_key, $meta_value ) {
		if ( empty( $term = get_term( $object_id ) ) || ! $term instanceof WP_Term ) {
			return;
		}

		$tax_object = get_taxonomy( $term->taxonomy );

		// If the updated term is of a post type that isn't being tracked, do nothing
		if ( false === $tax_object || ! $this->is_taxonomy_tracked( $term->taxonomy ) ) {
			return;
		}

		if ( false === $this->should_track_meta( $meta_key, $meta_value, $term ) ) {
			return;
		}

		// Delete the cached results associated with this post/key
		$this->purge_nodes( 'term', $term->term_id, 'term_updated', [ 'meta_key' => $meta_key ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- context passed to the purge, not a query argument.
	}

	/**
	 * @param int $term_id The Term ID
	 * @param int $tt_id The Term Taxonomy ID
	 * @param string $taxonomy The name of the taxonomy
	 * @param boolean $update Whether the save is an update
	 * @param array $args Args for the term
	 *
	 * @return void
	 */
	public function on_saved_term_cb( $term_id, $tt_id, $taxonomy, $update, $args = [] ) {

		// if it's not an update, ignore it.
		if ( ! $update ) {
			return;
		}

		if ( ! $this->is_taxonomy_tracked( $taxonomy ) ) {
			return;
		}

		$term = get_term_by( 'term_taxonomy_id', $tt_id, $taxonomy );

		if ( ! $term instanceof WP_Term ) {
			return;
		}

		$tax_object = get_taxonomy( $taxonomy );

		if ( false === $tax_object ) {
			return;
		}

		// Delete the cached results associated with this post/key
		$this->purge_nodes( 'term', $term->term_id, 'term_saved' );

		$type_name = strtolower( $tax_object->graphql_single_name );

		$this->purge( 'list:' . $type_name, 'term_updated' );
	}

	/**
	 * Listen for when a term relationship has changed
	 *
	 * @param int    $object_id The ID of the object the taxonomy is associated with
	 * @param int    $tt_id The Term Taxonomy ID of the term
	 * @param string $taxonomy The name of the taxonomy the term belongs to
	 *
	 * @return void
	 */
	public function on_deleted_term_relationship_cb( $object_id, $tt_id, $taxonomy ) {
		if ( ! $this->is_taxonomy_tracked( $taxonomy ) ) {
			return;
		}

		$term = get_term_by( 'term_taxonomy_id', $tt_id, $taxonomy );

		if ( ! $term instanceof WP_Term ) {
			return;
		}

		$tax_object = get_taxonomy( $taxonomy );

		if ( false === $tax_object ) {
			return;
		}

		// Delete the cached results associated with this post/key
		$this->purge_nodes( 'term', $term->term_id, 'term_relationship_deleted' );
		$type_name = strtolower( $tax_object->graphql_single_name );
		$this->purge( 'list:' . $type_name, 'term_relationship_deleted' );
	}

	/**
	 * Listen for when a term relationship has changed
	 *
	 * @param int    $object_id The ID of the object the taxonomy is associated with
	 * @param int    $tt_id The Term Taxonomy ID of the term
	 * @param string $taxonomy The name of the taxonomy the term belongs to
	 *
	 * @return void
	 */
	public function on_added_term_relationship_cb( $object_id, $tt_id, $taxonomy ) {
		if ( ! $this->is_taxonomy_tracked( $taxonomy ) ) {
			return;
		}

		$term = get_term_by( 'term_taxonomy_id', $tt_id, $taxonomy );

		if ( ! $term instanceof WP_Term ) {
			return;
		}

		// Delete the cached results associated with this post/key
		$this->purge_nodes( 'term', $term->term_id, 'term_relationship_added' );
	}

	/**
	 * Fires once a post has been saved.
	 * Purge our saved/cached results data.
	 *
	 * @param string  $new_status The new status of the post
	 * @param string  $old_status The old status of the post
	 * @param WP_Post $post       The post being updated
	 *
	 * @return void
	 */
	public function on_transition_post_status_cb( $new_status, $old_status, WP_Post $post ) {

		// bail if it's an autosave
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// If the post type is not a public post type
		// that is set to show in GraphQL, ignore it
		if ( ! in_array( $post->post_type, \WPGraphQL::get_allowed_post_types(), true ) ) {
			return;
		}

		$post_type_object = get_post_type_object( $post->post_type );

		if ( ! $post_type_object instanceof \WP_Post_Type ) {
			return;
		}

		// If the post type is not public and not publicly queryable
		// don't track it
		if ( false === $post_type_object->public && false === $post_type_object->publicly_queryable ) {
			return;
		}

		$initial_post_statuses = [ 'auto-draft', 'inherit', 'new' ];

		// If the post is a fresh post that hasn't been made public, don't track the action
		if ( in_array( $new_status, $initial_post_statuses, true ) ) {
			return;
		}

		// Updating a draft should not log actions
		if ( 'draft' === $new_status && 'draft' === $old_status ) {
			return;
		}

		// If the post isn't coming from a "publish" state or going to a "publish" state
		// we can ignore the action.
		if ( 'publish' !== $old_status && 'publish' !== $new_status ) {
			return;
		}

		// Default action type is update when the transition_post_status hook is run
		$action_type = 'UPDATE';

		// If a post is moved from 'publish' to any other status, set the action_type to delete
		if ( 'publish' !== $new_status && 'publish' === $old_status ) {
			$action_type = 'DELETE';

			// If a post that was not published becomes published, set the action_type to create
		} elseif ( 'publish' === $new_status && 'publish' !== $old_status ) {
			$action_type = 'CREATE';
		}

		$type_name = strtolower( $post_type_object->graphql_single_name );

		// if we create a post
		// we need to purge lists of the type
		// as the created node might affect the list
		if ( 'CREATE' === $action_type ) {

			// Purge any documents tagged with list:$type_name
			$this->purge( 'list:' . $type_name, 'post_' . $action_type );

			// Purge the terms associated with the node
			$terms = wp_get_object_terms( $post->ID, \WPGraphQL::get_allowed_taxonomies() );

			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				array_map(
					function ( $term ) use ( $post ) {
						if ( ! $term instanceof WP_Term ) {
							return;
						}
						$this->on_added_term_relationship_cb( $post->ID, $term->term_taxonomy_id, $term->taxonomy );
					},
					$terms
				);
			}
		}

		// if we update or delete a post
		// we need to purge any queries that have that
		// specific node in it
		if ( 'UPDATE' === $action_type || 'DELETE' === $action_type ) {
			// Delete the cached results associated with this post/key
			$this->purge_nodes( 'post', $post->ID, 'post_' . $action_type );
		}

		if ( 'DELETE' === $action_type ) {
			$terms = wp_get_object_terms( $post->ID, \WPGraphQL::get_allowed_taxonomies() );

			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				array_map(
					function ( $term ) use ( $post ) {
						if ( ! $term instanceof WP_Term ) {
							return;
						}
						$this->on_deleted_term_relationship_cb( $post->ID, $term->term_taxonomy_id, $term->taxonomy );
					},
					$terms
				);
			}
		}
	}

	/**
	 * Listen for changes to the user profile
	 *
	 * @param int     $user_id       User ID.
	 * @param WP_User $old_user_data Object containing user's data prior to update.
	 *
	 * @return void
	 */
	public function on_user_profile_update_cb( $user_id, $old_user_data ) {
		// Delete the cached results associated with this key
		$this->purge_nodes( 'user', $user_id, 'user_profile_updated' );
	}

	/**
	 * Listens for changes to the user object and evicts caches related to that user.
	 *
	 * @param int    $meta_id     ID of updated metadata entry.
	 * @param int    $object_id   ID of the object metadata is for.
	 * @param string $meta_key    Metadata key.
	 * @param mixed  $_meta_value Metadata value. Serialized if non-scalar.
	 *
	 * @return void
	 */
	public function on_user_meta_change_cb( $meta_id, $object_id, $meta_key, $_meta_value ) {
		$user = get_user_by( 'id', $object_id );

		if ( ! $user ) {
			return;
		}

		if ( ! $this->should_track_meta( $meta_key, $_meta_value, $user ) ) {
			return;
		}

		// Delete the cached results associated with this key
		$this->purge_nodes( 'user', $user->ID, 'user_meta_updated', [ 'meta_key' => $meta_key ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- context passed to the purge, not a query argument.
	}

	/**
	 * @param int      $deleted_id       ID of the deleted user.
	 * @param int|null $reassign_id ID of the user to reassign posts and links to.
	 *                           Default null, for no reassignment.
	 * @return void
	 */
	public function on_user_deleted_cb( $deleted_id, $reassign_id ) {
		global $wpdb;

		$this->purge_nodes( 'user', $deleted_id );

		if ( $reassign_id ) {
			$this->purge_nodes( 'user', $reassign_id, 'user_reassigned' );

			// get the ids of the posts the user was the author of
			// this query runs inside the wp_delete_user function
			// but is not directly hookable/filterable
			// so we do it here to collect the IDs of the posts
			// that were re-assigned so that we can evict related caches properly
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$reassigned_post_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_author = %d", $reassign_id ) );
			if ( ! empty( $reassigned_post_ids ) ) {
				foreach ( $reassigned_post_ids as $reassigned_post_id ) {
					$this->purge_nodes( 'post', $reassigned_post_id, 'post_reassigned_to_user' );
				}
			}
		}
	}

	/**
	 * Listens for changes to postmeta
	 *
	 * @param int    $meta_id    ID of updated metadata entry.
	 * @param int    $post_id    Post ID.
	 * @param string $meta_key   Metadata key.
	 * @param mixed  $meta_value Metadata value. This will be a PHP-serialized string
	 *                           representation of the value if the value is an array, an object,
	 *                           or itself a PHP-serialized string.
	 *
	 * @return void
	 */
	public function on_postmeta_change_cb( $meta_id, $post_id, $meta_key, $meta_value ) {

		// get the post object being modified
		$post = get_post( (int) $post_id );

		// Check if $post_id is valid: Make sure that $post_id is a valid post ID.
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		// if the post type is not tracked, ignore it
		if ( ! in_array( $post->post_type, \WPGraphQL::get_allowed_post_types(), true ) ) {
			return;
		}

		$post_type_object = get_post_type_object( $post->post_type );

		if ( ! $post_type_object instanceof \WP_Post_Type ) {
			return;
		}

		// If the post type is not public and not publicly queryable
		// don't track it
		if ( false === $post_type_object->public && false === $post_type_object->publicly_queryable ) {
			return;
		}

		// if the post is not published, ignore it
		if ( 'publish' !== $post->post_status ) {
			return;
		}

		// if the meta key isn't tracked, ignore it
		if ( false === $this->should_track_meta( $meta_key, $meta_value, $post ) ) {
			return;
		}

		// Delete the cached results associated with this post/key
		$this->purge_nodes( 'post', $post->ID, sprintf( 'postmeta_changed (meta_key %s)', $meta_key ), [ 'meta_key' => $meta_key ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- context passed to the purge, not a query argument.
	}

	/**
	 * Determines whether a menu is considered public and should be tracked
	 * by the activity monitor
	 *
	 * @param int $menu_id ID of the menu
	 *
	 * @return bool
	 * @throws Exception
	 */
	public function is_menu_public( int $menu_id ): bool {
		$nav_menu = get_term( $menu_id, 'nav_menu' );
		if ( ! $nav_menu instanceof WP_Term ) {
			return false;
		}
		$visibility = ( new Menu( $nav_menu ) )->get_visibility();

		return ( 'public' === $visibility );
	}

	/**
	 * Callback for menu locations theme mod. When menu locations are set/unset.
	 *
	 * @param array $value The old value of the nav menu locations
	 * @param mixed|array|bool $old_value The new value of the nav menu locations
	 *
	 * @return array
	 */
	public function on_set_nav_menu_locations_cb( $value, $old_value ) {
		$old_locations = ! empty( $old_value ) && is_array( $old_value ) ? $old_value : [];
		$new_locations = ! empty( $value ) && is_array( $value ) ? $value : [];

		// If old locations are same as new locations, do nothing
		if ( $old_locations === $new_locations ) {
			return $value;
		}

		// Trigger an action for each added location
		$added = array_diff( $new_locations, $old_locations );
		if ( ! empty( $added ) ) {
			$this->purge( 'list:menu', 'set_nav_menu_location' );
		}

		// Trigger an action for each location deleted
		$removed = array_diff( $old_locations, $new_locations );
		if ( ! empty( $removed ) ) {
			foreach ( $removed as $location => $removed_menu_id ) {
				$this->purge_nodes( 'term', $removed_menu_id, 'set_nav_menu_location' );
			}
		}

		return $value;
	}

	/**
	 * Evict caches when nav menus are updated
	 *
	 * @param int $menu_id The ID of the menu being updated
	 *
	 * @return void
	 * @throws Exception
	 */
	public function on_update_nav_menu_cb( int $menu_id ): void {
		if ( ! $this->is_menu_public( absint( $menu_id ) ) ) {
			return;
		}

		$menu = get_term_by( 'id', absint( $menu_id ), 'nav_menu' );

		// menus have a term:id relay global ID, as they use the term loader
		if ( $menu instanceof WP_Term ) {
			$this->purge_nodes( 'term', $menu->term_id, 'updated_nav_menu' );
		}
	}

	/**
	 * @param int   $menu_id   The ID of the nav menu being created
	 * @param array $menu_data The menu data of the menu being created
	 *
	 * @return void
	 * @throws Exception
	 */
	public function on_create_nav_menu_cb( int $menu_id, array $menu_data ) {
		if ( ! $this->is_menu_public( absint( $menu_id ) ) ) {
			return;
		}

		$this->purge( 'list:menu', 'nav_menu_created' );
	}

	/**
	 * Evict caches when terms are updated
	 *
	 * @param int    $meta_id    ID of updated metadata entry.
	 * @param int    $object_id  ID of the object metadata is for.
	 * @param string $meta_key   Metadata key.
	 * @param mixed  $meta_value Metadata value. Serialized if non-scalar.
	 *
	 * @return void
	 * @throws Exception
	 */
	public function on_updated_menu_meta_cb( $meta_id, $object_id, $meta_key, $meta_value ) {

		// if the object id isn't a valid term
		if ( empty( $term = get_term( $object_id ) ) || ! $term instanceof WP_Term ) {
			return;
		}

		// If nav_menu isn't the taxonomy, proceed
		if ( 'nav_menu' !== $term->taxonomy ) {
			return;
		}

		// if the menu isn't public do nothing
		if ( ! $this->is_menu_public( absint( $term->term_id ) ) ) {
			return;
		}

		if ( false === $this->should_track_meta( $meta_key, $meta_value, $term ) ) {
			return;
		}

		$this->purge_nodes( 'term', $term->term_id, 'menu_meta_updated', [ 'meta_key' => $meta_key ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- context passed to the purge, not a query argument.
	}

	/**
	 * Listen for when a term relationship has changed between nav_menu_item and nav_menu
	 *
	 * @param int    $object_id The ID of the object the taxonomy is associated with
	 * @param int    $tt_id     The Term Taxonomy ID of the term
	 * @param string $taxonomy  The name of the taxonomy the term belongs to
	 *
	 * @return void
	 * @throws Exception
	 */
	public function on_menu_item_added_to_menu_cb( int $object_id, int $tt_id, string $taxonomy ): void {

		if ( 'nav_menu' !== $taxonomy ) {
			return;
		}

		$menu_term = get_term_by( 'term_taxonomy_id', absint( $tt_id ), $taxonomy );

		// if the menu isn't public do nothing
		if ( ! isset( $menu_term->term_id ) || ! $this->is_menu_public( absint( $menu_term->term_id ) ) ) {
			return;
		}

		$this->purge( 'list:menuitem', 'nav_menu_item_added' );
	}

	/**
	 * Listen for when a menu item is updated
	 *
	 * @param int   $menu_id         ID of the updated menu.
	 * @param int   $menu_item_db_id ID of the updated menu item.
	 * @param array $args            An array of arguments used to update a menu item.
	 *
	 * @return void
	 * @throws Exception
	 */
	public function on_menu_item_updated_cb( int $menu_id, int $menu_item_db_id, array $args ): void {

		$menu_term = get_term_by( 'term_id', absint( $menu_id ), 'nav_menu' );

		// if the menu isn't public do nothing
		if ( ! isset( $menu_term->term_id ) || ! $this->is_menu_public( absint( $menu_term->term_id ) ) ) {
			return;
		}

		$this->purge_nodes( 'post', $menu_item_db_id, 'update_menu_item' );
	}

	/**
	 * Listen for menu items being deleted and purge relevant caches
	 *
	 * @param int     $post_id The ID of the post being deleted
	 * @param WP_Post $post The Post object that is being deleted
	 *
	 * @return void
	 */
	public function on_menu_item_deleted_cb( int $post_id, WP_Post $post ): void {

		if ( 'nav_menu_item' !== $post->post_type ) {
			return;
		}

		if ( 'publish' !== $post->post_status ) {
			return;
		}

		$this->purge_nodes( 'post', $post->ID, 'nav_menu_item_deleted' );
	}


	/**
	 * Listens for changes to meta for menu items
	 *
	 * @todo wire this up to an action. {updated/added/deleted}_post_meta isn't fired when ACF stores data on menu items
	 *
	 * @param int    $meta_id    ID of updated metadata entry.
	 * @param int    $post_id    Post ID.
	 * @param string $meta_key   Metadata key.
	 * @param mixed  $meta_value Metadata value. This will be a PHP-serialized string
	 *                           representation of the value if the value is an array, an object,
	 *                           or itself a PHP-serialized string.
	 *
	 * @return void
	 */
	public function on_menu_item_change_cb( $meta_id, $post_id, $meta_key, $meta_value ) {

		// get the post object being modified
		$post = get_post( $post_id );

		// if the post is not found or the post type is not nav menu item, ignore it
		if ( ! $post || 'nav_menu_item' !== $post->post_type ) {
			return;
		}

		// if the meta key isn't tracked, ignore it
		if ( false === $this->should_track_meta( $meta_key, $meta_value, $post ) ) {
			return;
		}

		$this->purge_nodes( 'post', $post->ID, 'menu_item_meta_changed', [ 'meta_key' => $meta_key ] ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- context passed to the purge, not a query argument.
	}

	/**
	 * When an attachment is created, purge lists of media
	 *
	 * @param int $attachment_id
	 *
	 * @return void
	 */
	public function on_add_attachment_cb( $attachment_id ) {
		$attachment = get_post( $attachment_id );

		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			return;
		}

		$this->purge( 'list:mediaitem', 'add_attachment' );
	}

	/**
	 * Evicts cache when image files are uploaded
	 *
	 * @param string $dummy      Unused.
	 * @param string $filename   Filename.
	 * @param string $image      Unused.
	 * @param string $mime_type  Unused.
	 * @param int    $post_id    Post ID.
	 *
	 * @return void
	 */
	public function on_save_image_file_cb( $dummy, $filename, $image, $mime_type, $post_id ) {
		$this->on_edit_attachment_cb( $post_id );
	}

	/**
	 * @param int $attachment_id Attachment ID.
	 *
	 * @return void
	 */
	public function on_edit_attachment_cb( $attachment_id ) {
		$attachment = get_post( $attachment_id );

		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			return;
		}

		$this->purge_nodes( 'post', $attachment_id, 'attachment_edited' );
	}

	/**
	 * Handle purging when attachment is deleted
	 *
	 * @param int $attachment_id Attachment ID.
	 *
	 * @return void
	 */
	public function on_delete_attachment( $attachment_id ) {
		$attachment = get_post( $attachment_id );

		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			return;
		}

		$this->purge_nodes( 'post', $attachment_id, 'attachment_deleted' );
	}

	/**
	 * Fires when the comment status is in transition.
	 *
	 * @param int|string $new_status The new comment status.
	 * @param int|string $old_status The old comment status.
	 * @param WP_Comment $comment    Comment object.
	 *
	 * @return void
	 */
	public function on_comment_transition_cb( $new_status, $old_status, $comment ) {
		// Only evict cache if transitioning to or from 'approved'
		if ( in_array( 'approved', [ $new_status, $old_status ], true ) ) {
			$this->purge_nodes( 'comment', $comment->comment_ID, 'comment_transition' );
			$this->purge( 'list:comment', 'comment_transition' );
		}
	}

	/**
	 * Fires immediately after a comment is inserted into the database.
	 *
	 * @param int        $comment_id The comment ID.
	 * @param WP_Comment $comment    Comment object.
	 *
	 * @return void
	 */
	public function on_insert_comment_cb( $comment_id, $comment ) {
		if ( property_exists( $comment, 'comment_approved' ) && '1' === $comment->comment_approved ) {
			$this->purge_nodes( 'comment', $comment_id, 'comment_approved' );
			$this->purge( 'list:comment', 'comment_approved' );
		}
	}

	/**
	 * When admin user clicks 'Purge Cache Now'.
	 * Trigger cache invalidation hooks/actions listening for 'graphql_purge'.
	 *
	 * @return void
	 */
	public function on_purge_all_cb() {
		$this->purge( 'graphql:Query', 'purge all' );
	}

	/**
	 * Listen for option updates and purge the caches for the settings group the
	 * option belongs to.
	 *
	 * Settings groups are exposed as Nodes by WPGraphQL core, so a settings query
	 * is tagged with its group's node id (`setting_group:<group>`). When a mapped
	 * setting changes we purge that node id; a setting core flags as broad-impact
	 * (`graphql_purge_all`) escalates to a full purge instead.
	 *
	 * A single updated_option listener covers every write path — REST, wp-admin,
	 * WP-CLI, and the updateSettings mutation all call update_option().
	 *
	 * @param string $option    Name of the updated option.
	 * @param mixed  $old_value The old option value.
	 * @param mixed  $value     The new option value.
	 *
	 * @return void
	 */
	public function on_updated_option_cb( $option, $old_value, $value ) {
		$target = $this->get_setting_invalidation_target( (string) $option );

		// Not a mapped setting (or a transient / unrelated write): no-op.
		if ( null === $target ) {
			return;
		}

		// A broad-impact setting escalates to a full purge, using the same
		// primitive as the admin "Purge Cache Now" action.
		if ( 'all' === $target['scope'] ) {
			do_action( 'wpgraphql_cache_purge_all' );
			return;
		}

		// Otherwise purge only the queries that touched the changed group.
		$this->purge_nodes( 'setting_group', $target['group'], 'setting_updated' );
	}

	/**
	 * Resolve an option name to the settings-group node it should invalidate and
	 * the scope of that invalidation, or null when the write should be ignored.
	 *
	 * This is the one WP-specific translation unit ("updated_option => node id +
	 * scope"): the transient short-circuit, the mapping gate, and the broad-impact
	 * escalation all live here so the callback is a thin dispatcher. It is the
	 * clean seam to lift into the core event pipeline (wp-graphql#2517) later,
	 * where core emits the event and Smart Cache only consumes it.
	 *
	 * @param string $option Name of the updated option.
	 *
	 * @return array{group:string,scope:string}|null Purge target, or null for a no-op.
	 */
	public function get_setting_invalidation_target( string $option ) {

		// Transients are stored as options and churn constantly (including Smart
		// Cache's own storage). Short-circuit before any map work so high-frequency
		// transient writes don't pay the lookup and can't trigger a purge loop.
		if ( 0 === strpos( $option, '_transient_' ) || 0 === strpos( $option, '_site_transient_' ) ) {
			return null;
		}

		/**
		 * Raw option keys that should escalate to a full purge when changed.
		 *
		 * The `graphql_purge_all` per-entry config in core's settings map already
		 * escalates mapped settings; this filter covers option keys that are not
		 * themselves mapped settings (e.g. `gmt_offset`, which backs the timezone
		 * field but isn't registered as a setting) and lets operators override
		 * core's per-setting opinion without touching registration.
		 *
		 * @param string[] $option_keys Option names that force a full purge on change.
		 *
		 * @since 2.3.0
		 */
		$purge_all_option_keys = apply_filters( 'graphql_cache_purge_all_option_keys', [] );

		if ( is_array( $purge_all_option_keys ) && in_array( $option, $purge_all_option_keys, true ) ) {
			return [
				'group' => '',
				'scope' => 'all',
			];
		}

		$map = $this->get_setting_option_group_map();

		// The mapping gate: an option that isn't a mapped setting is a no-op. This
		// also excludes Smart Cache's own option keys and every unrelated write.
		if ( ! isset( $map[ $option ] ) ) {
			return null;
		}

		$entry = $map[ $option ];

		return [
			'group' => $entry['group'],
			'scope' => ! empty( $entry['purge_all'] ) ? 'all' : 'group',
		];
	}

	/**
	 * Reset the memoized option => settings-group map.
	 *
	 * Hooked to `graphql_register_types` so a (re)built type registry re-derives
	 * the map on the next lookup.
	 *
	 * @return void
	 */
	public function reset_setting_option_group_map() {
		$this->setting_option_group_map = null;
	}

	/**
	 * Build (and memoize per request) the option name => settings-group map, so a
	 * changed option resolves to the group node id core's SettingGroup model emits
	 * (`setting_group:<group>`), plus whether the change is broad-impact.
	 *
	 * Reads core's normalized settings map (`get_allowed_settings_by_group()`) as
	 * the single source of truth: it is keyed by the same group core's SettingGroup
	 * model emits, includes the in-memory shims core seeds (the permalink options,
	 * etc.) and any `graphql_normalized_settings` filter additions, and carries the
	 * per-entry `graphql_purge_all` flag. Called with no TypeRegistry so it resolves
	 * without a built schema — `updated_option` fires on many writes outside a
	 * GraphQL request (admin saves, REST, WP-CLI, cron), and forcing a schema build
	 * on the option-write hot path would be a real performance regression.
	 *
	 * Degrades to an empty map, so settings changes purge nothing, when core can't
	 * provide the map without a built schema: core releases before 2.18.0 declare
	 * `get_allowed_settings_by_group( TypeRegistry $type_registry )` with a required
	 * argument, and calling it without one throws on every option write. Reading the
	 * map is also never allowed to throw out of this method, because `updated_option`
	 * runs on every option write, including the ones wp-cron and recovery mode make.
	 *
	 * @return array<string,array{group:string,purge_all:bool}>
	 */
	protected function get_setting_option_group_map(): array {
		if ( null !== $this->setting_option_group_map ) {
			return $this->setting_option_group_map;
		}

		$map    = [];
		$source = $this->get_settings_map_source();

		if ( self::can_read_settings_map_without_schema( $source ) ) {
			try {
				$read_map = [ $source, 'get_allowed_settings_by_group' ];
				$groups   = is_callable( $read_map ) ? call_user_func( $read_map ) : [];
				foreach ( is_array( $groups ) ? $groups : [] as $group_key => $settings ) {
					foreach ( is_array( $settings ) ? $settings : [] as $option_key => $setting ) {
						$map[ (string) $option_key ] = [
							'group'     => (string) $group_key,
							'purge_all' => is_array( $setting ) && ! empty( $setting['graphql_purge_all'] ),
						];
					}
				}
			} catch ( \Throwable $e ) {
				$map = [];
				if ( function_exists( 'graphql_debug' ) ) {
					graphql_debug( sprintf( 'Smart Cache could not read the settings map for settings invalidation: %s', $e->getMessage() ) );
				}
			}
		}

		$this->setting_option_group_map = $map;

		return $map;
	}

	/**
	 * The class that provides core's normalized settings map.
	 *
	 * @return string
	 */
	protected function get_settings_map_source(): string {
		return \WPGraphQL\Data\DataSource::class;
	}

	/**
	 * Whether a class exposes the normalized settings map in a form that can be
	 * read without a built schema: a public static `get_allowed_settings_by_group()`
	 * that requires no arguments. Core 2.18.0 made its TypeRegistry argument
	 * optional; earlier releases require it.
	 *
	 * @param string $source Fully qualified class name.
	 *
	 * @return bool
	 */
	public static function can_read_settings_map_without_schema( string $source ): bool {
		if ( ! class_exists( $source ) || ! method_exists( $source, 'get_allowed_settings_by_group' ) ) {
			return false;
		}

		try {
			$method = new \ReflectionMethod( $source, 'get_allowed_settings_by_group' );
		} catch ( \ReflectionException $e ) {
			return false;
		}

		return $method->isPublic() && $method->isStatic() && 0 === $method->getNumberOfRequiredParameters();
	}
}
