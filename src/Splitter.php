<?php

declare(strict_types=1);

namespace IconifySet\Reserved;

use pcrov\JsonReader\JsonReader;

/**
 * @phpstan-type TCollection array{
 *   name: string,
 *   total: int,
 *   author: array{
 *     name: string,
 *     url?: string
 *   },
 *   license: array{
 *     title: string,
 *     spdx?: string,
 *     url?: string
 *   },
 *   samples: list<string>,
 *   height?: int,
 *   displayHeight?: int,
 *   category?: string,
 *   tags?: list<string>,
 *   palette: bool,
 *   version?: string,
 *   hidden?: bool
 * }
 */
class Splitter
{
    public function __construct(
        private Paths $paths,
        private Packager $packager,
    ) {}

    public function split(): void
    {
        $reader = new JsonReader;
        $reader->open($this->paths->collectionsJsonPath);

        $reader->read();
        $reader->read();

        while ($reader->type() === JsonReader::OBJECT) {
            /** @var TCollection $data */
            $data = $reader->value();
            $key = $reader->name();

            $this->packager->package($key, $data);

            $reader->next();
        }

        $reader->close();
    }
}
