<?php

declare(strict_types=1);

namespace IconifySet\Reserved\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \IconifySet\Reserved\Reserved
 */
class Reserved extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \IconifySet\Reserved\Reserved::class;
    }
}
