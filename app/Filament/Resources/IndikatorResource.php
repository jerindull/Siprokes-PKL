<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IndikatorResource\Pages;
use App\Models\Indikator;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class IndikatorResource extends Resource
{
    protected static ?string $model = Indikator::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'Indikator';

    protected static ?string $pluralModelLabel = 'Indikator';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('menu')
                ->options(Indikator::MENU)
                ->required()
                ->native(false),
            Forms\Components\TextInput::make('sub_menu')
                ->label('Sub Menu / Kelompok')
                ->helperText('Contoh: Imunisasi Bayi, Status Gizi Balita, Jumlah Fasilitas Kesehatan, Kepesertaan JKN')
                ->required()
                ->datalist(fn () => Indikator::distinct()->pluck('sub_menu')->all()),
            Forms\Components\TextInput::make('nama')
                ->label('Nama Indikator')
                ->helperText('Nama ini yang ditulis di kolom "indikator" pada file CSV.')
                ->required()
                ->unique(ignoreRecord: true)
                ->columnSpanFull(),
            Forms\Components\TextInput::make('satuan')
                ->required()
                ->datalist(['bayi', 'balita', 'anak', 'siswa', 'orang', 'jiwa', 'kasus', 'peserta', 'unit', 'kunjungan', 'rupiah'])
                ->helperText('Satuan unit, rupiah, jiwa, kasus, peserta, dan kunjungan akan dijumlahkan menjadi kartu "Total" di dashboard.'),
            Forms\Components\Select::make('tingkat')
                ->options(Indikator::TINGKAT)
                ->default('puskesmas')
                ->required()
                ->native(false),
            Forms\Components\TextInput::make('urutan')
                ->numeric()
                ->default(0)
                ->helperText('Urutan tampil di dashboard (kecil di atas).'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')->label('Indikator')->searchable()->wrap(),
                Tables\Columns\TextColumn::make('menu')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Indikator::MENU[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'kesehatan_anak', 'kesehatan_ibu', 'usia_produktif_lanjut' => 'danger',
                        'pengendalian_penyakit' => 'warning',
                        'kesehatan_lingkungan', 'pembiayaan_kesehatan' => 'success',
                        'sarana_kesehatan', 'sdm_kesehatan' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('sub_menu')->label('Sub Menu')->sortable(),
                Tables\Columns\TextColumn::make('satuan'),
                Tables\Columns\TextColumn::make('tingkat')
                    ->formatStateUsing(fn (string $state) => Indikator::TINGKAT[$state] ?? $state),
                Tables\Columns\TextColumn::make('data_kesehatan_count')->label('Jumlah Data')->counts('dataKesehatan'),
            ])
            ->defaultSort('urutan')
            ->reorderable('urutan')
            ->filters([
                Tables\Filters\SelectFilter::make('menu')->options(Indikator::MENU),
                Tables\Filters\SelectFilter::make('tingkat')->options(Indikator::TINGKAT),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageIndikators::route('/'),
        ];
    }
}
