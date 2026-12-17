<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

trait ReadsDataFiles
{
    /**
     * Baca file data seeder di database/seeders/data.
     *
     * @return array<int|string, mixed>
     */
    protected function readData(string $file): array
    {
        $path = database_path('seeders/data/'.$file);

        if (! is_file($path)) {
            throw new RuntimeException("File data seeder tidak ada: {$path}");
        }

        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($data)) {
            throw new RuntimeException("Isi file data seeder tidak valid: {$path}");
        }

        return $data;
    }
}
