<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sets\Generator;
use Illuminate\Support\Facades\File;

it('generates every non-empty set and reports the empty ones', function () {
    $result = app(Generator::class)->generate(fixtureSource(), tempPath('sets'));

    expect(array_keys($result->generated))->toBe(['alpha', 'beta', 'hidden-set'])
        ->and($result->skippedEmpty)->toBe(['empty']);
});

it('is deterministic', function () {
    app(Generator::class)->generate(fixtureSource(), tempPath('a'));
    app(Generator::class)->generate(fixtureSource(), tempPath('b'));

    foreach (relativeFiles(tempPath('a')) as $file) {
        expect(file_get_contents(tempPath("b/{$file}")))->toBe(file_get_contents(tempPath("a/{$file}")));
    }
});

it('removes stale output on a full run and keeps other sets on a filtered run', function () {
    File::ensureDirectoryExists(tempPath('sets/stale'));
    app(Generator::class)->generate(fixtureSource(), tempPath('sets'));
    expect(tempPath('sets/stale'))->not->toBeDirectory();

    app(Generator::class)->generate(fixtureSource(), tempPath('sets'), ['alpha']);
    expect(tempPath('sets/beta'))->toBeDirectory();
});

it('rejects an unknown prefix', fn () => app(Generator::class)->generate(fixtureSource(), tempPath('sets'), ['nope']))
    ->throws(InvalidArgumentException::class, 'Unknown icon set prefix: nope');

it('fails when two prefixes map to one class name', function () {
    $source = writeSource(tempPath('clash-source'), ['foo-bar', 'foo_bar']);
    app(Generator::class)->generate($source, tempPath('sets'));
})->throws(RuntimeException::class, 'foo-bar');

it('writes nothing when two prefixes map to one class name', function () {
    $source = writeSource(tempPath('clash-source'), ['foo-bar', 'foo_bar']);

    try {
        app(Generator::class)->generate($source, tempPath('sets'));
    } catch (RuntimeException) {
    }

    expect(tempPath('sets'))->not->toBeDirectory();
});

it('fails only the set that cannot be generated and generates the others', function () {
    $source = writeSource($dir = tempPath('bad-source'), ['alpha', 'beta']);
    writeSetFile("{$dir}/json/gamma.json", 'other', ['icon']);

    $result = app(Generator::class)->generate($source, tempPath('sets'));

    expect(array_keys($result->generated))->toBe(['alpha', 'beta'])
        ->and($result->failed)->toBe(['gamma' => "Set file [{$dir}/json/gamma.json] does not declare the prefix [gamma]."])
        ->and(tempPath('sets/gamma'))->not->toBeDirectory()
        ->and(tempPath('sets/alpha/src/Alpha.php'))->toBeFile();
});
