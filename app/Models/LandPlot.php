<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class LandPlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'size_hectares',
        'soil_type',
        'location',
        'latitude',
        'longitude',
        'polygon_coordinates',
        'image_path',
        'additional_info',
        'is_active',
        'team_id',
    ];

    protected $casts = [
        'additional_info' => 'array',
        'polygon_coordinates' => 'array',
        'is_active' => 'boolean',
        'size_hectares' => 'decimal:2',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];


    public function farm(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function cultivationAssignments(): HasMany
    {
        return $this->hasMany(CultivationAssignment::class);
    }

    public function getCurrentCrop(?int $year = null): ?CultivationAssignment
    {
        $year = $year ?? now()->year;

        return $this->cultivationAssignments()
            ->whereHas('cultivationPlan', function ($query) use ($year) {
                $query->where('year', $year)
                    ->where('status', 'active');
            })
            ->first();
    }

    public function getCropHistory(): HasMany
    {
        return $this->cultivationAssignments()
            ->with(['crop', 'cultivationPlan'])
            ->orderBy('created_at', 'desc');
    }

    public function getFormattedSizeAttribute(): string
    {
        return number_format($this->size_hectares, 2) . ' ha';
    }

    public function getCoordinatesAttribute(): ?string
    {
        if ($this->latitude && $this->longitude) {
            return $this->latitude . ', ' . $this->longitude;
        }
        return null;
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
