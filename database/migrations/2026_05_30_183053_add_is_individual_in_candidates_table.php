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
        Schema::table('candidates', function (Blueprint $table) {
            $table->boolean('is_individual')->default(false)->after('is_empty_box');
        });

        DB::table('candidates')
            ->whereIn('id', function ($query) {
                $query->select('candidate_id')
                    ->from('candidate_members')
                    ->where('role', 'INDIVIDUAL');
            })
            ->update(['is_individual' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn('is_individual');
        });
    }
};
