<?php

namespace App\Filament\Resources\CropResource\Pages;

use App\Filament\Resources\CropResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Support\Enums\FontWeight;

class ViewCrop extends ViewRecord
{
    protected static string $resource = CropResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }

    public function getTitle(): string
    {
        return "Gewas Details: {$this->record->name}";
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Basis Informatie')
                    ->schema([
                        Infolists\Components\Split::make([
                            Infolists\Components\Grid::make(2)
                                ->schema([
                                    Infolists\Components\TextEntry::make('name')
                                        ->label('Gewas Naam')
                                        ->weight(FontWeight::Bold)
                                        ->size('lg'),

                                    Infolists\Components\TextEntry::make('variety')
                                        ->label('Variëteit')
                                        ->placeholder('Niet opgegeven'),

                                    Infolists\Components\TextEntry::make('category')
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
                                        }),

                                    Infolists\Components\TextEntry::make('planting_season')
                                        ->label('Seizoen')
                                        ->badge()
                                        ->color('blue'),

                                    Infolists\Components\TextEntry::make('description')
                                        ->label('Beschrijving')
                                        ->columnSpanFull()
                                        ->placeholder('Geen beschrijving'),
                                ]),

                            Infolists\Components\ImageEntry::make('image_path')
                                ->label('Afbeelding')
                                ->grow(false)
                                ->defaultImageUrl('/images/default-crop.png'),
                        ])->from('lg'),
                    ]),

                Infolists\Components\Section::make('Teelt Informatie')
                    ->schema([
                        Infolists\Components\Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('growing_days')
                                    ->label('Groeidagen')
                                    ->suffix(' dagen')
                                    ->placeholder('Niet opgegeven'),

                                Infolists\Components\TextEntry::make('optimal_planting_start')
                                    ->label('Zaaiperiode Start')
                                    ->date('d M')
                                    ->placeholder('Niet opgegeven'),

                                Infolists\Components\TextEntry::make('optimal_planting_end')
                                    ->label('Zaaiperiode Eind')
                                    ->date('d M')
                                    ->placeholder('Niet opgegeven'),

                                Infolists\Components\TextEntry::make('optimal_harvest_start')
                                    ->label('Oogstperiode Start')
                                    ->date('d M')
                                    ->placeholder('Niet opgegeven'),

                                Infolists\Components\TextEntry::make('optimal_harvest_end')
                                    ->label('Oogstperiode Eind')
                                    ->date('d M')
                                    ->placeholder('Niet opgegeven'),

                                Infolists\Components\TextEntry::make('formatted_yield')
                                    ->label('Verwachte Opbrengst')
                                    ->getStateUsing(
                                        fn($record) =>
                                        $record->expected_yield_per_hectare && $record->yield_unit
                                            ? number_format($record->expected_yield_per_hectare, 1) . ' ' . $record->yield_unit . '/ha'
                                            : 'Niet opgegeven'
                                    ),
                            ]),
                    ]),

                Infolists\Components\Section::make('Teelt Eisen')
                    ->schema([
                        Infolists\Components\TextEntry::make('soil_requirements')
                            ->label('Bodemeisen')
                            ->placeholder('Niet opgegeven'),

                        Infolists\Components\TextEntry::make('water_requirements')
                            ->label('Watereisen')
                            ->placeholder('Niet opgegeven'),

                        Infolists\Components\TextEntry::make('fertilizer_requirements')
                            ->label('Bemestingseisen')
                            ->placeholder('Niet opgegeven'),
                    ]),

                Infolists\Components\Section::make('Status & Statistieken')
                    ->schema([
                        Infolists\Components\Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('is_active')
                                    ->label('Status')
                                    ->badge()
                                    ->getStateUsing(fn($record) => $record->is_active ? 'Actief' : 'Inactief')
                                    ->color(fn($record) => $record->is_active ? 'success' : 'danger'),

                                Infolists\Components\TextEntry::make('created_at')
                                    ->label('Aangemaakt')
                                    ->dateTime('d/m/Y H:i'),

                                Infolists\Components\TextEntry::make('updated_at')
                                    ->label('Laatst Bijgewerkt')
                                    ->dateTime('d/m/Y H:i'),
                            ]),
                    ]),
            ]);
    }
}
