# schema.org PHP Library

Support for Schema.org schemas within applications.
Does nothing by itself, but provides structure for systems to utilize.

**Example usage within MarkdownMaster**

```php
use CMSAuthor\CMSAuthor;
use Sohophp\SchemaOrg\Thing\Person;

$authorFile = CMSAuthor::GetAuthor('author name');
if ($authorFile) {
	$author = new Person();
	$author->name($authorFile->getMeta('title'))->url($authorFile->url);
	$review->author($author);
	
	return '<script type="application/ld+json" id="json-ld-schema">' . json_encode($product) . '</script>';
}
```

A modern PHP library for building [Schema.org](https://schema.org/) objects and serializing them as JSON-LD for websites, APIs, and Google structured-data workflows.

The project ships generated PHP classes based on the official schema.org dataset and a small runtime API for fluent property access, repeated values, node identifiers, custom contexts, and `@graph` documents.

> **Current release:** `v5.0.3` · **Schema.org dataset:** `v30.0` · **PHP:** `8.1 - 8.5`

## What it provides
- Generated classes covering the bundled schema.org vocabulary.
- Fluent `setX()`, `getX()`, and `addX()` methods with IDE-friendly PHPDoc.
- JSON-LD metadata support for `@id`, `@context`, and explicit `@type`.
- Scalar, object, array, and repeated property values.
- `SchemaCollection` helpers for regular documents and `@graph` output.
- A schema data parser and generator for upgrading the bundled vocabulary.
- Exception-based JSON encoding and parsing failures.
- PHP 8.1+ typing, PHPUnit tests, PHPStan analysis, and GitHub Actions coverage for PHP 8.1-8.5.

### Multiple schema.org parents

Schema.org allows a type to have multiple direct parents, while PHP classes can
extend only one class. When `fullpath` generation is enabled, the generator
creates one same-named class under each parent path. For example, `LocalBusiness`
is generated as both `Thing\\Place\\LocalBusiness` and
`Thing\\Organization\\LocalBusiness`, with each class extending its corresponding
parent. This preserves both schema.org paths without pretending that PHP
supports multiple class inheritance.


## Documentation

- [Installation](https://github.com/sohophp/schemaorg/blob/master/docs/installation.md) — requirements and Composer setup
- [Basic usage](https://github.com/sohophp/schemaorg/blob/master/docs/basic-usage.md) — fluent API and common patterns
- [JSON-LD output](https://github.com/sohophp/schemaorg/blob/master/docs/json-ld.md) — serialization methods and errors
- [Schema generator](https://github.com/sohophp/schemaorg/blob/master/docs/generator.md) — dataset upgrades and generated classes
- [Google structured data](https://github.com/sohophp/schemaorg/blob/master/docs/google-structured-data.md) — validation and search features
- [Compatibility](https://github.com/sohophp/schemaorg/blob/master/docs/compatibility.md) — PHP versions and API compatibility
- [Release and distribution](https://github.com/sohophp/schemaorg/blob/master/docs/release.md) — Composer, Packagist, GitHub, and release steps
- [Troubleshooting](https://github.com/sohophp/schemaorg/blob/master/docs/troubleshooting.md) — common setup and generation problems
- [Migration notes](https://github.com/sohophp/schemaorg/blob/master/docs/migration-4.1.md) — upgrading older applications
- [Changelog](https://github.com/sohophp/schemaorg/blob/master/CHANGELOG.md) — release history

## Schema.org data

The bundled dataset is the official `schemaorg-all-https.jsonld` release for schema.org v30.0. 
Its source, checksum, and generated class count are recorded in [data/manifest.json](https://github.com/sohophp/schemaorg/blob/master/data/manifest.json).


## Links

- GitHub: <https://github.com/sohophp/schemaorg>
- GitHub Actions: <https://github.com/sohophp/schemaorg/actions>
- Packagist: <https://packagist.org/packages/sohophp/schema-org>
- Schema.org: <https://schema.org/>

## License

MIT. See [LICENSE](LICENSE).



