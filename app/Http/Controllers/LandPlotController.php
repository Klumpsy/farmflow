<?php

// app/Http/Controllers/LandPlotController.php
namespace App\Http\Controllers;

use App\Models\LandPlot;
use Illuminate\Http\Request;

class LandPlotController extends Controller
{
    public function index()
    {
        $landplots = LandPlot::all();
        return response()->json($landplots);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'size_hectares' => 'nullable|numeric',
            'soil_type' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'polygon_coordinates' => 'required|array',
            'image_path' => 'nullable|string',
            'additional_info' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $landplot = LandPlot::create($validated);

        return response()->json($landplot);
    }

    public function destroy($id)
    {
        $landplot = LandPlot::find($id);

        if (!$landplot) {
            return response()->json(['error' => 'Perceel niet gevonden'], 404);
        }

        $landplot->delete();
        return response()->json(['message' => 'Perceel succesvol verwijderd']);
    }
}
