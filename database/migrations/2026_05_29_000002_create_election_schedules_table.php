<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('election_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('periode_id')
                ->unique()           // One-to-One: satu periode = satu jadwal
                ->constrained('election_periods')
                ->cascadeOnDelete();

            // Tahap 1: Pendaftaran
            $table->timestamp('registration_start_at')->nullable();
            $table->timestamp('registration_end_at')->nullable();

            // Tahap 2: Verifikasi
            $table->timestamp('verification_start_at')->nullable();
            $table->timestamp('verification_end_at')->nullable();

            // Tahap 3: Kampanye
            $table->timestamp('campaign_start_at')->nullable();
            $table->timestamp('campaign_end_at')->nullable();

            // Tahap 4: Pemungutan Suara
            $table->timestamp('voting_start_at')->nullable();
            $table->timestamp('voting_end_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_schedules');
    }
};
