<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $fillable = ['community_id', 'building_code', 'unit_code', 'floor_label', 'sort_order'];

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
