<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransaction extends Model
{
    protected $fillable = [
        'product_id', 'product_unit_id', 'user_id',
        'reference_id', 'reference_type',
        'type', 'quantity', 'stock_before', 'stock_after',
        'notes', 'transaction_date',
    ];

    protected function casts(): array
    {
        return [
            'quantity'         => 'float',
            'stock_before'     => 'float',
            'stock_after'      => 'float',
            'transaction_date' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
