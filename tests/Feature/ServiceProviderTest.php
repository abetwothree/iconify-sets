<?php

declare(strict_types=1);

it('loads the iconify-sets config', function () {
    expect(config('iconify-sets.organization'))->toBe('iconify-set')
        ->and(config('iconify-sets.size_limit'))->toBe(104_857_600)
        ->and(config('iconify-sets.size_warning'))->toBe(99_614_720);
});

it('points every path at the test temp root', function () {
    foreach (['output_path', 'work_path', 'manifest_path', 'report_path'] as $key) {
        expect(config("iconify-sets.{$key}"))->toStartWith(tempPath());
    }
});
