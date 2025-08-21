<?php

namespace App\Filament\Widgets;

use App\Models\LandPlot;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class LandPlotsMapWidget extends Widget
{
    protected static string $view = 'filament.widgets.land-plots-map';

    protected int | string | array $columnSpan = 'full';

    public function getData()
    {
        $data = LandPlot::where('team_id', Auth::user()->current_team_id)
            ->where('is_active', true)
            ->whereNotNull('polygon_coordinates')
            ->get()
            ->map(function ($plot) {
                $currentCrop = $plot->getCurrentCrop();

                // Parse coordinates - handle both string and array formats
                $coordinates = $plot->polygon_coordinates;
                if (is_string($coordinates)) {
                    try {
                        $coordinates = json_decode($coordinates, true);
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error('Error parsing polygon_coordinates for plot ' . $plot->id, ['error' => $e->getMessage()]);
                        $coordinates = [];
                    }
                }

                $result = [
                    'id' => $plot->id,
                    'name' => $plot->name,
                    'location' => $plot->location,
                    'size_hectares' => $plot->size_hectares,
                    'soil_type' => $plot->soil_type,
                    'coordinates' => $coordinates,
                    'latitude' => $plot->latitude,
                    'longitude' => $plot->longitude,
                    'current_crop' => $currentCrop ? $currentCrop->crop->name : null,
                    'image_path' => $plot->image_path,
                    'is_active' => $plot->is_active,
                ];
                \Illuminate\Support\Facades\Log::info('LandPlotsMapWidget data item:', $result);
                return $result;
            })->toArray();

        \Illuminate\Support\Facades\Log::info('LandPlotsMapWidget full data:', $data);
        return $data;
    }

    public static function getSort(): int
    {
        return 1; // Show at the top of dashboard
    }

    public static function canView(): bool
    {
        return Auth::user()->current_team_id !== null;
    }
}
