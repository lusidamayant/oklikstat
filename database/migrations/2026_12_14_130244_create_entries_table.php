<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('kind')->index();
            $table->json('draft');
            $table->json('published')->nullable();
            $table->boolean('submitted')->default(false);
            $table->unsignedInteger('version')->default(0);
            $table->boolean('required')->default(false);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->nullable();
        });

        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('action');
            $table->json('snapshot');
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('revisions');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
        Schema::dropIfExists('entries');
    }
};
