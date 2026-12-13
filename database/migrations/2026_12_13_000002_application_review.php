<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();
            $table->unique(['user_id', 'job_posting_id']);
            $table->json('contact');
            $table->text('answers')->nullable();
            $table->string('resume_path')->nullable();
            $table->string('resume_name')->nullable();
            $table->timestamps();
        });
        Schema::table('job_applications', function (Blueprint $table) {
            $table->string('ease', 12)->nullable();
            $table->timestamp('confirmation_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropColumn(['ease', 'confirmation_sent_at']);
        });
        Schema::dropIfExists('application_drafts');
    }
};
