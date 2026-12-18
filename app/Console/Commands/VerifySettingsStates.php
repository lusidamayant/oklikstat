<?php

namespace App\Console\Commands;

use App\Support\SettingsStates;
use Illuminate\Console\Command;
use RuntimeException;

class VerifySettingsStates extends Command
{
    protected $signature = 'oklikstat:verify-settings-states';

    protected $description = 'Compare agency profiles, footer links and social media with the original settings';

    public function handle(): int
    {
        try {
            $counts = SettingsStates::verify();
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        if (! $counts) {
            $this->warn('No settings entry found.');

            return self::FAILURE;
        }
        $this->table(['State', 'Social media', 'Footer', 'Saved links', 'Exclusions'],
            collect($counts)->map(fn ($values, $slot) => [$slot, ...array_values($values)])->values()->all());

        return self::SUCCESS;
    }
}
