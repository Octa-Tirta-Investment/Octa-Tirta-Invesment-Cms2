<?php

namespace App\Filament\Resources\Placements\Pages\Concerns;

use App\Filament\Resources\Placements\Schemas\PlacementForm;
use App\Models\PersonPlacement;

/**
 * Nama & foto orang bisa diubah langsung dari form penempatan (Manajemen,
 * Tim Ahli, Bersertifikat). Kolom itu bukan kolom person_placements, jadi
 * diambil dulu dari data form lalu disimpan ke tabel people setelah simpan.
 */
trait SyncsPersonFromPlacementForm
{
    protected ?string $personNameFromForm = null;

    protected ?string $personPhotoFromForm = null;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function tangkapDataOrang(array $data): array
    {
        $this->personNameFromForm = isset($data['person_name']) ? (string) $data['person_name'] : null;

        $foto = $data['person_photo'] ?? null;
        $this->personPhotoFromForm = is_string($foto) && filled($foto) ? $foto : null;

        unset($data['person_name'], $data['person_photo']);

        return $data;
    }

    protected function simpanOrang(): void
    {
        $record = $this->getRecord();

        if ($record instanceof PersonPlacement) {
            PlacementForm::syncPerson($record, $this->personNameFromForm, $this->personPhotoFromForm);
        }
    }
}
