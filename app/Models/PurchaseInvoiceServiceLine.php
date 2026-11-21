<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseInvoiceServiceLine extends Model
{
    protected $fillable = ['purchase_invoice_detail_id', 'service_id', 'service_name', 'qty', 'price', 'total'];

    public function detail(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoiceDetail::class, 'purchase_invoice_detail_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
