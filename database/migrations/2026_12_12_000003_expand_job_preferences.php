<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('monthly_pay', 'minimum_pay');
            $table->string('pay_period', 10)->default('month');
            $table->string('remote_preference', 12)->default('all');
        });

        Schema::create('candidate_commutes', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('minutes');
            $table->primary(['user_id', 'job_posting_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_commutes');
        DB::table('users')->where('pay_period', '!=', 'month')->update(['minimum_pay' => null]);
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pay_period', 'remote_preference']);
            $table->renameColumn('minimum_pay', 'monthly_pay');
        });
    }
};
