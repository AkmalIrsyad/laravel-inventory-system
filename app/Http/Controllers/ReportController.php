<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    /**
     * Laporan stok saat ini semua produk.
     */
    public function stock(Request $request): Response
    {
        $products = Product::with(['category', 'supplier', 'baseUnit'])
            ->when($request->category_id, fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->low_stock, fn ($q) => $q->whereHas('stockTransactions'))
            ->orderBy('name')
            ->get()
            ->map(function ($p) {
                return [
                    'id'            => $p->id,
                    'code'          => $p->code,
                    'name'          => $p->name,
                    'category'      => $p->category?->name,
                    'supplier'      => $p->supplier?->name,
                    'unit'          => $p->baseUnit?->unit_name,
                    'current_stock' => $p->currentStock(),
                    'min_stock'     => $p->min_stock,
                    'is_low_stock'  => $p->isLowStock(),
                ];
            })
            ->when($request->low_stock, fn ($c) => $c->filter(fn ($p) => $p['is_low_stock']))
            ->values();

        return Inertia::render('Report/Stock', [
            'products'   => $products,
            'categories' => \App\Models\Category::orderBy('name')->get(['id', 'name']),
            'filters'    => $request->only('category_id', 'low_stock'),
        ]);
    }

    /**
     * Laporan mutasi stok per periode.
     */
    public function mutations(Request $request): Response
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
        ]);

        $dateFrom = $request->date_from ?? now()->startOfMonth()->toDateString();
        $dateTo   = $request->date_to   ?? now()->toDateString();

        $transactions = StockTransaction::with(['product', 'productUnit', 'user'])
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Report/Mutations', [
            'transactions' => $transactions,
            'products'     => Product::orderBy('name')->get(['id', 'name', 'code']),
            'filters'      => array_merge(
                $request->only('product_id', 'type'),
                ['date_from' => $dateFrom, 'date_to' => $dateTo]
            ),
        ]);
    }

    /**
     * Export laporan mutasi ke CSV.
     */
    public function export(Request $request): HttpResponse
    {
        $dateFrom = $request->date_from ?? now()->startOfMonth()->toDateString();
        $dateTo   = $request->date_to   ?? now()->toDateString();

        $transactions = StockTransaction::with(['product', 'productUnit', 'user'])
            ->whereBetween('transaction_date', [$dateFrom, $dateTo])
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $rows   = [];
        $rows[] = ['Tanggal', 'Kode Produk', 'Nama Produk', 'Tipe', 'Satuan', 'Qty', 'Stok Sebelum', 'Stok Sesudah', 'Catatan', 'Oleh'];

        foreach ($transactions as $t) {
            $rows[] = [
                $t->transaction_date->format('d/m/Y'),
                $t->product->code,
                $t->product->name,
                strtoupper($t->type),
                $t->productUnit->unit_name,
                $t->quantity,
                $t->stock_before,
                $t->stock_after,
                $t->notes ?? '-',
                $t->user->name,
            ];
        }

        $csv      = implode("\n", array_map(fn ($r) => implode(',', array_map(
            fn ($c) => '"' . str_replace('"', '""', $c) . '"', $r
        )), $rows));
        $filename = "mutasi_stok_{$dateFrom}_{$dateTo}.csv";

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
