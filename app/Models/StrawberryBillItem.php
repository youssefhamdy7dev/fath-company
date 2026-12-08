<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StrawberryBillItem extends Model
{
    protected $guarded = [];

    public function strawberryBill(): BelongsTo
    {
        return $this->belongsTo(StrawberryBill::class);
    }
}
