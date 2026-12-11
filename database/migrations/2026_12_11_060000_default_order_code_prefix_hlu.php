<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Awalan kode pesanan mengikuti desain Figma: HLU (sebelumnya HC). Awalan yang sudah diubah admin tidak disentuh. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->string('order_code_prefix', 3)->default('HLU')->change();
        });

        DB::table('store_settings')->where('order_code_prefix', 'HC')->update(['order_code_prefix' => 'HLU']);
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->string('order_code_prefix', 3)->default('HC')->change();
        });

        DB::table('store_settings')->where('order_code_prefix', 'HLU')->update(['order_code_prefix' => 'HC']);
    }
};
