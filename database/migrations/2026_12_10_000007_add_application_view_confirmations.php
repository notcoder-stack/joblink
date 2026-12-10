<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('employer_profiles', function (Blueprint $table) {
            $table->char('view_token_hash', 64)->nullable()->unique();
        });
        Schema::table('candidate_jobs', function (Blueprint $table) {
            $table->timestamp('employer_viewed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('candidate_jobs', fn (Blueprint $table) => $table->dropColumn('employer_viewed_at'));
        Schema::table('employer_profiles', function (Blueprint $table) {
            $table->dropUnique(['view_token_hash']);
            $table->dropColumn('view_token_hash');
        });
    }
};
