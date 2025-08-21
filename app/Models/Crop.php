<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class Crop extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'category',
        'variety',
        'growing_days',
        'planting_season',
        'optimal_planting_start',
        'optimal_planting_end',
        'optimal_harvest_start',
        'optimal_harvest_end',
        'soil_requirements',
        'water_requirements',
        'fertilizer_requirements',
        'expected_yield_per_hectare',
        'yield_unit',
        'image_path',
        'additional_info',
        'is_active',
        'team_id',
    ];

    protected $casts = [
        'additional_info' => 'array',
        'is_active' => 'boolean',
        'expected_yield_per_hectare' => 'decimal:2',
        'optimal_planting_start' => 'date',
        'optimal_planting_end' => 'date',
        'optimal_harvest_start' => 'date',
        'optimal_harvest_end' => 'date',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function cultivationAssignments(): HasMany
    {
        return $this->hasMany(CultivationAssignment::class);
    }

    public function getFullNameAttribute(): string
    {
        $name = $this->name;
        if ($this->variety) {
            $name .= ' (' . $this->variety . ')';
        }
        return $name;
    }

    public function getFormattedYieldAttribute(): string
    {
        if ($this->expected_yield_per_hectare && $this->yield_unit) {
            return number_format($this->expected_yield_per_hectare, 2) . ' ' . $this->yield_unit . '/ha';
        }
        return 'No yield data';
    }

    public function getGrowingPeriodAttribute(): string
    {
        if ($this->growing_days) {
            return $this->growing_days . ' days';
        }
        return 'Unknown';
    }

    public function getPlantingWindowAttribute(): ?string
    {
        if ($this->optimal_planting_start && $this->optimal_planting_end) {
            return $this->optimal_planting_start->format('M j') . ' - ' .
                $this->optimal_planting_end->format('M j');
        }
        return null;
    }

    public function getHarvestWindowAttribute(): ?string
    {
        if ($this->optimal_harvest_start && $this->optimal_harvest_end) {
            return $this->optimal_harvest_start->format('M j') . ' - ' .
                $this->optimal_harvest_end->format('M j');
        }
        return null;
    }

    public function isCurrentlyPlantable(): bool
    {
        if (!$this->optimal_planting_start || !$this->optimal_planting_end) {
            return false;
        }

        $today = Carbon::now();
        $plantingStart = Carbon::createFromFormat('Y-m-d', $today->year . '-' . $this->optimal_planting_start->format('m-d'));
        $plantingEnd = Carbon::createFromFormat('Y-m-d', $today->year . '-' . $this->optimal_planting_end->format('m-d'));

        return $today->between($plantingStart, $plantingEnd);
    }

    public function getTotalPlantedArea(?int $year = null): float
    {
        $year = $year ?? now()->year;

        return $this->cultivationAssignments()
            ->whereHas('cultivationPlan', function ($query) use ($year) {
                $query->where('year', $year);
            })
            ->sum('planned_area') ?? 0;
    }

    protected static function booted()
    {
        static::creating(function ($label) {
            $label->team_id = $label->team_id ?? Auth::user()->currentTeam->id;
        });

        static::updating(function ($label) {
            $label->team_id = $label->team_id ?? Auth::user()->currentTeam->id;
        });
    }
}
