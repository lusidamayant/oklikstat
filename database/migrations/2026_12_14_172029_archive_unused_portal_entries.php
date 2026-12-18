<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable();
            $table->boolean('default_on_homepage')->default(true);
        });

        DB::table('entries')->where('kind', 'topik')
            ->whereIn('slug', ['geografi', 'kependudukan', 'kemiskinan', 'ipm'])
            ->update(['default_on_homepage' => false]);

        DB::table('entries')->whereIn('kind', ['page', 'faq'])
            ->whereIn('slug', ['statistik', 'publikasi', 'tentang', 'faq', 'cara-cari', 'cara-bantu'])
            ->update(['archived_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('entries', function (Blueprint $table): void {
            $table->dropColumn(['archived_at', 'default_on_homepage']);
        });
    }
};
