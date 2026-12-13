<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('employer_profiles', function (Blueprint $table) {
            $table->string('role')->nullable();
            $table->text('hiring_responsibilities')->nullable();
            $table->string('language', 60)->default('French');
        });
    }

    public function down(): void
    {
        Schema::table('employer_profiles', function (Blueprint $table) {
            $table->dropColumn(['role', 'hiring_responsibilities', 'language']);
        });
    }
};
