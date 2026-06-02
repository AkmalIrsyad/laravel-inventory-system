<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    categories: {
        data: Array<{
            id: number;
            name: string;
            description: string | null;
            products_count: number;
        }>;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
}>();

const showModal = ref(false);
const editingCategory = ref<any>(null);

const form = useForm({
    name: '',
    description: '',
});

function openCreateModal() {
    editingCategory.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
}

function openEditModal(category: any) {
    editingCategory.value = category;
    form.name = category.name;
    form.description = category.description || '';
    form.clearErrors();
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
    form.reset();
}

function submit() {
    if (editingCategory.value) {
        form.put(route('categories.update', editingCategory.value.id), {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('categories.store'), {
            onSuccess: () => closeModal(),
        });
    }
}

function deleteCategory(id: number) {
    if (confirm('Apakah Anda yakin ingin menghapus kategori ini?')) {
        form.delete(route('categories.destroy', id));
    }
}
</script>

<template>
    <Head title="Kategori Produk" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Kategori Produk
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
                Tambah Kategori
            </button>
        </template>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3">Nama Kategori</th>
                            <th class="px-6 py-3">Deskripsi</th>
                            <th class="px-6 py-3 text-center">Jumlah Produk</th>
                            <th class="px-6 py-3 text-right" v-if="$page.props.auth.user.role !== 'viewer'">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="category in categories.data" :key="category.id" class="hover:bg-slate-50">
                            <td class="px-6 py-4 font-semibold text-slate-900">{{ category.name }}</td>
                            <td class="px-6 py-4 text-slate-500 max-w-xs truncate">{{ category.description || '-' }}</td>
                            <td class="px-6 py-4 text-center font-medium text-slate-950">{{ category.products_count }}</td>
                            <td class="px-6 py-4 text-right space-x-2" v-if="$page.props.auth.user.role !== 'viewer'">
                                <button
                                    @click="openEditModal(category)"
                                    class="inline-flex items-center text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                                >
                                    Edit
                                </button>
                                <button
                                    @click="deleteCategory(category.id)"
                                    class="inline-flex items-center text-xs font-semibold text-rose-600 hover:text-rose-800"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="categories.data.length === 0">
                            <td colspan="4" class="px-6 py-8 text-center text-slate-400">
                                Belum ada kategori yang ditambahkan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex items-center justify-between border-t border-slate-100 bg-white px-6 py-4" v-if="categories.links.length > 3">
                <div class="flex flex-1 justify-between sm:hidden">
                    <!-- Simple pagination for mobile -->
                </div>
                <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                    <div>
                        <!-- Showing details -->
                    </div>
                    <div>
                        <nav class="isolate inline-flex -space-x-px rounded-md shadow-sm" aria-label="Pagination">
                            <Link
                                v-for="(link, i) in categories.links"
                                :key="i"
                                :href="link.url || '#'"
                                :class="[
                                    'relative inline-flex items-center px-3 py-2 text-sm font-semibold focus:z-20',
                                    link.active
                                        ? 'z-10 bg-indigo-600 text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600'
                                        : 'text-slate-900 ring-1 ring-inset ring-slate-200 hover:bg-slate-50 focus:outline-offset-0',
                                    !link.url ? 'pointer-events-none opacity-40' : ''
                                ]"
                                v-html="link.label"
                            />
                        </nav>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add/Edit Category Modal -->
        <Modal :show="showModal" @close="closeModal" maxWidth="md">
            <div class="p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-4">
                    {{ editingCategory ? 'Edit Kategori' : 'Tambah Kategori' }}
                </h3>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Kategori</label>
                        <input
                            type="text"
                            v-model="form.name"
                            required
                            class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Contoh: Elektronik, ATK"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Deskripsi</label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Deskripsi singkat..."
                        />
                        <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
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
