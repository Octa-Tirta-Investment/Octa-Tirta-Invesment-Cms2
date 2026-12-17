<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tahap 7B (GEN-2): semua modul konten, menu, dan pengguna punya Sampah.
     */
    public function up(): void
    {
        foreach (['categories', 'person_placements', 'portfolio_images', 'menu_items', 'users'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->softDeletes();
            });
        }
    }

    public function down(): void
    {
        foreach (['categories', 'person_placements', 'portfolio_images', 'menu_items', 'users'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropSoftDeletes();
            });
        }
    }
};
