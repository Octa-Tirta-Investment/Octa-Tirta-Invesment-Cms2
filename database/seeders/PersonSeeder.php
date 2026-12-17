<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\Person;
use App\Models\PersonPlacement;
use App\Support\LegacyMedia;
use Database\Seeders\Concerns\ReadsDataFiles;
use Illuminate\Database\Seeder;
use RuntimeException;

class PersonSeeder extends Seeder
{
    use ReadsDataFiles;

    public function run(): void
    {
        /** @var array<string, Person> $orang */
        $orang = [];

        foreach ($this->readData('people.json') as $item) {
            $fotoTarget = $item['media'] ? LegacyMedia::targetName($item['media']) : null;

            // Cocok nama, atau cocok file foto (kalau nama sudah diubah admin).
            $ada = Person::withTrashed()
                ->where('name', $item['name'])
                ->when($fotoTarget, fn ($q) => $q->orWhere('photo_path', $fotoTarget))
                ->first();

            if ($ada) {
                $orang[$item['name']] = $ada;

                continue;
            }

            $orang[$item['name']] = Person::firstOrCreate(
                ['name' => $item['name']],
                [
                    'photo_path' => $item['media'] ? LegacyMedia::copy($item['media']) : null,
                    'photo_position' => $item['photo_position'] ?? 'center',
                    'education' => $item['education'],
                    'bio' => $item['bio'],
                ],
            );
        }

        foreach ($this->readData('person_placements.json') as $item) {
            $person = $orang[$item['person']] ?? Person::withTrashed()->where('name', $item['person'])->first();

            if (! $person) {
                throw new RuntimeException("Orang tidak ditemukan untuk penempatan: {$item['person']}");
            }

            if (PersonPlacement::where('person_id', $person->id)->where('group', $item['group'])->exists()) {
                continue;
            }

            PersonPlacement::firstOrCreate(
                ['person_id' => $person->id, 'group' => $item['group']],
                [
                    'position_title' => $item['position_title'],
                    'level' => $item['level'],
                    'sort_order' => $item['sort_order'],
                    'photo_override_path' => $item['photo_override'] ? LegacyMedia::copy($item['photo_override']) : null,
                    'is_visible' => $item['is_visible'],
                ],
            );
        }

        foreach ($this->readData('certificates.json') as $item) {
            $personId = $item['person'] ? ($orang[$item['person']]->id ?? null) : null;
            $target = LegacyMedia::targetName($item['media']);

            if (Certificate::withTrashed()->where('category', $item['category'])->where('image_path', $target)->exists()) {
                continue;
            }

            Certificate::firstOrCreate(
                ['category' => $item['category'], 'image_path' => LegacyMedia::copy($item['media'])],
                [
                    'person_id' => $personId,
                    'title' => $item['title'],
                    'sort_order' => $item['sort_order'],
                    'is_visible' => $item['is_visible'],
                ],
            );
        }
    }
}
