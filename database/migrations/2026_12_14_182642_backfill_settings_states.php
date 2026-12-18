<?php

use App\Support\SettingsStates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        SettingsStates::backfill();
    }

    public function down(): void
    {
        DB::table('entry_states')->whereIn('entry_id', DB::table('entries')
            ->select('id')->where('kind', 'settings')->where('slug', 'kontak'))->delete();
    }
};
