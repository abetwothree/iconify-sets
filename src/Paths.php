<?php

declare(strict_types=1);

namespace IconifySet\Reserved;

class Paths
{
    public private(set) string $iconifyJsonPath;

    public private(set) string $collectionsJsonPath;

    public private(set) string $jsonFilesPath;

    public private(set) string $setsPath;

    public function __construct()
    {
        $this->iconifyJsonPath = realpath(__DIR__.'/../vendor/iconify/json');
        $this->collectionsJsonPath = $this->iconifyJsonPath.'/collections.json';
        $this->jsonFilesPath = $this->iconifyJsonPath.'/json';
        $this->setsPath = realpath(__DIR__.'/../sets');
    }
}
