<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => setUpSync($this));

afterEach(fn () => putenv('GITHUB_OUTPUT'));

it('succeeds and writes the report and the step summary', function () {
    putenv('GITHUB_STEP_SUMMARY='.($summary = tempPath('summary.md')));

    $this->artisan('iconify-sets:sync')->assertSuccessful();

    expect(file_get_contents(config('iconify-sets.report_path')))->toContain('## iconify/json 2.2.999')
        ->and(file_get_contents($summary))->toContain('## iconify/json 2.2.999');
    putenv('GITHUB_STEP_SUMMARY');
});

it('fails when a set fails', function () {
    File::deleteDirectory(tempPath('remotes/beta.git'));

    $this->artisan('iconify-sets:sync')->expectsOutputToContain('Exit Code')->assertFailed();
    expect(file_get_contents(config('iconify-sets.report_path')))->toContain('`beta`')->not->toContain('Exit Code');
});

it('fails and reports when the run itself throws', function () {
    putFile(config('iconify-sets.manifest_path'), '{not json');
    $this->artisan('iconify-sets:sync')->assertFailed();

    expect(file_get_contents(config('iconify-sets.report_path')))->toContain('`run`');
});

it('still tells the workflow to commit the saved manifest when the lag check fails', function () {
    putenv('GITHUB_OUTPUT='.($output = tempPath('github-output')));
    $this->iconifyJsonReleases = null;

    $this->artisan('iconify-sets:sync')->assertFailed();

    expect(file_get_contents($output))->toBe("manifest_saved=true\n")
        ->and(file_get_contents(config('iconify-sets.report_path')))->toContain('`lag-check`')->toContain('`alpha`');
});

it('passes dry-run and trimmed sets to the runner', function () {
    $this->artisan('iconify-sets:sync', ['--dry-run' => true, '--sets' => ' alpha '])->assertSuccessful();

    expect(config('iconify-sets.manifest_path'))->not->toBeFile();
    Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
});

it('rejects an invalid prefix before syncing', function () {
    $this->artisan('iconify-sets:sync', ['--sets' => 'Not Valid'])->expectsOutputToContain('Invalid icon set prefix')->assertFailed();

    Http::assertNothingSent();
});

it('rejects an empty sets list instead of running a full sync', function () {
    $this->artisan('iconify-sets:sync', ['--sets' => ' , '])->expectsOutputToContain('No icon set prefixes given')->assertFailed();

    Http::assertNothingSent();
});

it('tells the workflow whether it saved the manifest', function (array $options, string $line) {
    putenv('GITHUB_OUTPUT='.($output = tempPath('github-output')));
    putFile($output, "earlier=1\n");

    $this->artisan('iconify-sets:sync', $options)->assertSuccessful();

    expect(file_get_contents($output))->toBe("earlier=1\n{$line}\n");
})->with([[[], 'manifest_saved=true'], [['--dry-run' => true], 'manifest_saved=false']]);

it('rejects a --sets option given without a value instead of running a full sync', function (string $argument) {
    $this->artisan("iconify-sets:sync {$argument}")->expectsOutputToContain('No icon set prefixes given')->assertFailed();

    Http::assertNothingSent();
})->with(['--sets', '--sets=']);
