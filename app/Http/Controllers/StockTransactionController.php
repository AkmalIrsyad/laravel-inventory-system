<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StockTransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $transactions = StockTransaction::with(['product', 'productUnit', 'user'])
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->date_from, fn ($q, $d) => $q->whereDate('transaction_date', '>=', $d))
            ->when($request->date_to,   fn ($q, $d) => $q->whereDate('transaction_date', '<=', $d))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('StockTransaction/Index', [
            'transactions' => $transactions,
            'products'     => Product::orderBy('name')->get(['id', 'name', 'code']),
            'filters'      => $request->only('product_id', 'type', 'date_from', 'date_to'),
        ]);
    }

    public function create(Request $request): Response
    {
        // Jika ada barcode/code query → pre-fill produk
        $product = null;
        if ($request->barcode) {
            $product = Product::with('units')
                ->where('barcode', $request->barcode)
                ->orWhere('code', $request->barcode)
                ->first();

            if ($product) {
                $product->current_stock = $product->currentStock();
            }
        }

        $products = Product::with('units')->orderBy('name')->get()->map(function ($p) {
            $p->current_stock = $p->currentStock();
            return $p;
        });

        return Inertia::render('StockTransaction/Create', [
            'products'     => $products,
            'preselected'  => $product,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'product_id'      => 'required|exists:products,id',
            'product_unit_id' => 'required|exists:product_units,id',
            'type'            => 'required|in:in,out,adjustment',
            'quantity'        => 'required|numeric|min:0.01',
            'notes'           => 'nullable|string',
            'transaction_date'=> 'required|date',
        ]);

        DB::transaction(function () use ($request) {
            $product     = Product::findOrFail($request->product_id);
            $stockBefore = $product->currentStock();

            // Hitung stock_after berdasarkan tipe
            $qty = (float) $request->quantity;
            $stockAfter = match ($request->type) {
                'in'         => $stockBefore + $qty,
                'out'        => $stockBefore - $qty,
                'adjustment' => $qty,  // adjustment = set ke nilai tertentu
            };

            if ($stockAfter < 0) {
                throw new \Exception('Stok tidak boleh minus.');
            }

            StockTransaction::create([
                'product_id'       => $request->product_id,
                'product_unit_id'  => $request->product_unit_id,
                'user_id'          => auth()->id(),
                'type'             => $request->type,
                'quantity'         => $qty,
                'stock_before'     => $stockBefore,
                'stock_after'      => $stockAfter,
                'notes'            => $request->notes,
                'transaction_date' => $request->transaction_date,
            ]);
        });

        return redirect()->route('stock-transactions.index')
            ->with('success', 'Transaksi stok berhasil dicatat.');
    }
}
