<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sync\SizeGuard;

it('reports oversized files and warnings separately', function () {
    putFile(tempPath('s/big.json'), str_repeat('x', 11));
    putFile(tempPath('s/near.json'), str_repeat('x', 9));
    putFile(tempPath('s/small.json'), 'x');

    $check = (new SizeGuard(limit: 10, warning: 8))->check(tempPath('s'));
    expect($check->oversized)->toBe(['big.json' => 11])->and($check->warnings)->toBe(['near.json' => 9]);
});

it('is bound from config at resolve time', function () {
    config(['iconify-sets.size_limit' => 5, 'iconify-sets.size_warning' => 3]);
    putFile(tempPath('t/f.json'), 'xxxxxx');

    expect(app(SizeGuard::class)->check(tempPath('t'))->oversized)->toBe(['f.json' => 6]);
});
