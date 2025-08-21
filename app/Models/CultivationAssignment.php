<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class CultivationAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'cultivation_plan_id',
        'land_plot_id',
        'crop_id',
        'planned_area',
        'planned_planting_date',
        'planned_harvest_date',
        'actual_planting_date',
        'actual_harvest_date',
        'actual_yield',
        'yield_unit',
        'status',
        'notes',
        'additional_data',
    ];

    protected $casts = [
        'additional_data' => 'array',
        'planned_area' => 'decimal:2',
        'actual_yield' => 'decimal:2',
        'planned_planting_date' => 'date',
        'planned_harvest_date' => 'date',
        'actual_planting_date' => 'date',
        'actual_harvest_date' => 'date',
    ];

    public function cultivationPlan(): BelongsTo
    {
        return $this->belongsTo(CultivationPlan::class);
    }

    public function landPlot(): BelongsTo
    {
        return $this->belongsTo(LandPlot::class);
    }

    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class);
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'planned' => 'gray',
            'planted' => 'blue',
            'growing' => 'green',
            'harvested' => 'emerald',
            'failed' => 'red',
            default => 'gray'
        };
    }

    public function getStatusIconAttribute(): string
    {
        return match ($this->status) {
            'planned' => '📋',
            'planted' => '🌱',
            'growing' => '🌿',
            'harvested' => '🌾',
            'failed' => '❌',
            default => '❓'
        };
    }

    public function getFormattedAreaAttribute(): string
    {
        if ($this->planned_area) {
            return number_format($this->planned_area, 2) . ' ha';
        }
        return 'Area not set';
    }

    public function getPlannedYieldAttribute(): ?float
    {
        if ($this->planned_area && $this->crop && $this->crop->expected_yield_per_hectare) {
            return $this->planned_area * $this->crop->expected_yield_per_hectare;
        }
        return null;
    }

    public function getFormattedPlannedYieldAttribute(): string
    {
        $yield = $this->getPlannedYieldAttribute();
        if ($yield && $this->crop && $this->crop->yield_unit) {
            return number_format($yield, 2) . ' ' . $this->crop->yield_unit;
        }
        return 'No yield estimate';
    }

    public function getFormattedActualYieldAttribute(): string
    {
        if ($this->actual_yield && $this->yield_unit) {
            return number_format($this->actual_yield, 2) . ' ' . $this->yield_unit;
        }
        return 'Not harvested yet';
    }

    public function getYieldEfficiencyAttribute(): ?float
    {
        $planned = $this->getPlannedYieldAttribute();
        if ($planned && $this->actual_yield && $planned > 0) {
            return ($this->actual_yield / $planned) * 100;
        }
        return null;
    }

    public function getDaysToPlantingAttribute(): ?int
    {
        if ($this->planned_planting_date) {
            return Carbon::now()->diffInDays($this->planned_planting_date, false);
        }
        return null;
    }

    public function getDaysToHarvestAttribute(): ?int
    {
        if ($this->planned_harvest_date) {
            return Carbon::now()->diffInDays($this->planned_harvest_date, false);
        }
        return null;
    }

    public function isOverdue(): bool
    {
        return match ($this->status) {
            'planned' => $this->planned_planting_date && Carbon::now()->gt($this->planned_planting_date),
            'planted', 'growing' => $this->planned_harvest_date && Carbon::now()->gt($this->planned_harvest_date),
            default => false
        };
    }

    public function canBePlanted(): bool
    {
        return $this->status === 'planned' &&
            $this->planned_planting_date &&
            Carbon::now()->gte($this->planned_planting_date->subDays(7)); // Allow 7 days early
    }

    public function canBeHarvested(): bool
    {
        return in_array($this->status, ['planted', 'growing']) &&
            $this->planned_harvest_date &&
            Carbon::now()->gte($this->planned_harvest_date->subDays(3)); // Allow 3 days early
    }

    public function markAsPlanted(Carbon|null $date): void
    {
        $this->update([
            'status' => 'planted',
            'actual_planting_date' => $date ?? Carbon::now(),
        ]);
    }

    public function markAsHarvested(float $yield, string $unit, Carbon|null $date): void
    {
        $this->update([
            'status' => 'harvested',
            'actual_harvest_date' => $date ?? Carbon::now(),
            'actual_yield' => $yield,
            'yield_unit' => $unit,
        ]);
    }
}
