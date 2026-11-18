<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductCard extends Model
{
    protected $fillable = ['product_id', 'document_number', 'description', 'quantity_in', 'quantity_out', 'balance','note','type'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
