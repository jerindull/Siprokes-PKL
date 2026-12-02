<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PuskesmasResource\Pages;
use App\Models\Puskesmas;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PuskesmasResource extends Resource
{
    protected static ?string $model = Puskesmas::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'Puskesmas';

    protected static ?string $pluralModelLabel = 'Puskesmas';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Identitas')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('nama')
                        ->label('Nama Puskesmas')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(100),
                    Forms\Components\TextInput::make('kecamatan')
                        ->required()
                        ->maxLength(100)
                        ->datalist(fn () => Puskesmas::distinct()->orderBy('kecamatan')->pluck('kecamatan')->all()),
                ]),
            Forms\Components\Section::make('Lokasi & Kontak')
                ->description('Dipakai di halaman publik "Cari Puskesmas" untuk menghitung jarak dan membuat rute Google Maps. '
                    . 'Koordinat bisa disalin dari Google Maps: klik kanan titik puskesmas, lalu klik angka koordinatnya.')
                ->columns(2)
                ->schema([
                    Forms\Components\Textarea::make('alamat')
                        ->rows(2)
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('latitude')
                        ->numeric()
                        ->minValue(-7.2)->maxValue(-6.9)
                        ->validationMessages([
                            'min' => 'Koordinat harus berada di wilayah Kota Semarang (latitude -6,9 s.d. -7,2).',
                            'max' => 'Koordinat harus berada di wilayah Kota Semarang (latitude -6,9 s.d. -7,2).', ])
                        ->placeholder('-7.0512345')
                        ->helperText('Semarang sekitar -6,9 s.d. -7,2'),
                    Forms\Components\TextInput::make('longitude')
                        ->numeric()
                        ->minValue(110.2)->maxValue(110.6)
                        ->validationMessages([
                            'min' => 'Koordinat harus berada di wilayah Kota Semarang (longitude 110,2 s.d. 110,6).',
                            'max' => 'Koordinat harus berada di wilayah Kota Semarang (longitude 110,2 s.d. 110,6).', ])
                        ->placeholder('110.4212345')
                        ->helperText('Semarang sekitar 110,2 s.d. 110,6'),
                    Forms\Components\TextInput::make('telepon')
                        ->tel()
                        ->maxLength(30)
                        ->placeholder('(024) 1234567'),
                    Forms\Components\Group::make([
                        Forms\Components\Toggle::make('rawat_inap')->label('Puskesmas rawat inap'),
                        Forms\Components\Toggle::make('layanan_24_jam')->label('Buka 24 jam'),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')->label('Puskesmas')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('kecamatan')->searchable()->sortable()->badge()->color('gray'),
                Tables\Columns\IconColumn::make('layanan_24_jam')->label('24 jam')->boolean()->sortable(),
                Tables\Columns\IconColumn::make('lokasi')
                    ->label('Koordinat')
                    ->state(fn (Puskesmas $r) => $r->punyaLokasi())
                    ->boolean(),
                Tables\Columns\TextColumn::make('telepon')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('alamat')->limit(40)->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('data_kesehatan_count')
                    ->label('Jumlah Data')
                    ->counts('dataKesehatan')
                    ->sortable(),
            ])
            ->defaultSort('nama')
            ->filters([
                Tables\Filters\SelectFilter::make('kecamatan')
                    ->options(fn () => Puskesmas::distinct()->orderBy('kecamatan')->pluck('kecamatan', 'kecamatan')->all()),
                Tables\Filters\TernaryFilter::make('layanan_24_jam')->label('Buka 24 jam'),
                Tables\Filters\Filter::make('tanpa_koordinat')
                    ->label('Belum ada koordinat')
                    ->query(fn ($query) => $query->where(fn ($q) => $q->whereNull('latitude')->orWhereNull('longitude'))),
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
            'index' => Pages\ManagePuskesmas::route('/'),
        ];
    }
}
