<?php

declare(strict_types=1);

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->each->not->toBeUsed();

arch('tool code uses strict types')->expect('AbeTwoThree\IconifySets')->toUseStrictTypes();
