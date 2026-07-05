<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Refactor ballots: replace student_id FK with voter_nim string
        Schema::table('ballots', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['student_id']);
            $table->dropUnique('uq_ballots_one_vote_per_student_per_race');
            $table->dropColumn('student_id');
        });

        Schema::table('ballots', function (Blueprint $table) {
            $table->string('voter_nim', 20)->after('category_id');
            $table->unique(['category_id', 'voter_nim'], 'uq_ballots_one_vote_per_voter_per_race');
            $table->foreign('category_id')->references('id')->on('election_categories')->restrictOnDelete();
        });

        // 2. Refactor candidate_members: drop student_id, make name/nim required
        Schema::table('candidate_members', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropColumn('student_id');
        });

        Schema::table('candidate_members', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
            $table->string('nim', 20)->nullable(false)->change();
        });

        // 3. Make faculty code unique (needed for siadin lookup)
        Schema::table('faculties', function (Blueprint $table) {
            $table->unique('code');
        });

        // 4. Drop students table
        Schema::dropIfExists('students');
    }

    public function down(): void
    {
        // Recreate students table
        Schema::create('students', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('faculty_id')
                ->constrained('faculties')
                ->cascadeOnDelete();
            $table->string('nim', 20)->unique();
            $table->string('full_name');
            $table->string('email')->unique();
            $table->text('password');
            $table->boolean('is_eligible')->default(true)->index();
            $table->smallInteger('enrollment_year');
            $table->rememberToken();
            $table->timestamps();
        });

        // Revert faculty code unique
        Schema::table('faculties', function (Blueprint $table) {
            $table->dropUnique(['code']);
        });

        // Revert candidate_members
        Schema::table('candidate_members', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('nim', 20)->nullable()->change();
            $table->foreignUuid('student_id')->nullable()->constrained('students')->restrictOnDelete();
        });

        // Revert ballots
        Schema::table('ballots', function (Blueprint $table) {
            $table->dropUnique('uq_ballots_one_vote_per_voter_per_race');
            $table->dropColumn('voter_nim');
        });

        Schema::table('ballots', function (Blueprint $table) {
            $table->foreignUuid('student_id')->constrained('students')->restrictOnDelete();
            $table->unique(['category_id', 'student_id'], 'uq_ballots_one_vote_per_student_per_race');
        });
    }
};
