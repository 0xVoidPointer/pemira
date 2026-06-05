<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_periods', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });

        Schema::table('election_periods', function (Blueprint $table) {
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('election_periods', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });

        Schema::table('election_periods', function (Blueprint $table) {
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();
        });
    }
};