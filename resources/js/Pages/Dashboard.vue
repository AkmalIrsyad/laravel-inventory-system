<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    stats: {
        total_products: number;
        total_suppliers: number;
        total_transaksi: number;
        active_po: number;
        low_stock_count: number;
    };
    lowStockProducts: Array<{
        id: number;
        code: string;
        name: string;
        category: string;
        current_stock: number;
        min_stock: number;
        unit: string;
    }>;
    recentPO: Array<{
        id: number;
        po_number: string;
        supplier: string;
        status: string;
        order_date: string;
    }>;
    weeklyActivity: Array<{
        date: string;
        total_in: string;
        total_out: string;
    }>;
}>();

const poStatusColors: Record<string, string> = {
    draft: 'bg-slate-100 text-slate-700 border-slate-200',
    ordered: 'bg-blue-50 text-blue-700 border-blue-200',
    partial: 'bg-amber-50 text-amber-700 border-amber-200',
    received: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    cancelled: 'bg-rose-50 text-rose-700 border-rose-200',
};

const poStatusLabels: Record<string, string> = {
    draft: 'Draft',
    ordered: 'Dipesan',
    partial: 'Sebagian Diterima',
    received: 'Diterima Semua',
    cancelled: 'Dibatalkan',
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Dashboard Overview
            </h2>
        </template>

        <!-- KPI Grid -->
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-6">
            <!-- Products Card -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Total Produk</p>
                    <h3 class="text-3xl font-bold text-slate-900 mt-1">{{ stats.total_products }}</h3>
                </div>
                <div class="p-3 bg-indigo-50 rounded-lg text-indigo-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>

            <!-- Suppliers Card -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Supplier Aktif</p>
                    <h3 class="text-3xl font-bold text-slate-900 mt-1">{{ stats.total_suppliers }}</h3>
                </div>
                <div class="p-3 bg-emerald-50 rounded-lg text-emerald-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
            </div>

            <!-- Today's Transactions Card -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Transaksi Hari Ini</p>
                    <h3 class="text-3xl font-bold text-slate-900 mt-1">{{ stats.total_transaksi }}</h3>
                </div>
                <div class="p-3 bg-blue-50 rounded-lg text-blue-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                </div>
            </div>

            <!-- Low Stock Card -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Stok Menipis</p>
                    <h3 class="text-3xl font-bold mt-1" :class="stats.low_stock_count > 0 ? 'text-rose-600' : 'text-slate-900'">
                        {{ stats.low_stock_count }}
                    </h3>
                </div>
                <div class="p-3 rounded-lg" :class="stats.low_stock_count > 0 ? 'bg-rose-50 text-rose-600' : 'bg-slate-50 text-slate-600'">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Low Stock Table -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 lg:col-span-2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-slate-800">Alert Stok Menipis</h3>
                    <Link :href="route('reports.stock', { low_stock: 1 })" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                        Lihat Semua
                    </Link>
                </div>
                <div class="overflow-x-auto" v-if="lowStockProducts.length > 0">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Produk</th>
                                <th class="px-4 py-3 text-right">Stok Saat Ini</th>
                                <th class="px-4 py-3 text-right">Stok Minimal</th>
                                <th class="px-4 py-3">Satuan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="product in lowStockProducts" :key="product.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono font-medium text-slate-900">{{ product.code }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    <Link :href="route('products.show', product.id)" class="hover:text-indigo-600">
                                        {{ product.name }}
                                    </Link>
                                    <span class="block text-xs text-slate-400 font-normal mt-0.5">{{ product.category }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-rose-600">{{ product.current_stock }}</td>
                                <td class="px-4 py-3 text-right font-medium text-slate-500">{{ product.min_stock }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ product.unit }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="text-center py-8 text-slate-400" v-else>
                    <svg class="w-12 h-12 mx-auto text-slate-200 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Semua stok dalam keadaan aman.
                </div>
            </div>

            <!-- Recent PO Activity -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-slate-800">Purchase Order Aktif</h3>
                    <Link :href="route('purchase-orders.index')" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                        Semua PO
                    </Link>
                </div>
                <div class="space-y-4" v-if="recentPO.length > 0">
                    <div v-for="po in recentPO" :key="po.id" class="flex items-center justify-between p-3 bg-slate-50 rounded-lg border border-slate-100">
                        <div class="min-w-0">
                            <Link :href="route('purchase-orders.show', po.id)" class="text-sm font-semibold text-slate-900 hover:text-indigo-600 block truncate">
                                {{ po.po_number }}
                            </Link>
                            <p class="text-xs text-slate-500 truncate mt-0.5">{{ po.supplier }}</p>
                            <p class="text-[10px] text-slate-400 mt-1">Tanggal: {{ po.order_date }}</p>
                        </div>
                        <span :class="['px-2.5 py-1 text-xs font-semibold rounded-full border', poStatusColors[po.status]]">
                            {{ poStatusLabels[po.status] }}
                        </span>
                    </div>
                </div>
                <div class="text-center py-8 text-slate-400" v-else>
                    <svg class="w-12 h-12 mx-auto text-slate-200 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    Tidak ada Purchase Order aktif saat ini.
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
