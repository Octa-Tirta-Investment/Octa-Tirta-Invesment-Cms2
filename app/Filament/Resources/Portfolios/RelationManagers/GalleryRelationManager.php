<?php

namespace App\Filament\Resources\Portfolios\RelationManagers;

use App\Filament\Support\Bilingual;
use App\Filament\Support\ImageUpload;
use App\Models\PortfolioImage;
use App\Support\Media;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Galeri foto proyek portofolio (tabel portfolio_images, Tahap 6C).
 */
class GalleryRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $title = 'Galeri';

    protected static ?string $modelLabel = 'gambar galeri';

    protected static ?string $pluralModelLabel = 'gambar galeri';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                ImageUpload::plain('image_path', 'Gambar galeri', 'portfolios')
                    ->required()
                    ->helperText(ImageUpload::petunjuk('Disarankan lebar 1200 px. Untuk mengganti, unggah gambar baru; gambar lama otomatis terganti.')),

                Bilingual::tabs('caption', fn (string $locale): TextInput => TextInput::make("caption.{$locale}")
                    ->label('Keterangan (opsional)')
                    ->maxLength(150)
                    ->placeholder($locale === 'id' ? 'Contoh: Instalasi SWRO 100 m³/jam' : 'e.g. 100 m³/hour SWRO plant')
                    ->validationMessages(['max' => 'Keterangan maksimal 150 huruf.']), 'terjemahan-keterangan-galeri'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Gambar')
                    ->disk(Media::diskName())
                    ->imageHeight(60)
                    ->imageWidth(90)
                    ->extraImgAttributes(['style' => 'object-fit: cover;'])
                    ->checkFileExistence(false),

                TextColumn::make('caption')
                    ->label('Keterangan')
                    ->state(fn (PortfolioImage $record): string => $record->t('caption') ?: '-')
                    ->wrap(),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('id'))
            ->filters([
                TrashedFilter::make()
                    ->label('Sampah')
                    ->placeholder('Tanpa sampah')
                    ->trueLabel('Dengan sampah')
                    ->falseLabel('Hanya sampah'),
            ])
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Selesai mengurutkan' : 'Urutkan')
                ->icon($isReordering ? Heroicon::OutlinedCheck : Heroicon::OutlinedArrowsUpDown)
                ->color($isReordering ? 'primary' : 'gray'))
            ->afterReordering(function (): void {
                Notification::make()
                    ->title('Urutan galeri disimpan')
                    ->success()
                    ->send();
            })
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah gambar')
                    ->icon(Heroicon::OutlinedPlus)
                    ->modalHeading('Tambah gambar galeri')
                    ->modalSubmitActionLabel('Simpan')
                    ->modalCancelActionLabel('Batal')
                    ->successNotificationTitle('Gambar galeri ditambahkan'),
            ])
            ->recordActions([
                Action::make('naik')
                    ->label('Naik')
                    ->icon(Heroicon::OutlinedArrowUp)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (PortfolioImage $record): bool => ! $record->canMoveUp())
                    ->action(function (Action $action, PortfolioImage $record): void {
                        $record->moveUp() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Urutan galeri naik'),

                Action::make('turun')
                    ->label('Turun')
                    ->icon(Heroicon::OutlinedArrowDown)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (PortfolioImage $record): bool => ! $record->canMoveDown())
                    ->action(function (Action $action, PortfolioImage $record): void {
                        $record->moveDown() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Urutan galeri turun'),

                EditAction::make()
                    ->label('Ubah')
                    ->modalHeading('Ubah gambar galeri')
                    ->modalSubmitActionLabel('Simpan')
                    ->modalCancelActionLabel('Batal')
                    ->successNotificationTitle('Gambar galeri disimpan'),

                DeleteAction::make()
                    ->label('Hapus')
                    ->modalDescription('Gambar galeri masuk Sampah dan tidak tampil lagi di website. Bisa dipulihkan dari filter Sampah.')
                    ->successNotificationTitle('Gambar galeri dihapus (masuk Sampah)'),

                RestoreAction::make()
                    ->label('Pulihkan'),

                ForceDeleteAction::make()
                    ->label('Hapus permanen'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedPhoto)
            ->emptyStateHeading('Belum ada gambar galeri')
            ->emptyStateDescription('Tambahkan foto galeri proyek lewat tombol "Tambah gambar". Galeri tampil setelah blok langkah proses (atau di akhir bila tidak ada).')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah gambar')
                    ->icon(Heroicon::OutlinedPlus)
                    ->modalHeading('Tambah gambar galeri')
                    ->modalSubmitActionLabel('Simpan')
                    ->modalCancelActionLabel('Batal')
                    ->successNotificationTitle('Gambar galeri ditambahkan'),
            ]);
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }
}
