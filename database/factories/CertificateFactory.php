<?php

namespace Database\Factories;

use App\Models\Certificate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'person_id' => null,
            'title' => ['id' => 'SERTIFIKAT KOMPETENSI', 'en' => 'COMPETENCY CERTIFICATE'],
            'category' => 'PPPA',
            'image_path' => 'legacy/contoh-sertifikat.jpeg',
            'sort_order' => 0,
            'is_visible' => true,
        ];
    }
}
