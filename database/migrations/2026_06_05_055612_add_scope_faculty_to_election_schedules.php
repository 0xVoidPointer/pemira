<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_schedules', function (Blueprint $table) {
            $table->unique(['period_id', 'scope_faculty_id'], 'election_schedules_period_faculty_unique');
        });
    }

    public function down(): void
    {
        Schema::table('election_schedules', function (Blueprint $table) {
            $table->dropUnique('election_schedules_period_faculty_unique');
        });
    }
};
