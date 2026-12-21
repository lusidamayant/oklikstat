<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strategic_releases', function (Blueprint $table) {
            $table->string('slug', 50)->primary();
            $table->json('published')->nullable();
            $table->json('draft')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
        foreach (['kemiskinan', 'ketenagakerjaan', 'ipm'] as $slug) {
            DB::table('strategic_releases')->insert(['slug' => $slug]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('strategic_releases');
    }
};
