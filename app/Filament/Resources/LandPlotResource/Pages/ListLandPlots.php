<?php

namespace App\Filament\Resources\LandPlotResource\Pages;

use App\Filament\Resources\LandPlotResource;
use App\Filament\Widgets\LandPlotsMapWidget;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLandPlots extends ListRecords
{
    protected static string $resource = LandPlotResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Nieuw Perceel')
                ->icon('heroicon-o-plus'),
        ];
    }

    public function getTitle(): string
    {
        return 'Percelen Beheer';
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }

    protected function getFooterWidgets(): array
    {
        return [];
    }

    public function getWidgetData(): array
    {
        return [];
    }

    protected function getViewData(): array
    {
        $widget = new LandPlotsMapWidget();
        return [
            'plotData' => $widget->getData(),
        ];
    }

    public static string $view = 'filament.resources.land-plot-resource.pages.list-land-plots';
}
