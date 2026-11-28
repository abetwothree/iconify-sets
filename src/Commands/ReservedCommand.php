<?php

namespace IconifySet\Reserved\Commands;

use Illuminate\Console\Command;

class ReservedCommand extends Command
{
    public $signature = 'reserved';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
