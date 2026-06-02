<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockTransaction;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        // KPI utama
        $totalProducts  = Product::count();
        $totalSuppliers = \App\Models\Supplier::where('is_active', true)->count();
        $totalTransaksi = StockTransaction::whereDate('transaction_date', today())->count();
        $activePO       = PurchaseOrder::whereIn('status', ['draft', 'ordered', 'partial'])->count();

        // Produk stok menipis: ambil semua produk lalu filter via helper
        $lowStockProducts = Product::with(['category', 'baseUnit'])
            ->get()
            ->filter(fn ($p) => $p->isLowStock())
            ->map(fn ($p) => [
                'id'           => $p->id,
                'code'         => $p->code,
                'name'         => $p->name,
                'category'     => $p->category?->name,
                'current_stock'=> $p->currentStock(),
                'min_stock'    => $p->min_stock,
                'unit'         => $p->baseUnit?->unit_name,
            ])
            ->values();

        // PO aktif terbaru
        $recentPO = PurchaseOrder::with('supplier')
            ->whereIn('status', ['draft', 'ordered', 'partial'])
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($po) => [
                'id'         => $po->id,
                'po_number'  => $po->po_number,
                'supplier'   => $po->supplier->name,
                'status'     => $po->status,
                'order_date' => $po->order_date->format('d/m/Y'),
            ]);

        // Transaksi 7 hari terakhir (untuk mini chart)
        $weeklyActivity = StockTransaction::selectRaw(
            'DATE(transaction_date) as date,
             SUM(CASE WHEN type = "in" THEN quantity ELSE 0 END) as total_in,
             SUM(CASE WHEN type = "out" THEN quantity ELSE 0 END) as total_out'
        )
            ->whereBetween('transaction_date', [now()->subDays(6), now()])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => [
                'total_products'  => $totalProducts,
                'total_suppliers' => $totalSuppliers,
                'total_transaksi' => $totalTransaksi,
                'active_po'       => $activePO,
                'low_stock_count' => $lowStockProducts->count(),
            ],
            'lowStockProducts' => $lowStockProducts,
            'recentPO'         => $recentPO,
            'weeklyActivity'   => $weeklyActivity,
        ]);
    }
}
