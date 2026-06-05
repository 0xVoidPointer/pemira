<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop check constraints first (MySQL syntax) - silently ignore if they don't exist
        try {
            DB::statement('ALTER TABLE election_periods DROP CHECK chk_periods_reg_window');
        } catch (Exception $e) {
            // Constraint doesn't exist, continue
        }

        try {
            DB::statement('ALTER TABLE election_periods DROP CHECK chk_periods_vote_window');
        } catch (Exception $e) {
            // Constraint doesn't exist, continue
        }

        try {
            DB::statement('ALTER TABLE election_periods DROP CHECK chk_periods_reg_before_vote');
        } catch (Exception $e) {
            // Constraint doesn't exist, continue
        }

        Schema::table('election_periods', function (Blueprint $table) {
            if (Schema::hasColumn('election_periods', 'reg_start_at')) {
                $table->dropColumn('reg_start_at');
            }
            if (Schema::hasColumn('election_periods', 'reg_end_at')) {
                $table->dropColumn('reg_end_at');
            }
            if (Schema::hasColumn('election_periods', 'vote_start_at')) {
                $table->dropColumn('vote_start_at');
            }
            if (Schema::hasColumn('election_periods', 'vote_end_at')) {
                $table->dropColumn('vote_end_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('election_periods', function (Blueprint $table) {
            if (! Schema::hasColumn('election_periods', 'reg_start_at')) {
                $table->timestamp('reg_start_at')->nullable();
            }
            if (! Schema::hasColumn('election_periods', 'reg_end_at')) {
                $table->timestamp('reg_end_at')->nullable();
            }
            if (! Schema::hasColumn('election_periods', 'vote_start_at')) {
                $table->timestamp('vote_start_at')->nullable();
            }
            if (! Schema::hasColumn('election_periods', 'vote_end_at')) {
                $table->timestamp('vote_end_at')->nullable();
            }
        });

        // Recreate check constraints - silently ignore if they fail due to existing data
        try {
            DB::statement('ALTER TABLE election_periods ADD CONSTRAINT chk_periods_reg_window CHECK (reg_end_at > reg_start_at)');
        } catch (Exception $e) {
            // Cannot add constraint due to existing data, continue
        }

        try {
            DB::statement('ALTER TABLE election_periods ADD CONSTRAINT chk_periods_vote_window CHECK (vote_end_at > vote_start_at)');
        } catch (Exception $e) {
            // Cannot add constraint due to existing data, continue
        }

        try {
            DB::statement('ALTER TABLE election_periods ADD CONSTRAINT chk_periods_reg_before_vote CHECK (vote_start_at >= reg_end_at)');
        } catch (Exception $e) {
            // Cannot add constraint due to existing data, continue
        }
    }
};
