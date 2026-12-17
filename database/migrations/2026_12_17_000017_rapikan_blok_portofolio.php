<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tahap 6C: rapikan blok proyek lama SWRO agar sama dengan urutan halaman
 * portofolio.html (tabel perbandingan di akhir setelah gambar WWTP) dan
 * seragamkan isi sel tabel perbandingan menjadi dwibahasa {"id","en"}.
 */
return new class extends Migration
{
    public function up(): void
    {
        $bilingual = function ($value): array {
            if (is_array($value)) {
                return [
                    'id' => (string) ($value['id'] ?? $value['en'] ?? ''),
                    'en' => (string) ($value['en'] ?? $value['id'] ?? ''),
                ];
            }

            return ['id' => (string) $value, 'en' => (string) $value];
        };

        foreach (DB::table('portfolios')->get() as $portfolio) {
            $blocks = json_decode((string) $portfolio->blocks, true);

            if (! is_array($blocks) || $blocks === []) {
                continue;
            }

            foreach ($blocks as $bi => $block) {
                if (($block['type'] ?? null) !== 'comparison_table') {
                    continue;
                }

                $groups = $block['groups'] ?? [];

                foreach ($groups as $gi => $group) {
                    $rows = $group['rows'] ?? [];

                    foreach ($rows as $ri => $row) {
                        $row['label'] = $bilingual($row['label'] ?? '');
                        $row['values'] = array_map($bilingual, $row['values'] ?? []);
                        $rows[$ri] = $row;
                    }

                    $group['rows'] = $rows;
                    $groups[$gi] = $group;
                }

                $block['groups'] = $groups;
                $blocks[$bi] = $block;
            }

            $biasa = array_values(array_filter($blocks, fn ($b) => ($b['type'] ?? null) !== 'comparison_table'));
            $tabel = array_values(array_filter($blocks, fn ($b) => ($b['type'] ?? null) === 'comparison_table'));
            $blocks = array_merge($biasa, $tabel);

            DB::table('portfolios')->where('id', $portfolio->id)->update([
                'blocks' => json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        }
    }

    public function down(): void
    {
        // Tidak dibalik: data tetap format baru.
    }
};
