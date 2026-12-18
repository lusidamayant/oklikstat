<?php

use App\Support\AssistantStates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        AssistantStates::backfill();
    }

    public function down(): void
    {
        // Remove only the derived assistant data. Source entries and revisions stay intact.
        DB::transaction(function (): void {
            DB::table('entry_states')->whereIn('entry_id', DB::table('entries')->select('id')->where('kind', 'assistant'))->delete();
            DB::table('data_categories')->delete();
        });
    }
};
