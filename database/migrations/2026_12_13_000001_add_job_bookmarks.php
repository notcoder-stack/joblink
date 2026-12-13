<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('candidate_jobs', function (Blueprint $table) {
            $table->boolean('bookmarked')->default(false);
        });
        DB::table('candidate_jobs')->whereNull('applied_at')->where('archived', false)
            ->update(['bookmarked' => true]);
    }

    public function down(): void
    {
        Schema::table('candidate_jobs', function (Blueprint $table) {
            $table->dropColumn('bookmarked');
        });
    }
};
