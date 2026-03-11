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
        Schema::table('content_i18n', function (Blueprint $table) {
            $table->string('body_format', 20)->default('html')->after('body');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('content_i18n', function (Blueprint $table) {
            $table->dropColumn('body_format');
        });
    }
};
