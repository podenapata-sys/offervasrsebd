<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('lp_cover_float')->nullable()->after('lp_cover_mobile');
            $table->string('lp_cover_float_mobile')->nullable()->after('lp_cover_float');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['lp_cover_float', 'lp_cover_float_mobile']);
        });
    }
};
