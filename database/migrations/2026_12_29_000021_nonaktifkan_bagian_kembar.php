<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menonaktifkan bagian kembar jenis blok tunggal (mis. dua Hero di Beranda).
 *
 * Data kembar TIDAK dihapus: hanya `is_visible` diubah menjadi false, sehingga
 * masih bisa dilihat/dipulihkan admin lewat filter "Sampah"/tabel bagian.
 * Bagian pertama (urutan paling atas) tetap tampil seperti sebelumnya.
 */
return new class extends Migration
{
    /**
     * Sama dengan PageSection::SINGLETON_BY_PAGE; ditulis ulang di sini supaya
     * migrasi tidak bergantung pada perubahan model di masa depan.
     *
     * @var array<string, array<int, string>>
     */
    private array $tunggal = [
        'home' => ['hero', 'rich_text', 'certified_people', 'partners'],
        'management' => ['people_list'],
        'experts' => ['people_list'],
        'portfolio' => ['portfolio_list'],
        'services' => ['service_list'],
        'blog' => ['post_list', 'founder_cards'],
        'contact' => ['contact_cards'],
    ];

    public function up(): void
    {
        foreach ($this->tunggal as $key => $tipeTunggal) {
            $pageId = DB::table('pages')->where('key', $key)->whereNull('deleted_at')->value('id');

            if (! $pageId) {
                continue;
            }

            foreach ($tipeTunggal as $tipe) {
                $ids = DB::table('page_sections')
                    ->where('page_id', $pageId)
                    ->where('type', $tipe)
                    ->whereNull('deleted_at')
                    ->where('is_visible', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->pluck('id');

                $kembar = $ids->slice(1)->values();

                if ($kembar->isEmpty()) {
                    continue;
                }

                DB::table('page_sections')
                    ->whereIn('id', $kembar->all())
                    ->update([
                        'is_visible' => false,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Sengaja tidak dikembalikan: menampilkan lagi blok kembar akan
        // membuat website kembali menampilkan data yang salah.
    }
};
