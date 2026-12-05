<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RunEvent extends Model
{
    protected $fillable = [
    'spot_id', 'host_id', 'title', 'starts_at',
    'distance_km', 'pace', 'route_desc', 'route_points', 'max_participants',
];

protected $casts = [
    'starts_at' => 'datetime',
    'route_points' => 'array',
];


public function spot()
{
    return $this->belongsTo(Spot::class);
}

public function host()
{
    return $this->belongsTo(User::class, 'host_id');
}

public function participants()
{
    return $this->belongsToMany(User::class, 'run_event_user')->withTimestamps();
}
}
