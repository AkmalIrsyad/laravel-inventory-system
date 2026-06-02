<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

interface ProductUnit {
    id: number;
    unit_name: string;
    conversion_factor: number;
    is_base_unit: boolean;
}

interface Product {
    id: number;
    code: string;
    name: string;
    units: ProductUnit[];
}

const props = defineProps<{
    order?: {
        id: number;
        supplier_id: number;
        order_date: string;
        expected_date: string | null;
        notes: string | null;
        items: Array<{
            product_id: number;
            product_unit_id: number;
            quantity_ordered: number;
            unit_price: number;
        }>;
    };
    suppliers: Array<{ id: number; name: string }>;
    products: Array<Product>;
    po_number: string;
}>();

const isEdit = !!props.order;

const form = useForm({
    supplier_id: props.order?.supplier_id || '',
    order_date: props.order?.order_date || new Date().toISOString().split('T')[0],
    expected_date: props.order?.expected_date || '',
    notes: props.order?.notes || '',
    items: props.order?.items ? props.order.items.map(item => ({
        product_id: item.product_id,
        product_unit_id: item.product_unit_id,
        quantity_ordered: item.quantity_ordered,
        unit_price: item.unit_price,
    })) : [
        { product_id: '', product_unit_id: '', quantity_ordered: 1, unit_price: 0 }
    ],
});

function getProductUnits(productId: number | string) {
    const product = props.products.find(p => p.id === Number(productId));
    return product ? product.units : [];
}

function handleProductChange(index: number) {
    const prodId = form.items[index].product_id;
    const units = getProductUnits(prodId);
    // Auto select base unit
    const base = units.find(u => u.is_base_unit);
    form.items[index].product_unit_id = base ? base.id : '';
}

function addItem() {
    form.items.push({
        product_id: '',
        product_unit_id: '',
        quantity_ordered: 1,
        unit_price: 0,
    });
}

function removeItem(index: number) {
    form.items.splice(index, 1);
}

const totalPoEstimate = computed(() => {
    return form.items.reduce((total, item) => {
        return total + (Number(item.quantity_ordered) * Number(item.unit_price));
    }, 0);
});

function submit() {
    if (form.items.length === 0) {
        alert('Harus menambahkan minimal 1 barang ke dalam daftar.');
        return;
    }

    if (isEdit && props.order) {
        form.put(route('purchase-orders.update', props.order.id));
    } else {
        form.post(route('purchase-orders.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? 'Edit Purchase Order' : 'Buat Purchase Order Baru'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('purchase-orders.index')" class="text-slate-500 hover:text-slate-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </Link>
                <h2 class="text-xl font-semibold leading-tight text-slate-800">
                    {{ isEdit ? 'Ubah Draft PO' : 'Formulir Purchase Order Baru' }}
                </h2>
            </div>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-5xl">
            <!-- Header PO Card -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-2">
                    <h3 class="text-base font-bold text-slate-800">Metadata Transaksi</h3>
                    <div class="text-right">
                        <span class="text-xs text-slate-400 block font-semibold uppercase tracking-wider">Nomor PO</span>
                        <span class="text-sm font-bold text-slate-900 font-mono">{{ po_number }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Supplier / Vendor</label>
                        <select
                            v-model="form.supplier_id"
                            required
                            class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="" disabled>Pilih Supplier</option>
                            <option v-for="sup in suppliers" :key="sup.id" :value="sup.id">
                                {{ sup.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.supplier_id" class="mt-1 text-xs text-rose-600">{{ form.errors.supplier_id }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Pemesanan</label>
                        <input
                            type="date"
                            v-model="form.order_date"
                            required
                            class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <p v-if="form.errors.order_date" class="mt-1 text-xs text-rose-600">{{ form.errors.order_date }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Estimasi Tanggal Tiba</label>
                        <input
                            type="date"
                            v-model="form.expected_date"
                            class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <p v-if="form.errors.expected_date" class="mt-1 text-xs text-rose-600">{{ form.errors.expected_date }}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Catatan Tambahan</label>
                    <textarea
                        v-model="form.notes"
                        rows="2"
                        class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="Detail pengiriman, metode pembayaran, dll..."
                    />
                </div>
            </div>

            <!-- Items Table Card -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Daftar Barang & Estimasi Harga</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Tentukan barang yang akan dipesan beserta jumlah dan estimasi harga per unit.</p>
                    </div>
                    <button
                        type="button"
                        @click="addItem"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                    >
                        Tambah Item
                    </button>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="(item, index) in form.items"
                        :key="index"
                        class="flex flex-wrap md:flex-nowrap items-center gap-4 bg-slate-50 p-3 rounded-lg border border-slate-100"
                    >
                        <!-- Pilih Produk -->
                        <div class="flex-1 min-w-[200px]">
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Produk</label>
                            <select
                                v-model="item.product_id"
                                required
                                @change="handleProductChange(index)"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 bg-white"
                            >
                                <option value="" disabled>-- Pilih Produk --</option>
                                <option v-for="prod in products" :key="prod.id" :value="prod.id">
                                    [{{ prod.code }}] {{ prod.name }}
                                </option>
                            </select>
                        </div>

                        <!-- Pilih Satuan -->
                        <div class="w-40">
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Satuan</label>
                            <select
                                v-model="item.product_unit_id"
                                required
                                :disabled="!item.product_id"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 bg-white disabled:bg-slate-100 disabled:text-slate-400"
                            >
                                <option value="" disabled>-- Satuan --</option>
                                <option v-for="u in getProductUnits(item.product_id)" :key="u.id" :value="u.id">
                                    {{ u.unit_name }}
                                </option>
                            </select>
                        </div>

                        <!-- Qty Dipesan -->
                        <div class="w-32">
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Qty Dipesan</label>
                            <input
                                type="number"
                                step="0.01"
                                v-model.number="item.quantity_ordered"
                                required
                                min="0.01"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 bg-white"
                            />
                        </div>

                        <!-- Harga Satuan -->
                        <div class="w-44">
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Harga Satuan (Rp)</label>
                            <input
                                type="number"
                                v-model.number="item.unit_price"
                                min="0"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 bg-white"
                                placeholder="0"
                            />
                        </div>

                        <!-- Subtotal -->
                        <div class="w-40 text-right pr-2">
                            <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Subtotal</span>
                            <span class="text-sm font-semibold text-slate-900">
                                Rp {{ (item.quantity_ordered * (item.unit_price || 0)).toLocaleString() }}
                            </span>
                        </div>

                        <!-- Hapus Row -->
                        <div class="pt-5" v-if="form.items.length > 1">
                            <button
                                type="button"
                                @click="removeItem(index)"
                                class="rounded-lg p-2 text-rose-600 hover:bg-rose-50"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Total Estimation -->
                <div class="mt-4 pt-4 border-t border-slate-100 flex justify-end items-center gap-6">
                    <span class="text-sm font-semibold text-slate-500">Estimasi Total PO:</span>
                    <span class="text-lg font-bold text-indigo-600">Rp {{ totalPoEstimate.toLocaleString() }}</span>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex justify-end gap-3">
                <Link
                    :href="route('purchase-orders.index')"
                    class="rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Kembali
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-50"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Purchase Order' }}
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
