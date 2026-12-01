# Iconify JSON collection splitter

[![Latest Version on Packagist](https://img.shields.io/packagist/v/iconify-set/reserved.svg?style=flat-square)](https://packagist.org/packages/iconify-set/reserved)
[![GitHub Tests Action Status](https://github.com/spatie/package-reserved-laravel/actions/workflows/run-tests.yml/badge.svg)](https://github.com/iconify-set/reserved/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://github.com/spatie/package-reserved-laravel/actions/workflows/fix-php-code-style-issues.yml/badge.svg)](https://github.com/iconify-set/reserved/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/iconify-set/reserved.svg?style=flat-square)](https://packagist.org/packages/iconify-set/reserved)

This is where your description should go. Limit it to a paragraph or two. Consider adding a small example.

## Support us

[<img src="https://spatie.be/github-ad-image/reserved.jpg" width="419px" />](https://spatie.be/github-ad-click/reserved)

We invest a lot of resources into creating [best in class open source packages](https://spatie.be/open-source). You can support us by [buying one of our paid products](https://spatie.be/open-source/support-us).

We highly appreciate you sending us a postcard from your hometown, mentioning which of our package(s) you are using. You'll find our address on [our contact page](https://spatie.be/about-us). We publish all received postcards on [our virtual postcard wall](https://spatie.be/open-source/postcards).

## Installation

You can install the package via composer:

```bash
composer require iconify-set/reserved
```

You can publish and run the migrations with:

```bash
php artisan vendor:publish --tag="reserved-migrations"
php artisan migrate
```

You can publish the config file with:

```bash
php artisan vendor:publish --tag="reserved-config"
```

This is the contents of the published config file:

```php
return [
];
```

Optionally, you can publish the views using

```bash
php artisan vendor:publish --tag="reserved-views"
```

## Usage

```php
$reserved = new IconifySet\Reserved();
echo $reserved->echoPhrase('Hello, IconifySet!');
```

## Release automation (plan)

This is a plan; none of it is built yet. The goal: when Iconify releases a new version of `iconify/json`, regenerate the sets and publish a new Packagist version of each set that changed.

Packagist builds versions from git tags in a repository that has `composer.json` at its root. So each set needs its own GitHub repository, about 285 in total, and this repository pushes to them.

### Sync workflow

`.github/workflows/sync.yml`, triggered by `schedule` (daily or hourly) and `workflow_dispatch`:

1. **Detect a release.** Run `composer update iconify/json`. If `composer.lock` did not change, stop. Packagist cannot send this repository a webhook, so a schedule is the trigger. Dependabot or Renovate could open the bump as a pull request instead, but someone would have to merge it every day.
2. **Generate the sets.** Run the splitter through a command, not the Pest test. `ReservedCommand` can be repurposed for this and run through `vendor/bin/testbench`.
3. **Find the changed sets.** For each set, shallow-clone its repository and compare it with the generated folder. Only sets whose files differ get a release.
4. **Push and tag.** Commit each changed set to its repository, tag it with the `iconify/json` version (for example `2.2.564`), and push. Composer does not mind gaps between a set's versions.
5. **Notify Packagist.** Repositories owned by the GitHub account connected to Packagist update automatically through Packagist's GitHub integration. Otherwise, call `https://packagist.org/api/update-package` with a Packagist API token after pushing.
6. **Commit the lock bump** to this repository. Regular commits also stop GitHub from disabling the scheduled workflow after 60 days without activity.

### One-time setup

- **Set repositories.** A script creates one repository per set with `gh repo create`, for example in a dedicated `iconify-set` GitHub organization. The same script registers each one on Packagist with `POST https://packagist.org/api/create-package`. The sync workflow runs it too, for any new prefix Iconify adds.
- **Tokens.** The workflow's `GITHUB_TOKEN` cannot push to other repositories. Use a GitHub App token or a fine-grained personal access token with `contents: write` on the set repositories, plus administration rights to create new ones. Store it as a repository secret, next to the Packagist API token.
- **Do not commit `sets/` here.** Generate it in CI and push it straight to the set repositories. Committing it would add about 400 MB of icon data to this repository, plus new history every day.

### Changes to make first

- **Plan for GitHub's 100 MB file limit.** `fluent-emoji.json` is already 99 MB. Once it passes 100 MB, GitHub rejects the push. That set would need Git LFS (Packagist's zip downloads do not include LFS files) or its JSON split into several files.

### Open decisions

- **Hosting.** One repository per set on Packagist, as above, or a single self-hosted Composer repository such as Satis. Satis needs only one repository, but every app has to add a `repositories` entry to its `composer.json` before it can install a set.
- **Source.** [laravel-iconify-api#68](https://github.com/abetwothree/laravel-iconify-api/issues/68) suggests mirroring the npm `@iconify-json/{prefix}` packages instead of splitting `iconify/json`. The npm packages already have their own version per set, and the file layout Laravel Iconify API expects (`icons.json` and `info.json` at the package root). Splitting `iconify/json` works too, but it releases every changed set under the same `iconify/json` version and relies on step 3 to skip unchanged sets.

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Abraham Arango](https://github.com/abetwothree)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
