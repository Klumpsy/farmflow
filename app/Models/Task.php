<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class Task extends Model
{
    protected $fillable = [
        'team_id',
        'assigned_user_id',
        'label_id',
        'title',
        'description',
        'priority',
        'status',
        'expected_hours',
        'images',
    ];

    protected $casts = [
        'images' => 'array',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function label(): BelongsTo
    {
        return $this->belongsTo(Label::class);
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
