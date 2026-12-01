<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sets\Generator;
use AbeTwoThree\IconifySets\Sync\PublishOutcome;
use AbeTwoThree\IconifySets\Sync\SetPublisher;
use Carbon\CarbonInterval;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
    $this->set = app(Generator::class)->generate(fixtureSource(), tempPath('sets'), ['alpha'])->generated['alpha'];
});

it('creates, pushes and registers a new set', function () {
    $bare = makeBareRepository('alpha');
    fakeGitHub(exists: false);
    fakePackagist(exists: false);

    expect(app(SetPublisher::class)->publish($this->set, '2.2.999', false))->toBe(PublishOutcome::Created)
        ->and(git($bare, 'tag'))->toBe('2.2.999');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/create-package') && $r['repository'] === 'https://github.com/iconify-set/alpha');
    Sleep::assertSlept(fn (CarbonInterval $duration) => $duration->totalMilliseconds === 1500.0);
    expect(tempPath('repositories/alpha'))->not->toBeDirectory();
});

it('releases a set whose repository exists but is still empty', function () {
    $bare = makeBareRepository('alpha');
    fakeGitHub(exists: true);
    fakePackagist(exists: false);

    expect(app(SetPublisher::class)->publish($this->set, '2.2.999', false))->toBe(PublishOutcome::Released)
        ->and(git($bare, 'tag'))->toBe('2.2.999');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/create-package'));
});

it('updates Packagist after releasing a changed set', function () {
    seedRemote('alpha', ['README.md' => 'old'], '2.2.998');
    fakeGitHub(exists: true);
    fakePackagist(exists: true);

    expect(app(SetPublisher::class)->publish($this->set, '2.2.999', false))->toBe(PublishOutcome::Released);
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/update-package'));
});

it('notifies Packagist of an already pushed set without pushing again', function () {
    $bare = seedRemote('alpha', relativeFileMap($this->set->path), '2.2.998');
    fakeGitHub(exists: true);
    fakePackagist(exists: true);

    expect(app(SetPublisher::class)->publish($this->set, '2.2.999', false))->toBe(PublishOutcome::Unchanged)
        ->and(git($bare, 'tag'))->toBe('2.2.998');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/update-package') && $r['repository'] === 'https://github.com/iconify-set/alpha');
});

it('registers an already pushed set that is missing from Packagist', function () {
    seedRemote('alpha', relativeFileMap($this->set->path), '2.2.998');
    fakeGitHub(exists: true);
    fakePackagist(exists: false);

    expect(app(SetPublisher::class)->publish($this->set, '2.2.999', false))->toBe(PublishOutcome::Unchanged);
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/create-package'));
});

it('makes no writes for an unchanged set on a dry run', function () {
    seedRemote('alpha', relativeFileMap($this->set->path), '2.2.998');
    fakeGitHub(exists: true);
    fakePackagist(exists: true);

    expect(app(SetPublisher::class)->publish($this->set, '2.2.999', true))->toBe(PublishOutcome::Unchanged);
    Http::assertNotSent(fn (Request $r) => $r->method() !== 'GET');
});

it('defers a changed set whose tag already exists', function () {
    $bare = seedRemote('alpha', ['README.md' => 'old'], '2.2.999');
    $before = git($bare, 'rev-parse', 'main');
    fakeGitHub(exists: true);
    fakePackagist(exists: true);

    expect(app(SetPublisher::class)->publish($this->set, '2.2.999', false))->toBe(PublishOutcome::Deferred)
        ->and(git($bare, 'rev-parse', 'main'))->toBe($before);
});

it('changes nothing on a dry run', function (bool $exists, PublishOutcome $outcome) {
    $bare = seedRemote('alpha', ['README.md' => 'old'], '2.2.998');
    fakeGitHub(exists: $exists);
    fakePackagist(exists: true);

    expect(app(SetPublisher::class)->publish($this->set, '2.2.999', true))->toBe($outcome)
        ->and(git($bare, 'tag'))->toBe('2.2.998');
    Http::assertNotSent(fn (Request $r) => $r->method() !== 'GET');
})->with([[false, PublishOutcome::WouldCreate], [true, PublishOutcome::WouldRelease]]);
