<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sync\SetRepository;
use AbeTwoThree\IconifySets\Sync\SetRepositoryFactory;
use Illuminate\Process\Exceptions\ProcessFailedException;

/**
 * Builds the repository handle for a set prefix through the container.
 */
function repo(string $prefix = 'alpha'): SetRepository
{
    return app(SetRepositoryFactory::class)->make($prefix);
}

it('pushes a commit and its tag to an empty remote', function () {
    $bare = makeBareRepository('alpha');
    putFile(tempPath('src/composer.json'), '{}');

    $repo = repo();
    $repo->clone();
    $repo->replaceContents(tempPath('src'));

    expect($repo->hasChanges())->toBeTrue()->and($repo->remoteTagExists('2.2.999'))->toBeFalse();
    $repo->commitTagAndPush('Update to iconify/json 2.2.999', '2.2.999');

    expect(git($bare, 'log', '-1', '--format=%s', 'main'))->toBe('Update to iconify/json 2.2.999')
        ->and(git($bare, 'tag'))->toBe('2.2.999')
        ->and($repo->remoteTagExists('2.2.999'))->toBeTrue();
});

it('replaces contents, removing stale files but keeping .git', function () {
    makeBareRepository('alpha');
    putFile(tempPath('v1/old.txt'), 'x');
    putFile(tempPath('v2/new.txt'), 'y');

    $repo = repo();
    $repo->clone();
    $repo->replaceContents(tempPath('v1'));
    $repo->commitTagAndPush('one', '1.0.0');
    $repo->clone();
    $repo->replaceContents(tempPath('v2'));

    expect(tempPath('repositories/alpha/old.txt'))->not->toBeFile()
        ->and(tempPath('repositories/alpha/.git'))->toBeDirectory()
        ->and($repo->hasChanges())->toBeTrue();
});

it('reports no changes for identical content', function () {
    makeBareRepository('alpha');
    putFile(tempPath('v1/a.txt'), 'x');

    $repo = repo();
    $repo->clone();
    $repo->replaceContents(tempPath('v1'));
    $repo->commitTagAndPush('one', '1.0.0');
    $repo->clone();
    $repo->replaceContents(tempPath('v1'));

    expect($repo->hasChanges())->toBeFalse();
});

it('pushes atomically: a rejected tag leaves the branch and tags untouched', function () {
    $bare = makeBareRepository('alpha');
    putFile(tempPath('v1/a.txt'), 'x');
    putFile(tempPath('v2/a.txt'), 'y');

    $repo = repo();
    $repo->clone();
    $repo->replaceContents(tempPath('v1'));
    $repo->commitTagAndPush('one', '0.9.0');
    $repo->clone();
    $repo->replaceContents(tempPath('v2'));
    git($bare, 'tag', '1.0.0', 'main');
    $branch = git($bare, 'rev-parse', 'main');
    $tag = git($bare, 'rev-parse', '1.0.0');

    expect(fn () => $repo->commitTagAndPush('two', '1.0.0'))->toThrow(ProcessFailedException::class)
        ->and(git($bare, 'rev-parse', 'main'))->toBe($branch)
        ->and(git($bare, 'rev-parse', '1.0.0'))->toBe($tag)
        ->and(git($bare, 'tag'))->toBe("0.9.0\n1.0.0");
});

it('keeps the clone intact when the source directory is missing', function () {
    makeBareRepository('alpha');
    putFile(tempPath('v1/a.txt'), 'x');

    $repo = repo();
    $repo->clone();
    $repo->replaceContents(tempPath('v1'));
    $repo->commitTagAndPush('one', '1.0.0');
    $repo->clone();

    expect(fn () => $repo->replaceContents(tempPath('missing')))->toThrow(InvalidArgumentException::class)
        ->and(tempPath('repositories/alpha/a.txt'))->toBeFile();
});

it('refuses to delete an empty directory path', function () {
    (new SetRepository('file:///nowhere', '', 'n', 'e@x.y'))->delete();
})->throws(InvalidArgumentException::class);

it('clones into a relative working directory without nesting it', function () {
    $bare = makeBareRepository('alpha');
    $cwd = getcwd();
    chdir(tempPath());

    try {
        (new SetRepository($bare, 'work/alpha', 'n', 'e@example.com'))->clone();
    } finally {
        chdir((string) $cwd);
    }

    expect(tempPath('work/alpha/.git'))->toBeDirectory()
        ->and(tempPath('work/work'))->not->toBeDirectory();
});
