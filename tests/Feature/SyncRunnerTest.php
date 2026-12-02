<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Source\IconifySource;
use AbeTwoThree\IconifySets\Sync\Manifest;
use AbeTwoThree\IconifySets\Sync\ManifestEntry;
use AbeTwoThree\IconifySets\Sync\PublishOutcome;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => setUpSync($this));

it('releases every set on the first full run and saves the manifest', function () {
    $report = runSync();

    expect($report->outcomes)->toBe(['alpha' => PublishOutcome::Released, 'beta' => PublishOutcome::Released, 'hidden-set' => PublishOutcome::Released])
        ->and($report->skippedEmpty)->toBe(['empty'])->and($report->failed())->toBeFalse()
        ->and($report->manifestSaved)->toBeTrue();
    $manifest = Manifest::load(config('iconify-sets.manifest_path'));
    expect($manifest->iconifyJson)->toBe('2.2.999')->and(array_keys($manifest->sets))->toBe(['alpha', 'beta', 'hidden-set']);
});

it('does nothing when the installed version is already synced', function () {
    runSync();
    File::deleteDirectory(config('iconify-sets.output_path'));
    $this->iconifyJsonReleases = [['2.3.0', '2026-11-27T00:00:00+00:00']];
    $report = runSync();

    expect($report->noop)->toBeTrue()->and($report->outcomes)->toBe([])->and(config('iconify-sets.output_path'))->not->toBeDirectory()
        ->and($report->lag)->not->toBeNull();
});

it('skips sets whose hash matches the manifest without touching GitHub', function () {
    runSync();
    Manifest::load($path = config('iconify-sets.manifest_path'))->withIconifyJson('2.2.998')->save($path);
    $setRequests = fn () => Http::recorded(fn (Request $r) => str_contains($r->url(), 'api.github.com/repos/iconify-set/'))->count();
    $before = $setRequests();
    $report = runSync();

    expect($report->outcomes)->each->toBe(PublishOutcome::Unchanged)->and($setRequests())->toBe($before);
});

it('collects a failing set, keeps going, and saves no manifest', function () {
    File::deleteDirectory(tempPath('remotes/beta.git'));
    $report = runSync();

    expect($report->failures)->toHaveKey('beta')->and($report->outcomes)->toHaveKeys(['alpha', 'hidden-set'])
        ->and($report->failed())->toBeTrue()->and(config('iconify-sets.manifest_path'))->not->toBeFile()
        ->and($report->manifestSaved)->toBeFalse();
});

it('fails a set that cannot be generated and releases the others', function () {
    $source = writeSource($dir = tempPath('bad-source'), ['alpha', 'beta']);
    writeSetFile("{$dir}/json/gamma.json", 'other', ['icon']);
    app()->instance(IconifySource::class, $source);
    $report = runSync();

    expect($report->failures)->toBe(['gamma' => "Set file [{$dir}/json/gamma.json] does not declare the prefix [gamma]."])
        ->and($report->outcomes)->toBe(['alpha' => PublishOutcome::Released, 'beta' => PublishOutcome::Released])
        ->and(config('iconify-sets.manifest_path'))->not->toBeFile();
});

it('fails oversized sets', function () {
    config(['iconify-sets.size_limit' => 1, 'iconify-sets.size_warning' => 1]);

    expect(runSync()->failures['alpha'])->toContain("over GitHub's 1-byte file limit");
});

it('warns about large files without failing', function () {
    config(['iconify-sets.size_warning' => 1]);
    $report = runSync();

    expect($report->sizeWarnings)->toHaveKey('alpha/icons.json')->and($report->failed())->toBeFalse();
});

it('opens one removed-set issue and marks the set removed', function () {
    (new Manifest('2.2.998', ['gone' => new ManifestEntry('h', '2.2.100')]))->save(config('iconify-sets.manifest_path'));
    $report = runSync();

    expect($report->removed)->toBe(['gone'])->and($report->failed())->toBeFalse()
        ->and(Manifest::load(config('iconify-sets.manifest_path'))->entry('gone')->removed)->toBeTrue();
    Http::assertSent(fn (Request $r) => $r->method() === 'POST' && ($r['title'] ?? null) === 'Icon set removed: gone' && $r['labels'] === ['set-removed']);
});

it('records a failed removed-set issue and keeps syncing the other sets', function () {
    (new Manifest('2.2.998', ['gone' => new ManifestEntry('h', '2.2.100')]))->save($path = config('iconify-sets.manifest_path'));
    $this->issuesFail = true;
    $report = runSync();

    expect($report->removed)->toBe([])->and($report->failures)->toHaveKey('gone')
        ->and($report->outcomes)->toHaveKey('alpha')->and($report->manifestSaved)->toBeFalse()
        ->and(Manifest::load($path)->entry('gone')->removed)->toBeFalse();
});

it('writes nothing on dry and filtered runs', function (array $options) {
    (new Manifest('2.2.999', ['gone' => new ManifestEntry('h', '2.2.100')]))->save($path = config('iconify-sets.manifest_path'));
    $before = file_get_contents($path);
    $report = runSync($options);

    expect($report->noop)->toBeFalse()->and(file_get_contents($path))->toBe($before);
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/issues'));
})->with([[['dryRun' => true]], [['sets' => ['alpha']]]]);

it('reports a run more than three days behind Packagist', function (string $releasedAt, bool $behind) {
    $this->iconifyJsonReleases = [['2.3.0', $releasedAt]];

    $report = runSync();

    // The manifest is saved even when the run then fails on lag, so the workflow still commits it.
    expect($report->lag !== null)->toBe($behind)->and($report->failed())->toBe($behind)
        ->and($report->manifestSaved)->toBeTrue();
})->with([['2026-11-27T00:00:00+00:00', true], ['2026-11-29T00:00:00+00:00', false]]);

it('measures the lag from the first release newer than the installed one', function () {
    // A ^2.2 constraint blocking 3.x while upstream keeps releasing: the newest is always fresh, the first is not.
    $this->iconifyJsonReleases = [
        ['3.0.2', '2026-11-30T00:00:00+00:00'],
        ['3.0.1', '2026-11-28T00:00:00+00:00'],
        ['3.0.0', '2026-11-26T00:00:00+00:00'],
        ['2.2.999', '2026-11-20T00:00:00+00:00'],
    ];

    $report = runSync();

    expect($report->lag)->toBe('iconify/json 3.0.0 was released 2026-11-26, but 2.2.999 is installed; the newest is 3.0.2')
        ->and($report->failed())->toBeTrue();
});

it('keeps the run and its saved manifest when the lag check cannot reach Packagist', function () {
    $this->iconifyJsonReleases = null;

    $report = runSync();

    expect($report->outcomes)->toHaveCount(3)
        ->and($report->manifestSaved)->toBeTrue()
        ->and(config('iconify-sets.manifest_path'))->toBeFile()
        ->and($report->failed())->toBeTrue()
        ->and($report->failures)->toHaveKey('lag-check')
        ->and($report->failures['lag-check'])->toStartWith('Could not check Packagist for newer iconify/json releases:');
});

it('defers sets whose tag already exists and keeps their manifest entry', function () {
    seedRemote('alpha', ['README.md' => 'old'], '2.2.999');
    $report = runSync();

    expect($report->outcomes['alpha'])->toBe(PublishOutcome::Deferred)->and($report->failed())->toBeFalse()
        ->and(Manifest::load(config('iconify-sets.manifest_path'))->entry('alpha'))->toBeNull();
});

it('fails a set with a numeric prefix that cannot be generated', function () {
    $source = writeSource($dir = tempPath('numeric-source'), ['alpha']);
    writeSetFile("{$dir}/json/123.json", 'other', ['icon']);
    app()->instance(IconifySource::class, $source);
    $report = runSync();

    expect($report->failures)->toBe(['123' => "Set file [{$dir}/json/123.json] does not declare the prefix [123]."])
        ->and($report->outcomes)->toBe(['alpha' => PublishOutcome::Released]);
});

it('reactivates a removed set that returns unchanged without publishing it', function () {
    runSync();
    $path = config('iconify-sets.manifest_path');
    $entry = Manifest::load($path)->entry('alpha');
    Manifest::load($path)->withIconifyJson('2.2.998')->withSet('alpha', $entry->withRemoved())->save($path);
    $setRequests = fn () => Http::recorded(fn (Request $r) => str_contains($r->url(), 'api.github.com/repos/iconify-set/'))->count();
    $before = $setRequests();
    $report = runSync();

    expect($report->outcomes['alpha'])->toBe(PublishOutcome::Unchanged)->and($setRequests())->toBe($before)
        ->and(Manifest::load($path)->entry('alpha'))->toEqual($entry);
});
