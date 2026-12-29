<?php
/**
 * Content
 *
 * @package Wp_Graphql_Smart_Cache
 */

namespace WPGraphQL\SmartCache;

use GraphQL\Server\OperationParams;
use WPGraphQL\SmartCache\Admin\Settings;
use GraphQL\Error\SyntaxError;
use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\AST\NodeKind;
use GraphQL\Language\Visitor;
use GraphQL\Server\RequestError;

class Document {

	const TYPE_NAME           = 'graphql_document';
	const ALIAS_TAXONOMY_NAME = 'graphql_query_alias';

	// Who may save a new query document through Automatic Persisted Queries.
	const AUTO_PERSIST_PUBLIC        = 'public';
	const AUTO_PERSIST_AUTHENTICATED = 'authenticated';
	const AUTO_PERSIST_OFF           = 'off';
	const AUTO_PERSIST_DEFAULT_MODE  = self::AUTO_PERSIST_PUBLIC;

	// The most automatically saved documents to keep from logged out visitors.
	const AUTO_PERSIST_DEFAULT_LIMIT = 5000;
	const GRAPHQL_NAME               = 'graphqlDocument';

	/**
	 * Literal arguments mode: queries with values written into their arguments are saved as usual.
	 *
	 * @since 2.6.0
	 */
	const LITERAL_ARGUMENTS_OFF = 'off';

	/**
	 * Literal arguments mode: such queries are saved, with a debug message naming the arguments.
	 *
	 * @since 2.6.0
	 */
	const LITERAL_ARGUMENTS_WARN = 'warn';

	/**
	 * Literal arguments mode: such queries are refused, not run and not saved.
	 *
	 * @since 2.6.0
	 */
	const LITERAL_ARGUMENTS_REJECT = 'reject';

	/**
	 * The literal arguments mode used when none is set.
	 *
	 * @since 2.6.0
	 */
	const LITERAL_ARGUMENTS_DEFAULT_MODE = self::LITERAL_ARGUMENTS_OFF;

	/**
	 * Meta key recording how a document came to be stored. Documents registered by
	 * the automatic persisted query request path carry SOURCE_AUTOMATIC so they can
	 * be told apart from documents an authorized user created deliberately.
	 */
	const SOURCE_META_KEY  = '_graphql_document_source';
	const SOURCE_AUTOMATIC = 'automatic';

	/**
	 * Documents verified on the current request that are waiting to be persisted.
	 *
	 * The automatic persisted query path verifies the queryId against the query
	 * before execution, serves the document from this buffer while the request
	 * executes, and only writes it to the database after the request passed
	 * validation. Keyed by queryId.
	 *
	 * `literal_arguments` lists the arguments holding literal values, found when the
	 * literal arguments setting is on, so the document is not saved under Reject even
	 * if the request was only allowed to save once it ran.
	 *
	 * @var array<string,array{raw:string,normalized:string,normalized_hash:string,literal_arguments:string[]}>
	 */
	private static $pending_documents = [];

	/**
	 * The hash of the document Document::save() is currently writing, or null.
	 *
	 * Having parsed and normalized the document already, and attaching its alias
	 * terms itself, save() asks the guards on wp_insert_post_data and save_post to
	 * stand aside while it writes. The save_post guard in particular runs once the
	 * row is already in the table, so when a concurrent request stored the same
	 * query in between it would abort the write half done, leaving a document
	 * behind that holds no alias and can never be resolved.
	 *
	 * @var string|null
	 */
	private static $saving_document_hash = null;

	/**
	 * A name the caller asked to store the document under, waiting to be recorded
	 * as an alias, or null.
	 *
	 * A document's slug is the hash of the query it holds, so a slug a caller
	 * passes cannot be kept as the slug. Naming a document is what the alias
	 * taxonomy is for, so the requested name is picked up on the
	 * wp_insert_post_data filter and attached as an alias once the row is written.
	 *
	 * @var string|null
	 */
	private static $requested_alias = null;

	/**
	 * @return void
	 */
	public function init() {
		add_filter( 'graphql_request_data', [ $this, 'graphql_query_contains_query_id_cb' ], 10, 2 );
		add_filter( 'graphql_execute_query_params', [ $this, 'graphql_execute_query_params_cb' ], 10, 2 );
		// Runs first, so a failed save's debug message is in the response before other filters format or redact it.
		add_filter( 'graphql_request_results', [ $this, 'persist_pending_document_cb' ], PHP_INT_MIN, 7 );

		add_action( 'post_updated', [ $this, 'after_updated_cb' ], 10, 3 );

		if ( ! is_admin() ) {
			add_filter( 'wp_insert_post_data', [ $this, 'validate_and_pre_save_cb' ], 10, 2 );
			add_action( sprintf( 'save_post_%s', self::TYPE_NAME ), [ $this, 'save_document_cb' ], 10, 2 );
		}

		add_filter( 'graphql_post_object_insert_post_args', [ $this, 'mutation_filter_post_args' ], 10, 4 );
		add_filter( 'graphql_mutation_input', [ $this, 'graphql_mutation_filter' ], 10, 4 );
		add_action( 'graphql_mutation_response', [ $this, 'graphql_mutation_insert' ], 10, 6 );

		// on delete of terms when the post type is deleted
		add_action( 'before_delete_post', [ $this, 'delete_post_cb' ], 10, 1 );

		register_post_type(
			'graphql_document',
			[
				'description'         => __( 'Saved GraphQL Documents', 'wpgraphql-smart-cache' ),
				'labels'              => [
					'name'          => __( 'GraphQL Documents', 'wpgraphql-smart-cache' ),
					'singular_name' => __( 'GraphQL Document', 'wpgraphql-smart-cache' ),
				],
				'public'              => false,
				'publicly_queryable'  => false,
				// The list screen is always reachable by direct link so the audit panel and
				// notice can point at it; the menu entry stays behind the display setting.
				'show_ui'             => true,
				'show_in_menu'        => Settings::show_in_admin(),
				'taxonomies'          => [
					self::ALIAS_TAXONOMY_NAME,
				],
				'show_in_graphql'     => true,
				'graphql_single_name' => self::GRAPHQL_NAME,
				'graphql_plural_name' => 'graphqlDocuments',
			]
		);

		register_taxonomy(
			self::ALIAS_TAXONOMY_NAME,
			self::TYPE_NAME,
			[
				'description'        => __( 'Alias names for saved GraphQL queries', 'wpgraphql-smart-cache' ),
				'hierarchical'       => false,
				'labels'             => [
					'name'          => __( 'Alias Names', 'wpgraphql-smart-cache' ),
					'singular_name' => __( 'Alias Name', 'wpgraphql-smart-cache' ),
				],
				'public'             => false,
				'publicly_queryable' => false,
				'show_admin_column'  => true,
				'show_in_menu'       => Settings::show_in_admin(),
				'show_ui'            => Settings::show_in_admin(),
				'show_in_quick_edit' => false,
				'show_in_graphql'    => false, // false because we register a field with different name
			]
		);

		add_action(
			'graphql_register_types',
			function (): void {
				$register_type_name = ucfirst( self::GRAPHQL_NAME );
				$config             = [
					'type'        => [ 'list_of' => [ 'non_null' => 'String' ] ],
					'description' => __( 'Alias names for saved GraphQL query documents', 'wpgraphql-smart-cache' ),
				];

				register_graphql_field( 'Create' . $register_type_name . 'Input', 'alias', $config );
				register_graphql_field( 'Update' . $register_type_name . 'Input', 'alias', $config );

				$config['resolve'] = function ( \WPGraphQL\Model\Post $post, $args, $context, $info ) {
					// A document the viewer may only see in restricted form withholds its ID, and
					// its aliases with it. Passing the null on would look up the global post instead.
					$post_id = $post->ID;
					if ( null === $post_id ) {
						return null;
					}

					$terms = get_the_terms( $post_id, self::ALIAS_TAXONOMY_NAME );
					if ( ! is_array( $terms ) ) {
						return [];
					}
					return array_map(
						function ( $term ) {
							return $term->name;
						},
						$terms
					);
				};
				register_graphql_field( $register_type_name, 'alias', $config );
			}
		);
	}

	/**
	 * Run on mutation create/update.
	 *
	 * @param array        $insert_post_args The array of $input_post_args that will be passed to wp_insert_post
	 * @param array        $input            The data that was entered as input for the mutation
	 * @param \WP_Post_Type $post_type_object The post_type_object that the mutation is affecting
	 * @param string       $mutation_name    The type of mutation being performed (create, edit, etc)
	 *
	 * @return array
	 */
	public function mutation_filter_post_args( $insert_post_args, $input, $post_type_object, $mutation_name ) {
		if ( in_array( $mutation_name, [ 'createGraphqlDocument', 'updateGraphqlDocument' ], true ) ) {
			$insert_post_args = array_merge( $insert_post_args, $input );
		}
		return $insert_post_args;
	}

	/**
	 * This runs on post create/update
	 * Insert/Update the alias name. Make sure it is unique
	 * Filters the mutation input before it's passed to the `mutateAndGetPayload` callback.
	 *
	 * @param array                 $input The mutation input args.
	 * @param \WPGraphQL\AppContext $context The AppContext object.
	 * @param \GraphQL\Type\Definition\ResolveInfo $info The ResolveInfo object.
	 * @param string                $mutation_name The name of the mutation field.
	 *
	 * @return array
	 * @throws RequestError
	 */
	public function graphql_mutation_filter( $input, $context, $info, $mutation_name ) {
		if ( ! in_array( $mutation_name, [ 'createGraphqlDocument', 'updateGraphqlDocument' ], true ) ) {
			return $input;
		}

		// The document this mutation writes to, when it is updating one. Used to tell
		// a name the document already holds apart from one another document holds.
		$post = null;
		if ( 'updateGraphqlDocument' === $mutation_name && ! empty( $input['id'] ) ) {
			$id_parts = \GraphQLRelay\Relay::fromGlobalId( $input['id'] );
			$post     = isset( $id_parts['id'] ) ? get_post( (int) $id_parts['id'] ) : null;
			$post     = $post instanceof \WP_Post ? $post : null;
		}

		$sets_aliases = isset( $input['alias'] ) && is_array( $input['alias'] );
		$aliases      = $sets_aliases ? $input['alias'] : [];

		// A document is stored under the hash of the query it holds, so a slug cannot
		// name it. Take the name the caller asked for as an alias instead, which is
		// what names a document and works as a queryId too.
		$names_by_slug = isset( $input['slug'] ) && is_string( $input['slug'] ) && '' !== $input['slug'];
		if ( $names_by_slug && ! in_array( $input['slug'], $aliases, true ) ) {
			$aliases[] = $input['slug'];
		}

		if ( ! $sets_aliases && ! $names_by_slug ) {
			return $input;
		}

		// See whether any of these names is already in use by a different document.
		// An empty list claims nothing, and still goes on to carry the content hash,
		// so a caller clearing a document's names does not clear the hash with them.
		$existing_post = ! empty( $aliases ) ? $this->find_document_using_alias( $aliases, $post ) : false;
		if ( $existing_post ) {
			// Translators: The placeholders are the input aliases and the existing post containing a matching alias
			throw new RequestError( sprintf( esc_html__( 'Alias “%1$s” already in use by another query “%2$s”', 'wpgraphql-smart-cache' ), esc_html( join( ', ', $aliases ) ), esc_html( $existing_post->post_title ) ) );
		}

		// Make sure the normalized hash for the query string isset.
		// On `updateGraphqlDocument`, callers may send alias changes without
		// re-sending content (e.g. editing only the description + alias from
		// a settings panel). Fall back to the post's existing content so the
		// hash regeneration doesn't crash on a null/missing `content` input.
		$content = $input['content'] ?? null;
		if ( ! is_string( $content ) && null !== $post ) {
			$content = $post->post_content;
		}

		if ( is_string( $content ) && '' !== $content ) {
			$aliases[] = Utils::generateHash( $content );
		}

		$input['alias'] = $aliases;

		return $input;
	}

	/**
	 * Find a document, other than the one being written to, already using one of
	 * these aliases.
	 *
	 * An alias is how a queryId resolves to a document, so one document must never
	 * take an alias another holds. A document holding the alias already is not a
	 * conflict, which is what lets a caller send a document's own name back on an
	 * update.
	 *
	 * @param string[]      $aliases The alias names being claimed.
	 * @param \WP_Post|null $post    The document being written to, when updating one.
	 *
	 * @return \WP_Post|false The document already using one of the aliases, or false.
	 */
	private function find_document_using_alias( array $aliases, $post = null ) {
		$query = new \WP_Query(
			[
				'post_type'      => self::TYPE_NAME,
				'post_status'    => 'any',
				'posts_per_page' => 10,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				'tax_query'      => [
					[
						'taxonomy' => self::ALIAS_TAXONOMY_NAME,
						'field'    => 'name',
						'terms'    => $aliases,
					],
				],
			]
		);

		$writing_to = $post instanceof \WP_Post ? (int) $post->ID : 0;

		foreach ( $query->get_posts() as $found ) {
			if ( $found instanceof \WP_Post && (int) $found->ID !== $writing_to ) {
				return $found;
			}
		}

		return false;
	}

	/**
	 * Fires after the mutation payload has been returned from the `mutateAndGetPayload` callback.
	 *
	 * @param array $post_object The Payload returned from the mutation.
	 * @param array $filtered_input The mutation input args, after being filtered by 'graphql_mutation_input'.
	 * @param array $input The unfiltered input args of the mutation
	 * @param \WPGraphQL\AppContext $context The AppContext object.
	 * @param \GraphQL\Type\Definition\ResolveInfo $info The ResolveInfo object.
	 * @param string $mutation_name The name of the mutation field.
	 *
	 * @return void
	 */
	public function graphql_mutation_insert( $post_object, $filtered_input, $input, $context, $info, $mutation_name ) {
		if ( ! in_array( $mutation_name, [ 'createGraphqlDocument', 'updateGraphqlDocument' ], true ) ) {
			return;
		}

		if ( ! isset( $filtered_input['alias'] ) || ! isset( $post_object['postObjectId'] ) ) {
			return;
		}

		// Remove the existing/old alias terms before update
		$terms = wp_get_post_terms( $post_object['postObjectId'], self::ALIAS_TAXONOMY_NAME );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$this->remove_alias_term( (int) $post_object['postObjectId'], (int) $term->term_id );
			}
		}

		wp_set_post_terms( $post_object['postObjectId'], $filtered_input['alias'], self::ALIAS_TAXONOMY_NAME );
	}

	/**
	 * Process request looking for when queryid and query are present.
	 *
	 * The queryId must be the hash of the query it accompanies. A matching pair is
	 * buffered and served to the persisted query loader for this request; it is
	 * written to the database by persist_pending_document_cb() on graphql_request_results
	 * only after the request passed validation. Alias names are never claimed on this path.
	 *
	 * @param  array $parsed_body_params Request parameters.
	 * @param  array $request_context An array containing both body and query params.
	 *
	 * @return array Updated $parsed_body_params Request parameters.
	 * @throws RequestError
	 */
	public function graphql_query_contains_query_id_cb( $parsed_body_params, $request_context ) {
		// This filter runs once per HTTP request; never carry a buffered document across requests.
		self::$pending_documents = [];

		// Normalize keys to handle both `queryId` and `queryid`.
		$query_id_key = isset( $parsed_body_params['queryId'] ) ? 'queryId' : ( isset( $parsed_body_params['queryid'] ) ? 'queryid' : null );

		// If both query and queryId/queryid are set
		if ( ! empty( $parsed_body_params['query'] ) && ! empty( $query_id_key ) ) {
			$query_id = $parsed_body_params[ $query_id_key ];
			$query    = $parsed_body_params['query'];

			if ( is_string( $query_id ) && is_string( $query ) ) {
				// Throws when the queryId is neither a hash of this query nor an alias
				// an authorized user assigned to this exact document.
				$resolved = $this->resolve_query_id( $query_id, $query );

				if ( ! $resolved['post'] ) {
					// A query already stored under its normalized hash, such as one saved in the
					// admin, only gains this queryId as another alias when it's saved, so it isn't
					// a new document and the literal arguments setting doesn't apply to it. The
					// setting is checked first, so a site that leaves it Off doesn't look the query up.
					$literal_arguments = self::LITERAL_ARGUMENTS_OFF === self::literal_arguments_mode() || self::is_stored_query( $resolved['normalized'], $resolved['normalized_hash'] )
						? []
						: $this->check_literal_arguments( $resolved['ast'], $query_id );

					// Serve the verified document for this request; persist after validation.
					self::$pending_documents[ $query_id ] = [
						'raw'               => $query,
						'normalized'        => $resolved['normalized'],
						'normalized_hash'   => $resolved['normalized_hash'],
						'literal_arguments' => $literal_arguments,
					];
				}

				// Remove it from processed body params so graphql-php operation proceeds without conflict.
				unset( $parsed_body_params['query'] );
			}
		}

		// If the query is empty, but queryId/queryid is set
		if ( empty( $parsed_body_params['query'] ) && ! empty( $query_id_key ) ) {
			$query_string = $this->get( $parsed_body_params[ $query_id_key ] );
			if ( ! empty( $query_string ) ) {
				$parsed_body_params['query']           = $query_string;
				$parsed_body_params['originalQueryId'] = $parsed_body_params[ $query_id_key ];
				unset( $parsed_body_params[ $query_id_key ] );
			}
		}

		return $parsed_body_params;
	}

	/**
	 * Apply the literal arguments setting to a query about to be saved automatically.
	 *
	 * A client that builds values into the query string (an id from the URL, a slug)
	 * saves a new document for every value it sends. Depending on the setting, this
	 * does nothing, adds a debug message naming the arguments, or refuses the request
	 * so the client is told to use variables. This runs before the query executes,
	 * and a query is stored unless it fails validation, so the warning says so.
	 *
	 * When automatic saving isn't allowed for this request yet, there's nothing to
	 * refuse or warn about, but the arguments are still returned. A request can become
	 * allowed to save while it runs, for example by logging a user in, and
	 * persist_pending_document_cb() uses them to refuse the save under Reject.
	 *
	 * Warn before execution so the message is included even when validation later
	 * prevents the save. A failed save adds its own message to the response's debug
	 * output (`extensions.debug`) separately.
	 *
	 * @param \GraphQL\Language\AST\DocumentNode $ast      The parsed query.
	 * @param string                             $query_id The queryId sent with it.
	 *
	 * @return string[] The arguments holding literal values, or an empty array when the setting is Off.
	 * @throws \GraphQL\Server\RequestError When the setting is Reject and the query has literal argument values.
	 */
	private function check_literal_arguments( DocumentNode $ast, string $query_id ): array {
		$mode = self::literal_arguments_mode();
		if ( self::LITERAL_ARGUMENTS_OFF === $mode ) {
			return [];
		}

		$arguments = self::literal_argument_names( $ast );
		if ( empty( $arguments ) || ! self::can_auto_persist_document() ) {
			return $arguments;
		}

		if ( self::LITERAL_ARGUMENTS_REJECT === $mode ) {
			// Refuse up front, so the client is told why, rather than storing a document per value.
			throw new RequestError( esc_html( self::literalArgumentsMessage( $arguments ) ) );
		}

		graphql_debug(
			self::literalArgumentsWarningMessage( $arguments ),
			[
				'type'      => 'LITERAL_ARGUMENTS',
				'queryId'   => $query_id,
				'arguments' => $arguments,
			]
		);

		return $arguments;
	}

	/**
	 * The configured literal arguments mode, or the default when it is missing or unknown.
	 *
	 * @return string One of the LITERAL_ARGUMENTS_* modes.
	 *
	 * @since 2.6.0
	 */
	public static function literal_arguments_mode(): string {
		$mode = function_exists( 'get_graphql_setting' )
			? \get_graphql_setting( 'apq_literal_arguments_mode', self::LITERAL_ARGUMENTS_DEFAULT_MODE, 'graphql_persisted_queries_section' )
			: self::LITERAL_ARGUMENTS_DEFAULT_MODE;

		$modes = [ self::LITERAL_ARGUMENTS_OFF, self::LITERAL_ARGUMENTS_WARN, self::LITERAL_ARGUMENTS_REJECT ];

		return in_array( $mode, $modes, true ) ? $mode : self::LITERAL_ARGUMENTS_DEFAULT_MODE;
	}

	/**
	 * Whether the current request may save a new query document automatically.
	 *
	 * Automatic Persisted Queries exist so a client can send a query once and use
	 * its ID afterwards, which means the write path is reachable by whoever can
	 * reach the endpoint. That is how the protocol is meant to work, and it stays
	 * the default, but a site can narrow it.
	 *
	 * @return bool
	 */
	public static function can_auto_persist_document(): bool {
		$mode = function_exists( 'get_graphql_setting' )
			? \get_graphql_setting( 'apq_auto_persist_mode', self::AUTO_PERSIST_DEFAULT_MODE, 'graphql_persisted_queries_section' )
			: self::AUTO_PERSIST_DEFAULT_MODE;

		switch ( $mode ) {
			case self::AUTO_PERSIST_OFF:
				$allowed = false;
				break;
			case self::AUTO_PERSIST_AUTHENTICATED:
				$allowed = is_user_logged_in();
				break;
			default:
				$allowed = true;
				break;
		}

		/**
		 * Filters whether the current request may save a new query document through
		 * Automatic Persisted Queries. Use this to key the decision on something the
		 * setting cannot express, such as an API key header belonging to a known
		 * first-party client.
		 *
		 * @param bool   $allowed Whether the write is allowed. Default follows the setting.
		 * @param string $mode    The configured mode ('public', 'authenticated' or 'off').
		 *
		 * @since 2.3.3
		 * @hookGroup authentication
		 */
		return (bool) apply_filters( 'graphql_smart_cache_can_auto_persist_document', $allowed, $mode );
	}

	/**
	 * Keep the number of automatically registered documents under the configured
	 * limit, removing the oldest first.
	 *
	 * Without this, traffic grows `wp_posts` without end: garbage collection is
	 * opt-in, defaults to off, and prunes by age only, so nothing bounds the table
	 * on a default install.
	 *
	 * Uses the same definition of "automatic" as the document audit, so documents
	 * carrying the source meta are included as well as the older ones recognised by
	 * having no author. Curated documents, meaning anything granted, denied or
	 * placed in a group, are never removed here.
	 *
	 * Removing an automatically registered document is safe: a client that still
	 * uses one re-sends the full query on its next request and it is registered
	 * again under its verified hash.
	 *
	 * @return int The number of documents removed.
	 */
	public static function enforce_automatic_document_limit(): int {
		$limit = function_exists( 'get_graphql_setting' )
			? \get_graphql_setting( 'apq_automatic_document_limit', self::AUTO_PERSIST_DEFAULT_LIMIT, 'graphql_persisted_queries_section' )
			: self::AUTO_PERSIST_DEFAULT_LIMIT;

		$limit = is_numeric( $limit ) ? (int) $limit : self::AUTO_PERSIST_DEFAULT_LIMIT;

		if ( 1 > $limit ) {
			$limit = self::AUTO_PERSIST_DEFAULT_LIMIT;
		}

		/**
		 * Filters the most automatically registered documents to keep. Past this,
		 * the oldest are removed as new ones arrive.
		 *
		 * @param int $limit The limit. Default from the Saved Queries settings.
		 *
		 * @since 2.3.3
		 * @hookGroup settings
		 */
		$limit = (int) apply_filters( 'graphql_smart_cache_automatic_document_limit', $limit );

		if ( 1 > $limit ) {
			return 0;
		}

		// Ask for one batch more than we keep, so a single request does bounded work
		// and successive requests converge if the table starts far over the limit.
		$ids = Document\Audit::get_automatic_document_ids( false, $limit + Document\Audit::BATCH_SIZE );

		if ( count( $ids ) <= $limit ) {
			return 0;
		}

		// Oldest first, so the excess is at the front.
		$excess  = array_slice( $ids, 0, count( $ids ) - $limit );
		$removed = 0;

		foreach ( $excess as $post_id ) {
			if ( Document\Audit::is_curated( $post_id ) ) {
				continue;
			}
			if ( wp_delete_post( $post_id, true ) ) {
				++$removed;
			}
		}

		return $removed;
	}

	/**
	 * Persist a document buffered by graphql_query_contains_query_id_cb() once the
	 * request that carried it has executed, and only when it passed validation.
	 *
	 * Parsing or validation failures (including the allow/deny document rule) leave
	 * no `data` member, so nothing is stored. Responses with accessible `data` can
	 * still be persisted when resolvers report errors: the document is bound to its
	 * hash, so storing it grants nothing.
	 *
	 * Runs early on graphql_request_results, so a failed save can add its message to
	 * the response's debug output (`extensions.debug`) before other filters format or
	 * redact the response.
	 *
	 * @param mixed                            $response  The response filtered so far for the GraphQL request.
	 * @param \WPGraphQL\WPSchema              $schema    The schema object for the root request.
	 * @param ?string                          $operation The name of the operation.
	 * @param ?string                          $query     The query that GraphQL executed.
	 * @param ?array<string,mixed>             $variables Variables passed to the GraphQL query.
	 * @param \WPGraphQL\Request|null          $request   Instance of the Request, when available.
	 * @param ?string                          $query_id  The query id that GraphQL executed.
	 *
	 * @return mixed The response. After a failed save, its `extensions.debug` also includes the failure, when a Request is available.
	 */
	public function persist_pending_document_cb( $response, $schema, $operation, $query, $variables, $request, $query_id ) {
		if ( empty( self::$pending_documents ) ) {
			return $response;
		}

		// The request may reach this point either by queryId (graphql-php loaded the
		// document) or with the buffered document re-inserted as the query string, so
		// match on whichever of the two identifies the pending entry.
		$query_hash = is_string( $query ) && '' !== $query ? Utils::getHashFromFormattedString( $query ) : null;
		$matched_id = null;
		foreach ( self::$pending_documents as $pending_id => $pending ) {
			if ( $pending_id === $query_id || $pending['normalized_hash'] === $query_hash ) {
				$matched_id = $pending_id;
				break;
			}
		}

		if ( null === $matched_id ) {
			return $response;
		}

		$pending = self::$pending_documents[ $matched_id ];
		unset( self::$pending_documents[ $matched_id ] );

		if ( is_array( $response ) ) {
			$passed_validation = array_key_exists( 'data', $response );
		} elseif ( is_object( $response ) ) {
			$passed_validation = isset( $response->data );
		} else {
			$passed_validation = false;
		}

		if ( ! $passed_validation ) {
			return $response;
		}

		if ( ! self::can_auto_persist_document() ) {
			return $response;
		}

		// Covers a request that was only allowed to save once it ran, so it skipped the check up front.
		if ( ! empty( $pending['literal_arguments'] ) && self::LITERAL_ARGUMENTS_REJECT === self::literal_arguments_mode() ) {
			return $response;
		}

		try {
			$this->save( $matched_id, $pending['raw'] );
			self::enforce_automatic_document_limit();
		} catch ( \Throwable $e ) {
			// The request already executed; a failed write must not turn a successful response into an error.
			graphql_debug( sprintf( 'Persisted query document could not be saved: %s', $e->getMessage() ), [ 'queryId' => $matched_id ] );

			if ( $request instanceof \WPGraphQL\Request ) {
				$logs = $request->debug_log->get_logs();
				if ( is_array( $response ) ) {
					$response['extensions']['debug'] = $logs;
				} else {
					$response->extensions['debug'] = $logs;
				}
			}
		}

		return $response;
	}

	/**
	 * Resolve what a queryId means for the query that accompanies it.
	 *
	 * Accepted: the SHA-256 hash of the raw query string (how Apollo-style clients
	 * derive it), the SHA-256 hash of the normalized document, or an alias an
	 * authorized user already assigned to this exact document.
	 *
	 * @param string $query_id The queryId sent with the request.
	 * @param string $query    The raw query string.
	 *
	 * @return array{ast: \GraphQL\Language\AST\DocumentNode, normalized: string, normalized_hash: string, is_hash: bool, post: \WP_Post|false}
	 * @throws RequestError When the queryId is not a hash of the query and not an existing alias for this document.
	 * @throws \GraphQL\Error\SyntaxError When the query cannot be parsed.
	 */
	private function resolve_query_id( $query_id, $query ) {
		$ast             = \GraphQL\Language\Parser::parse( $query );
		$normalized      = \GraphQL\Language\Printer::doPrint( $ast );
		$normalized_hash = Utils::getHashFromFormattedString( $normalized );
		$raw_hash        = Utils::getHashFromFormattedString( $query );
		$is_hash         = in_array( $query_id, [ $normalized_hash, $raw_hash ], true );

		// If the queryId is already in the system against some other query, refuse it.
		$post = Utils::getPostByTermName( $query_id, self::TYPE_NAME, self::ALIAS_TAXONOMY_NAME );
		if ( $post && ! self::document_holds_query( $post, $normalized, $normalized_hash ) ) {
			// translators: existing query title
			throw new RequestError( sprintf( esc_html__( 'This queryId has already been associated with another query “%s”', 'wpgraphql-smart-cache' ), esc_html( $post->post_title ) ) );
		}

		if ( ! $is_hash && ! $post ) {
			throw new RequestError( esc_html( self::queryIdMismatchMessage() ) );
		}

		return [
			'ast'             => $ast,
			'normalized'      => $normalized,
			'normalized_hash' => $normalized_hash,
			'is_hash'         => $is_hash,
			'post'            => $post,
		];
	}

	/**
	 * Whether the query is already stored under its normalized hash.
	 *
	 * @param string $normalized      The normalized query string.
	 * @param string $normalized_hash The hash of the normalized query string.
	 *
	 * @return bool
	 */
	private static function is_stored_query( $normalized, $normalized_hash ) {
		$post = Utils::getPostByTermName( $normalized_hash, self::TYPE_NAME, self::ALIAS_TAXONOMY_NAME );

		return $post instanceof \WP_Post && self::document_holds_query( $post, $normalized, $normalized_hash );
	}

	/**
	 * Whether a stored document holds the given query.
	 *
	 * A document is identified by the query it holds, not by its slug. Two documents
	 * can hold the same query when two requests registered it at the same moment,
	 * and the row written second was given a slug WordPress made unique
	 * (`<hash>-2`). That row still holds this query, so the queryId still resolves.
	 *
	 * Documents are stored normalized, so comparing the stored string answers this
	 * for anything the plugin wrote. Content stored in some other shape is parsed and
	 * hashed, so the same query written differently is still recognized.
	 *
	 * @param \WP_Post $post            The stored document.
	 * @param string   $normalized      The normalized query string.
	 * @param string   $normalized_hash The hash of the normalized query string.
	 *
	 * @return bool
	 */
	private static function document_holds_query( \WP_Post $post, $normalized, $normalized_hash ) {
		if ( $post->post_content === $normalized ) {
			return true;
		}

		try {
			return Utils::generateHash( $post->post_content ) === $normalized_hash;
		} catch ( SyntaxError $e ) {
			return false;
		}
	}

	/**
	 * @return string
	 */
	public static function queryIdMismatchMessage() {
		return __( 'The provided queryId does not match the query hash. Alias names for saved GraphQL Documents can only be assigned by an authorized user.', 'wpgraphql-smart-cache' );
	}

	/**
	 * The error returned when a query is refused for its literal argument values.
	 *
	 * @param string[] $arguments The arguments holding literal values, as `field.argument`.
	 *
	 * @return string
	 *
	 * @since 2.6.0
	 */
	public static function literalArgumentsMessage( array $arguments = [] ) {
		$message = __( 'This query cannot be saved as a persisted query because it has string or number values written into its arguments. Declare variables for those values and send them in “variables”, so one persisted query serves every value.', 'wpgraphql-smart-cache' );

		if ( empty( $arguments ) ) {
			return $message;
		}

		// translators: %s is a comma separated list of arguments, such as "post.id, posts.first".
		return $message . ' ' . sprintf( __( 'Arguments with written values: %s.', 'wpgraphql-smart-cache' ), implode( ', ', $arguments ) );
	}

	/**
	 * The debug message added when a query with literal argument values is about to be saved.
	 *
	 * @param string[] $arguments The arguments holding literal values, as `field.argument`.
	 *
	 * @return string
	 *
	 * @since 2.6.0
	 */
	public static function literalArgumentsWarningMessage( array $arguments ) {
		// translators: %s is a comma separated list of arguments, such as "post.id, posts.first".
		return sprintf( __( 'This query has string or number values written into its arguments (%s), and it is saved as a persisted query unless it fails validation. A client that builds values into the query saves a new query for every value. Declare variables for values that change between requests. With "Automatically saved queries with values written into their arguments" set to Reject, this query would be refused.', 'wpgraphql-smart-cache' ), implode( ', ', $arguments ) );
	}

	/**
	 * The arguments in a document that hold string or number literals.
	 *
	 * Those are the values a client builds into the query string (an id, a slug),
	 * which would store a new document for every value. Enum, boolean and null
	 * literals come from a small fixed set, and a variable's default value is a
	 * constant its author declared, which requests override through variables, so
	 * neither counts. A literal nested in an input object or
	 * a list is reported under the argument that holds it.
	 *
	 * @param \GraphQL\Language\AST\DocumentNode $ast The parsed document.
	 *
	 * @return string[] Unique `field.argument` names (`@directive.argument` for directives), in document order.
	 */
	private static function literal_argument_names( DocumentNode $ast ): array {
		/** @var array<string,true> $found Argument names holding literals, as keys so each is listed once. */
		$found = [];
		/** @var list<string> $owners The fields and directives enclosing the current node. */
		$owners = [];
		/** @var list<string> $arguments The argument currently being visited, as `owner.argument`. */
		$arguments = [];

		$record = static function () use ( &$found, &$arguments ): void {
			$argument = end( $arguments );
			if ( false !== $argument ) {
				$found[ $argument ] = true;
			}
		};

		Visitor::visit(
			$ast,
			[
				NodeKind::VARIABLE_DEFINITION => static function () {
					return Visitor::skipNode();
				},
				NodeKind::FIELD               => [
					'enter' => static function ( $node ) use ( &$owners ): void {
						$owners[] = $node->name->value;
					},
					'leave' => static function () use ( &$owners ): void {
						array_pop( $owners );
					},
				],
				NodeKind::DIRECTIVE           => [
					'enter' => static function ( $node ) use ( &$owners ): void {
						$owners[] = '@' . $node->name->value;
					},
					'leave' => static function () use ( &$owners ): void {
						array_pop( $owners );
					},
				],
				NodeKind::ARGUMENT            => [
					'enter' => static function ( $node ) use ( &$owners, &$arguments ): void {
						$owner       = end( $owners );
						$arguments[] = ( false !== $owner ? $owner . '.' : '' ) . $node->name->value;
					},
					'leave' => static function () use ( &$arguments ): void {
						array_pop( $arguments );
					},
				],
				NodeKind::STRING              => $record,
				NodeKind::INT                 => $record,
				NodeKind::FLOAT               => $record,
			]
		);

		return array_keys( $found );
	}

	/**
	 * During invoking 'graphql()', not as an HTTP request, if queryId is present, look it up and return the query string.
	 *
	 * @param string $query  The graphql query string.
	 * @param mixed|array|\GraphQL\Server\OperationParams $params  The graphql request params, potentially containing queryId.
	 *
	 * @return string|null
	 */
	public function graphql_execute_query_params_cb( $query, $params ) {
		$query_id = null;
		if ( empty( $query ) ) {
			// Check both camelCase and lowercase query ID
			if ( isset( $params->queryId ) ) {
				//phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				$query_id = $params->queryId;
			} elseif ( is_array( $params ) ) {
				if ( isset( $params['queryid'] ) ) {
					$query_id = $params['queryid'];
				} elseif ( isset( $params['queryId'] ) ) {
					$query_id = $params['queryId'];
				}
			}

			if ( ! empty( $query_id ) ) {
				$query = $this->get( $query_id );
			}
		}
		return $query;
	}

	/**
	 * If existing post is edited, verify query string in content is valid graphql
	 *
	 * @param array $data             An array of slashed, sanitized, and processed post data.
	 * @param array $post             An array of sanitized (and slashed) but otherwise unmodified post data.
	 *
	 * @return array $data
	 * @throws RequestError
	 */
	public function validate_and_pre_save_cb( $data, $post ) {
		if ( self::TYPE_NAME !== $post['post_type'] ) {
			return $data;
		}

		if ( null !== self::$saving_document_hash ) {
			// Document::save() passes content it has already parsed and normalized, so
			// there is nothing to validate here. Restore the slug it asked for:
			// wp_unique_post_slug() ran before this filter, and when another request
			// stored the same query a moment earlier it turned the slug into
			// `<hash>-2`. The slug is how the two rows find each other afterwards, so
			// it has to stay the hash of the document.
			$data['post_name'] = self::$saving_document_hash;

			return $data;
		}

		if ( array_key_exists( 'post_content', $post ) ) {
			// Change the shape of the data. This is a slashed-data context
			// (WordPress unslashes the filtered data before persisting it), so
			// unslash the incoming content for validation and re-slash the
			// normalized result so escape sequences inside GraphQL string
			// arguments survive the save intact.
			$normalized           = $this->valid_or_throw( wp_unslash( $post['post_content'] ), $post['ID'] );
			$data['post_content'] = wp_slash( $normalized );
			$data                 = $this->apply_content_hash_slug( $data, $post, $normalized );
		}

		return $data;
	}

	/**
	 * Store a document under the hash of the query it holds, and remember any name
	 * the caller asked for so it can be recorded as an alias instead.
	 *
	 * A document that holds a query is addressed by its content: the slug is the hash
	 * of the normalized query, whichever way the document was written (the admin
	 * editor, the graphqlDocument mutations, the automatic persisted query path, or
	 * code calling wp_insert_post()). That is what lets a document be fetched by the
	 * same hash a client sends as its queryId. A document holding no query, an empty
	 * draft, keeps the slug WordPress gave it.
	 *
	 * A name a caller passes as the slug is not thrown away. It is held here and
	 * attached as an alias by save_document_cb(), which is the supported way to
	 * give a document a name and makes the name work as a queryId as well.
	 *
	 * Expects a slashed-data context, the one wp_insert_post_data runs in.
	 *
	 * @param array<string,mixed> $data       The post data being saved.
	 * @param array<string,mixed> $postarr    The post data as the caller passed it.
	 * @param string              $normalized The normalized query the document holds.
	 *
	 * @return array<string,mixed> The post data, with the slug set to the content hash.
	 */
	public function apply_content_hash_slug( $data, $postarr, $normalized ) {
		self::$requested_alias = null;

		if ( '' === $normalized ) {
			return $data;
		}

		// The hash is taken from the unslashed normalized string, the exact bytes
		// that end up in the database.
		$hash = Utils::getHashFromFormattedString( $normalized );

		$requested = isset( $postarr['post_name'] ) && is_string( $postarr['post_name'] ) ? $postarr['post_name'] : '';
		if ( '' !== $requested && ! self::is_content_hash( $requested ) ) {
			self::$requested_alias = $requested;
		}

		$data['post_name'] = $hash;

		return $data;
	}

	/**
	 * Whether a string is shaped like one of our content hashes.
	 *
	 * Used to tell a slug this plugin assigned, which may be the hash of content
	 * that has since been edited, apart from a name a person chose.
	 *
	 * @param string $value
	 *
	 * @return bool
	 */
	private static function is_content_hash( $value ) {
		return 1 === preg_match( '/^[a-f0-9]{64}$/', $value );
	}

	/**
	 * Record a name the caller asked to store the document under as an alias.
	 *
	 * A name already held by another document is left alone: aliases are how a
	 * queryId resolves to a document, so one document must never take another's.
	 *
	 * @param int $post_id The document to name.
	 *
	 * @return void
	 */
	private function record_requested_alias( $post_id ) {
		$alias                 = self::$requested_alias;
		self::$requested_alias = null;

		if ( null === $alias || '' === $alias ) {
			return;
		}

		$existing = Utils::getPostByTermName( $alias, self::TYPE_NAME, self::ALIAS_TAXONOMY_NAME );
		if ( $existing && (int) $existing->ID !== (int) $post_id ) {
			graphql_debug(
				sprintf(
					/* translators: 1: the requested name, 2: the title of the document already using it */
					__( 'The name "%1$s" is already in use by the saved GraphQL document "%2$s", so it was not added to this document. Documents are stored under the hash of the query they hold.', 'wpgraphql-smart-cache' ),
					$alias,
					$existing->post_title
				)
			);

			return;
		}

		wp_add_object_terms( $post_id, $alias, self::ALIAS_TAXONOMY_NAME );
	}

	/**
	 * Validate the content as a GraphQL document and return its normalized form.
	 *
	 * Expects unslashed content (the actual document text). Callers in
	 * slashed-data contexts (e.g. the wp_insert_post_data filter) must
	 * wp_unslash() before calling; callers passing stored post content must
	 * pass it as-is.
	 *
	 * @param string $post_content
	 * @param int    $post_id
	 * @return string post content
	 * @throws RequestError
	 */
	public function valid_or_throw( $post_content, $post_id ) {
		if ( empty( $post_content ) ) {
			return $post_content;
		}

		/**
		 * Before post is saved, check content for valid graphql.
		 */
		try {
			// Use graphql parser to check query string validity.
			$ast = \GraphQL\Language\Parser::parse( $post_content );

			// Get post using the normalized hash of the query string. If not valid graphql, throws syntax error
			$normalized_hash = Utils::generateHash( $ast );

			// If queryId alias name is already in the system and doesn't match the query hash
			$existing_post = Utils::getPostByTermName( $normalized_hash, self::TYPE_NAME, self::ALIAS_TAXONOMY_NAME );
			if ( $existing_post && $existing_post->ID !== $post_id ) {
				// Translators: The placeholder is the existing saved query with matching hash/query-id
				throw new RequestError( sprintf( esc_html__( 'This query has already been associated with another query “%s”', 'wpgraphql-smart-cache' ), esc_html( $existing_post->post_title ) ) );
			}

			// Format the query string and save that
			return \GraphQL\Language\Printer::doPrint( $ast );
		} catch ( SyntaxError $e ) {
			// Translators: The placeholder is the query string content
			throw new RequestError( sprintf( esc_html__( 'Invalid graphql query string “%s”', 'wpgraphql-smart-cache' ), esc_html( $post_content ) ) );
		}
	}

	/**
	 * When wp_insert_post saves the query, update the slug to match the content.
	 *
	 * @param int $post_ID
	 * @param \WP_Post $post
	 *
	 * @return void
	 */
	public function save_document_cb( $post_ID, $post ) {
		if ( empty( $post->post_content ) ) {
			return;
		}

		if ( null !== self::$saving_document_hash ) {
			// Document::save() attaches the alias terms itself once the row is
			// written. Re-running the duplicate check here would throw after the row
			// is already in the table, leaving a document behind with no alias.
			return;
		}

		$post->post_content = $this->valid_or_throw( $post->post_content, $post->ID );

		// Get the query id for the new query and save as a term
		// Verify the post content is valid graphql query document
		// Use graphql parser to check query string validity.
		// @throws on syntax error
		$query_id = Utils::generateHash( $post->post_content );

		// Set terms using wp_add_object_terms instead of wp_insert_post because the user my not have permissions to set terms
		wp_add_object_terms( $post_ID, $query_id, self::ALIAS_TAXONOMY_NAME );

		$this->record_requested_alias( $post_ID );
	}

	/**
	 * If existing post is edited in the wp admin editor, use previous content to remove query term ids
	 *
	 * @param int     $post_ID      Post ID.
	 * @param \WP_Post $post_after   Post object following the update.
	 * @param \WP_Post $post_before  Post object before the update.
	 *
	 * @return void
	 */
	public function after_updated_cb( $post_ID, $post_after, $post_before ) {
		if ( self::TYPE_NAME !== $post_before->post_type ) {
			return;
		}

		// If the same hash, the query content hasn't changed, do not remove it.
		if ( $post_before->post_content === $post_after->post_content ) {
			return;
		}

		// Use graphql parser to check query string validity.
		try {
			// Get the existing normalized hash for this post and remove it before build a new on, only if the query has changed.
			// Because content is from WP_Post object, does not require explicit unslash here.
			$old_query_id = Utils::generateHash( $post_before->post_content );
		} catch ( SyntaxError $e ) {
			// syntax error in the old query, nothing to do here.
			return;
		}

		// If the old query string hash is assigned to this post, delete it
		$terms = wp_get_post_terms( $post_ID, self::ALIAS_TAXONOMY_NAME );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( $old_query_id === $term->name ) {
					$this->remove_alias_term( (int) $post_ID, (int) $term->term_id );
				}
			}
		}
	}

	/**
	 * Load a persisted query corresponding to a query ID (hash) or alias/alternate name
	 *
	 * @param  string $query_id Query ID
	 * @return string|null
	 */
	public function get( $query_id ) {
		if ( isset( self::$pending_documents[ $query_id ] ) ) {
			// Verified on this request, not yet written. Return it in stored (normalized) form.
			return self::$pending_documents[ $query_id ]['normalized'];
		}

		$post = Utils::getPostByTermName( $query_id, self::TYPE_NAME, self::ALIAS_TAXONOMY_NAME );
		if ( false === $post || empty( $post->post_content ) ) {
			return null;
		}

		return $post->post_content;
	}

	/**
	 * Save a query document identified by the hash of its query string.
	 *
	 * The query ID must be the SHA-256 hash of the query, either of the raw string
	 * or of the normalized document. Alias names cannot be claimed here; they are
	 * assigned by authorized users through the admin editor or the graphqlDocument
	 * mutations. Passing an alias that such a user already assigned to this exact
	 * document returns that document without writing anything.
	 *
	 * @param string $query_id Query string sha256 hash
	 * @param string $query  The graphql query string.
	 *
	 * @throws RequestError When the query ID is not a hash of the query, or is bound to a different document.
	 *
	 * @return int post id
	 */
	public function save( $query_id, $query ) {
		$resolved = $this->resolve_query_id( $query_id, $query );
		if ( $resolved['post'] ) {
			return $resolved['post']->ID;
		}

		$ast             = $resolved['ast'];
		$query           = $resolved['normalized'];
		$normalized_hash = $resolved['normalized_hash'];

		// If the normalized query is associated with a saved document
		$post = Utils::getPostByTermName( $normalized_hash, self::TYPE_NAME, self::ALIAS_TAXONOMY_NAME );
		if ( empty( $post ) ) {
			$query_operation = \GraphQL\Utils\AST::getOperationAST( $ast );

			$operation_names = [];

			$definition_count = $ast->definitions->count();
			for ( $i = 0; $i < $definition_count; $i++ ) {
				$node              = $ast->definitions->offsetGet( $i );
				$operation_names[] = isset( $node->name->value ) ? $node->name->value : __( 'A Persisted Query', 'wpgraphql-smart-cache' );
			}
			$data = [
				'post_content' => \GraphQL\Language\Printer::doPrint( $ast ),
				'post_name'    => $normalized_hash,
				'post_title'   => join( ', ', $operation_names ),
				'post_status'  => 'publish',
				'post_type'    => self::TYPE_NAME,
			];

			$post_id = $this->insert_document( $data, $normalized_hash );
		} elseif ( $query !== $post->post_content ) {
			// If the hash for the query string loads a post with a different query string,
			// This means this hash was previously used as an alias for a query
			// translators: existing query title
			throw new RequestError( sprintf( esc_html__( 'This query has already been associated with another query “%s”', 'wpgraphql-smart-cache' ), esc_html( $post->post_title ) ) );
		} else {
			$post_id = $post->ID;
		}

		// Save the term entries for normalized hash and if provided query id is different
		$term_names = [ $normalized_hash ];

		// If provided query_id hash is different than normalized hash, save the term associated with the hierarchy
		if ( $query_id !== $normalized_hash ) {
			$term_names[] = $query_id;
		}

		// Set terms using wp_add_object_terms instead of wp_insert_post because the user my not have permissions to set terms
		wp_add_object_terms( $post_id, $term_names, self::ALIAS_TAXONOMY_NAME );

		return $post_id;
	}

	/**
	 * Write a document row for a query the site has not stored yet.
	 *
	 * The lookup in save() and this insert are not one atomic step, so two requests
	 * carrying the same brand-new query can both get here and both write a row. Both
	 * store the document under the hash of its content as the slug, so the row the
	 * other request wrote is found here and the row this request added is dropped in
	 * favour of it. The oldest row wins, which is a choice both requests in a race
	 * make the same way, so they converge on one document per query.
	 *
	 * On the automatic persisted query path, registration is finished off after the
	 * response has been built, so a request that loses the race and hands back the
	 * other request's document has still served the query it came in with.
	 *
	 * @param array<string,mixed> $data            The document data to insert.
	 * @param string              $normalized_hash The hash of the normalized document.
	 *
	 * @return int The post id of the stored document.
	 * @throws RequestError When the document could not be written.
	 */
	private function insert_document( array $data, $normalized_hash ) {
		$outer_hash                 = self::$saving_document_hash;
		self::$saving_document_hash = $normalized_hash;

		try {
			// The post ID on success. The value 0 or WP_Error on failure.
			// wp_insert_post() expects slashed data; slash so escape sequences
			// inside GraphQL string arguments survive the save intact.
			$post_id = wp_insert_post( wp_slash( $data ), true );
		} finally {
			self::$saving_document_hash = $outer_hash;
		}

		if ( is_wp_error( $post_id ) ) {
			/* translators: %s: The hash that identifies the query document. */
			throw new RequestError( sprintf( esc_html__( 'Error save the document data for “%s”', 'wpgraphql-smart-cache' ), esc_html( $normalized_hash ) ) );
		}

		$post_id = (int) $post_id;

		// Record that the automatic path created this document, so it can be audited
		// apart from documents an authorized user created deliberately.
		update_post_meta( $post_id, self::SOURCE_META_KEY, self::SOURCE_AUTOMATIC );

		$stored_id = $this->find_earlier_document( $normalized_hash, $post_id, $data['post_content'] );
		if ( $stored_id ) {
			$this->delete_duplicate_document( $post_id );

			return $stored_id;
		}

		return $post_id;
	}

	/**
	 * Find a document written before $post_id that holds the same query.
	 *
	 * Candidates are looked up by the slug documents for this query are stored under
	 * and then compared on the query they hold, so a row that happens to carry this
	 * slug for some other query is never adopted.
	 *
	 * @param string $slug    The slug documents for this query are stored under (the content hash).
	 * @param int    $post_id The document this request wrote.
	 * @param string $content The normalized query the document holds.
	 *
	 * @return int The post id of the earlier document, or 0 when there is none.
	 */
	private function find_earlier_document( $slug, $post_id, $content ) {
		$query = new \WP_Query(
			[
				'post_type'      => self::TYPE_NAME,
				'post_status'    => 'any',
				'name'           => $slug,
				'posts_per_page' => 10,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			]
		);

		foreach ( $query->get_posts() as $candidate ) {
			if ( ! $candidate instanceof \WP_Post ) {
				continue;
			}

			if ( (int) $candidate->ID >= $post_id ) {
				continue;
			}

			if ( $candidate->post_content === $content ) {
				return (int) $candidate->ID;
			}
		}

		return 0;
	}

	/**
	 * Drop a document row this request added for a query another request had already
	 * stored.
	 *
	 * @param int $post_id The document to delete.
	 *
	 * @return void
	 */
	private function delete_duplicate_document( $post_id ) {
		$term_ids = wp_get_object_terms( $post_id, self::ALIAS_TAXONOMY_NAME, [ 'fields' => 'ids' ] );
		if ( is_array( $term_ids ) && ! empty( $term_ids ) ) {
			// Aliases are shared terms. Detach them before deleting the row so the
			// document that keeps them is left alone.
			wp_remove_object_terms( $post_id, $term_ids, self::ALIAS_TAXONOMY_NAME );
		}

		wp_delete_post( $post_id, true );
	}

	/**
	 * When a saved query post type is deleted, also delete the data for the other information.
	 *
	 * @param int $post_id the Post Object Id
	 * @return void
	 */
	public function delete_post_cb( $post_id ) {
		if ( self::TYPE_NAME === get_post_type( $post_id ) ) {
			$this->delete_term( $post_id );
		}
	}

	/**
	 * When a saved query post type is deleted, also delete the taxonomies.
	 *
	 * @param int $post_id the Post Object Id
	 * @return void
	 */
	public function delete_term( $post_id ) {
		$terms = wp_get_object_terms( $post_id, self::ALIAS_TAXONOMY_NAME );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$this->remove_alias_term( (int) $post_id, (int) $term->term_id );
			}
		}
	}

	/**
	 * Take an alias off a document, and delete the alias itself only when no other
	 * document holds it.
	 *
	 * Aliases are terms, and a term is shared by every document it is attached to.
	 * Two documents hold the same alias when the same query was stored twice, so
	 * deleting the term outright would take the alias away from the document that
	 * remains and leave it unresolvable.
	 *
	 * @param int $post_id The document to take the alias off of.
	 * @param int $term_id The alias term.
	 *
	 * @return void
	 */
	private function remove_alias_term( $post_id, $term_id ) {
		wp_remove_object_terms( $post_id, $term_id, self::ALIAS_TAXONOMY_NAME );

		$object_ids = get_objects_in_term( $term_id, self::ALIAS_TAXONOMY_NAME );
		if ( is_wp_error( $object_ids ) || ! empty( $object_ids ) ) {
			return;
		}

		wp_delete_term( $term_id, self::ALIAS_TAXONOMY_NAME );
	}
}
