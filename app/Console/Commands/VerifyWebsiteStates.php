<?php

namespace App\Console\Commands;

use App\Support\WebsiteStates;
use Illuminate\Console\Command;
use RuntimeException;

class VerifyWebsiteStates extends Command
{
    protected $signature = 'oklikstat:verify-website-states';

    protected $description = 'Compare Website models with the original draft and published payloads';

    public function handle(): int
    {
        try {
            $counts = WebsiteStates::verify();
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->info("Verified {$counts['draft']} draft and {$counts['published']} published Website states.");

        return self::SUCCESS;
    }
}
