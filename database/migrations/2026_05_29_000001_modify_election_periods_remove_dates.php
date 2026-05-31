<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop CHECK constraints first (MySQL/MariaDB)
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $constraints = ['chk_periods_reg_window', 'chk_periods_vote_window', 'chk_periods_reg_before_vote'];
            foreach ($constraints as $constraint) {
                try {
                    DB::statement("ALTER TABLE election_periods DROP CHECK {$constraint}");
                } catch (\Exception $e) {
                    // Constraint may not exist, skip silently
                }
            }
        }

        Schema::table('election_periods', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach (['reg_start_at', 'reg_end_at', 'vote_start_at', 'vote_end_at'] as $col) {
                if (Schema::hasColumn('election_periods', $col)) {
                    $columnsToDrop[] = $col;
                }
            }
            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });

        // Change status enum: DRAFT, VOTING, DONE → DRAFT, AKTIF, DONE
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            // Step 1: Add AKTIF to enum (keep VOTING temporarily)
            DB::statement("ALTER TABLE election_periods MODIFY COLUMN status ENUM('DRAFT','VOTING','AKTIF','DONE') NOT NULL DEFAULT 'DRAFT'");
            // Step 2: Migrate existing VOTING rows to AKTIF
            DB::table('election_periods')->where('status', 'VOTING')->update(['status' => 'AKTIF']);
            // Step 3: Remove VOTING from enum
            DB::statement("ALTER TABLE election_periods MODIFY COLUMN status ENUM('DRAFT','AKTIF','DONE') NOT NULL DEFAULT 'DRAFT'");
        }
    }

    public function down(): void
    {
        // Revert status enum
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::table('election_periods')->where('status', 'AKTIF')->update(['status' => 'VOTING']);
            DB::statement("ALTER TABLE election_periods MODIFY COLUMN status ENUM('DRAFT','VOTING','DONE') NOT NULL DEFAULT 'DRAFT'");
        }

        Schema::table('election_periods', function (Blueprint $table) {
            $table->timestamp('reg_start_at')->nullable()->after('theme_config');
            $table->timestamp('reg_end_at')->nullable()->after('reg_start_at');
            $table->timestamp('vote_start_at')->nullable()->after('reg_end_at');
            $table->timestamp('vote_end_at')->nullable()->after('vote_start_at');
        });
    }
};
