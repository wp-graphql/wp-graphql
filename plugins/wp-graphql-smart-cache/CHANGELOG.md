# Changelog

## [2.6.2](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.6.1...wp-graphql-smart-cache/v2.6.2) (2026-12-24)


### Bug Fixes

* purge Smart Cache responses for taxonomies registered as an interface or union ([#4868](https://github.com/wp-graphql/wp-graphql/issues/4868)) ([247a102](https://github.com/wp-graphql/wp-graphql/commit/247a1023502b0fc04de1e3c7d697d0c56a756f81))
* **smart-cache:** resolve the Plugin Check findings ([#4859](https://github.com/wp-graphql/wp-graphql/issues/4859)) ([f337ab5](https://github.com/wp-graphql/wp-graphql/commit/f337ab5a5b91f470de6ac4439e8b578aca9fe6f8))

## [2.6.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.6.0...wp-graphql-smart-cache/v2.6.1) (2026-12-18)


### Bug Fixes

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.26.2 to 2.28.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4744](https://github.com/wp-graphql/wp-graphql/issues/4744)) ([d93c609](https://github.com/wp-graphql/wp-graphql/commit/d93c609ffe49ea4ab00991a43a00ae45734eb570))
* **deps-dev:** bump axepress/wp-graphql-stubs from 2.28.0 to 2.29.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4766](https://github.com/wp-graphql/wp-graphql/issues/4766)) ([47fedb2](https://github.com/wp-graphql/wp-graphql/commit/47fedb24f4fb0f45c557f65fcb3ff6e0bc0ea18c))
* **deps-dev:** bump axepress/wp-graphql-stubs from 2.29.0 to 2.30.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4810](https://github.com/wp-graphql/wp-graphql/issues/4810)) ([c3180d4](https://github.com/wp-graphql/wp-graphql/commit/c3180d4be6447dba68ee39bc0b372af183995b46))
* purge Smart Cache responses for post types registered as an interface or union ([#4805](https://github.com/wp-graphql/wp-graphql/issues/4805)) ([17c337c](https://github.com/wp-graphql/wp-graphql/commit/17c337cfd39e9c05b5e8d822894e74a07141f684))
* return an error when a mutation gets an ID for a different kind of object ([#4793](https://github.com/wp-graphql/wp-graphql/issues/4793)) ([5bc7cbc](https://github.com/wp-graphql/wp-graphql/commit/5bc7cbc00720bd66f2926c76a4edf3b81d8b6793))
* **smart-cache:** show persisted query save failures in the response's debug output ([#4742](https://github.com/wp-graphql/wp-graphql/issues/4742)) ([a08c039](https://github.com/wp-graphql/wp-graphql/commit/a08c03913b29373c52bb9d8b2e71745d51225205))
* support WordPress 7.2 in the test matrix and Tested up to headers ([#4830](https://github.com/wp-graphql/wp-graphql/issues/4830)) ([cccaa33](https://github.com/wp-graphql/wp-graphql/commit/cccaa33c0d40c7ca3d74643623b1ca19c842f484))

## [2.6.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.5.0...wp-graphql-smart-cache/v2.6.0) (2026-11-20)


### New Features

* **smart-cache:** add a setting for automatically saved queries with literal argument values ([#4723](https://github.com/wp-graphql/wp-graphql/issues/4723)) ([10f0cbd](https://github.com/wp-graphql/wp-graphql/commit/10f0cbd28f3fbf6cc999b2635fc7f375b4003b82))

## [2.5.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.4.1...wp-graphql-smart-cache/v2.5.0) (2026-11-19)


### New Features

* leave the admin email and an administrator's name out of the usage data copy sent to telemetry.wpgraphql.com ([#4707](https://github.com/wp-graphql/wp-graphql/issues/4707)) ([154dade](https://github.com/wp-graphql/wp-graphql/commit/154dadedcdcdb1998bd00a3cbab353f4f500d944))


### Bug Fixes

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.25.0 to 2.26.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4683](https://github.com/wp-graphql/wp-graphql/issues/4683)) ([4904d70](https://github.com/wp-graphql/wp-graphql/commit/4904d706d744954bfd2ab8c1b69c98c75ef00171))
* **deps-dev:** bump axepress/wp-graphql-stubs from 2.26.0 to 2.26.2 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4719](https://github.com/wp-graphql/wp-graphql/issues/4719)) ([f8b5c90](https://github.com/wp-graphql/wp-graphql/commit/f8b5c90808103966bb15ac127ecd135819c0790a))
* translate the Extensions page descriptions and Smart Cache setting labels ([#4730](https://github.com/wp-graphql/wp-graphql/issues/4730)) ([382292c](https://github.com/wp-graphql/wp-graphql/commit/382292c389b9eb5bdbc80707a40e1146009c9b10))

## [2.4.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.4.0...wp-graphql-smart-cache/v2.4.1) (2026-11-10)


### Bug Fixes

* only show deactivation feedback when usage tracking is opted in ([#4655](https://github.com/wp-graphql/wp-graphql/issues/4655)) ([8baf10b](https://github.com/wp-graphql/wp-graphql/commit/8baf10bce02ad425969814db19d49d233efbbc79))

## [2.4.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.3.4...wp-graphql-smart-cache/v2.4.0) (2026-11-05)


### New Features

* **smart-cache:** pass structured context to graphql_purge listeners ([#4622](https://github.com/wp-graphql/wp-graphql/issues/4622)) ([974da4c](https://github.com/wp-graphql/wp-graphql/commit/974da4c21ad4eee19fb663a3636b4ea55753268b))


### Bug Fixes

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.23.1 to 2.24.2 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4588](https://github.com/wp-graphql/wp-graphql/issues/4588)) ([ba4181a](https://github.com/wp-graphql/wp-graphql/commit/ba4181a9216e38764f233970992203e36c3d552c))
* **deps-dev:** bump axepress/wp-graphql-stubs from 2.24.2 to 2.25.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4628](https://github.com/wp-graphql/wp-graphql/issues/4628)) ([c7878f1](https://github.com/wp-graphql/wp-graphql/commit/c7878f100e89c95b7520cfa4cbf3937f14dcebc7))
* **deps-dev:** bump symfony/yaml from 5.4.53 to 5.4.54 in /plugins/wp-graphql-smart-cache ([#4598](https://github.com/wp-graphql/wp-graphql/issues/4598)) ([0b0bca9](https://github.com/wp-graphql/wp-graphql/commit/0b0bca99609c7a0c7c3e175e3cbebed13ccc3cb6))
* **smart-cache:** stop purging a user's cached data on every login and logout ([#4671](https://github.com/wp-graphql/wp-graphql/issues/4671)) ([a49950a](https://github.com/wp-graphql/wp-graphql/commit/a49950a2af7bd5de0a5470458a71642640877dcb))

## [2.3.4](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.3.3...wp-graphql-smart-cache/v2.3.4) (2026-10-21)


### Bug Fixes

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.22.2 to 2.23.1 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group across 1 directory ([#4348](https://github.com/wp-graphql/wp-graphql/issues/4348)) ([6ea8166](https://github.com/wp-graphql/wp-graphql/commit/6ea816659e54c43946e7c832bced71e6c6f855bc))
* **deps:** bump appsero/client from 2.0.6 to 2.0.7 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-patch group ([#4495](https://github.com/wp-graphql/wp-graphql/issues/4495)) ([2b63596](https://github.com/wp-graphql/wp-graphql/commit/2b635966c98a0ac8a50c4347a457f5151341c4e1))
* **smart-cache:** don't store response extensions in the object cache ([#4501](https://github.com/wp-graphql/wp-graphql/issues/4501)) ([98416b6](https://github.com/wp-graphql/wp-graphql/commit/98416b652653a617f14fbb58044be68cae0672c5))
* **smart-cache:** withhold saved-document settings from restricted views ([#4479](https://github.com/wp-graphql/wp-graphql/issues/4479)) ([6caeed3](https://github.com/wp-graphql/wp-graphql/commit/6caeed3068b593df5572d2cafd82e48cc671c7fd))

## [2.3.3](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.3.2...wp-graphql-smart-cache/v2.3.3) (2026-10-13)


### Bug Fixes

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.20.0 to 2.22.2 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4322](https://github.com/wp-graphql/wp-graphql/issues/4322)) ([40074f2](https://github.com/wp-graphql/wp-graphql/commit/40074f261d8f841fc47d337d60bdc0597a3d20d7))
* **smart-cache:** allow filtering the GraphQL query cache key ([#4389](https://github.com/wp-graphql/wp-graphql/issues/4389)) ([a25b6c1](https://github.com/wp-graphql/wp-graphql/commit/a25b6c1ebf1adc5270d5a512c6e0c33793b03ac4))
* **smart-cache:** apply persisted query grants to authenticated users ([GHSA-vcpc-35rg-68xw](https://github.com/wp-graphql/wp-graphql/security/advisories/GHSA-vcpc-35rg-68xw)) ([f0ade2d](https://github.com/wp-graphql/wp-graphql/commit/f0ade2dd8a64f4071c88d3ef1c5dda3d746b67ac))
* **smart-cache:** bound automatically registered query documents ([GHSA-5p5r-f66g-r4vp](https://github.com/wp-graphql/wp-graphql/security/advisories/GHSA-5p5r-f66g-r4vp)) ([80c021c](https://github.com/wp-graphql/wp-graphql/commit/80c021c42f4d4969e1b41760a08b4faf3c544a9e))
* **smart-cache:** identify saved documents by the query they hold, not their slug ([#4374](https://github.com/wp-graphql/wp-graphql/issues/4374)) ([2e47c4d](https://github.com/wp-graphql/wp-graphql/commit/2e47c4d7dc7c57a39ade8280c6735b290883283b))
* **smart-cache:** never advertise an error response as cacheable ([#4390](https://github.com/wp-graphql/wp-graphql/issues/4390)) ([87ee76f](https://github.com/wp-graphql/wp-graphql/commit/87ee76f78daf2844471b8d186e80283ff1864faa))

## [2.3.2](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.3.1...wp-graphql-smart-cache/v2.3.2) (2026-09-15)


### Bug Fixes

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.18.0 to 2.19.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4197](https://github.com/wp-graphql/wp-graphql/issues/4197)) ([b62cf1b](https://github.com/wp-graphql/wp-graphql/commit/b62cf1b54a0151806c347ff29144e59fb0051ddf))
* **deps-dev:** bump axepress/wp-graphql-stubs from 2.19.0 to 2.20.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group ([#4241](https://github.com/wp-graphql/wp-graphql/issues/4241)) ([d85beb4](https://github.com/wp-graphql/wp-graphql/commit/d85beb4c2076c72330a0dbf4ca8a0d7bb77a0772))
* **smart-cache:** allow a max-age of 0 on saved documents ([#4319](https://github.com/wp-graphql/wp-graphql/issues/4319)) ([99bfefa](https://github.com/wp-graphql/wp-graphql/commit/99bfefa4f74cdc603d06a6bc2f37c7347dda8eaa))
* **smart-cache:** prevent a fatal error on option updates when WPGraphQL core is older than 2.18.0 ([#4333](https://github.com/wp-graphql/wp-graphql/issues/4333)) ([e6c32ef](https://github.com/wp-graphql/wp-graphql/commit/e6c32efdfe4e941297ffb90adb99033a0918bec7))
* **smart-cache:** require persisted query ids to match the query hash and add an audit of stored documents (GHSA-r844-6gqh-59qj) ([#4332](https://github.com/wp-graphql/wp-graphql/issues/4332)) ([2a21127](https://github.com/wp-graphql/wp-graphql/commit/2a21127b4d4097123f2e72038368d6b7aa370b93))

## [2.3.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.3.0...wp-graphql-smart-cache/v2.3.1) (2026-08-18)


### Bug Fixes

* **deps-dev:** bump axepress/wp-graphql-stubs from 2.6.0 to 2.18.0 in /plugins/wp-graphql-smart-cache in the wp-graphql-smart-cache-composer-dev-minor-patch group across 1 directory ([#4134](https://github.com/wp-graphql/wp-graphql/issues/4134)) ([cabf4b2](https://github.com/wp-graphql/wp-graphql/commit/cabf4b2207085a6170396111b7ce36a78a84d6b6))
* **deps-dev:** bump guzzlehttp/guzzle from 7.15.1 to 7.15.3 in /plugins/wp-graphql-smart-cache ([#4176](https://github.com/wp-graphql/wp-graphql/issues/4176)) ([ec42130](https://github.com/wp-graphql/wp-graphql/commit/ec421308ef97a8a4b92230b60a0d229dfbd4ca9c))
* **deps-dev:** bump squizlabs/php_codesniffer from 3.13.5 to 3.13.6 in /plugins/wp-graphql-smart-cache ([#4178](https://github.com/wp-graphql/wp-graphql/issues/4178)) ([a01c6fe](https://github.com/wp-graphql/wp-graphql/commit/a01c6fea2e0a2a092900e0cb70f1e7d1db9a4f52))
* **wp-graphql-smart-cache:** save admin-authored documents with the content-hash slug ([#4017](https://github.com/wp-graphql/wp-graphql/issues/4017)) ([5ee38af](https://github.com/wp-graphql/wp-graphql/commit/5ee38af9cd9b4854282166005872ba4db49f0a87))

## [2.3.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.2.2...wp-graphql-smart-cache/v2.3.0) (2026-07-23)


### New Features

* **settings:** support per-entry config in the normalized settings map ([#4049](https://github.com/wp-graphql/wp-graphql/issues/4049)) ([b78d6dc](https://github.com/wp-graphql/wp-graphql/commit/b78d6dcc1c223daa73fea36528ef028ee8427fae))
* **smart-cache:** invalidate settings-group caches on option updates ([#4095](https://github.com/wp-graphql/wp-graphql/issues/4095)) ([edbc733](https://github.com/wp-graphql/wp-graphql/commit/edbc733a73a47bdf25ace793c5f552efd36148f3))


### Bug Fixes

* **deps-dev:** bump guzzlehttp/guzzle from 7.12.1 to 7.15.1 in /plugins/wp-graphql-smart-cache ([#4100](https://github.com/wp-graphql/wp-graphql/issues/4100)) ([60a2fa0](https://github.com/wp-graphql/wp-graphql/commit/60a2fa01899eb8d6702f4460c96c91eefc76e636))

## [2.2.2](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.2.1...wp-graphql-smart-cache/v2.2.2) (2026-06-29)


### Bug Fixes

* **deps-dev:** bump guzzlehttp/guzzle from 7.10.0 to 7.12.1 in /plugins/wp-graphql-smart-cache ([#3985](https://github.com/wp-graphql/wp-graphql/issues/3985)) ([6699b8f](https://github.com/wp-graphql/wp-graphql/commit/6699b8ffd317de212d67076408be466684b4167d))
* **deps-dev:** bump guzzlehttp/psr7 from 2.11.0 to 2.12.1 in /plugins/wp-graphql-smart-cache ([#3987](https://github.com/wp-graphql/wp-graphql/issues/3987)) ([cb57143](https://github.com/wp-graphql/wp-graphql/commit/cb571436ffebd933fb86bb91ad31c36d0d37f486))
* **deps-dev:** bump guzzlehttp/psr7 from 2.8.0 to 2.11.0 in /plugins/wp-graphql-smart-cache ([#3927](https://github.com/wp-graphql/wp-graphql/issues/3927)) ([f21d46f](https://github.com/wp-graphql/wp-graphql/commit/f21d46fe516cfd63d58dd2febc47012d292819ce))
* support WordPress 7.0 in the integration test matrix ([#3960](https://github.com/wp-graphql/wp-graphql/issues/3960)) ([391e7d3](https://github.com/wp-graphql/wp-graphql/commit/391e7d3fa02085f1905e87c2091bb025885dc6b6))

## [2.2.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.2.0...wp-graphql-smart-cache/v2.2.1) (2026-06-04)


### Bug Fixes

* **deps-dev:** bump symfony/dom-crawler from 5.4.48 to 5.4.52 in /plugins/wp-graphql-smart-cache ([#3856](https://github.com/wp-graphql/wp-graphql/issues/3856)) ([a76bc01](https://github.com/wp-graphql/wp-graphql/commit/a76bc01a42b97505368ca2bae85db40fbc32241e))
* **deps-dev:** bump symfony/yaml from 5.4.45 to 5.4.53 in /plugins/wp-graphql-smart-cache ([#3860](https://github.com/wp-graphql/wp-graphql/issues/3860)) ([bcd0c0d](https://github.com/wp-graphql/wp-graphql/commit/bcd0c0d8f4d0f0c92debcc781eb1bcd3c465305d))
* guard null content when regenerating document hash on updateGraphqlDocument ([#3879](https://github.com/wp-graphql/wp-graphql/issues/3879)) ([95c732b](https://github.com/wp-graphql/wp-graphql/commit/95c732b5f305a541aeb94952d508fae1ac26f566))

## [2.2.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.1.0...wp-graphql-smart-cache/v2.2.0) (2026-05-08)


### New Features

* support on-demand revalidation via graphql_purge ([#3810](https://github.com/wp-graphql/wp-graphql/issues/3810)) ([6c1d176](https://github.com/wp-graphql/wp-graphql/commit/6c1d17685d2d20428d41d67debe911e09e8597ea))

## [2.1.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql-smart-cache/v2.0.1...wp-graphql-smart-cache/v2.1.0) (2026-04-23)


### New Features

* import WPGraphQL IDE into monorepo ([#3542](https://github.com/wp-graphql/wp-graphql/issues/3542)) ([e7c1e33](https://github.com/wp-graphql/wp-graphql/commit/e7c1e336ee82e8fe020ca5d6052fa9d330185387))
* **telemetry:** mirror Appsero insights to telemetry.wpgraphql.com ([#3785](https://github.com/wp-graphql/wp-graphql/issues/3785)) ([bd0c310](https://github.com/wp-graphql/wp-graphql/commit/bd0c310147b7129a74dc9619d11fdf8d3f0d1975))


### Bug Fixes

* resolve post by percent-encoded slug/URI when post_name is stored encoded ([#3582](https://github.com/wp-graphql/wp-graphql/issues/3582)) ([#3611](https://github.com/wp-graphql/wp-graphql/issues/3611)) ([a473d9b](https://github.com/wp-graphql/wp-graphql/commit/a473d9b9e6dc1bdf4350f6ea5f6847b769d42ea5))
