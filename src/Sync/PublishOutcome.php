<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

enum PublishOutcome: string
{
    case Released = 'released';
    case Created = 'created';
    case Unchanged = 'unchanged';
    case Deferred = 'deferred';
    case WouldRelease = 'would-release';
    case WouldCreate = 'would-create';
}
