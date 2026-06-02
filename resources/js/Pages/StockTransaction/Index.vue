<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps<{
    transactions: {
        data: Array<{
            id: number;
            type: 'in' | 'out' | 'adjustment';
            quantity: number;
            stock_before: number;
            stock_after: number;
            notes: string | null;
            transaction_date: string;
            product: { name: string; code: string } | null;
            product_unit: { unit_name: string } | null;
            user: { name: string } | null;
        }>;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
    products: Array<{ id: number; name: string; code: string }>;
    filters: {
        product_id?: string;
        type?: string;
        date_from?: string;
        date_to?: string;
    };
}>();

const productId = ref(props.filters.product_id || '');
const txType = ref(props.filters.type || '');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');

watch([productId, txType, dateFrom, dateTo], () => {
    router.get(route('stock-transactions.index'), {
        product_id: productId.value,
        type: txType.value,
        date_from: dateFrom.value,
        date_to: dateTo.value,
    }, {
        preserveState: true,
        replace: true,
    });
});

const txTypeLabels: Record<string, string> = {
    in: 'Masuk',
    out: 'Keluar',
    adjustment: 'Penyesuaian',
};

const txTypeColors: Record<string, string> = {
    in: 'bg-emerald-50 text-emerald-700 border-emerald-100',
    out: 'bg-rose-50 text-rose-700 border-rose-100',
    adjustment: 'bg-amber-50 text-amber-700 border-amber-100',
};

function clearFilters() {
    productId.value = '';
    txType.value = '';
    dateFrom.value = '';
    dateTo.value = '';
}
</script>

<template>
    <Head title="Transaksi Stok" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Log Transaksi Stok
            </h2>
        </template>

        <template #actions>
            <Link
                v-if="$page.props.auth.user.role !== 'viewer'"
                :href="route('stock-transactions.create')"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Catat Transaksi
            </Link>
        </template>

        <!-- Filters Grid -->
        <div class="mb-5 bg-white p-4 rounded-xl border border-slate-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Produk</label>
                <select
                    v-model="productId"
                    class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                >
                    <option value="">Semua Produk</option>
                    <option v-for="p in products" :key="p.id" :value="p.id">
                        [{{ p.code }}] {{ p.name }}
                    </option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Tipe Transaksi</label>
                <select
                    v-model="txType"
                    class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                >
                    <option value="">Semua Tipe</option>
                    <option value="in">Barang Masuk (IN)</option>
                    <option value="out">Barang Keluar (OUT)</option>
                    <option value="adjustment">Penyesuaian (ADJUST)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Dari Tanggal</label>
                <input
                    type="date"
                    v-model="dateFrom"
                    class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                />
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                <input
                    type="date"
                    v-model="dateTo"
                    class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                />
            </div>

            <div>
                <button
                    @click="clearFilters"
                    class="w-full border border-slate-200 hover:bg-slate-50 text-slate-700 py-2 rounded-lg text-sm font-semibold transition-colors"
                >
                    Reset Filter
                </button>
            </div>
        </div>

        <!-- Transactions Ledger Table -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3">Tanggal</th>
                            <th class="px-6 py-3">Produk</th>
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
                                <div class="font-bold text-slate-900">{{ tx.product?.name || '-' }}</div>
                                <div class="text-xs text-slate-400 font-mono font-semibold">{{ tx.product?.code || '-' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span :class="['px-2.5 py-0.5 text-xs font-semibold rounded-full border', txTypeColors[tx.type]]">
                                    {{ txTypeLabels[tx.type] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-slate-900">{{ tx.quantity }}</td>
                            <td class="px-6 py-4 text-xs font-medium text-slate-500">{{ tx.product_unit?.unit_name || '-' }}</td>
                            <td class="px-6 py-4 text-right text-slate-500">{{ tx.stock_before }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-slate-900">{{ tx.stock_after }}</td>
                            <td class="px-6 py-4 text-slate-800 text-xs font-medium">{{ tx.user?.name || 'System' }}</td>
                            <td class="px-6 py-4 text-xs text-slate-500 max-w-xs truncate" :title="tx.notes || ''">
                                {{ tx.notes || '-' }}
                            </td>
                        </tr>
                        <tr v-if="transactions.data.length === 0">
                            <td colspan="9" class="px-6 py-8 text-center text-slate-400">
                                Tidak ada data transaksi stok ditemukan.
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
