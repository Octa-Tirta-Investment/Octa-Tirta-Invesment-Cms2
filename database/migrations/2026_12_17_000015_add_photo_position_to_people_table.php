<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            // Posisi potong foto di lingkaran Manajemen/Tim Ahli: "center" (tengah)
            // atau "top" (atas, untuk foto tegak supaya kepala tidak terpotong).
            $table->string('photo_position', 20)->default('center')->after('photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn('photo_position');
        });
    }
};
