<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->json('highlights')->nullable();             // keunggulan (FR-02)
            $table->string('about_photo_path')->nullable();     // foto "Tentang kami" (FR-02)
            $table->string('shipping_couriers')->nullable();    // ekspedisi (FR-08)
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn(['highlights', 'about_photo_path', 'shipping_couriers']);
        });
    }
};
