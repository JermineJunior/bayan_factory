<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseInvoiceReturn extends Model
{
    protected $fillable = ['supplier_id', 'user_id', 'invoice_date', 'invoice_number', 'stock_id', 'total_amount', 'sub_total_amount', 'tax_amount', 'tax_status', 'discount_amount', 'status', 'bank_name', 'cash_name', 'cash_amount_total', 'bank_amount_total', 'process_no', 'deferend_amount','branch_id', 'invoice_status', 'base_currency_id', 'currency_id', 'exchange_rate', 'usd_rate', 'total_original'];

    protected $casts = [
        'exchange_rate' => 'decimal:8',
        'usd_rate' => 'decimal:8',
        'total_original' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $invoice) {
            $baseId = Currency::base()?->id;

            if ($baseId !== null) {
                $invoice->base_currency_id ??= $baseId;
                $invoice->currency_id ??= $baseId;
            }

            $invoice->exchange_rate ??= 1;
            $invoice->total_original ??= $invoice->total_amount;
        });
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PurchaseReturnDetail::class, 'purchase_invoice_return_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Tree4::class,'supplier_id');
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }

    public function restrictions(): HasMany
    {
        return $this->hasMany(Restriction::class);
    }
    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }      
}
