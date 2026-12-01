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
 * Builds an IconifySource over the fixture iconify/json package.
 */
function fixtureSource(): IconifySource
{
    return new IconifySource(fixturePath('iconify-json'), '2.2.999');
}
