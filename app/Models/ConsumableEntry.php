<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsumableEntry extends Model
{
    protected $fillable = ['consumable_item_id', 'mode', 'entry_date', 'quantity', 'notes'];

    public function consumableItem(): BelongsTo
    {
        return $this->belongsTo(ConsumableItem::class);
    }
}