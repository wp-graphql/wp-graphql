---
uri: "/docs/cache-policy/"
title: "Cache Policy"
---

Every GraphQL response has a cache policy: whether any cache may store it, whether a shared cache such as a CDN or Varnish may, for how long, and what it varies on. WPGraphQL builds the policy as the request executes, sends the `Cache-Control` and `Vary` headers from it, and makes it available to any code that caches responses, so the headers and every cache layer give the same answer.

> **New in WPGraphQL 2.32.0.** The design, and the prior art it's based on, is in the [cache policy RFC](https://github.com/wp-graphql/wp-graphql/issues/4738).

## The rules

A policy only gets stricter. Nothing can loosen a restriction once it's added:

- `no-store` beats everything: no cache may store the response.
- `private` beats shared: only the viewer's own cache, such as their browser, may store it.
- The shortest lifetime wins, tracked separately for every cache (`max-age`) and for shared caches only (`s-maxage`).
- `Vary` headers and cache key parts accumulate.

## What WPGraphQL restricts by itself

Most code never needs to touch the policy, because WPGraphQL adds these restrictions itself:

| When | Restriction | Reason in debug output |
| --- | --- | --- |
| The viewer is authenticated | `no-store` and `private` | `authenticated viewer` |
| The request carries [preview context](/docs/previews) | `no-store` and `private` | `preview` |
| The operation's response has errors | `no-store` | `response has errors` |

A response that carries errors isn't stored, so one failure, such as a timeout or a resolver throwing, isn't served to every other visitor until it expires. To cache error responses anyway, return `true` from the `graphql_cache_error_responses` filter.

## Adding a restriction

Add a restriction when a response depends on something outside the query and its variables, such as a cookie or a session header a resolver reads. Resolvers reach the policy for the operation being executed through the `AppContext`:

```php
'resolve' => static function ( $source, array $args, \WPGraphQL\AppContext $context ) {
	// The cart depends on the visitor's session cookie, so it must never be shared.
	$context->cache_policy()->no_store( 'guest cart' );

	return get_guest_cart_total();
},
```

Each method takes a short reason, which shows up in debug output:

```php
$policy = $context->cache_policy();

$policy->no_store( 'post password' );         // nothing may store this response
$policy->make_private( 'viewer-specific' );   // only the viewer's own cache may store it
$policy->max_age( 300, 'weather' );           // every cache, the shortest one wins
$policy->max_age( 60, 'saved document', 3600 ); // browsers 60 seconds, shared caches 3600
$policy->shared_max_age( 600, 'edge' );        // shared caches only (s-maxage), the shortest one wins
$policy->vary( 'X-GraphQL-Locale' );          // responses differ by this request header
$policy->add_key_part( 'locale', 'fr_FR' );   // a value any cache key must include
```

A lifetime without a separate shared lifetime applies to shared caches too, so data that goes stale on its own after 5 minutes can't be kept longer by a CDN. A separate shared lifetime, like HTTP's `s-maxage`, suits a cache that is purged when content changes, such as a CDN with WPGraphQL Smart Cache, while browsers, which can't be purged, keep the response briefly.

Add restrictions while the operation executes. Once its response is returned the policy is final, and a restriction added after that is ignored and reported with `_doing_it_wrong()`, because a cache may already have acted on the earlier answer.

### Nested `graphql()` calls

A `graphql()` call made while an operation executes, such as from a resolver, has its own policy, and when it finishes its restrictions are merged into the operation that made the call. Its data ends up in that operation's response, so its restrictions do too.

### Batches

A batch sent over HTTP has one `Cache-Control` header, so the response gets the strictest result across its operations. The operations of an HTTP batch also execute together, so a restriction a resolver adds applies to every operation in the batch. Restrictions that depend on one operation's response, like errors, stay with that operation.

## Reading the policy

Code that caches responses should ask the policy rather than deciding for itself:

```php
// The HTTP response, once every operation in it has run.
graphql_response_is_storable();         // may any cache store it?
graphql_response_is_shared_cacheable(); // may a CDN, Varnish or an object cache serving other visitors store it?

// One operation, while its response is being returned.
add_action(
	'graphql_return_response',
	static function ( $filtered_response, $response, $schema, $operation, $query, $variables, \WPGraphQL\Request $request ) {
		$policy = $request->get_operation_cache_policy();

		if ( $policy && $policy->is_shared_cacheable() ) {
			// Safe to store for other visitors, keyed with $policy->get_key_parts().
		}
	},
	10,
	7
);
```

`Request::get_cache_policy()` returns the policy for the whole HTTP response, which merges every operation's.

## The headers WPGraphQL sends

| Policy | `Cache-Control` |
| --- | --- |
| Nothing restricted it | None from WPGraphQL |
| `no-store` | `no-store`, plus `private` if it's private |
| `private` | `private`, plus `max-age` if a lifetime was set |
| Lifetimes | `max-age=…`, plus `s-maxage=…` when the shared lifetime differs |

For an authenticated viewer, WPGraphQL sends WordPress's own no-cache headers, which are stricter than anything else the policy could send. If `graphql_send_nocache_headers` returns `false`, it sends the policy's `no-store, private` instead. Every response also includes `Vary: X-GraphQL-Preview`, followed by any headers the policy varies on.

The `graphql_response_headers_to_send` filter still runs last and can send whatever it likes. When `GRAPHQL_DEBUG` is on and it sends something weaker than the policy called for, the response's `extensions.debug` includes a `CACHE_POLICY_WEAKENED` entry naming the policy's reasons.

## Debugging

With `GRAPHQL_DEBUG` on, a response that a shared cache may not store explains why in its `extensions`:

```json
{
  "extensions": {
    "cachePolicy": {
      "storable": false,
      "sharedCacheable": false,
      "reasons": [
        "no-store: authenticated viewer",
        "private: authenticated viewer"
      ]
    }
  }
}
```
