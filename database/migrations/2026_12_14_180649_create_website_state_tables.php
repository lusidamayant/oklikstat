<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entry_states', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entry_id')->constrained()->restrictOnDelete();
            $table->enum('slot', ['draft', 'published']);
            $table->unique(['entry_id', 'slot']);
            $table->string('title')->nullable();
            $table->longText('body')->nullable();
            $table->text('aliases')->nullable();
            $table->unsignedInteger('sort_order')->nullable();
            $table->date('publication_date')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->text('image_path')->nullable();
            $table->string('image_alt_text')->nullable();
        });

        Schema::create('homepage_sections', function (Blueprint $table): void {
            $this->stateKey($table);
            $table->enum('section', ['hero', 'services']);
            $table->string('search_title')->nullable();
            $table->string('search_placeholder')->nullable();
            $table->string('section_label')->nullable();
            $table->text('share_image_path')->nullable();
        });

        foreach (['statistical_contents', 'services', 'service_documents'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name): void {
                $this->stateKey($table);
                $table->text('url')->nullable();
                $table->text('file_path')->nullable();
                if ($name === 'statistical_contents') {
                    $table->boolean('show_on_homepage')->nullable();
                    $table->boolean('include_in_search')->nullable();
                }
            });
        }
    }

    private function stateKey(Blueprint $table): void
    {
        $table->foreignId('entry_state_id')->primary()->constrained()->cascadeOnDelete();
    }

    public function down(): void
    {
        foreach (['service_documents', 'services', 'statistical_contents', 'homepage_sections', 'entry_states'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
