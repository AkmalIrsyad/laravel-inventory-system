<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps<{
    orders: {
        data: Array<{
            id: number;
            po_number: string;
            status: 'draft' | 'ordered' | 'partial' | 'received' | 'cancelled';
            order_date: string;
            expected_date: string | null;
            received_date: string | null;
            supplier: { name: string } | null;
            user: { name: string } | null;
        }>;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
    suppliers: Array<{ id: number; name: string }>;
    filters: {
        status?: string;
        supplier_id?: string;
    };
}>();

const status = ref(props.filters.status || '');
const supplierId = ref(props.filters.supplier_id || '');

watch([status, supplierId], () => {
    router.get(route('purchase-orders.index'), {
        status: status.value,
        supplier_id: supplierId.value,
    }, {
        preserveState: true,
        replace: true,
    });
});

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

function deleteOrder(id: number) {
    if (confirm('Apakah Anda yakin ingin menghapus draft Purchase Order ini?')) {
        router.delete(route('purchase-orders.destroy', id));
    }
}
</script>

<template>
    <Head title="Purchase Order" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Purchase Order (PO)
            </h2>
        </template>

        <template #actions>
            <Link
                v-if="$page.props.auth.user.role !== 'viewer'"
                :href="route('purchase-orders.create')"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Buat PO Baru
            </Link>
        </template>

        <!-- Filters Grid -->
        <div class="mb-5 bg-white p-4 rounded-xl border border-slate-200 shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Supplier / Vendor</label>
                <select
                    v-model="supplierId"
                    class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                >
                    <option value="">Semua Supplier</option>
                    <option v-for="s in suppliers" :key="s.id" :value="s.id">
                        {{ s.name }}
                    </option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Status PO</label>
                <select
                    v-model="status"
                    class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                >
                    <option value="">Semua Status</option>
                    <option value="draft">Draft (Belum Dikonfirmasi)</option>
                    <option value="ordered">Ordered (Dipesan)</option>
                    <option value="partial">Partial (Sebagian Diterima)</option>
                    <option value="received">Received (Diterima Semua)</option>
                    <option value="cancelled">Cancelled (Dibatalkan)</option>
                </select>
            </div>

            <div>
                <button
                    @click="status = ''; supplierId = ''"
                    class="w-full border border-slate-200 hover:bg-slate-50 text-slate-700 py-2 rounded-lg text-sm font-semibold transition-colors"
                >
                    Reset Filter
                </button>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3">Nomor PO</th>
                            <th class="px-6 py-3">Supplier</th>
                            <th class="px-6 py-3">Tanggal Order</th>
                            <th class="px-6 py-3">Estimasi Tiba</th>
                            <th class="px-6 py-3 text-center">Status</th>
                            <th class="px-6 py-3">Pembuat</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="order in orders.data" :key="order.id" class="hover:bg-slate-50">
                            <td class="px-6 py-4 font-bold text-slate-900 font-mono text-xs">
                                <Link :href="route('purchase-orders.show', order.id)" class="hover:text-indigo-600">
                                    {{ order.po_number }}
                                </Link>
                            </td>
                            <td class="px-6 py-4 font-semibold text-slate-900">{{ order.supplier?.name || '-' }}</td>
                            <td class="px-6 py-4 text-slate-500 text-xs font-medium">{{ order.order_date }}</td>
                            <td class="px-6 py-4 text-slate-500 text-xs font-medium">{{ order.expected_date || '-' }}</td>
                            <td class="px-6 py-4 text-center">
                                <span :class="['px-2.5 py-1 text-xs font-semibold rounded-full border', poStatusColors[order.status]]">
                                    {{ poStatusLabels[order.status] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-slate-500 text-xs">{{ order.user?.name || '-' }}</td>
                            <td class="px-6 py-4 text-right space-x-3">
                                <Link :href="route('purchase-orders.show', order.id)" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                    Detail
                                </Link>
                                <Link
                                    v-if="$page.props.auth.user.role !== 'viewer' && order.status === 'draft'"
                                    :href="route('purchase-orders.edit', order.id)"
                                    class="text-xs font-semibold text-slate-600 hover:text-slate-800"
                                >
                                    Edit
                                </Link>
                                <button
                                    v-if="$page.props.auth.user.role !== 'viewer' && order.status === 'draft'"
                                    @click="deleteOrder(order.id)"
                                    class="text-xs font-semibold text-rose-600 hover:text-rose-800"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="orders.data.length === 0">
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                                Tidak ada data Purchase Order ditemukan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex items-center justify-between border-t border-slate-100 bg-white px-6 py-4" v-if="orders.links.length > 3">
                <div></div>
                <div>
                    <nav class="isolate inline-flex -space-x-px rounded-md shadow-sm">
                        <Link
                            v-for="(link, i) in orders.links"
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
