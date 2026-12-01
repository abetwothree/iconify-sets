<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sets\Generator;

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
    putFile(tempPath('sets/stale/composer.json'), '{"name": "iconify-set/stale", "type": "iconify-set"}');
    app(Generator::class)->generate(fixtureSource(), tempPath('sets'));
    expect(tempPath('sets/stale'))->not->toBeDirectory();

    app(Generator::class)->generate(fixtureSource(), tempPath('sets'), ['alpha']);
    expect(tempPath('sets/beta'))->toBeDirectory();
});

it('removes only set folders on a full run', function () {
    putFile(tempPath('out/stale/composer.json'), '{"type": "iconify-set"}');
    putFile(tempPath('out/library/composer.json'), '{"type": "library"}');
    putFile(tempPath('out/notes/todo.txt'), 'keep');
    putFile(tempPath('out/file.txt'), 'keep');

    app(Generator::class)->generate(fixtureSource(), tempPath('out'));

    expect(tempPath('out/stale'))->not->toBeDirectory()
        ->and(tempPath('out/library/composer.json'))->toBeFile()
        ->and(tempPath('out/notes/todo.txt'))->toBeFile()
        ->and(tempPath('out/file.txt'))->toBeFile()
        ->and(tempPath('out/alpha/src/Alpha.php'))->toBeFile();
});

it('fails a set whose folder holds unrelated files and leaves those files in place', function (array $only) {
    putFile(tempPath('out/alpha/keep.txt'), 'keep');

    $result = app(Generator::class)->generate(fixtureSource(), tempPath('out'), $only);

    expect($result->failed)->toHaveKey('alpha')
        ->and($result->failed['alpha'])->toContain('not a generated icon set')
        ->and(tempPath('out/alpha/keep.txt'))->toBeFile()
        ->and(tempPath('out/beta/src/Beta.php'))->toBeFile();
})->with([[[]], [['alpha', 'beta']]]);

it('keeps a set folder whose composer.json cannot be read', function () {
    putFile($composer = tempPath('out/alpha/composer.json'), '{"type": "iconify-set"}');
    chmod($composer, 0000);

    try {
        $result = app(Generator::class)->generate(fixtureSource(), tempPath('out'), ['alpha']);
    } finally {
        chmod($composer, 0644);
    }

    expect($result->failed['alpha'])->toContain('not a generated icon set')
        ->and($composer)->toBeFile();
});

it('removes set folders only inside an output root with glob characters', function () {
    putFile(tempPath('sets1/stale/composer.json'), '{"type": "iconify-set"}');
    putFile(tempPath('sets[1]/stale/composer.json'), '{"type": "iconify-set"}');

    app(Generator::class)->generate(fixtureSource(), tempPath('sets[1]'));

    expect(tempPath('sets1/stale/composer.json'))->toBeFile()
        ->and(tempPath('sets[1]/stale'))->not->toBeDirectory()
        ->and(tempPath('sets[1]/alpha/src/Alpha.php'))->toBeFile();
});

it('keeps existing sets when the collection listing cannot be read', function () {
    $source = writeSource($dir = tempPath('broken-listing'), ['alpha']);
    putFile("{$dir}/collections.json", 'not json');
    putFile(tempPath('sets/stale/composer.json'), '{"type": "iconify-set"}');

    expect(fn () => app(Generator::class)->generate($source, tempPath('sets')))->toThrow(RuntimeException::class)
        ->and(tempPath('sets/stale/composer.json'))->toBeFile();
});

it('rejects an unknown prefix', fn () => app(Generator::class)->generate(fixtureSource(), tempPath('sets'), ['nope']))
    ->throws(InvalidArgumentException::class, 'Unknown icon set prefix: nope');

it('fails when two prefixes map to one class name', function () {
    $source = writeSource(tempPath('clash-source'), ['foo-bar', 'foo_bar']);
    app(Generator::class)->generate($source, tempPath('sets'));
})->throws(RuntimeException::class, 'foo-bar');

it('fails when two prefixes map to class names that differ only in case', function () {
    $source = writeSource(tempPath('clash-source'), ['foo-bar', 'foobar']);
    app(Generator::class)->generate($source, tempPath('sets'));
})->throws(RuntimeException::class, "Sets 'foo-bar' and 'foobar' both map to class 'Foobar'.");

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

it('fails the run when a stale set folder cannot be deleted', function () {
    putFile(tempPath('sets/stale/composer.json'), '{"type": "iconify-set"}');
    putFile(tempPath('sets/stale/locked/file.txt'), 'x');
    chmod(tempPath('sets/stale/locked'), 0555);

    try {
        expect(fn () => app(Generator::class)->generate(fixtureSource(), tempPath('sets')))
            ->toThrow(RuntimeException::class, 'Could not delete the stale set folder');
    } finally {
        chmod(tempPath('sets/stale/locked'), 0755);
    }
});
