# Alpha \| Icons for PHP

The [Alpha \| Icons](https://icon-sets.iconify.design/alpha/) icon set from [Iconify](https://iconify.design), as a PHP enum with every icon name, plus the set's Iconify JSON data.

> [!IMPORTANT]
> This package is generated automatically by [abetwothree/iconify-sets](https://github.com/abetwothree/iconify-sets) from the [`iconify/json`](https://github.com/iconify/icon-sets) package. Do not edit it by hand. Open issues and pull requests in [abetwothree/iconify-sets](https://github.com/abetwothree/iconify-sets).

Browse the icons at [icon-sets.iconify.design/alpha](https://icon-sets.iconify.design/alpha/).

## Installation

```bash
composer require iconify-set/alpha
```

## Usage

This package ties in seamlessly with the [Laravel Iconify API](https://github.com/abetwothree/laravel-iconify-api) for rendering icons in a Laravel application. However, this package also works standalone for your personal use as needed.

Each icon is a case of the string-backed `IconifySet\Alpha` enum. The case value is the full Iconify icon name.

```php
use IconifySet\Alpha;

$icon = Alpha::AccountCheck;

// 'alpha:account-check', the full Iconify icon name
$icon->value;

// Alpha::AccountCheck
Alpha::from('alpha:account-check');

// null
Alpha::tryFrom('alpha:not-an-icon');
```

Case names are the icon names in StudlyCase: `account-check` becomes `AccountCheck`. A part of a name that starts with a digit gets a `_` in front, so `1-2-3` becomes `_1_2_3`. The names `class` and `namespace` also get a `_` in front: `_Class` and `_Namespace`. Icon aliases have their own cases, so the enum can have more cases than the icon count below.

Cases for icons that Iconify has hidden are marked `@deprecated`. They still render, but Iconify no longer lists them.

## Using it with Laravel Iconify API

This package works on its own. The enum and the JSON data need no other package.

To render these icons in a Laravel app, install it alongside [Laravel Iconify API](https://github.com/abetwothree/laravel-iconify-api). That package serves Iconify icons from your Laravel app to Iconify's on-demand icon components, and renders icons inline as SVG in Blade views and PHP. It reads the icon data from this package, so your app does not need Iconify's npm icon sets. See its README for setup.

## Icon set details

| | |
|---|---|
| Iconify prefix | `alpha` |
| Icons | 9 |
| Deprecated icons | 2 (hidden by Iconify, still rendered) |
| Author | [Alpha \| Studio](https://example.com/alpha) |
| License | [MIT](https://example.com/license) (`MIT`) |
| Category | General |
| Grid height | 24px |
| Colors | Monotone (uses `currentColor`) |
| Tags | Precise Shapes |

## Included files

| Path | Contents |
|---|---|
| `src/Alpha.php` | The `IconifySet\Alpha` enum |
| `icons.json` | The full Iconify JSON for the set: icons, aliases and SVG bodies |
| `info.json` | The set's prefix and info, as in the npm package |
| `metadata.json` | Categories, themes, prefixes and suffixes |
| `chars.json` | Character codes mapped to icon names |

## License

The icons are made by [Alpha \| Studio](https://example.com/alpha) and licensed under [MIT](https://example.com/license) (`MIT`). The same license applies to this package.
