<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\LegacyMedia;
use App\Support\Teks;
use Database\Seeders\Concerns\ReadsDataFiles;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    use ReadsDataFiles;

    public function run(): void
    {
        foreach ($this->readData('settings.json') as $item) {
            if (Setting::where('key', $item['key'])->exists()) {
                continue;
            }

            $value = $item['value'];

            if (LegacyMedia::isMedia($value)) {
                $value = LegacyMedia::copy($value);
            }

            Setting::firstOrCreate(
                ['key' => $item['key']],
                ['group' => $item['group'], 'value' => $value],
            );
        }

        // Label antarmuka website (Tahap 6B) — dapat diubah di menu Teks Website.
        foreach (Teks::DEFAULTS as $key => $nilai) {
            Setting::firstOrCreate(
                ['key' => Teks::settingKey($key)],
                ['group' => 'teks', 'value' => $nilai],
            );
        }
    }
}
