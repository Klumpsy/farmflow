<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LandPlotResource\Pages\CreateLandPlot;
use App\Filament\Resources\LandPlotResource\Pages\EditLandPlot;
use App\Filament\Resources\LandPlotResource\Pages\ListLandPlots;
use App\Models\LandPlot;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LandPlotResource extends Resource
{
    protected static ?string $model = LandPlot::class;
    protected static ?string $navigationGroup = 'Bouwplan Beheer';
    protected static ?string $navigationIcon = 'heroicon-o-map';
    protected static ?string $navigationLabel = 'Percelen';
    protected static ?string $modelLabel = 'Perceel';
    protected static ?string $pluralModelLabel = 'Percelen';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Basis Informatie')
                    ->description('Algemene informatie over het perceel')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Perceel Naam')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('bijv. Achterste Weiland, Perceel A'),

                                TextInput::make('location')
                                    ->label('Locatie/Adres')
                                    ->maxLength(255)
                                    ->placeholder('bijv. Dorpsstraat 123, Wageningen'),
                            ]),

                        Textarea::make('description')
                            ->label('Beschrijving')
                            ->rows(3)
                            ->placeholder('Beschrijf het perceel, bijzonderheden, toegang, etc.')
                            ->columnSpanFull(),

                        FileUpload::make('image_path')
                            ->label('Foto van het Perceel')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                '16:9',
                                '4:3',
                                '1:1',
                            ])
                            ->directory('land-plots')
                            ->visibility('public')
                            ->columnSpanFull(),
                    ]),

                Section::make('Perceel Selectie op Kaart')
                    ->description('Teken je perceel op de kaart voor nauwkeurige oppervlakte berekening')
                    ->schema([
                        ViewField::make('map_selector')
                            ->label('')
                            ->view('filament.forms.map-selector')
                            ->columnSpanFull(),

                        Grid::make(3)
                            ->schema([
                                TextInput::make('size_hectares')
                                    ->label('Oppervlakte')
                                    ->numeric()
                                    ->step(0.0001)
                                    ->suffix('hectare')
                                    ->readOnly()
                                    ->helperText('Wordt automatisch berekend op basis van de kaart selectie'),

                                TextInput::make('latitude')
                                    ->label('Breedtegraad')
                                    ->numeric()
                                    ->step(0.0000001)
                                    ->readOnly()
                                    ->helperText('Middelpunt van het perceel'),

                                TextInput::make('longitude')
                                    ->label('Lengtegraad')
                                    ->numeric()
                                    ->step(0.0000001)
                                    ->readOnly()
                                    ->helperText('Middelpunt van het perceel'),
                            ]),

                        Hidden::make('polygon_coordinates')
                            ->label('Polygon Coördinaten')
                            ->helperText('JSON data van de polygon punten'),
                    ]),

                Section::make('Bodem & Eigenschappen')
                    ->description('Specifieke eigenschappen van het perceel')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('soil_type')
                                    ->label('Bodemtype')
                                    ->options([
                                        'zandgrond' => 'Zandgrond',
                                        'kleigrond' => 'Kleigrond',
                                        'veengrond' => 'Veengrond',
                                        'lössgrond' => 'Lössgrond',
                                        'lemige_grond' => 'Lemige grond',
                                        'kalkrijke_grond' => 'Kalkrijke grond',
                                        'gemengd' => 'Gemengd',
                                        'onbekend' => 'Onbekend',
                                    ])
                                    ->searchable()
                                    ->placeholder('Selecteer bodemtype'),

                                Toggle::make('is_active')
                                    ->label('Actief Perceel')
                                    ->default(true)
                                    ->helperText('Alleen actieve percelen worden gebruikt in bouwplannen'),
                            ]),

                        Textarea::make('additional_info')
                            ->label('Aanvullende Informatie')
                            ->rows(3)
                            ->placeholder('Drainage, helling, bijzonderheden, etc.')
                            ->columnSpanFull()
                            ->formatStateUsing(fn($state) => is_array($state) ? ($state['notes'] ?? json_encode($state, JSON_PRETTY_PRINT)) : $state)
                            ->dehydrateStateUsing(fn($state) => is_string($state) ? $state : null),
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
                    ->defaultImageUrl(asset('images/placeholder.png'))
                    ->size(50),

                TextColumn::make('name')
                    ->label('Perceel')
                    ->searchable()
                    ->sortable()
                    ->description(fn(LandPlot $record): string => is_string($record->location) ? $record->location : 'Geen locatie opgegeven'),

                TextColumn::make('size_hectares')
                    ->label('Oppervlakte')
                    ->formatStateUsing(fn($state): string => is_numeric($state) ? number_format($state, 4) . ' ha' : 'Niet berekend')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('soil_type')
                    ->label('Bodemtype')
                    ->badge()
                    ->color(fn($state): string => is_string($state) ? match ($state) {
                        'zandgrond' => 'yellow',
                        'kleigrond' => 'orange',
                        'veengrond' => 'purple',
                        'lössgrond' => 'amber',
                        'lemige_grond' => 'lime',
                        'kalkrijke_grond' => 'gray',
                        'gemengd' => 'blue',
                        default => 'gray',
                    } : 'gray')
                    ->formatStateUsing(fn($state): string => is_string($state) ? $state : 'Onbekend')
                    ->placeholder('Onbekend'),

                TextColumn::make('current_crop')
                    ->label('Huidig Gewas')
                    ->getStateUsing(function (LandPlot $record): string {
                        try {
                            $currentCrop = $record->getCurrentCrop();
                            $state = $currentCrop && isset($currentCrop->crop->name) ? $currentCrop->crop->name : 'Geen gewas';
                            Log::info('current_crop state for plot ' . $record->id, ['state' => $state]);
                            return $state;
                        } catch (\Exception $e) {
                            Log::error('Error in current_crop for plot ' . $record->id, ['error' => $e->getMessage()]);
                            return 'Error';
                        }
                    })
                    ->badge()
                    ->color('success'),

                TextColumn::make('coordinates')
                    ->label('Coördinaten')
                    ->getStateUsing(function (LandPlot $record): string {
                        try {
                            $state = (is_numeric($record->latitude) && is_numeric($record->longitude))
                                ? number_format($record->latitude, 6) . ', ' . number_format($record->longitude, 6)
                                : 'Niet ingesteld';
                            Log::info('coordinates state for plot ' . $record->id, ['state' => $state]);
                            return $state;
                        } catch (\Exception $e) {
                            Log::error('Error in coordinates for plot ' . $record->id, ['error' => $e->getMessage()]);
                            return 'Error';
                        }
                    })
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('additional_info')
                    ->label('Aanvullende Informatie')
                    ->getStateUsing(function (LandPlot $record): string {
                        try {
                            $state = is_array($record->additional_info)
                                ? ($record->additional_info['notes'] ?? json_encode($record->additional_info))
                                : ($record->additional_info ?? 'Geen info');
                            Log::info('additional_info state for plot ' . $record->id, ['state' => $state]);
                            return $state;
                        } catch (\Exception $e) {
                            Log::error('Error in additional_info for plot ' . $record->id, ['error' => $e->getMessage()]);
                            return 'Error';
                        }
                    })
                    ->toggleable(isToggledHiddenByDefault: true),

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
                Tables\Filters\SelectFilter::make('soil_type')
                    ->label('Bodemtype')
                    ->options([
                        'zandgrond' => 'Zandgrond',
                        'kleigrond' => 'Kleigrond',
                        'veengrond' => 'Veengrond',
                        'lössgrond' => 'Lössgrond',
                        'lemige_grond' => 'Lemige grond',
                        'kalkrijke_grond' => 'Kalkrijke grond',
                        'gemengd' => 'Gemengd',
                        'onbekend' => 'Onbekend',
                    ]),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Alle percelen')
                    ->trueLabel('Alleen actieve')
                    ->falseLabel('Alleen inactieve'),

                Tables\Filters\Filter::make('has_crop')
                    ->label('Met Huidig Gewas')
                    ->query(fn($query) => $query->whereHas('cultivationAssignments', function ($q) {
                        $q->whereHas('cultivationPlan', function ($plan) {
                            $plan->where('year', now()->year)
                                ->where('status', 'active');
                        });
                    })),
            ])
            ->actions([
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
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLandPlots::route('/'),
            'create' => CreateLandPlot::route('/create'),
            'edit' => EditLandPlot::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->where('team_id', Auth::user()->current_team_id);
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('team_id', Auth::user()->current_team_id)
            ->where('is_active', true)
            ->count();
    }
}
