<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('job_titles')->nullable();
            $table->decimal('monthly_pay', 12, 2)->nullable();
            $table->unsignedSmallInteger('commute_minutes')->nullable();
            $table->json('job_types')->nullable();
            $table->string('relocation')->nullable();
            $table->boolean('available_now')->default(false);
            $table->string('resume_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'job_titles', 'monthly_pay', 'commute_minutes', 'job_types', 'relocation', 'available_now', 'resume_path',
        ]));
    }
};
