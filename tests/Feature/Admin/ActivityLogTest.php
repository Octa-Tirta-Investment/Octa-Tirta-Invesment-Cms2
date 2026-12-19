<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use App\Models\Page;
use App\Models\Person;
use App\Models\PersonPlacement;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanpa_admin_login_perubahan_tidak_dicatat(): void
    {
        Post::factory()->create();

        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_perubahan_konten_dicatat_lengkap_dari_dibuat_sampai_dihapus_permanen(): void
    {
        $admin = User::factory()->superAdmin()->create(['name' => 'Admin Log']);
        $this->actingAs($admin);

        $post = Post::factory()->create([
            'title' => ['id' => 'Judul Awal', 'en' => 'Initial Title'],
            'status' => Post::STATUS_DRAFT,
        ]);

        $log = ActivityLog::query()->latest('id')->firstOrFail();
        $this->assertSame('created', $log->action);
        $this->assertSame(Post::class, $log->subject_type);
        $this->assertSame($post->id, $log->subject_id);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('Judul Awal', $log->changes['new']['title']['id']);

        $post->update(['title' => ['id' => 'Judul Baru', 'en' => 'New Title']]);

        $log = ActivityLog::query()->latest('id')->firstOrFail();
        $this->assertSame('updated', $log->action);
        $this->assertSame('Judul Awal', $log->changes['old']['title']['id']);
        $this->assertSame('Judul Baru', $log->changes['new']['title']['id']);
        $this->assertArrayNotHasKey('slug', $log->changes['new'] ?? []);

        $post->delete();
        $log = ActivityLog::query()->latest('id')->firstOrFail();
        $this->assertSame('deleted', $log->action);

        $post->restore();
        $log = ActivityLog::query()->latest('id')->firstOrFail();
        $this->assertSame('restored', $log->action);

        $post->forceDelete();
        $log = ActivityLog::query()->latest('id')->firstOrFail();
        $this->assertSame('force_deleted', $log->action);
        $this->assertSame(Post::class, $log->subject_type);
    }

    public function test_password_dan_token_tidak_pernah_tersimpan_di_log(): void
    {
        $admin = User::factory()->superAdmin()->create(['name' => 'Admin Rahasia']);
        $this->actingAs($admin);

        $editor = User::factory()->create([
            'name' => 'Editor Baru',
            'password' => 'RahasiaSekali#2026',
        ]);

        $logBuat = ActivityLog::query()->where('subject_id', $editor->id)->latest('id')->firstOrFail();
        $jsonBuat = json_encode($logBuat->changes);

        $this->assertStringNotContainsString('password', $jsonBuat);
        $this->assertStringNotContainsString('RahasiaSekali#2026', $jsonBuat);
        $this->assertStringNotContainsString($editor->password, $jsonBuat);
        $this->assertStringNotContainsString('remember_token', $jsonBuat);

        $editor->update(['password' => 'PasswordGanti#2026']);

        $logGanti = ActivityLog::query()->where('subject_id', $editor->id)->latest('id')->firstOrFail();
        $jsonGanti = json_encode($logGanti->changes);

        $this->assertSame('Kata sandi diubah', $logGanti->changes['new']['keterangan'] ?? null);
        $this->assertStringNotContainsString('PasswordGanti#2026', $jsonGanti);
        $this->assertStringNotContainsString(Hash::make('x'), $jsonGanti);
        $this->assertStringNotContainsString('password', $jsonGanti);
    }

    public function test_log_aktivitas_hanya_bisa_dibaca_super_admin(): void
    {
        $admin = User::factory()->superAdmin()->create(['name' => 'Super Admin Log']);
        $editor = User::factory()->create(['name' => 'Editor Log']);

        $this->actingAs($admin);
        Setting::set('footer_tagline', ['id' => 'Awal', 'en' => 'Initial'], 'umum');
        Setting::set('company_name', ['id' => 'PT. OCTA LOG', 'en' => 'OCTA LOG'], 'umum');
        Setting::set('company_name', ['id' => 'PT. OCTA LOG BARU', 'en' => 'OCTA NEW LOG'], 'umum');

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs($admin)
            ->get('/admin/log')
            ->assertOk()
            ->assertSee('Log Aktivitas')
            ->assertSee('Super Admin Log')
            ->assertSee('Diubah')
            ->assertSee('Pengaturan');

        $this->actingAs($editor)->get('/admin/log')->assertForbidden();

        $log = ActivityLog::query()->latest('id')->firstOrFail();

        Livewire::actingAs($admin);
        Livewire::test(ListActivityLogs::class)
            ->filterTable('action', 'updated')
            ->assertCanSeeTableRecords([$log]);
    }

    public function test_nama_data_dan_ringkasan_perubahan_tampil_benar_walau_data_dihapus(): void
    {
        $admin = User::factory()->superAdmin()->create(['name' => 'Admin Log']);
        $this->actingAs($admin);

        $page = Page::factory()->create([
            'title' => ['id' => 'Halaman Log', 'en' => 'Log Page'],
            'is_published' => true,
        ]);

        $log = ActivityLog::query()->latest('id')->firstOrFail();

        // Kolom JSON `changes` harus terbaca (bukan properti internal Eloquent).
        $this->assertSame('Halaman Log', $log->subjectTitle());
        $this->assertStringContainsString('Judul: Halaman Log', $log->changesSummary());
        $this->assertStringContainsString('Terbit: Ya', $log->changesSummary());

        // Setelah data dihapus permanen, judul tetap diambil dari snapshot log.
        $page->forceDelete();
        $log->refresh();

        $this->assertSame('Halaman Log', $log->subjectTitle());
        $this->assertNotSame('#'.$log->subject_id, $log->subjectTitle());
        $this->assertNotSame('-', $log->changesSummary());
    }

    public function test_nama_modul_dan_judul_penempatan_orang_mengikuti_menu_admin(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        $orang = Person::factory()->create(['name' => 'Budi Santoso']);

        $penempatan = PersonPlacement::factory()->create([
            'person_id' => $orang->id,
            'group' => PersonPlacement::GROUP_CERTIFIED,
            'position_title' => ['id' => 'Ahli Lingkungan', 'en' => 'Environmental Expert'],
        ]);

        $log = ActivityLog::query()
            ->where('subject_type', PersonPlacement::class)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('Bersertifikat', $log->moduleLabel());
        $this->assertSame('Budi Santoso', $log->subjectTitle());
        $this->assertNotSame('-', $log->changesSummary());
    }
}
