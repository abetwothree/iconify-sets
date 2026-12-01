<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Commands;

use AbeTwoThree\IconifySets\Commands\Concerns\ParsesSets;
use AbeTwoThree\IconifySets\Sets\Generator;
use AbeTwoThree\IconifySets\Source\IconifySource;
use Illuminate\Console\Command;
use InvalidArgumentException;

class GenerateCommand extends Command
{
    use ParsesSets;

    protected $signature = 'iconify-sets:generate
        {--sets= : Comma-separated prefixes}
        {--output= : Output folder}';

    protected $description = 'Generate set packages from the installed iconify/json';

    /**
     * Generates the chosen sets, or all of them, prints one line per set, and fails when any set failed.
     */
    public function handle(Generator $generator, IconifySource $source): int
    {
        $output = $this->option('output');
        $sets = $this->option('sets');

        try {
            $result = $generator->generate(
                $source,
                is_string($output) && $output !== '' ? $output : $this->outputPath(),
                $this->parseSets(is_string($sets) ? $sets : null),
            );
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($result->generated as $prefix => $set) {
            $this->line("{$prefix} → {$set->path}");
        }

        foreach ($result->skippedEmpty as $prefix) {
            $this->line("{$prefix} → skipped (no icons)");
        }

        foreach ($result->failed as $prefix => $message) {
            $this->error("{$prefix}: {$message}");
        }

        return $result->failed === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Reads the configured default output folder.
     */
    private function outputPath(): string
    {
        $path = config('iconify-sets.output_path');

        return is_string($path) ? $path : '';
    }
}
