<?php

namespace App\Filament\Auth\Pages;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    protected static string $layout = 'filament.auth.layout';

    protected string $view = 'filament.auth.login';

    public function getHeading(): string|Htmlable|null
    {
        return 'Selamat Datang Kembali';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Masuk untuk mengelola konten website PT. Octa Tirta Investment.';
    }

    /**
     * Setelah login berhasil, tandai sesi agar dasbor menampilkan animasi sambutan.
     */
    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();

        if ($response) {
            session()->flash('octa_welcome', true);
        }

        return $response;
    }

    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()
            ->placeholder('nama@perusahaan.com')
            ->prefixIcon(Heroicon::OutlinedEnvelope);
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()
            ->placeholder('Masukkan kata sandi')
            ->prefixIcon(Heroicon::OutlinedLockClosed);
    }
}
