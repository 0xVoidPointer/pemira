<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_members', function (Blueprint $table) {
            // Add direct name & NIM fields for admin input
            $table->string('name')->nullable()->after('candidate_id');
            $table->string('nim', 20)->nullable()->after('name');

            // Make student_id nullable (backward compatible)
            $table->foreignUuid('student_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('candidate_members', function (Blueprint $table) {
            $table->dropColumn(['name', 'nim']);
        });
    }
};
