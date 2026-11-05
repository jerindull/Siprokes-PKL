<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DataKesehatanResource\Pages;
use App\Models\DataKesehatan;
use App\Models\Indikator;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class DataKesehatanResource extends Resource
{
    protected static ?string $model = DataKesehatan::class;

    protected static ?string $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationLabel = 'Data Kesehatan';

    protected static ?string $modelLabel = 'Data Kesehatan';

    protected static ?string $pluralModelLabel = 'Data Kesehatan';

    protected static ?int $navigationSort = 0;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('indikator_id')
                ->label('Indikator')
                ->relationship('indikator', 'nama')
                ->searchable()
                ->preload()
                ->required()
                ->live()
                ->columnSpanFull(),
            Forms\Components\Select::make('puskesmas_id')
                ->label('Puskesmas')
                ->relationship('puskesmas', 'nama')
                ->searchable()
                ->preload()
                // Hanya wajib & tampil untuk indikator per puskesmas
                ->visible(fn (Get $get) => Indikator::find($get('indikator_id'))?->isPerPuskesmas() ?? true)
                ->required(fn (Get $get) => Indikator::find($get('indikator_id'))?->isPerPuskesmas() ?? false),
            Forms\Components\TextInput::make('tahun')
                ->numeric()
                ->minValue(2000)
                ->maxValue(2100)
                ->default(now()->year - 1)
                ->required()
                // Satu indikator + puskesmas + tahun hanya boleh punya satu nilai
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                    ->where('indikator_id', $get('indikator_id'))
                    ->where('puskesmas_id', $get('puskesmas_id')))
                ->validationMessages(['unique' => 'Data untuk indikator, puskesmas, dan tahun ini sudah ada. Edit data yang lama saja.']),
            Forms\Components\TextInput::make('nilai')
                ->numeric()
                ->minValue(0)
                ->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('indikator.nama')
                    ->label('Indikator')
                    ->searchable()
                    ->wrap()
                    ->description(fn (DataKesehatan $record) => $record->indikator->sub_menu),
                Tables\Columns\TextColumn::make('puskesmas.nama')
                    ->label('Puskesmas')
                    ->placeholder('Tingkat kota')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tahun')->sortable()->badge()->color('gray'),
                Tables\Columns\TextColumn::make('nilai')
                    ->sortable()
                    ->alignEnd()
                    ->formatStateUsing(fn (DataKesehatan $record) => $record->indikator->satuan === 'rupiah'
                        ? 'Rp' . number_format($record->nilai, 0, ',', '.')
                        : number_format($record->nilai, 0, ',', '.') . ' ' . $record->indikator->satuan),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('tahun', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('tahun')
                    ->options(fn () => collect(DataKesehatan::daftarTahun())->mapWithKeys(fn ($t) => [$t => $t])->all()),
                Tables\Filters\SelectFilter::make('menu')
                    ->options(Indikator::MENU)
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'],
                        fn (Builder $q, $menu) => $q->whereHas('indikator', fn (Builder $i) => $i->where('menu', $menu)),
                    )),
                Tables\Filters\SelectFilter::make('indikator_id')
                    ->label('Indikator')
                    ->relationship('indikator', 'nama')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('puskesmas_id')
                    ->label('Puskesmas')
                    ->relationship('puskesmas', 'nama')
                    ->searchable()
                    ->preload(),
            ])
            ->filtersFormColumns(2)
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
            'index' => Pages\ManageDataKesehatans::route('/'),
        ];
    }
}
