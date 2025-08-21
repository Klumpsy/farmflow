<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class Label extends Model
{
    protected $fillable = [
        'team_id',
        'name',
        'color',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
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
