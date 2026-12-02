<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Source\IconifySource;
use AbeTwoThree\IconifySets\Sync\SyncOptions;
use AbeTwoThree\IconifySets\Sync\SyncReport;
use AbeTwoThree\IconifySets\Sync\SyncRunner;
use AbeTwoThree\IconifySets\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;

uses(TestCase::class)->in(__DIR__);

/**
 * Resolves a path under the tests fixtures directory.
 */
function fixturePath(string $path = ''): string
{
    return __DIR__.'/Fixtures'.($path === '' ? '' : '/'.ltrim($path, '/'));
}

/**
 * Resolves a path under the current test's temp root.
 */
function tempPath(string $path = ''): string
{
    return TestCase::currentTempRoot().($path === '' ? '' : '/'.ltrim($path, '/'));
}

/**
 * Writes a file, creating its parent directories first.
 */
function putFile(string $path, string $contents): void
{
    $directory = dirname($path);

    if (! is_dir($directory)) {
        mkdir($directory, 0777, true);
    }

    file_put_contents($path, $contents);
}

/**
 * Writes a large, valid set file one icon at a time, taking its prefix from the file name.
 */
function writeLargeSet(string $path, int $icons, int $bodyBytes): void
{
    $prefix = basename($path, '.json');
    putFile($path, '{"prefix":"'.$prefix.'","info":{"name":"Large","total":'.$icons
        .',"author":{"name":"Large Author"},"license":{"title":"MIT"}},"icons":{');

    $body = json_encode('<path d="'.str_repeat('h1', intdiv($bodyBytes, 2)).'"/>', JSON_UNESCAPED_SLASHES);
    $handle = fopen($path, 'ab');

    for ($i = 0; $i < $icons; $i++) {
        fwrite($handle, ($i === 0 ? '' : ',')."\"icon-{$i}\":{\"body\":{$body}}");
    }

    fwrite($handle, '},"width":24,"height":24}');
    fclose($handle);
}

/**
 * Builds an IconifySource over the fixture iconify/json package.
 */
function fixtureSource(): IconifySource
{
    return new IconifySource(fixturePath('iconify-json'), '2.2.999');
}

/**
 * Lists the files under a directory as sorted relative paths with forward slashes.
 *
 * @return list<string>
 */
function relativeFiles(string $dir): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if ($file instanceof SplFileInfo && $file->isFile()) {
            $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
        }
    }

    sort($files);

    return $files;
}

/**
 * Writes a minimal valid set file with the given icon names, optionally hiding some and listing samples.
 *
 * @param  list<string>  $icons
 * @param  list<string>  $hidden  Icon names to mark hidden.
 * @param  list<string>  $samples  Names for info.samples; omitted when empty.
 */
function writeSetFile(string $path, string $prefix, array $icons, array $hidden = [], array $samples = []): void
{
    $bodies = [];

    foreach ($icons as $icon) {
        $bodies[$icon] = ['body' => '<path d="M0 0h1v1z"/>'] + (in_array($icon, $hidden, true) ? ['hidden' => true] : []);
    }

    putFile($path, json_encode([
        'prefix' => $prefix,
        'info' => ['name' => ucfirst($prefix), 'author' => ['name' => 'Author'], 'license' => ['title' => 'MIT']]
            + ($samples === [] ? [] : ['samples' => $samples]),
        'icons' => (object) $bodies,
        'width' => 24,
        'height' => 24,
    ], JSON_THROW_ON_ERROR));
}

/**
 * Writes a minimal iconify/json package with one one-icon set per prefix and returns a source over it.
 *
 * @param  list<string>  $prefixes
 */
function writeSource(string $dir, array $prefixes): IconifySource
{
    foreach ($prefixes as $prefix) {
        writeSetFile("{$dir}/json/{$prefix}.json", $prefix, ['icon']);
    }

    putFile("{$dir}/collections.json", json_encode(array_fill_keys($prefixes, new stdClass), JSON_THROW_ON_ERROR));

    return new IconifySource($dir, '2.2.999');
}

/**
 * Creates an empty bare repository on branch main for a set prefix and returns its directory.
 */
function makeBareRepository(string $prefix): string
{
    $directory = tempPath("remotes/{$prefix}.git");
    mkdir($directory, 0777, true);
    Process::run(['git', 'init', '--bare', '-b', 'main', $directory])->throw();

    return $directory;
}

/**
 * Runs git against a bare repository and returns its trimmed output.
 */
function git(string $gitDir, string ...$args): string
{
    return trim(Process::run(['git', "--git-dir={$gitDir}", ...$args])->throw()->output());
}

/**
 * Fakes the GitHub API for the `alpha` set, reporting its repository as existing or missing.
 */
function fakeGitHub(bool $exists): void
{
    Http::fake([
        'api.github.com/repos/iconify-set/alpha' => Http::response([], $exists ? 200 : 404),
        'api.github.com/orgs/iconify-set/repos' => Http::response([], 201),
        'api.github.com/repos/iconify-set/alpha/topics' => Http::response([]),
    ]);
}

/**
 * Fakes Packagist for the `alpha` package, reporting it as registered or missing and accepting both writes.
 */
function fakePackagist(bool $exists): void
{
    Http::fake([
        'packagist.org/packages/iconify-set/*' => Http::response([], $exists ? 200 : 404),
        'packagist.org/api/*' => Http::response(['status' => 'success']),
    ]);
}

/**
 * Maps each file under a directory to its contents, keyed by relative path.
 *
 * @return array<string, string>
 */
function relativeFileMap(string $dir): array
{
    $map = [];

    foreach (relativeFiles($dir) as $file) {
        $map[$file] = (string) file_get_contents("{$dir}/{$file}");
    }

    return $map;
}

/**
 * Pushes one commit holding the given files, plus a tag, to a set's bare remote, creating the remote if missing.
 *
 * @param  array<string, string>  $files  Relative path to contents; nested paths allowed.
 * @return string The bare repository directory.
 */
function seedRemote(string $prefix, array $files, string $tag): string
{
    $bare = tempPath("remotes/{$prefix}.git");

    if (! is_dir($bare)) {
        $bare = makeBareRepository($prefix);
    }

    $work = tempPath("seed/{$prefix}");
    Process::run(['git', 'clone', $bare, $work])->throw();

    foreach ($files as $path => $contents) {
        putFile("{$work}/{$path}", $contents);
    }

    $identity = ['-c', 'user.name=Seed', '-c', 'user.email=seed@example.test'];
    Process::path($work)->run(['git', 'add', '--all'])->throw();
    Process::path($work)->run(['git', ...$identity, 'commit', '-m', 'seed'])->throw();
    Process::path($work)->run(['git', 'tag', $tag])->throw();
    Process::path($work)->run(['git', 'push', 'origin', 'HEAD:main', $tag])->throw();

    return $bare;
}

/**
 * Prepares a sync over the fixture source, with empty remotes, frozen time, and faked GitHub and Packagist APIs.
 *
 * The p2 and issues fakes read `$test->iconifyJsonReleases` and `$test->issuesFail` on each request, since a second fake for the same URL never wins.
 */
function setUpSync(TestCase $test): void
{
    app()->instance(IconifySource::class, fixtureSource());

    foreach (['alpha', 'beta', 'hidden-set'] as $prefix) {
        makeBareRepository($prefix);
    }

    Sleep::fake();
    $test->travelTo('2026-12-01');
    $test->iconifyJsonReleases = [['2.2.999', '2026-11-28T00:00:00+00:00']];
    $test->issuesFail = false;

    Http::fake([
        'api.github.com/repos/abetwothree/iconify-sets/issues*' => fn (Request $request) => match (true) {
            $test->issuesFail => Http::response(['message' => 'down'], 403),
            $request->method() === 'GET' => Http::response([]),
            default => Http::response([], 201),
        },
        'api.github.com/repos/iconify-set/*' => Http::response([]),
        'repo.packagist.org/p2/iconify/json.json' => fn () => $test->iconifyJsonReleases === null
            ? Http::response([], 500)
            : Http::response(['packages' => ['iconify/json' => array_map(
                static fn (array $release): array => ['version' => $release[0], 'time' => $release[1]],
                $test->iconifyJsonReleases,
            )]]),
    ]);
    fakePackagist(exists: true);
}

/**
 * Resolves the sync runner and runs it with the given SyncOptions arguments.
 *
 * @param  array{dryRun?: bool, sets?: list<string>}  $options
 */
function runSync(array $options = []): SyncReport
{
    return app(SyncRunner::class)->run(new SyncOptions(...$options));
}
