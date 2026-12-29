<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Tombol "Simpan dan Lihat Website" di halaman Ubah.
 *
 * Perubahan disimpan dulu (validasi tetap berjalan), lalu browser dibawa ke
 * halaman publik yang menampilkan data tersebut. Dipakai hanya oleh halaman
 * yang punya alamat publik jelas.
 */
trait HasSaveAndViewWebsite
{
    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            Action::make('saveAndViewWebsite')
                ->label('Simpan dan Lihat Website')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->action(fn () => $this->saveAndViewWebsite()),
            $this->getCancelFormAction(),
        ];
    }

    public function saveAndViewWebsite(): void
    {
        $this->save(shouldRedirect: false);

        $url = $this->publicWebsiteUrl();

        if (filled($url)) {
            $this->redirect($url);
        }
    }

    /**
     * Alamat publik data ini; null bila datanya belum bisa dilihat publik
     * (mis. masih draf), sehingga tombol hanya menyimpan tanpa pindah halaman.
     */
    abstract protected function publicWebsiteUrl(): ?string;
}
