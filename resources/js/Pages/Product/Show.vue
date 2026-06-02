<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps<{
    product: {
        id: number;
        code: string;
        barcode: string | null;
        name: string;
        description: string | null;
        image: string | null;
        min_stock: number;
        current_stock: number;
        is_low_stock: boolean;
        category: { name: string } | null;
        supplier: { name: string } | null;
        units: Array<{
            id: number;
            unit_name: string;
            conversion_factor: number;
            is_base_unit: boolean;
        }>;
    };
    transactions: {
        data: Array<{
            id: number;
            type: 'in' | 'out' | 'adjustment';
            quantity: number;
            stock_before: number;
            stock_after: number;
            notes: string | null;
            transaction_date: string;
            product_unit: { unit_name: string } | null;
            user: { name: string } | null;
        }>;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
}>();

const transactionTypeLabels: Record<string, string> = {
    in: 'Masuk',
    out: 'Keluar',
    adjustment: 'Penyesuaian',
};

const transactionTypeColors: Record<string, string> = {
    in: 'bg-emerald-50 text-emerald-700 border-emerald-100',
    out: 'bg-rose-50 text-rose-700 border-rose-100',
    adjustment: 'bg-amber-50 text-amber-700 border-amber-100',
};
</script>

<template>
    <Head :title="`Produk: ${product.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('products.index')" class="text-slate-500 hover:text-slate-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </Link>
                <h2 class="text-xl font-semibold leading-tight text-slate-800">
                    Detail Produk
                </h2>
            </div>
        </template>

        <template #actions>
            <Link
                v-if="$page.props.auth.user.role !== 'viewer'"
                :href="route('products.edit', product.id)"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                </svg>
                Edit Informasi
            </Link>
        </template>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Informasi Kiri -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col items-center justify-center text-center">
                <img
                    v-if="product.image"
                    :src="`/storage/${product.image}`"
                    class="w-32 h-32 rounded-xl object-cover border border-slate-200 mb-4 bg-slate-50"
                />
                <div v-else class="w-32 h-32 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-300 mb-4">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900">{{ product.name }}</h3>
                <p class="text-xs font-mono text-slate-500 font-semibold mt-1">{{ product.code }}</p>
                <div v-if="product.barcode" class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-xs font-mono font-bold text-slate-600 border">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                    {{ product.barcode }}
                </div>
            </div>

            <!-- Detail Spesifikasi -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm lg:col-span-2 space-y-4">
                <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2 mb-2">Spesifikasi & Informasi</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-slate-400 text-xs uppercase tracking-wider font-semibold">Kategori</p>
                        <p class="text-slate-900 font-semibold mt-0.5">{{ product.category?.name || '-' }}</p>
                    </div>

                    <div>
                        <p class="text-slate-400 text-xs uppercase tracking-wider font-semibold">Supplier Default</p>
                        <p class="text-slate-900 font-semibold mt-0.5">{{ product.supplier?.name || '-' }}</p>
                    </div>

                    <div>
                        <p class="text-slate-400 text-xs uppercase tracking-wider font-semibold">Stok Saat Ini</p>
                        <p class="text-lg font-bold mt-0.5" :class="product.is_low_stock ? 'text-rose-600' : 'text-slate-900'">
                            {{ product.current_stock }}
                        </p>
                    </div>

                    <div>
                        <p class="text-slate-400 text-xs uppercase tracking-wider font-semibold">Minimal Stok Peringatan</p>
                        <p class="text-slate-900 font-semibold mt-0.5">{{ product.min_stock }}</p>
                    </div>
                </div>

                <div>
                    <p class="text-slate-400 text-xs uppercase tracking-wider font-semibold mb-1">Deskripsi</p>
                    <p class="text-slate-700 text-sm whitespace-pre-line leading-relaxed">{{ product.description || 'Tidak ada deskripsi.' }}</p>
                </div>

                <div>
                    <p class="text-slate-400 text-xs uppercase tracking-wider font-semibold mb-2">Satuan Tersedia</p>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="unit in product.units"
                            :key="unit.id"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold"
                            :class="unit.is_base_unit ? 'bg-indigo-50 border-indigo-200 text-indigo-700 font-bold' : 'bg-slate-50 border-slate-200 text-slate-600'"
                        >
                            {{ unit.unit_name }}
                            <span v-if="!unit.is_base_unit" class="text-[10px] text-slate-400 font-normal">
                                (= {{ unit.conversion_factor }} base)
                            </span>
                            <span v-else class="text-[10px] text-indigo-400 font-bold">
                                (Base Unit)
                            </span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ledger Transaksi Stok -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-800">Mutasi & Riwayat Transaksi Stok</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3">Tanggal</th>
                            <th class="px-6 py-3">Tipe</th>
                            <th class="px-6 py-3 text-right">Kuantitas</th>
                            <th class="px-6 py-3">Satuan</th>
                            <th class="px-6 py-3 text-right">Sebelum</th>
                            <th class="px-6 py-3 text-right">Sesudah</th>
                            <th class="px-6 py-3">Operator</th>
                            <th class="px-6 py-3">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="tx in transactions.data" :key="tx.id" class="hover:bg-slate-50">
                            <td class="px-6 py-4 font-semibold text-slate-900 font-mono text-xs">{{ tx.transaction_date }}</td>
                            <td class="px-6 py-4">
                                <span :class="['px-2.5 py-0.5 text-xs font-semibold rounded-full border', transactionTypeColors[tx.type]]">
                                    {{ transactionTypeLabels[tx.type] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-slate-900">{{ tx.quantity }}</td>
                            <td class="px-6 py-4 text-xs font-medium text-slate-500">{{ tx.product_unit?.unit_name }}</td>
                            <td class="px-6 py-4 text-right text-slate-500">{{ tx.stock_before }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-slate-900">{{ tx.stock_after }}</td>
                            <td class="px-6 py-4 text-slate-800 text-xs font-medium">{{ tx.user?.name || 'System' }}</td>
                            <td class="px-6 py-4 text-xs text-slate-500 max-w-xs truncate" :title="tx.notes || ''">
                                {{ tx.notes || '-' }}
                            </td>
                        </tr>
                        <tr v-if="transactions.data.length === 0">
                            <td colspan="8" class="px-6 py-8 text-center text-slate-400">
                                Belum ada riwayat transaksi untuk produk ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex items-center justify-between border-t border-slate-100 bg-white px-6 py-4" v-if="transactions.links.length > 3">
                <div></div>
                <div>
                    <nav class="isolate inline-flex -space-x-px rounded-md shadow-sm">
                        <Link
                            v-for="(link, i) in transactions.links"
                            :key="i"
                            :href="link.url || '#'"
                            :class="[
                                'relative inline-flex items-center px-3 py-2 text-sm font-semibold focus:z-20',
                                link.active
                                    ? 'z-10 bg-indigo-600 text-white focus-visible:outline focus-visible:outline-2'
                                    : 'text-slate-900 ring-1 ring-inset ring-slate-200 hover:bg-slate-50',
                                !link.url ? 'pointer-events-none opacity-40' : ''
                            ]"
                            v-html="link.label"
                        />
                    </nav>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
