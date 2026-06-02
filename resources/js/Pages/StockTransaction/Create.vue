<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';

const props = defineProps<{
    products: Array<{
        id: number;
        code: string;
        barcode: string | null;
        name: string;
        current_stock: number;
        units: Array<{
            id: number;
            unit_name: string;
            conversion_factor: number;
            is_base_unit: boolean;
        }>;
    }>;
    preselected: {
        id: number;
        code: string;
        barcode: string | null;
        name: string;
        current_stock: number;
        units: Array<{
            id: number;
            unit_name: string;
            conversion_factor: number;
            is_base_unit: boolean;
        }>;
    } | null;
}>();

const barcodeQuery = ref('');
const barcodeInput = ref<HTMLInputElement | null>(null);

const form = useForm({
    product_id: '',
    product_unit_id: '',
    type: 'in',
    quantity: 1,
    notes: '',
    transaction_date: new Date().toISOString().split('T')[0],
});

// Auto-focus on barcode scan input on load
onMounted(() => {
    barcodeInput.value?.focus();
    if (props.preselected) {
        selectProduct(props.preselected);
    }
});

const selectedProduct = computed(() => {
    return props.products.find(p => p.id === Number(form.product_id)) || null;
});

const availableUnits = computed(() => {
    return selectedProduct.value?.units || [];
});

const selectedUnit = computed(() => {
    return availableUnits.value.find(u => u.id === Number(form.product_unit_id)) || null;
});

// Watch product change to reset unit to base unit
watch(selectedProduct, (newProduct) => {
    if (newProduct) {
        const baseUnit = newProduct.units.find(u => u.is_base_unit);
        form.product_unit_id = baseUnit ? String(baseUnit.id) : '';
    } else {
        form.product_unit_id = '';
    }
});

// Computed stock projection
const stockProjection = computed(() => {
    if (!selectedProduct.value || !selectedUnit.value) return null;

    const currentBase = selectedProduct.value.current_stock;
    const factor = selectedUnit.value.conversion_factor;
    const qtyBase = form.quantity * factor;

    if (form.type === 'in') {
        return currentBase + qtyBase;
    } else if (form.type === 'out') {
        return currentBase - qtyBase;
    } else if (form.type === 'adjustment') {
        return qtyBase; // Adjustment sets directly
    }
    return null;
});

function scanBarcode() {
    if (!barcodeQuery.value.trim()) return;

    // Search product by barcode or code locally
    const term = barcodeQuery.value.toLowerCase().trim();
    const matched = props.products.find(p => 
        (p.barcode && p.barcode.toLowerCase() === term) || 
        p.code.toLowerCase() === term
    );

    if (matched) {
        selectProduct(matched);
        barcodeQuery.value = '';
    } else {
        // Fallback: search via server request to fetch fresh database entries
        router.reload({
            data: { barcode: barcodeQuery.value },
            only: ['preselected'],
            onSuccess: () => {
                if (props.preselected) {
                    selectProduct(props.preselected);
                    barcodeQuery.value = '';
                } else {
                    alert('Produk tidak ditemukan untuk kode/barcode: ' + barcodeQuery.value);
                }
            }
        });
    }
}

function selectProduct(product: any) {
    form.product_id = String(product.id);
    const base = product.units.find((u: any) => u.is_base_unit);
    form.product_unit_id = base ? String(base.id) : '';
}

function submit() {
    if (form.type === 'out' && stockProjection.value !== null && stockProjection.value < 0) {
        alert('Gagal: Stok tidak boleh minus setelah transaksi.');
        return;
    }
    form.post(route('stock-transactions.store'));
}
</script>

<template>
    <Head title="Catat Transaksi Stok" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('stock-transactions.index')" class="text-slate-500 hover:text-slate-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </Link>
                <h2 class="text-xl font-semibold leading-tight text-slate-800">
                    Catat Transaksi Stok
                </h2>
            </div>
        </template>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 max-w-5xl">
            <!-- Form Input (Kiri) -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm lg:col-span-2 space-y-5">
                <!-- Barcode Scan Area -->
                <div class="bg-slate-50 p-4 rounded-lg border border-slate-200">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Scan Barcode / Kode SKU</label>
                    <div class="flex gap-2">
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                                <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h.01M16 12h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                            <input
                                ref="barcodeInput"
                                type="text"
                                v-model="barcodeQuery"
                                @keyup.enter="scanBarcode"
                                placeholder="Scan dengan scanner hardware atau ketik di sini..."
                                class="w-full rounded-lg border-slate-200 pl-10 text-sm focus:border-indigo-500 focus:ring-indigo-500 bg-white"
                            />
                        </div>
                        <button
                            type="button"
                            @click="scanBarcode"
                            class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors"
                        >
                            Cari
                        </button>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Product Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Pilih Produk Secara Manual</label>
                        <select
                            v-model="form.product_id"
                            required
                            class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="" disabled>-- Pilih Produk --</option>
                            <option v-for="p in products" :key="p.id" :value="p.id">
                                [{{ p.code }}] {{ p.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.product_id" class="mt-1 text-xs text-rose-600">{{ form.errors.product_id }}</p>
                    </div>

                    <!-- Type of Transaction -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Jenis Gerakan Stok</label>
                        <div class="grid grid-cols-3 gap-3">
                            <label
                                :class="[
                                    'flex flex-col items-center justify-center p-3 rounded-lg border text-center cursor-pointer transition-all',
                                    form.type === 'in' ? 'bg-emerald-50 border-emerald-500 text-emerald-700 font-bold' : 'bg-white border-slate-200 text-slate-500 hover:bg-slate-50'
                                ]"
                            >
                                <input type="radio" value="in" v-model="form.type" class="sr-only" />
                                <span class="text-sm">Barang Masuk (IN)</span>
                            </label>
                            <label
                                :class="[
                                    'flex flex-col items-center justify-center p-3 rounded-lg border text-center cursor-pointer transition-all',
                                    form.type === 'out' ? 'bg-rose-50 border-rose-500 text-rose-700 font-bold' : 'bg-white border-slate-200 text-slate-500 hover:bg-slate-50'
                                ]"
                            >
                                <input type="radio" value="out" v-model="form.type" class="sr-only" />
                                <span class="text-sm">Barang Keluar (OUT)</span>
                            </label>
                            <label
                                :class="[
                                    'flex flex-col items-center justify-center p-3 rounded-lg border text-center cursor-pointer transition-all',
                                    form.type === 'adjustment' ? 'bg-amber-50 border-amber-500 text-amber-700 font-bold' : 'bg-white border-slate-200 text-slate-500 hover:bg-slate-50'
                                ]"
                            >
                                <input type="radio" value="adjustment" v-model="form.type" class="sr-only" />
                                <span class="text-sm">Penyesuaian (ADJUST)</span>
                            </label>
                        </div>
                        <p v-if="form.errors.type" class="mt-1 text-xs text-rose-600">{{ form.errors.type }}</p>
                    </div>

                    <!-- Qty & Unit selection -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Kuantitas</label>
                            <input
                                type="number"
                                step="0.01"
                                v-model.number="form.quantity"
                                required
                                min="0.01"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <p v-if="form.errors.quantity" class="mt-1 text-xs text-rose-600">{{ form.errors.quantity }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Satuan</label>
                            <select
                                v-model="form.product_unit_id"
                                required
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                :disabled="!form.product_id"
                            >
                                <option value="" disabled>-- Pilih Satuan --</option>
                                <option v-for="unit in availableUnits" :key="unit.id" :value="unit.id">
                                    {{ unit.unit_name }} (x{{ unit.conversion_factor }} base)
                                </option>
                            </select>
                            <p v-if="form.errors.product_unit_id" class="mt-1 text-xs text-rose-600">{{ form.errors.product_unit_id }}</p>
                        </div>
                    </div>

                    <!-- Date & Notes -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Transaksi</label>
                            <input
                                type="date"
                                v-model="form.transaction_date"
                                required
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <p v-if="form.errors.transaction_date" class="mt-1 text-xs text-rose-600">{{ form.errors.transaction_date }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Catatan / Keterangan</label>
                            <input
                                type="text"
                                v-model="form.notes"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Misal: Stok opname bulanan, PO diterima"
                            />
                            <p v-if="form.errors.notes" class="mt-1 text-xs text-rose-600">{{ form.errors.notes }}</p>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-3">
                        <Link
                            :href="route('stock-transactions.index')"
                            class="rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Transaksi' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Panel Status & Info Tambahan (Kanan) -->
            <div class="space-y-6">
                <!-- Info Stok Saat Ini -->
                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2 mb-4">Informasi Produk Terpilih</h3>
                    <div v-if="selectedProduct" class="space-y-4">
                        <div>
                            <p class="text-xs text-slate-400 font-semibold uppercase">Nama Produk</p>
                            <p class="text-sm font-bold text-slate-900 mt-0.5">{{ selectedProduct.name }}</p>
                            <p class="text-xs text-slate-500 font-mono mt-0.5">{{ selectedProduct.code }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-slate-400 font-semibold uppercase">Stok Awal (Satuan Dasar)</p>
                            <p class="text-2xl font-bold text-slate-900 mt-0.5">{{ selectedProduct.current_stock }}</p>
                        </div>

                        <div class="border-t border-slate-100 pt-3">
                            <p class="text-xs text-slate-400 font-semibold uppercase">Proyeksi Stok Akhir</p>
                            <p
                                v-if="stockProjection !== null"
                                class="text-2xl font-bold mt-0.5"
                                :class="stockProjection < 0 ? 'text-rose-600' : 'text-emerald-600'"
                            >
                                {{ stockProjection }}
                            </p>
                            <p v-else class="text-sm text-slate-400 mt-0.5">-</p>
                            <span v-if="stockProjection !== null && stockProjection < 0" class="text-[10px] text-rose-500 block font-semibold mt-1">
                                ⚠️ Perhatian: Stok akan menjadi negatif!
                            </span>
                        </div>
                    </div>
                    <div v-else class="text-center py-6 text-slate-400 text-xs">
                        Silakan pilih produk terlebih dahulu untuk melihat informasi stok.
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
