<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'supplier_id', 'code', 'barcode',
        'name', 'description', 'image', 'min_stock',
    ];

    protected function casts(): array
    {
        return ['min_stock' => 'integer'];
    }

    // -----------------------------------------------
    // Relationships
    // -----------------------------------------------

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class);
    }

    public function baseUnit(): HasOne
    {
        return $this->hasOne(ProductUnit::class)->where('is_base_unit', true);
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    // -----------------------------------------------
    // Stock helpers
    // -----------------------------------------------

    /**
     * Stok terkini diambil dari stock_after transaksi terakhir.
     */
    public function currentStock(): float
    {
        return (float) $this->stockTransactions()
            ->latest('id')
            ->value('stock_after') ?? 0.0;
    }

    /**
     * True jika stok di bawah minimum.
     */
    public function isLowStock(): bool
    {
        return $this->currentStock() < $this->min_stock;
    }
}
