<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps<{
    products: Array<{
        id: number;
        code: string;
        name: string;
        category: string | null;
        supplier: string | null;
        unit: string | null;
        current_stock: number;
        min_stock: number;
        is_low_stock: boolean;
    }>;
    categories: Array<{ id: number; name: string }>;
    filters: {
        category_id?: string;
        low_stock?: boolean | string;
    };
}>();

const categoryId = ref(props.filters.category_id || '');
const lowStock = ref(props.filters.low_stock === 'true' || props.filters.low_stock === true || props.filters.low_stock === '1' || props.filters.low_stock === 1);

watch([categoryId, lowStock], () => {
    router.get(route('reports.stock'), {
        category_id: categoryId.value,
        low_stock: lowStock.value ? '1' : '',
    }, {
        preserveState: true,
        replace: true,
    });
});

function printReport() {
    window.print();
}
</script>

<template>
    <Head title="Laporan Status Stok" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Laporan Status Stok Aktual
            </h2>
        </template>

        <template #actions>
            <button
                @click="printReport"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors no-print"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak Laporan
            </button>
        </template>

        <!-- Filters Bar (hidden during print) -->
        <div class="mb-5 bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap gap-4 items-center justify-between no-print">
            <div class="flex gap-4 items-center flex-1 max-w-lg">
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Kategori</label>
                    <select
                        v-model="categoryId"
                        class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                    >
                        <option value="">Semua Kategori</option>
                        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                            {{ cat.name }}
                        </option>
                    </select>
                </div>

                <div class="pt-5">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            v-model="lowStock"
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="text-sm font-semibold text-slate-700">Hanya Stok Menipis</span>
                    </label>
                </div>
            </div>

            <div class="pt-5">
                <button
                    @click="categoryId = ''; lowStock = false"
                    class="border border-slate-200 hover:bg-slate-50 text-slate-700 px-4 py-2 rounded-lg text-sm font-semibold transition-colors"
                >
                    Reset Filter
                </button>
            </div>
        </div>

        <!-- Print Header (only visible during print) -->
        <div class="print-only mb-6 text-center border-b pb-4">
            <h1 class="text-xl font-bold text-slate-900">LAPORAN STATUS STOK AKTUAL</h1>
            <p class="text-xs text-slate-500 mt-1">Dicetak pada: {{ new Date().toLocaleString('id-ID') }}</p>
        </div>

        <!-- Stock Table -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden print:border-0 print:shadow-none">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600 print:text-xs">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-700 uppercase tracking-wider print:bg-white print:border-b-2">
                        <tr>
                            <th class="px-6 py-3">Kode SKU</th>
                            <th class="px-6 py-3">Nama Produk</th>
                            <th class="px-6 py-3">Kategori</th>
                            <th class="px-6 py-3">Supplier Default</th>
                            <th class="px-6 py-3 text-right">Stok Minimal</th>
                            <th class="px-6 py-3 text-right">Stok Aktual</th>
                            <th class="px-6 py-3">Satuan</th>
                            <th class="px-6 py-3 text-center no-print">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="p in products" :key="p.id" class="hover:bg-slate-50">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900">{{ p.code }}</td>
                            <td class="px-6 py-4 font-medium text-slate-900">{{ p.name }}</td>
                            <td class="px-6 py-4 text-slate-600 font-semibold">{{ p.category || '-' }}</td>
                            <td class="px-6 py-4 text-slate-500 text-xs">{{ p.supplier || '-' }}</td>
                            <td class="px-6 py-4 text-right text-slate-500">{{ p.min_stock }}</td>
                            <td class="px-6 py-4 text-right font-bold" :class="p.is_low_stock ? 'text-rose-600 font-black' : 'text-slate-900'">
                                {{ p.current_stock }}
                            </td>
                            <td class="px-6 py-4 text-slate-500 text-xs font-medium">{{ p.unit }}</td>
                            <td class="px-6 py-4 text-center no-print">
                                <span v-if="p.is_low_stock" class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-rose-50 border border-rose-200 text-rose-700">
                                    Menipis
                                </span>
                                <span v-else class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700">
                                    Aman
                                </span>
                            </td>
                        </tr>
                        <tr v-if="products.length === 0">
                            <td colspan="8" class="px-6 py-8 text-center text-slate-400">
                                Tidak ada data produk yang sesuai.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
@media print {
    .no-print {
        display: none !important;
    }
    .print-only {
        display: block !important;
    }
    body {
        background-color: white !important;
    }
}
.print-only {
    display: none;
}
</style>
