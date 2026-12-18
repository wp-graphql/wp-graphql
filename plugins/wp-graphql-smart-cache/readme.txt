=== WPGraphQL Smart Cache ===
Contributors: jasonbahl, markkelnar
Tags: WPGraphQL, Cache, API, Persisted Queries, Performance
Requires at least: 5.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.6.1
Requires WPGraphQL: 2.0.0
WPGraphQL Tested Up To: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WPGraphQL Smart Cache is a WordPress plugin that provides fast, accurate API responses by intelligently caching and invalidating WPGraphQL queries.

=== Description ===

Do you want your API data _fast_ or _accurate_? With WPGraphQL Smart Cache, you can have both.

WPGraphQL Smart Cache is a free, open-source WordPress plugin that provides support for caching and cache invalidation of WPGraphQL Queries.

To get the most out of this plugin, we recommend using GET requests with Network Caching, which requires your WordPress install to be on a [supported host](https://github.com/wp-graphql/wp-graphql/blob/main/plugins/wp-graphql-smart-cache/docs/network-cache.md#supported-hosts).

> **Note:** WPGraphQL Smart Cache is now part of the [WPGraphQL monorepo](https://github.com/wp-graphql/wp-graphql). All releases, issues, and discussions are managed in the main repository.

*BREAKING CHANGES:* We may make breaking changes in the future to improve functionality and experience. If we do, we will use semver to do so. Pay attention to release notes and upgrade notices before updating.

== Video Overview ==

<a href="https://youtu.be/t_y6q02q7K4" target="_blank"><img src="https://github.com/wp-graphql/wp-graphql/raw/main/plugins/wp-graphql-smart-cache/docs/images/banner-wp-graphql-smart-cache-v1.jpg" width="640px" /></a>

== Docs ==

- [Overview](https://github.com/wp-graphql/wp-graphql/tree/main/plugins/wp-graphql-smart-cache#overview)
- [Quick Start](https://github.com/wp-graphql/wp-graphql/tree/main/plugins/wp-graphql-smart-cache#-quick-start)
- Features
  - [Network Cache](https://github.com/wp-graphql/wp-graphql/blob/main/plugins/wp-graphql-smart-cache/docs/network-cache.md)
  - [Object Cache](https://github.com/wp-graphql/wp-graphql/blob/main/plugins/wp-graphql-smart-cache/docs/object-cache.md)
  - [Persisted Queries](https://github.com/wp-graphql/wp-graphql/blob/main/plugins/wp-graphql-smart-cache/docs/persisted-queries.md)
  - [Cache Invalidation](https://github.com/wp-graphql/wp-graphql/blob/main/plugins/wp-graphql-smart-cache/docs/cache-invalidation.md)
- [Extending / Customizing Functionality](https://github.com/wp-graphql/wp-graphql/blob/main/plugins/wp-graphql-smart-cache/docs/extending.md)
- [FAQ and Troubleshooting](https://github.com/wp-graphql/wp-graphql/tree/main/plugins/wp-graphql-smart-cache#faq--troubleshooting)
- [Known Issues](https://github.com/wp-graphql/wp-graphql/tree/main/plugins/wp-graphql-smart-cache#known-issues)
- [Providing Feedback](https://github.com/wp-graphql/wp-graphql/tree/main/plugins/wp-graphql-smart-cache#providing-feedback)

= Upgrading =

It is recommended that anytime you want to update WPGraphQL Smart Cache that you get familiar with what's changed in the release.

WPGraphQL Smart Cache publishes [release notes on GitHub](https://github.com/wp-graphql/wp-graphql/releases). Look for releases tagged with `wp-graphql-smart-cache/v*`.

WPGraphQL Smart Cache will follow Semver versioning.

The summary of Semver versioning is as follows:

- *MAJOR* version when you make incompatible API changes,
- *MINOR* version when you add functionality in a backwards compatible manner, and
- *PATCH* version when you make backwards compatible bug fixes.

You can read more about the details of Semver at [semver.org](https://semver.org)

== Privacy Policy ==

WPGraphQL Smart Cache uses [Appsero](https://appsero.com) SDK to collect some telemetry data upon user's confirmation. This helps us to troubleshoot problems faster & make product improvements.

Appsero SDK **does not gather any data by default.** The SDK only starts gathering basic telemetry data **when a user allows it via the admin notice**. We collect the data to ensure a great user experience for all our users.

Integrating Appsero SDK **DOES NOT IMMEDIATELY** start gathering data, **without confirmation from users in any case.**

When you opt in, each telemetry request is sent to Appsero and a duplicate is sent in a non-blocking request to WPGraphQL-operated infrastructure at https://telemetry.wpgraphql.com (the same categories of data as described for Appsero below, except this site's admin email address and an administrator's name, which the copy leaves out). If you deactivate the plugin from the Plugins screen while opted in, a feedback form may ask why; submitting it sends that reason with the same categories of site details as a regular check-in. If you have not opted in, deactivation skips the form and sends nothing.

Learn more about how [Appsero collects and uses this data](https://appsero.com/privacy-policy/).

== Screenshots ==

1. The Smart Cache panel in the WPGraphQL IDE — see cache HIT/MISS, the session hit rate, TTL, the cache key, and the purge-map tags emitted for a response.
2. Cache settings — configure the network-cache max-age, the object cache, purge-event logging, and on-demand purging.

== Upgrade Notice ==

= 2.3.3 =

**Security Fixes**

Two fixes, both of which change behavior that some sites may be relying on.

**Saved query allow and deny rules now apply to authenticated requests.** The "Allow only specific queries" and "Deny some specific queries" modes were previously enforced only for logged out callers, so an authenticated client could run queries the allow list was meant to block, including documents marked Deny. The rules now apply to every request, with one exemption: users who can `manage_options` can still run ad-hoc queries, which is what keeps the IDE working for administrators.

If your application relies on authenticated clients running queries outside the allow list, either add those documents to the allow list, or exempt a capability your clients hold:

`add_filter( 'graphql_smart_cache_grant_exempt_capability', function () { return 'edit_posts'; } );`

If you have granted IDE access to non-administrators, note that WPGraphQL IDE gates on `manage_graphql_ide` rather than `manage_options`, so those users are now subject to the allow list as well. Filter the capability to the one your IDE access uses.

**Automatically saved query documents are now limited.** Automatic Persisted Queries saved a document for every distinct query with nothing bounding the total, and garbage collection is off by default and prunes by age rather than by count, so the posts table could grow without end. A limit now applies, 5000 by default, and the oldest automatically saved documents are removed as new ones arrive. Removing one is safe, because a client that sends an ID the server no longer knows re-sends the full query, which is part of the protocol. Documents you have granted, denied, or placed in a Group are never removed. A new setting also controls who may save documents automatically, and it defaults to anyone, so nothing changes unless you narrow it.

= 2.3.2 =

**Security Fix**
This release closes an issue where a request carrying both a query and a queryId could store the query as a GraphQL Document and claim the queryId as an alias name without authorization. The automatic persisted query flow now only accepts a queryId that is the SHA-256 hash of the query it accompanies, and documents are validated before they are stored.

After updating, open "GraphQL > Settings > Saved Queries". A new panel shows how many automatically registered documents exist and how many carry an alias name that was not derived from the document hash, with a button to delete the automatically registered ones. Deleting them is safe: clients that still use one re-send the full query on their next request. Documents you have granted, denied, or grouped are kept. The same audit is available as `wp graphql smart-cache documents audit` and `wp graphql smart-cache documents purge`.

= 2.0.1 =

This release fixes an issue where authenticated user data (such as draft posts) could be incorrectly cached and served to public users when using the Object Cache feature. Users with Object Cache enabled should update immediately.

= 2.0.0 =

This release includes breaking changes to be compatible with WPGraphQL 2.0.0. When upgrading WPGraphQL to v2.0.0, you must also upgrade WPGraphQL Smart Cache to v2.0.0. WPGraphQL Smart Cache v2.0.0 is not compatible with WPGraphQL v1.x.x.

= 1.3.0 =

This fixes a regression to WPGraphQL v1.20.0 where the Query Analyzer became optional and defaulted to "off". WPGraphQL Smart Cache force-enables the Query Analyzer to support Cache tagging and tag-based cache invalidation.

= 1.2.0 =

**Code Removal**
This release removes some code specific to WP Engine that's been moved to WP Engine's MU Plugins.

Updating to WPGraphQL Smart Cache v1.2.0 or newer should be done at the same time as updating to [WPGraphQL v1.16.0](https://github.com/wp-graphql/wp-graphql/releases)
otherwise some caches might not evict properly in response to data changes.

**Garbage Collection of GraphQL Document**
When using "Automated Persisted Queries", documents are stored in the "GraphQL Document" post type and as client queries change over time an excess of persisted queries can be stored.

Garbage collection allows for documents to be purged after a certain amount of time.

You can enable "Garbage Collection" under "GraphQL > Settings > Saved Queries" and checking the option to "Delete Old Queries".

When enabling this feature, documents that are not associated with a "Group" will be purged after xx amount of days according to the settings.

Before enabling this setting, we recommend going through your saved GraphQL Documents and assigning a "group" to any that you want to skip garbage collection.

Groups are like bookmarks or collections for your GraphQL Documents. You can use them for whatever reason you like, but if a document is grouped, it will not be automatically garbage collected.

= 0.2.0 =

This release removes a lot of code that has since been released as part of WPGraphQL core.

In order to use v0.2.0+ of WPGraphQL Smart Cache, you will need WPGraphQL v1.12.0 or newer.

== Changelog ==

= 2.6.1 =

**Bug Fixes**

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.26.2 to 2.28.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4744](https://github.com/wp-graphql/wp-graphql/issues/4744))
* **deps-dev:** bump axepress/wp-graphql-stubs from 2.28.0 to 2.29.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4766](https://github.com/wp-graphql/wp-graphql/issues/4766))
* **deps-dev:** bump axepress/wp-graphql-stubs from 2.29.0 to 2.30.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4810](https://github.com/wp-graphql/wp-graphql/issues/4810))
* purge Smart Cache responses for post types registered as an interface or union ([#4805](https://github.com/wp-graphql/wp-graphql/issues/4805))
* return an error when a mutation gets an ID for a different kind of object ([#4793](https://github.com/wp-graphql/wp-graphql/issues/4793))
* **smart-cache:** show persisted query save failures in the response's debug output ([#4742](https://github.com/wp-graphql/wp-graphql/issues/4742))
* support WordPress 7.2 in the test matrix and Tested up to headers ([#4830](https://github.com/wp-graphql/wp-graphql/issues/4830))

= 2.6.0 =

**New Features**

* **smart-cache:** add a setting for automatically saved queries with literal argument values ([#4723](https://github.com/wp-graphql/wp-graphql/issues/4723))

= 2.5.0 =

**New Features**

* leave the admin email and an administrator's name out of the usage data copy sent to telemetry.wpgraphql.com ([#4707](https://github.com/wp-graphql/wp-graphql/issues/4707))

**Bug Fixes**

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.25.0 to 2.26.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4683](https://github.com/wp-graphql/wp-graphql/issues/4683))
* **deps-dev:** bump axepress/wp-graphql-stubs from 2.26.0 to 2.26.2 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4719](https://github.com/wp-graphql/wp-graphql/issues/4719))
* translate the Extensions page descriptions and Smart Cache setting labels ([#4730](https://github.com/wp-graphql/wp-graphql/issues/4730))

= 2.4.1 =

**Bug Fixes**

* only show deactivation feedback when usage tracking is opted in ([#4655](https://github.com/wp-graphql/wp-graphql/issues/4655))

= 2.4.0 =

**New Features**

* **smart-cache:** pass structured context to graphql_purge listeners ([#4622](https://github.com/wp-graphql/wp-graphql/issues/4622))

**Bug Fixes**

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.23.1 to 2.24.2 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4588](https://github.com/wp-graphql/wp-graphql/issues/4588))
* **deps-dev:** bump axepress/wp-graphql-stubs from 2.24.2 to 2.25.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4628](https://github.com/wp-graphql/wp-graphql/issues/4628))
* **deps-dev:** bump symfony/yaml from 5.4.53 to 5.4.54 in /plugins/wp-graphql-smart-cache ([#4598](https://github.com/wp-graphql/wp-graphql/issues/4598))
* **smart-cache:** stop purging a user's cached data on every login and logout ([#4671](https://github.com/wp-graphql/wp-graphql/issues/4671))

= 2.3.4 =

**Bug Fixes**

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.22.2 to 2.23.1 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group across 1 directory ([#4348](https://github.com/wp-graphql/wp-graphql/issues/4348))
* **deps:** bump appsero/client from 2.0.6 to 2.0.7 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-patch group ([#4495](https://github.com/wp-graphql/wp-graphql/issues/4495))
* **smart-cache:** don't store response extensions in the object cache ([#4501](https://github.com/wp-graphql/wp-graphql/issues/4501))
* **smart-cache:** withhold saved-document settings from restricted views ([#4479](https://github.com/wp-graphql/wp-graphql/issues/4479))

= 2.3.3 =

**Bug Fixes**

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.20.0 to 2.22.2 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4322](https://github.com/wp-graphql/wp-graphql/issues/4322))
* **smart-cache:** allow filtering the GraphQL query cache key ([#4389](https://github.com/wp-graphql/wp-graphql/issues/4389))
* **smart-cache:** apply persisted query grants to authenticated users ([GHSA-vcpc-35rg-68xw](https://github.com/wp-graphql/wp-graphql/security/advisories/GHSA-vcpc-35rg-68xw))
* **smart-cache:** bound automatically registered query documents ([GHSA-5p5r-f66g-r4vp](https://github.com/wp-graphql/wp-graphql/security/advisories/GHSA-5p5r-f66g-r4vp))
* **smart-cache:** identify saved documents by the query they hold, not their slug ([#4374](https://github.com/wp-graphql/wp-graphql/issues/4374))
* **smart-cache:** never advertise an error response as cacheable ([#4390](https://github.com/wp-graphql/wp-graphql/issues/4390))

= 2.3.2 =

**Bug Fixes**

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.18.0 to 2.19.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4197](https://github.com/wp-graphql/wp-graphql/issues/4197))
* **deps-dev:** bump axepress/wp-graphql-stubs from 2.19.0 to 2.20.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4241](https://github.com/wp-graphql/wp-graphql/issues/4241))
* **smart-cache:** allow a max-age of 0 on saved documents ([#4319](https://github.com/wp-graphql/wp-graphql/issues/4319))
* **smart-cache:** prevent a fatal error on option updates when WPGraphQL core is older than 2.18.0 ([#4333](https://github.com/wp-graphql/wp-graphql/issues/4333))
* **smart-cache:** require persisted query ids to match the query hash and add an audit of stored documents (GHSA-r844-6gqh-59qj) ([#4332](https://github.com/wp-graphql/wp-graphql/issues/4332))

= 2.3.1 =

**Bug Fixes**

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.6.0 to 2.18.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group across 1 directory ([#4134](https://github.com/wp-graphql/wp-graphql/issues/4134))
* **deps-dev:** bump guzzlehttp/guzzle from 7.15.1 to 7.15.3 in /plugins/wp-graphql-smart-cache ([#4176](https://github.com/wp-graphql/wp-graphql/issues/4176))
* **deps-dev:** bump squizlabs/php_codesniffer from 3.13.5 to 3.13.6 in /plugins/wp-graphql-smart-cache ([#4178](https://github.com/wp-graphql/wp-graphql/issues/4178))
* **wp-graphql-smart-cache:** save admin-authored documents with the content-hash slug ([#4017](https://github.com/wp-graphql/wp-graphql/issues/4017))

= 2.3.0 =

**New Features**

* **settings:** support per-entry config in the normalized settings map ([#4049](https://github.com/wp-graphql/wp-graphql/issues/4049))
* **smart-cache:** invalidate settings-group caches on option updates ([#4095](https://github.com/wp-graphql/wp-graphql/issues/4095))

**Bug Fixes**

* **deps-dev:** bump guzzlehttp/guzzle from 7.12.1 to 7.15.1 in /plugins/wp-graphql-smart-cache ([#4100](https://github.com/wp-graphql/wp-graphql/issues/4100))

= 2.2.2 =

**Bug Fixes**

* **deps-dev:** bump guzzlehttp/guzzle from 7.10.0 to 7.12.1 in /plugins/wp-graphql-smart-cache ([#3985](https://github.com/wp-graphql/wp-graphql/issues/3985))
* **deps-dev:** bump guzzlehttp/psr7 from 2.11.0 to 2.12.1 in /plugins/wp-graphql-smart-cache ([#3987](https://github.com/wp-graphql/wp-graphql/issues/3987))
* **deps-dev:** bump guzzlehttp/psr7 from 2.8.0 to 2.11.0 in /plugins/wp-graphql-smart-cache ([#3927](https://github.com/wp-graphql/wp-graphql/issues/3927))
* support WordPress 7.0 in the integration test matrix ([#3960](https://github.com/wp-graphql/wp-graphql/issues/3960))

= 2.2.1 =

**Bug Fixes**

* **deps-dev:** bump symfony/dom-crawler from 5.4.48 to 5.4.52 in /plugins/wp-graphql-smart-cache ([#3856](https://github.com/wp-graphql/wp-graphql/issues/3856))
* **deps-dev:** bump symfony/yaml from 5.4.45 to 5.4.53 in /plugins/wp-graphql-smart-cache ([#3860](https://github.com/wp-graphql/wp-graphql/issues/3860))
* guard null content when regenerating document hash on updateGraphqlDocument ([#3879](https://github.com/wp-graphql/wp-graphql/issues/3879))

= 2.2.0 =

**New Features**

* support on-demand revalidation via graphql_purge ([#3810](https://github.com/wp-graphql/wp-graphql/issues/3810))

= 2.1.0 =

**New Features**

* import WPGraphQL IDE into monorepo ([#3542](https://github.com/wp-graphql/wp-graphql/issues/3542))
* **telemetry:** mirror Appsero insights to telemetry.wpgraphql.com ([#3785](https://github.com/wp-graphql/wp-graphql/issues/3785))

**Bug Fixes**

* resolve post by percent-encoded slug/URI when post_name is stored encoded ([#3582](https://github.com/wp-graphql/wp-graphql/issues/3582)) ([#3611](https://github.com/wp-graphql/wp-graphql/issues/3611))

= 2.0.1 =

**Bugfixes**

- [#306](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/306): fix: prevent authenticated request data from being cached and served to public users. This fixes an issue where the object cache could incorrectly cache responses from authenticated users (containing draft posts, private content, etc.) due to WPGraphQL core calling `wp_set_current_user(0)` mid-request. The fix uses `AppContext->viewer` for reliable authentication state detection instead of `is_user_logged_in()`.

**Chores**

- ci: update deprecated GitHub Actions to v4
- ci: fix Gherkin test compatibility by pinning behat/gherkin < 4.9

= 2.0.0 =

**Breaking Changes**

- This release includes breaking changes to be compatible with WPGraphQL 2.0.0. When upgrading WPGraphQL to v2.0.0, you must also upgrade WPGraphQL Smart Cache to v2.0.0. WPGraphQL Smart Cache v2.0.0 is not compatible with WPGraphQL v1.x.x.

**Chores / Bugfixes**

= 1.3.3 =

**Chores / Bugfixes**

- [#294](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/294): fix: queryid not returning X-GraphQL-Keys headers
- [#292](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/292): chore: update test workflow to use docker compose instead of docker-compose
- [#291](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/291): fix: restore whitespace rules for PHPCBF
- [#286](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/286): chore: update .wordpress-org assets
- [#284](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/284): chore: Note that hosts might set a limit on caching

= 1.3.2 =

**Chores / Bugfixes**

- [#278](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/278): ci: Update tests to run against WordPress 6.5

= 1.3.1 =

**Chores / Bugfixes**

- [#273](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/273): fix: improve clarity on Cache settings page
- [#272](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/272): fix: invalidate caches for menu items

= 1.3.0 =

**New Features**

- [#270](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/270): feat: force enable query analyzer. This fixes a regression to WPGraphQL v1.20.0 where the Query Analyzer became optional and defaulted to "off". WPGraphQL Smart Cache force-enables the Query Analyzer to support Cache tagging and tag-based cache invalidation.

= 1.2.1 =

**Chores / Bugfixes**

- [#266](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/266): ci: update tests to run against WordPres 6.4
- [#266](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/266): fix: ensure store_content() is passed a string to adhere to phpstan standards
- [#262](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/262): fix: remove invalid namespaces from autoloading. Thanks @szepeviktor!
- [#251](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/251): ci: add WP 6.3 to test matrix
- [#258](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/258): ci: add build-plugin command to set up no-dev

= 1.2.0 =

**New Features**

- [#227](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/227): feat: add garbage collection for graphql_documents (see upgrade notice)

**Chores / Bugfixes**

- [#244](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/244): fix: handle errors when editing graphql documents in the admin
- [#253](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/244): ci: add varnish docker image. Update docs.
- [#247](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/247): fix: remove wpengine specific code (see upgrade notice).
- [#257](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/247):257: ci: use .distignore when building plugin for github release

= 1.1.4 =

**Chores / Bugfixes**

- [#237](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/237) fix: when creating a new query, do not show "something is wrong with form data" error
- [#242](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/242) ci: increase phpstan to level 7
- [#241](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/241) ci: increase phpstan to level 5,6
- [#240](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/240) ci: increase phpstan to level 3,4
- [#239](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/239) ci: increase phpstan to level 2
- [#236](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/236) ci: add phpstan workflow to check code quality
- [#234](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/234) fix: do not cache mutations to object cache results
- [#235](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/235) ci: tests failing after wpgraphql v1.14.5 release

= 1.1.3 =

**Chores / Bugfixes**

- [#230](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/230) fix: disable cache maps when "Use Object Cache" is disabled

= 1.1.2 =

**Chores / Bugfixes**

- [#226](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/226) fix: add missing events to purge calls. Remove call to purge list of terms when term relationship has changed.

= 1.1.1 =

**Chores / Bugfixes**

- [#221](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/221) fix: updating menus not assigned to locations doesn't purge menus, even if their model is public

= 1.1.0 =

**New Features**

- [#215](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/215) feat: graphql_purge_logs

**Chores / Bugfixes**

- [#214](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/214) fix: over-purging tags

= 1.0.4 =

- [#210](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/210) fix: post_exists being called even though the `post_exists` function doesn't exist in this context. Check instanceof WP_Post instead.

= 1.0.3 =

- [#207](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/207) fix: ignore updates to "apple_news_update" meta key. Add `graphql_cache_ignored_meta_keys` filter for modifying the list of ignored meta keys.
- [#205](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/205) fix: ErrorException Warning: Attempt to read property "post_type" on null. Thanks @izzygld!

= 1.0.2 =

**Chores / Bugfixes**

- [#202](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/202) fix: ErrorException Warning: Attempt to read property "post_type" on null. Thanks @izzygld!

= 1.0.1 =

**Chores / Bugfixes**

- Add workflow to update plugin assets/readme when those files are changed
- update links to docs. Thanks @rodrigo-arias!
- set internal taxonomies to public => false, add tests.
- fix bug with the "purge cache" button in the settings page not properly purging all caches for WPEngine users

= 1.0 =

- Version change. no functional changes.

= 0.3.9 =

- fix: vendor directory not properly deploying to WordPress.org.

= 0.3.8 =

- fix: rename constant that didn't get updated in 0.3.4. Thanks @colis!

= 0.3.7 =

- chore: update readme.txt file which is displayed on WordPress.org

= 0.3.6 =

- fix: correct slug in deploy workflow

= 0.3.5 =

- ([#189](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/189)): chore: add workflow to deploy to the WordPress.org repo

= 0.3.4 =

- ([#188](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/188)): fix: update constant name for min required version of WPGraphQL. Conflict with constant name defined in WPGraphQL for ACF.

= 0.3.3 =

- ([#184](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/184)): fix: update min required version of WPGraphQL. This plugin relies on features introduced in v1.12.0 of WPGraphQL.

= 0.3.2 =

**New Features**

- ([#178](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/178)): feat: add new "graphql_cache_is_object_cache_enabled" filter

**Chores/Bugfixes**

- ([#179](https://github.com/wp-graphql/wp-graphql-smart-cache/pull/179)): fix: prevent error when users install the plugin with Composer

= 0.3.1 =

- chore: update readme.txt with tags, updated "tested up to" version
- chore: update testing matrix to run tests on more versions of WordPress and PHP
- chore: update docs
- chore: add icons and banner for WordPress.org

= 0.3.0 =

- feat: a LOT of updates to the documentation
- feat: add opt-in telemetry via Appsero.

= 0.2.3 =

- fix: fixes a bug where X-GraphQL-Keys weren't being returned properly when querying a persisted query by queryId

= 0.2.2 =

- fix bug with patch. Missing namespace

= 0.2.1 =

- add temporary patch for wp-engine users. Will be removed when the wp engine mu plugin is updated.

= 0.2.0

- chore: remove unreferenced .zip build artifact
- feat: remove a lot of logic from Collection.php that analyzes queries to generate cache keys and response headers, as this has been moved to core WPGraphQL
- feat: reference core WPGraphQL functions for storing cache maps for object caching
- chore: remove unused "use" statements in Invalidation.php
- feat: introduce new "graphql_purge" action, which can be hooked into by caching clients to purge caches by key
- chore: remove $collection->node_key() method and references to it.
- feat: add "purge("skipped:$type_name)" event when purge_nodes is called
- chore: remove model class prefixes from purge_nodes() calls
- chore: rename const WPGRAPHQL_LABS_PLUGIN_DIR to WPGRAPHQL_SMART_CACHE_PLUGIN_DIR
- chore: update tests to remove "node:" prefix from expected keys
- chore: update tests to use self::factory() instead of $this->tester->factory()
- chore: update Plugin docblock
- feat: add logic to ensure minimum version of WPGraphQL is active before executing functionality needed by it
- chore: remove filters that add model definitions to Types as that's been moved to WPGraphQL core

= 0.1.2 =

- Updates to support batch queries
- move save urls out of this plugin into the wpengine cache plugin
- updates to tests

= 0.1.1 =

- Initial release to beta users
