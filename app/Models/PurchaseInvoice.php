<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseInvoice extends Model
{
    protected $fillable = ['supplier_id', 'entag_status_purchase','representative_id', 
    'total_cost','price_befor','price_after',
    'invoice_number', 'stock_id', 'invoice_date', 'sub_total_amount', 'discount_amount', 'tax_amount', 'tax_status', 'total_amount', 'status', 'cash_name', 'bank_name', 'cash_amount_total', 'bank_amount_total', 'process_no','deferend_amount','branch_id','invoice_status','user_id', 'base_currency_id', 'currency_id', 'exchange_rate', 'usd_rate', 'total_original'];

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

    public function supplier()
    {
        return $this->belongsTo(Tree4::class , 'supplier_id');
    }
    
    public function details(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceDetail::class,'purchase_invoice_id');
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }

    public function restrictions(): HasMany
    {
        return $this->hasMany(Restriction::class);
    }

    public function returnInvoice()
    {
        return $this->hasOne(PurchaseInvoiceReturn::class);
    }
    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }     
}
