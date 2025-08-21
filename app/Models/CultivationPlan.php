<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class CultivationPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'year',
        'status',
        'plan_start_date',
        'plan_end_date',
        'total_planned_area',
        'notes',
        'team_id',
    ];

    protected $casts = [
        'notes' => 'array',
        'total_planned_area' => 'decimal:2',
        'plan_start_date' => 'date',
        'plan_end_date' => 'date',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function cultivationAssignments(): HasMany
    {
        return $this->hasMany(CultivationAssignment::class);
    }

    public function getFormattedNameAttribute(): string
    {
        return $this->name . ' (' . $this->year . ')';
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'gray',
            'active' => 'green',
            'completed' => 'blue',
            'archived' => 'yellow',
            default => 'gray'
        };
    }

    public function getStatusIconAttribute(): string
    {
        return match ($this->status) {
            'draft' => '📝',
            'active' => '🌱',
            'completed' => '✅',
            'archived' => '📦',
            default => '❓'
        };
    }

    public function getTotalAssignedAreaAttribute(): float
    {
        return $this->cultivationAssignments->sum('planned_area') ?? 0;
    }

    public function getUnassignedAreaAttribute(): float
    {
        return max(0, $this->total_planned_area - $this->getTotalAssignedAreaAttribute());
    }

    public function getCompletionPercentageAttribute(): float
    {
        if (!$this->total_planned_area || $this->total_planned_area == 0) {
            return 0;
        }

        return min(100, ($this->getTotalAssignedAreaAttribute() / $this->total_planned_area) * 100);
    }

    public function getCropDiversityAttribute(): int
    {
        return $this->cultivationAssignments()
            ->distinct('crop_id')
            ->count();
    }

    public function getActivePlotsAttribute(): int
    {
        return $this->cultivationAssignments()
            ->distinct('land_plot_id')
            ->count();
    }

    public function canBeActivated(): bool
    {
        return $this->status === 'draft' &&
            $this->cultivationAssignments()->exists();
    }

    public function activate(): bool
    {
        if (!$this->canBeActivated()) {
            return false;
        }

        // Deactivate other plans for the same year
        static::where('user_id', $this->user_id)
            ->where('year', $this->year)
            ->where('id', '!=', $this->id)
            ->update(['status' => 'archived']);

        $this->update(['status' => 'active']);
        return true;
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
