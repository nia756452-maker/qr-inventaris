<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = [
        'item_id',
        'type',
        'tx_date',
        'tx_time',
        'quantity',
        'actor_name',
        'purpose',
        'condition_status',
        'notes',
        'photo_path',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}