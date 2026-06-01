<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    protected $fillable = ['community_id', 'code', 'name', 'sort_order'];

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class, 'building_code', 'code')
            ->where('community_id', $this->community_id);
    }
}
