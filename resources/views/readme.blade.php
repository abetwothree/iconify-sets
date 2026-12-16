# {!! $name !!} for PHP

The {!! $nameLink !!} icon set from [Iconify](https://iconify.design), as a PHP enum with every icon name, plus the set's Iconify JSON data.

> [!IMPORTANT]
> This package is generated automatically by [abetwothree/iconify-sets]({!! $repo !!}) from the [`iconify/json`](https://github.com/iconify/icon-sets) package. Do not edit it by hand. Open issues and pull requests in [abetwothree/iconify-sets]({!! $repo !!}).

@if (!$listed)
> [!NOTE]
> Iconify does not list this icon set in its collections, usually because it was replaced or merged into another set. The icons still work.

@endif
@if ($hidden)
> [!NOTE]
> Iconify hides this icon set from its listings, usually because it is deprecated or replaced by a newer set. The icons still work.

@elseif ($listed)
Browse the icons at [icon-sets.iconify.design/{!! $prefix !!}](https://icon-sets.iconify.design/{!! $prefix !!}/).

@endif
## Installation

```bash
composer require {!! $package !!}
```

## Usage

This package ties in seamlessly with the [Laravel Iconify API](https://github.com/abetwothree/laravel-iconify-api) for rendering icons in a Laravel application. However, this package also works standalone for your personal use as needed.

Each icon is a case of the string-backed `IconifySet\{!! $className !!}` enum. The case value is the full Iconify icon name.

```php
use IconifySet\{!! $className !!};

$icon = {!! $className !!}::{!! $sampleCase !!};

// '{!! $prefix !!}:{!! $sample !!}', the full Iconify icon name
$icon->value;

// {!! $className !!}::{!! $sampleCase !!}
{!! $className !!}::from('{!! $prefix !!}:{!! $sample !!}');

// null
{!! $className !!}::tryFrom('{!! $prefix !!}:not-an-icon');
```

Case names are the icon names in StudlyCase: `account-check` becomes `AccountCheck`. A part of a name that starts with a digit gets a `_` in front, so `1-2-3` becomes `_1_2_3`. The names `class` and `namespace` also get a `_` in front: `_Class` and `_Namespace`. Icon aliases have their own cases, so the enum can have more cases than the icon count below.

Cases for icons that Iconify has hidden are marked `@deprecated`. They still render, but Iconify no longer lists them.

## Using it with Laravel Iconify API

This package works on its own. The enum and the JSON data need no other package.

To render these icons in a Laravel app, install it alongside [Laravel Iconify API](https://github.com/abetwothree/laravel-iconify-api). That package serves Iconify icons from your Laravel app to Iconify's on-demand icon components, and renders icons inline as SVG in Blade views and PHP. It reads the icon data from this package, so your app does not need Iconify's npm icon sets. See its README for setup.

## Icon set details

| | |
|---|---|
@foreach ($details as $label => $value)
| {!! $label !!} | {!! $value !!} |
@endforeach

## Included files

| Path | Contents |
|---|---|
@foreach ($files as $file)
| `{!! $file['path'] !!}` | {!! $file['contents'] !!} |
@endforeach

## License

The icons are made by {!! $author !!} and licensed under {!! $license !!}. The same license applies to this package.
