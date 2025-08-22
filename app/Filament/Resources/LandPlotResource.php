<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LandPlotResource\Pages\CreateLandPlot;
use App\Filament\Resources\LandPlotResource\Pages\EditLandPlot;
use App\Filament\Resources\LandPlotResource\Pages\ListLandPlots;
use App\Models\LandPlot;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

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
            ->schema([]);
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
                    ->formatStateUsing(fn($state): string => is_numeric($state) ? number_format($state, 2) . ' ha' : 'Niet berekend')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('current_crop')
                    ->label('Huidig Gewas')
                    ->getStateUsing(function (LandPlot $record): string {
                        return $record->additional_info['gewas'];
                    })
                    ->badge()
                    ->color('success'),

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
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Alle percelen')
                    ->trueLabel('Alleen actieve')
                    ->falseLabel('Alleen inactieve'),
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
