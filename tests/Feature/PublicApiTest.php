<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Person;
use App\Models\PersonPlacement;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Data JSON untuk website utama (halaman statis di GitHub Pages).
 *
 * Bentuk jawabannya harus sama dengan API lama di api.octatirtainvestment.com
 * supaya halaman statis bisa membaca isi CMS tanpa diubah.
 */
class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengaturan_dikirim_dengan_tipe_aslinya(): void
    {
        Setting::factory()->create(['key' => 'company_name', 'value' => 'PT. OCTA TIRTA INVESTMENT']);
        Setting::factory()->create(['key' => 'audio_enabled', 'value' => true]);
        Setting::factory()->create(['key' => 'teks_umum_telp', 'value' => ['id' => 'Tel:', 'en' => 'Phone:']]);

        $jawaban = $this->getJson('/api/public/settings?lang=id&limit=100&page=1');

        $jawaban->assertOk();
        $data = collect($jawaban->json('data'))->keyBy('key');

        $this->assertSame('PT. OCTA TIRTA INVESTMENT', $data['company_name']['value']);
        $this->assertTrue($data['audio_enabled']['value']);
        $this->assertSame('Tel:', $data['teks_umum_telp']['value']);

        $inggris = collect($this->getJson('/api/public/settings?lang=en')->json('data'))->keyBy('key');
        $this->assertSame('Phone:', $inggris['teks_umum_telp']['value']);
    }

    public function test_halaman_hanya_yang_terbit_dan_teks_mengikuti_bahasa(): void
    {
        Page::factory()->create([
            'key' => 'experts',
            'slug' => 'tim-ahli',
            'title' => ['id' => 'Tim Ahli', 'en' => 'Expert Team'],
            'is_published' => true,
        ]);
        Page::factory()->create(['slug' => 'draf', 'is_published' => false]);

        $indonesia = $this->getJson('/api/public/pages?lang=id')->json('data');
        $this->assertCount(1, $indonesia);
        $this->assertSame('Tim Ahli', $indonesia[0]['title']);

        $inggris = $this->getJson('/api/public/pages?lang=en')->json('data');
        $this->assertSame('Expert Team', $inggris[0]['title']);
    }

    public function test_orang_dan_penempatan_tampil_di_data_publik(): void
    {
        $home = Page::factory()->create(['key' => 'home', 'slug' => 'beranda']);
        PageSection::factory()->create([
            'page_id' => $home->id,
            'type' => 'partners',
            'heading' => ['id' => 'Mitra Kami', 'en' => 'Our Partners'],
        ]);

        $orang = Person::factory()->create([
            'name' => 'Karyawan Baru',
            'education' => ['id' => 'Teknik Lingkungan ITB', 'en' => 'Environmental Engineering ITB'],
        ]);
        PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_EXPERT,
            'position_title' => ['id' => 'Analis Air', 'en' => 'Water Analyst'],
            'is_visible' => true,
        ]);
        $tertutup = Person::factory()->create(['name' => 'Orang Tersembunyi']);
        PersonPlacement::factory()->create([
            'person_id' => $tertutup->id,
            'group' => PersonPlacement::GROUP_EXPERT,
            'is_visible' => false,
        ]);

        $orangApi = $this->getJson('/api/public/people?lang=id')->json('data');
        $this->assertCount(2, $orangApi);
        $this->assertSame('Teknik Lingkungan ITB', $orangApi[0]['education']);

        $penempatan = $this->getJson('/api/public/person_placements?lang=en')->json('data');
        $this->assertCount(1, $penempatan);
        $this->assertSame('Karyawan Baru', $orang->name);
        $this->assertSame('Water Analyst', $penempatan[0]['position_title']);
        $this->assertSame($orang->id, $penempatan[0]['person_id']);

        $bagian = $this->getJson('/api/public/page_sections?lang=id')->json('data');
        $this->assertSame('Mitra Kami', $bagian[0]['heading']);
    }

    public function test_tulisan_draf_tidak_ikut_dikirim(): void
    {
        Post::factory()->create(['status' => Post::STATUS_DRAFT, 'published_at' => null]);
        Post::factory()->create([
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
            'title' => ['id' => 'Judul Terbit', 'en' => 'Published Title'],
        ]);

        $data = $this->getJson('/api/public/posts?lang=id')->json('data');

        $this->assertCount(1, $data);
        $this->assertSame('Judul Terbit', $data[0]['title']);
    }

    public function test_pembagian_halaman_dan_batas_jumlah_data(): void
    {
        foreach (range(1, 5) as $i) {
            Person::factory()->create(['name' => 'Orang '.$i]);
        }

        $pertama = $this->getJson('/api/public/people?limit=2&page=1')->json('data');
        $kedua = $this->getJson('/api/public/people?limit=2&page=2')->json('data');

        $this->assertCount(2, $pertama);
        $this->assertCount(2, $kedua);
        $this->assertNotSame($pertama[0]['id'], $kedua[0]['id']);
    }

    public function test_domain_website_boleh_membaca_dan_tabel_asing_ditolak(): void
    {
        $jawaban = $this->getJson('/api/public/people');

        $jawaban->assertOk();
        $jawaban->assertHeader('Access-Control-Allow-Origin', '*');
        $this->assertStringContainsString('no-store', (string) $jawaban->headers->get('Cache-Control'));
        // Tanpa sesi: pembacaan rutin website tidak boleh menulis ke tabel sessions.
        $jawaban->assertCookieMissing(config('session.cookie'));

        $this->getJson('/api/public/users')->assertNotFound();
        $this->getJson('/api/public/activity_logs')->assertNotFound();
    }
}
