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
