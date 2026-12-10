<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConsumableItem extends Model
{
    protected $fillable = ['name', 'unit', 'current_stock'];

    public function entries(): HasMany
    {
        return $this->hasMany(ConsumableEntry::class)->latest('entry_date')->latest('id');
    }
}