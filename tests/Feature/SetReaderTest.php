<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sets\IconEntry;
use AbeTwoThree\IconifySets\Sets\SetReader;

it('splits alpha into npm-style files', function () {
    $data = (new SetReader)->read(fixturePath('iconify-json/json/alpha.json'), $out = tempPath('alpha'));

    $icons = file_get_contents("{$out}/icons.json");
    expect(array_keys(json_decode($icons, true)))->toBe(['prefix', 'lastModified', 'icons', 'aliases', 'width', 'height'])
        ->and($icons)->toContain('"width":24.0')->toContain("{\n\"account-check\":")->toEndWith("}\n")
        ->and(json_decode(file_get_contents("{$out}/info.json"), true))->toBe(['prefix' => 'alpha'] + $data->info)
        ->and(file_get_contents("{$out}/metadata.json"))->toContain('"themes": {}')
        ->and(json_decode(file_get_contents("{$out}/chars.json"), true))->toBe(['f101' => 'account-check']);

    expect(array_map(fn (IconEntry $e) => [$e->name, $e->hidden], $data->entries))->toBe([
        ['account-check', false], ['1-2-3', false], ['123', false], ['a-1', false], ['a1', false],
        ['class', false], ['9', false], ['10', false], ['old-icon', true], ['account-ok', false], ['old-alias', true],
    ]);
});

it('keeps rare root defaults and skips absent optional files', function () {
    (new SetReader)->read(fixturePath('iconify-json/json/beta.json'), $out = tempPath('beta'));

    expect(json_decode(file_get_contents("{$out}/icons.json"), true))->toHaveKeys(['left', 'top', 'width', 'height'])
        ->and("{$out}/metadata.json")->not->toBeFile()
        ->and("{$out}/chars.json")->not->toBeFile();
});

it('streams large sets without decoding them whole', function () {
    $file = tempPath('large/large.json');
    // About 10 MB: {"prefix":"large","info":{...valid info...},"icons":{"icon-0":{"body":"<path d=\"...1 KB...\"/>"}, ...}}
    writeLargeSet($file, icons: 10_000, bodyBytes: 1_000);

    memory_reset_peak_usage();
    $before = memory_get_usage();
    (new SetReader)->read($file, tempPath('large-out'));

    expect(memory_get_peak_usage() - $before)->toBeLessThan(16 * 1024 * 1024);
});

it('rejects a file whose prefix differs from its name', function () {
    putFile($file = tempPath('wrong/gamma.json'), file_get_contents(fixturePath('iconify-json/json/beta.json')));
    (new SetReader)->read($file, tempPath('wrong-out'));
})->throws(RuntimeException::class, 'gamma');

it('fails naming the path when the output folder cannot be created', function () {
    putFile(tempPath('blocker'), 'not a folder');

    (new SetReader)->read(fixturePath('iconify-json/json/alpha.json'), tempPath('blocker/alpha'));
})->throws(RuntimeException::class, 'blocker/alpha');
