<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sync\PackagistClient;
use AbeTwoThree\IconifySets\Sync\Release;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

it('lists the stable releases in minified metadata, newest first', function () {
    Http::fake(['repo.packagist.org/p2/iconify/json.json' => Http::response(['minified' => 'composer/2.0', 'packages' => ['iconify/json' => [
        ['name' => 'iconify/json', 'version' => '2.3.0-beta1', 'time' => '2026-11-30T00:00:00+00:00'],
        ['version' => '2.2.998', 'time' => '2026-11-26T07:00:00+00:00'],
        ['version' => '2.2.999', 'time' => '2026-11-28T07:00:00+00:00'],
        ['version' => '2.2.10'],
    ]]])]);

    $releases = (new PackagistClient('u', 't'))->stableReleases('iconify/json');

    expect(array_map(fn (Release $release) => $release->version, $releases))->toBe(['2.2.999', '2.2.998', '2.2.10'])
        ->and($releases[0]->releasedAt->toIso8601String())->toBe('2026-11-28T07:00:00+00:00')
        ->and($releases[2]->releasedAt->toIso8601String())->toBe('2026-11-28T07:00:00+00:00');
});

it('removes keys marked __unset when expanding metadata', function () {
    Http::fake(['repo.packagist.org/p2/iconify/json.json' => Http::response(['packages' => ['iconify/json' => [
        ['version' => '2.0.0', 'time' => '2026-11-28T07:00:00+00:00', 'abandoned' => true],
        ['version' => '1.0.0', 'abandoned' => '__unset'],
    ]]])]);

    expect((new PackagistClient('u', 't'))->stableReleases('iconify/json'))->toHaveCount(2);
});

it('throws when no stable release exists', function () {
    Http::fake(['repo.packagist.org/*' => Http::response(['packages' => ['iconify/json' => [['version' => 'dev-main', 'time' => '2026-11-28T07:00:00+00:00']]]])]);

    (new PackagistClient('u', 't'))->stableReleases('iconify/json');
})->throws(RuntimeException::class, 'stable release');

it('creates and updates packages with a bearer token', function (string $method, string $endpoint) {
    Http::fake(["packagist.org/api/{$endpoint}" => Http::response(['status' => 'success'])]);

    (new PackagistClient('abe', 'secret'))->{$method}('https://github.com/iconify-set/mdi');

    Http::assertSent(fn (Request $r) => $r->url() === "https://packagist.org/api/{$endpoint}"
        && $r->header('Authorization') === ['Bearer abe:secret']
        && $r->header('User-Agent') === ['iconify-sets-sync']
        && $r->data() === ['repository' => 'https://github.com/iconify-set/mdi']);
})->with([['createPackage', 'create-package'], ['updatePackage', 'update-package']]);

it('throws with the response body when Packagist refuses', function () {
    Http::fake(['packagist.org/api/create-package' => Http::response(['status' => 'error', 'message' => 'nope'], 400)]);
    (new PackagistClient('abe', 'secret'))->createPackage('https://github.com/iconify-set/mdi');
})->throws(RuntimeException::class, 'nope');

it('treats a package that already exists as created', function () {
    Http::fake(['packagist.org/api/create-package' => Http::response(
        ['status' => 'error', 'message' => 'A package with the name iconify-set/mdi Already Exists.'],
        400,
    )]);

    (new PackagistClient('abe', 'secret'))->createPackage('https://github.com/iconify-set/mdi');

    Http::assertSentCount(1);
});

it('throws without leaking the token', function () {
    Http::fake(['packagist.org/api/create-package' => Http::response('bad', 403)]);

    try {
        (new PackagistClient('abe', 'secret'))->createPackage('https://github.com/iconify-set/mdi');
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toContain('403')->and($e->getMessage())->not->toContain('secret');
    }
});

it('checks whether a package exists', function () {
    Http::fake(['packagist.org/packages/iconify-set/mdi.json' => Http::response([], 200), 'packagist.org/packages/iconify-set/x.json' => Http::response([], 404)]);
    $client = new PackagistClient('u', 't');

    expect($client->packageExists('iconify-set/mdi'))->toBeTrue()->and($client->packageExists('iconify-set/x'))->toBeFalse();
});

it('retries server errors with backoff', function () {
    Sleep::fake();
    Http::fake(['packagist.org/packages/a/b.json' => Http::sequence()->push([], 503)->push([], 429)->push([], 200)]);

    expect((new PackagistClient('u', 't'))->packageExists('a/b'))->toBeTrue();
    Sleep::assertSleptTimes(2);
    Http::assertSentCount(3);
});
