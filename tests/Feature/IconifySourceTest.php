<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Source\IconifySource;
use Composer\InstalledVersions;

it('reads the fixture package', function () {
    $source = fixtureSource();

    expect($source->version())->toBe('2.2.999')
        ->and($source->prefixes())->toBe(['alpha', 'beta', 'empty', 'hidden-set'])
        ->and($source->listedPrefixes())->toBe(['alpha', 'hidden-set'])
        ->and($source->setPath('beta'))->toBe(fixturePath('iconify-json/json/beta.json'));
});

it('rejects an unknown prefix', fn () => fixtureSource()->setPath('nope'))
    ->throws(InvalidArgumentException::class, 'nope');

it('finds the installed iconify/json', function () {
    $source = IconifySource::installed();

    expect($source->version())->toBe(InstalledVersions::getPrettyVersion('iconify/json'))
        ->and($source->prefixes())->toContain('mdi', 'fluent-emoji', 'bubbles');
});

it('lists prefixes from a path holding glob characters', function () {
    $source = writeSource($dir = tempPath('source [dev]'), ['beta', 'alpha']);
    putFile("{$dir}/json/notes.txt", 'not a set');

    expect($source->prefixes())->toBe(['alpha', 'beta'])
        ->and($source->setPath('alpha'))->toBe("{$dir}/json/alpha.json");
});

it('fails instead of listing no sets when the json folder cannot be read', function () {
    expect(fn () => (new IconifySource(tempPath('missing'), '1.0.0'))->prefixes())
        ->toThrow(RuntimeException::class, 'Could not read the set files');
});
