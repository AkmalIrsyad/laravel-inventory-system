<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps<{
    suppliers: {
        data: Array<{
            id: number;
            name: string;
            contact_person: string | null;
            phone: string | null;
            email: string | null;
            address: string | null;
            is_active: boolean;
            products_count: number;
        }>;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
    filters: {
        search?: string;
    };
}>();

const showModal = ref(false);
const editingSupplier = ref<any>(null);
const search = ref(props.filters.search || '');

watch(search, (value) => {
    router.get(route('suppliers.index'), { search: value }, {
        preserveState: true,
        replace: true,
    });
});

const form = useForm({
    name: '',
    contact_person: '',
    phone: '',
    email: '',
    address: '',
    is_active: true,
});

function openCreateModal() {
    editingSupplier.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
}

function openEditModal(supplier: any) {
    editingSupplier.value = supplier;
    form.name = supplier.name;
    form.contact_person = supplier.contact_person || '';
    form.phone = supplier.phone || '';
    form.email = supplier.email || '';
    form.address = supplier.address || '';
    form.is_active = supplier.is_active;
    form.clearErrors();
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
    form.reset();
}

function submit() {
    if (editingSupplier.value) {
        form.put(route('suppliers.update', editingSupplier.value.id), {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('suppliers.store'), {
            onSuccess: () => closeModal(),
        });
    }
}

function deleteSupplier(id: number) {
    if (confirm('Apakah Anda yakin ingin menghapus supplier ini?')) {
        form.delete(route('suppliers.destroy', id));
    }
}
</script>

<template>
    <Head title="Daftar Supplier" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Supplier & Vendor
            </h2>
        </template>

        <template #actions>
            <button
                v-if="$page.props.auth.user.role !== 'viewer'"
                @click="openCreateModal"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Supplier
            </button>
        </template>

        <!-- Search Bar -->
        <div class="mb-5">
            <div class="relative max-w-xs">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                    <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input
                    type="text"
                    v-model="search"
                    placeholder="Cari nama / kontak..."
                    class="w-full rounded-lg border-slate-200 pl-10 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                />
            </div>
        </div>

        <!-- Supplier Table -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3">Nama Supplier</th>
                            <th class="px-6 py-3">Contact Person</th>
                            <th class="px-6 py-3">Telepon</th>
                            <th class="px-6 py-3">Email</th>
                            <th class="px-6 py-3 text-center">Status</th>
                            <th class="px-6 py-3 text-center">Jumlah Produk</th>
                            <th class="px-6 py-3 text-right" v-if="$page.props.auth.user.role !== 'viewer'">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="supplier in suppliers.data" :key="supplier.id" class="hover:bg-slate-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-900">{{ supplier.name }}</div>
                                <div class="text-xs text-slate-400 max-w-xs truncate">{{ supplier.address || '-' }}</div>
                            </td>
                            <td class="px-6 py-4 text-slate-900 font-medium">{{ supplier.contact_person || '-' }}</td>
                            <td class="px-6 py-4 text-slate-500 font-mono text-xs">{{ supplier.phone || '-' }}</td>
                            <td class="px-6 py-4 text-slate-500 text-xs">{{ supplier.email || '-' }}</td>
                            <td class="px-6 py-4 text-center">
                                <span :class="['px-2.5 py-1 text-xs font-semibold rounded-full border', supplier.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200']">
                                    {{ supplier.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center font-medium text-slate-950">{{ supplier.products_count }}</td>
                            <td class="px-6 py-4 text-right space-x-2" v-if="$page.props.auth.user.role !== 'viewer'">
                                <button
                                    @click="openEditModal(supplier)"
                                    class="inline-flex items-center text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                                >
                                    Edit
                                </button>
                                <button
                                    @click="deleteSupplier(supplier.id)"
                                    class="inline-flex items-center text-xs font-semibold text-rose-600 hover:text-rose-800"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="suppliers.data.length === 0">
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                                Tidak ada supplier ditemukan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex items-center justify-between border-t border-slate-100 bg-white px-6 py-4" v-if="suppliers.links.length > 3">
                <div></div>
                <div>
                    <nav class="isolate inline-flex -space-x-px rounded-md shadow-sm">
                        <Link
                            v-for="(link, i) in suppliers.links"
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

        <!-- Add/Edit Supplier Modal -->
        <Modal :show="showModal" @close="closeModal" maxWidth="lg">
            <div class="p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-4">
                    {{ editingSupplier ? 'Edit Supplier' : 'Tambah Supplier' }}
                </h3>

                <form @submit.prevent="submit" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Supplier / PT</label>
                            <input
                                type="text"
                                v-model="form.name"
                                required
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="PT Contoh Utama"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Contact Person (PIC)</label>
                            <input
                                type="text"
                                v-model="form.contact_person"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Nama PIC"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Telepon</label>
                            <input
                                type="text"
                                v-model="form.phone"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="08xx..."
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Email</label>
                            <input
                                type="email"
                                v-model="form.email"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="email@vendor.com"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Alamat</label>
                        <textarea
                            v-model="form.address"
                            rows="3"
                            class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Alamat lengkap vendor..."
                        />
                    </div>

                    <div class="flex items-center gap-2">
                        <input
                            type="checkbox"
                            v-model="form.is_active"
                            id="is_active"
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <label for="is_active" class="text-sm font-medium text-slate-700">Supplier Aktif</label>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            @click="closeModal"
                            class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
