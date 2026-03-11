<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->default('general');
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            $table->index('group');
        });

        Schema::create('blacklists', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['ip', 'email_domain', 'word', 'user_agent']);
            $table->string('value');
            $table->string('reason')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'active']);
            $table->index('value');
        });

        Schema::create('moderation_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('rule_type');
            $table->json('conditions');
            $table->string('action');
            $table->integer('priority')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['rule_type', 'active']);
            $table->index('priority');
        });

        Schema::create('media_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_asset_id')->constrained('media_assets')->cascadeOnDelete();
            $table->string('variant_type')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('referer')->nullable();
            $table->string('signature_hash')->nullable();
            $table->boolean('access_granted')->default(true);
            $table->string('denial_reason')->nullable();
            $table->timestamps();

            $table->index(['media_asset_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('ip_address');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_access_logs');
        Schema::dropIfExists('moderation_rules');
        Schema::dropIfExists('blacklists');
        Schema::dropIfExists('settings');
    }
};
