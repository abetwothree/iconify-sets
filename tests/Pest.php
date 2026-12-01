<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Source\IconifySource;
use AbeTwoThree\IconifySets\Tests\TestCase;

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
