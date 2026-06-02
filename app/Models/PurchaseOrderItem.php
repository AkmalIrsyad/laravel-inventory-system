<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id', 'product_id', 'product_unit_id',
        'quantity_ordered', 'quantity_received', 'unit_price',
    ];

    protected function casts(): array
    {
        return [
            'quantity_ordered'  => 'float',
            'quantity_received' => 'float',
            'unit_price'        => 'float',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    /**
     * Sisa quantity yang belum diterima.
     */
    public function remainingQuantity(): float
    {
        return $this->quantity_ordered - $this->quantity_received;
    }
}
