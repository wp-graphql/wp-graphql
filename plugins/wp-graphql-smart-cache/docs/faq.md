# Frequently Asked Questions

## What's the price of this plugin?

This plugin is free!

## Is this plugin on the WordPress.org repo?

Yes, it is available on the [WordPress.org plugin directory](https://wordpress.org/plugins/wpgraphql-smart-cache/).

## Can I install the plugin using Composer?

Yes, install it from [WPackagist](https://wpackagist.org/) with `composer require wpackagist-plugin/wpgraphql-smart-cache`. See the [installation guide](./installation.md#install-with-composer).

The `wp-graphql/wp-graphql-smart-cache` package on packagist.org is no longer updated and is marked abandoned, so don't use it.

## Does this plugin only work on WP Engine?

This plugin was built to work in WordPress on any WordPress host.

The [Network Cache](./network-cache.md) functionality requires specific functionality from the host's network cache layer to work properly.

We've partnered with WP Engine to get this functionality working for WP Engine customers, but we hope to see more hosts support GraphQL caching and Cache Invalidation at the network cache level.

We have a [hosting guide](./network-cache.md#hosting-guide) for hosts that are interested in providing support.

## How do I configure my GraphQL Client to work with WPGraphQL Smart Cache?

