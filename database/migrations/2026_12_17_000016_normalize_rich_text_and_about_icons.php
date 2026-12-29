<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tahap 6B: menyiapkan data bagian halaman supaya bisa diedit di admin.
 *
 * 1. Kolom `body` blok rich_text dulu kadang berupa satu objek {"id","en"}
 *    (halaman Tentang Kami) dan kadang daftar paragraf (Beranda). Diseragamkan
 *    jadi daftar paragraf: [{"id","en"}].
 * 2. Lima kartu Tentang Kami diberi ikon (people, check, shield, lightbulb, globe)
 *    seperti website lama — dulu ikonnya tertulis di HTML.
 */
return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL menolak string biasa yang di-bind ke kolom json; cast eksplisit.
        $updateJson = static function (string $table, int $id, string $column, string $json): void {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::update("update \"{$table}\" set \"{$column}\" = cast(? as json) where \"id\" = ?", [$json, $id]);

                return;
            }

            DB::table($table)->where('id', $id)->update([$column => $json]);
        };

        $sections = DB::table('page_sections')->where('type', 'rich_text')->orderBy('id')->get();

        foreach ($sections as $row) {
            $body = json_decode((string) $row->body, true);

            if (! is_array($body) || array_is_list($body) || $body === []) {
                continue;
            }

            if (array_key_exists('id', $body) || array_key_exists('en', $body)) {
                $updateJson('page_sections', (int) $row->id, 'body', json_encode([$body], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        }

        $aboutId = DB::table('pages')->where('key', 'about')->value('id');

        if ($aboutId) {
            $ikon = ['people', 'check', 'shield', 'lightbulb', 'globe'];

            $kartu = DB::table('page_sections')
                ->where('page_id', $aboutId)
                ->where('type', 'rich_text')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();

            foreach ($kartu as $i => $row) {
                // Bagian pertama = hero (tanpa ikon), sisanya kartu berurutan.
                if ($i === 0 || ! isset($ikon[$i - 1])) {
                    continue;
                }

                $data = json_decode((string) $row->data, true);
                $data = is_array($data) ? $data : [];

                if (isset($data['icon'])) {
                    continue;
                }

                $data['icon'] = $ikon[$i - 1];

                $updateJson('page_sections', (int) $row->id, 'data', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        }
    }

    public function down(): void
    {
        // Data lama tetap valid (pembaca menerima daftar maupun objek), tidak perlu dikembalikan.
    }
};
