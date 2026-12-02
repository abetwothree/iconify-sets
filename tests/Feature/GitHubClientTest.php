<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sync\GitHubClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('checks and creates set repositories', function () {
    Http::fake([
        'api.github.com/repos/iconify-set/mdi' => Http::response([], 404),
        'api.github.com/orgs/iconify-set/repos' => Http::response(['message' => 'name already exists on this account'], 422),
    ]);
    $client = new GitHubClient('org-token', 'repo-token');

    expect($client->repositoryExists('iconify-set', 'mdi'))->toBeFalse();
    $client->createRepository('iconify-set', 'mdi', 'desc', 'https://github.com/abetwothree/iconify-sets');

    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/orgs/iconify-set/repos')
        && $r['has_issues'] === false && $r['private'] === false && $r->header('Authorization') === ['Bearer org-token']
        && $r->header('Accept') === ['application/vnd.github+json'] && $r->header('X-GitHub-Api-Version') === ['2022-11-28']
        && $r->header('User-Agent') === ['iconify-sets-sync']);
    Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/topics'));
});

it('sets repository topics independently of creation', function () {
    Http::fake(['api.github.com/repos/iconify-set/mdi/topics' => Http::sequence()->push([])->push(['message' => 'nope'], 403)]);
    $client = new GitHubClient('org-token', 'repo-token');

    $client->setTopics('iconify-set', 'mdi');

    Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['names'] === ['iconify', 'icons', 'php', 'enum']);
    expect(fn () => $client->setTopics('iconify-set', 'mdi'))->toThrow(RuntimeException::class, '403');
});

it('reports existing repositories', function () {
    Http::fake(['api.github.com/repos/iconify-set/mdi' => Http::response([])]);

    expect((new GitHubClient('t', 'r'))->repositoryExists('iconify-set', 'mdi'))->toBeTrue();
});

it('throws on an unexpected repository creation failure without leaking tokens', function () {
    Http::fake(['api.github.com/orgs/iconify-set/repos' => Http::response(['message' => 'Bad credentials'], 401)]);

    try {
        (new GitHubClient('org-token', 'repo-token'))->createRepository('iconify-set', 'mdi', 'd', 'h');
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toContain('401')->toContain('Bad credentials')->not->toContain('org-token');

        return;
    }

    $this->fail('Expected exception');
});

it('creates an issue only once per title', function () {
    Http::fake(['api.github.com/repos/abetwothree/iconify-sets/issues*' => Http::sequence()
        ->push([['title' => 'Icon set removed: gone']])
        ->push([])
        ->push(['number' => 7], 201)]);
    $client = new GitHubClient('org-token', 'repo-token');

    expect($client->ensureIssue('abetwothree/iconify-sets', 'Icon set removed: gone', 'b', 'set-removed'))->toBeFalse()
        ->and($client->ensureIssue('abetwothree/iconify-sets', 'Icon set removed: old', 'b', 'set-removed'))->toBeTrue();
    Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['labels'] === ['set-removed'] && $r->header('Authorization') === ['Bearer repo-token']);
    Http::assertSent(fn (Request $r) => $r->method() === 'GET' && str_contains($r->url(), 'state=open') && str_contains($r->url(), 'labels=set-removed')
        && str_contains($r->url(), 'per_page=100'));
});

it('looks for an existing issue on every page before creating one', function () {
    Http::fake(['api.github.com/repos/abetwothree/iconify-sets/issues*' => Http::sequence()
        ->push([['title' => 'other']], 200, ['Link' => '<https://api.github.com/x?page=2>; rel="next"'])
        ->push([['title' => 'Icon set removed: gone']])]);

    expect((new GitHubClient('o', 'r'))->ensureIssue('abetwothree/iconify-sets', 'Icon set removed: gone', 'b', 'set-removed'))
        ->toBeFalse();
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'page=2'));
    Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
});

it('never retries the issue creation request, so a lost response cannot open a duplicate', function () {
    Http::fake(['api.github.com/repos/abetwothree/iconify-sets/issues*' => Http::sequence()
        ->push([])
        ->push(['message' => 'boom'], 500)
        ->push(['number' => 8], 201)]);

    expect(fn () => (new GitHubClient('o', 'r'))->ensureIssue('abetwothree/iconify-sets', 'Icon set removed: gone', 'b', 'set-removed'))
        ->toThrow(RuntimeException::class, '500');
    Http::assertSentCount(2);
});
