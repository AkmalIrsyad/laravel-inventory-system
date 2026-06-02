<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockTransaction;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $orders = PurchaseOrder::with('supplier', 'user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('PurchaseOrder/Index', [
            'orders'    => $orders,
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters'   => $request->only('status', 'supplier_id'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('PurchaseOrder/Form', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products'  => Product::with('units')->orderBy('name')->get(),
            'po_number' => PurchaseOrder::generatePoNumber(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'supplier_id'              => 'required|exists:suppliers,id',
            'order_date'               => 'required|date',
            'expected_date'            => 'nullable|date|after_or_equal:order_date',
            'notes'                    => 'nullable|string',
            'items'                    => 'required|array|min:1',
            'items.*.product_id'       => 'required|exists:products,id',
            'items.*.product_unit_id'  => 'required|exists:product_units,id',
            'items.*.quantity_ordered' => 'required|numeric|min:0.01',
            'items.*.unit_price'       => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $po = PurchaseOrder::create([
                'supplier_id'  => $request->supplier_id,
                'user_id'      => auth()->id(),
                'po_number'    => PurchaseOrder::generatePoNumber(),
                'status'       => 'draft',
                'order_date'   => $request->order_date,
                'expected_date'=> $request->expected_date,
                'notes'        => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $po->items()->create([
                    'product_id'       => $item['product_id'],
                    'product_unit_id'  => $item['product_unit_id'],
                    'quantity_ordered' => $item['quantity_ordered'],
                    'quantity_received'=> 0,
                    'unit_price'       => $item['unit_price'] ?? 0,
                ]);
            }
        });

        return redirect()->route('purchase-orders.index')
            ->with('success', 'Purchase Order berhasil dibuat.');
    }

    public function show(PurchaseOrder $purchaseOrder): Response
    {
        $purchaseOrder->load(['supplier', 'user', 'items.product', 'items.productUnit']);

        return Inertia::render('PurchaseOrder/Show', [
            'order' => $purchaseOrder,
        ]);
    }

    public function edit(PurchaseOrder $purchaseOrder): Response
    {
        if (!$purchaseOrder->isDraft()) {
            return redirect()->route('purchase-orders.show', $purchaseOrder)
                ->with('error', 'Hanya PO berstatus draft yang bisa diedit.');
        }

        $purchaseOrder->load('items.product', 'items.productUnit');

        return Inertia::render('PurchaseOrder/Form', [
            'order'     => $purchaseOrder,
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products'  => Product::with('units')->orderBy('name')->get(),
            'po_number' => $purchaseOrder->po_number,
        ]);
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if (!$purchaseOrder->isDraft()) {
            return back()->with('error', 'Hanya PO berstatus draft yang bisa diedit.');
        }

        $request->validate([
            'supplier_id'              => 'required|exists:suppliers,id',
            'order_date'               => 'required|date',
            'expected_date'            => 'nullable|date|after_or_equal:order_date',
            'notes'                    => 'nullable|string',
            'items'                    => 'required|array|min:1',
            'items.*.product_id'       => 'required|exists:products,id',
            'items.*.product_unit_id'  => 'required|exists:product_units,id',
            'items.*.quantity_ordered' => 'required|numeric|min:0.01',
            'items.*.unit_price'       => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $purchaseOrder) {
            $purchaseOrder->update([
                'supplier_id'  => $request->supplier_id,
                'order_date'   => $request->order_date,
                'expected_date'=> $request->expected_date,
                'notes'        => $request->notes,
            ]);

            $purchaseOrder->items()->delete();

            foreach ($request->items as $item) {
                $purchaseOrder->items()->create([
                    'product_id'       => $item['product_id'],
                    'product_unit_id'  => $item['product_unit_id'],
                    'quantity_ordered' => $item['quantity_ordered'],
                    'quantity_received'=> 0,
                    'unit_price'       => $item['unit_price'] ?? 0,
                ]);
            }
        });

        return redirect()->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Purchase Order berhasil diperbarui.');
    }

    /**
     * Ubah status PO: draft → ordered
     */
    public function confirm(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if (!$purchaseOrder->isDraft()) {
            return back()->with('error', 'PO sudah tidak berstatus draft.');
        }

        $purchaseOrder->update(['status' => 'ordered']);

        return back()->with('success', 'PO berhasil dikonfirmasi ke supplier.');
    }

    /**
     * Penerimaan barang → update stok + ubah status
     */
    public function receive(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if (!in_array($purchaseOrder->status, ['ordered', 'partial'])) {
            return back()->with('error', 'PO tidak bisa diterima pada status ini.');
        }

        $request->validate([
            'items'                       => 'required|array',
            'items.*.id'                  => 'required|exists:purchase_order_items,id',
            'items.*.quantity_received'   => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $purchaseOrder) {
            foreach ($request->items as $itemData) {
                $item = PurchaseOrderItem::findOrFail($itemData['id']);
                $qtyReceived = (float) $itemData['quantity_received'];

                if ($qtyReceived <= 0) continue;

                $product     = $item->product;
                $stockBefore = $product->currentStock();
                $stockAfter  = $stockBefore + $qtyReceived;

                // Catat transaksi stok
                StockTransaction::create([
                    'product_id'       => $item->product_id,
                    'product_unit_id'  => $item->product_unit_id,
                    'user_id'          => auth()->id(),
                    'reference_id'     => $purchaseOrder->id,
                    'reference_type'   => 'purchase_order',
                    'type'             => 'in',
                    'quantity'         => $qtyReceived,
                    'stock_before'     => $stockBefore,
                    'stock_after'      => $stockAfter,
                    'notes'            => 'Penerimaan dari PO: ' . $purchaseOrder->po_number,
                    'transaction_date' => today(),
                ]);

                $item->increment('quantity_received', $qtyReceived);
            }

            // Update status PO
            $purchaseOrder->refresh();
            $allReceived = $purchaseOrder->items->every(
                fn ($i) => $i->quantity_received >= $i->quantity_ordered
            );

            $purchaseOrder->update([
                'status'        => $allReceived ? 'received' : 'partial',
                'received_date' => $allReceived ? today() : null,
            ]);
        });

        return back()->with('success', 'Penerimaan barang berhasil dicatat dan stok diperbarui.');
    }

    public function destroy(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if (!$purchaseOrder->isDraft()) {
            return back()->with('error', 'Hanya PO berstatus draft yang bisa dihapus.');
        }

        $purchaseOrder->delete();

        return redirect()->route('purchase-orders.index')
            ->with('success', 'Purchase Order berhasil dihapus.');
    }
}
