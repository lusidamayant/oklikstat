<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_menus', function (Blueprint $table): void {
            $table->foreignId('entry_state_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('menu_key');
        });

        Schema::create('data_categories', function (Blueprint $table): void {
            $table->foreignId('entry_id')->primary()->constrained()->restrictOnDelete();
            $table->string('name')->unique();
        });

        Schema::create('assistant_choices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('source_state_id')->constrained('entry_states')->cascadeOnDelete();
            $table->foreignId('target_entry_id')->constrained('entries')->restrictOnDelete();
            $table->unsignedInteger('position');
            $table->unique(['source_state_id', 'position']);
        });

        Schema::create('statistical_indicators', function (Blueprint $table): void {
            $table->foreignId('entry_state_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('category_entry_id')->constrained('data_categories', 'entry_id')->restrictOnDelete();
            $table->string('name');
            $table->string('unit');
            $table->text('source');
            $table->text('footer');
        });

        Schema::create('statistical_data', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('indicator_state_id')->constrained('statistical_indicators', 'entry_state_id')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('position');
            $table->string('value_text');
            $table->unique(['indicator_state_id', 'year']);
        });
    }

    public function down(): void
    {
        foreach (['statistical_data', 'statistical_indicators', 'assistant_choices', 'data_categories', 'assistant_menus'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
