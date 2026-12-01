<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sync\Manifest;
use AbeTwoThree\IconifySets\Sync\ManifestEntry;

it('round-trips the manifest and starts empty when missing', function () {
    expect(Manifest::load(tempPath('none.json')))->iconifyJson->toBeNull()->sets->toBe([]);

    (new Manifest(null, []))
        ->withIconifyJson('2.2.565')
        ->withSet('mdi', new ManifestEntry('abc', '2.2.565'))
        ->withSet('gone', (new ManifestEntry('def', '2.2.100'))->withRemoved())
        ->save($path = tempPath('m.json'));

    expect(json_decode((string) file_get_contents($path), true))->toBe([
        'iconify_json' => '2.2.565',
        'sets' => ['gone' => ['hash' => 'def', 'version' => '2.2.100', 'removed' => true], 'mdi' => ['hash' => 'abc', 'version' => '2.2.565']],
    ])->and(Manifest::load($path)->entry('gone')?->removed)->toBeTrue()
        ->and(Manifest::load($path)->entry('mdi')?->removed)->toBeFalse()
        ->and(Manifest::load($path)->entry('nope'))->toBeNull()
        ->and(str_ends_with((string) file_get_contents($path), "}\n"))->toBeTrue();
});

it('keeps numeric prefixes when adding sets', function () {
    $manifest = (new Manifest(null, []))
        ->withSet('123', $first = new ManifestEntry('a', '1'))
        ->withSet('mdi', new ManifestEntry('b', '1'));

    expect($manifest->entry('123'))->toBe($first);
});

it('rejects a malformed manifest', function (string $contents) {
    putFile($path = tempPath('bad.json'), $contents);

    Manifest::load($path);
})->with(['not json', '[1]', '{"sets": 5}', '{"sets": {"a": {"hash": 1}}}'])->throws(RuntimeException::class);

it('fails naming the path when the manifest cannot be written', function () {
    putFile(tempPath('blocker'), 'not a folder');

    (new Manifest(null, []))->save(tempPath('blocker/m.json'));
})->throws(RuntimeException::class, 'blocker/m.json');
