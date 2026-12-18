<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Misión recogida por un jugador en un periodo (v0.6/45). */
class MissionClaim extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'mission', 'period', 'claimed_at'];

    protected function casts(): array
    {
        return ['claimed_at' => 'datetime'];
    }
}
