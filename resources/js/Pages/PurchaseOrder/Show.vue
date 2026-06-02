<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps<{
    order: {
        id: number;
        po_number: string;
        status: 'draft' | 'ordered' | 'partial' | 'received' | 'cancelled';
        order_date: string;
        expected_date: string | null;
        received_date: string | null;
        notes: string | null;
        supplier: {
            name: string;
            contact_person: string | null;
            phone: string | null;
            email: string | null;
            address: string | null;
        };
        user: { name: string } | null;
        items: Array<{
            id: number;
            product_id: number;
            product_unit_id: number;
            quantity_ordered: number;
            quantity_received: number;
            unit_price: number;
            product: { name: string; code: string } | null;
            product_unit: { unit_name: string } | null;
        }>;
    };
}>();

const showReceiveModal = ref(false);

const receiveForm = useForm({
    items: props.order.items.map(item => ({
        id: item.id,
        name: item.product?.name || '',
        code: item.product?.code || '',
        unit: item.product_unit?.unit_name || '',
        quantity_ordered: item.quantity_ordered,
        quantity_received_before: item.quantity_received,
        quantity_received: 0, // Input for current receiving session
    })),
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

const totalOrderedPrice = computed(() => {
    return props.order.items.reduce((total, item) => {
        return total + (item.quantity_ordered * item.unit_price);
    }, 0);
});

function confirmOrder() {
    if (confirm('Konfirmasi Purchase Order ini? Status akan berubah menjadi Dipesan (Ordered).')) {
        router.post(route('purchase-orders.confirm', props.order.id));
    }
}

function openReceiveModal() {
    receiveForm.reset();
    showReceiveModal.value = true;
}

function submitReceive() {
    receiveForm.post(route('purchase-orders.receive', props.order.id), {
        onSuccess: () => {
            showReceiveModal.value = false;
        },
    });
}
</script>

<template>
    <Head :title="`Detail PO: ${order.po_number}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('purchase-orders.index')" class="text-slate-500 hover:text-slate-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </Link>
                <h2 class="text-xl font-semibold leading-tight text-slate-800 font-mono">
                    {{ order.po_number }}
                </h2>
            </div>
        </template>

        <template #actions>
            <div class="flex gap-2" v-if="$page.props.auth.user.role !== 'viewer'">
                <!-- Draft actions -->
                <template v-if="order.status === 'draft'">
                    <Link
                        :href="route('purchase-orders.edit', order.id)"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Ubah Draft
                    </Link>
                    <button
                        @click="confirmOrder"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500"
                    >
                        Konfirmasi & Kirim PO
                    </button>
                </template>

                <!-- Active PO receipt action -->
                <button
                    v-if="order.status === 'ordered' || order.status === 'partial'"
                    @click="openReceiveModal"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Penerimaan Barang
                </button>
            </div>
        </template>

        <!-- PO Metadata Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <!-- Supplier Card -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-3">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 pb-1.5">Supplier / Vendor</h3>
                <div>
                    <h4 class="text-sm font-bold text-slate-900">{{ order.supplier.name }}</h4>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ order.supplier.address || '-' }}</p>
                </div>
                <div class="text-xs text-slate-500 space-y-1 pt-1">
                    <p v-if="order.supplier.contact_person">PIC: <span class="font-semibold text-slate-700">{{ order.supplier.contact_person }}</span></p>
                    <p v-if="order.supplier.phone">Telp: <span class="font-semibold text-slate-700">{{ order.supplier.phone }}</span></p>
                    <p v-if="order.supplier.email">Email: <span class="font-semibold text-slate-700">{{ order.supplier.email }}</span></p>
                </div>
            </div>

            <!-- Details Card -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-3">
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 pb-1.5">Rincian Pengiriman</h3>
                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div>
                        <p class="text-slate-400 font-semibold uppercase">Tanggal Order</p>
                        <p class="text-slate-800 font-bold mt-0.5">{{ order.order_date }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400 font-semibold uppercase">Estimasi Tiba</p>
                        <p class="text-slate-800 font-bold mt-0.5">{{ order.expected_date || '-' }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400 font-semibold uppercase">Status Transaksi</p>
                        <span :class="['inline-block mt-0.5 px-2 py-0.5 text-[10px] font-bold rounded-full border', poStatusColors[order.status]]">
                            {{ poStatusLabels[order.status] }}
                        </span>
                    </div>
                    <div>
                        <p class="text-slate-400 font-semibold uppercase">Pembuat</p>
                        <p class="text-slate-800 font-bold mt-0.5">{{ order.user?.name || '-' }}</p>
                    </div>
                </div>
            </div>

            <!-- Notes Card -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 pb-1.5 mb-2">Catatan Internal</h3>
                    <p class="text-slate-700 text-xs leading-relaxed whitespace-pre-line">{{ order.notes || 'Tidak ada catatan khusus.' }}</p>
                </div>
                <div v-if="order.received_date" class="border-t border-slate-100 pt-2 text-right">
                    <span class="text-[10px] text-slate-400 font-bold uppercase block">Penerimaan Selesai Pada</span>
                    <span class="text-xs font-semibold text-emerald-600">{{ order.received_date }}</span>
                </div>
            </div>
        </div>

        <!-- Ordered Items Table -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-6">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Daftar Barang & Penerimaan</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3">Produk</th>
                            <th class="px-6 py-3 text-right">Harga Satuan</th>
                            <th class="px-6 py-3 text-right">Dipesan</th>
                            <th class="px-6 py-3 text-right">Diterima</th>
                            <th class="px-6 py-3">Satuan</th>
                            <th class="px-6 py-3 text-right">Estimasi Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in order.items" :key="item.id" class="hover:bg-slate-50">
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900">{{ item.product?.name || '-' }}</div>
                                <div class="text-xs text-slate-400 font-mono font-semibold">{{ item.product?.code || '-' }}</div>
                            </td>
                            <td class="px-6 py-4 text-right font-medium text-slate-700">Rp {{ item.unit_price.toLocaleString() }}</td>
                            <td class="px-6 py-4 text-right font-bold text-slate-900">{{ item.quantity_ordered }}</td>
                            <td class="px-6 py-4 text-right">
                                <span :class="[
                                    'font-bold',
                                    item.quantity_received >= item.quantity_ordered ? 'text-emerald-600' : (item.quantity_received > 0 ? 'text-amber-500' : 'text-slate-400')
                                ]">
                                    {{ item.quantity_received }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs font-semibold text-slate-500">{{ item.product_unit?.unit_name || '-' }}</td>
                            <td class="px-6 py-4 text-right font-bold text-slate-900">
                                Rp {{ (item.quantity_ordered * item.unit_price).toLocaleString() }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Summary Total -->
            <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-end items-center gap-6">
                <span class="text-sm font-semibold text-slate-500">Estimasi Total PO:</span>
                <span class="text-lg font-bold text-indigo-600">Rp {{ totalOrderedPrice.toLocaleString() }}</span>
            </div>
        </div>

        <!-- Receipt Modal (Terima Barang) -->
        <Modal :show="showReceiveModal" @close="showReceiveModal = false" maxWidth="2xl">
            <div class="p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-2">Form Penerimaan Barang</h3>
                <p class="text-xs text-slate-400 mb-4">Input jumlah barang yang Anda terima hari ini. Sistem akan otomatis memperbarui jumlah stok aktual produk terkait.</p>

                <form @submit.prevent="submitReceive" class="space-y-4">
                    <div class="overflow-x-auto border border-slate-150 rounded-lg">
                        <table class="w-full text-left text-xs text-slate-600">
                            <thead class="bg-slate-50 text-[10px] font-bold text-slate-700 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-2.5">Produk</th>
                                    <th class="px-4 py-2.5 text-right">Dipesan</th>
                                    <th class="px-4 py-2.5 text-right">Telah Diterima</th>
                                    <th class="px-4 py-2.5">Satuan</th>
                                    <th class="px-4 py-2.5 w-32 text-right">Diterima Sekarang</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="(item, i) in receiveForm.items" :key="item.id" class="hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900">{{ item.name }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5">{{ item.code }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-600">{{ item.quantity_ordered }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-500">{{ item.quantity_received_before }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-500">{{ item.unit }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <input
                                            type="number"
                                            step="0.01"
                                            v-model.number="item.quantity_received"
                                            min="0"
                                            :max="item.quantity_ordered - item.quantity_received_before"
                                            class="w-24 rounded-lg border-slate-200 text-xs focus:border-indigo-500 focus:ring-indigo-500 text-right bg-white"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            @click="showReceiveModal = false"
                            class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="receiveForm.processing"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-50"
                        >
                            {{ receiveForm.processing ? 'Menyimpan...' : 'Simpan Penerimaan' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
