<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sets\GeneratedSet;
use AbeTwoThree\IconifySets\Sets\SetFolder;
use AbeTwoThree\IconifySets\Sets\SetGenerator;
use AbeTwoThree\IconifySets\Sets\UnmanagedFolderException;
use Illuminate\Support\Facades\File;

/**
 * Generates a fixture set into the test's temp folder.
 */
function generateFixture(string $prefix, bool $listed = true): ?GeneratedSet
{
    return app(SetGenerator::class)->generate(fixtureSource()->setPath($prefix), tempPath("sets/{$prefix}"), $listed);
}

it('matches the golden files', function (string $prefix, bool $listed) {
    $set = generateFixture($prefix, $listed);

    if (getenv('UPDATE_GOLDEN')) {
        File::deleteDirectory(fixturePath("expected/{$prefix}"));
        File::copyDirectory($set->path, fixturePath("expected/{$prefix}"));
    }

    expect(relativeFiles($set->path))->toBe(relativeFiles(fixturePath("expected/{$prefix}")));
    foreach (relativeFiles($set->path) as $file) {
        expect(file_get_contents("{$set->path}/{$file}"))->toBe(file_get_contents(fixturePath("expected/{$prefix}/{$file}")));
    }
})->with([['alpha', true], ['beta', false], ['hidden-set', true]]);

it('generates a loadable PHP 8.1 enum with deprecated hidden cases', function () {
    $set = generateFixture('alpha');
    require $set->path.'/src/Alpha.php';
    $enum = new ReflectionEnum('IconifySet\Alpha');

    expect(array_map(fn (ReflectionEnumUnitCase $case) => $case instanceof ReflectionEnumBackedCase ? $case->getBackingValue() : null, $enum->getCases()))->toBe([
        'alpha:1-2-3', 'alpha:10', 'alpha:123', 'alpha:9', 'alpha:a-1', 'alpha:a1',
        'alpha:account-check', 'alpha:account-ok', 'alpha:class', 'alpha:old-alias', 'alpha:old-icon',
    ])
        ->and($enum->getCase('OldIcon')->getDocComment())->toContain('@deprecated')
        ->and($enum->getCase('AccountOk')->getDocComment())->not->toContain('@deprecated')
        ->and($set)->className->toBe('Alpha')->caseCount->toBe(11)->deprecatedCount->toBe(2);
});

it('escapes table-breaking characters in the README', function () {
    $readme = file_get_contents(generateFixture('alpha')->path.'/README.md');

    expect($readme)->toContain('Alpha \| Studio')->toContain('| Deprecated icons | 2 (hidden by Iconify, still rendered) |');
});

it('omits the license when the set has no SPDX identifier', function () {
    $composer = json_decode(file_get_contents(generateFixture('beta', false)->path.'/composer.json'), true);

    expect($composer)->not->toHaveKey('license')->and($composer['type'])->toBe('iconify-set')
        ->and($composer['autoload'])->toBe(['psr-4' => ['IconifySet\\' => 'src/']]);
});

it('skips empty sets and leaves no folder', function () {
    expect(generateFixture('empty', false))->toBeNull()->and(tempPath('sets/empty'))->not->toBeDirectory();
});

it('refuses to replace a folder that is not a generated set', function () {
    putFile(tempPath('sets/alpha/keep.txt'), 'keep');

    expect(fn () => generateFixture('alpha'))->toThrow(UnmanagedFolderException::class, tempPath('sets/alpha'))
        ->and(tempPath('sets/alpha/keep.txt'))->toBeFile();
});

it('replaces an earlier generated set and reuses an empty folder', function () {
    generateFixture('alpha');
    putFile(tempPath('sets/alpha/stale.txt'), 'stale');
    mkdir(tempPath('sets/beta'), 0777, true);

    expect(generateFixture('alpha'))->not->toBeNull()
        ->and(tempPath('sets/alpha/stale.txt'))->not->toBeFile()
        ->and(generateFixture('beta', false))->not->toBeNull();
});

it('replaces its marker composer.json with the final one', function () {
    generateFixture('alpha');

    expect(json_decode((string) file_get_contents(tempPath('sets/alpha/composer.json')), true))
        ->toHaveKey('name', 'iconify-set/alpha')->toHaveKey('type', 'iconify-set');
});

it('takes over a folder an interrupted run left with only a marker and partial files', function () {
    putFile(tempPath('sets/alpha/composer.json'), '{"type": "iconify-set"}');
    putFile(tempPath('sets/alpha/icons.json'), '{"prefix": "al');

    expect(SetFolder::isReplaceable(tempPath('sets/alpha')))->toBeTrue()
        ->and(generateFixture('alpha'))->not->toBeNull()
        ->and(json_decode((string) file_get_contents(tempPath('sets/alpha/icons.json')), true))->toBeArray();
});

it('removes its partial output when generation fails after it took the folder', function () {
    writeSetFile(tempPath('clash/clash.json'), 'clash', ['x-y', 'x--y']);

    expect(fn () => app(SetGenerator::class)->generate(tempPath('clash/clash.json'), tempPath('sets/clash'), true))
        ->toThrow(RuntimeException::class)
        ->and(tempPath('sets/clash'))->not->toBeDirectory();
});

it('fails when two icons map to one case name', function () {
    writeSetFile(tempPath('clash/clash.json'), 'clash', ['x-y', 'x--y']);
    app(SetGenerator::class)->generate(tempPath('clash/clash.json'), tempPath('sets/clash'), true);
})->throws(RuntimeException::class, "'x-y' and 'x--y'");

it('picks a numeric icon as the README sample when the set has no samples', function () {
    writeSetFile(tempPath('num/num.json'), 'num', ['123', 'arrow']);
    $set = app(SetGenerator::class)->generate(tempPath('num/num.json'), tempPath('sets/num'), false);
    $readme = file_get_contents($set->path.'/README.md');

    expect($readme)->toContain('Num::_123;')->toContain("'num:123'");
});

it('skips a hidden first entry when picking the README sample', function () {
    writeSetFile(tempPath('hid/hid.json'), 'hid', ['1', 'b'], hidden: ['1']);
    $set = app(SetGenerator::class)->generate(tempPath('hid/hid.json'), tempPath('sets/hid'), true);
    $readme = file_get_contents($set->path.'/README.md');

    expect($readme)->toContain('Hid::B;')->toContain("'hid:b'")->not->toContain('Hid::_1;');
});

it('links the enum to the Iconify set page only for listed, visible sets', function (string $prefix, bool $listed, bool $linked) {
    $set = generateFixture($prefix, $listed);
    $enum = file_get_contents("{$set->path}/src/{$set->className}.php");

    expect(str_contains($enum, 'https://icon-sets.iconify.design/'))->toBe($linked)
        ->and($enum)->toContain(" * @see https://icones.js.org/collection/{$prefix}\n");
})->with([['alpha', true, true], ['beta', false, false], ['hidden-set', true, false]]);
