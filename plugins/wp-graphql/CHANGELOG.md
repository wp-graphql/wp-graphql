# Changelog

## [2.33.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.32.0...wp-graphql/v2.33.0) (2026-12-31)


### New Features

* **deps:** bump the npm-prod-minor-patch group with 4 updates ([#4853](https://github.com/wp-graphql/wp-graphql/issues/4853)) ([d95042c](https://github.com/wp-graphql/wp-graphql/commit/d95042c44ee0d7ec891b68d2114d627512e54a75))


### Bug Fixes

* **mutations:** pass updateComment as the mutation name to graphql_comment_insert_post_args ([#4874](https://github.com/wp-graphql/wp-graphql/issues/4874)) ([c425258](https://github.com/wp-graphql/wp-graphql/commit/c42525810f27cce42e178b4d8505df6b34bab529))
* purge Smart Cache responses for taxonomies registered as an interface or union ([#4868](https://github.com/wp-graphql/wp-graphql/issues/4868)) ([247a102](https://github.com/wp-graphql/wp-graphql/commit/247a1023502b0fc04de1e3c7d697d0c56a756f81))


### Performance Improvements

* cache empty interface lists in getInterfaces() ([#4871](https://github.com/wp-graphql/wp-graphql/issues/4871)) ([e1f4c1c](https://github.com/wp-graphql/wp-graphql/commit/e1f4c1c32925b6e9b358e180b89b90fd998814f0))

## [2.32.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.31.0...wp-graphql/v2.32.0) (2026-12-18)


### New Features

* **deps:** bump @wordpress/element from 9.0.0 to 10.1.0 ([#4804](https://github.com/wp-graphql/wp-graphql/issues/4804)) ([72d8380](https://github.com/wp-graphql/wp-graphql/commit/72d8380af12d94d52f910f51da0bfb66e4c51a6d))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 13 updates ([#4822](https://github.com/wp-graphql/wp-graphql/issues/4822)) ([32c9a33](https://github.com/wp-graphql/wp-graphql/commit/32c9a33120fa0b32abdf25dcc3fc206f90f60628))
* **settings:** check AI provider API keys in updateSettings like the REST API ([#4796](https://github.com/wp-graphql/wp-graphql/issues/4796)) ([50c72bf](https://github.com/wp-graphql/wp-graphql/commit/50c72bff5494153edaf050bb205c0ff8010a0563))


### Bug Fixes

* **deps-dev:** bump @wordpress/babel-preset-default from 9.0.0 to 10.1.0 ([#4802](https://github.com/wp-graphql/wp-graphql/issues/4802)) ([e2a1c14](https://github.com/wp-graphql/wp-graphql/commit/e2a1c149526f4f84b8c9b1a9e5997e8c42b894fa))
* **deps-dev:** bump PHPStan to 2.4 and fix the errors it reports ([#4819](https://github.com/wp-graphql/wp-graphql/issues/4819)) ([4791aa1](https://github.com/wp-graphql/wp-graphql/commit/4791aa17fff6d6aee71095c05fb09e5c3fc2051e))
* **deps-dev:** bump the npm dev group, with the @wordpress/env patch regenerated ([#4821](https://github.com/wp-graphql/wp-graphql/issues/4821)) ([42e2b0d](https://github.com/wp-graphql/wp-graphql/commit/42e2b0d3f8961ee3d9111978e1b82f209cf09d23))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 3 updates ([#4826](https://github.com/wp-graphql/wp-graphql/issues/4826)) ([55434a7](https://github.com/wp-graphql/wp-graphql/commit/55434a7e97ff8e0fe336d2add8a3ef84ce9a46d6))
* **deps:** bump webonyx/graphql-php to 15.52.5 ([#4828](https://github.com/wp-graphql/wp-graphql/issues/4828)) ([756d521](https://github.com/wp-graphql/wp-graphql/commit/756d521100479a259dd3ee8a8a32b81deca3ab49))
* let node(id:) return menu items ([#4790](https://github.com/wp-graphql/wp-graphql/issues/4790)) ([d242554](https://github.com/wp-graphql/wp-graphql/commit/d24255408497c88dcace1611d0f7250ad53c820a))
* purge Smart Cache responses for post types registered as an interface or union ([#4805](https://github.com/wp-graphql/wp-graphql/issues/4805)) ([17c337c](https://github.com/wp-graphql/wp-graphql/commit/17c337cfd39e9c05b5e8d822894e74a07141f684))
* resolve concrete types for interface and union taxonomies ([#4795](https://github.com/wp-graphql/wp-graphql/issues/4795)) ([141e4f7](https://github.com/wp-graphql/wp-graphql/commit/141e4f7453e469be224d6967215d3016e2f7705d))
* restoreComment no longer moves an approved comment that is not in the trash to pending ([#4842](https://github.com/wp-graphql/wp-graphql/issues/4842)) ([4624127](https://github.com/wp-graphql/wp-graphql/commit/4624127ec4baa07790dcb780d8831d3df3e1f2ed))
* **restoreComment:** return an error when the comment does not exist or cannot be restored ([#4824](https://github.com/wp-graphql/wp-graphql/issues/4824)) ([467b4b0](https://github.com/wp-graphql/wp-graphql/commit/467b4b07c911b9158277d524d45e55e6dbb3bd91))
* support WordPress 7.2 in the test matrix and Tested up to headers ([#4830](https://github.com/wp-graphql/wp-graphql/issues/4830)) ([cccaa33](https://github.com/wp-graphql/wp-graphql/commit/cccaa33c0d40c7ca3d74643623b1ca19c842f484))

## [2.31.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.30.0...wp-graphql/v2.31.0) (2026-12-15)


### New Features

* add RootQuery commentAuthor and commentAuthors entry points ([#4692](https://github.com/wp-graphql/wp-graphql/issues/4692)) ([49e35af](https://github.com/wp-graphql/wp-graphql/commit/49e35afdfc3afeec9f119ad4e67f4710d731c084))


### Bug Fixes

* return an error when a mutation gets an ID for a different kind of object ([#4793](https://github.com/wp-graphql/wp-graphql/issues/4793)) ([5bc7cbc](https://github.com/wp-graphql/wp-graphql/commit/5bc7cbc00720bd66f2926c76a4edf3b81d8b6793))
* return null when a query field gets a global ID for a different kind of object ([#4789](https://github.com/wp-graphql/wp-graphql/issues/4789)) ([eb88a36](https://github.com/wp-graphql/wp-graphql/commit/eb88a362409bedd8aa3e0b3e0338b6b2d4e72b70))

## [2.30.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.29.0...wp-graphql/v2.30.0) (2026-12-04)


### New Features

* add Model::from_global_id() to decode a global ID of the model's own type ([#4786](https://github.com/wp-graphql/wp-graphql/issues/4786)) ([a4800c1](https://github.com/wp-graphql/wp-graphql/commit/a4800c17127a62d1f1094a06e9a6cbc1f352f16e))
* **deps:** bump @wordpress/api-fetch from 7.57.0 to 8.0.0 ([#4753](https://github.com/wp-graphql/wp-graphql/issues/4753)) ([e924be4](https://github.com/wp-graphql/wp-graphql/commit/e924be45a84d0b97a0010d41fd1be326b949fcd3))
* **deps:** bump @wordpress/hooks from 4.57.0 to 5.0.0 ([#4772](https://github.com/wp-graphql/wp-graphql/issues/4772)) ([52c47b5](https://github.com/wp-graphql/wp-graphql/commit/52c47b54bca378a69feb1b871614c28b1e6cdf97))
* **deps:** bump @wordpress/i18n from 6.30.0 to 7.0.0 ([#4771](https://github.com/wp-graphql/wp-graphql/issues/4771)) ([3d6ea55](https://github.com/wp-graphql/wp-graphql/commit/3d6ea556b2c8990b1105615fe693af0e54bade36))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 3 updates ([#4770](https://github.com/wp-graphql/wp-graphql/issues/4770)) ([3560a90](https://github.com/wp-graphql/wp-graphql/commit/3560a90322f2ca2830f8357d9c13c466f3da2fb7))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 6 updates ([#4750](https://github.com/wp-graphql/wp-graphql/issues/4750)) ([f00a235](https://github.com/wp-graphql/wp-graphql/commit/f00a2354f3e153665e610a88db47212b2ca69706))


### Bug Fixes

* apply a comment's visibility to its author ([#4787](https://github.com/wp-graphql/wp-graphql/issues/4787)) ([e9f57bd](https://github.com/wp-graphql/wp-graphql/commit/e9f57bd0a516321e11f66a7fc2732fe134d62074))
* **deps-dev:** bump @wordpress/env from 11.17.0 to 12.0.0 ([#4752](https://github.com/wp-graphql/wp-graphql/issues/4752)) ([4251596](https://github.com/wp-graphql/wp-graphql/commit/4251596745ad7101ccd35c187a5936571c8c1661))
* **deps-dev:** bump phpcompatibility/phpcompatibility-wp from 3.0.0-alpha2 to 3.0.0-alpha3 in /plugins/wp-graphql ([#4746](https://github.com/wp-graphql/wp-graphql/issues/4746)) ([a072660](https://github.com/wp-graphql/wp-graphql/commit/a0726604612a903df2cebf211bcc4cfeb5d90e26))
* **deps-dev:** bump phpstan/phpstan from 2.3.5 to 2.3.6 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#4743](https://github.com/wp-graphql/wp-graphql/issues/4743)) ([47d60c0](https://github.com/wp-graphql/wp-graphql/commit/47d60c0aa99aeb3e8ee5b90bf1d300e46a006f3f))
* **deps-dev:** bump phpstan/phpstan from 2.3.6 to 2.3.7 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#4767](https://github.com/wp-graphql/wp-graphql/issues/4767)) ([a9c9deb](https://github.com/wp-graphql/wp-graphql/commit/a9c9deb02377080b1e18e7a2c790e840eae543fa))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 8 updates ([#4748](https://github.com/wp-graphql/wp-graphql/issues/4748)) ([91c7549](https://github.com/wp-graphql/wp-graphql/commit/91c7549e36fafad5b74213324bbff256ff9d0abf))
* **deps-dev:** bump the npm-dev-minor-patch group with 3 updates ([#4768](https://github.com/wp-graphql/wp-graphql/issues/4768)) ([9b29dee](https://github.com/wp-graphql/wp-graphql/commit/9b29deecd983c54a3bf27ca2b32eaf5be6550adb))
* **deps-dev:** upgrade @wordpress/scripts from 27.9.0 to 37.2.0 ([#4778](https://github.com/wp-graphql/wp-graphql/issues/4778)) ([702b63c](https://github.com/wp-graphql/wp-graphql/commit/702b63c7ebb94780b70cfd2bfd5f9f5cd54ad5e0))
* resolve concrete types for interface and union post types ([#4774](https://github.com/wp-graphql/wp-graphql/issues/4774)) ([51178fb](https://github.com/wp-graphql/wp-graphql/commit/51178fb446a214ffa016662d099f0135f7bd4585))

## [2.29.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.28.0...wp-graphql/v2.29.0) (2026-11-19)


### New Features

* add a Data Sharing settings tab for usage data opt-ins ([#4697](https://github.com/wp-graphql/wp-graphql/issues/4697)) ([9327632](https://github.com/wp-graphql/wp-graphql/commit/93276321d472f6ac5afd36dda98b2a5e92722b3d))
* add email updates to the Data Sharing tab and its opt-in notice ([#4708](https://github.com/wp-graphql/wp-graphql/issues/4708)) ([4f051fa](https://github.com/wp-graphql/wp-graphql/commit/4f051fa56aa6513280ccefb05274845d47267221))
* add TypeRegistry::has_registered_field() to check a field name before a type is built ([#4728](https://github.com/wp-graphql/wp-graphql/issues/4728)) ([63aca70](https://github.com/wp-graphql/wp-graphql/commit/63aca70ddd79179becbc46526b132e5edd1abf17))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 6 updates ([#4715](https://github.com/wp-graphql/wp-graphql/issues/4715)) ([4e9e782](https://github.com/wp-graphql/wp-graphql/commit/4e9e782020fc644b1bb8c2893b88b339600bf334))
* leave the admin email and an administrator's name out of the usage data copy sent to telemetry.wpgraphql.com ([#4707](https://github.com/wp-graphql/wp-graphql/issues/4707)) ([154dade](https://github.com/wp-graphql/wp-graphql/commit/154dadedcdcdb1998bd00a3cbab353f4f500d944))


### Bug Fixes

* **deps-dev:** bump @wordpress/babel-preset-default from 8.56.0 to 9.0.0 ([#4689](https://github.com/wp-graphql/wp-graphql/issues/4689)) ([c7dd0c1](https://github.com/wp-graphql/wp-graphql/commit/c7dd0c1913bb9575a18b715f5ee07f8cead49f3a))
* **deps-dev:** bump phpstan/phpstan from 2.3.4 to 2.3.5 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#4718](https://github.com/wp-graphql/wp-graphql/issues/4718)) ([a0f7101](https://github.com/wp-graphql/wp-graphql/commit/a0f7101d30cd59b55fd55cef373aaaa0ed98d740))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 8 updates ([#4714](https://github.com/wp-graphql/wp-graphql/issues/4714)) ([de15e14](https://github.com/wp-graphql/wp-graphql/commit/de15e141b5c05737cfd981f19e06b07801e1640e))
* **deps-dev:** bump the wp-graphql-composer-dev-minor-patch group in /plugins/wp-graphql with 2 updates ([#4684](https://github.com/wp-graphql/wp-graphql/issues/4684)) ([257689b](https://github.com/wp-graphql/wp-graphql/commit/257689baa6fcc0a7d903f87878258f140dd9203e))
* **mutations:** handle failed and disabled password reset emails ([#4680](https://github.com/wp-graphql/wp-graphql/issues/4680)) ([cc28bd0](https://github.com/wp-graphql/wp-graphql/commit/cc28bd0983e18ed393acdfce97c02ae35039e61d))
* **mutations:** save empty values in post and term mutations ([#4679](https://github.com/wp-graphql/wp-graphql/issues/4679)) ([3aa82ad](https://github.com/wp-graphql/wp-graphql/commit/3aa82ad78b762034c3a4f051564f1dc546a2eea5))
* **mutations:** stop updateMediaItem erasing fields left out of the input ([#4678](https://github.com/wp-graphql/wp-graphql/issues/4678)) ([f941abd](https://github.com/wp-graphql/wp-graphql/commit/f941abd09c5647331d7d71b19c84aa54a60c5fe1))
* say that email updates include occasional product news ([#4733](https://github.com/wp-graphql/wp-graphql/issues/4733)) ([0d52c76](https://github.com/wp-graphql/wp-graphql/commit/0d52c764fafce54e676f207891519e0223644ec2))
* stop calling descriptions that name a PHP function ([#4717](https://github.com/wp-graphql/wp-graphql/issues/4717)) ([8a7e017](https://github.com/wp-graphql/wp-graphql/commit/8a7e017ac2661c8c66a4943217821f243ae01887))
* stop escaping quotes in settings section descriptions ([#4699](https://github.com/wp-graphql/wp-graphql/issues/4699)) ([f974205](https://github.com/wp-graphql/wp-graphql/commit/f974205a9c25394a0bd3a0d4d1b3d1c886d4668d))
* translate the Extensions page descriptions and Smart Cache setting labels ([#4730](https://github.com/wp-graphql/wp-graphql/issues/4730)) ([382292c](https://github.com/wp-graphql/wp-graphql/commit/382292c389b9eb5bdbc80707a40e1146009c9b10))

## [2.28.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.27.1...wp-graphql/v2.28.0) (2026-11-11)


### New Features

* give resolvers the right current post, term or user, and restore global state afterward ([#4575](https://github.com/wp-graphql/wp-graphql/issues/4575)) ([72d1786](https://github.com/wp-graphql/wp-graphql/commit/72d17860f9e61d65824b28ad8d806500dde49387))

## [2.27.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.27.0...wp-graphql/v2.27.1) (2026-11-11)


### Bug Fixes

* require edit_others_posts to read other users' posts in any non-public status ([#4702](https://github.com/wp-graphql/wp-graphql/issues/4702)) ([b949a31](https://github.com/wp-graphql/wp-graphql/commit/b949a3145cf214cb437ba74339a993e2d4bdc559))

## [2.27.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.26.2...wp-graphql/v2.27.0) (2026-11-10)


### New Features

* add hasPublishedContent user connection arg and deprecate hasPublishedPosts ([#4612](https://github.com/wp-graphql/wp-graphql/issues/4612)) ([6d1f8cb](https://github.com/wp-graphql/wp-graphql/commit/6d1f8cb438611052af0a0e031d33748d16e8c7be))
* **mutations:** add graphql_term_object_mutation_update_additional_data action ([#4623](https://github.com/wp-graphql/wp-graphql/issues/4623)) ([003ad7b](https://github.com/wp-graphql/wp-graphql/commit/003ad7bb1af1ea9104ae1bcdef9e23e490c2d282))
* preview the post format from the preview context ([#4617](https://github.com/wp-graphql/wp-graphql/issues/4617)) ([04565bb](https://github.com/wp-graphql/wp-graphql/commit/04565bb122a25683c4ff600d5edb49463de02371))


### Bug Fixes

* **mutations:** pass updateComment as the mutation name when updating a comment ([#4625](https://github.com/wp-graphql/wp-graphql/issues/4625)) ([895591d](https://github.com/wp-graphql/wp-graphql/commit/895591d47d02d2c03fcabc5f2609c5efb64b19ab))
* only show deactivation feedback when usage tracking is opted in ([#4655](https://github.com/wp-graphql/wp-graphql/issues/4655)) ([8baf10b](https://github.com/wp-graphql/wp-graphql/commit/8baf10bce02ad425969814db19d49d233efbbc79))

## [2.26.2](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.26.1...wp-graphql/v2.26.2) (2026-11-05)


### Bug Fixes

* return no results for malformed connection cursors ([#4613](https://github.com/wp-graphql/wp-graphql/issues/4613)) ([4bfdecb](https://github.com/wp-graphql/wp-graphql/commit/4bfdecb0bd92a47e92aed91e7e26c5e7ee578a83))

## [2.26.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.26.0...wp-graphql/v2.26.1) (2026-11-03)


### Bug Fixes

* **deps-dev:** bump the wp-graphql-composer-dev-minor-patch group in /plugins/wp-graphql with 2 updates ([#4630](https://github.com/wp-graphql/wp-graphql/issues/4630)) ([c78e619](https://github.com/wp-graphql/wp-graphql/commit/c78e61959fe4d081409b472cbc8a04e4dbe9adc7))
* **deps:** bump webonyx/graphql-php from 15.38.1 to 15.39.0 in /plugins/wp-graphql ([#4633](https://github.com/wp-graphql/wp-graphql/issues/4633)) ([16729d1](https://github.com/wp-graphql/wp-graphql/commit/16729d1a85033af333d96648a8bf0565d2acaabf))
* limit comment connection filters and counts to comments the requester can see ([#4642](https://github.com/wp-graphql/wp-graphql/issues/4642)) ([505ba4d](https://github.com/wp-graphql/wp-graphql/commit/505ba4d2314da19cd4b60ecff2854f0acd6c445f))
* require manage_options to read settings exposed only through the REST API ([#4641](https://github.com/wp-graphql/wp-graphql/issues/4641)) ([fbd40fd](https://github.com/wp-graphql/wp-graphql/commit/fbd40fd7e4197881b1e2932342a93d97b5b4b70b))

## [2.26.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.25.0...wp-graphql/v2.26.0) (2026-10-29)


### New Features

* add Site Health recommendations for WPGraphQL security settings ([#4536](https://github.com/wp-graphql/wp-graphql/issues/4536)) ([75d5d1b](https://github.com/wp-graphql/wp-graphql/commit/75d5d1b8d0360a029610948499d1c6c37330bca7))
* add static to_global_id() helper to models ([#4586](https://github.com/wp-graphql/wp-graphql/issues/4586)) ([6a0a9d6](https://github.com/wp-graphql/wp-graphql/commit/6a0a9d6d883931b13645f061eba4ecad6b292a94))
* **deps:** bump the npm-prod-minor-patch group with 6 updates ([#4592](https://github.com/wp-graphql/wp-graphql/issues/4592)) ([22810df](https://github.com/wp-graphql/wp-graphql/commit/22810dff5e483e594a4170bd31d32c68c820da7f))
* let sites opt out of usage tracking from settings ([#4508](https://github.com/wp-graphql/wp-graphql/issues/4508)) ([0e61787](https://github.com/wp-graphql/wp-graphql/commit/0e61787e1278219ee3794e48e6be25c3635610d0))


### Bug Fixes

* **deps-dev:** bump symfony/yaml from 5.4.53 to 5.4.54 in /plugins/wp-graphql ([#4599](https://github.com/wp-graphql/wp-graphql/issues/4599)) ([1fc8e45](https://github.com/wp-graphql/wp-graphql/commit/1fc8e458a66d83b8bfb40d1c46ba83ddbce6cf6d))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 4 updates ([#4601](https://github.com/wp-graphql/wp-graphql/issues/4601)) ([e877515](https://github.com/wp-graphql/wp-graphql/commit/e877515f918f5b00127e44b8020b43bfebf44b49))
* **deps-dev:** bump the npm-dev-minor-patch group with 8 updates ([#4591](https://github.com/wp-graphql/wp-graphql/issues/4591)) ([bb3c381](https://github.com/wp-graphql/wp-graphql/commit/bb3c3814c87043c18d5f98982310baab6dd46b78))
* show a readable error when installing or activating an extension fails ([#4568](https://github.com/wp-graphql/wp-graphql/issues/4568)) ([67aab29](https://github.com/wp-graphql/wp-graphql/commit/67aab29e5c17154c80486101c065d06fce3b927d))

## [2.25.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.24.2...wp-graphql/v2.25.0) (2026-10-20)


### New Features

* **deps:** bump the npm-prod-minor-patch group across 1 directory with 13 updates ([#4490](https://github.com/wp-graphql/wp-graphql/issues/4490)) ([1e1e053](https://github.com/wp-graphql/wp-graphql/commit/1e1e053ff4812f26382302f2e1216a7bebfcb920))


### Bug Fixes

* **deps-dev:** bump the npm-dev-minor-patch group with 3 updates ([#4496](https://github.com/wp-graphql/wp-graphql/issues/4496)) ([e40129a](https://github.com/wp-graphql/wp-graphql/commit/e40129a59b66663fb68ef3eb4073e65131043f89))
* **deps-dev:** bump the npm-dev-minor-patch group, with the @wordpress/env patch regenerated ([#4478](https://github.com/wp-graphql/wp-graphql/issues/4478)) ([077b164](https://github.com/wp-graphql/wp-graphql/commit/077b1640a726546a65d6fced7ac7ab303f272249))
* **deps-dev:** bump the wp-graphql-composer-dev-minor-patch group across 1 directory with 2 updates ([#4392](https://github.com/wp-graphql/wp-graphql/issues/4392)) ([d212c8e](https://github.com/wp-graphql/wp-graphql/commit/d212c8ee9f5a9cdaebd18e9fdcf450b053e1cb10))
* **deps:** bump the wp-graphql-composer-patch group across 1 directory with 2 updates ([#4502](https://github.com/wp-graphql/wp-graphql/issues/4502)) ([fa8239b](https://github.com/wp-graphql/wp-graphql/commit/fa8239bc4bfdd5048fd2c222f5fd8043e95716b3))
* **deps:** bump webonyx/graphql-php from 15.37.2 to 15.37.3 in /plugins/wp-graphql in the wp-graphql-composer-patch group ([#4432](https://github.com/wp-graphql/wp-graphql/issues/4432)) ([a008844](https://github.com/wp-graphql/wp-graphql/commit/a008844138f74a5ccd97c84bf65ba1a0b22a4ad5))
* **deps:** bump webonyx/graphql-php from 15.37.3 to 15.38.0 in /plugins/wp-graphql ([#4492](https://github.com/wp-graphql/wp-graphql/issues/4492)) ([79a0f78](https://github.com/wp-graphql/wp-graphql/commit/79a0f78924b5c2d285748a8ca33554df59e8473c))
* **graphql:** run WordPress' moderation filter on edited comments ([#4476](https://github.com/wp-graphql/wp-graphql/issues/4476)) ([9dee309](https://github.com/wp-graphql/wp-graphql/commit/9dee3092ff530815b1a8ab0b276e87e0ff9a81b0))

## [2.24.2](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.24.1...wp-graphql/v2.24.2) (2026-10-16)


### Bug Fixes

* **media:** reject the local-use NAT64 prefix, and fail closed on a failed AAAA lookup ([#4460](https://github.com/wp-graphql/wp-graphql/issues/4460)) ([c4d1226](https://github.com/wp-graphql/wp-graphql/commit/c4d1226b1a47bc85d5ffe400c625838707f578a3))
* **mutations:** check the capability before looking up the target, in four more mutations ([#4461](https://github.com/wp-graphql/wp-graphql/issues/4461)) ([70dbdc3](https://github.com/wp-graphql/wp-graphql/commit/70dbdc31d16e44d87b465fb47f1f3401247676b8))
* **mutations:** keep a comment's stored byline when only its content is edited ([#4458](https://github.com/wp-graphql/wp-graphql/issues/4458)) ([974abe9](https://github.com/wp-graphql/wp-graphql/commit/974abe98be8325891f7761221af31f39b39ebde9))
* **mutations:** stop comment mutations telling logged-in callers which comment IDs exist ([#4459](https://github.com/wp-graphql/wp-graphql/issues/4459)) ([bb4f778](https://github.com/wp-graphql/wp-graphql/commit/bb4f778cae04f60c40bbcb1c80bed4faf91ad836))
* **release:** stop release-please rewriting changelog entries that name its annotations ([#4450](https://github.com/wp-graphql/wp-graphql/issues/4450)) ([eec042b](https://github.com/wp-graphql/wp-graphql/commit/eec042b714db16e6f6800b7cedbd4b25651219de))

## [2.24.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.24.0...wp-graphql/v2.24.1) (2026-10-15)


### Bug Fixes

* **media:** reject internal IPv6 addresses written with a dotted-quad tail ([#4451](https://github.com/wp-graphql/wp-graphql/issues/4451)) ([692d43e](https://github.com/wp-graphql/wp-graphql/commit/692d43e7f713542c3b882129ddef23e22e3651eb))
* **media:** reject IPv6 forms that carry an internal IPv4 address (GHSA-3j5r-mp5g-4wrw) ([#4446](https://github.com/wp-graphql/wp-graphql/issues/4446)) ([65f5324](https://github.com/wp-graphql/wp-graphql/commit/65f5324e2c780b1ed65f779b14e34945241eec76))
* **models:** require edit_others_posts to read someone else's trashed content (GHSA-rq5q-mc8v-w8pq) ([#4440](https://github.com/wp-graphql/wp-graphql/issues/4440)) ([ba57a6f](https://github.com/wp-graphql/wp-graphql/commit/ba57a6fa266c50d49f836bb7e3a9b3a62ecf5d99))
* **mutations:** check the capability before looking up the target (GHSA-r7m4-3v6c-3435) ([#4443](https://github.com/wp-graphql/wp-graphql/issues/4443)) ([3fb1904](https://github.com/wp-graphql/wp-graphql/commit/3fb1904acff4df00287ef6278fe40438d276a9f9))
* **mutations:** check the target post before creating a comment (GHSA-4vgv-vvxr-9fh9) ([#4441](https://github.com/wp-graphql/wp-graphql/issues/4441)) ([b9da32b](https://github.com/wp-graphql/wp-graphql/commit/b9da32bd8e6025e19a9b04acaa129978eba71177))
* **mutations:** limit password reset emails to one per request (GHSA-f5f8-v768-93c8) ([#4444](https://github.com/wp-graphql/wp-graphql/issues/4444)) ([760db55](https://github.com/wp-graphql/wp-graphql/commit/760db555e3e60fbd86c1d96f1689bacfc9265592))
* **mutations:** restrict updateComment to content for non-moderators (GHSA-cf67-w9ww-p68v) ([#4442](https://github.com/wp-graphql/wp-graphql/issues/4442)) ([db65bab](https://github.com/wp-graphql/wp-graphql/commit/db65bab7181ea485663bfb76ea41a1fe20f9ffe5))
* **mutations:** stop debug output saying whether an account exists (GHSA-6xw5-35v5-2886) ([#4445](https://github.com/wp-graphql/wp-graphql/issues/4445)) ([fd3789e](https://github.com/wp-graphql/wp-graphql/commit/fd3789edae3b6a98a795dc91c952a864e2f3b366))

## [2.24.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.23.1...wp-graphql/v2.24.0) (2026-10-14)


### New Features

* add a settings review for security-related settings ([#4342](https://github.com/wp-graphql/wp-graphql/issues/4342)) ([5cf9a9d](https://github.com/wp-graphql/wp-graphql/commit/5cf9a9d82fcc781170f12db197505eaf6bce46e0))
* add publiclyQueryable to Taxonomy, and correct the public description ([#4425](https://github.com/wp-graphql/wp-graphql/issues/4425)) ([0c5f4c4](https://github.com/wp-graphql/wp-graphql/commit/0c5f4c434d9b1bcc1d8401cc269d467224115f7e))
* turn on query depth limiting for new installs and add a max depth filter ([#4341](https://github.com/wp-graphql/wp-graphql/issues/4341)) ([df8e280](https://github.com/wp-graphql/wp-graphql/commit/df8e280cace3137911f068f64e390839eae33710))


### Bug Fixes

* **ide:** show WPGraphQL admin notices above the IDE instead of over it ([#4340](https://github.com/wp-graphql/wp-graphql/issues/4340)) ([585ad8a](https://github.com/wp-graphql/wp-graphql/commit/585ad8adc1be848e9adce8a015aea8c4abd81917))
* report public: false for non-public post types ([#4430](https://github.com/wp-graphql/wp-graphql/issues/4430)) ([62a77a0](https://github.com/wp-graphql/wp-graphql/commit/62a77a0e16882540d0dc423d07c7877b6708218e))
* report public: false for non-public taxonomies ([#4414](https://github.com/wp-graphql/wp-graphql/issues/4414)) ([319391f](https://github.com/wp-graphql/wp-graphql/commit/319391f06f5edc2fe9df45694f12937f366711e1))
* show admin notices above the legacy GraphiQL IDE and on the Extensions screen ([#4339](https://github.com/wp-graphql/wp-graphql/issues/4339)) ([95097e0](https://github.com/wp-graphql/wp-graphql/commit/95097e022d1a88c05f78896b45f9c22097e5ade1))
* stop hiding a taxonomy while serving every term inside it ([#4426](https://github.com/wp-graphql/wp-graphql/issues/4426)) ([8764406](https://github.com/wp-graphql/wp-graphql/commit/8764406c91899ae047b308598b81f831b3d63673))

## [2.23.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.23.0...wp-graphql/v2.23.1) (2026-09-22)


### Security

* tighten media item update authorization: `updateMediaItem` now verifies that the requesting user can edit the targeted media item, and its new parent, before applying changes. Previously, users with the Author or Contributor role could reassign, and then delete, media items owned by other users. See [GHSA-4h2c-85f8-g3jh](https://github.com/wp-graphql/wp-graphql/security/advisories/GHSA-4h2c-85f8-g3jh) ([#4353](https://github.com/wp-graphql/wp-graphql/issues/4353)) ([7a017eb](https://github.com/wp-graphql/wp-graphql/commit/7a017eb9ba3bf98e1b14ba752c734199fa476f80))

## [2.23.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.22.3...wp-graphql/v2.23.0) (2026-09-15)


### New Features

* **deps:** bump @wordpress/components from 38.0.0 to 39.0.0 ([#4330](https://github.com/wp-graphql/wp-graphql/issues/4330)) ([2aaa199](https://github.com/wp-graphql/wp-graphql/commit/2aaa199983b0f488463e2efb300375bedb2da2c2))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 11 updates ([#4294](https://github.com/wp-graphql/wp-graphql/issues/4294)) ([8914700](https://github.com/wp-graphql/wp-graphql/commit/89147006c2414064babe4b3cb6fc516a156b410f))


### Bug Fixes

* **deps-dev:** bump @wordpress/jest-preset-default from 13.0.0 to 14.0.0 ([#4328](https://github.com/wp-graphql/wp-graphql/issues/4328)) ([985165e](https://github.com/wp-graphql/wp-graphql/commit/985165e0c154f4f081d57d2e9c52a68865ae356c))
* **deps-dev:** bump composer/composer from 2.2.29 to 2.2.30 in /plugins/wp-graphql ([#4282](https://github.com/wp-graphql/wp-graphql/issues/4282)) ([318af34](https://github.com/wp-graphql/wp-graphql/commit/318af345c706abbcd22f211484867369a36f3bc8))
* **deps-dev:** bump phpstan/phpstan from 2.2.10 to 2.2.13 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#4323](https://github.com/wp-graphql/wp-graphql/issues/4323)) ([a27785a](https://github.com/wp-graphql/wp-graphql/commit/a27785a31b3c8a7b981c3705ebea6bef923d9df4))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 11 updates ([#4290](https://github.com/wp-graphql/wp-graphql/issues/4290)) ([d21aca0](https://github.com/wp-graphql/wp-graphql/commit/d21aca07636defbfded795eb3705d6f5355f4eb3))
* **deps-dev:** bump the npm-dev-minor-patch group with 4 updates ([#4326](https://github.com/wp-graphql/wp-graphql/issues/4326)) ([ff11f87](https://github.com/wp-graphql/wp-graphql/commit/ff11f87c90539a915500387fa5027a6276700782))
* extensions page detects installed plugins by file and restores the card grid on WordPress 7 ([#4302](https://github.com/wp-graphql/wp-graphql/issues/4302)) ([417378d](https://github.com/wp-graphql/wp-graphql/commit/417378dc59c70069fdc98950e2547fc200e753ab))

## [2.22.3](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.22.2...wp-graphql/v2.22.3) (2026-09-08)


### Bug Fixes

* **security:** guard root plugin files against direct file access ([#4272](https://github.com/wp-graphql/wp-graphql/issues/4272)) ([49d48e5](https://github.com/wp-graphql/wp-graphql/commit/49d48e511bddde19df433b22a9e9341707176a94))
* **security:** validate createMediaItem filePath against the resolved host address (GHSA-p8rh) ([b6d9464](https://github.com/wp-graphql/wp-graphql/commit/b6d946459689764b24df1f9bf8a8eaf505bc4ae6))

## [2.22.2](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.22.1...wp-graphql/v2.22.2) (2026-09-04)


### Bug Fixes

* **security:** do not invoke bare callable-string field definitions in Model ([#4270](https://github.com/wp-graphql/wp-graphql/issues/4270)) ([5544166](https://github.com/wp-graphql/wp-graphql/commit/55441663eaa33c3f2e05de038c8286c845916461))
* **security:** enforce object-level and publish capabilities in updatePost (GHSA-5mmc) ([5544166](https://github.com/wp-graphql/wp-graphql/commit/55441663eaa33c3f2e05de038c8286c845916461))

## [2.22.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.22.0...wp-graphql/v2.22.1) (2026-09-03)


### Bug Fixes

* validate user roles before assignment in user mutations (GHSA-66rg) ([2d6d576](https://github.com/wp-graphql/wp-graphql/commit/2d6d57622b8699abd9fac1accc43efd1c85dec44))

## [2.22.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.21.1...wp-graphql/v2.22.0) (2026-09-02)


### New Features

* **deps:** bump @wordpress/components from 37.0.0 to 38.0.0 ([#4260](https://github.com/wp-graphql/wp-graphql/issues/4260)) ([ef0e075](https://github.com/wp-graphql/wp-graphql/commit/ef0e0758d66499bcff5b32efad8a1823e0434f36))
* **deps:** bump @wordpress/compose from 7.46.0 to 8.5.0 ([#4262](https://github.com/wp-graphql/wp-graphql/issues/4262)) ([cc28fae](https://github.com/wp-graphql/wp-graphql/commit/cc28faee9482dff134f35a1474c886a79fe675e0))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 5 updates ([#4267](https://github.com/wp-graphql/wp-graphql/issues/4267)) ([5a3005b](https://github.com/wp-graphql/wp-graphql/commit/5a3005bb9843bdc8318c0faf78c94b97aea48d10))


### Bug Fixes

* **deps-dev:** bump the npm-dev-minor-patch group with 5 updates ([#4257](https://github.com/wp-graphql/wp-graphql/issues/4257)) ([5b27466](https://github.com/wp-graphql/wp-graphql/commit/5b274662c809653e5ec096043b8cd37e184b3102))

## [2.21.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.21.0...wp-graphql/v2.21.1) (2026-09-01)


### Bug Fixes

* **deps-dev:** bump @testing-library/jest-dom from 6.9.1 to 7.0.0 ([#4250](https://github.com/wp-graphql/wp-graphql/issues/4250)) ([aff9c9d](https://github.com/wp-graphql/wp-graphql/commit/aff9c9db9157419757a636fb2860acd59fde8a47))
* **deps-dev:** bump @wordpress/jest-preset-default from 12.51.0 to 13.0.0 ([#4249](https://github.com/wp-graphql/wp-graphql/issues/4249)) ([e17a27a](https://github.com/wp-graphql/wp-graphql/commit/e17a27add61a23ea74913cf3cc119c1bf511b21a))
* **deps-dev:** bump the wp-graphql-composer-dev-minor-patch group in /plugins/wp-graphql with 2 updates ([#4242](https://github.com/wp-graphql/wp-graphql/issues/4242)) ([97ea85e](https://github.com/wp-graphql/wp-graphql/commit/97ea85ef11cf4d6e9eaf46afe81bad56ebe26397))
* return memoized model field values as data instead of re-invoking them ([#4252](https://github.com/wp-graphql/wp-graphql/issues/4252)) ([0d44f7c](https://github.com/wp-graphql/wp-graphql/commit/0d44f7c0454c41b22716b4cd0fec03c5ec870373))

## [2.21.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.20.0...wp-graphql/v2.21.0) (2026-08-31)


### New Features

* add request-level preview context (X-GraphQL-Preview header / extensions.preview) ([#3969](https://github.com/wp-graphql/wp-graphql/issues/3969)) ([bfb6ac8](https://github.com/wp-graphql/wp-graphql/commit/bfb6ac8686fe70e53ab313b27eb6b586b703402e))
* **deps:** bump @wordpress/components from 34.0.0 to 37.0.0 ([#4204](https://github.com/wp-graphql/wp-graphql/issues/4204)) ([eaba6c0](https://github.com/wp-graphql/wp-graphql/commit/eaba6c075944bf87501c339aaf558275355fbeb9))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 5 updates ([#4202](https://github.com/wp-graphql/wp-graphql/issues/4202)) ([28d11b4](https://github.com/wp-graphql/wp-graphql/commit/28d11b4374d751c48973f94b9212054f4d4fa96e))
* **deps:** bump the npm-prod-minor-patch group with 7 updates ([#4218](https://github.com/wp-graphql/wp-graphql/issues/4218)) ([8891251](https://github.com/wp-graphql/wp-graphql/commit/88912519181ed89998a69739ea53315f13178f78))
* preview ACF field values under the request-level preview context ([#4222](https://github.com/wp-graphql/wp-graphql/issues/4222)) ([e88d5c2](https://github.com/wp-graphql/wp-graphql/commit/e88d5c273fe33a299c18e591656e6446df43440f))


### Bug Fixes

* **deps-dev:** bump @typescript-eslint/eslint-plugin from 6.21.0 to 8.65.0 ([#4220](https://github.com/wp-graphql/wp-graphql/issues/4220)) ([7b2cf6a](https://github.com/wp-graphql/wp-graphql/commit/7b2cf6a3f9f914a4380f1ed4b0b2303f1a5b8238))
* **deps-dev:** bump lint-staged from 16.4.0 to 17.2.0 ([#4221](https://github.com/wp-graphql/wp-graphql/issues/4221)) ([d2633f0](https://github.com/wp-graphql/wp-graphql/commit/d2633f0f9e598e4ff1f300b9ed836f9859531576))
* **deps-dev:** bump phpstan/phpstan from 2.2.7 to 2.2.8 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#4199](https://github.com/wp-graphql/wp-graphql/issues/4199)) ([2975241](https://github.com/wp-graphql/wp-graphql/commit/2975241dcc4495e7ef52737a04d096b7f4a4d80c))
* **deps-dev:** bump sort-package-json from 3.7.1 to 4.0.0 ([#4219](https://github.com/wp-graphql/wp-graphql/issues/4219)) ([4c36a70](https://github.com/wp-graphql/wp-graphql/commit/4c36a70b986e3ffb04befa637075f48674351152))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 12 updates ([#4226](https://github.com/wp-graphql/wp-graphql/issues/4226)) ([cd537dd](https://github.com/wp-graphql/wp-graphql/commit/cd537dda3e696deaf7262cdecc31bae05d929166))
* **deps-dev:** bump the npm-dev-minor-patch group with 5 updates ([#4200](https://github.com/wp-graphql/wp-graphql/issues/4200)) ([47136c8](https://github.com/wp-graphql/wp-graphql/commit/47136c8fd9c510df9948647822ecb9685fe9f4ce))
* **deps:** bump webonyx/graphql-php from 15.37.1 to 15.37.2 in /plugins/wp-graphql in the wp-graphql-composer-patch group ([#4215](https://github.com/wp-graphql/wp-graphql/issues/4215)) ([9d6fe19](https://github.com/wp-graphql/wp-graphql/commit/9d6fe1910871ee5378d88b59989713ab58e1e846))
* point acf.wpgraphql.com links at the wpgraphql.com docs portal ([#4251](https://github.com/wp-graphql/wp-graphql/issues/4251)) ([cc12aed](https://github.com/wp-graphql/wp-graphql/commit/cc12aed380414545a005048bfcebe4ba50e9c8f9))
* remove WordPress internals from schema field descriptions ([#4161](https://github.com/wp-graphql/wp-graphql/issues/4161)) ([e8f6543](https://github.com/wp-graphql/wp-graphql/commit/e8f654302fd4a37e612a70a22efc0b092ce365f1))

## [2.20.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.19.0...wp-graphql/v2.20.0) (2026-08-14)


### New Features

* **deps:** bump the npm-prod-minor-patch group across 1 directory with 2 updates ([#4185](https://github.com/wp-graphql/wp-graphql/issues/4185)) ([51311a9](https://github.com/wp-graphql/wp-graphql/commit/51311a982b2342b91ba0ffefa9ec815bfcf6a5d1))
* filter enqueued assets by handle ([#4190](https://github.com/wp-graphql/wp-graphql/issues/4190)) ([45713e5](https://github.com/wp-graphql/wp-graphql/commit/45713e5f854b34f29390b2e4ec374e322fdc8484))


### Bug Fixes

* accept enum names in contentType and taxonomy NAME lookups ([#4174](https://github.com/wp-graphql/wp-graphql/issues/4174)) ([0a56bb6](https://github.com/wp-graphql/wp-graphql/commit/0a56bb683a7e34aa4d5e780cd5af0cf48a2b1ab8))
* **deps-dev:** bump @testing-library/react from 15.0.7 to 16.3.2 ([#4187](https://github.com/wp-graphql/wp-graphql/issues/4187)) ([db97d15](https://github.com/wp-graphql/wp-graphql/commit/db97d15d4747a7adc84a12427c2261643825f24b))
* **deps-dev:** bump guzzlehttp/guzzle from 7.15.1 to 7.15.3 in /plugins/wp-graphql ([#4179](https://github.com/wp-graphql/wp-graphql/issues/4179)) ([75d60c5](https://github.com/wp-graphql/wp-graphql/commit/75d60c51a54c73f63cc43214a40c073b6419018d))
* **deps-dev:** bump squizlabs/php_codesniffer from 3.13.5 to 3.13.6 in /plugins/wp-graphql ([#4180](https://github.com/wp-graphql/wp-graphql/issues/4180)) ([7429106](https://github.com/wp-graphql/wp-graphql/commit/74291066342266d38cc698322fafa6575c10d753))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 8 updates ([#4192](https://github.com/wp-graphql/wp-graphql/issues/4192)) ([5057a35](https://github.com/wp-graphql/wp-graphql/commit/5057a3552275686f9654c471ac36c42670814ef2))
* **deps:** bump webonyx/graphql-php from 15.35.0 to 15.37.1 in /plugins/wp-graphql ([#4181](https://github.com/wp-graphql/wp-graphql/issues/4181)) ([2f49446](https://github.com/wp-graphql/wp-graphql/commit/2f4944679eeb31cf88a62fdb41dca5cb3e92fca9))
* let assign_terms holders assign existing terms by name in post mutations ([#4003](https://github.com/wp-graphql/wp-graphql/issues/4003)) ([ec683db](https://github.com/wp-graphql/wp-graphql/commit/ec683dbecac22cdbb5e7c9d68b64296786d2bb76))
* resolve menu(idType: LOCATION) when given a MenuLocationEnum name ([#4171](https://github.com/wp-graphql/wp-graphql/issues/4171)) ([7bf4915](https://github.com/wp-graphql/wp-graphql/commit/7bf491584977c98e882207411a03786bbf9ea114))

## [2.19.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.18.0...wp-graphql/v2.19.0) (2026-08-03)


### New Features

* **deps:** bump the npm-prod-minor-patch group across 1 directory with 8 updates ([#4160](https://github.com/wp-graphql/wp-graphql/issues/4160)) ([ee1f3bb](https://github.com/wp-graphql/wp-graphql/commit/ee1f3bb7028e31b5b70ebd990d7cf7ef265c7ec5))
* **deps:** bump the npm-prod-minor-patch group with 6 updates ([#4121](https://github.com/wp-graphql/wp-graphql/issues/4121)) ([9e7f32a](https://github.com/wp-graphql/wp-graphql/commit/9e7f32a19f3e6247a0917a31ea9f37da29f87be0))


### Bug Fixes

* **deps-dev:** bump @babel/preset-react from 7.29.7 to 8.0.1 ([#4123](https://github.com/wp-graphql/wp-graphql/issues/4123)) ([67f414c](https://github.com/wp-graphql/wp-graphql/commit/67f414c28b349cbf652e161925d18eec30f92b42))
* **deps-dev:** bump @types/node from 22.19.21 to 26.0.1 ([#4122](https://github.com/wp-graphql/wp-graphql/issues/4122)) ([bad3ad8](https://github.com/wp-graphql/wp-graphql/commit/bad3ad82e951d1ae71664b66b41b796183a48fb7))
* **deps-dev:** bump eslint-plugin-jest from 27.9.0 to 28.14.0 ([#4141](https://github.com/wp-graphql/wp-graphql/issues/4141)) ([ee572ac](https://github.com/wp-graphql/wp-graphql/commit/ee572ac4a553aa5c6920344a8e635e202c9ff027))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 11 updates ([#4129](https://github.com/wp-graphql/wp-graphql/issues/4129)) ([53a5f67](https://github.com/wp-graphql/wp-graphql/commit/53a5f6717fd7b0c7db9f0719ed070756700d6882))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 7 updates ([#4154](https://github.com/wp-graphql/wp-graphql/issues/4154)) ([c2f8349](https://github.com/wp-graphql/wp-graphql/commit/c2f83492da50f100f88d2f9ae57d48f2026773fa))
* **deps-dev:** bump the npm-dev-minor-patch group with 7 updates ([#4120](https://github.com/wp-graphql/wp-graphql/issues/4120)) ([c967308](https://github.com/wp-graphql/wp-graphql/commit/c967308e6ad01339a2f96a49fdde70a37f553339))
* **deps-dev:** bump the wp-graphql-composer-dev-minor-patch group across 1 directory with 3 updates ([#4146](https://github.com/wp-graphql/wp-graphql/issues/4146)) ([0d2155c](https://github.com/wp-graphql/wp-graphql/commit/0d2155c79a5bdbefa2d3997cf066c6ba1a16ac4d))
* **deps:** bump webonyx/graphql-php from 15.34.0 to 15.35.0 in /plugins/wp-graphql ([#4133](https://github.com/wp-graphql/wp-graphql/issues/4133)) ([b46b61e](https://github.com/wp-graphql/wp-graphql/commit/b46b61e99181bb8af2fbf1851551b657caaa5146))


### Performance Improvements

* parse the query AST once in QueryAnalyzer instead of three times ([#4130](https://github.com/wp-graphql/wp-graphql/issues/4130)) ([c654f19](https://github.com/wp-graphql/wp-graphql/commit/c654f1971e1799681b95400a18820dda4bce1261))

## [2.18.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.17.0...wp-graphql/v2.18.0) (2026-07-23)


### New Features

* add a template where arg (ContentTemplateEnum) to post connections ([#4025](https://github.com/wp-graphql/wp-graphql/issues/4025)) ([1fa0ed9](https://github.com/wp-graphql/wp-graphql/commit/1fa0ed955ca13186b6681c6ce7963f286ee71509))
* add isSticky where arg to post connections ([#4002](https://github.com/wp-graphql/wp-graphql/issues/4002)) ([65f1602](https://github.com/wp-graphql/wp-graphql/commit/65f16029f90668cc1400b45875774a0b43f3a620))
* **deps:** bump @wordpress/components from 27.6.0 to 34.0.0 ([#4011](https://github.com/wp-graphql/wp-graphql/issues/4011)) ([40c346f](https://github.com/wp-graphql/wp-graphql/commit/40c346f24bc5e6785e718cef3a560058ea4825b0))
* **deps:** bump @wordpress/i18n from 4.58.0 to 6.21.0 ([#4038](https://github.com/wp-graphql/wp-graphql/issues/4038)) ([ebb1435](https://github.com/wp-graphql/wp-graphql/commit/ebb143551d9b54dec7f8cb7ee585f99bfc446231))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 10 updates ([#4055](https://github.com/wp-graphql/wp-graphql/issues/4055)) ([3f5c40a](https://github.com/wp-graphql/wp-graphql/commit/3f5c40ae3f02962f7a31c87b3a8126da53176c2c))
* **deps:** bump the npm-prod-minor-patch group with 4 updates ([#4010](https://github.com/wp-graphql/wp-graphql/issues/4010)) ([fa2d23d](https://github.com/wp-graphql/wp-graphql/commit/fa2d23d51aa1887b79e3752dd080b4b46c80cb72))
* **deps:** bump the npm-prod-minor-patch group with 4 updates ([#4091](https://github.com/wp-graphql/wp-graphql/issues/4091)) ([5c9726b](https://github.com/wp-graphql/wp-graphql/commit/5c9726b3290e7fa74be089a5281eaa5620b9cad5))
* expose the Site Address as generalSettings.homeUrl ([#4021](https://github.com/wp-graphql/wp-graphql/issues/4021)) ([35ea97c](https://github.com/wp-graphql/wp-graphql/commit/35ea97c38385c1cc021187a1e668bb7ea4b794a6))
* generate developer reference docs for hooks, functions, and recipes ([#4031](https://github.com/wp-graphql/wp-graphql/issues/4031)) ([294c969](https://github.com/wp-graphql/wp-graphql/commit/294c969941c15af772bab6b448f990ec0b400966))
* **settings:** make setting groups Nodes with an id and Node interface ([#4081](https://github.com/wp-graphql/wp-graphql/issues/4081)) ([f5d03f8](https://github.com/wp-graphql/wp-graphql/commit/f5d03f885c5de83ba246dd523ff863b8f2ba6496))
* **settings:** route value resolution through the SettingGroup model and add the graphql_purge_all config key ([#4082](https://github.com/wp-graphql/wp-graphql/issues/4082)) ([42bca51](https://github.com/wp-graphql/wp-graphql/commit/42bca517c64c08c251dff7b0caac6ad30b106602))
* **settings:** seed in-memory shims (home, permalink) and consolidate field-name derivation ([#4078](https://github.com/wp-graphql/wp-graphql/issues/4078)) ([6a43fad](https://github.com/wp-graphql/wp-graphql/commit/6a43fad7d2d60baca45467d4c62911bd29f964b6))
* **settings:** support per-entry config in the normalized settings map ([#4049](https://github.com/wp-graphql/wp-graphql/issues/4049)) ([b78d6dc](https://github.com/wp-graphql/wp-graphql/commit/b78d6dcc1c223daa73fea36528ef028ee8427fae))


### Bug Fixes

* allow public menuItems queries to opt out of the location restriction ([#4000](https://github.com/wp-graphql/wp-graphql/issues/4000)) ([d0b0bdb](https://github.com/wp-graphql/wp-graphql/commit/d0b0bdb5bbd0b61cb6f32a7ae31d0caa8896abd5))
* **deps-dev:** bump @typescript-eslint/parser from 6.21.0 to 8.61.0 ([#4056](https://github.com/wp-graphql/wp-graphql/issues/4056)) ([bde1f92](https://github.com/wp-graphql/wp-graphql/commit/bde1f9262205b6734d17e646f09ea7c4d7813d9e))
* **deps-dev:** bump composer/composer from 2.2.28 to 2.2.29 in /plugins/wp-graphql ([#4096](https://github.com/wp-graphql/wp-graphql/issues/4096)) ([d523512](https://github.com/wp-graphql/wp-graphql/commit/d5235126ad3475126790c4e3c36e5f364dafdb1a))
* **deps-dev:** bump guzzlehttp/guzzle from 7.12.1 to 7.15.1 in /plugins/wp-graphql ([#4101](https://github.com/wp-graphql/wp-graphql/issues/4101)) ([415a5e5](https://github.com/wp-graphql/wp-graphql/commit/415a5e5827a38ea9f8e5e740501203c2ec1814a3))
* **deps-dev:** bump phpstan/phpstan from 2.2.2 to 2.2.5 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#4051](https://github.com/wp-graphql/wp-graphql/issues/4051)) ([347b2e6](https://github.com/wp-graphql/wp-graphql/commit/347b2e655ec0ba98517f8ac321bf197e7862a61e))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 8 updates ([#4015](https://github.com/wp-graphql/wp-graphql/issues/4015)) ([0c24553](https://github.com/wp-graphql/wp-graphql/commit/0c245535a49cde2172d4718e21a216eb98e9b237))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 9 updates ([#4061](https://github.com/wp-graphql/wp-graphql/issues/4061)) ([9b50264](https://github.com/wp-graphql/wp-graphql/commit/9b50264dcfb82c9aad4fb16d2ff4983041cc5d9e))
* **deps-dev:** bump the npm-dev-minor-patch group with 9 updates ([#4036](https://github.com/wp-graphql/wp-graphql/issues/4036)) ([9dd355f](https://github.com/wp-graphql/wp-graphql/commit/9dd355f68eb19315ab226ee13852a28fdf7cd927))
* **deps:** bump webonyx/graphql-php from 15.33.0 to 15.33.1 in /plugins/wp-graphql in the wp-graphql-composer-patch group ([#4007](https://github.com/wp-graphql/wp-graphql/issues/4007)) ([8bbced8](https://github.com/wp-graphql/wp-graphql/commit/8bbced82057389d1bafb9291feb209f514f9fc38))
* **deps:** bump webonyx/graphql-php from 15.33.1 to 15.34.0 in /plugins/wp-graphql ([#4052](https://github.com/wp-graphql/wp-graphql/issues/4052)) ([d2e173f](https://github.com/wp-graphql/wp-graphql/commit/d2e173f68009840d790f37cacb46f6802c19c3a4))
* don't deprecate connection edge node/cursor fields ([#4006](https://github.com/wp-graphql/wp-graphql/issues/4006)) ([a739a75](https://github.com/wp-graphql/wp-graphql/commit/a739a75e365be74594bdcd5983b9510ebbbb8dcb))
* don't force a SQL LIMIT on childOf term queries ([#4001](https://github.com/wp-graphql/wp-graphql/issues/4001)) ([458b5dd](https://github.com/wp-graphql/wp-graphql/commit/458b5dd698744db6417755a01826281ce31d9aa9))
* make name optional in register_enum_type() PHPStan param ([#4004](https://github.com/wp-graphql/wp-graphql/issues/4004)) ([44e7a3c](https://github.com/wp-graphql/wp-graphql/commit/44e7a3ce06c51c91f00c26ac16f2ae4e171d3d36))
* read use_featured_image for the PostType useFeaturedImage label ([#3997](https://github.com/wp-graphql/wp-graphql/issues/3997)) ([db63063](https://github.com/wp-graphql/wp-graphql/commit/db6306315b9ea0a2f74541bb872ab0050bbb4d45))
* resolve timezone setting from gmt_offset when timezone_string is empty ([#4023](https://github.com/wp-graphql/wp-graphql/issues/4023)) ([a11fb30](https://github.com/wp-graphql/wp-graphql/commit/a11fb3054807accf08d0f077f74b96be9119d737))
* return null for restricted setting reads ([#4079](https://github.com/wp-graphql/wp-graphql/issues/4079)) ([e76df93](https://github.com/wp-graphql/wp-graphql/commit/e76df933721931dcb23192f3b4590ad24260558e))
* **settings:** apply per-entry config code missing from the empty [#4049](https://github.com/wp-graphql/wp-graphql/issues/4049) squash ([#4076](https://github.com/wp-graphql/wp-graphql/issues/4076)) ([7fe94b2](https://github.com/wp-graphql/wp-graphql/commit/7fe94b2ebada7dcb87f2b5e05915fad02c6fcaf3))
* use the role slug when building UserRoleEnum descriptions ([#3996](https://github.com/wp-graphql/wp-graphql/issues/3996)) ([85e48fe](https://github.com/wp-graphql/wp-graphql/commit/85e48fe9862f2c65ba243e7a631e721e880da436))

## [2.17.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.16.0...wp-graphql/v2.17.0) (2026-06-24)


### New Features

* add hour, minute, and second to DateInput for sub-day date filtering ([#3967](https://github.com/wp-graphql/wp-graphql/issues/3967)) ([f51aaa9](https://github.com/wp-graphql/wp-graphql/commit/f51aaa9aef05b442055bb8fa7210022750c57f59))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 5 updates ([#3946](https://github.com/wp-graphql/wp-graphql/issues/3946)) ([493a88b](https://github.com/wp-graphql/wp-graphql/commit/493a88b984a488ced79e313919f028425f26b54e))
* **deps:** bump the npm-prod-minor-patch group with 4 updates ([#3956](https://github.com/wp-graphql/wp-graphql/issues/3956)) ([2fbbdcb](https://github.com/wp-graphql/wp-graphql/commit/2fbbdcb477cb901226ae97b5e20b022f21d23f1b))


### Bug Fixes

* comment cursor throws on COMMENT_PARENT orderby pagination ([#3964](https://github.com/wp-graphql/wp-graphql/issues/3964)) ([902d872](https://github.com/wp-graphql/wp-graphql/commit/902d8721950b2a221cd071bbc4c076e3081e5301))
* cursor pagination drops results for searched post connections (relevance-aware cursors) ([#3935](https://github.com/wp-graphql/wp-graphql/issues/3935)) ([b8f6405](https://github.com/wp-graphql/wp-graphql/commit/b8f6405f947c70aa433372b6d85b946fcb26db40))
* **deps-dev:** bump @wordpress/env from 10.39.0 to 11.6.0 ([#3957](https://github.com/wp-graphql/wp-graphql/issues/3957)) ([8056225](https://github.com/wp-graphql/wp-graphql/commit/8056225698845930c661e8804ec13c80ef1d1233))
* **deps-dev:** bump @wordpress/env from 11.6.0 to 11.8.0 in the npm-dev-minor-patch group ([#3974](https://github.com/wp-graphql/wp-graphql/issues/3974)) ([c9fd00a](https://github.com/wp-graphql/wp-graphql/commit/c9fd00af9810cebdd688821de9b372cccb7e5009))
* **deps-dev:** bump guzzlehttp/guzzle from 7.10.0 to 7.12.1 in /plugins/wp-graphql ([#3986](https://github.com/wp-graphql/wp-graphql/issues/3986)) ([f39743b](https://github.com/wp-graphql/wp-graphql/commit/f39743b24336c28807608f564f9f4b4e7c6585f0))
* **deps-dev:** bump guzzlehttp/psr7 from 2.11.0 to 2.12.1 in /plugins/wp-graphql ([#3983](https://github.com/wp-graphql/wp-graphql/issues/3983)) ([d08234a](https://github.com/wp-graphql/wp-graphql/commit/d08234a502583a2a7cd2063e69792341864c8450))
* **deps-dev:** bump guzzlehttp/psr7 from 2.8.0 to 2.11.0 in /plugins/wp-graphql ([#3926](https://github.com/wp-graphql/wp-graphql/issues/3926)) ([d0258a7](https://github.com/wp-graphql/wp-graphql/commit/d0258a79ffc386c8cc6bbee4b2a611bc5d16af78))
* **deps-dev:** bump phpstan/phpstan from 2.1.54 to 2.1.55 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#3874](https://github.com/wp-graphql/wp-graphql/issues/3874)) ([cfeff25](https://github.com/wp-graphql/wp-graphql/commit/cfeff2501e903d685e3cfae14cb9396a836f61b6))
* **deps-dev:** bump phpstan/phpstan from 2.1.55 to 2.2.2 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#3953](https://github.com/wp-graphql/wp-graphql/issues/3953)) ([8eef55e](https://github.com/wp-graphql/wp-graphql/commit/8eef55edd3cae9436f4fd3d65cc619010df875f7))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 5 updates ([#3945](https://github.com/wp-graphql/wp-graphql/issues/3945)) ([2636204](https://github.com/wp-graphql/wp-graphql/commit/2636204b4209c8767a6dcd38b3ffdf99538b8ad5))
* **deps:** bump webonyx/graphql-php from 15.32.3 to 15.33.0 in /plugins/wp-graphql ([#3973](https://github.com/wp-graphql/wp-graphql/issues/3973)) ([8ea3692](https://github.com/wp-graphql/wp-graphql/commit/8ea369211cfd9063a8652ce086b5c0b4217957bf))
* honor public post statuses and read_private_posts cap in post access checks ([#3966](https://github.com/wp-graphql/wp-graphql/issues/3966)) ([39e5144](https://github.com/wp-graphql/wp-graphql/commit/39e51443a4f08fb5c07d4873efc6f0eb65962853))
* page-by-URI over-resolution and homepage resolution in subdirectory installs ([#3965](https://github.com/wp-graphql/wp-graphql/issues/3965)) ([c630f39](https://github.com/wp-graphql/wp-graphql/commit/c630f39d8db3c9933704f3a72e16464dc85473ff))
* support WordPress 7.0 in the integration test matrix ([#3960](https://github.com/wp-graphql/wp-graphql/issues/3960)) ([391e7d3](https://github.com/wp-graphql/wp-graphql/commit/391e7d3fa02085f1905e87c2091bb025885dc6b6))

## [2.16.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.15.1...wp-graphql/v2.16.0) (2026-06-10)


### New Features

* **deps:** bump the npm-prod-minor-patch group across 1 directory with 5 updates ([#3905](https://github.com/wp-graphql/wp-graphql/issues/3905)) ([3945ef3](https://github.com/wp-graphql/wp-graphql/commit/3945ef3f14ad9f475b3e82aa5c7638346306fff3))


### Bug Fixes

* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 7 updates ([#3894](https://github.com/wp-graphql/wp-graphql/issues/3894)) ([786f53f](https://github.com/wp-graphql/wp-graphql/commit/786f53fb3b7b78d1b50890de84982c3ab6564d10))

## [2.15.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.15.0...wp-graphql/v2.15.1) (2026-06-09)


### Security

* prevent user enumeration via the deprecated `SendPasswordResetEmailPayload.user` field. The field could reveal whether a username/email belonged to a registered account (and expose author-class user data) to unauthenticated requests; it is now gated on the `list_users` capability. See [GHSA-jhh7-832h-f8hv](https://github.com/wp-graphql/wp-graphql/security/advisories/GHSA-jhh7-832h-f8hv)


### Bug Fixes

* **ci:** deploy WordPress.org assets via ASSETS_DIR + dedicated asset-update workflow ([#3880](https://github.com/wp-graphql/wp-graphql/issues/3880)) ([5f301b1](https://github.com/wp-graphql/wp-graphql/commit/5f301b16bf9e3c36d145d33ba568876f27884e17))

## [2.15.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.14.1...wp-graphql/v2.15.0) (2026-06-04)


### New Features

* **deps:** bump @wordpress/hooks from 3.58.0 to 4.44.0 ([#3853](https://github.com/wp-graphql/wp-graphql/issues/3853)) ([249fe34](https://github.com/wp-graphql/wp-graphql/commit/249fe3437adc04876d54bcebdd64bad3aaf13343))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 7 updates ([#3865](https://github.com/wp-graphql/wp-graphql/issues/3865)) ([8a41c7c](https://github.com/wp-graphql/wp-graphql/commit/8a41c7c9e0f195cabbe9ca461adc5fab5bb29222))
* resolve WPGraphQL settings outside the admin (at the /graphql endpoint) ([#3878](https://github.com/wp-graphql/wp-graphql/issues/3878)) ([f10661c](https://github.com/wp-graphql/wp-graphql/commit/f10661cab1121acb53267ca7f6680b3901f8a364))


### Bug Fixes

* **deps-dev:** bump @wordpress/babel-preset-default from 7.42.0 to 8.45.0 ([#3871](https://github.com/wp-graphql/wp-graphql/issues/3871)) ([e05bdd6](https://github.com/wp-graphql/wp-graphql/commit/e05bdd6fb7ef67110f24c469f3ca943ffa4662bc))
* **deps-dev:** bump symfony/dom-crawler from 5.4.48 to 5.4.52 in /plugins/wp-graphql ([#3858](https://github.com/wp-graphql/wp-graphql/issues/3858)) ([805bd06](https://github.com/wp-graphql/wp-graphql/commit/805bd06ccc1e2e603f2d63a615dbe0995e4e4834))
* **deps-dev:** bump symfony/yaml from 5.4.45 to 5.4.53 in /plugins/wp-graphql ([#3859](https://github.com/wp-graphql/wp-graphql/issues/3859)) ([150cc30](https://github.com/wp-graphql/wp-graphql/commit/150cc3032b79d9ba988c4e76d2c88862683feba6))
* **deps-dev:** bump the npm-dev-minor-patch group with 3 updates ([#3849](https://github.com/wp-graphql/wp-graphql/issues/3849)) ([cf0a309](https://github.com/wp-graphql/wp-graphql/commit/cf0a309f5c5b58d8abfa8afd5d798b1141bd04e9))

## [2.14.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.14.0...wp-graphql/v2.14.1) (2026-05-21)


### Bug Fixes

* Allow compatible interface field override with `register_graphql_field()` ([#3539](https://github.com/wp-graphql/wp-graphql/issues/3539)) ([0cf2b22](https://github.com/wp-graphql/wp-graphql/commit/0cf2b22ab9a9faef4607b62f42cb228542ce5b87))

## [2.14.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.13.0...wp-graphql/v2.14.0) (2026-05-19)


### New Features

* **deps:** bump sanitize-html from 2.17.3 to 2.17.4 ([#3831](https://github.com/wp-graphql/wp-graphql/issues/3831)) ([ee20be9](https://github.com/wp-graphql/wp-graphql/commit/ee20be95605b33df7bafeff353c7afa818df2201))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 4 updates ([#3826](https://github.com/wp-graphql/wp-graphql/issues/3826)) ([46d2c97](https://github.com/wp-graphql/wp-graphql/commit/46d2c9743525ff04e3fa4e7d5baad72c30eebe8b))
* **deps:** bump the npm-prod-minor-patch group with 4 updates ([#3820](https://github.com/wp-graphql/wp-graphql/issues/3820)) ([03d0ca8](https://github.com/wp-graphql/wp-graphql/commit/03d0ca8aaa4777123dc2654f95a4936e12912f07))


### Bug Fixes

* **deps-dev:** bump composer/composer from 2.2.27 to 2.2.28 in /plugins/wp-graphql ([#3832](https://github.com/wp-graphql/wp-graphql/issues/3832)) ([d36cc10](https://github.com/wp-graphql/wp-graphql/commit/d36cc1034d997178d11bfc00d382910d01b5cf8a))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 7 updates ([#3827](https://github.com/wp-graphql/wp-graphql/issues/3827)) ([208feff](https://github.com/wp-graphql/wp-graphql/commit/208feffb8a2aa979dc93f6c2aec240b15e1a13ea))
* **deps-dev:** bump the wp-graphql-composer-dev-minor-patch group across 1 directory with 2 updates ([#3829](https://github.com/wp-graphql/wp-graphql/issues/3829)) ([12b7a48](https://github.com/wp-graphql/wp-graphql/commit/12b7a48f7b87b23f2e49a99ca9f0ebee1fb2cc13))
* **security:** drop file:// support from createMediaItem mutation ([#3834](https://github.com/wp-graphql/wp-graphql/issues/3834)) ([eb91d26](https://github.com/wp-graphql/wp-graphql/commit/eb91d26ec45cc432c42a112d6c79de165b70beb8))

## [2.13.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.12.0...wp-graphql/v2.13.0) (2026-05-08)


### New Features

* **deps:** bump styled-components from 6.4.0 to 6.4.1 in the npm-prod-minor-patch group ([#3805](https://github.com/wp-graphql/wp-graphql/issues/3805)) ([4bf5402](https://github.com/wp-graphql/wp-graphql/commit/4bf5402097329bf340fded88dea1ae29bce037b1))
* **deps:** bump the npm-prod-minor-patch group with 3 updates ([#3792](https://github.com/wp-graphql/wp-graphql/issues/3792)) ([42b200b](https://github.com/wp-graphql/wp-graphql/commit/42b200be4c1c723d191fbcbc0c04818b4b313676))


### Bug Fixes

* **deps-dev:** bump phpstan/phpstan from 2.1.46 to 2.1.50 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#3789](https://github.com/wp-graphql/wp-graphql/issues/3789)) ([9c4173a](https://github.com/wp-graphql/wp-graphql/commit/9c4173a018e6a5efe1628c23a3f05654bf72b879))
* **deps-dev:** bump phpstan/phpstan from 2.1.50 to 2.1.51 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#3802](https://github.com/wp-graphql/wp-graphql/issues/3802)) ([05b8711](https://github.com/wp-graphql/wp-graphql/commit/05b8711beb0bc5a1adba2aade44c7c48ba1f3712))
* **deps-dev:** bump the npm-dev-minor-patch group across 1 directory with 6 updates ([#3799](https://github.com/wp-graphql/wp-graphql/issues/3799)) ([5e01960](https://github.com/wp-graphql/wp-graphql/commit/5e0196088e807cabeb502b3e868685c8d6878863))
* **deps:** bump webonyx/graphql-php from 15.31.5 to 15.32.3 in /plugins/wp-graphql ([#3804](https://github.com/wp-graphql/wp-graphql/issues/3804)) ([ed641bb](https://github.com/wp-graphql/wp-graphql/commit/ed641bb513c3d6f7d62ecfd36a6ff3dd472425fb))

## [2.12.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.11.2...wp-graphql/v2.12.0) (2026-04-23)


### New Features

* allow additional valid hosts ([#3778](https://github.com/wp-graphql/wp-graphql/issues/3778)) ([c601b26](https://github.com/wp-graphql/wp-graphql/commit/c601b268fd20ad3be6aca559da5d64fece2079e5))
* **deps:** bump sanitize-html from 2.17.2 to 2.17.3 ([#3779](https://github.com/wp-graphql/wp-graphql/issues/3779)) ([123177c](https://github.com/wp-graphql/wp-graphql/commit/123177c7a0110dce35922a2ad9c8e3286a939261))
* **deps:** bump styled-components from 6.3.12 to 6.4.0 in the npm-prod-minor-patch group ([#3781](https://github.com/wp-graphql/wp-graphql/issues/3781)) ([a6cfe6c](https://github.com/wp-graphql/wp-graphql/commit/a6cfe6c4080e6f9c16504a257d6214570289fd10))
* **telemetry:** mirror Appsero insights to telemetry.wpgraphql.com ([#3785](https://github.com/wp-graphql/wp-graphql/issues/3785)) ([bd0c310](https://github.com/wp-graphql/wp-graphql/commit/bd0c310147b7129a74dc9619d11fdf8d3f0d1975))


### Bug Fixes

* **deps-dev:** bump composer/composer from 2.2.26 to 2.2.27 in /plugins/wp-graphql ([#3773](https://github.com/wp-graphql/wp-graphql/issues/3773)) ([8f249b6](https://github.com/wp-graphql/wp-graphql/commit/8f249b6788306a2b48e2cde91959caaf648476ac))
* **deps:** bump webonyx/graphql-php from 15.31.4 to 15.31.5 in /plugins/wp-graphql ([#3766](https://github.com/wp-graphql/wp-graphql/issues/3766)) ([fa15880](https://github.com/wp-graphql/wp-graphql/commit/fa1588021293c8f69bffed7af0d76b2e6c3759c2))

## [2.11.2](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.11.1...wp-graphql/v2.11.2) (2026-04-13)


### Bug Fixes

* **deps-dev:** bump phpstan/phpstan from 2.1.44 to 2.1.46 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#3749](https://github.com/wp-graphql/wp-graphql/issues/3749)) ([54bf70b](https://github.com/wp-graphql/wp-graphql/commit/54bf70b90405966a46b182f472847a70a6bbc4db))
* **deps:** bump webonyx/graphql-php from 15.31.3 to 15.31.4 in /plugins/wp-graphql in the wp-graphql-composer-patch group ([#3750](https://github.com/wp-graphql/wp-graphql/issues/3750)) ([f31da88](https://github.com/wp-graphql/wp-graphql/commit/f31da88006b5a3de5bf264ace7801ca978ca7764))
* sync readme.txt changelogs with releases ([#3744](https://github.com/wp-graphql/wp-graphql/issues/3744)) ([9054847](https://github.com/wp-graphql/wp-graphql/commit/905484787816133c2f4f09b3b6ff01b40bd1cd4f))

## [2.11.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.11.0...wp-graphql/v2.11.1) (2026-04-10)


### Bug Fixes

* reject non-numeric user loader keys to prevent SQL injection ([21acb66](https://github.com/wp-graphql/wp-graphql/commit/21acb66fc37a40df57bc57972a2ef88d453b0ced))

## [2.11.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.10.1...wp-graphql/v2.11.0) (2026-04-07)


### New Features

* **deps:** bump basic-ftp from 5.1.0 to 5.2.0 in /plugins/wp-graphql ([#3676](https://github.com/wp-graphql/wp-graphql/issues/3676)) ([7eb7781](https://github.com/wp-graphql/wp-graphql/commit/7eb7781e9cf143c6b7b0428e93fa95a6aa59e135))
* **deps:** bump flatted from 3.3.3 to 3.4.2 in /plugins/wp-graphql ([#3679](https://github.com/wp-graphql/wp-graphql/issues/3679)) ([21f6ea4](https://github.com/wp-graphql/wp-graphql/commit/21f6ea4f442e9d783adc4c562fa7ebeb27bcbce4))
* **deps:** bump immutable from 5.1.4 to 5.1.5 in /plugins/wp-graphql ([#3685](https://github.com/wp-graphql/wp-graphql/issues/3685)) ([be5c099](https://github.com/wp-graphql/wp-graphql/commit/be5c09948270019b581846017f7f76356b64e6c9))
* **deps:** bump lodash from 4.17.21 to 4.18.1 in /plugins/wp-graphql ([#3673](https://github.com/wp-graphql/wp-graphql/issues/3673)) ([49391ec](https://github.com/wp-graphql/wp-graphql/commit/49391ec492c6a955194c492554a9e1faadc61eed))
* **deps:** bump node-forge from 1.3.3 to 1.4.0 in /plugins/wp-graphql ([#3681](https://github.com/wp-graphql/wp-graphql/issues/3681)) ([65b53ed](https://github.com/wp-graphql/wp-graphql/commit/65b53ed2b4a7fda27a0100ea982383989ded71cc))
* **deps:** bump picomatch in /plugins/wp-graphql ([#3682](https://github.com/wp-graphql/wp-graphql/issues/3682)) ([0b90954](https://github.com/wp-graphql/wp-graphql/commit/0b90954102d55b6de54b9cefb71b98c435841e65))
* **deps:** bump qs from 6.14.1 to 6.14.2 in /plugins/wp-graphql ([#3670](https://github.com/wp-graphql/wp-graphql/issues/3670)) ([64d50b0](https://github.com/wp-graphql/wp-graphql/commit/64d50b07a6673d4aab79ccab56d018810b9010dc))
* **deps:** bump simple-git from 3.30.0 to 3.33.0 in /plugins/wp-graphql ([#3680](https://github.com/wp-graphql/wp-graphql/issues/3680)) ([562eba7](https://github.com/wp-graphql/wp-graphql/commit/562eba733964e1190ec7975dc8322e34dcce2fa2))
* **deps:** bump svgo from 3.3.2 to 3.3.3 in /plugins/wp-graphql ([#3674](https://github.com/wp-graphql/wp-graphql/issues/3674)) ([23875a3](https://github.com/wp-graphql/wp-graphql/commit/23875a39c0d835b1dd249726f6bbfaf0a628465b))
* **deps:** bump the npm-prod-minor-patch group across 1 directory with 5 updates ([#3739](https://github.com/wp-graphql/wp-graphql/issues/3739)) ([6f51727](https://github.com/wp-graphql/wp-graphql/commit/6f5172707a60e2697f4acb6c392eecdca7dddded))
* **deps:** bump yaml in /plugins/wp-graphql ([#3671](https://github.com/wp-graphql/wp-graphql/issues/3671)) ([fbde422](https://github.com/wp-graphql/wp-graphql/commit/fbde42280827e2d519bc518af558d78f18115591))


### Bug Fixes

* **deps-dev:** bump phpstan/phpstan from 2.1.40 to 2.1.44 in /plugins/wp-graphql in the wp-graphql-composer-dev-minor-patch group ([#3642](https://github.com/wp-graphql/wp-graphql/issues/3642)) ([7d1c3f4](https://github.com/wp-graphql/wp-graphql/commit/7d1c3f43f3ad7b6772b3fb7bfcf4e3452facde30))
* **deps:** bump appsero/client from 2.0.5 to 2.0.6 in /plugins/wp-graphql in the wp-graphql-composer-patch group ([#3644](https://github.com/wp-graphql/wp-graphql/issues/3644)) ([a3fe06a](https://github.com/wp-graphql/wp-graphql/commit/a3fe06ae8fc9b97ee59bac077ac290ebca2f3aaf))
* **deps:** bump webonyx/graphql-php from 15.30.2 to 15.31.2 in /plugins/wp-graphql ([#3646](https://github.com/wp-graphql/wp-graphql/issues/3646)) ([f98b41f](https://github.com/wp-graphql/wp-graphql/commit/f98b41f5dc0a95d04892159b7902c09a677fa4c1))
* **deps:** bump webonyx/graphql-php from 15.31.2 to 15.31.3 in /plugins/wp-graphql in the wp-graphql-composer-patch group ([#3729](https://github.com/wp-graphql/wp-graphql/issues/3729)) ([781e3dc](https://github.com/wp-graphql/wp-graphql/commit/781e3dc0f72145e9a31fa2d3fe5d3f44d8809290))

## [2.10.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.10.0...wp-graphql/v2.10.1) (2026-03-13)


### Bug Fixes

* no-cache headers for authenticated requests ([#3340](https://github.com/wp-graphql/wp-graphql/issues/3340)) ([#3619](https://github.com/wp-graphql/wp-graphql/issues/3619)) ([57624d6](https://github.com/wp-graphql/wp-graphql/commit/57624d66a92399f12a05e3546bb06bf0f454a03a))

## [2.10.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.9.1...wp-graphql/v2.10.0) (2026-03-11)


### New Features

* migrate WPGraphQL for ACF to monorepo ([#3581](https://github.com/wp-graphql/wp-graphql/issues/3581)) ([40967cb](https://github.com/wp-graphql/wp-graphql/commit/40967cb5e68a3e6964828d054a4323b2327b271d))


### Bug Fixes

* add capability check for comment update mutation ([#3616](https://github.com/wp-graphql/wp-graphql/issues/3616)) ([fa06f42](https://github.com/wp-graphql/wp-graphql/commit/fa06f4208cbb46df91a8a4fa6e4e9362173748d1))
* incorrect wpml_is_redirected filter hook types ([#3615](https://github.com/wp-graphql/wp-graphql/issues/3615)) ([5da103f](https://github.com/wp-graphql/wp-graphql/commit/5da103f61595986bc6f14e71cbdedeb4e5a038d3))
* resolve post by percent-encoded slug/URI when post_name is stored encoded ([#3582](https://github.com/wp-graphql/wp-graphql/issues/3582)) ([#3611](https://github.com/wp-graphql/wp-graphql/issues/3611)) ([a473d9b](https://github.com/wp-graphql/wp-graphql/commit/a473d9b9e6dc1bdf4350f6ea5f6847b769d42ea5))

## [2.10.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.9.1...wp-graphql/v2.10.0) (2026-03-11)


### Bug Fixes

* add capability check for comment update mutation ([#3616](https://github.com/wp-graphql/wp-graphql/issues/3616))

## [2.9.1](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.9.0...wp-graphql/v2.9.1) (2026-02-25)


### Bug Fixes

* Add class_exists check to is_graphql_http_request() to prevent fatal errors ([#3580](https://github.com/wp-graphql/wp-graphql/issues/3580)) ([51143f4](https://github.com/wp-graphql/wp-graphql/commit/51143f4295a7d3a1b0d961537557d802e8946971))
* **deps:** bump webonyx/graphql-php from 15.30.0 to 15.30.1 in /plugins/wp-graphql in the composer-minor-patch group across 1 directory ([#3564](https://github.com/wp-graphql/wp-graphql/issues/3564)) ([6f72a6f](https://github.com/wp-graphql/wp-graphql/commit/6f72a6f48727d689418b8eca312ba28656613b2e))
* **deps:** bump webonyx/graphql-php from 15.30.1 to 15.30.2 in /plugins/wp-graphql in the composer-minor-patch group across 1 directory ([#3584](https://github.com/wp-graphql/wp-graphql/issues/3584)) ([083d93a](https://github.com/wp-graphql/wp-graphql/commit/083d93a5bde9bc36af533b55aa8441018ae315c6))

## [2.9.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.8.0...wp-graphql/v2.9.0) (2026-02-11)


### New Features

* add core user admin preferences fields to User type ([#3571](https://github.com/wp-graphql/wp-graphql/issues/3571)) ([2ee4e9b](https://github.com/wp-graphql/wp-graphql/commit/2ee4e9b774e33e6f6a47f8ed0f16300a0009c284))
* import WPGraphQL IDE into monorepo ([#3542](https://github.com/wp-graphql/wp-graphql/issues/3542)) ([e7c1e33](https://github.com/wp-graphql/wp-graphql/commit/e7c1e336ee82e8fe020ca5d6052fa9d330185387))


### Bug Fixes

* correct version numbers in plugin files and improve version update script ([#3574](https://github.com/wp-graphql/wp-graphql/issues/3574)) ([caa1249](https://github.com/wp-graphql/wp-graphql/commit/caa1249a76ac39216367cd7f62df7b6358f81ffd))
* resolve all JavaScript linting errors in wp-graphql-ide ([#3548](https://github.com/wp-graphql/wp-graphql/issues/3548)) ([52c39e2](https://github.com/wp-graphql/wp-graphql/commit/52c39e24483344874ab742e9698da4ea5fabe9b6))

## [2.8.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.7.0...wp-graphql/v2.8.0) (2026-02-04)


### New Features

* Add internationalization (i18n) support for translations ([#3501](https://github.com/wp-graphql/wp-graphql/issues/3501)) ([9218222](https://github.com/wp-graphql/wp-graphql/commit/92182220fff63fb9beec1e5ae3599fa5c466eb06))
* import wp-graphql-smart-cache into monorepo ([#3504](https://github.com/wp-graphql/wp-graphql/issues/3504)) ([c496bd6](https://github.com/wp-graphql/wp-graphql/commit/c496bd633c127fbe58047d94fc5898d2b52375fa))


### Bug Fixes

* add step to replace x-release-please-version placeholders during deployment ([727a9ea](https://github.com/wp-graphql/wp-graphql/commit/727a9ea814eee8c99535d78c7becaad8cf5fbd6f))
* **deps:** bump webonyx/graphql-php from 15.29.4 to 15.30.0 in /plugins/wp-graphql in the composer-minor-patch group across 1 directory ([#3521](https://github.com/wp-graphql/wp-graphql/issues/3521)) ([77d5e92](https://github.com/wp-graphql/wp-graphql/commit/77d5e9277597db77dd128400d4534e48734e5ada))
* nodeByUri returns null for REST API endpoints and static file paths ([#3530](https://github.com/wp-graphql/wp-graphql/issues/3530)) ([1790771](https://github.com/wp-graphql/wp-graphql/commit/17907714ef845190b27507f25701d051dbd7d71b))
* Prevent password from being changed when updating user without password field ([#3532](https://github.com/wp-graphql/wp-graphql/issues/3532)) ([7c0ea91](https://github.com/wp-graphql/wp-graphql/commit/7c0ea911a43f467be19752b017fb00b04a48ba3a))
* replace x-release-please-version placeholders with 2.7.0 ([143f407](https://github.com/wp-graphql/wp-graphql/commit/143f407b6fb5ff9fb698ee6f253fbe7bd7d960fb))
* use clean build directory for WordPress.org deployment ([#3502](https://github.com/wp-graphql/wp-graphql/issues/3502)) ([55298a4](https://github.com/wp-graphql/wp-graphql/commit/55298a4157060b2d032e8a2ccb9e6c17e58dd260))

## [2.7.0](https://github.com/wp-graphql/wp-graphql/compare/wp-graphql/v2.6.0...wp-graphql/v2.7.0) (2026-01-22)


### New Features

* add siteIcon and siteIconUrl fields to GeneralSettings ([#3475](https://github.com/wp-graphql/wp-graphql/issues/3475)) ([f5a2567](https://github.com/wp-graphql/wp-graphql/commit/f5a25673aa3545e42cbed784afa41eeaa2e140a6))


### Bug Fixes

* add sanitization to additional settings fields ([#3480](https://github.com/wp-graphql/wp-graphql/issues/3480)) ([ffc8aa8](https://github.com/wp-graphql/wp-graphql/commit/ffc8aa86ed6c62f4982667bc30a50bf0bc3acbb8))
* add sanitization to graphql_endpoint setting ([#3476](https://github.com/wp-graphql/wp-graphql/issues/3476)) ([7cbb246](https://github.com/wp-graphql/wp-graphql/commit/7cbb246bd32be13f8f7cdc28ec6e662f34bf7e64))
* **deps:** bump webonyx/graphql-php from 15.29.3 to 15.29.4 in /plugins/wp-graphql in the composer-minor-patch group across 1 directory ([#3487](https://github.com/wp-graphql/wp-graphql/issues/3487)) ([1d7762f](https://github.com/wp-graphql/wp-graphql/commit/1d7762f4ba2a6d982d990a8e877f157f8b53aaa4))
* GraphiQL IDE improvements for LocalWP and toolbar buttons ([#3486](https://github.com/wp-graphql/wp-graphql/issues/3486)) ([8230dad](https://github.com/wp-graphql/wp-graphql/commit/8230dadc3796b6098f0868d0313b055a581ac4f8))

## v2.6.0 - 2026-01-12

### New Features

- feat: refactor experiment registry for better testability ([#3453](https://github.com/jasonbahl/automation-tests/pull/3453))

### Other Changes

- ci: optimize CI matrix with minimal/full modes ([#3465](https://github.com/jasonbahl/automation-tests/pull/3465))
- ci: evaluate Codecov alongside Coveralls for code coverage ([#3463](https://github.com/jasonbahl/automation-tests/pull/3463))
- ci: gitignore build directory and improve asset loading ([#3461](https://github.com/jasonbahl/automation-tests/pull/3461))
- test: only apply URL rewriting for Codeception tests, not Playwright e2e ([#3460](https://github.com/jasonbahl/automation-tests/pull/3460))
- test: bump Codeception to v3.7 ([#3456](https://github.com/jasonbahl/automation-tests/pull/3456))
- chore: update node, npm, and composer deps ([#3454](https://github.com/jasonbahl/automation-tests/pull/3454))
- ci: replace custom docker with wp-env ([#3451](https://github.com/jasonbahl/automation-tests/pull/3451))



## v2.5.4 - 2026-01-01

### New Features

- feat: refactor experiment registry for better testability ([#3453](https://github.com/jasonbahl/automation-tests/pull/3453))

### Other Changes

- release: next version 📦 ([#3452](https://github.com/jasonbahl/automation-tests/pull/3452))
- ci: replace custom docker with wp-env ([#3451](https://github.com/jasonbahl/automation-tests/pull/3451))

## v2.5.3 - 2025-11-24

### Other Changes

- fix(#3438, #1999): Media item privacy inheritance and attachment status queries  ([#3444](https://github.com/jasonbahl/automation-tests/pull/3444))
- chore: cleanup orphaned files and configs ([#3442](https://github.com/jasonbahl/automation-tests/pull/3442))



## v2.5.2 - 2025-11-19

### Bug Fixes

- fix: Prevent fatal error when updating options via /wp-admin/options.php  ([#3440](https://github.com/jasonbahl/automation-tests/pull/3440))



## v2.5.1 - 2025-10-30

### Bug Fixes

- fix: Add fallback sizes to MediaItemSizeEnum when intermediate sizes are disabled ([#3433](https://github.com/jasonbahl/automation-tests/pull/3433))



## v2.5.0 - 2025-10-24

> **Note:** Version 2.4.0 was skipped due to an issue with the release automation workflow where the version was bumped twice (once manually and once by the workflow). The fixes included in this release were originally intended for v2.4.0, but to maintain consistency with the WordPress.org deployment, we're releasing as v2.5.0 instead. The workflow has been updated to prevent this issue in future releases.

### New Features

- feat: Implement WPGraphQL Experiments API ([#3428](https://github.com/jasonbahl/automation-tests/pull/3428))
- feat: Add namespaced get/set API to AppContext (with deprecation for dynamic properties) ([#3429](https://github.com/jasonbahl/automation-tests/pull/3429))

### Bug Fixes

- fix: Release Workflow Version Skipping Issue ([#3426](https://github.com/jasonbahl/automation-tests/pull/3426))
- fix: use get_query_args and merge args instead of override via set_query_arg ([#3424](https://github.com/jasonbahl/automation-tests/pull/3424))



## v2.3.8 - 2025-10-24

### New Features

- feat: Implement WPGraphQL Experiments API ([#3428](https://github.com/jasonbahl/automation-tests/pull/3428))
- feat: Add namespaced get/set API to AppContext (with deprecation for dynamic properties) ([#3429](https://github.com/jasonbahl/automation-tests/pull/3429))

### Bug Fixes

- fix: Release Workflow Version Skipping Issue ([#3426](https://github.com/jasonbahl/automation-tests/pull/3426))
- fix: use get_query_args and merge args instead of override via set_query_arg ([#3424](https://github.com/jasonbahl/automation-tests/pull/3424))

## v2.3.7 - 2025-10-01

### Bug Fixes

- fix: Prevent bad string injection in plugin update message (#3318) ([#3419](https://github.com/jasonbahl/automation-tests/pull/3419))



## v2.3.6 - 2025-09-08

### Bug Fixes

- fix: update failing e2e tests for graphiql ([#3414](https://github.com/jasonbahl/automation-tests/pull/3414))
- fix: Prevent printed scripts from breaking GraphQL responses ([#3413](https://github.com/jasonbahl/automation-tests/pull/3413))
- fix: prevent changeset deletions from being synced back to develop ([#3412](https://github.com/jasonbahl/automation-tests/pull/3412))
- fix: wp 6.8 test failures ([#3410](https://github.com/jasonbahl/automation-tests/pull/3410))
- fix: Move graphql_root_value filter execution to runtime for access to request params ([#3406](https://github.com/jasonbahl/automation-tests/pull/3406))
- fix: make  void and call on  ([#3371](https://github.com/jasonbahl/automation-tests/pull/3371))

### Other Changes

- chore: update npm deps ([#3408](https://github.com/jasonbahl/automation-tests/pull/3408))
- chore: update composer deps ([#3407](https://github.com/jasonbahl/automation-tests/pull/3407))
- refactor: prepare deprecations for v3 removal ([#3400](https://github.com/jasonbahl/automation-tests/pull/3400))



## v2.3.5 - 2025-09-01

### Bug Fixes

- fix: prevent changeset deletions from being synced back to develop ([#3412](https://github.com/jasonbahl/automation-tests/pull/3412))
- fix: wp 6.8 test failures ([#3410](https://github.com/jasonbahl/automation-tests/pull/3410))
- fix: Move graphql_root_value filter execution to runtime for access to request params ([#3406](https://github.com/jasonbahl/automation-tests/pull/3406))

### Other Changes

- chore: update npm deps ([#3408](https://github.com/jasonbahl/automation-tests/pull/3408))
- chore: update composer deps ([#3407](https://github.com/jasonbahl/automation-tests/pull/3407))
- refactor: prepare deprecations for v3 removal ([#3400](https://github.com/jasonbahl/automation-tests/pull/3400))



## v2.3.4 - 2025-08-15

### Bug Fixes

- fix: make  void and call on  ([#3371](https://github.com/jasonbahl/automation-tests/pull/3371))

## v2.3.3 - 2025-06-17

### Bug Fixes

- fix: update skipped since tags ([#3372](https://github.com/jasonbahl/automation-tests/pull/3372))
- fix: check for preloaded AppContext::get_loader() ([#3384](https://github.com/jasonbahl/automation-tests/pull/3384))
- fix: cleanup  logic ([#3383](https://github.com/jasonbahl/automation-tests/pull/3383))

### Other Changes

- chore: improve type safety of  and schema registration ([#3382](https://github.com/jasonbahl/automation-tests/pull/3382))
- refactor: cleanup  class to reduce complexity and improve type safety ([#3381](https://github.com/jasonbahl/automation-tests/pull/3381))
- perf: refactor  to lazy-load dataloaders ([#3380](https://github.com/jasonbahl/automation-tests/pull/3380))
- chore: update Composer dev-deps and PHPCs ruleset ([#3379](https://github.com/jasonbahl/automation-tests/pull/3379))
- chore: expose array shape for   ([#3374](https://github.com/jasonbahl/automation-tests/pull/3374))
- chore: expose array shapes for register_graphql_enum_type()  ([#3373](https://github.com/jasonbahl/automation-tests/pull/3373))
- chore: narrow/fix php types on WPGraphQL, Server, Utils namespaces ([#3368](https://github.com/jasonbahl/automation-tests/pull/3368))



## v2.3.2 - 2025-06-15

### Other Changes

- chore: improve type safety of  and schema registration ([#3382](https://github.com/jasonbahl/automation-tests/pull/3382))
- refactor: cleanup  class to reduce complexity and improve type safety ([#3381](https://github.com/jasonbahl/automation-tests/pull/3381))
- perf: refactor  to lazy-load dataloaders ([#3380](https://github.com/jasonbahl/automation-tests/pull/3380))
- chore: update Composer dev-deps and PHPCs ruleset ([#3379](https://github.com/jasonbahl/automation-tests/pull/3379))



## v2.3.1 - 2025-06-01

### Other Changes

- chore: expose array shape for   ([#3374](https://github.com/jasonbahl/automation-tests/pull/3374))
- chore: expose array shapes for register_graphql_enum_type()  ([#3373](https://github.com/jasonbahl/automation-tests/pull/3373))
- chore: narrow/fix php types on WPGraphQL, Server, Utils namespaces ([#3368](https://github.com/jasonbahl/automation-tests/pull/3368))

## v2.3.0 - 2025-04-28

### New Features

- feat: lazy loading fields for Object Types and Interface Types ([#3356](https://github.com/jasonbahl/automation-tests/pull/3356))
- feat: Update Enum Type descriptions ([#3355](https://github.com/jasonbahl/automation-tests/pull/3355))

### Bug Fixes

- fix: don't initialize  twice in class constructor ([#3369](https://github.com/jasonbahl/automation-tests/pull/3369))
- fix: cleanup Model fields for better source-of-truth and type-safety. ([#3363](https://github.com/jasonbahl/automation-tests/pull/3363))
- fix: bump  and remove 7.3 references ([#3360](https://github.com/jasonbahl/automation-tests/pull/3360))

### Other Changes

- chore: improve type-safety for  class ([#3367](https://github.com/jasonbahl/automation-tests/pull/3367))
- chore: add array shapes to  and  ([#3366](https://github.com/jasonbahl/automation-tests/pull/3366))
- chore: inline (non-breaking) native return types ([#3362](https://github.com/jasonbahl/automation-tests/pull/3362))
- chore: implement array shapes for  ([#3364](https://github.com/jasonbahl/automation-tests/pull/3364))
- chore: Test compatibility with WordPress 6.8 ([#3361](https://github.com/jasonbahl/automation-tests/pull/3361))
- ci: trigger Codeception workflow more often ([#3359](https://github.com/jasonbahl/automation-tests/pull/3359))
- chore: Update Composer deps ([#3358](https://github.com/jasonbahl/automation-tests/pull/3358))



## v2.2.0 - 2025-04-15

### New Features

- feat: add support for graphql_description on register_post_type and register_taxonomy ([#3346](https://github.com/jasonbahl/automation-tests/pull/3346))

### Other Changes

- chore: update  placeholder that didn't properly get replaced during release ([#3349](https://github.com/jasonbahl/automation-tests/pull/3349))
- chore: update interface descriptions ([#3347](https://github.com/jasonbahl/automation-tests/pull/3347))

## v2.1.1 - 2025-03-19

### Bug Fixes

- fix: Avoid the deprecation warning when sending null header values ([#3338](https://github.com/jasonbahl/automation-tests/pull/3338))

### Other Changes

- chore: update README's for github workflows ([#3343](https://github.com/jasonbahl/automation-tests/pull/3343))
- chore: update cursor rules to use .cursor/rules instead of .cursorrules ([#3333](https://github.com/jasonbahl/automation-tests/pull/3333))
- chore: add WPGraphQL IDE to the extensions page ([#3332](https://github.com/jasonbahl/automation-tests/pull/3332))



## 2.1.0

### New Features
- [#3320](https://github.com/wp-graphql/wp-graphql/pull/3320): feat: add filter to Request::is_valid_http_content_type to allow for custom content types with POST method requests

### Chores / Bugfixes
- [#3314](https://github.com/wp-graphql/wp-graphql/pull/3314): fix: use version_compare to simplify incompatible dependent check
- [#3316](https://github.com/wp-graphql/wp-graphql/pull/3316): docs: update changelog and upgrade notice
- [#3325](https://github.com/wp-graphql/wp-graphql/pull/3325): docs: update quick-start.md
- [#3190](https://github.com/wp-graphql/wp-graphql/pull/3190): docs: add developer docs for `AbstractConnectionResolver`

## 2.0.0

### BREAKING CHANGE UPDATE
This is a major update that drops support for PHP versions below 7.4 and WordPress versions below 6.0. We've written more about the update here:
- https://www.wpgraphql.com/2024/12/16/wpgraphql-v2-0-is-coming-heres-what-you-need-to-know
- https://www.wpgraphql.com/2024/12/16/wpgraphql-v2-0-technical-update-breaking-changes

## 1.32.1

### Chores / Bugfixes
- [#3308](https://github.com/wp-graphql/wp-graphql/pull/3308): fix: update term mutation was preventing terms from removing the parentId

## 1.32.0

### Upgrade Notice
In [#3293](https://github.com/wp-graphql/wp-graphql/pull/3293) a bug was fixed in how the `MediaDetails.file` field resolves. The previous behavior was a bug, but might have been used as a feature. If you need the field to behave the same as it did prior to this bugfix, you can [follow the instructions here](https://github.com/wp-graphql/wp-graphql/pull/3293) to override the field's resolver to how it worked before.

### New Features
- [#3294](https://github.com/wp-graphql/wp-graphql/pull/3294): feat: introduce new fields for getting mediaItem files and filePaths

### Chores / Bugfixes
- [#3293](https://github.com/wp-graphql/wp-graphql/pull/3293): fix: correct the resolver for the MediaDetails.file field to return the file name
- [#3299](https://github.com/wp-graphql/wp-graphql/pull/3299): chore: restore excluded PHPCS rules
- [#3301](https://github.com/wp-graphql/wp-graphql/pull/3301): fix: React backwards-compatibility with WP < 6.6
- [#3302](https://github.com/wp-graphql/wp-graphql/pull/3302): chore: update NPM dependencies
- [#3297](https://github.com/wp-graphql/wp-graphql/pull/3297): fix: typo in `Extensions\Registry\get_extensions()` method name
- [#3303](https://github.com/wp-graphql/wp-graphql/pull/3303): chore: cleanup git cache
- [#3298](https://github.com/wp-graphql/wp-graphql/pull/3298): chore: submit GF, Rank Math, and Headless Login plugins
- [#3287](https://github.com/wp-graphql/wp-graphql/pull/3287): chore: fixes the syntax of the readme.txt so that the short description is shown on WordPress.org
- [#3284](https://github.com/wp-graphql/wp-graphql/pull/3284): fix: Updated docs link for example of hierarchical data
