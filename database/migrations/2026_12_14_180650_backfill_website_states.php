<?php

use App\Support\WebsiteStates;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        WebsiteStates::backfill();
    }

    public function down(): void
    {
        // The schema rollback removes the projections. Keep all source entries and history.
    }
};
