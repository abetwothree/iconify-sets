<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sync\ContentHasher;

it('hashes content and paths, not creation order', function () {
    putFile(tempPath('a/x.txt'), '1');
    putFile(tempPath('a/y/z.txt'), '2');
    putFile(tempPath('b/y/z.txt'), '2');
    putFile(tempPath('b/x.txt'), '1');
    putFile(tempPath('c/x.txt'), '1');
    putFile(tempPath('c/y/w.txt'), '2');

    $hasher = new ContentHasher;
    expect($hasher->hash(tempPath('a')))->toBe($hasher->hash(tempPath('b')))->toHaveLength(64)
        ->and($hasher->hash(tempPath('c')))->not->toBe($hasher->hash(tempPath('a')));
});
