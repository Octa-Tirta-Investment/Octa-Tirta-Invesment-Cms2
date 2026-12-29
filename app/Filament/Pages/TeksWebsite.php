<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Teks;
use App\Support\Urls;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Halaman admin "Teks Website" (Tahap 6B): semua label/teks antarmuka yang
 * dulu tertulis di berkas Blade (judul footer, tombol blog, teks kosong, dll.)
 * diubah dari sini. Disimpan di tabel settings grup "teks".
 *
 * @property-read Schema $form
 */
class TeksWebsite extends Page
{
    use HasUnsavedDataChangesAlert;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    protected static ?string $slug = 'teks-website';

    protected static ?string $title = 'Teks Website';

    protected static ?string $navigationLabel = 'Teks Website';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Setting::class) ?? false;
    }

    public function getSubheading(): ?string
    {
        return 'Teks antarmuka yang tampil di halaman publik website.';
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
        $judulBagian = [
            'umum' => 'Umum & navigasi',
            'footer' => 'Footer',
            'beranda' => 'Beranda',
            'blog' => 'Blog & Artikel',
            'layanan' => 'Halaman Layanan',
            'portofolio' => 'Halaman Portofolio',
            'galat' => 'Halaman Galat (403 / 404)',
        ];

        $components = [];

        foreach (Teks::groups() as $grup => $keys) {
            $medan = [];

            foreach ($keys as $key) {
                $kunciForm = Teks::formKey($key);

                $medan[] = Grid::make(2)
                    ->schema([
                        TextInput::make("{$kunciForm}.id")
                            ->label(Teks::LABELS[$key] ?? $key)
                            ->placeholder('Teks Indonesia')
                            ->maxLength(255)
                            ->validationMessages(['max' => 'Teks maksimal 255 huruf.']),

                        TextInput::make("{$kunciForm}.en")
                            ->label('English')
                            ->placeholder('English (kosong = pakai Indonesia)')
                            ->maxLength(255),
                    ]);
            }

            $components[] = Section::make($judulBagian[$grup] ?? ucfirst($grup))
                ->description('Kolom kiri = bahasa Indonesia, kolom kanan = bahasa Inggris.')
                ->schema($medan);
        }

        return $schema->components($components);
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
     * Simpan teks lalu buka halaman utama website.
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

        foreach (array_keys(Teks::DEFAULTS) as $key) {
            $kunciForm = Teks::formKey($key);
            $nilai = $data[$kunciForm] ?? [];

            Setting::set(Teks::settingKey($key), [
                'id' => trim((string) ($nilai['id'] ?? '')),
                'en' => trim((string) ($nilai['en'] ?? '')),
            ], 'teks');
        }

        $this->form->fill($this->dataHalaman());
        $this->rememberData();

        Notification::make()
            ->title('Teks website disimpan')
            ->body('Perubahan langsung tampil di halaman website.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, array{id: string, en: string}>
     */
    protected function dataHalaman(): array
    {
        $data = [];

        foreach (array_keys(Teks::DEFAULTS) as $key) {
            $data[Teks::formKey($key)] = Teks::values($key);
        }

        return $data;
    }
}
