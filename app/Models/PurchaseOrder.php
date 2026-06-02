<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'supplier_id', 'user_id', 'po_number', 'status',
        'order_date', 'expected_date', 'received_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'order_date'    => 'date',
            'expected_date' => 'date',
            'received_date' => 'date',
        ];
    }

    // -----------------------------------------------
    // Relationships
    // -----------------------------------------------

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    // -----------------------------------------------
    // PO Number generator
    // -----------------------------------------------

    /**
     * Generate nomor PO otomatis: PO/YYYY/MM/NNN
     */
    public static function generatePoNumber(): string
    {
        $prefix = 'PO/' . now()->format('Y/m') . '/';
        $last   = static::where('po_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('po_number');

        $seq = $last ? ((int) substr($last, -3)) + 1 : 1;

        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }

    // -----------------------------------------------
    // Status helpers
    // -----------------------------------------------

    public function isDraft(): bool     { return $this->status === 'draft'; }
    public function isOrdered(): bool   { return $this->status === 'ordered'; }
    public function isReceived(): bool  { return $this->status === 'received'; }
    public function isCancelled(): bool { return $this->status === 'cancelled'; }
}
