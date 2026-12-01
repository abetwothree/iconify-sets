# {!! $name !!} for PHP

The {!! $nameLink !!} icon set from [Iconify](https://iconify.design), as a PHP enum with every icon name, plus the set's Iconify JSON data.

> [!IMPORTANT]
> This package is generated automatically by [abetwothree/iconify-sets]({!! $repo !!}) from the [`iconify/json`](https://github.com/iconify/icon-sets) package. Do not edit it by hand. Open issues and pull requests in [abetwothree/iconify-sets]({!! $repo !!}).

@if ($hidden)
> [!NOTE]
> Iconify hides this icon set from its listings, usually because it is deprecated or replaced by a newer set. The icons still work.
@else
Browse the icons at [icon-sets.iconify.design/{!! $key !!}](https://icon-sets.iconify.design/{!! $key !!}/).
@endif

## Installation

```bash
composer require {!! $package !!}
```
@if ($sample !== null)

## Usage

Each icon is a case of the string-backed `{!! $namespace !!}\{!! $enumName !!}` enum. The case value is the icon name.

```php
use {!! $namespace !!}\{!! $enumName !!};

$icon = {!! $enumName !!}::{!! $sampleCase !!};

// '{!! $sample !!}'
$icon->value;

// '{!! $key !!}:{!! $sample !!}', the full Iconify icon name
"{!! $key !!}:{$icon->value}";

// {!! $enumName !!}::{!! $sampleCase !!}
{!! $enumName !!}::from('{!! $sample !!}');

// null
{!! $enumName !!}::tryFrom('not-an-icon');
```

Case names are the icon names in StudlyCase: `account-check` becomes `AccountCheck`. A part of a name that starts with a digit gets a `_` in front, so `1-2-3` becomes `_1_2_3`. Icon aliases have their own cases, so the enum can have more cases than the icon count below.
@endif

## Using it with Laravel Iconify API

This package works on its own. The enum and the JSON data need no other package.

To render these icons in a Laravel app, install it alongside [Laravel Iconify API](https://github.com/abetwothree/laravel-iconify-api). That package serves Iconify icons from your Laravel app to Iconify's on-demand icon components, and renders icons inline as SVG in Blade views and PHP. It reads the icon data from this package, so your app does not need Iconify's npm icon sets. See its README for setup.

## Icon set details

| | |
|---|---|
@foreach ($details as $label => $value)
| {!! $label !!} | {!! str_replace('|', '\|', $value) !!} |
@endforeach

## Included files

| Path | Contents |
|---|---|
| `src/{!! $enumName !!}.php` | The `{!! $namespace !!}\{!! $enumName !!}` enum |
| `json/{!! $key !!}.json` | The full Iconify JSON for the set: icons, aliases and SVG bodies |
| `json/metadata.json` | The set's entry from Iconify's `collections.json` |

## License

The icons are made by {!! $author !!} and licensed under {!! $license !!}. The same license applies to this package.
