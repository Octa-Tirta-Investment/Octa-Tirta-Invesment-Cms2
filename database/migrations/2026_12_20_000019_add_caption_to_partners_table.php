<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keterangan singkat di samping logo mitra (dwibahasa).
 *
 * Di website lama, kartu mitra BAIS menampilkan tulisan "Badan / Intelijen / Strategis"
 * di samping logonya. Teks itu dulu ditulis langsung di index.html; sekarang disimpan
 * di kolom ini supaya bisa diubah dari admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->json('caption')->nullable()->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn('caption');
        });
    }
};
