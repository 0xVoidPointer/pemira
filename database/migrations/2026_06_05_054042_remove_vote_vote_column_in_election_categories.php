<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('election_categories', function (Blueprint $table) {
            if (Schema::hasColumn('election_categories', 'vote_start_at')) {
                $table->dropColumn('vote_start_at');
            }
            if (Schema::hasColumn('election_categories', 'vote_end_at')) {
                $table->dropColumn('vote_end_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('election_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('election_periods', 'vote_start_at')) {
                $table->timestamp('vote_start_at')->nullable();
            }
            if (! Schema::hasColumn('election_periods', 'vote_end_at')) {
                $table->timestamp('vote_end_at')->nullable();
            }
        });
    }
};
