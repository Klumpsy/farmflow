<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CropResource\Pages;
use App\Models\Crop;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class CropResource extends Resource
{
    protected static ?string $model = Crop::class;
    protected static ?string $navigationGroup = 'Bouwplan Beheer';
    protected static ?string $navigationIcon = 'heroicon-o-beaker';
    protected static ?string $navigationLabel = 'Gewassen';
    protected static ?string $modelLabel = 'Gewas';
    protected static ?string $pluralModelLabel = 'Gewassen';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Basis Informatie')
                    ->description('Algemene informatie over het gewas')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Gewas Naam')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('bijv. Aardappelen'),

                                TextInput::make('variety')
                                    ->label('Variëteit')
                                    ->maxLength(255)
                                    ->placeholder('bijv. Bintje, Agria'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                Select::make('category')
                                    ->label('Categorie')
                                    ->options([
                                        'granen' => 'Granen',
                                        'groenten' => 'Groenten',
                                        'fruit' => 'Fruit',
                                        'kruiden' => 'Kruiden',
                                        'bloemen' => 'Bloemen',
                                        'voedergewassen' => 'Voedergewassen',
                                        'peulvruchten' => 'Peulvruchten',
                                        'oliehoudend' => 'Oliehoudende gewassen',
                                        'overig' => 'Overig',
                                    ])
                                    ->searchable()
                                    ->placeholder('Selecteer categorie'),

                                Select::make('planting_season')
                                    ->label('Seizoen')
                                    ->options([
                                        'voorjaar' => 'Voorjaar',
                                        'zomer' => 'Zomer',
                                        'herfst' => 'Herfst',
                                        'winter' => 'Winter',
                                        'jaar_rond' => 'Jaar rond',
                                    ])
                                    ->placeholder('Selecteer seizoen'),
                            ]),

                        Textarea::make('description')
                            ->label('Beschrijving')
                            ->rows(3)
                            ->placeholder('Beschrijf het gewas, bijzonderheden, etc.')
                            ->columnSpanFull(),

                        FileUpload::make('image_path')
                            ->label('Afbeelding')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                '16:9',
                                '4:3',
                                '1:1',
                            ])
                            ->directory('crops')
                            ->visibility('public')
                            ->columnSpanFull(),
                    ]),

                Section::make('Teelt Informatie')
                    ->description('Specifieke teeltinformatie en timing')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('growing_days')
                                    ->label('Groeidagen')
                                    ->numeric()
                                    ->suffix('dagen')
                                    ->placeholder('120')
                                    ->helperText('Aantal dagen van zaaien tot oogst'),

                                DatePicker::make('optimal_planting_start')
                                    ->label('Optimaal Zaaien Start')
                                    ->displayFormat('d/m')
                                    ->format('Y-m-d')
                                    ->helperText('Vroegste zaaidatum'),

                                DatePicker::make('optimal_planting_end')
                                    ->label('Optimaal Zaaien Eind')
                                    ->displayFormat('d/m')
                                    ->format('Y-m-d')
                                    ->helperText('Laatste zaaidatum'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                DatePicker::make('optimal_harvest_start')
                                    ->label('Optimaal Oogsten Start')
                                    ->displayFormat('d/m')
                                    ->format('Y-m-d'),

                                DatePicker::make('optimal_harvest_end')
                                    ->label('Optimaal Oogsten Eind')
                                    ->displayFormat('d/m')
                                    ->format('Y-m-d'),
                            ]),
                    ]),

                Section::make('Opbrengst & Eisen')
                    ->description('Verwachte opbrengst en teelteisen')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('expected_yield_per_hectare')
                                    ->label('Verwachte Opbrengst per Hectare')
                                    ->numeric()
                                    ->step(0.01)
                                    ->placeholder('25.5'),

                                Select::make('yield_unit')
                                    ->label('Eenheid')
                                    ->options([
                                        'ton' => 'Ton',
                                        'kg' => 'Kilogram',
                                        'stuks' => 'Stuks',
                                        'dozen' => 'Dozen',
                                        'liter' => 'Liter',
                                        'balen' => 'Balen',
                                    ])
                                    ->placeholder('Selecteer eenheid'),
                            ]),

                        Textarea::make('soil_requirements')
                            ->label('Bodemeisen')
                            ->rows(2)
                            ->placeholder('bijv. Goed gedraineerde, vruchtbare grond met pH 6.0-7.0'),

                        Textarea::make('water_requirements')
                            ->label('Watereisen')
                            ->rows(2)
                            ->placeholder('bijv. Regelmatige bewatering, 25-30mm per week'),

                        Textarea::make('fertilizer_requirements')
                            ->label('Bemestingseisen')
                            ->rows(2)
                            ->placeholder('bijv. NPK 15-15-15, organische mest in voorjaar'),
                    ]),

                Section::make('Status & Instellingen')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Actief')
                            ->default(true)
                            ->helperText('Alleen actieve gewassen worden getoond in bouwplannen'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Foto')
                    ->circular()
                    ->defaultImageUrl('/images/default-crop.png')
                    ->size(50),

                TextColumn::make('name')
                    ->label('Gewas')
                    ->searchable()
                    ->sortable()
                    ->description(fn(Crop $record): string => $record->variety ? "Variëteit: {$record->variety}" : ''),

                TextColumn::make('category')
                    ->label('Categorie')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'granen' => 'warning',
                        'groenten' => 'success',
                        'fruit' => 'danger',
                        'kruiden' => 'info',
                        'bloemen' => 'purple',
                        'voedergewassen' => 'gray',
                        'peulvruchten' => 'emerald',
                        'oliehoudend' => 'orange',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('planting_season')
                    ->label('Seizoen')
                    ->badge()
                    ->color('blue'),

                TextColumn::make('growing_days')
                    ->label('Groeidagen')
                    ->suffix(' dagen')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('expected_yield_per_hectare')
                    ->label('Verwachte Opbrengst')
                    ->formatStateUsing(
                        fn(Crop $record): string =>
                        $record->expected_yield_per_hectare
                            ? number_format($record->expected_yield_per_hectare, 1) . ' ' . ($record->yield_unit ?? '')
                            : 'Niet ingesteld'
                    )
                    ->sortable(),

                TextColumn::make('planting_window')
                    ->label('Zaaiperiode')
                    ->getStateUsing(
                        fn(Crop $record): string =>
                        $record->optimal_planting_start && $record->optimal_planting_end
                            ? $record->optimal_planting_start->format('M j') . ' - ' . $record->optimal_planting_end->format('M j')
                            : 'Niet ingesteld'
                    ),

                ToggleColumn::make('is_active')
                    ->label('Actief')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Aangemaakt')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Categorie')
                    ->options([
                        'granen' => 'Granen',
                        'groenten' => 'Groenten',
                        'fruit' => 'Fruit',
                        'kruiden' => 'Kruiden',
                        'bloemen' => 'Bloemen',
                        'voedergewassen' => 'Voedergewassen',
                        'peulvruchten' => 'Peulvruchten',
                        'oliehoudend' => 'Oliehoudende gewassen',
                        'overig' => 'Overig',
                    ]),

                Tables\Filters\SelectFilter::make('planting_season')
                    ->label('Seizoen')
                    ->options([
                        'voorjaar' => 'Voorjaar',
                        'zomer' => 'Zomer',
                        'herfst' => 'Herfst',
                        'winter' => 'Winter',
                        'jaar_rond' => 'Jaar rond',
                    ]),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Alle gewassen')
                    ->trueLabel('Alleen actieve')
                    ->falseLabel('Alleen inactieve'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
                Tables\Actions\BulkAction::make('activate')
                    ->label('Activeren')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->action(fn($records) => $records->each->update(['is_active' => true]))
                    ->deselectRecordsAfterCompletion(),
                Tables\Actions\BulkAction::make('deactivate')
                    ->label('Deactiveren')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->action(fn($records) => $records->each->update(['is_active' => false]))
                    ->deselectRecordsAfterCompletion(),
            ])
            ->defaultSort('name')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCrops::route('/'),
            'create' => Pages\CreateCrop::route('/create'),
            'view' => Pages\ViewCrop::route('/{record}'),
            'edit' => Pages\EditCrop::route('/{record}/edit'),
        ];
    }
}
