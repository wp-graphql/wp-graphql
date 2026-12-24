# Changelog

## Unreleased

> **Breaking changes (5.0.0 prep)** — surfaced here ahead of release because the
> commits landed in mixed `feat(ide)!:` and `test(ide):` shapes during the rebuild.
> release-please will regenerate this section from commit history on the next
> release; until then this is the source of truth.

### Breaking changes

- **Document storage:** the IDE no longer owns a "saved query" primitive of
  its own. The 4.x `graphql_ide_query` post type, the `graphql_ide_collection`
  taxonomy, and the three Document Settings taxonomies
  (`graphql_ide_query_alias`, `graphql_ide_query_maxage`,
  `graphql_ide_query_grant`) are all removed. They duplicated WPGraphQL
  Smart Cache's existing `graphql_document` post type + `graphql_query_alias`
  / `graphql_document_grant` / `graphql_document_http_maxage` /
  `graphql_document_group` taxonomies, which are the canonical owners of the
  GraphQL-document primitive in this ecosystem.

  5.0 IDE now treats saved-document support as **progressive enhancement**:
  the IDE works standalone with local-only unsaved tabs (same model as
  GraphiQL), and lights up the full Saved Queries / Collections / Document
  Settings surface when Smart Cache is also active. No migration is provided
  for existing 4.x installs that have stored queries under `graphql_ide_query`;
  that data was developer-preview only and is considered lost on upgrade.
- **Schema:** the `IdeQuery` / `IdeQueries` GraphQL types and the
  `IdeCollection` / `IdeCollections` GraphQL types are removed (consequence
  of the post-type / taxonomy removals above). Consumers query
  `graphqlDocument` and `graphqlDocumentGroup` directly via Smart Cache's
  schema.
- **REST capability:** the share-collection dialog now requires `list_users`
  in addition to `manage_graphql_ide`. IDE users without `list_users` will see
  the Sharing affordance hidden instead of opening onto a permission-denied
  dead end.
- **REST routes removed:** `/wpgraphql-ide/v1/documents/:id/publish` and
  `/wpgraphql-ide/v1/documents/collections/:id` (the publish-with-hash and
  cascade-delete routes) are removed. The publish flow is now a standard
  `POST /wp/v2/graphql_document/:id` with `status=publish`; Smart Cache's
  `save_document_cb` validates, normalizes, and writes the sha256 hash to
  `post_name` server-side. Cascade-collection deletion is performed
  client-side (delete each child document, then delete the term) since the
  caller already has the documents loaded.
- **Publish duplicate-detection dialog removed:** the old publish endpoint
  returned `already_exists: true` with the existing document ID when a
  duplicate normalized query was detected, which drove a "this query is
  already published" choice dialog. With Smart Cache as the owner,
  `wp_unique_post_slug()` resolves collisions by suffixing the slug
  (`<hash>`, `<hash>-2`, …) and the dialog no longer fires. Identical
  queries published from different drafts will coexist as separate
  documents.
- **Capability filter integrity:** the `wpgraphql_ide_capability_required`
  filter is now consulted at every IDE permission check — REST permission
  callbacks, post-type / taxonomy capability maps, post-meta and user-meta
  auth callbacks, the admin submenu cap, the public-endpoint trimming flag,
  user-can checks against other users, and `get_users()` queries.
  Previously the filter was consulted in exactly one place (the admin menu
  render gate) and bypassed everywhere else, so a host filtering the cap
  to a different value would see the admin link but be 403'd at every
  actual operation. Hosts already relying on the filter to gate IDE
  visibility will now find their override is honored end-to-end —
  intended, but a behavior change.
  Two new global-namespace access functions are introduced:
  `wpgraphql_ide_get_capability()` (returns the filtered cap string) and
  `wpgraphql_ide_user_can()` (`current_user_can()` against it). New code
  should call these directly; the existing namespaced
  `\WPGraphQLIDE\user_has_graphql_ide_capability()` is preserved as a
  back-compat wrapper.
- **Extension hooks pruned.** Major-version surface cleanup: hooks with zero
  external consumers (verified by `gh search code`) and no internal
  callers are removed rather than carried forward as speculative extension
  points. The hooks the IDE *does* still expose
  (`wpgraphql_ide_init`, `wpgraphql_ide_enqueue_script`,
  `wpgraphql_ide_capability_required`, `wpgraphql_ide_context`,
  `wpgraphql_ide_localized_data`, `wpgraphql-ide.init`,
  `wpgraphql-ide.rendered`, `wpgraphql-ide.destroyed`, and the
  per-registry `afterRegister*` JS actions) are unchanged.

  **Removed PHP hooks** (0 external consumers, 0 internal callers):
    - `wpgraphql_ide_endpoint_api_params` filter — the public-endpoint
      GET-param allow-list is now a literal in `public-endpoint.php`.
    - `wpgraphql_ide_register_document_settings` action — the built-in
      Document Settings fields registered through it now `add_action('init',
      ..., 11)` directly. The Document Settings surface is migrating into
      WPGraphQL Smart Cache, so extending fields from outside the IDE is
      a Smart-Cache-side concern.

  **Removed JS actions** (10 paired `register*Error` actions, hypervigilant
  failure-notification surface that no consumer could productively hook):
    - `wpgraphql-ide.registerPreferenceError`
    - `wpgraphql-ide.registerToolbarButtonError`
    - `wpgraphql-ide.registerActivityBarPanelError`
    - `wpgraphql-ide.registerResponseExtensionTabError`
    - `wpgraphql-ide.registerEditorBottomTabError`
    - `wpgraphql-ide.registerStatusBarItemError`
    - `wpgraphql-ide.registerResponseViewModeError`
    - `wpgraphql-ide.registerResponseActionError`
    - `wpgraphql-ide.registerEditorActionError`
    - `wpgraphql-ide.registerDocumentTabActionError`

    Registration failures still log to `console.error` — that's the
    actionable signal. The matching `wpgraphql-ide.afterRegister*` success
    actions are unchanged.

  **Legacy `graphiql_*` hooks** (already not fired in 5.0; documented here
  for upgrade clarity since the 4.x docs referenced them):
    - `graphiql_external_fragments` — was an alias for
      `wpgraphql_ide_external_fragments`. Hook the canonical name; behavior
      now smart-merges (see "New Features" below).
    - `enqueue_graphiql_extension` — was an alias for
      `wpgraphql_ide_enqueue_script`. Hook the canonical name.
    - `graphiql_rendered` — was an alias for the `wpgraphql-ide.rendered`
      JS action. Hook the canonical name via `wp.hooks.addAction`.
    - `graphiql_toolbar_before_buttons` / `graphiql_toolbar_after_buttons` —
      no longer fired; the modern way to add toolbar items is
      `registerDocumentEditorToolbarButton()`.

### New Features

- **`wpgraphql_ide_external_fragments` (restored).** The 4.x PHP filter is
  back, with a behavior upgrade: 5.0 parses each outgoing query, finds
  unresolved fragment spreads, and prepends only the matching fragment
  definitions before sending. Transitive references between external
  fragments are resolved, so a fragment that spreads another fragment
  pulls both in. Unreferenced fragments never go over the wire, and a
  fragment defined in the user's query wins over an external definition
  with the same name. This was a real user-requested 4.x capability that
  was inadvertently dropped during the rebuild; it now ships as a
  declarative way to share canonical fragment shapes (`PostFields`,
  `UserFields`, etc.) across every editor session. See
  `docs/actions-and-filters.md`.

### Schema additions

- **`GraphqlDocument.variables`** and **`GraphqlDocument.headers`** —
  new String fields on Smart Cache's `GraphqlDocument` GraphQL type,
  exposing the IDE's per-document execution context. Same fields are
  added as inputs on `CreateGraphqlDocumentInput` and
  `UpdateGraphqlDocumentInput`. Backed by the existing
  `_graphql_ide_variables` / `_graphql_ide_headers` post meta (the
  SmartCacheBridge already registers the keys), so REST and GraphQL
  reads/writes round-trip against the same storage. Lets downstream
  GraphQL consumers (codegen, third-party tooling, the IDE itself)
  read and write execution context without falling back to REST.

### Internal: REST → GraphQL migration for the IDE client

Document and collection CRUD inside the IDE now runs through GraphQL
via `src/api/graphql-client.js` instead of `apiFetch` against the WP
REST API. The migration is internal — consumer-facing return shapes
from `src/api/documents.js` are unchanged. Execution history is
browser-local (`src/api/history-local.js`) and never went through
REST or GraphQL.

The same `_graphql_ide_*` post meta keys still back the storage and
the SmartCacheBridge keeps the REST routes exposed, so third-party
consumers of the REST surface are unaffected.

Stays REST in this release (no GraphQL equivalent, or one that doesn't
fit a single mutation):

- User preferences. `updateUser` doesn't accept arbitrary user meta.
- The aggregated `documentSettings` REST readback field.
- `/wpgraphql-ide/v1/documents/import|export|reorder` and
  `/collections/reorder` — bulk / non-CRUD orchestration.

`gql()` also gained a one-shot nonce-refresh-and-retry on 401/403
responses (mirroring `@wordpress/api-fetch`'s middleware) so long IDE
sessions that outlive the bootstrap nonce don't start silently
failing.

## [5.12.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.11.0...wp-graphql-ide/v5.12.0) (2026-12-24)


### New Features

* **deps:** bump @wordpress/keycodes from 4.57.0 to 5.2.0 ([#4855](https://github.com/wp-graphql/wp-graphql/issues/4855)) ([a5bbd2e](https://github.com/wp-graphql/wp-graphql/commit/a5bbd2e7087ec76bdfd08101feff81b71527aa86))
* **deps:** bump the npm-prod-minor-patch group with 4 updates ([#4853](https://github.com/wp-graphql/wp-graphql/issues/4853)) ([d95042c](https://github.com/wp-graphql/wp-graphql/commit/d95042c44ee0d7ec891b68d2114d627512e54a75))


### Bug Fixes

* **deps-dev:** bump @wordpress/prettier-config from 4.57.0 to 5.2.0 ([#4856](https://github.com/wp-graphql/wp-graphql/issues/4856)) ([e5b470d](https://github.com/wp-graphql/wp-graphql/commit/e5b470d729a4c9bae5a87852340708f5cc36e74e))
* **deps-dev:** bump rimraf from 6.1.4 to 6.1.5 in the npm-dev-minor-patch group ([#4852](https://github.com/wp-graphql/wp-graphql/issues/4852)) ([07fb6db](https://github.com/wp-graphql/wp-graphql/commit/07fb6db1decaf66080722bb5f85244e904ce5e3d))
* **ide:** keep comments when prettifying, and format variables and headers ([#4867](https://github.com/wp-graphql/wp-graphql/issues/4867)) ([ec07d16](https://github.com/wp-graphql/wp-graphql/commit/ec07d166666a1ebaf20e4b8575de11efd9846161))
* **ide:** keep request headers out of browser storage unless enabled ([#4831](https://github.com/wp-graphql/wp-graphql/issues/4831)) ([#4869](https://github.com/wp-graphql/wp-graphql/issues/4869)) ([898008c](https://github.com/wp-graphql/wp-graphql/commit/898008cc37a3d629f885412b8924f18d2ec2386c))
* **ide:** recognize Smart Cache's duplicate query errors when they use curly quotes ([#4858](https://github.com/wp-graphql/wp-graphql/issues/4858)) ([5c4bd6b](https://github.com/wp-graphql/wp-graphql/commit/5c4bd6b81587d02e25ca07a677ee186a7badd8a0))

## [5.11.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.10.0...wp-graphql-ide/v5.11.0) (2026-12-18)


### New Features

* **deps:** bump @wordpress/element from 9.0.0 to 10.1.0 ([#4804](https://github.com/wp-graphql/wp-graphql/issues/4804)) ([72d8380](https://github.com/wp-graphql/wp-graphql/commit/72d8380af12d94d52f910f51da0bfb66e4c51a6d))
* **deps:** bump @wordpress/hooks from 4.57.0 to 5.0.0 ([#4772](https://github.com/wp-graphql/wp-graphql/issues/4772)) ([52c47b5](https://github.com/wp-graphql/wp-graphql/commit/52c47b54bca378a69feb1b871614c28b1e6cdf97))
* **deps:** bump @wordpress/i18n from 6.30.0 to 7.0.0 ([#4771](https://github.com/wp-graphql/wp-graphql/issues/4771)) ([3d6ea55](https://github.com/wp-graphql/wp-graphql/commit/3d6ea556b2c8990b1105615fe693af0e54bade36))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 13 updates ([#4822](https://github.com/wp-graphql/wp-graphql/issues/4822)) ([32c9a33](https://github.com/wp-graphql/wp-graphql/commit/32c9a33120fa0b32abdf25dcc3fc206f90f60628))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 6 updates ([#4750](https://github.com/wp-graphql/wp-graphql/issues/4750)) ([f00a235](https://github.com/wp-graphql/wp-graphql/commit/f00a2354f3e153665e610a88db47212b2ca69706))


### Bug Fixes

* **deps-dev:** bump @wordpress/env from 11.17.0 to 12.0.0 ([#4752](https://github.com/wp-graphql/wp-graphql/issues/4752)) ([4251596](https://github.com/wp-graphql/wp-graphql/commit/4251596745ad7101ccd35c187a5936571c8c1661))
* **deps-dev:** bump the npm dev group, with the @wordpress/env patch regenerated ([#4821](https://github.com/wp-graphql/wp-graphql/issues/4821)) ([42e2b0d](https://github.com/wp-graphql/wp-graphql/commit/42e2b0d3f8961ee3d9111978e1b82f209cf09d23))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 3 updates ([#4826](https://github.com/wp-graphql/wp-graphql/issues/4826)) ([55434a7](https://github.com/wp-graphql/wp-graphql/commit/55434a7e97ff8e0fe336d2add8a3ef84ce9a46d6))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 8 updates ([#4748](https://github.com/wp-graphql/wp-graphql/issues/4748)) ([91c7549](https://github.com/wp-graphql/wp-graphql/commit/91c7549e36fafad5b74213324bbff256ff9d0abf))
* **deps-dev:** bump the npm-dev-minor-patch group with 3 updates ([#4768](https://github.com/wp-graphql/wp-graphql/issues/4768)) ([9b29dee](https://github.com/wp-graphql/wp-graphql/commit/9b29deecd983c54a3bf27ca2b32eaf5be6550adb))
* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group across 1 directory with 2 updates ([#4745](https://github.com/wp-graphql/wp-graphql/issues/4745)) ([18f4dfd](https://github.com/wp-graphql/wp-graphql/commit/18f4dfdf6340471899fd190427adea6ce4c7c42b))
* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group across 1 directory with 5 updates ([#4811](https://github.com/wp-graphql/wp-graphql/issues/4811)) ([8978245](https://github.com/wp-graphql/wp-graphql/commit/897824511427bae334a8d9f8d744ceae4ce125fd))
* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group in /plugins/wp-graphql-ide with 2 updates ([#4765](https://github.com/wp-graphql/wp-graphql/issues/4765)) ([1af38af](https://github.com/wp-graphql/wp-graphql/commit/1af38af2b9a68b6125f3dd28b494d889182f6e94))
* **deps-dev:** upgrade @wordpress/scripts from 27.9.0 to 37.2.0 ([#4778](https://github.com/wp-graphql/wp-graphql/issues/4778)) ([702b63c](https://github.com/wp-graphql/wp-graphql/commit/702b63c7ebb94780b70cfd2bfd5f9f5cd54ad5e0))
* **ide:** require WordPress 6.6 ([#4777](https://github.com/wp-graphql/wp-graphql/issues/4777)) ([566985e](https://github.com/wp-graphql/wp-graphql/commit/566985e47fe3816f0dc2b68c57bd9b4e81bd6bca))
* support WordPress 7.2 in the test matrix and Tested up to headers ([#4830](https://github.com/wp-graphql/wp-graphql/issues/4830)) ([cccaa33](https://github.com/wp-graphql/wp-graphql/commit/cccaa33c0d40c7ca3d74643623b1ca19c842f484))

## [5.10.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.9.0...wp-graphql-ide/v5.10.0) (2026-11-20)


### New Features

* **deps:** bump the npm-prod-minor-patch group across 1 directory with 6 updates ([#4715](https://github.com/wp-graphql/wp-graphql/issues/4715)) ([4e9e782](https://github.com/wp-graphql/wp-graphql/commit/4e9e782020fc644b1bb8c2893b88b339600bf334))
* leave the admin email and an administrator's name out of the usage data copy sent to telemetry.wpgraphql.com ([#4707](https://github.com/wp-graphql/wp-graphql/issues/4707)) ([154dade](https://github.com/wp-graphql/wp-graphql/commit/154dadedcdcdb1998bd00a3cbab353f4f500d944))


### Bug Fixes

* **deps-dev:** bump @wordpress/e2e-test-utils-playwright from 2.1.0 to 3.0.0 ([#4688](https://github.com/wp-graphql/wp-graphql/issues/4688)) ([3a32bfa](https://github.com/wp-graphql/wp-graphql/commit/3a32bfa81e8d448335c7a83b0ffaab85b3e59087))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 8 updates ([#4714](https://github.com/wp-graphql/wp-graphql/issues/4714)) ([de15e14](https://github.com/wp-graphql/wp-graphql/commit/de15e141b5c05737cfd981f19e06b07801e1640e))
* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group in /plugins/wp-graphql-ide with 2 updates ([#4681](https://github.com/wp-graphql/wp-graphql/issues/4681)) ([1a218b7](https://github.com/wp-graphql/wp-graphql/commit/1a218b707f8589b349d074b166c18ab5cf9a2868))
* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group in /plugins/wp-graphql-ide with 2 updates ([#4720](https://github.com/wp-graphql/wp-graphql/issues/4720)) ([6c9ae1e](https://github.com/wp-graphql/wp-graphql/commit/6c9ae1e96dab7b8c10806900dac748813a41c23b))

## [5.9.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.8.1...wp-graphql-ide/v5.9.0) (2026-11-10)


### New Features

* **deps:** bump the npm-prod-minor-patch group across 1 directory with 6 updates ([#4634](https://github.com/wp-graphql/wp-graphql/issues/4634)) ([14341d5](https://github.com/wp-graphql/wp-graphql/commit/14341d50de59d4f5e847cab2a028094cd1b41cfc))


### Bug Fixes

* only show deactivation feedback when usage tracking is opted in ([#4655](https://github.com/wp-graphql/wp-graphql/issues/4655)) ([8baf10b](https://github.com/wp-graphql/wp-graphql/commit/8baf10bce02ad425969814db19d49d233efbbc79))

## [5.8.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.8.0...wp-graphql-ide/v5.8.1) (2026-11-02)


### Bug Fixes

* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group in /plugins/wp-graphql-ide with 2 updates ([#4629](https://github.com/wp-graphql/wp-graphql/issues/4629)) ([e5c89c4](https://github.com/wp-graphql/wp-graphql/commit/e5c89c454eb9f6cfa20e3334d77d1f1564160623))
* **ide:** show an error notice when the schema fails to load ([#4604](https://github.com/wp-graphql/wp-graphql/issues/4604)) ([01b8c3a](https://github.com/wp-graphql/wp-graphql/commit/01b8c3a4e230d9bff22679b620bca0e1f86956d8))

## [5.8.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.7.0...wp-graphql-ide/v5.8.0) (2026-10-30)


### New Features

* **deps:** bump the npm-prod-minor-patch group with 6 updates ([#4592](https://github.com/wp-graphql/wp-graphql/issues/4592)) ([22810df](https://github.com/wp-graphql/wp-graphql/commit/22810dff5e483e594a4170bd31d32c68c820da7f))
* let sites opt out of usage tracking from settings ([#4508](https://github.com/wp-graphql/wp-graphql/issues/4508)) ([0e61787](https://github.com/wp-graphql/wp-graphql/commit/0e61787e1278219ee3794e48e6be25c3635610d0))


### Bug Fixes

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.23.1 to 2.24.2 in /plugins/wp-graphql-ide in the wp-graphql-ide-composer-dev-minor-patch group ([#4589](https://github.com/wp-graphql/wp-graphql/issues/4589)) ([d589e30](https://github.com/wp-graphql/wp-graphql/commit/d589e302fd1eb7a0127c47c96085941aba2cd5e9))
* **deps-dev:** bump symfony/yaml from 5.4.53 to 5.4.54 in /plugins/wp-graphql-ide ([#4597](https://github.com/wp-graphql/wp-graphql/issues/4597)) ([52e0366](https://github.com/wp-graphql/wp-graphql/commit/52e036699ae9055653e99979cfd0cb42e374fd13))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 4 updates ([#4601](https://github.com/wp-graphql/wp-graphql/issues/4601)) ([e877515](https://github.com/wp-graphql/wp-graphql/commit/e877515f918f5b00127e44b8020b43bfebf44b49))
* **deps-dev:** bump the npm-dev-minor-patch group with 8 updates ([#4591](https://github.com/wp-graphql/wp-graphql/issues/4591)) ([bb3c381](https://github.com/wp-graphql/wp-graphql/commit/bb3c3814c87043c18d5f98982310baab6dd46b78))

## [5.7.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.6.0...wp-graphql-ide/v5.7.0) (2026-10-21)


### New Features

* **deps:** bump the npm-prod-minor-patch group across 1 directory with 13 updates ([#4490](https://github.com/wp-graphql/wp-graphql/issues/4490)) ([1e1e053](https://github.com/wp-graphql/wp-graphql/commit/1e1e053ff4812f26382302f2e1216a7bebfcb920))


### Bug Fixes

* **deps-dev:** bump @wordpress/e2e-test-utils-playwright from 1.54.0 to 2.0.0 ([#4498](https://github.com/wp-graphql/wp-graphql/issues/4498)) ([d282737](https://github.com/wp-graphql/wp-graphql/commit/d28273741f88eb0011d4be651e30e427b68fb15b))
* **deps-dev:** bump dotenv from 17.4.2 to 18.0.1 ([#4499](https://github.com/wp-graphql/wp-graphql/issues/4499)) ([8afea87](https://github.com/wp-graphql/wp-graphql/commit/8afea87b4c1f3d557a9eefb63be7662d6f71165a))
* **deps-dev:** bump phpstan/phpstan from 2.2.17 to 2.3.1 in /plugins/wp-graphql-ide in the wp-graphql-ide-composer-dev-minor-patch group ([#4493](https://github.com/wp-graphql/wp-graphql/issues/4493)) ([392dcb3](https://github.com/wp-graphql/wp-graphql/commit/392dcb3db6789d2a693add06994e6334361a5225))
* **deps-dev:** bump the npm-dev-minor-patch group with 3 updates ([#4496](https://github.com/wp-graphql/wp-graphql/issues/4496)) ([e40129a](https://github.com/wp-graphql/wp-graphql/commit/e40129a59b66663fb68ef3eb4073e65131043f89))
* **deps-dev:** bump the npm-dev-minor-patch group, with the @wordpress/env patch regenerated ([#4478](https://github.com/wp-graphql/wp-graphql/issues/4478)) ([077b164](https://github.com/wp-graphql/wp-graphql/commit/077b1640a726546a65d6fced7ac7ab303f272249))
* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group across 1 directory with 2 updates ([#4346](https://github.com/wp-graphql/wp-graphql/issues/4346)) ([8287bda](https://github.com/wp-graphql/wp-graphql/commit/8287bda71d05b1846ce494041493b2f59171387e))
* **deps:** bump appsero/client from 2.0.6 to 2.0.7 in /plugins/wp-graphql-ide in the wp-graphql-ide-composer-patch group across 1 directory ([#4494](https://github.com/wp-graphql/wp-graphql/issues/4494)) ([3600c60](https://github.com/wp-graphql/wp-graphql/commit/3600c600c3b0a350da0516705abc6bdf9a2a6741))
* **ide:** keep public requests working behind HTTP Basic Auth ([#4396](https://github.com/wp-graphql/wp-graphql/issues/4396)) ([07089cc](https://github.com/wp-graphql/wp-graphql/commit/07089ccb89eeb2f77b9394fcd00b81d380673393))
* **ide:** show WPGraphQL admin notices above the IDE instead of over it ([#4340](https://github.com/wp-graphql/wp-graphql/issues/4340)) ([585ad8a](https://github.com/wp-graphql/wp-graphql/commit/585ad8adc1be848e9adce8a015aea8c4abd81917))
* **ide:** use the plugin's text domain in includes/, and analyze includes/ with PHPCS and PHPStan ([#4474](https://github.com/wp-graphql/wp-graphql/issues/4474)) ([34f8a30](https://github.com/wp-graphql/wp-graphql/commit/34f8a3075c8bd18ab50e06af124d6b06a03ef642))
* **smart-cache:** identify saved documents by the query they hold, not their slug ([#4374](https://github.com/wp-graphql/wp-graphql/issues/4374)) ([2e47c4d](https://github.com/wp-graphql/wp-graphql/commit/2e47c4d7dc7c57a39ade8280c6735b290883283b))

## [5.6.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.5.0...wp-graphql-ide/v5.6.0) (2026-09-15)


### New Features

* **deps:** bump @wordpress/components from 37.0.0 to 38.0.0 ([#4260](https://github.com/wp-graphql/wp-graphql/issues/4260)) ([ef0e075](https://github.com/wp-graphql/wp-graphql/commit/ef0e0758d66499bcff5b32efad8a1823e0434f36))
* **deps:** bump @wordpress/components from 38.0.0 to 39.0.0 ([#4330](https://github.com/wp-graphql/wp-graphql/issues/4330)) ([2aaa199](https://github.com/wp-graphql/wp-graphql/commit/2aaa199983b0f488463e2efb300375bedb2da2c2))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 11 updates ([#4294](https://github.com/wp-graphql/wp-graphql/issues/4294)) ([8914700](https://github.com/wp-graphql/wp-graphql/commit/89147006c2414064babe4b3cb6fc516a156b410f))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 4 updates ([#4327](https://github.com/wp-graphql/wp-graphql/issues/4327)) ([8179991](https://github.com/wp-graphql/wp-graphql/commit/81799910e76d6f11b4f7c765bb12842568ecf1d5))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 5 updates ([#4267](https://github.com/wp-graphql/wp-graphql/issues/4267)) ([5a3005b](https://github.com/wp-graphql/wp-graphql/commit/5a3005bb9843bdc8318c0faf78c94b97aea48d10))


### Bug Fixes

* **deps-dev:** bump @testing-library/jest-dom from 6.9.1 to 7.0.0 ([#4250](https://github.com/wp-graphql/wp-graphql/issues/4250)) ([aff9c9d](https://github.com/wp-graphql/wp-graphql/commit/aff9c9db9157419757a636fb2860acd59fde8a47))
* **deps-dev:** bump chalk from 5.6.2 to 6.0.0 ([#4248](https://github.com/wp-graphql/wp-graphql/issues/4248)) ([811fe7c](https://github.com/wp-graphql/wp-graphql/commit/811fe7c68fa17858c1a8e01ad7b94938d3f51fd1))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 11 updates ([#4290](https://github.com/wp-graphql/wp-graphql/issues/4290)) ([d21aca0](https://github.com/wp-graphql/wp-graphql/commit/d21aca07636defbfded795eb3705d6f5355f4eb3))
* **deps-dev:** bump the npm-dev-minor-patch group with 4 updates ([#4326](https://github.com/wp-graphql/wp-graphql/issues/4326)) ([ff11f87](https://github.com/wp-graphql/wp-graphql/commit/ff11f87c90539a915500387fa5027a6276700782))
* **deps-dev:** bump the npm-dev-minor-patch group with 5 updates ([#4257](https://github.com/wp-graphql/wp-graphql/issues/4257)) ([5b27466](https://github.com/wp-graphql/wp-graphql/commit/5b274662c809653e5ec096043b8cd37e184b3102))
* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group in /plugins/wp-graphql-ide with 2 updates ([#4325](https://github.com/wp-graphql/wp-graphql/issues/4325)) ([8a569eb](https://github.com/wp-graphql/wp-graphql/commit/8a569eb55b98b6ffbd2e8e746aa1eaa09d723ea5))
* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group in /plugins/wp-graphql-ide with 3 updates ([#4243](https://github.com/wp-graphql/wp-graphql/issues/4243)) ([705a0a8](https://github.com/wp-graphql/wp-graphql/commit/705a0a893de6485da7ab9e234abfd0f20d473b8c))

## [5.5.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.4.2...wp-graphql-ide/v5.5.0) (2026-08-31)


### New Features

* **deps:** bump @wordpress/components from 34.0.0 to 37.0.0 ([#4204](https://github.com/wp-graphql/wp-graphql/issues/4204)) ([eaba6c0](https://github.com/wp-graphql/wp-graphql/commit/eaba6c075944bf87501c339aaf558275355fbeb9))
* **deps:** bump copy-to-clipboard from 3.3.3 to 4.0.2 ([#4203](https://github.com/wp-graphql/wp-graphql/issues/4203)) ([6c24945](https://github.com/wp-graphql/wp-graphql/commit/6c249457e03e452f62753925e7e6c83f941d1288))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 5 updates ([#4202](https://github.com/wp-graphql/wp-graphql/issues/4202)) ([28d11b4](https://github.com/wp-graphql/wp-graphql/commit/28d11b4374d751c48973f94b9212054f4d4fa96e))
* **deps:** bump the npm-prod-minor-patch group with 7 updates ([#4218](https://github.com/wp-graphql/wp-graphql/issues/4218)) ([8891251](https://github.com/wp-graphql/wp-graphql/commit/88912519181ed89998a69739ea53315f13178f78))


### Bug Fixes

* **deps-dev:** bump @typescript-eslint/eslint-plugin from 6.21.0 to 8.65.0 ([#4220](https://github.com/wp-graphql/wp-graphql/issues/4220)) ([7b2cf6a](https://github.com/wp-graphql/wp-graphql/commit/7b2cf6a3f9f914a4380f1ed4b0b2303f1a5b8238))
* **deps-dev:** bump lint-staged from 16.4.0 to 17.2.0 ([#4221](https://github.com/wp-graphql/wp-graphql/issues/4221)) ([d2633f0](https://github.com/wp-graphql/wp-graphql/commit/d2633f0f9e598e4ff1f300b9ed836f9859531576))
* **deps-dev:** bump sort-package-json from 3.7.1 to 4.0.0 ([#4219](https://github.com/wp-graphql/wp-graphql/issues/4219)) ([4c36a70](https://github.com/wp-graphql/wp-graphql/commit/4c36a70b986e3ffb04befa637075f48674351152))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 12 updates ([#4226](https://github.com/wp-graphql/wp-graphql/issues/4226)) ([cd537dd](https://github.com/wp-graphql/wp-graphql/commit/cd537dda3e696deaf7262cdecc31bae05d929166))
* **deps-dev:** bump the npm-dev-minor-patch group with 5 updates ([#4200](https://github.com/wp-graphql/wp-graphql/issues/4200)) ([47136c8](https://github.com/wp-graphql/wp-graphql/commit/47136c8fd9c510df9948647822ecb9685fe9f4ce))
* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group in /plugins/wp-graphql-ide with 2 updates ([#4196](https://github.com/wp-graphql/wp-graphql/issues/4196)) ([10bbae3](https://github.com/wp-graphql/wp-graphql/commit/10bbae32a3d1f3de4833444f9f96c133109ef974))

## [5.4.2](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.4.1...wp-graphql-ide/v5.4.2) (2026-08-18)


### Bug Fixes

* **deps-dev:** bump @testing-library/react from 15.0.7 to 16.3.2 ([#4187](https://github.com/wp-graphql/wp-graphql/issues/4187)) ([db97d15](https://github.com/wp-graphql/wp-graphql/commit/db97d15d4747a7adc84a12427c2261643825f24b))
* **deps-dev:** bump squizlabs/php_codesniffer from 3.13.5 to 3.13.6 in /plugins/wp-graphql-ide ([#4182](https://github.com/wp-graphql/wp-graphql/issues/4182)) ([bd939ad](https://github.com/wp-graphql/wp-graphql/commit/bd939ad45cc38c48f6f64a0b31a266b71796e4ce))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 8 updates ([#4192](https://github.com/wp-graphql/wp-graphql/issues/4192)) ([5057a35](https://github.com/wp-graphql/wp-graphql/commit/5057a3552275686f9654c471ac36c42670814ef2))
* **wp-graphql-ide:** rank Docs explorer search results by relevance ([#4169](https://github.com/wp-graphql/wp-graphql/issues/4169)) ([0a9aec3](https://github.com/wp-graphql/wp-graphql/commit/0a9aec34a473b4c1dfac6797a775a8cc3a6fd372))

## [5.4.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.4.0...wp-graphql-ide/v5.4.1) (2026-08-05)


### Bug Fixes

* **wp-graphql-ide:** render modals above the drawer in drawer mode ([#4164](https://github.com/wp-graphql/wp-graphql/issues/4164)) ([f137253](https://github.com/wp-graphql/wp-graphql/commit/f137253a7cfe419ea2985ef7e219a538cbaf0884))
* **wp-graphql-ide:** stop author-scoping unrelated connections when Smart Cache is active ([#4166](https://github.com/wp-graphql/wp-graphql/issues/4166)) ([aac1c5d](https://github.com/wp-graphql/wp-graphql/commit/aac1c5df2e08ce56d0003cb7c7cd1584bf1371b9))

## [5.4.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.3.0...wp-graphql-ide/v5.4.0) (2026-08-03)


### New Features

* **deps:** bump the npm-prod-minor-patch group across 1 directory with 8 updates ([#4160](https://github.com/wp-graphql/wp-graphql/issues/4160)) ([ee1f3bb](https://github.com/wp-graphql/wp-graphql/commit/ee1f3bb7028e31b5b70ebd990d7cf7ef265c7ec5))


### Bug Fixes

* **deps-dev:** bump @babel/preset-react from 7.29.7 to 8.0.1 ([#4123](https://github.com/wp-graphql/wp-graphql/issues/4123)) ([67f414c](https://github.com/wp-graphql/wp-graphql/commit/67f414c28b349cbf652e161925d18eec30f92b42))
* **deps-dev:** bump @types/node from 22.19.21 to 26.0.1 ([#4122](https://github.com/wp-graphql/wp-graphql/issues/4122)) ([bad3ad8](https://github.com/wp-graphql/wp-graphql/commit/bad3ad82e951d1ae71664b66b41b796183a48fb7))
* **deps-dev:** bump concurrently from 9.2.1 to 10.0.3 ([#4124](https://github.com/wp-graphql/wp-graphql/issues/4124)) ([decc099](https://github.com/wp-graphql/wp-graphql/commit/decc099adab31599cf8b7dbf3c2c456cf612ca84))
* **deps-dev:** bump eslint-plugin-jest from 27.9.0 to 28.14.0 ([#4141](https://github.com/wp-graphql/wp-graphql/issues/4141)) ([ee572ac](https://github.com/wp-graphql/wp-graphql/commit/ee572ac4a553aa5c6920344a8e635e202c9ff027))
* **deps-dev:** bump guzzlehttp/guzzle from 7.15.1 to 7.15.2 in /plugins/wp-graphql-ide ([#4157](https://github.com/wp-graphql/wp-graphql/issues/4157)) ([758ec30](https://github.com/wp-graphql/wp-graphql/commit/758ec30c44371d74373d91330580a4baa698c0fe))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 11 updates ([#4129](https://github.com/wp-graphql/wp-graphql/issues/4129)) ([53a5f67](https://github.com/wp-graphql/wp-graphql/commit/53a5f6717fd7b0c7db9f0719ed070756700d6882))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 7 updates ([#4154](https://github.com/wp-graphql/wp-graphql/issues/4154)) ([c2f8349](https://github.com/wp-graphql/wp-graphql/commit/c2f83492da50f100f88d2f9ae57d48f2026773fa))
* **deps-dev:** bump the npm-dev-minor-patch group with 7 updates ([#4120](https://github.com/wp-graphql/wp-graphql/issues/4120)) ([c967308](https://github.com/wp-graphql/wp-graphql/commit/c967308e6ad01339a2f96a49fdde70a37f553339))
* **deps-dev:** bump the wp-graphql-ide-composer-dev-minor-patch group across 1 directory with 3 updates ([#4135](https://github.com/wp-graphql/wp-graphql/issues/4135)) ([0492dd8](https://github.com/wp-graphql/wp-graphql/commit/0492dd82ab5b5abc39ab879ceca39926ddec94d6))

## [5.3.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.2.0...wp-graphql-ide/v5.3.0) (2026-07-23)


### New Features

* **deps:** bump the npm-prod-minor-patch group with 4 updates ([#4091](https://github.com/wp-graphql/wp-graphql/issues/4091)) ([5c9726b](https://github.com/wp-graphql/wp-graphql/commit/5c9726b3290e7fa74be089a5281eaa5620b9cad5))


### Bug Fixes

* **deps-dev:** bump guzzlehttp/guzzle from 7.12.1 to 7.15.1 in /plugins/wp-graphql-ide ([#4102](https://github.com/wp-graphql/wp-graphql/issues/4102)) ([01d37a6](https://github.com/wp-graphql/wp-graphql/commit/01d37a66f645cd3b27026f04cb6e13fd00d5916a))
* **deps-dev:** bump the npm-dev-minor-patch group with 2 updates ([#4089](https://github.com/wp-graphql/wp-graphql/issues/4089)) ([f5de472](https://github.com/wp-graphql/wp-graphql/commit/f5de472226abd9d9fbf3f89ea51e01e5f9c83961))
* show interface relationships in Docs explorer with collapsible, sticky sections ([#4107](https://github.com/wp-graphql/wp-graphql/issues/4107)) ([bae751b](https://github.com/wp-graphql/wp-graphql/commit/bae751b6e8c86f93594178a2bfce1a75fb7397b4))

## [5.2.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.1.0...wp-graphql-ide/v5.2.0) (2026-07-16)


### New Features

* **deps:** bump @codemirror/view from 6.43.5 to 6.43.6 in the npm-prod-minor-patch group ([#4065](https://github.com/wp-graphql/wp-graphql/issues/4065)) ([7d6f59a](https://github.com/wp-graphql/wp-graphql/commit/7d6f59a0c56966a3656b79e5b0e64b21624453b3))
* **deps:** bump @wordpress/i18n from 4.58.0 to 6.21.0 ([#4038](https://github.com/wp-graphql/wp-graphql/issues/4038)) ([ebb1435](https://github.com/wp-graphql/wp-graphql/commit/ebb143551d9b54dec7f8cb7ee585f99bfc446231))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 10 updates ([#4055](https://github.com/wp-graphql/wp-graphql/issues/4055)) ([3f5c40a](https://github.com/wp-graphql/wp-graphql/commit/3f5c40ae3f02962f7a31c87b3a8126da53176c2c))
* **deps:** bump vaul from 0.9.9 to 1.1.2 ([#4040](https://github.com/wp-graphql/wp-graphql/issues/4040)) ([3c3fe3c](https://github.com/wp-graphql/wp-graphql/commit/3c3fe3cd8cca9f5bcbf28fa5119e7afdb6c4b342))
* **settings:** support per-entry config in the normalized settings map ([#4049](https://github.com/wp-graphql/wp-graphql/issues/4049)) ([b78d6dc](https://github.com/wp-graphql/wp-graphql/commit/b78d6dcc1c223daa73fea36528ef028ee8427fae))


### Bug Fixes

* **deps-dev:** bump @typescript-eslint/parser from 6.21.0 to 8.61.0 ([#4056](https://github.com/wp-graphql/wp-graphql/issues/4056)) ([bde1f92](https://github.com/wp-graphql/wp-graphql/commit/bde1f9262205b6734d17e646f09ea7c4d7813d9e))
* **deps-dev:** bump docker-compose from 0.24.8 to 1.4.2 ([#4066](https://github.com/wp-graphql/wp-graphql/issues/4066)) ([cff6aed](https://github.com/wp-graphql/wp-graphql/commit/cff6aed4809de19bb1fec942804390acaf2f81a1))
* **deps-dev:** bump phpstan/phpstan from 2.2.2 to 2.2.5 in /plugins/wp-graphql-ide in the wp-graphql-ide-composer-dev-minor-patch group ([#4050](https://github.com/wp-graphql/wp-graphql/issues/4050)) ([ceb4fad](https://github.com/wp-graphql/wp-graphql/commit/ceb4fad08141f9b171651eea84b0cd0d796c7cc2))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 9 updates ([#4061](https://github.com/wp-graphql/wp-graphql/issues/4061)) ([9b50264](https://github.com/wp-graphql/wp-graphql/commit/9b50264dcfb82c9aad4fb16d2ff4983041cc5d9e))
* **deps-dev:** bump the npm-dev-minor-patch group with 9 updates ([#4036](https://github.com/wp-graphql/wp-graphql/issues/4036)) ([9dd355f](https://github.com/wp-graphql/wp-graphql/commit/9dd355f68eb19315ab226ee13852a28fdf7cd927))

## [5.1.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.0.1...wp-graphql-ide/v5.1.0) (2026-06-30)


### New Features

* **deps:** bump @wordpress/components from 27.6.0 to 34.0.0 ([#4011](https://github.com/wp-graphql/wp-graphql/issues/4011)) ([40c346f](https://github.com/wp-graphql/wp-graphql/commit/40c346f24bc5e6785e718cef3a560058ea4825b0))
* **deps:** bump graphql-ws from 5.16.2 to 6.0.8 ([#3978](https://github.com/wp-graphql/wp-graphql/issues/3978)) ([1a2569c](https://github.com/wp-graphql/wp-graphql/commit/1a2569c39ae8fe4c6b82bb2fffb3a22c63c8cd4c))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 5 updates ([#3946](https://github.com/wp-graphql/wp-graphql/issues/3946)) ([493a88b](https://github.com/wp-graphql/wp-graphql/commit/493a88b984a488ced79e313919f028425f26b54e))
* **deps:** bump the npm-prod-minor-patch group with 4 updates ([#3956](https://github.com/wp-graphql/wp-graphql/issues/3956)) ([2fbbdcb](https://github.com/wp-graphql/wp-graphql/commit/2fbbdcb477cb901226ae97b5e20b022f21d23f1b))
* **ide:** query composer reveals the field at the editor cursor ([#3936](https://github.com/wp-graphql/wp-graphql/issues/3936)) ([17e33e7](https://github.com/wp-graphql/wp-graphql/commit/17e33e7ac5cfd194eefa5ad6d7b0e6a15b44c6d1))


### Bug Fixes

* **deps-dev:** bump @wordpress/e2e-test-utils-playwright from 0.19.3 to 1.46.0 ([#3942](https://github.com/wp-graphql/wp-graphql/issues/3942)) ([8a8cb38](https://github.com/wp-graphql/wp-graphql/commit/8a8cb38d1e3da6ab03957f85e5887b6fbdaf513e))
* **deps-dev:** bump @wordpress/env from 10.39.0 to 11.6.0 ([#3957](https://github.com/wp-graphql/wp-graphql/issues/3957)) ([8056225](https://github.com/wp-graphql/wp-graphql/commit/8056225698845930c661e8804ec13c80ef1d1233))
* **deps-dev:** bump @wordpress/env from 11.6.0 to 11.8.0 in the npm-dev-minor-patch group ([#3974](https://github.com/wp-graphql/wp-graphql/issues/3974)) ([c9fd00a](https://github.com/wp-graphql/wp-graphql/commit/c9fd00af9810cebdd688821de9b372cccb7e5009))
* **deps-dev:** bump guzzlehttp/guzzle from 7.10.0 to 7.12.1 in /plugins/wp-graphql-ide ([#3981](https://github.com/wp-graphql/wp-graphql/issues/3981)) ([63ec4b1](https://github.com/wp-graphql/wp-graphql/commit/63ec4b1bb51e2d38d734f72bf710012badf3b03c))
* **deps-dev:** bump guzzlehttp/psr7 from 2.11.0 to 2.12.1 in /plugins/wp-graphql-ide ([#3984](https://github.com/wp-graphql/wp-graphql/issues/3984)) ([fbfcdf1](https://github.com/wp-graphql/wp-graphql/commit/fbfcdf1a7fecbfe2979e8c1cce5aae4e2773eb60))
* **deps-dev:** bump guzzlehttp/psr7 from 2.9.0 to 2.11.0 in /plugins/wp-graphql-ide ([#3928](https://github.com/wp-graphql/wp-graphql/issues/3928)) ([63ef24f](https://github.com/wp-graphql/wp-graphql/commit/63ef24f9688aff062ed347da8b2170c7fce64d58))
* **deps-dev:** bump phpstan/phpstan from 2.2.1 to 2.2.2 in /plugins/wp-graphql-ide in the wp-graphql-ide-composer-dev-minor-patch group ([#3937](https://github.com/wp-graphql/wp-graphql/issues/3937)) ([ef925c9](https://github.com/wp-graphql/wp-graphql/commit/ef925c9915651ab1f0143c3ece9feb281e9b663f))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 5 updates ([#3945](https://github.com/wp-graphql/wp-graphql/issues/3945)) ([2636204](https://github.com/wp-graphql/wp-graphql/commit/2636204b4209c8767a6dcd38b3ffdf99538b8ad5))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 8 updates ([#4015](https://github.com/wp-graphql/wp-graphql/issues/4015)) ([0c24553](https://github.com/wp-graphql/wp-graphql/commit/0c245535a49cde2172d4718e21a216eb98e9b237))
* keep graphql_document on the classic editor when the WPGraphQL IDE is active ([#4019](https://github.com/wp-graphql/wp-graphql/issues/4019)) ([f739470](https://github.com/wp-graphql/wp-graphql/commit/f7394702a2883cf16d34f87db0dc69bb8bce921a))

## [5.0.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v5.0.0...wp-graphql-ide/v5.0.1) (2026-06-10)


### Bug Fixes

* **release:** release script no longer crashes mid-run updating readme.txt ([#3916](https://github.com/wp-graphql/wp-graphql/issues/3916)) ([5650e62](https://github.com/wp-graphql/wp-graphql/commit/5650e62ebdca7edb8e8e018e8a824c6238ce2973))

## [5.0.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v4.5.0...wp-graphql-ide/v5.0.0) (2026-06-09)


### ⚠ BREAKING CHANGES

* **ide:** rebuild IDE on Smart Cache primitives with WordPress components and CodeMirror 6 ([#3784](https://github.com/wp-graphql/wp-graphql/issues/3784))

### New Features

* **deps:** bump the npm-prod-minor-patch group across 1 directory with 5 updates ([#3905](https://github.com/wp-graphql/wp-graphql/issues/3905)) ([3945ef3](https://github.com/wp-graphql/wp-graphql/commit/3945ef3f14ad9f475b3e82aa5c7638346306fff3))
* **ide:** rebuild IDE on Smart Cache primitives with WordPress components and CodeMirror 6 ([#3784](https://github.com/wp-graphql/wp-graphql/issues/3784)) ([35070c8](https://github.com/wp-graphql/wp-graphql/commit/35070c826fdde48140707e09d196c04451b42c20))


### Bug Fixes

* **deps-dev:** bump phpstan/phpstan from 2.1.55 to 2.2.1 in /plugins/wp-graphql-ide in the wp-graphql-ide-composer-dev-minor-patch group ([#3886](https://github.com/wp-graphql/wp-graphql/issues/3886)) ([1e9f85a](https://github.com/wp-graphql/wp-graphql/commit/1e9f85ada2bad160297507796c004525b1369e76))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 7 updates ([#3894](https://github.com/wp-graphql/wp-graphql/issues/3894)) ([786f53f](https://github.com/wp-graphql/wp-graphql/commit/786f53fb3b7b78d1b50890de84982c3ab6564d10))
* **ide:** derive saved-document name from operation and fix frozen tab title ([#3897](https://github.com/wp-graphql/wp-graphql/issues/3897)) ([d493b52](https://github.com/wp-graphql/wp-graphql/commit/d493b52b9ddadab04688b0fe8cb4d6396e6aea99))

## [4.5.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v4.4.1...wp-graphql-ide/v4.5.0) (2026-06-04)


### New Features

* **deps:** bump @wordpress/hooks from 3.58.0 to 4.44.0 ([#3853](https://github.com/wp-graphql/wp-graphql/issues/3853)) ([249fe34](https://github.com/wp-graphql/wp-graphql/commit/249fe3437adc04876d54bcebdd64bad3aaf13343))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 4 updates ([#3826](https://github.com/wp-graphql/wp-graphql/issues/3826)) ([46d2c97](https://github.com/wp-graphql/wp-graphql/commit/46d2c9743525ff04e3fa4e7d5baad72c30eebe8b))


### Bug Fixes

* Allow compatible interface field override with `register_graphql_field()` ([#3539](https://github.com/wp-graphql/wp-graphql/issues/3539)) ([0cf2b22](https://github.com/wp-graphql/wp-graphql/commit/0cf2b22ab9a9faef4607b62f42cb228542ce5b87))
* **deps-dev:** bump concurrently from 8.2.2 to 9.2.1 ([#3868](https://github.com/wp-graphql/wp-graphql/issues/3868)) ([d8f5b55](https://github.com/wp-graphql/wp-graphql/commit/d8f5b5522f4a993721b8c481b2beb858c6c2fb27))
* **deps-dev:** bump phpstan/phpstan from 2.1.51 to 2.1.54 in /plugins/wp-graphql-ide in the wp-graphql-ide-composer-dev-minor-patch group ([#3818](https://github.com/wp-graphql/wp-graphql/issues/3818)) ([31961db](https://github.com/wp-graphql/wp-graphql/commit/31961db350176eb238fca007dd2b547c10c199bd))
* **deps-dev:** bump phpstan/phpstan from 2.1.54 to 2.1.55 in /plugins/wp-graphql-ide in the wp-graphql-ide-composer-dev-minor-patch group ([#3872](https://github.com/wp-graphql/wp-graphql/issues/3872)) ([d7b013c](https://github.com/wp-graphql/wp-graphql/commit/d7b013cc07d590282c2c0f2246083b48f3221a4a))
* **deps-dev:** bump symfony/dom-crawler from 5.4.48 to 5.4.52 in /plugins/wp-graphql-ide ([#3857](https://github.com/wp-graphql/wp-graphql/issues/3857)) ([c01a41c](https://github.com/wp-graphql/wp-graphql/commit/c01a41cf89878ac77423f7d3f635d2d679e70e15))
* **deps-dev:** bump symfony/yaml from 5.4.45 to 5.4.53 in /plugins/wp-graphql-ide ([#3861](https://github.com/wp-graphql/wp-graphql/issues/3861)) ([e935973](https://github.com/wp-graphql/wp-graphql/commit/e935973da50a9cbd70eadf9f4fb3dbc64f528ecc))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 7 updates ([#3827](https://github.com/wp-graphql/wp-graphql/issues/3827)) ([208feff](https://github.com/wp-graphql/wp-graphql/commit/208feffb8a2aa979dc93f6c2aec240b15e1a13ea))
* **deps-dev:** bump the npm-dev-minor-patch group with 3 updates ([#3849](https://github.com/wp-graphql/wp-graphql/issues/3849)) ([cf0a309](https://github.com/wp-graphql/wp-graphql/commit/cf0a309f5c5b58d8abfa8afd5d798b1141bd04e9))

## [4.4.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v4.4.0...wp-graphql-ide/v4.4.1) (2026-05-08)


### Bug Fixes

* **deps-dev:** bump dotenv from 16.6.1 to 17.4.1 ([#3807](https://github.com/wp-graphql/wp-graphql/issues/3807)) ([90f7ef8](https://github.com/wp-graphql/wp-graphql/commit/90f7ef8dc38200c0fa52a2f1b2619d39528a991b))
* **deps-dev:** bump phpstan/phpstan from 2.1.47 to 2.1.50 in /plugins/wp-graphql-ide in the wp-graphql-ide-composer-dev-minor-patch group ([#3790](https://github.com/wp-graphql/wp-graphql/issues/3790)) ([4e9cb0d](https://github.com/wp-graphql/wp-graphql/commit/4e9cb0d84cdc9143c554fb7025798a7bf2e3d544))
* **deps-dev:** bump phpstan/phpstan from 2.1.50 to 2.1.51 in /plugins/wp-graphql-ide in the wp-graphql-ide-composer-dev-minor-patch group ([#3803](https://github.com/wp-graphql/wp-graphql/issues/3803)) ([ecc4c7e](https://github.com/wp-graphql/wp-graphql/commit/ecc4c7e7e3c7d93043101c9a17e72b92d0b62fe8))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 6 updates ([#3799](https://github.com/wp-graphql/wp-graphql/issues/3799)) ([5e01960](https://github.com/wp-graphql/wp-graphql/commit/5e0196088e807cabeb502b3e868685c8d6878863))

## [4.4.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v4.3.0...wp-graphql-ide/v4.4.0) (2026-04-22)


### New Features

* **telemetry:** mirror Appsero insights to telemetry.wpgraphql.com ([#3785](https://github.com/wp-graphql/wp-graphql/issues/3785)) ([bd0c310](https://github.com/wp-graphql/wp-graphql/commit/bd0c310147b7129a74dc9619d11fdf8d3f0d1975))

## [4.3.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v4.2.0...wp-graphql-ide/v4.3.0) (2026-04-13)


### New Features

* add Appsero telemetry tracking to WPGraphQL IDE ([#3765](https://github.com/wp-graphql/wp-graphql/issues/3765)) ([f82c939](https://github.com/wp-graphql/wp-graphql/commit/f82c939b88de8b08bdd5aff3baa1da4d055dafdd))


### Bug Fixes

* sync readme.txt changelogs with releases ([#3744](https://github.com/wp-graphql/wp-graphql/issues/3744)) ([9054847](https://github.com/wp-graphql/wp-graphql/commit/905484787816133c2f4f09b3b6ff01b40bd1cd4f))

## [4.2.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v4.1.0...wp-graphql-ide/v4.2.0) (2026-04-07)


### New Features

* **deps:** bump @babel/runtime from 7.24.1 to 7.29.2 in /plugins/wp-graphql-ide ([#3700](https://github.com/wp-graphql/wp-graphql/issues/3700)) ([ec1faff](https://github.com/wp-graphql/wp-graphql/commit/ec1faff41a13b97036117e7409e1fd3c342ec6b3))
* **deps:** bump axios from 1.7.6 to 1.14.0 in /plugins/wp-graphql-ide ([#3706](https://github.com/wp-graphql/wp-graphql/issues/3706)) ([5212b6d](https://github.com/wp-graphql/wp-graphql/commit/5212b6d8528eca6e025592abecf5b072ba44468e))
* **deps:** bump basic-ftp from 5.0.5 to 5.2.0 in /plugins/wp-graphql-ide ([#3684](https://github.com/wp-graphql/wp-graphql/issues/3684)) ([b4a80d4](https://github.com/wp-graphql/wp-graphql/commit/b4a80d4e2a5ef10c93e81df0eb7624064371a804))
* **deps:** bump flatted from 3.3.1 to 3.4.2 in /plugins/wp-graphql-ide ([#3689](https://github.com/wp-graphql/wp-graphql/issues/3689)) ([04d19ab](https://github.com/wp-graphql/wp-graphql/commit/04d19ab0c08c08878d0a451f56f0cb2f9e73164d))
* **deps:** bump form-data from 4.0.0 to 4.0.5 in /plugins/wp-graphql-ide ([#3693](https://github.com/wp-graphql/wp-graphql/issues/3693)) ([f539ac9](https://github.com/wp-graphql/wp-graphql/commit/f539ac9275af221c5fe419c04280dd31c5d82379))
* **deps:** bump http-proxy-middleware from 2.0.6 to 2.0.9 in /plugins/wp-graphql-ide ([#3702](https://github.com/wp-graphql/wp-graphql/issues/3702)) ([36444aa](https://github.com/wp-graphql/wp-graphql/commit/36444aa6be4daeb71c3a4a45e5a5fcf7e073cec7))
* **deps:** bump immutable from 4.3.5 to 4.3.8 in /plugins/wp-graphql-ide ([#3687](https://github.com/wp-graphql/wp-graphql/issues/3687)) ([f2cae8f](https://github.com/wp-graphql/wp-graphql/commit/f2cae8fa9ccd5ef2bc43a48708770113096d5270))
* **deps:** bump lodash from 4.17.21 to 4.18.1 in /plugins/wp-graphql-ide ([#3691](https://github.com/wp-graphql/wp-graphql/issues/3691)) ([df30963](https://github.com/wp-graphql/wp-graphql/commit/df3096332be87c13940f7db1e719cf355bf6dc28))
* **deps:** bump node-forge from 1.3.1 to 1.4.0 in /plugins/wp-graphql-ide ([#3686](https://github.com/wp-graphql/wp-graphql/issues/3686)) ([5a86628](https://github.com/wp-graphql/wp-graphql/commit/5a86628c62e03ccbfa2ba64cd646493771a2fefe))
* **deps:** bump on-headers and compression in /plugins/wp-graphql-ide ([#3678](https://github.com/wp-graphql/wp-graphql/issues/3678)) ([b823e13](https://github.com/wp-graphql/wp-graphql/commit/b823e1383725c7ac497325d7bd560d875a18e442))
* **deps:** bump picomatch from 2.3.1 to 2.3.2 in /plugins/wp-graphql-ide ([#3688](https://github.com/wp-graphql/wp-graphql/issues/3688)) ([61da252](https://github.com/wp-graphql/wp-graphql/commit/61da2522950748cf0c4a12a4c965e2bbee6b7727))
* **deps:** bump qs and body-parser in /plugins/wp-graphql-ide ([#3696](https://github.com/wp-graphql/wp-graphql/issues/3696)) ([7d6b4be](https://github.com/wp-graphql/wp-graphql/commit/7d6b4be973af4104fd4dbf6792b26982bc337712))
* **deps:** bump simple-git from 3.23.0 to 3.33.0 in /plugins/wp-graphql-ide ([#3675](https://github.com/wp-graphql/wp-graphql/issues/3675)) ([d25bdec](https://github.com/wp-graphql/wp-graphql/commit/d25bdecc1a3f335f314cec9eb5cf62eb350f1b4c))
* **deps:** bump svgo from 3.2.0 to 3.3.3 in /plugins/wp-graphql-ide ([#3690](https://github.com/wp-graphql/wp-graphql/issues/3690)) ([b8a4a77](https://github.com/wp-graphql/wp-graphql/commit/b8a4a77a4afb58387e48c1713f1886f677cae76d))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 5 updates ([#3739](https://github.com/wp-graphql/wp-graphql/issues/3739)) ([6f51727](https://github.com/wp-graphql/wp-graphql/commit/6f5172707a60e2697f4acb6c392eecdca7dddded))
* **deps:** bump webpack from 5.94.0 to 5.105.4 in /plugins/wp-graphql-ide ([#3677](https://github.com/wp-graphql/wp-graphql/issues/3677)) ([ecd97ad](https://github.com/wp-graphql/wp-graphql/commit/ecd97ad4ebea5f38624de8512aee4d3d8a9385a3))
* **deps:** bump yaml from 1.10.2 to 1.10.3 in /plugins/wp-graphql-ide ([#3698](https://github.com/wp-graphql/wp-graphql/issues/3698)) ([3664cea](https://github.com/wp-graphql/wp-graphql/commit/3664cea1a11da2b3211301a7704c7e8d1defdb3e))
* migrate WPGraphQL for ACF to monorepo ([#3581](https://github.com/wp-graphql/wp-graphql/issues/3581)) ([40967cb](https://github.com/wp-graphql/wp-graphql/commit/40967cb5e68a3e6964828d054a4323b2327b271d))


### Bug Fixes

* **deps-dev:** bump rimraf from 5.0.10 to 6.1.3 ([#3666](https://github.com/wp-graphql/wp-graphql/issues/3666)) ([efcbbc1](https://github.com/wp-graphql/wp-graphql/commit/efcbbc15f772aaa6914f538de6941f61a039113a))
* resolve post by percent-encoded slug/URI when post_name is stored encoded ([#3582](https://github.com/wp-graphql/wp-graphql/issues/3582)) ([#3611](https://github.com/wp-graphql/wp-graphql/issues/3611)) ([a473d9b](https://github.com/wp-graphql/wp-graphql/commit/a473d9b9e6dc1bdf4350f6ea5f6847b769d42ea5))

## [4.1.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-ide/v4.0.24...wp-graphql-ide/v4.1.0) (2026-02-06)


### New Features

* import WPGraphQL IDE into monorepo ([#3542](https://github.com/wp-graphql/wp-graphql/issues/3542)) ([e7c1e33](https://github.com/wp-graphql/wp-graphql/commit/e7c1e336ee82e8fe020ca5d6052fa9d330185387))


### Bug Fixes

* resolve all JavaScript linting errors in wp-graphql-ide ([#3548](https://github.com/wp-graphql/wp-graphql/issues/3548)) ([52c39e2](https://github.com/wp-graphql/wp-graphql/commit/52c39e24483344874ab742e9698da4ea5fabe9b6))

## 4.0.24

### Patch Changes

- fde59ee: test13

## 4.0.23

### Patch Changes

- dc527b3: test12

## 4.0.22

### Patch Changes

- 3af6609: test11

## 4.0.21

### Patch Changes

- 4bebba0: test10

## 4.0.20

### Patch Changes

- f0194e1: test9

## 4.0.19

### Patch Changes

- 002a858: test8

## 4.0.18

### Patch Changes

- 4c4fd15: test7

## 4.0.17

### Patch Changes

- fbd12e3: test6

## 4.0.16

### Patch Changes

- 55d17f2: test5

## 4.0.15

### Patch Changes

- 7fd23b6: test4

## 4.0.14

### Patch Changes

- 47bac26: test3

## 4.0.13

### Patch Changes

- 81c75a8: test2

## 4.0.12

### Patch Changes

- 5f99ebc: test

## 4.0.11

### Patch Changes

- 7a53dbc: chore: trigger release

## 4.0.10

### Patch Changes

- 74c832c: chore: add period to description in readme.txt

## 4.0.9

### Patch Changes

- 2eab1a7: chore: update license format in readme.txt to GPL-3.0

## 4.0.8

### Patch Changes

- f610132: fix: remove duplicate git tag creation in release workflow

## 4.0.7

### Patch Changes

- bf627cc: Fixed an issue with plugin updates not appearing on WordPress.org
- b47b46d: ci: attempt to fix GitHub actions auto deploy to wp.org.

## 4.0.6

### Patch Changes

- d1df1d4: chore: update tested WordPress version to 6.8

## 4.0.5

### Patch Changes

- c6cfbc1: fix: linting tooltips are now visible when using the IDE in the drawer
- 6500ef3: fix: broken query composer by adding missing import statements for AbstractArgView and FieldView components. Props to @hacknug for the fix!

## 4.0.4

### Patch Changes

- b4d7302: Test

## 4.0.3

### Patch Changes

- fd9d099: chore: set workflow environment

## 4.0.2

### Patch Changes

- a2b5fbd: - chore: Bump supported WordPress version

## 4.0.1

### Patch Changes

- 477a555: ### Added

  - Introduced `wp_localize_escaped_data()` function for recursively escaping data before localizing it in WordPress. This ensures safe output of strings, URLs, integers, and nested arrays when passing data to JavaScript, using native WordPress functions like `wp_kses_post()` and `esc_url()`.

  ### Improved

  - Enhanced security by ensuring all localized data is properly sanitized before being passed to `wp_localize_script()`, preventing potential XSS vulnerabilities and ensuring safe use of dynamic data in JavaScript.

- 4da3973: - chore: Bump the npm_and_yarn group across 1 directory with 7 updates

## 4.0.0

### Major Changes

- eda911d: Updated the plugin's custom filter and action names to be consistent across the plugin

### Patch Changes

- eda911d: Fixed bug where credentials were being sent in the headers unnecessarily under certain conditions

## 3.0.0

### Major Changes

- 7a07c0c: Change JavaScript hook names to have consistent prefix, and update codebase to meet WordPress.org standards.

## 2.1.5

### Patch Changes

- cb6eda0: Reorder sidebar menu to always have the IDE first.
- 1f50c93: Fixes issue where custom capability was not being assigned to the administrator role. This now happens on plugin activation.

## 2.1.4

### Patch Changes

- 8f6f131: Update license to GPL-3

## 2.1.3

### Patch Changes

- 66f7e28: - Remove npm workspaces and have webpack handle compiling of the main app and internal plugins.
- 43479e0: - Add settings link to the IDE Settings tab from the WordPress settings page.
- 1cfbdff: - **New Capability**: Introduced a new custom capability `manage_graphql_ide`. This capability allows administrators to control access to the WPGraphQL IDE functionalities. The capability has been assigned to the `administrator` role by default.

## 2.1.2

### Patch Changes

- f6745e9: - fix missing styles in latest release

## 2.1.1

### Patch Changes

- c450e5a: - Reorganized plugin directories/files.

## 2.1.0

### Minor Changes

- 6752c37: - Added new settings section to WPGraphQL, IDE Settings

  - Added new setting, Admin Bar Link Behavior

  ![WPGraphQL IDE Settings tab showing the admin bar link behavior and Show legacy editor settings](https://github.com/wp-graphql/wpgraphql-ide/assets/6676674/59236b4c-0019-40a8-ae9b-a1228997f30c)

## 2.0.0

### Major Changes

- 43eea79: Refactored stores, including renaming 'wpgraphql-ide' to 'wpgraphql-ide/app', and adding additional stores such as 'wpgraphql-ide/editor-toolbar.

  Added `registerDocumentEditorToolbarButton` function to public API.

  This function allows registering a new editor toolbar button with the following parameters:

  - `name` (string): The name of the button to register.
  - `config` (Object): The configuration object for the button.
  - `priority` (number, optional): The priority for the button, with lower numbers meaning higher priority. Default is 10.

  Example usage:

  ```js
  const { registerDocumentEditorToolbarButton } = window.WPGraphQLIDE;

  registerDocumentEditorToolbarButton("toggle-auth", toggleAuthButton, 1);
  ```

  ![Screenshot of the GraphiQL IDE highlighting the Toolbar buttons within the Document Editor region.](https://github.com/wp-graphql/wpgraphql-ide/assets/1260765/2395c3c8-1915-4a24-b64e-35ebe16e674f)

## 1.1.9

### Patch Changes

- 194821c: - fix: The IDE no longer waits on `DOMContentLoaded` in order to help client side performance with heavier pages.
  - add: New PHP filters for updating the drawer label:
    - `wpgraphqlide_drawer_button_label`
    - `wpgraphqlide_drawer_button_loading_label`
- f5130d9: docs: Remove link to community Slack on "Help Page" in favor of link community Discord (recently migrated)

## 1.1.8

### Patch Changes

- b005b0e: update tested up to version to WordPress 6.5

## 1.1.7

### Patch Changes

- 195dba9: fix: update z-index of the CodeMirror-info tooltip to show above the drawer

## 1.1.6

### Patch Changes

- b3164da: fix GitHub release upload

## 1.1.5

### Patch Changes

- 364b930: Fix release automation

## 1.1.4

### Patch Changes

- f0aaec1: automate github release upload

## 1.1.3

### Patch Changes

- 1f3d5b4: Fix automation of release artifact

## 1.1.3

### Patch Changes

- 3f6969a: Fix automation of release artifact

## 1.1.2

### Patch Changes

- 4660517: Fix automation of release artifact

## 1.1.1

### Patch Changes

- 45333ab: Fix automation of release artifact
- 6d73d1b: Fix automation of release artifact

## [1.1.0] - 2024-04-3

### Minor Changes

- 75ec916: Add help page as a built-in plugin

### Patch Changes

- c76d592: test
- e616aab: Added changesets to assist with releases

## [1.0.1] - 2024-01-22

### Fixed

- Fixed inability to select text inside of editor

### Added

- Focusable dismiss button to close the drawer

## [1.0.0] - 2023-11-22

### Added

- GraphiQL 3.\*
