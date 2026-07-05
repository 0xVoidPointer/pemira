<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add faculty_code columns
        Schema::table('departments', function (Blueprint $table) {
            $table->string('faculty_code', 10)->after('faculty_id');
        });

        Schema::table('election_categories', function (Blueprint $table) {
            $table->string('scope_faculty_code', 10)->after('scope_faculty_id');
        });

        Schema::table('election_schedules', function (Blueprint $table) {
            $table->string('scope_faculty_code', 10)->after('scope_faculty_id');
        });

        // 2. Populate faculty_code from faculties table
        $faculties = DB::table('faculties')->pluck('code', 'id');

        foreach ($faculties as $facultyId => $code) {
            DB::table('departments')->where('faculty_id', $facultyId)->update(['faculty_code' => $code]);
            DB::table('election_categories')->where('scope_faculty_id', $facultyId)->update(['scope_faculty_code' => $code]);
            DB::table('election_schedules')->where('scope_faculty_id', $facultyId)->update(['scope_faculty_code' => $code]);
        }

        // 3. Drop FK constraints and old columns
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['faculty_id']);
            $table->dropColumn('faculty_id');
        });

        Schema::table('election_categories', function (Blueprint $table) {
            $table->dropForeign(['scope_faculty_id']);
            $table->dropColumn('scope_faculty_id');
        });

        Schema::table('election_schedules', function (Blueprint $table) {
            $table->dropForeign(['scope_faculty_id']);
            $table->dropColumn('scope_faculty_id');
        });

        // 4. Drop faculties table
        Schema::dropIfExists('faculties');
    }

    public function down(): void
    {
        // 1. Recreate faculties table
        Schema::create('faculties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable();
        });

        // 2. Seed faculties from existing faculty_code values
        $codes = collect();
        foreach (['departments' => 'faculty_code', 'election_categories' => 'scope_faculty_code', 'election_schedules' => 'scope_faculty_code'] as $table => $column) {
            $codes = $codes->merge(DB::table($table)->whereNotNull($column)->pluck($column)->unique());
        }

        foreach ($codes as $code) {
            DB::table('faculties')->insert([
                'id' => (string) Str::uuid(),
                'code' => $code,
                'name' => "Fakultas {$code}",
                'is_active' => true,
                'created_at' => now(),
            ]);
        }

        // 3. Add faculty_id columns back
        Schema::table('departments', function (Blueprint $table) {
            $table->foreignUuid('faculty_id')->after('id');
        });

        Schema::table('election_categories', function (Blueprint $table) {
            $table->foreignUuid('scope_faculty_id')->after('period_id')->nullable();
        });

        Schema::table('election_schedules', function (Blueprint $table) {
            $table->foreignUuid('scope_faculty_id')->after('period_id');
        });

        // 4. Populate faculty_id from faculties table
        $faculties = DB::table('faculties')->pluck('id', 'code');

        foreach ($faculties as $code => $facultyId) {
            DB::table('departments')->where('faculty_code', $code)->update(['faculty_id' => $facultyId]);
            DB::table('election_categories')->where('scope_faculty_code', $code)->update(['scope_faculty_id' => $facultyId]);
            DB::table('election_schedules')->where('scope_faculty_code', $code)->update(['scope_faculty_id' => $facultyId]);
        }

        // 5. Drop faculty_code columns
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('faculty_code');
        });

        Schema::table('election_categories', function (Blueprint $table) {
            $table->dropColumn('scope_faculty_code');
        });

        Schema::table('election_schedules', function (Blueprint $table) {
            $table->dropColumn('scope_faculty_code');
        });

        // 6. Add FK constraints
        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('faculty_id')->references('id')->on('faculties')->cascadeOnDelete();
        });

        Schema::table('election_categories', function (Blueprint $table) {
            $table->foreign('scope_faculty_id')->references('id')->on('faculties')->restrictOnDelete();
        });

        Schema::table('election_schedules', function (Blueprint $table) {
            $table->foreign('scope_faculty_id')->references('id')->on('faculties')->restrictOnDelete();
        });
    }
};
