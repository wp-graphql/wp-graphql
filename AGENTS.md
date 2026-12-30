# AGENTS.md

This file provides guidance to AI coding agents (Claude Code, Codex, Cursor, and others) when working in this repository. Claude Code reads it through the thin `CLAUDE.md` pointer files, which import the nearest `AGENTS.md`. It covers the monorepo as a whole and the conventions shared across plugins. Each plugin has its own `AGENTS.md` (linked below) with plugin-specific commands, architecture, and gotchas — those load automatically when you work inside the plugin's directory.

## Repository Overview

WPGraphQL is a monorepo containing the WPGraphQL ecosystem of WordPress plugins. The core plugin adds a `/graphql` endpoint to WordPress and defines a GraphQL Schema based on WordPress registries (post types, taxonomies, settings, etc.). Uses npm workspaces and Turborepo for orchestration.

### Plugins in the Monorepo

- **plugins/wp-graphql/** — Core GraphQL API plugin (PHP 7.4+, WP 6.0+) — [`AGENTS.md`](plugins/wp-graphql/AGENTS.md)
- **plugins/wp-graphql-ide/** — GraphiQL IDE for WordPress admin (React-based) — [`AGENTS.md`](plugins/wp-graphql-ide/AGENTS.md)
- **plugins/wp-graphql-smart-cache/** — Caching and cache invalidation — [`AGENTS.md`](plugins/wp-graphql-smart-cache/AGENTS.md)
- **plugins/wp-graphql-acf/** — ACF field groups and fields in GraphQL — [`AGENTS.md`](plugins/wp-graphql-acf/AGENTS.md)
- **plugins/wp-graphql-schema-monitor/** — Schema change monitoring (experimental)

### Branding & design system

The `design/brand/` directory holds the WPGraphQL product-family brand guides
(a shared navy foundation + a per-product accent for core, IDE, ACF, and Smart
Cache) and the scripts that generate each plugin's WordPress.org assets (icons,
banners, screenshots). Start at [`design/brand/README.md`](design/brand/README.md)
— it documents the guides, the scoped-theme conventions the `wpgraphql.com` site
uses, and how to (re)generate or contribute assets.

## Development Environment

Requires Docker. Uses `@wordpress/env` for local WordPress.

```bash
npm install                          # Install all workspace dependencies
npm run wp-env start                 # Dev site: localhost:8888, Test site: localhost:8889
npm run wp-env start -- --xdebug    # Start with XDebug
npm run wp-env stop                  # Stop environment
npm run wp-env destroy               # Reset everything
```

wp-env must be running for tests and linting commands to work.

## Build, Test, and Lint

Turborepo orchestrates per-workspace tasks. Run a task across all workspaces, or scope it to one plugin with `-w <workspace>`:

```bash
npm run build                            # Build all workspaces
npm run -w @wpgraphql/wp-graphql build   # Build one plugin
npm run format                           # Prettier across all workspaces
```

Tests and PHP linting run inside the wp-env Docker containers and are invoked per workspace. The exact scripts, file-path conventions, and single-test syntax differ per plugin — see that plugin's `AGENTS.md`. Workspace names:

| Plugin | Workspace |
| --- | --- |
| Core | `@wpgraphql/wp-graphql` |
| IDE | `@wpgraphql/wp-graphql-ide` |
| Smart Cache | `@wpgraphql/wp-graphql-smart-cache` |
| ACF | `@wpgraphql/wp-graphql-acf` |

### Bumping `@wordpress/env` means regenerating its patch

`patches/@wordpress+env+<version>.patch` is applied by `patch-package` from the root
`postinstall`, and **the version in its filename must match the installed version**.
Bump `@wordpress/env` without regenerating the patch and `npm ci` exits 1 before any
job gets started, which looks like the whole matrix breaking for no reason: the only
clue in the log is `npm error command sh -c patch-package`.

So the bump and the regenerated patch go in the same commit, never separately, or
whichever lands first breaks `main`. To regenerate, install the new version, reapply
the patch's changes to `node_modules/@wordpress/env`, and run
`npx patch-package @wordpress/env`, then delete the patch named for the old version.

The patch currently removes the container's global `composer require phpunit`
install, because each plugin's tests run their own `vendor/bin/codecept` and the
zipball download was a recurring CI flake (#4268). Check whether what it carries has
landed upstream before reapplying it: the Debian bullseye apt-source rewrite it used
to also carry is in `@wordpress/env` 11.16.0 itself, so it no longer belongs in the
patch.

This bites the grouped dev-dependency PR every time `@wordpress/env` moves, which is
often (11.14.0, 11.16.0 and 11.17.0 all within a week), so the whole group arrives
red until the patch is redone.

### Workflow logic lives in `scripts/`, not inlined in YAML

Non-trivial logic a GitHub Actions workflow needs belongs in a committed script (`scripts/*.js`) that the workflow *calls*, not in an inline `run:` block or a `node - <<'NODE'` heredoc. A one-line `sed`/`grep` or a straight tool invocation is fine inline; anything with branching, parsing, or JSON manipulation goes in a script. This keeps the logic testable, reviewable, and runnable locally.

This is the target for new and changed workflow logic; a few steps predate it (e.g. the component-detection bash in `release-please.yml`, which stays inline because its jobs run without a checkout). Extract non-trivial inline logic — a `run:` block or `node` heredoc doing branching, parsing, or JSON work — to a tested script when you next touch it, rather than adding to it.

The pattern the release scripts follow (`scripts/update-*.js`, `scripts/reconcile-release-manifest.js`):

- `#!/usr/bin/env node` shebang and a JSDoc header with a `Usage:` line.
- CLI args as `--key=value`, parsed by a small `parseArgs()`.
- Pure, exported functions for the core logic; a `main()` that does the IO, guarded by `if (require.main === module)`.
- A sibling `scripts/<name>.test.js` using Node's built-in `assert` (no test runner), added to the `test:scripts` npm script so it runs in the **Test Release Scripts** workflow. Prefer flags that let the test drive the script without a live git remote/network (e.g. `--main-manifest=<path>` to stand in for a `git show` read).

**Write them defensively.** These are the points review keeps raising on these scripts — get them right up front:

- **Take untrusted input through the environment, not the command line.** PR titles, branch names, and any user- or PR-controlled string should reach the script via an env var it reads (`process.env.X`), so the workflow never interpolates them into a shell command. When a script *or its test* shells out (to `git`, or to invoke another script), use `execFileSync(cmd, [args])` — never `execSync` with an interpolated string.
- **Fail loud or skip quiet — match the step's criticality, and say which in a comment.** If the step must succeed for correctness, exit non-zero on an unexpected failure so it can't go green while leaving things broken (e.g. main's manifest is unreadable). If it's best-effort and must never block the pipeline, log and `exit 0` (e.g. a missing value for an optional placeholder fill). Pick deliberately; don't default to whichever is easier.
- **Give distinct no-ops distinct messages.** A "nothing to do / already done" log must not also fire when the real cause is "couldn't find the target" (usually a mis-parsed arg). Return a `reason` and log each case, so a malformed input is visible instead of silently skipped.
- **When extracting existing logic, preserve its edge-case behavior — and prove it.** Reproduce the fallbacks and fail-fast semantics of the code you're replacing (a `sed` that returns the whole branch on no match is safer than an empty string that resolves to `plugins/`); don't "tidy" an edge case into different behavior. Back the parity claim with a test or a side-by-side check, and flag any intentional divergence.
- **Small correctness traps:** parse `--key=value` by splitting on the *first* `=` only (values can contain `=`); build dynamic string replacements with `split(x).join(v)` or a replacer function, not `String.replace(/x/g, v)` (a `$&`/`$1` in `v` would be interpreted).

### Upgrade guides

When a release needs migration instructions, author `docs/upgrade-guides/next.md` in the affected plugin. Follow the [upgrade guide frontmatter format](.github/CONTRIBUTING.md#breaking-changes--upgrade-notices). The release PR renames the guide to `vX-Y-Z.md` and validates the generated notice with the bare URL against the 300-byte limit. Keep the full migration instructions in the guide body.

### Hook conventions

- Prefer canonical `graphql_*` hook names for new actions/filters. The exception is a plugin with its own established prefix, which keeps using it so its hooks stay consistent: WPGraphQL for ACF names every hook `wpgraphql/acf/...` (see [its `AGENTS.md`](plugins/wp-graphql-acf/AGENTS.md#hooks)).
- Do not introduce new hooks with `wpgraphql_*` or `wp_graphql_*` prefixes.
- Every `do_action()` / `apply_filters()` call site needs a complete docblock: a description, a typed `@param` (with a description) for each passed arg, `@since x-release-please-version` (for a genuinely new hook), and `@hookGroup <group>` using `scripts/hooks/groups.json`. This is the contract the hook linter checks.
- For hook migrations, keep backward compatibility with:
  - `do_action_deprecated( 'legacy_hook', $args, 'x-release-please-version', 'graphql_new_hook' )`
  - `apply_filters_deprecated( 'legacy_hook', $args, 'x-release-please-version', 'graphql_new_hook' )`
- If deprecated hooks are intentionally fired in tests, assert expected deprecations instead of treating them as failures.
- You don't regenerate or commit the generated hook docs yourself — the release-please flow (`update-release-pr.yml`) regenerates them when a release PR is cut, which is also when `x-release-please-version` placeholders resolve. Your job is a complete, correct docblock at the call site.

## Development Workflow

- **Branch from an up-to-date `origin/main`, never from whatever happens to be checked out.**

  ```bash
  git fetch origin main
  git switch -c <type>/<short-name> origin/main
  ```

  PRs are squash-merged, so a branch cut from another branch folds that branch's **entire** diff into one commit under your subject. Three things go wrong at once: the other work reaches `main` without being reviewed on its own PR, that PR is left with an empty diff, and release-please attributes everything to your commit type, so a `ci:`, `docs:` or `chore:` subject means the folded-in work gets no changelog entry and ships unannounced.

  Before opening a PR, confirm the diff is only yours:

  ```bash
  git fetch -q origin main
  git diff --stat origin/main...HEAD
  ```

  If that lists files you did not touch, you branched from the wrong place. Re-create the branch from `origin/main` and move only your own commits onto it. Deliberately stacking a PR on another is fine when it is intentional, but say so in the PR description and target the parent branch, not `main`.

- **Every bug fix ships with a regression test.** A fix is not done until a test that fails before the fix and passes after it is committed alongside the change. No fix-only commits for reproducible bugs.
- **Test the widest user-facing surface first.** Prefer the test that exercises the software the way a user does — e2e (Playwright) and integration/functional/acceptance (Codeception) — over a narrow unit test. Reach for the broadest layer that can reproduce the bug; reproduce it there first. Unit tests are valuable and we want them, but the core priority is proving the software works as a whole, not that one function does. When a unit test is faster or more precise for the specific logic, add it _in addition to_ — not _instead of_ — the surface-level test.
- **TDD preferred**: For bug fixes, write the failing test(s) first, confirm they fail, implement the fix, confirm they pass.
- **Conventional Commits**: PR titles must follow the format (`feat:`, `fix:`, `perf:`, `docs:`, `chore:`, etc.). PRs are squash-merged, so the title becomes the commit message. The `!` suffix (e.g., `feat!:`) signals a breaking change.
- **Before/after examples in PR descriptions help.** When a change has a visible effect, consider showing it rather than only describing it: the code that triggers it, and what it produced before and after (the schema, a query response, debug output, an error). For a lookup or a set of rules, a small table of inputs and results works well. Put the examples near the top, after the summary of the problem. This is a suggestion, not a requirement, so skip it when there's nothing useful to show. Trim snippets to what matters and say so, and only show an "after" the PR itself produces.
- **CI matrix**: Tests run across WordPress 6.1–trunk, PHP 7.4–8.4, block and classic themes, single and multisite.

### Adversarial self-review before opening a PR

Copilot reviews every PR in this repo, and its valid findings have followed the same few patterns — all catchable before the PR exists. Before opening **or updating** a PR, re-read the complete diff in a skeptical-reviewer mindset and make these passes explicitly. The bar: an automated review of the PR should surface nothing valid.

1. **Docs-vs-behavior pass.** Every claim in a comment, docblock, or description in the diff must be true for *every* caller, consumer, and edge — not just the main path you were focused on. If a docblock summarizes behavior across call sites ("callers return `[]` on error"), verify each call site actually behaves that way before writing it down.
2. **Failure-mode pass.** For each conditional, guard, or state comparison, walk the unhappy paths: error, cancelled, timed out, empty, null, missing. Prefer allowlisting the outcomes that mean success over denylisting the ones you know mean failure — a status check that fails only on `result == "failure"` silently passes on `cancelled`.
3. **Completeness pass.** For anything list-shaped — CI change-detection filters, trigger paths, ignore lists, required-check aggregations, test matrices — derive what belongs on the list from first principles ("every input that changes this job's outcome"), then check each item. Don't copy an existing list and assume it was complete; the list you're copying may have the same gap (and if it does, flag it for a follow-up rather than silently inheriting it).
4. **Conventions pass.** Every function, class, interface, trait, enum, constant and non-private method the diff adds outside tests has a docblock with `@since x-release-please-version`, and every string the diff adds that a person reads (setting labels, descriptions and option labels, admin notices, error messages shown to users) is wrapped in a translation function with the plugin's text domain, with a `translators:` comment when it has placeholders. Run `node scripts/check-php-conventions.js` to check the first two mechanically. It only sees the patterns it knows, so read the diff for the rest.

When a pass finds something, fix it and re-run the passes against the amended diff. These passes complement (not replace) the mechanical gates — tests, PHPStan, PHPCS, lint — which don't check whether prose is true or whether a list is complete.

### Issue tracker conventions

These apply when **we (the maintainers) open an issue**. Community-filed issues get triaged and labeled afterward, so don't hold them to this.

- **Issue titles are plain descriptions, not Conventional Commits.** Describe the problem or request (e.g. "WPGraphQL IDE enables the block editor for the graphql_document post type"). The `fix:` / `feat:` / `chore:` prefixes are for **PR** titles, not issues — don't prefix an issue title.
- **Label accurately at creation.** When we open the issue we already understand its scope, so apply the right labels up front rather than leaving it for triage:
  - a `type:` label (`type: bug`, `type: enhancement`, …),
  - `effort:` (`low` ≈ a day or less, `med` < a week, `high` > a week),
  - `impact:` (`low` / `med` / `high` — `high` is reserved for major bugs or newly-unblocked use cases),
  - and any area label that fits (e.g. `graphiql ide`, `regression`).
  - Calibrate `effort` / `impact` against existing labeled issues rather than in the abstract.
- **Link the fix back.** Reference the issue from the PR (`Fixes #1234`) so the squash-merge closes it.

## Shared Coding Conventions

These apply across the PHP plugins; see each plugin's `AGENTS.md` for its specifics (PHP floor, PHPStan level, JS tooling).

- **PHP**: WordPress Coding Standards (PHPCS), checked/fixed and statically analyzed via each plugin's Composer scripts (`check-cs` / `fix-cs` / `phpstan`).
- **JavaScript**: `@wordpress/scripts` (ESLint + Prettier).
- **Version placeholders**: Use `@since x-release-please-version` in PHPDoc `@since` tags; release-please rewrites them on release. Every new function, class, interface, trait, enum, constant and non-private method gets one (an override can use `{@inheritDoc}` instead).
- **Translations**: Strings people read are wrapped in `__()`, `esc_html__()` and the like, with the plugin's text domain, and a `/* translators: */` comment above any string with placeholders. PHPCS's `WordPress.WP.I18n` rule checks the calls that exist (text domain, placeholders, translator comments), but it can't see a string that was never wrapped.
- **Both are checked in CI** by `scripts/check-php-conventions.js` (the "Check PHP conventions" job in `lint.yml`), on the lines a change adds in each plugin's `src/` and `access-functions.php`. Run it locally with `node scripts/check-php-conventions.js`. A string that deliberately isn't translated can opt out with an `// i18n-ignore` comment on its line.
- **Tests don't take `@since`.** `@since` tells people using our code when something became available, and nobody calls a test method or data provider, so leave it off in `tests/`. Git already records when a test was added. Instead, say in a test's docblock what it guards against, and name the issue for a regression test: `Regression test for #1234: a failed save still reports its debug message.`
- **Deprecation**: `_deprecated_argument( __METHOD__, 'x-release-please-version', 'Message.' );`
- **Hooks are supported API.** A filter or action we ship is part of the public contract. Document a new hook like any other (purpose, `@param`s, `@since`) and don't hedge it with "experimental" or "may change" disclaimers to leave room for a future refactor. If a hook later has to change or go away, retire it through the normal deprecation path above, don't stamp new hooks as throwaway. We deliberately have **no** experimental/unstable hook tier, and we won't add one via a name prefix (`__experimental`-style) either: Gutenberg ran that experiment at scale and [walked it back](https://developer.wordpress.org/block-editor/contributors/code/coding-guidelines/), because the markers never stopped adoption and the hooks ended up under the back-compat policy anyway. A PHP hook can't truly be made private (anything can `add_filter()` once you `apply_filters()`), so we don't pretend otherwise. Formal experimental *features* have a home in `WPGraphQL\Experimental`.
- **`@internal` means "private, don't depend on this," not "unstable."** The one narrow carve-out from "hooks are public" is a hook that exists purely as plumbing behind a public function, where the function is the intended seam. Example: `graphql_wp_connection_{$type}_from_field_name` is an implementation detail of the public `rename_graphql_field()` function (authors call the function, they don't hook that filter). Tag those `@internal` (also recognized by PHPStan), alongside genuinely private symbols like admin/updater internals. `@internal` documents intent, it does not enforce anything, so keep the bar high: default to public-and-supported, and never use `@internal` to pre-excuse a change to a hook you're actually offering as an extension seam.
- **Schema descriptions (and naming) are self-describing and backend-agnostic.** The schema is the public API contract, and a developer introspecting it should be able to understand it with no prior WordPress knowledge, the backend could be WordPress, Supabase, or a spreadsheet. There should be no expectation that the reader knows WordPress. Two levels:
  - **Never leak implementation plumbing** in `description` strings: no post meta keys (`_wp_page_template`, `_thumbnail_id`), WP class properties (`WP_Post->guid`), DB tables/columns (the `post_objects` table, the `post_mime_type` column), function names (`wp_*`, `WP_Query`), or query-var names. Describe what the user provides (a template file name, a slug, an ID), not where it is stored.
  - **Prefer declarative, domain language over WordPress-specific vocabulary.** WPGraphQL deliberately abstracts its vocabulary, a `ContentNode` rather than a "post," a `ContentType` rather than a "post type", and descriptions should follow suit: describe the *thing* and what it does, not its WordPress name. Reach for a WordPress-specific term only when there is genuinely no clearer general word, and even then describe what it is rather than assuming the reader knows it.
  Code comments and developer-facing deprecation messages may still reference internals, this applies to the user-facing `description` strings (and type/field naming) only.
- **Inputs that only some users may use.** This covers arguments, `where` filters and mutation input fields that depend on the viewer's permissions.
  - **The schema is the same for every user.** Never hide, add or change arguments, fields or types based on who is asking; that breaks tooling, persisted queries and generated types.
  - **The long-term contract:** an input the viewer is not allowed to use produces an error, and an output field they are not allowed to read resolves to `null`. Decide from the request alone (who is asking and what they asked for), never from what the stored data contains, so neither the error nor its absence reveals anything about the data.
  - **Until the next major** (#3902; #4338 tracks the flip), existing inputs keep their non-error behavior, because switching them to errors breaks clients: a list filter drops the values the viewer cannot use, and the query does not run if nothing is left; a filter that cannot be narrowed matches nothing. Never ignore a filter in a way that returns unfiltered results, since an unfiltered result looks like a successful match. Apply the same idea to inputs that do not filter: sort by the default order instead of a field the viewer cannot read, treat a cursor that points at something the viewer cannot see exactly like one that points at nothing (so the response is the same either way), and limit a search to the fields the viewer can read. The search limit stays after the next major too, since searching itself is something every viewer may do. Inputs that already return an error (like the users connection role filters) keep doing so. A brand-new input may use the error contract immediately, since no client depends on older behavior.
  - **Descriptions say what is required in domain language**, e.g. "requires permission to moderate comments", never a capability slug.
