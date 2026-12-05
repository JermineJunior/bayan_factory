<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Restriction extends Model
{
    protected $fillable = ['tree4_id', 'tree4_code', 'madin', 'dain', 'date', 'node', 'constant_number', 'type', 'sales_invoice_id', 'user_id', 'expense_id', 'revenue_id', 'sale_invoice_id', 'purchase_invoice_id', 'sale_invoice_return_id ', 'purchase_invoice_return_id', 'branch_id', 'base_currency_id', 'currency_id', 'exchange_rate', 'madin_original', 'dain_original'];

    protected $casts = [
        'exchange_rate' => 'decimal:8',
        'madin_original' => 'decimal:2',
        'dain_original' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Restriction $restriction) {
            $baseId = Currency::base()?->id;

            if ($baseId !== null) {
                $restriction->base_currency_id ??= $baseId;
                $restriction->currency_id ??= $baseId;
            }

            $restriction->exchange_rate ??= 1;
            $restriction->madin_original ??= $restriction->madin ?? 0;
            $restriction->dain_original ??= $restriction->dain ?? 0;
        });
    }

    public function tree4(): BelongsTo
    {
        return $this->belongsTo(Tree4::class, 'tree4_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    public function baseCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'base_currency_id');
    }
}
