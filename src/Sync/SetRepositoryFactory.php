<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Sync;

final class SetRepositoryFactory
{
    /**
     * Creates a factory that builds repositories from a remote URL template containing `{prefix}`.
     */
    public function __construct(
        private readonly string $remoteUrlTemplate,
        private readonly string $workPath,
        private readonly string $gitName,
        private readonly string $gitEmail,
    ) {}

    /**
     * Builds the repository handle for one set, cloned under the work path.
     */
    public function make(string $prefix): SetRepository
    {
        return new SetRepository(
            str_replace('{prefix}', $prefix, $this->remoteUrlTemplate),
            rtrim($this->workPath, '/')."/{$prefix}",
            $this->gitName,
            $this->gitEmail,
        );
    }
}
