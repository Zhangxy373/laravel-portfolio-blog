<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_sections', function (Blueprint $table) {
            $table->id();
            $table->string('section_type');
            $table->integer('sort_order')->default(0);
            $table->boolean('visible')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->index(['section_type', 'visible']);
            $table->index('sort_order');
        });

        Schema::create('profile_section_i18n', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_section_id')->constrained('profile_sections')->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('title')->nullable();
            $table->text('subtitle')->nullable();
            $table->longText('content')->nullable();
            $table->timestamps();

            $table->unique(['profile_section_id', 'locale']);
        });

        Schema::create('profile_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_section_id')->constrained('profile_sections')->cascadeOnDelete();
            $table->string('item_type');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->string('url')->nullable();
            $table->string('icon')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('visible')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['profile_section_id', 'visible']);
            $table->index('sort_order');
        });

        Schema::create('profile_item_i18n', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_item_id')->constrained('profile_items')->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('organization')->nullable();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->json('highlights')->nullable();
            $table->timestamps();

            $table->unique(['profile_item_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_item_i18n');
        Schema::dropIfExists('profile_items');
        Schema::dropIfExists('profile_section_i18n');
        Schema::dropIfExists('profile_sections');
    }
};
