<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StrawberryBill extends Model
{
    protected $guarded = [];

    protected $casts = [
        'billing_date' => 'date',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function strawberryTruck(): BelongsTo
    {
        return $this->belongsTo(StrawberryTruck::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StrawberryBillItem::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getBillPriceAttribute(): int
    {
        $grandTotal = (int) $this->grand_total;

        $percentageValue = intval(
            ($this->percentage / 100) * $grandTotal
        );

        $expensesValue = intval($this->expenses ?? 0);
        $freight = intval($this->strawberryTruck?->freight ?? 0);

        return $grandTotal - (
            $freight + $percentageValue + $expensesValue
        );
    }
}
