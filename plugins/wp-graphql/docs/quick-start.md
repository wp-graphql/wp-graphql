---
uri: "/docs/quick-start/"
title: "Quick Start"
---

WPGraphQL is a WordPress plugin that allows developers to interact with WordPress data using [GraphQL](/docs/intro-to-graphql/).

This quick start guide is intended for developers that want to use GraphQL with WordPress. This guide will be most useful for developers already familiar with WordPress. If you're brand new to WordPress, you should check out the [Intro to WordPress](/docs/intro-to-wordpress/) guide.

## Install

WPGraphQL is a [WordPress plugin](https://www.wpbeginner.com/beginners-guide/what-are-wordpress-plugins-how-do-they-work/), so in order to use WPGraphQL with WordPress, it must first be installed and activated.

There are a few methods to install plugins to WordPress.

### Install from your WordPress Dashboard

- Log in to your WordPress install
- From the [Administration Panels](http://codex.wordpress.org/Administration_Panels), click on the [Plugin](http://codex.wordpress.org/Administration_Panels#Plugins) Menu
- Under Plugins, click the “Add New” sub menu
- Search for “WPGraphQL”
- Click the “Install Now” button on the WPGraphQL plugin (should be the first one)
- After installation, you will find a new menu item “GraphQL” and in the top Admin Bar will be a "GraphiQL IDE" menu item.
- Choose your WordPress Permalink Setting. Under Settings, click Permalinks. WordPress defaults to Plain permalink structure which exposes GraphQL at /index.php?graphql. Select one of the other settings to expose GraphQL at the /graphql endpoint.

### Other Install Methods

If you prefer not to install WPGraphQL from the WordPress.org repository, you can also install from GitHub or Composer.

#### Install with Composer

Installing plugins with [Composer](https://getcomposer.org/), a PHP dependency manager, allows you to avoid committing plugin code into your project's version control.

WPGraphQL is available for installing with Composer from [wpackagist.org](https://wpackagist.org/search?q=wp-graphql\&type=any\&search=).

> **Note:** The `wp-graphql/wp-graphql` package on packagist.org is no longer updated. Its last version is v2.6.0, so it is missing every fix released since then, including security fixes. It is marked abandoned in favor of `wpackagist-plugin/wp-graphql`. If your project requires `wp-graphql/wp-graphql`, switch to the WPackagist package below.

You can add WPGraphQL as a dependency to your project with the following command: 

```bash
composer require wpackagist-plugin/wp-graphql
```

Below is an example of a composer.json file with WPGraphQL added as as a plugin dependency:

```json {5-12,14-16,19-21}
{
    "name": "your-name/your-project",
    "description": "Your WordPress Project",
    "repositories":[
        {
            "type":"composer",
            "url":"https://wpackagist.org",
            "only": [
                "wpackagist-plugin/*",
                "wpackagist-theme/*"
            ]
        }
    ],
    "require": {
        "wpackagist-plugin/wp-graphql": "^2.0"
    },
    "extra": {
        "installer-paths": {
            "wp-content/plugins/{$name}/": [
                "type:wordpress-plugin"
            ]
        }
    }
}
```

You can read more about using Composer, Packagist and WPackagist below:

  - [Using Composer with WordPress](https://roots.io/using-composer-with-wordpress/)
  - [WPackagist.org](https://wpackagist.org/)
  - [Composer: Basic Usage](https://getcomposer.org/doc/01-basic-usage.md)
  - [Composer: Package Types](https://getcomposer.org/doc/04-schema.md#type)

#### Download Zip from Github

Starting with the [v1.2.5 release](https://github.com/wp-graphql/wp-graphql/releases/tag/v1.2.5), a zip of the compiled plugin is added as a release asset to each release.

To download, navigate to the Releases page, and find the release you would like to install.

Under the "assets" section of the release will be a `wp-graphql.zip` file that you can download and install from your WordPress dashboard, or by adding the unzipped plugin to your WordPress `wp-content/plugins` directory.

#### Clone from Github

This install method is recommended for contributors that would like to submit pull requests to the codebase. This step assumes you have [Node.js](https://nodejs.org/) (v20+), [Composer](https://getcomposer.org/doc/00-intro.md), and [git](https://git-scm.com/book/en/v2/Getting-Started-Installing-Git) installed locally, and [SSH keys setup with Github](https://docs.github.com/en/github/authenticating-to-github/generating-a-new-ssh-key-and-adding-it-to-the-ssh-agent).

> **Note:** WPGraphQL is now part of a [monorepo](https://github.com/wp-graphql/wp-graphql). The plugin is located at `plugins/wp-graphql/` in the repository.

1. Clone the monorepo: `git clone git@github.com:wp-graphql/wp-graphql.git`
1. Navigate to the plugin directory: `cd wp-graphql/plugins/wp-graphql`
1. Run the following command to install PHP dependencies: `composer install` (or `composer install --no-dev` for production)
1. Run the following commands to build the JavaScript assets (required for GraphiQL IDE):
   ```bash
   npm ci
   npm run build
   ```
1. Create a symlink or copy the plugin to your WordPress plugins directory:
   ```bash
   # From your WordPress wp-content/plugins directory:
   ln -s /path/to/wp-graphql/plugins/wp-graphql wp-graphql
   # Or copy it:
   cp -r /path/to/wp-graphql/plugins/wp-graphql /path/to/wordpress/wp-content/plugins/
   ```
1. From the [Administration Panels](http://codex.wordpress.org/Administration_Panels), click on the [Plugin](http://codex.wordpress.org/Administration_Panels#Plugins) Menu
1. WPGraphQL should now show up as a plugin.
1. Click "Activate"

Alternatively, you can use `wp-env` from the monorepo root for local development. See the [Development Guide](https://github.com/wp-graphql/wp-graphql/blob/main/docs/DEVELOPMENT.md) for details.

> **Note:** The `/build` directory containing compiled JavaScript assets is not included in the repository. If you skip the npm build step, the GraphiQL IDE and Extensions pages will show a message with instructions to build the assets.

## Use GraphiQL and Write your first GraphQL Query

Once WPGraphQL is installed and activated, it's time to write your first [GraphQL Query](/docs/intro-to-graphql/).

WPGraphQL includes a helpful tool called Graph*i*QL [IDE](https://www.redhat.com/en/topics/middleware/what-is-ide#:~:text=An%20integrated%20development%20environment%20%28IDE,graphical%20user%20interface%20%28GUI%29.), a tool that allows you to explore your GraphQL Schema end execute GraphQL Queries and Mutations.

### Open GraphiQL

Open the Graph*i*QL IDE by clicking the "GraphiQL IDE" button in your WordPress Admin Bar.

![Screenshot of the GraphiQL IDE button in the WordPress Admin Bar](./images/quick-graphiql-ide.png)

This will take you to the GraphiQL IDE page.

![Screenshot of GraphiQL IDE in the WordPress Dashboard](./images/quick-graphiql-ide-wordpress.png)

### Search the Schema

Click the "Docs" button at the top right of the Graph*i*QL IDE.

This will expand a "Documentation Explorer" that can be used to see what Types and Fields are available in the WPGraphQL Schema.

Let's search the Schema for something WordPress is known for: "Posts"

In the "Search Schema" field, enter the word "posts". You should see results similar to the below screen recording.

![Screen recording showing a search for "posts" in GraphiQL Docs Explorer](./images/quick-graphiql-search-posts.gif)

### Write Your First WPGraphQL Query

In the left pane, select the grayed out text and delete it.

Then paste in the following:

```graphql
query {
  posts {
    nodes {
      id
      title
    }
  }
}
```

Then click the "Play" button to execute the query.

Your Query will be sent to your site's WPGraphQL API endpoint and will return results that match the data that you asked for.

![Screen Recording of GraphiQL IDE executing a GraphQL Query for a list of posts](./images/quick-wp-graphql-first-query.gif)

## Next Steps

Now that you have WPGraphQL installed and activated and have written your first query, consider some of the following guides to get more familiar with using GraphQL with WordPress:

- [Intro to GraphQL](/docs/intro-to-graphql/)
- [Intro to WordPress](/docs/intro-to-wordpress/)
- [Build your first WPGraphQL Extension](/docs/build-your-first-wpgraphql-extension/)
