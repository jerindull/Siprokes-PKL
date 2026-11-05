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
            Forms\Components\TextInput::make('nama')
                ->label('Nama Puskesmas')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(100),
            Forms\Components\TextInput::make('kecamatan')
                ->required()
                ->maxLength(100)
                ->datalist(fn () => Puskesmas::distinct()->orderBy('kecamatan')->pluck('kecamatan')->all()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')->label('Puskesmas')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('kecamatan')->searchable()->sortable()->badge()->color('gray'),
                Tables\Columns\TextColumn::make('data_kesehatan_count')
                    ->label('Jumlah Data')
                    ->counts('dataKesehatan')
                    ->sortable(),
            ])
            ->defaultSort('nama')
            ->filters([
                Tables\Filters\SelectFilter::make('kecamatan')
                    ->options(fn () => Puskesmas::distinct()->orderBy('kecamatan')->pluck('kecamatan', 'kecamatan')->all()),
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
