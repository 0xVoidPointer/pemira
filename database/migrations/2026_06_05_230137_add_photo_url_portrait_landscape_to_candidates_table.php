<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->text('photo_url_portrait')->nullable()->after('photo_url');
            $table->text('photo_url_landscape')->nullable()->after('photo_url_portrait');
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn(['photo_url_portrait', 'photo_url_landscape']);
        });
    }
};