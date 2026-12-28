---
uri: "/installation-and-activation/"
title: "Installation and Activation"
---

In this guide, we will show how to get started using WPGraphQL for Advanced Custom Fields.

_If you are upgrading from another version, we recommend heading over to the [Upgrade Guide](./upgrade-guide.md)._

In order to use [WPGraphQL for ACF,](https://wordpress.org/plugins/wpgraphql-acf/) you will need a supported version of [WPGraphQL](https://www.wpgraphql.com/docs/quick-start#install) and [Advanced Custom Fields](https://www.advancedcustomfields.com/resources/getting-started-with-acf/) installed and activated. [Secure Custom Fields](#using-secure-custom-fields) works in place of Advanced Custom Fields, and ACF can also be [included in your theme](#using-acf-included-in-a-theme).

## Install from the WordPress Dashboard

-   Log in to your WordPress install
-   From the [Administration Panels](http://codex.wordpress.org/Administration_Panels), click on the [Plugin](http://codex.wordpress.org/Administration_Panels#Plugins) Menu
-   Under Plugins, click the “Add New” sub menu
-   Search for “WPGraphQL ACF”
-   Click the “Install Now” button on the WPGraphQL for ACF plugin (will likely be the first search result)

## Install with Composer

Installing plugins with [Composer](https://getcomposer.org/), a PHP dependency manager, allows you to avoid committing plugin code into your project’s version control.

WPGraphQL for ACF is available for installing with Composer from [wpackagist.org](https://wpackagist.org/search?q=wpgraphql-acf&type=any&search=).

Follow the instructions on [wpackagist.org](https://wpackagist.org/) to setup your composer.json file to install wpackagist plugins.

Then either modify your composer.json to add WPGraphQL for ACF as a requirement, or run `composer require wpackagist-plugin/wpgraphql-acf`

> **Note:** The `wp-graphql/wpgraphql-acf` package on packagist.org is no longer updated. Its last version is v2.4.1, and it is marked abandoned in favor of `wpackagist-plugin/wpgraphql-acf`. If your project requires `wp-graphql/wpgraphql-acf`, switch to the WPackagist package.

## Installing a .zip from Github

If you want to install the plugin using a .zip file from Github, you will need to download the .zip from the Github releases page, and NOT by downloading the main .zip from the repo.

WPGraphQL for ACF is developed in the [WPGraphQL monorepo](https://github.com/wp-graphql/wp-graphql), and releases are published on [the monorepo releases page](https://github.com/wp-graphql/wp-graphql/releases). Look for releases tagged `wp-graphql-acf`.

Each release has an “assets” section below the release notes where you will find a “wpgraphql-acf.zip” asset that can be downloaded and installed in your WordPress site.

You can either Upload the .zip file to your WordPress dashboard under the “Plugins > Add New” page, or you can unzip the plugin into your WordPress install’s `wp-content/plugins` directory on your server.

## Using Secure Custom Fields

[Secure Custom Fields](https://wordpress.org/plugins/secure-custom-fields/) (SCF) is the WordPress.org fork of ACF, and WPGraphQL for ACF works with it the same way it works with ACF PRO. SCF includes the field types that are PRO-only in ACF, such as Repeater, Flexible Content, Clone and Gallery, along with Options Pages and ACF Blocks, and they're all exposed to the GraphQL schema with nothing extra to configure.

Install and activate either ACF or SCF, not both. The full WPGraphQL for ACF test suite runs against SCF in CI, alongside ACF Free and ACF PRO.

## Using ACF included in a theme

ACF can be [included in a theme or plugin](https://www.advancedcustomfields.com/resources/including-acf-within-a-plugin-or-theme/) instead of installed as its own plugin. WPGraphQL for ACF works with ACF included this way, and its field groups appear in the GraphQL Schema the same as with the ACF plugin. WPGraphQL for ACF itself still needs to be installed and activated as a plugin.

WPGraphQL for ACF checks whether ACF is loaded on the `after_setup_theme` action, at priority 5, so ACF needs to be included by then:

- **Works:** including ACF directly in your theme's `functions.php`, as the ACF guide above shows, or from a plugin or must-use plugin.
- **Doesn't work:** including ACF from a hook that runs later, such as an `after_setup_theme` callback at the default priority (10) or an `init` callback. WPGraphQL for ACF won't find ACF, and none of your field groups will be in the schema.

```php
// In your theme's functions.php
define( 'MY_ACF_PATH', get_stylesheet_directory() . '/includes/acf/' );
include_once MY_ACF_PATH . 'acf.php';
```

ACF included in a theme is supported starting with WPGraphQL for ACF 3.3.1. In earlier versions, WPGraphQL for ACF checked for ACF before the theme loaded, so it didn't load and no field groups were added to the schema.

## Verifying Installation

After installation, there will be added User Interface elements on your “ACF > Field Groups” page in the WordPress dashboard where you can see the GraphQL Type that will represent each ACF Field Group in the Schema, the GraphQL Interfaces the Type implements, and the GraphQL Location (the Type(s) in the Schema that have access to the Field Group).  

![](images/CleanShot-2023-11-21-at-13.13.54-1024x527.png)

Each ACF Field Group will also have a “GraphQL” tab under “Settings”.

![](images/CleanShot-2023-11-21-at-13.16.28.png)

In addition to the UI changes in the WordPress dashboard, your GraphQL Schema should now have the “AcfFieldGroup” Type in the Schema which you can verify by searching the Schema Docs using the GraphiQL IDE in your WordPress dashboard.

![](images/CleanShot-2023-11-21-at-13.17.09.png)

If you do not see these additional UI elements in your WordPress dashboard, and/or the “AcfFieldGroup” Type in your GraphQL Schema, double check that you have installed and activated the plugin correctly, and have the appropriate dependencies installed and active.
