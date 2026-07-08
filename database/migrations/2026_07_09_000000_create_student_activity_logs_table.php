<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_activity_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nim')->index();
            $table->string('name')->nullable();
            $table->string('faculty_code', 10)->nullable();
            $table->string('event_type')->index();
            $table->uuid('period_id')->nullable();
            $table->foreign('period_id')->references('id')->on('election_periods')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['nim', 'event_type']);
            $table->index(['event_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_activity_logs');
    }
};
