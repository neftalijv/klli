<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Community extends Model
{
    protected $fillable = ['name', 'code'];

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function buildings(): HasMany
    {
        return $this->hasMany(Building::class);
    }
}
