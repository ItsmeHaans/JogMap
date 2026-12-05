<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Spot extends Model
{
protected $fillable = ['name', 'description', 'lat', 'lng', 'is_favorite'];    

public function runEvents()
{
    return $this->hasMany(RunEvent::class);
}
}
