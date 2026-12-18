<?php

namespace WPGraphQL\Cache;

/**
 * Decides whether a GraphQL response can be cached, by whom, for how long, and what it varies on.
 *
 * Anything that makes a response depend on something outside the query and its variables adds a
 * restriction here, and anything that caches a response asks it what it may do. A policy only
 * ever gets stricter: `no-store` beats everything, `private` beats shared, the shortest lifetime
 * wins, and `Vary` headers and key parts accumulate. Nothing can loosen a restriction once it is
 * added, which is what keeps the HTTP headers and every cache layer in agreement.
 *
 * Each GraphQL operation has a policy, available to resolvers as `$context->cache_policy()`, and
 * the HTTP response has one that merges the policies of every operation in it, including nested
 * `graphql()` calls. Once a policy is final, restricting it is a mistake that `_doing_it_wrong()`
 * reports, because a cache may already have acted on the earlier answer.
 *
 * @see https://github.com/wp-graphql/wp-graphql/issues/4738
 *
 * @package WPGraphQL\Cache
 * @since x-release-please-version
 */
final class CachePolicy {

	/**
	 * Whether no cache may store the response.
	 *
	 * @var bool
	 */
	private $no_store = false;

	/**
	 * Whether only the viewer's own cache may store the response.
	 *
	 * @var bool
	 */
	private $private = false;

	/**
	 * The `max-age` lifetime, in seconds: the shortest any statement gave. Null when nothing set one.
	 *
	 * @var int|null
	 */
	private $max_age;

	/**
	 * The lifetime for shared caches, in seconds: the shortest any statement gave them, where a
	 * statement without a shared lifetime gives its `max-age`. Null when nothing set one.
	 *
	 * @var int|null
	 */
	private $shared_max_age;

	/**
	 * The request headers the response varies on, keyed by their lowercased name.
	 *
	 * @var array<string,string>
	 */
	private $vary = [];

	/**
	 * Values a cache key for the response must include, keyed by name.
	 *
	 * @var array<string,string[]>
	 */
	private $key_parts = [];

	/**
	 * Why each restriction was added, in the order they were added.
	 *
	 * @var array<int,array{directive:string,reason:string}>
	 */
	private $reasons = [];

	/**
	 * Whether the policy is final, so no more restrictions may be added.
	 *
	 * @var bool
	 */
	private $final = false;

	/**
	 * Forbids every cache from storing the response.
	 *
	 * @param string $reason Why, for debug output. For example "post password".
	 *
	 * @since x-release-please-version
	 */
	public function no_store( string $reason ): self {
		if ( ! $this->can_change( __METHOD__ ) ) {
			return $this;
		}

		$this->no_store = true;
		$this->add_reason( 'no-store', $reason );

		return $this;
	}

	/**
	 * Allows only the viewer's own cache, such as their browser, to store the response.
	 *
	 * @param string $reason Why, for debug output. For example "viewer-specific".
	 *
	 * @since x-release-please-version
	 */
	public function make_private( string $reason ): self {
		if ( ! $this->can_change( __METHOD__ ) ) {
			return $this;
		}

		$this->private = true;
		$this->add_reason( 'private', $reason );

		return $this;
	}

	/**
	 * Limits how long caches may keep the response. The shortest lifetime wins.
	 *
	 * Without `$shared_seconds`, the lifetime applies to every cache, including shared ones,
	 * which suits data that goes stale on its own: `max_age( 30, 'weather' )`. With it, shared
	 * caches get their own lifetime, which may be longer, as in HTTP's `s-maxage`. That suits a
	 * cache that is purged when content changes, while browsers, which can't be purged, keep it
	 * briefly: `max_age( 60, 'saved document', 3600 )`.
	 *
	 * @param int      $seconds        The lifetime in seconds. A negative value counts as 0.
	 * @param string   $reason         Why, for debug output. For example "saved document".
	 * @param int|null $shared_seconds Optional. The lifetime for shared caches, in seconds. Defaults to `$seconds`.
	 *
	 * @since x-release-please-version
	 */
	public function max_age( int $seconds, string $reason, ?int $shared_seconds = null ): self {
		if ( ! $this->can_change( __METHOD__ ) ) {
			return $this;
		}

		$seconds       = max( 0, $seconds );
		$this->max_age = self::shortest( $this->max_age, $seconds );
		$this->add_reason( 'max-age', $reason );

		$this->shared_max_age = self::shortest( $this->shared_max_age, max( 0, $shared_seconds ?? $seconds ) );
		if ( null !== $shared_seconds ) {
			$this->add_reason( 's-maxage', $reason );
		}

		return $this;
	}

	/**
	 * Limits how long a shared cache, such as a CDN or Varnish, may keep the response, without
	 * limiting the viewer's own cache. The shortest lifetime wins.
	 *
	 * @param int    $seconds The lifetime in seconds. A negative value counts as 0.
	 * @param string $reason  Why, for debug output. For example "purged on change".
	 *
	 * @since x-release-please-version
	 */
	public function shared_max_age( int $seconds, string $reason ): self {
		if ( ! $this->can_change( __METHOD__ ) ) {
			return $this;
		}

		$this->shared_max_age = self::shortest( $this->shared_max_age, max( 0, $seconds ) );
		$this->add_reason( 's-maxage', $reason );

		return $this;
	}

	/**
	 * Declares that the response differs by the value of a request header, so caches key on it.
	 *
	 * @param string $header The request header name. For example "X-GraphQL-Locale".
	 * @param string $reason Optional. Why, for debug output.
	 *
	 * @since x-release-please-version
	 */
	public function vary( string $header, string $reason = '' ): self {
		if ( ! $this->can_change( __METHOD__ ) ) {
			return $this;
		}

		$header = trim( $header );
		if ( '' === $header ) {
			return $this;
		}

		$key = strtolower( $header );
		if ( ! isset( $this->vary[ $key ] ) ) {
			$this->vary[ $key ] = $header;
		}

		if ( '' !== $reason ) {
			$this->add_reason( 'vary', $reason );
		}

		return $this;
	}

	/**
	 * Adds a value that any cache key for the response must include, for a cache that keys
	 * responses itself rather than by HTTP headers, such as an object cache.
	 *
	 * @param string $name   The part's name. For example "locale".
	 * @param string $value  The part's value for this response. For example "fr_FR".
	 * @param string $reason Optional. Why, for debug output.
	 *
	 * @since x-release-please-version
	 */
	public function add_key_part( string $name, string $value, string $reason = '' ): self {
		if ( ! $this->can_change( __METHOD__ ) ) {
			return $this;
		}

		if ( ! in_array( $value, $this->key_parts[ $name ] ?? [], true ) ) {
			$this->key_parts[ $name ][] = $value;
		}

		if ( '' !== $reason ) {
			$this->add_reason( 'key', $reason );
		}

		return $this;
	}

	/**
	 * Adds every restriction of another policy to this one, such as an operation's policy to
	 * the HTTP response it is part of.
	 *
	 * @param self $other The policy to merge in.
	 *
	 * @since x-release-please-version
	 */
	public function merge( self $other ): self {
		if ( $other === $this || ! $this->can_change( __METHOD__ ) ) {
			return $this;
		}

		$this->no_store = $this->no_store || $other->no_store;
		$this->private  = $this->private || $other->private;

		if ( null !== $other->max_age ) {
			$this->max_age = self::shortest( $this->max_age, $other->max_age );
		}

		if ( null !== $other->shared_max_age ) {
			$this->shared_max_age = self::shortest( $this->shared_max_age, $other->shared_max_age );
		}

		$this->vary += $other->vary;

		foreach ( $other->key_parts as $name => $values ) {
			foreach ( $values as $value ) {
				if ( ! in_array( $value, $this->key_parts[ $name ] ?? [], true ) ) {
					$this->key_parts[ $name ][] = $value;
				}
			}
		}

		foreach ( $other->reasons as $reason ) {
			if ( ! in_array( $reason, $this->reasons, true ) ) {
				$this->reasons[] = $reason;
			}
		}

		return $this;
	}

	/**
	 * Marks the policy as final. Restrictions added after this are reported with
	 * `_doing_it_wrong()` and ignored, because a cache may already have acted on the answer.
	 *
	 * @since x-release-please-version
	 */
	public function finalize(): self {
		$this->final = true;

		return $this;
	}

	/**
	 * Whether the policy is final.
	 *
	 * @since x-release-please-version
	 */
	public function is_final(): bool {
		return $this->final;
	}

	/**
	 * Whether any cache may store the response.
	 *
	 * A lifetime of 0 counts as not storable, as it does in Apollo Server's cache policy: a
	 * response that is stale as soon as it is stored is not worth storing. A response that only
	 * browsers must not keep is still storable when shared caches may keep it.
	 *
	 * @since x-release-please-version
	 */
	public function is_storable(): bool {
		if ( $this->no_store ) {
			return false;
		}

		return 0 !== $this->max_age || $this->is_shared_cacheable();
	}

	/**
	 * Whether a shared cache, such as a CDN, Varnish or an object cache serving other visitors,
	 * may store the response.
	 *
	 * @since x-release-please-version
	 */
	public function is_shared_cacheable(): bool {
		return ! $this->no_store && ! $this->private && 0 !== $this->shared_max_age;
	}

	/**
	 * Whether only the viewer's own cache may store the response.
	 *
	 * @since x-release-please-version
	 */
	public function is_private(): bool {
		return $this->private;
	}

	/**
	 * The `max-age` lifetime, in seconds, or null when nothing set one.
	 *
	 * @since x-release-please-version
	 */
	public function get_max_age(): ?int {
		return $this->max_age;
	}

	/**
	 * The lifetime for shared caches, in seconds, or null when nothing set one: the shortest
	 * any statement gave them, where a `max_age()` without a shared lifetime counts too.
	 *
	 * @since x-release-please-version
	 */
	public function get_shared_max_age(): ?int {
		return $this->shared_max_age;
	}

	/**
	 * The request headers the response varies on.
	 *
	 * @return string[]
	 * @since x-release-please-version
	 */
	public function get_vary(): array {
		return array_values( $this->vary );
	}

	/**
	 * The values a cache key for the response must include, keyed by name and sorted by name,
	 * so the same parts always produce the same key. A name added with more than one value
	 * keeps every value.
	 *
	 * @return array<string,string[]>
	 * @since x-release-please-version
	 */
	public function get_key_parts(): array {
		$key_parts = $this->key_parts;
		ksort( $key_parts );

		return $key_parts;
	}

	/**
	 * Why each restriction was added, in the order they were added.
	 *
	 * @return array<int,array{directive:string,reason:string}> Each entry names the directive
	 *         (`no-store`, `private`, `max-age`, `s-maxage`, `vary` or `key`) and the reason given.
	 * @since x-release-please-version
	 */
	public function get_reasons(): array {
		return $this->reasons;
	}

	/**
	 * The `Cache-Control` header value this policy calls for, or null when it has nothing to say,
	 * so a response nothing restricted keeps whatever headers it would have had without a policy.
	 *
	 * @since x-release-please-version
	 */
	public function get_cache_control_header(): ?string {
		if ( $this->no_store ) {
			return $this->private ? 'no-store, private' : 'no-store';
		}

		$directives = [];

		if ( $this->private ) {
			$directives[] = 'private';
		}

		if ( null !== $this->max_age ) {
			$directives[] = 'max-age=' . $this->max_age;
		}

		if ( ! $this->private && null !== $this->shared_max_age && $this->shared_max_age !== $this->max_age ) {
			$directives[] = 's-maxage=' . $this->shared_max_age;
		}

		return empty( $directives ) ? null : implode( ', ', $directives );
	}

	/**
	 * The shorter of two lifetimes, where null means none was set.
	 *
	 * @param int|null $current The lifetime so far.
	 * @param int      $seconds The new lifetime.
	 */
	private static function shortest( ?int $current, int $seconds ): int {
		return null === $current ? $seconds : min( $current, $seconds );
	}

	/**
	 * Records why a restriction was added, once per directive and reason.
	 *
	 * @param string $directive The directive the restriction affects.
	 * @param string $reason    The reason given.
	 */
	private function add_reason( string $directive, string $reason ): void {
		$entry = [
			'directive' => $directive,
			'reason'    => $reason,
		];

		if ( ! in_array( $entry, $this->reasons, true ) ) {
			$this->reasons[] = $entry;
		}
	}

	/**
	 * Whether the policy may still change, reporting the attempt when it may not.
	 *
	 * @param string $method The method that tried to change the policy.
	 */
	private function can_change( string $method ): bool {
		if ( ! $this->final ) {
			return true;
		}

		_doing_it_wrong(
			esc_html( $method ),
			esc_html__( 'The cache policy is already final, so this restriction was ignored. Add restrictions while the operation executes, before its response is returned.', 'wp-graphql' ),
			'x-release-please-version'
		);

		return false;
	}
}
