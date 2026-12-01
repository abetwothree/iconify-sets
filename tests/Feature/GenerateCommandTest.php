<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Source\IconifySource;

beforeEach(function () {
    $this->app->instance(IconifySource::class, fixtureSource());
});

it('generates the selected sets, trimming the input', function () {
    $this->artisan('iconify-sets:generate', ['--sets' => ' alpha , beta ', '--output' => tempPath('out')])->assertSuccessful();

    expect(tempPath('out/alpha/src/Alpha.php'))->toBeFile()->and(tempPath('out/hidden-set'))->not->toBeDirectory();
});

it('rejects invalid and unknown prefixes by name', function (string $sets, string $message) {
    $this->artisan('iconify-sets:generate', ['--sets' => $sets, '--output' => tempPath('out')])
        ->expectsOutputToContain($message)->assertFailed();

    expect(tempPath('out'))->not->toBeDirectory();
})->with([
    ['Alpha', 'Invalid icon set prefix: Alpha'],
    ['alpha,nope', 'Unknown icon set prefix: nope'],
    [' , ', 'No icon set prefixes given'],
]);

it('generates every set into the configured folder by default and lists skipped sets', function () {
    $this->artisan('iconify-sets:generate')
        ->expectsOutputToContain('empty → skipped (no icons)')->assertSuccessful();

    expect(tempPath('sets/hidden-set'))->toBeDirectory();
});

it('prints each set that failed, generates the rest and fails', function () {
    $source = writeSource($dir = tempPath('bad-source'), ['alpha']);
    writeSetFile("{$dir}/json/gamma.json", 'other', ['icon']);
    $this->app->instance(IconifySource::class, $source);

    $this->artisan('iconify-sets:generate', ['--output' => tempPath('out')])
        ->expectsOutputToContain('gamma: Set file')->assertFailed();

    expect(tempPath('out/alpha/src/Alpha.php'))->toBeFile()->and(tempPath('out/gamma'))->not->toBeDirectory();
});

it('rejects a --sets option given without a value instead of generating every set', function (string $argument) {
    $this->artisan("iconify-sets:generate {$argument} --output=".tempPath('out'))
        ->expectsOutputToContain('No icon set prefixes given')->assertFailed();

    expect(tempPath('out'))->not->toBeDirectory();
})->with(['--sets', '--sets=']);
