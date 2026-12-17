<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Mencatat perubahan model oleh admin yang sedang login ke tabel activity_logs.
 * Kolom rahasia (password, token, waktu login) tidak pernah ikut disimpan.
 */
trait LogsActivity
{
    protected static function bootLogsActivity(): void
    {
        static::created(function (Model $model): void {
            static::simpanLog($model, 'created', [], static::saringData($model->attributesToArray()));
        });

        static::updated(function (Model $model): void {
            $berubah = $model->getChanges();
            unset($berubah['updated_at']);

            $kunci = array_values(array_filter(
                array_keys($berubah),
                fn (string $kunci): bool => ! static::kunciRahasia($kunci),
            ));

            if ($kunci === []) {
                // Perubahan hanya pada kolom rahasia (mis. password): catat tanpa isi rahasia.
                if (array_key_exists('password', $berubah)) {
                    static::simpanLog($model, 'updated', [], ['keterangan' => 'Kata sandi diubah']);
                }

                return;
            }

            $lama = Arr::only($model->getOriginal(), $kunci);
            $baru = Arr::only($model->attributesToArray(), $kunci);

            static::simpanLog($model, 'updated', static::saringData($lama), static::saringData($baru));
        });

        static::deleted(function (Model $model): void {
            if (method_exists($model, 'isForceDeleting') && $model->isForceDeleting()) {
                return;
            }

            static::simpanLog($model, 'deleted', static::saringData($model->getOriginal()), []);
        });

        // registerModelEvent dipakai supaya model tanpa SoftDeletes (mis. Setting) tetap aman.
        static::registerModelEvent('forceDeleted', function (Model $model): void {
            static::simpanLog($model, 'force_deleted', static::saringData($model->getOriginal()), []);
        });

        static::registerModelEvent('restored', function (Model $model): void {
            static::simpanLog($model, 'restored', [], static::saringData($model->attributesToArray()));
        });
    }

    /**
     * @param  array<string, mixed>  $lama
     * @param  array<string, mixed>  $baru
     */
    protected static function simpanLog(Model $model, string $action, array $lama, array $baru): void
    {
        if (! auth()->check() || $model instanceof ActivityLog) {
            return;
        }

        $changes = array_filter([
            'old' => $lama !== [] ? $lama : null,
            'new' => $baru !== [] ? $baru : null,
        ], fn (mixed $nilai): bool => $nilai !== null);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $model::class,
            'subject_id' => $model->getKey(),
            'changes' => $changes,
        ]);
    }

    /**
     * Buang kolom rahasia dan metadata waktu.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected static function saringData(array $data): array
    {
        $hasil = [];

        foreach ($data as $kunci => $nilai) {
            if (static::kunciRahasia((string) $kunci)) {
                continue;
            }

            $hasil[$kunci] = static::bersihkanNilai($nilai);
        }

        return $hasil;
    }

    protected static function kunciRahasia(string $kunci): bool
    {
        $kunci = strtolower($kunci);

        return in_array($kunci, [
            'password',
            'remember_token',
            'last_login_at',
            'created_at',
            'updated_at',
            'deleted_at',
            'email_verified_at',
        ], true)
            || str_contains($kunci, 'password')
            || str_contains($kunci, 'token');
    }

    protected static function bersihkanNilai(mixed $nilai): mixed
    {
        if (! is_array($nilai)) {
            return $nilai;
        }

        $hasil = [];

        foreach ($nilai as $kunci => $isi) {
            if (is_string($kunci) && static::kunciRahasia($kunci)) {
                continue;
            }

            $hasil[$kunci] = static::bersihkanNilai($isi);
        }

        return $hasil;
    }
}
