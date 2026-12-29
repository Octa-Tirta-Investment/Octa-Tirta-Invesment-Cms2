<?php

namespace App\Filament\Resources\Pages\RelationManagers;

use App\Filament\Resources\Pages\Schemas\SectionForm;
use App\Models\Page;
use App\Models\PageSection;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel "Bagian halaman": daftar blok isi sebuah halaman (Tahap 6B).
 * Urutan lewat tombol Naik/Turun atau geser; Tampil untuk menyembunyikan bagian.
 */
class SectionsRelationManager extends RelationManager
{
    // Langsung tampil saat halaman dibuka (tanpa kotak "Memuat..." yang
    // baru terisi setelah tabel digulir ke layar).
    protected static ?bool $isLazyLoaded = false;

    protected static string $relationship = 'sections';

    protected static ?string $title = 'Bagian halaman';

    protected static ?string $modelLabel = 'bagian';

    protected static ?string $pluralModelLabel = 'bagian';

    public function form(Schema $schema): Schema
    {
        /** @var Page $page */
        $page = $this->getOwnerRecord();

        return SectionForm::configure($schema, $page);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')
                    ->label('Jenis blok')
                    ->badge()
                    ->formatStateUsing(fn (PageSection $record): string => $record->typeLabel())
                    ->color(fn (PageSection $record): string => $record->type === PageSection::TYPE_HERO ? 'primary' : 'gray'),

                TextColumn::make('heading')
                    ->label('Isi')
                    ->state(fn (PageSection $record): string => $record->ringkasan())
                    ->wrap(),

                TextColumn::make('status_tampil')
                    ->label('Status di website')
                    ->badge()
                    ->state(fn (PageSection $record): string => match (true) {
                        $record->trashed() => 'Di sampah',
                        $record->isAktifTampil() => 'Tampil di website',
                        (bool) $record->is_visible => 'Tidak tampil (kembar)',
                        default => 'Disembunyikan',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Tampil di website' => 'success',
                        'Tidak tampil (kembar)' => 'warning',
                        default => 'gray',
                    }),

                ToggleColumn::make('is_visible')
                    ->label('Tampil'),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('id'))
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Selesai mengurutkan' : 'Urutkan')
                ->icon($isReordering ? Heroicon::OutlinedCheck : Heroicon::OutlinedArrowsUpDown)
                ->color($isReordering ? 'primary' : 'gray'))
            ->afterReordering(function (): void {
                Notification::make()
                    ->title('Urutan bagian disimpan')
                    ->success()
                    ->send();
            })
            ->filters([
                TrashedFilter::make()
                    ->label('Sampah')
                    ->placeholder('Tanpa sampah')
                    ->trueLabel('Dengan sampah')
                    ->falseLabel('Hanya sampah'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah bagian')
                    ->icon(Heroicon::OutlinedPlus)
                    ->modalHeading('Tambah bagian')
                    ->modalSubmitActionLabel('Simpan')
                    ->modalCancelActionLabel('Batal')
                    ->successNotificationTitle('Bagian ditambahkan')
                    ->disabled(fn (): bool => $this->semuaJenisSudahAda())
                    ->tooltip(fn (): ?string => $this->semuaJenisSudahAda()
                        ? 'Semua jenis bagian untuk halaman ini sudah ada. Ubah bagian yang tersedia di tabel.'
                        : null),
            ])
            ->recordActions([
                Action::make('naik')
                    ->label('Naik')
                    ->icon(Heroicon::OutlinedArrowUp)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (PageSection $record): bool => ! $record->canMoveUp())
                    ->action(function (Action $action, PageSection $record): void {
                        $record->moveUp() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Urutan bagian naik'),

                Action::make('turun')
                    ->label('Turun')
                    ->icon(Heroicon::OutlinedArrowDown)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (PageSection $record): bool => ! $record->canMoveDown())
                    ->action(function (Action $action, PageSection $record): void {
                        $record->moveDown() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Urutan bagian turun'),

                EditAction::make()
                    ->label('Ubah')
                    ->modalHeading(fn (PageSection $record): string => 'Ubah bagian: '.$record->typeLabel())
                    ->modalSubmitActionLabel('Simpan')
                    ->modalCancelActionLabel('Batal')
                    ->successNotificationTitle('Bagian disimpan'),

                DeleteAction::make()
                    ->label('Hapus')
                    ->modalDescription('Bagian yang dihapus masuk Sampah dan tidak tampil di website. Bisa dipulihkan dari filter Sampah.')
                    ->successNotificationTitle('Bagian dihapus (masuk Sampah)'),

                RestoreAction::make(),

                ForceDeleteAction::make(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedDocumentText)
            ->emptyStateHeading('Belum ada bagian')
            ->emptyStateDescription('Tambahkan bagian pertama lewat tombol "Tambah bagian". Bagian ditampilkan berurutan dari atas ke bawah.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah bagian')
                    ->icon(Heroicon::OutlinedPlus)
                    ->modalHeading('Tambah bagian')
                    ->modalSubmitActionLabel('Simpan')
                    ->modalCancelActionLabel('Batal')
                    ->successNotificationTitle('Bagian ditambahkan')
                    ->disabled(fn (): bool => $this->semuaJenisSudahAda()),
            ]);
    }

    /**
     * Halaman bawaan yang semua jenis bagiannya sudah ada tidak perlu tombol
     * tambah (mis. Beranda: Hero, Teks, Sertifikat, Mitra).
     */
    protected function semuaJenisSudahAda(): bool
    {
        /** @var Page $page */
        $page = $this->getOwnerRecord();

        return PageSection::availableTypes($page) === [];
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }
}
