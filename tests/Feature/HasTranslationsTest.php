<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasTranslationsTest extends TestCase
{
    use RefreshDatabase;

    private function service(array $title): Service
    {
        return Service::factory()->create(['title' => $title]);
    }

    public function test_locale_id_memakai_teks_indonesia(): void
    {
        $service = $this->service(['id' => 'Layanan Air', 'en' => 'Water Service']);

        app()->setLocale('id');

        $this->assertSame('Layanan Air', $service->t('title'));
    }

    public function test_locale_en_memakai_teks_inggris(): void
    {
        $service = $this->service(['id' => 'Layanan Air', 'en' => 'Water Service']);

        app()->setLocale('en');

        $this->assertSame('Water Service', $service->t('title'));
    }

    public function test_en_kosong_jatuh_ke_id(): void
    {
        $service = $this->service(['id' => 'Layanan Air', 'en' => '']);

        app()->setLocale('en');

        $this->assertSame('Layanan Air', $service->t('title'));
    }

    public function test_en_tidak_ada_jatuh_ke_id(): void
    {
        $service = $this->service(['id' => 'Layanan Air']);

        app()->setLocale('en');

        $this->assertSame('Layanan Air', $service->t('title'));
    }

    public function test_locale_lain_jatuh_ke_id(): void
    {
        $service = $this->service(['id' => 'Layanan Air', 'en' => 'Water Service']);

        app()->setLocale('fr');

        $this->assertSame('Layanan Air', $service->t('title'));
    }

    public function test_kolom_null_menghasilkan_null(): void
    {
        $service = $this->service(['id' => 'Layanan Air', 'en' => 'Water Service']);

        $this->assertNull($service->t('body'));
    }

    public function test_setting_bisa_dibaca_dwibahasa(): void
    {
        Setting::create(['group' => 'umum', 'key' => 'footer_tagline', 'value' => ['id' => 'Teks ID', 'en' => 'Text EN']]);

        app()->setLocale('id');
        $this->assertSame('Teks ID', Setting::text('footer_tagline'));

        app()->setLocale('en');
        $this->assertSame('Text EN', Setting::text('footer_tagline'));
    }
}
