<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agency_profiles', function (Blueprint $table): void {
            $table->foreignId('entry_state_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('brand_image_path')->nullable();
            $table->string('social_title')->nullable();
            $table->text('social_text')->nullable();
        });

        Schema::create('footer_menus', function (Blueprint $table): void {
            $table->foreignId('entry_state_id')->primary()->constrained('agency_profiles', 'entry_state_id')->cascadeOnDelete();
            $table->string('services_heading')->nullable();
            $table->string('documents_heading')->nullable();
            $table->text('copyright')->nullable();
            $table->boolean('has_service_links');
            $table->boolean('has_document_links');
        });

        Schema::create('footer_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('footer_state_id')->constrained('footer_menus', 'entry_state_id')->cascadeOnDelete();
            $table->enum('group_key', ['services', 'documents']);
            $table->unsignedInteger('position');
            $table->string('label')->nullable();
            $table->foreignId('target_entry_id')->nullable()->constrained('entries')->restrictOnDelete();
            $table->text('url')->nullable();
            $table->unique(['footer_state_id', 'group_key', 'position']);
        });

        Schema::create('footer_exclusions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('footer_state_id')->constrained('footer_menus', 'entry_state_id')->cascadeOnDelete();
            $table->foreignId('document_entry_id')->constrained('entries')->restrictOnDelete();
            $table->unsignedInteger('position');
            $table->unique(['footer_state_id', 'document_entry_id']);
        });

        Schema::create('social_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('profile_state_id')->constrained('agency_profiles', 'entry_state_id')->cascadeOnDelete();
            $table->string('platform');
            $table->text('url')->nullable();
            $table->unsignedInteger('position');
            $table->unique(['profile_state_id', 'platform']);
        });
    }

    public function down(): void
    {
        foreach (['social_media', 'footer_exclusions', 'footer_links', 'footer_menus', 'agency_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
