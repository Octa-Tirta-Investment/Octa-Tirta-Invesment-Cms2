<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Schemas\UmumKontakForm;
use App\Models\Setting;
use App\Support\Contacts;
use App\Support\Urls;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class UmumKontak extends Page
{
    use HasUnsavedDataChangesAlert;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    protected static ?string $slug = 'pengaturan-umum';

    protected static ?string $title = 'Umum & Kontak';

    protected static ?string $navigationLabel = 'Umum & Kontak';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Setting::class) ?? false;
    }

    public function getSubheading(): ?string
    {
        return 'Nama perusahaan, kontak, alamat, dan media sosial yang tampil di seluruh website.';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill($this->dataHalaman());
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return UmumKontakForm::configure($schema);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getFormContentComponent(),
        ]);
    }

    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([$this->getSaveFormAction(), $this->getSaveAndViewFormAction()])
                    ->alignment('end')
                    ->key('form-actions'),
            ]);
    }

    protected function getSaveFormAction(): Action
    {
        return Action::make('save')
            ->label('Simpan')
            ->submit('save')
            ->keyBindings(['mod+s']);
    }

    protected function getSaveAndViewFormAction(): Action
    {
        return Action::make('saveAndView')
            ->label('Simpan dan Lihat Website')
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->submit('saveAndView');
    }

    /**
     * Simpan pengaturan lalu buka halaman publik yang terpengaruh.
     */
    public function saveAndView(): void
    {
        $this->save();

        $this->redirect(Urls::withLocale('/'));
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        // Nomor WhatsApp selalu disimpan ternormalisasi (62...), kosong bila tidak diisi.
        $data['whatsapp_number'] = Contacts::normalizeWhatsApp($data['whatsapp_number'] ?? null) ?? '';

        // File yang dikosongkan pada form berarti "pakai yang sekarang".
        foreach (['logo_path', 'favicon_path', 'audio_path'] as $berkas) {
            if (blank($data[$berkas] ?? null)) {
                $data[$berkas] = Setting::get($berkas);
            }
        }

        Setting::set('company_name', $data['company_name'] ?? [], 'umum');
        Setting::set('header_tagline', $data['header_tagline'] ?? [], 'umum');
        Setting::set('footer_tagline', $data['footer_tagline'] ?? [], 'umum');
        Setting::set('logo_path', $data['logo_path'], 'umum');
        Setting::set('favicon_path', $data['favicon_path'], 'umum');
        Setting::set('copyright_text', $data['copyright_text'] ?? [], 'umum');

        Setting::set('address', $data['address'] ?? [], 'kontak');
        Setting::set('email', trim((string) ($data['email'] ?? '')), 'kontak');
        Setting::set('phone_display', trim((string) ($data['phone_display'] ?? '')), 'kontak');
        Setting::set('whatsapp_number', $data['whatsapp_number'], 'kontak');
        Setting::set('youtube_url', Contacts::youtubeUrl($data['youtube_url'] ?? null) ?? '', 'kontak');

        foreach (['instagram_url', 'facebook_url', 'linkedin_url', 'tiktok_url'] as $sosial) {
            Setting::set($sosial, Contacts::validHttpUrl($data[$sosial] ?? null) ?? '', 'kontak');
        }

        foreach (['maps_url' => Contacts::googleMapsUrl(...), 'maps_embed_url' => Contacts::googleMapsEmbedUrl(...)] as $kunci => $normalisasi) {
            Setting::set($kunci, $normalisasi($data[$kunci] ?? null) ?? '', 'kontak');
        }

        Setting::set('maps_enabled', (bool) ($data['maps_enabled'] ?? false), 'kontak');

        Setting::set('audio_path', $data['audio_path'], 'media');
        Setting::set('audio_enabled', (bool) ($data['audio_enabled'] ?? false), 'media');

        $this->form->fill($this->dataHalaman());
        $this->rememberData();

        Notification::make()
            ->title('Pengaturan disimpan')
            ->body('Perubahan langsung tampil di header, footer, dan halaman Hubungi Kami.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataHalaman(): array
    {
        return [
            'company_name' => self::dwibahasa('company_name'),
            'header_tagline' => self::dwibahasa('header_tagline'),
            'footer_tagline' => self::dwibahasa('footer_tagline'),
            'copyright_text' => self::dwibahasa('copyright_text'),
            'logo_path' => Setting::get('logo_path'),
            'favicon_path' => Setting::get('favicon_path'),
            'address' => self::dwibahasa('address'),
            'email' => Setting::get('email', ''),
            'phone_display' => Setting::get('phone_display', ''),
            'whatsapp_number' => Setting::get('whatsapp_number', ''),
            'youtube_url' => Setting::get('youtube_url', ''),
            'instagram_url' => Setting::get('instagram_url', ''),
            'facebook_url' => Setting::get('facebook_url', ''),
            'linkedin_url' => Setting::get('linkedin_url', ''),
            'tiktok_url' => Setting::get('tiktok_url', ''),
            'maps_url' => Setting::get('maps_url', ''),
            'maps_embed_url' => Setting::get('maps_embed_url', ''),
            'maps_enabled' => Setting::enabled('maps_enabled'),
            'audio_path' => Setting::get('audio_path'),
            'audio_enabled' => Setting::enabled('audio_enabled'),
        ];
    }

    /**
     * @return array{id: string, en: string}
     */
    protected static function dwibahasa(string $key): array
    {
        $nilai = Setting::get($key);

        if (is_array($nilai)) {
            return ['id' => (string) ($nilai['id'] ?? ''), 'en' => (string) ($nilai['en'] ?? '')];
        }

        return ['id' => (string) ($nilai ?? ''), 'en' => (string) ($nilai ?? '')];
    }
}
