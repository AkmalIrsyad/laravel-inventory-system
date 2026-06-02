<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $products = Product::with(['category', 'supplier', 'baseUnit'])
            ->when($request->search, function ($q, $s) {
                $q->where('name', 'like', "%$s%")
                  ->orWhere('code', 'like', "%$s%")
                  ->orWhere('barcode', 'like', "%$s%");
            })
            ->when($request->category_id, fn ($q, $c) => $q->where('category_id', $c))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        // Tambahkan current_stock ke setiap produk
        $products->getCollection()->transform(function ($product) {
            $product->current_stock = $product->currentStock();
            $product->is_low_stock  = $product->isLowStock();
            return $product;
        });

        return Inertia::render('Product/Index', [
            'products'   => $products,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'filters'    => $request->only('search', 'category_id'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Product/Form', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'suppliers'  => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'category_id'         => 'required|exists:categories,id',
            'supplier_id'         => 'nullable|exists:suppliers,id',
            'code'                => 'required|string|max:50|unique:products,code',
            'barcode'             => 'nullable|string|max:100|unique:products,barcode',
            'name'                => 'required|string|max:200',
            'description'         => 'nullable|string',
            'min_stock'           => 'required|integer|min:0',
            'units'               => 'required|array|min:1',
            'units.*.unit_name'   => 'required|string|max:20',
            'units.*.conversion_factor' => 'required|numeric|min:0.0001',
            'units.*.is_base_unit'      => 'required|boolean',
            'image'               => 'nullable|image|max:2048',
        ]);

        // Pastikan tepat satu satuan dasar
        $baseCount = collect($request->units)->where('is_base_unit', true)->count();
        if ($baseCount !== 1) {
            return back()->withErrors(['units' => 'Tepat satu satuan harus menjadi satuan dasar.']);
        }

        DB::transaction(function () use ($request) {
            $data = $request->only([
                'category_id', 'supplier_id', 'code', 'barcode',
                'name', 'description', 'min_stock',
            ]);

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('products', 'public');
            }

            $product = Product::create($data);

            foreach ($request->units as $unit) {
                $product->units()->create($unit);
            }
        });

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function show(Product $product): Response
    {
        $product->load(['category', 'supplier', 'units']);
        $product->current_stock = $product->currentStock();
        $product->is_low_stock  = $product->isLowStock();

        $transactions = $product->stockTransactions()
            ->with(['user', 'productUnit'])
            ->latest()
            ->paginate(15);

        return Inertia::render('Product/Show', [
            'product'      => $product,
            'transactions' => $transactions,
        ]);
    }

    public function edit(Product $product): Response
    {
        $product->load('units');

        return Inertia::render('Product/Form', [
            'product'    => $product,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'suppliers'  => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $request->validate([
            'category_id'         => 'required|exists:categories,id',
            'supplier_id'         => 'nullable|exists:suppliers,id',
            'code'                => 'required|string|max:50|unique:products,code,' . $product->id,
            'barcode'             => 'nullable|string|max:100|unique:products,barcode,' . $product->id,
            'name'                => 'required|string|max:200',
            'description'         => 'nullable|string',
            'min_stock'           => 'required|integer|min:0',
            'units'               => 'required|array|min:1',
            'units.*.unit_name'   => 'required|string|max:20',
            'units.*.conversion_factor' => 'required|numeric|min:0.0001',
            'units.*.is_base_unit'      => 'required|boolean',
            'image'               => 'nullable|image|max:2048',
        ]);

        $baseCount = collect($request->units)->where('is_base_unit', true)->count();
        if ($baseCount !== 1) {
            return back()->withErrors(['units' => 'Tepat satu satuan harus menjadi satuan dasar.']);
        }

        DB::transaction(function () use ($request, $product) {
            $data = $request->only([
                'category_id', 'supplier_id', 'code', 'barcode',
                'name', 'description', 'min_stock',
            ]);

            if ($request->hasFile('image')) {
                if ($product->image) {
                    Storage::disk('public')->delete($product->image);
                }
                $data['image'] = $request->file('image')->store('products', 'public');
            }

            $product->update($data);

            // Sync units: hapus lama, buat baru
            $product->units()->delete();
            foreach ($request->units as $unit) {
                $product->units()->create($unit);
            }
        });

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->stockTransactions()->exists()) {
            return back()->with('error', 'Produk tidak bisa dihapus karena sudah memiliki transaksi stok.');
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }
}
