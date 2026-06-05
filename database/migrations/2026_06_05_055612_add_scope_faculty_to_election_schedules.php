<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_schedules', function (Blueprint $table) {
            $table->foreignUuid('scope_faculty_id')
                ->after('period_id')
                ->constrained('faculties')
                ->restrictOnDelete();

            $table->unique(['period_id', 'scope_faculty_id'], 'election_schedules_period_faculty_unique');
        });
    }

    public function down(): void
    {
        Schema::table('election_schedules', function (Blueprint $table) {
            $table->dropUnique('election_schedules_period_faculty_unique');
            $table->dropForeign(['scope_faculty_id']);
            $table->dropColumn('scope_faculty_id');
        });
    }
};
