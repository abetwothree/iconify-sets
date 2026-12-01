<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Source\IconifySource;
use AbeTwoThree\IconifySets\Tests\TestCase;
use Illuminate\Support\Facades\Process;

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
