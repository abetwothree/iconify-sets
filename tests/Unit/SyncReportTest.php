<?php

declare(strict_types=1);

use AbeTwoThree\IconifySets\Sync\PublishOutcome;
use AbeTwoThree\IconifySets\Sync\SyncReport;

it('renders only the groups that have entries', function () {
    $report = new SyncReport('2.2.565');
    $report->record('mdi', PublishOutcome::Released);
    $report->record('bi', PublishOutcome::Unchanged);
    $report->fail('fa', 'boom');

    expect($report->toMarkdown())->toContain('## iconify/json 2.2.565')->toContain('`mdi`')->toContain('`fa`: boom')
        ->not->toContain('Deferred')->not->toContain('### Behind Packagist')
        ->and($report->failed())->toBeTrue();
});

it('renders each failure and the lag as a one-line excerpt of at most 300 characters', function () {
    $report = new SyncReport('2.2.565');
    $report->fail('fa', "\n  ".str_repeat('x', 1000)."\nsecond line");
    $report->fail('bi', "  short  \nmore");
    $report->behind("lag first\nlag second");
    $markdown = $report->toMarkdown();
    $line = array_values(array_filter(explode("\n", $markdown), fn (string $line) => str_starts_with($line, '- `fa`: ')))[0];
    $message = substr($line, strlen('- `fa`: '));

    expect(mb_strlen($message))->toBe(300)->and($message)->toBe(str_repeat('x', 299).'…')
        ->and($markdown)->toContain("- `bi`: short\n")->toContain('lag first')
        ->not->toContain('second line')->not->toContain('more')->not->toContain('lag second')
        ->and($report->failures['fa'])->toContain('second line');
});
