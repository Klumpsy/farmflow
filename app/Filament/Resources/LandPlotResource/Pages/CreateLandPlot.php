<?php

namespace App\Filament\Resources\LandPlotResource\Pages;

use App\Filament\Resources\LandPlotResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateLandPlot extends CreateRecord
{
    protected static string $resource = LandPlotResource::class;

    public function getTitle(): string
    {
        return 'Nieuw Perceel Aanmaken';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['team_id'] = Auth::user()->current_team_id;

        // Parse polygon coordinates if provided
        if (!empty($data['polygon_coordinates'])) {
            $data['polygon_coordinates'] = json_decode($data['polygon_coordinates'], true);
        }

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Perceel succesvol aangemaakt!';
    }
}
