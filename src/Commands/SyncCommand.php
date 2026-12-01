<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets\Commands;

use AbeTwoThree\IconifySets\Commands\Concerns\ParsesSets;
use AbeTwoThree\IconifySets\Source\IconifySource;
use AbeTwoThree\IconifySets\Sync\SyncOptions;
use AbeTwoThree\IconifySets\Sync\SyncReport;
use AbeTwoThree\IconifySets\Sync\SyncRunner;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

class SyncCommand extends Command
{
    use ParsesSets;

    protected $signature = 'iconify-sets:sync
        {--dry-run : Report what would change without pushing}
        {--sets= : Comma-separated prefixes}';

    protected $description = 'Sync the icon set packages with the installed iconify/json';

    /**
     * Runs the sync, writes the report to a file and the Actions step summary, and fails when anything went wrong.
     *
     * The report shows failure excerpts, so the console also gets each failure's full message for the job log.
     */
    public function handle(SyncRunner $runner, IconifySource $source): int
    {
        $sets = $this->option('sets');

        try {
            $prefixes = $this->parseSets(is_string($sets) ? $sets : null);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        // A filter that parses to nothing must not silently widen into a full sync.
        if (is_string($sets) && $prefixes === []) {
            $this->error('No icon set prefixes given');

            return self::FAILURE;
        }

        try {
            $report = $runner->run(new SyncOptions((bool) $this->option('dry-run'), $prefixes));
        } catch (Throwable $e) {
            $report = new SyncReport($this->versionOrUnknown($source));
            $report->fail('run', $e->getMessage());
        }

        $markdown = $report->toMarkdown();

        $this->writeReport($markdown);
        $this->appendStepSummary($markdown);
        $this->appendStepOutput('manifest_saved', $report->manifestSaved ? 'true' : 'false');
        $this->line($markdown);

        foreach ($report->failures as $prefix => $message) {
            $this->error("{$prefix}: {$message}");
        }

        return $report->failed() ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Reads the installed iconify/json version for a report built after a crash.
     */
    private function versionOrUnknown(IconifySource $source): string
    {
        try {
            return $source->version();
        } catch (Throwable) {
            return 'unknown';
        }
    }

    /**
     * Writes the report to the configured path, creating its directory.
     */
    private function writeReport(string $markdown): void
    {
        $path = config('iconify-sets.report_path');

        if (! is_string($path) || $path === '') {
            return;
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents($path, $markdown);
    }

    /**
     * Appends the report to the GitHub Actions step summary when running there.
     */
    private function appendStepSummary(string $markdown): void
    {
        $summary = getenv('GITHUB_STEP_SUMMARY');

        if (is_string($summary) && $summary !== '') {
            file_put_contents($summary, $markdown, FILE_APPEND);
        }
    }

    /**
     * Sets a GitHub Actions step output when running there, for the workflow's later steps to read.
     */
    private function appendStepOutput(string $name, string $value): void
    {
        $output = getenv('GITHUB_OUTPUT');

        if (is_string($output) && $output !== '') {
            file_put_contents($output, "{$name}={$value}\n", FILE_APPEND);
        }
    }
}
