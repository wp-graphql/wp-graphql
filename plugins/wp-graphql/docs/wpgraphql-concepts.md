---
uri: "/docs/wpgraphql-concepts/"
title: "WPGraphQL Concepts"
---

This page covers some opinionated concepts of GraphQL that are implemented by WPGraphQL

## Relay Specification

Many GraphQL APIs, including WPGraphQL adhere to the Relay Specification for GraphQL Servers.

While GraphQL itself prescribes almost nothing in terms of how a GraphQL Schema is designed, it can be easy to design a naive schema that will not hold up to real-world use cases.

The Relay Specification came about as Facebook engineers used GraphQL in production. The specification provides guidance for concepts such as Object Identification and Global ID, Connections and Mutations.

### Node & Global ID

Every object in WordPress is treated as an individual "[node](https://relay.dev/docs/guides/graphql-server-specification/#object-identification)" in GraphQL. Posts are nodes. Pages are nodes. Categories, tags, users, comments, menu items, etc are all considered "nodes".

And each "node" in the Graph can be identified by a unique ID.

In WordPress, IDs are not truly unique. There can be a Post with ID `1`, a User with ID `1`, a Category with ID `1` and a Comment with ID `1`. WPGraphQL generates opaque global IDs for entities by hashing the underlying loader type and the database id. So, objects loaded by the Post loader get a global ID of `base_64_encode( 'post:' . $database_id );`. So, a Post with the database ID of `1` would have a global ID of `cG9zdDox`.

From PHP, each model's static `to_global_id()` method builds the same ID, so you don't need to know which type it encodes. For example, `\WPGraphQL\Model\Post::to_global_id( 1 )` returns `cG9zdDox`, and `\WPGraphQL\Model\Menu::to_global_id( 3 )` encodes the `term` type that menus use.

`from_global_id()` goes the other way, and only accepts the model's own type, so an ID of another kind is rejected instead of being read as a database ID:

```php
\WPGraphQL\Model\Post::from_global_id( 'cG9zdDox' );    // '1'
\WPGraphQL\Model\Comment::from_global_id( 'cG9zdDox' ); // null, it's a post's ID
\WPGraphQL\Model\Post::from_global_id( 'not-an-id' );   // null
```

It returns a string, so cast it (for example with `absint()`) when you need a database ID. Models that share a type accept each other's IDs, since the ID can't tell them apart: `\WPGraphQL\Model\MenuItem::from_global_id()` accepts a post's ID.

#### Which global IDs a query field accepts

Root query fields that take a global ID for one kind of object, such as `comment(id:)`, `post(id:)` or `user(id:)`, accept it when the `node` field would load it as that kind of object. A global ID for something else returns `null`, instead of the object of the right kind that happens to have the same number:

```graphql
{
  # cG9zdDo1 is the global ID of post 5
  comment(id: "cG9zdDo1") { databaseId } # null, not comment 5
}
```

Because the check follows how `node` loads IDs, IDs issued in an older format keep working (menu items used to have `nav_menu_item:<id>` IDs), and so do IDs whose type an extension registers for a loader of the same kind.

To apply the same rule in your own resolvers, pass the global ID and the key of the loader you load the object with:

```php
$comment_id = \WPGraphQL\Data\DataSource::get_node_id_from_global_id( $args['id'], $context, 'comment' );

if ( null === $comment_id ) {
	return null; // Malformed, or the ID of a different kind of object.
}

return $context->get_loader( 'comment' )->load_deferred( $comment_id );
```

`Model::from_global_id()` is stricter, since it only accepts the model's own type. Use it in PHP code that doesn't have the request's context, or for a type that has never had another ID format.

#### Which global IDs a mutation accepts

Mutations follow the same rule for every input that takes an ID, such as the `id` of the object to update or delete, `authorId`, `parentId` and a comment's `parent`. These inputs also accept a database ID. A global ID for a different kind of object is treated as invalid, so the mutation returns an error and changes nothing:

```graphql
mutation {
  # cG9zdDoxMg== is page 12, and dXNlcjo3 is user 7
  updatePage(input: { id: "cG9zdDoxMg==", parentId: "dXNlcjo3" }) {
    page { databaseId }
  }
}
```

```json
{
  "errors": [{ "message": "The parent ID is not a valid ID" }],
  "data": { "updatePage": null }
}
```

For a post's `parentId`, `0` and an empty string still mean no parent. A media item's `parentId` ignores them and keeps its current parent.

The terms connected to a post, such as `categories: { nodes: [{ id: "..." }] }`, are the exception: a term ID for a different kind of object is treated like a term that doesn't exist, rather than as an error. With `append: false`, the post's terms are replaced by the ones that were found.

Global IDs built from a post type or taxonomy name, such as one that decodes to `page:12`, the format WPGraphQL used before 1.0, are rejected too. Use the `id` field WPGraphQL returns, or the database ID.

For an input that takes either kind of ID, `DataSource::get_database_id_from_id()` returns the database ID, or `false` if the ID is malformed or for a different kind of object:

```php
$parent_id = \WPGraphQL\Data\DataSource::get_database_id_from_id( $input['parentId'], $context, 'post' );

if ( false === $parent_id ) {
	throw new \GraphQL\Error\UserError( __( 'The parent ID is not a valid ID', 'your-textdomain' ) );
}
```

WPGraphQL allows for a global ID to be passed to the root `node` field, like so:

```graphql
{
  node( id: "cG9zdDox" ) {
    __typename
  }
}
```

This would return something like the following:

```json
{
  "data": {
    "node": {
      "__typename": "Post"
    }
  }
}
```

This allows a client to access data of any type of node in the Graph if it's ID is provided, by using inline fragments, like so:

```graphql
{
  node(id: "cG9zdDox") {
    __typename
    ... on Post {
      id
      title
    }
  }
}
```

Which would return data like so:

```json
{
  "data": {
    "node": {
      "__typename": "Post",
      "id": "cG9zdDox",
      "title": "Hello World"
    }
  }
}
```

### Connections

[Connections](https://relay.dev/docs/guides/graphql-server-specification/#connections) are a concept introduced by the Relay Specification for handling lists and relationships between Nodes.

WPGraphQL makes heavy use of Connections to query lists of data and for querying relational data.

[Read more about how WPGraphQL uses connections](/docs/connections/).

### Mutations

GraphQL itself has no opinions on how Mutations are designed, but this freedom can also come at a cost. Without constraints, it's possible you might design a Mutation that would hardly be useful in real-life situations.

The Relay Specification has opinions on how Mutations should be designed in a GraphQL Schema, and WPGraphQL follows the [guidelines set forth](https://relay.dev/docs/guided-tour/updating-data/graphql-mutations/).

[Learn more about Mutations in WPGraphQL](/docs/wpgraphql-mutations/).

## Hooks: Actions and Filters

Actions and Filters are types of "Hooks", a convention provided by WordPress, that allow plugins and themes to hook in to certain parts of WPGraphQL Execution and do things.

- **[Actions](/actions/)**: Actions are hooks that execute at a specific time and allow functions to execute with certain context.
- **[Filters](/filters/)**: Filters are hooks that pass data through and allow 3rd party code to modify the data and except something to be returned.

## The Model Layer

WPGraphQL has a "Model Layer", or a series of PHP Classes that take WordPress objects, such as `WP_Post`, `WP_Comment`, etc and normalize the data to a GraphQL-friendly shape, and also applies logic to ensure the requested data is allowed to be seen by the requesting user.

For example, WordPress uses `snake_case` naming conventions, but GraphQL fields use `camelCase` naming conventions. WordPress also makes use of prefixes that don't necessarily make sense in the context of an API. For example, WordPress `$post->post_content` becomes $post->`content` in the WPGraphQL Post Model.

And fields that are sensitive, for example user email addresses, get checked in the Model Layer to ensure the user requesting the field has proper capabilities to see the data.

Let's take the following request, for example:

```graphql
{
  users {
    nodes {
      id
      name
      email
    }
  }
}
```

The WPGraphQL User Model will determine whether each user that was returned from the underlying WP\_User\_Query is allowed to be viewed by the user making the request. If the request is public, all users that are not published authors would be removed from the results, while published authors would still be included.

Then, the `email` field would return a null, even for the published authors, because that field is limited to logged in users.

So, a public request might get results like so, where published authors are returned, but their email address is excluded:

```json
{
  "data": {
    "users": {
      "nodes": [
        {
          "id": "dXNlcjo4",
          "name": "John Doe",
          "email": null
        },
        {
          "id": "dXNlcjoxMQ==",
          "name": "Jane Doe",
          "email": null
        },
     ]
  }
}
```

But, an authenticated request might return the following:

```json
{
  "data": {
    "users": {
      "nodes": [
        {
          "id": "dXNlcjo4",
          "name": "John Doe",
          "email": "john@example.com"
        },
        {
          "id": "dXNlcjoxMQ==",
          "name": "Jane Doe",
          "email": "jane@example.com"
        },
     ]
  }
}
```
