<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Person;
use App\Models\PersonPlacement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPeopleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $home = Page::factory()->create(['key' => 'home', 'slug' => 'beranda']);
        PageSection::factory()->create(['page_id' => $home->id, 'type' => 'certified_people']);

        $management = Page::factory()->create(['key' => 'management', 'slug' => 'manajemen']);
        PageSection::factory()->create([
            'page_id' => $management->id,
            'type' => 'people_list',
            'eyebrow' => ['id' => 'MANAJEMEN', 'en' => 'MANAGEMENT'],
            'heading' => ['id' => 'FOUNDER & CO-FOUNDER', 'en' => 'FOUNDER & CO-FOUNDER'],
            'data' => ['group' => 'management'],
        ]);

        $experts = Page::factory()->create(['key' => 'experts', 'slug' => 'tim-ahli']);
        PageSection::factory()->create([
            'page_id' => $experts->id,
            'type' => 'people_list',
            'eyebrow' => ['id' => 'TIM AHLI', 'en' => 'EXPERT TEAM'],
            'heading' => ['id' => 'Ahli Profesional & Berpengalaman', 'en' => 'Professional & Experienced Experts'],
            'data' => ['group' => 'expert'],
        ]);
    }

    private function orang(
        string $nama,
        string $group,
        int $level,
        int $sort,
        ?array $jabatan = null,
        ?array $pendidikan = null,
    ): PersonPlacement {
        $orang = Person::factory()->create([
            'name' => $nama,
            'education' => $pendidikan,
        ]);

        return PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => $group,
            'position_title' => $jabatan,
            'level' => $level,
            'sort_order' => $sort,
        ]);
    }

    /**
     * Jumlah kartu orang pada tiap baris tingkat (urut dari atas).
     *
     * @return array<int, int>
     */
    private function jumlahKartuPerBaris(string $html): array
    {
        $potongan = explode('<div class="team-level"', $html);
        array_shift($potongan);

        return array_map(
            fn (string $bagian): int => substr_count($bagian, 'class="team-card'),
            $potongan
        );
    }

    public function test_halaman_manajemen_status_200_dan_memakai_judul_dari_database(): void
    {
        $this->orang('Muhammad Khaliq Mantiri', PersonPlacement::GROUP_MANAGEMENT, 1, 1, [
            'id' => 'Founder, Board of Director',
            'en' => 'Founder, Board of Director',
        ]);

        $this->get('/manajemen')
            ->assertOk()
            ->assertSee('MANAJEMEN')
            ->assertSee('FOUNDER & CO-FOUNDER')
            ->assertSee('Muhammad Khaliq Mantiri');

        $this->get('/en/manajemen')
            ->assertOk()
            ->assertSee('MANAGEMENT')
            ->assertSee('FOUNDER & CO-FOUNDER');
    }

    public function test_jabatan_dipecah_jadi_jabatan_dan_badge_seperti_website_lama(): void
    {
        $this->orang('Muhammad Khaliq Mantiri', PersonPlacement::GROUP_MANAGEMENT, 1, 1, [
            'id' => 'Founder, Board of Director',
            'en' => 'Founder, Board of Director',
        ]);
        $this->orang('Indah Sari Pananrangi', PersonPlacement::GROUP_MANAGEMENT, 1, 2, [
            'id' => 'Commissioners',
            'en' => 'Commissioners',
        ]);

        $html = $this->get('/manajemen')->assertOk()->getContent();

        // "Founder, Board of Director" -> teks jabatan "Founder" + badge "Board of Director".
        $this->assertStringContainsString('<p class="text-gray-600 text-sm mt-2">Founder</p>', $html);
        $this->assertStringContainsString('<span class="role-badge">Board of Director</span>', $html);
        // Tanpa koma: seluruhnya jadi badge, tanpa teks jabatan.
        $this->assertStringContainsString('<span class="role-badge">Commissioners</span>', $html);
        $this->assertStringNotContainsString('Founder, Board of Director', $html);
    }

    public function test_bahasa_inggris_memakai_jabatan_dari_kolom_en(): void
    {
        $this->orang('Muhammad Khaliq Mantiri', PersonPlacement::GROUP_MANAGEMENT, 1, 1, [
            'id' => 'Pendiri, Direktur Utama',
            'en' => 'Founder, Managing Director',
        ]);

        $this->get('/en/manajemen')
            ->assertOk()
            ->assertSee('Founder')
            ->assertSee('Managing Director')
            ->assertDontSee('Direktur Utama');
    }

    public function test_satu_baris_per_tingkat_terpusat_dan_berurutan(): void
    {
        $this->orang('Atas Kedua', PersonPlacement::GROUP_MANAGEMENT, 1, 2, ['id' => 'A', 'en' => 'A']);
        $this->orang('Atas Pertama', PersonPlacement::GROUP_MANAGEMENT, 1, 1, ['id' => 'A', 'en' => 'A']);
        $this->orang('Tengah Pertama', PersonPlacement::GROUP_MANAGEMENT, 2, 1, ['id' => 'A', 'en' => 'A']);
        $this->orang('Tengah Kedua', PersonPlacement::GROUP_MANAGEMENT, 2, 2, ['id' => 'A', 'en' => 'A']);
        $this->orang('Bawah', PersonPlacement::GROUP_MANAGEMENT, 3, 1, ['id' => 'A', 'en' => 'A']);

        $html = $this->get('/manajemen')->assertOk()->getContent();

        // Tiga baris tingkat berisi 2, 2, dan 1 kartu.
        $this->assertSame([2, 2, 1], $this->jumlahKartuPerBaris($html));
        // Urut tingkat lalu sort_order.
        $this->assertSeeInOrderHalaman(['Atas Pertama', 'Atas Kedua', 'Tengah Pertama', 'Tengah Kedua', 'Bawah'], $html);
        // Kelas CSS baris tingkat (flex, justify-content:center) ikut dimuat.
        $this->assertStringContainsString('justify-content: center', $this->get('/manajemen')->getContent());
    }

    public function test_jika_semua_orang_setingkat_tampilannya_seperti_website_lama(): void
    {
        $this->orang('Muhammad Khaliq Mantiri', PersonPlacement::GROUP_MANAGEMENT, 1, 1, ['id' => 'Founder, Board of Director', 'en' => 'Founder, Board of Director']);
        $this->orang('Ignatius Nicodemus', PersonPlacement::GROUP_MANAGEMENT, 1, 2, ['id' => 'Co-Founder, Board of Commissioners', 'en' => 'Co-Founder, Board of Commissioners']);
        $this->orang('Putra Darma Purba', PersonPlacement::GROUP_MANAGEMENT, 1, 3, ['id' => 'Co-Founder, Commissioners', 'en' => 'Co-Founder, Commissioners']);
        $this->orang('Indah Sari Pananrangi', PersonPlacement::GROUP_MANAGEMENT, 1, 4, ['id' => 'Commissioners', 'en' => 'Commissioners']);
        $this->orang('Ir. Wisnu Salman', PersonPlacement::GROUP_MANAGEMENT, 1, 5, ['id' => 'Advisor', 'en' => 'Advisor']);

        $html = $this->get('/manajemen')->assertOk()->getContent();

        // Semua setingkat -> hanya satu baris tingkat dengan 5 kartu (kelas lama dipakai).
        $this->assertSame(1, substr_count($html, 'class="team-level"'));
        $this->assertSame(5, substr_count($html, 'class="team-card'));
        $this->assertSame(5, substr_count($html, 'class="team-img-wrapper"'));
        $this->assertStringContainsString('team-page-management', $html);
        // CSS lama: foto 160 px, kartu & badge role.
        $this->assertStringContainsString('width: 160px', $html);
        $this->assertStringContainsString('.role-badge', $html);
    }

    public function test_halaman_tim_ahli_memakai_pendidikan_sebagai_badge(): void
    {
        $this->orang('Jonathan Friedrich Saragi', PersonPlacement::GROUP_EXPERT, 1, 1, null, [
            'id' => 'Teknik Lingkungan ITB',
            'en' => 'Environmental Engineering ITB',
        ]);

        $this->get('/tim-ahli')
            ->assertOk()
            ->assertSee('TIM AHLI')
            ->assertSee('Ahli Profesional & Berpengalaman')
            ->assertSee('Jonathan Friedrich Saragi')
            ->assertSee('<span class="major-badge">Teknik Lingkungan ITB</span>', false);

        $this->get('/en/tim-ahli')
            ->assertOk()
            ->assertSee('EXPERT TEAM')
            ->assertSee('Environmental Engineering ITB');
    }

    public function test_halaman_tim_ahli_memakai_ukuran_foto_lama(): void
    {
        $html = $this->get('/tim-ahli')->assertOk()->getContent();

        $this->assertStringContainsString('team-page-expert', $html);
        $this->assertStringContainsString('width: 140px', $html);
    }

    public function test_orang_tersembunyi_atau_terhapus_tidak_tampil_di_halaman_publik(): void
    {
        $tersembunyi = $this->orang('Orang Tersembunyi', PersonPlacement::GROUP_MANAGEMENT, 1, 1, ['id' => 'A', 'en' => 'A']);
        $tersembunyi->update(['is_visible' => false]);

        $terhapus = $this->orang('Orang Terhapus', PersonPlacement::GROUP_MANAGEMENT, 1, 2, ['id' => 'A', 'en' => 'A']);
        $terhapus->person->delete();

        $this->get('/manajemen')
            ->assertOk()
            ->assertDontSee('Orang Tersembunyi')
            ->assertDontSee('Orang Terhapus');
    }

    public function test_foto_dengan_posisi_atas_memakai_kelas_object_top(): void
    {
        $this->orangDengan('Ignatius Nicodemus', ['photo_position' => 'top']);
        $this->orangDengan('Tanpa Posisi', []);

        $html = $this->get('/manajemen')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'class="object-top"'));
        $this->assertMatchesRegularExpression('/alt="Ignatius Nicodemus"\s+class="object-top"/', $html);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function orangDengan(string $nama, array $atribut): PersonPlacement
    {
        $orang = Person::factory()->create(array_merge(['name' => $nama], $atribut));

        return PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_MANAGEMENT,
            'position_title' => ['id' => 'Anggota', 'en' => 'Member'],
            'level' => 1,
            'sort_order' => 1,
        ]);
    }

    public function test_role_parts_memecah_jabatan_dengan_benar(): void
    {
        $satu = new PersonPlacement(['position_title' => ['id' => 'Founder, Board of Director', 'en' => 'Founder, Board of Director']]);
        $dua = new PersonPlacement(['position_title' => ['id' => 'Commissioners', 'en' => 'Commissioners']]);
        $tiga = new PersonPlacement(['position_title' => null]);

        $this->assertSame(['role' => 'Founder', 'badge' => 'Board of Director'], $satu->roleParts());
        $this->assertSame(['role' => null, 'badge' => 'Commissioners'], $dua->roleParts());
        $this->assertSame(['role' => null, 'badge' => null], $tiga->roleParts());
    }

    /**
     * @param  array<int, string>  $teks
     */
    private function assertSeeInOrderHalaman(array $teks, string $html): void
    {
        $posisi = -1;

        foreach ($teks as $t) {
            $ditemukan = strpos($html, e($t), $posisi + 1);
            $this->assertNotFalse($ditemukan, "Teks [{$t}] tidak ditemukan sesuai urutan.");
            $posisi = $ditemukan;
        }
    }
}
