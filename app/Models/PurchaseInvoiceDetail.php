<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseInvoiceDetail extends Model
{
    protected $fillable = [
        'purchase_invoice_id',
        'product_id',
        'unit_id',
        'qty',
        'bounce',
        'expire_date',
        'price',
        'row_sub_total',
        'materials_cost',
        'services_cost',
        'total_cost',
        'unit_cost',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    public function serviceLines(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceServiceLine::class, 'purchase_invoice_detail_id');
    }
}
