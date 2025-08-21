<?php

namespace App\Filament\Resources\LandPlotResource\Pages;

use App\Filament\Resources\LandPlotResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;

class EditLandPlot extends EditRecord
{
    protected static string $resource = LandPlotResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    public function getTitle(): string
    {
        return "Perceel Bewerken: {$this->record->name}";
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Log incoming data for debugging
        Log::info('mutateFormDataBeforeSave data:', $data);

        // Handle polygon coordinates
        if (!empty($data['polygon_coordinates'])) {
            if (is_array($data['polygon_coordinates'])) {
                // Flatten nested arrays and filter out invalid entries
                $coordinates = $data['polygon_coordinates'];
                // Handle deeply nested arrays (e.g., [[{lat,lng},...],...])
                while (is_array($coordinates) && !empty($coordinates) && is_array($coordinates[0])) {
                    $coordinates = array_merge(...array_values($coordinates));
                }
                // Filter valid coordinates (must have lat and lng)
                $coordinates = array_filter($coordinates, function ($coord) {
                    return is_array($coord) && isset($coord['lat'], $coord['lng']) && is_numeric($coord['lat']) && is_numeric($coord['lng']);
                });
                // Reindex array to ensure JSON encoding is clean
                $coordinates = array_values($coordinates);
                // Store as JSON string
                $data['polygon_coordinates'] = !empty($coordinates) ? json_encode($coordinates) : '[]';
            } elseif (is_string($data['polygon_coordinates'])) {
                // Verify if string is valid JSON
                try {
                    $decoded = json_decode($data['polygon_coordinates'], true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        Log::error('Invalid JSON in polygon_coordinates:', ['value' => $data['polygon_coordinates'], 'error' => json_last_error_msg()]);
                        $data['polygon_coordinates'] = '[]';
                    } else {
                        // Ensure coordinates are valid
                        $coordinates = array_filter($decoded, function ($coord) {
                            return is_array($coord) && isset($coord['lat'], $coord['lng']) && is_numeric($coord['lat']) && is_numeric($coord['lng']);
                        });
                        $data['polygon_coordinates'] = !empty($coordinates) ? json_encode(array_values($coordinates)) : '[]';
                    }
                } catch (\Exception $e) {
                    Log::error('Error parsing polygon_coordinates:', ['error' => $e->getMessage()]);
                    $data['polygon_coordinates'] = '[]';
                }
            } else {
                Log::warning('Unexpected polygon_coordinates type:', ['type' => gettype($data['polygon_coordinates'])]);
                $data['polygon_coordinates'] = '[]';
            }
        } else {
            $data['polygon_coordinates'] = '[]';
        }

        return $data;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perceel succesvol bijgewerkt!';
    }
}
