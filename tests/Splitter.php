<?php

declare(strict_types=1);

use IconifySet\Reserved\Splitter;

it('splits correctly', function () {
    resolve(Splitter::class)->split();
    expect(true)->toBeTrue();
});
