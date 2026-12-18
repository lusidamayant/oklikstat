<?php

namespace App\Console\Commands;

use App\Support\AssistantStates;
use Illuminate\Console\Command;
use RuntimeException;

class VerifyAssistantStates extends Command
{
    protected $signature = 'oklikstat:verify-assistant-states';

    protected $description = 'Compare assistant messages, choices and annual observations against the original entries';

    public function handle(): int
    {
        try {
            $counts = AssistantStates::verify();
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->info("Verified {$counts['categories']} assistant categories.");
        $this->table(['State', 'Menus', 'Categories', 'Indicators', 'Choices', 'Observations'], [
            ['Draft', ...array_values($counts['draft'])],
            ['Published', ...array_values($counts['published'])],
        ]);

        return self::SUCCESS;
    }
}
