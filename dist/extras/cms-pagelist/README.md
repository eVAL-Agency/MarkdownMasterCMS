---
title: Extra - CMS-Pagelist
---

Provide a block of content from a collection, eg: a list of blog posts or a list of authors.


## Initialization

To load this plugin, add the following to the `extras` block in your
[config.php](https://markdownmaster.com/docs/site-configuration.html) or
theme [settings.php](https://markdownmaster.com/docs/theme-development.html):

```php
'extras' => [
    // ...
    
    'cms-pagelist' => [],
    
    // ...
],
```


## Configuration

N/A


## Required Schema

N/A


## Usage

```html
<cms-pagelist type="posts"></cms-pagelist>
```

Note, when used in Markdown files, the directive must be on a single line.

```markdown
<cms-pagelist type="posts" sort="recent" limit="4"></cms-pagelist>
```

**New in v5.1.0:**

URLs can also be specified inside the pagelist directly as `<a/>` tags.
This provides SEO links to the content and serves as a basis of what pages to pull.

Renders two specified posts with the 'posts-embed' layout:

```markdown
<cms-pagelist type="posts" layout="posts-embed">
    <a href="/posts/example-cats.html"></a>
    <a href="/posts/example-snakes.html"></a>
</cms-pagelist>
```

This is a shortcut to specify the `permalink` filter attribute for the collection.

### Attributes


| Parameter  | Req. | Example          | Description                                                              |
|------------|------|------------------|--------------------------------------------------------------------------|
| type       | yes* | "posts", "pages" | Any valid content type defined on your site                              |
| layout     | no   | "post-list"      | Layout to use for rendering content, useful for controlling UX           |
| sort       | no   | "datetime-r"     | Sort results by a specific key                                           |
| limit      | no   | 5                | Limit the number of results returned                                     |
| filter-*   | no   | "filter-tag"     | Filter results by a specific key                                         |
| related    | no   | "this"           | Retrieve related content based on tags (also defines type)               |
| fulltext   | no   | "1"              | Enable full text retrieval for page content                              |
| ensure-one | no   | "1"              | Ensure at least one result is present; will omit filters to achieve this |


#### Attribute `type`

Type is required and specifies the type of content to retrieve.

#### Attribute `sort`
Sort allows the content to be sorted, multiple sort keys can be specified by separating them with a comma.
Common sort options are:

* title - Sort by the page title alphabetically A-Z (title-r for reversed)
* random - Sort results randomly
* recent - Sort by the most recent date
* datetime - Sort by oldest first (or datetime-r for newest first)

#### Attribute `filter-*`

Filters can be any system or custom tag on pages, and multiple queries for the same filter
can be separated by a comma.  For example

```html
<cms-pagelist
    type="posts"
    layout="posts-embed"
    sort="recent"
    filter-author="<%= data.title %>, <%= data.alias %>"
    limit="9"
>
	Loading Content...
</cms-pagelist>
```

Here `author` is searched, with either the page `title` or the page `alias` used.

Regular expressions are also supported in values, for example to limit page results to a singular directory:

```html
<cms-pagelist
    type="posts"
    layout="posts-embed"
    sort="recent"
    filter-permalink="~ /posts/[^/]*.html"
    limit="9"
>Loading...</cms-pagelist>
```



All filter value modifiers include:

* `~` - Regular expression match
* `!~` - Regular expression not match (Added in v5.0.2)
* `<` - Less than value
* `<=` - Less than or equal to value
* `>` - Greater than value
* `>=` - Greater than or equal to value
* `=` - Exact match (default option)
* `!=` - Not equal to value (Added in v5.0.2)


Filter shorthands are also supported as of v6.0.0:

* `*`: Match any non-empty value
* `!*`: Match empty or not present value

These do not require a value modifier, as they are the value modifier themselves.

```html
<cms-pagelist
    type="posts"
    filter-review="*"
>Loading...</cms-pagelist>
```

#### Attribute `related` (Added in v5.0.3)

Pull content related to the requested article, (based on matching tags).
If set to `related="this"`, the current page is used as reference, allowing templates to
dynamically pull related content based on the currently viewed page.

A specific URL fragment can be set as well, eg: `related="posts/some-post.html"`.

Using `related` will also set `type`, so defining that is not necessary when using `related`.

Related search will also default `sort` to `__match-r` to return results that
most accurately match the tags of the reference page first.

#### Attribute `fulltext` (Added in v5.1.0)

When enabled, the full content of pages will be retrieved and made available in the layout.
By default, only metadata is retrieved to improve performance.

This allows the use of `data.body` in layouts to render the full content of each retrieved page.

#### Attribute `ensure-one`

Ensure at least one result is provided, even if filters would otherwise omit the result.
Can be useful to guarantee at least one result is provided, allowing for a less accurate result.

### Events (Added in v5.1.0)

The `cms:pagelist:load` event is dispatched when page content has been loaded.
This is required because the content from pagelist is loaded _after_ `cms:route` is triggered.

## Example Styles

N/A
