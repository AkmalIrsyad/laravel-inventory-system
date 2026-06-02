<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps<{
    products: {
        data: Array<{
            id: number;
            code: string;
            barcode: string | null;
            name: string;
            category: { name: string } | null;
            supplier: { name: string } | null;
            base_unit: { unit_name: string } | null;
            current_stock: number;
            min_stock: number;
            is_low_stock: boolean;
            image: string | null;
        }>;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
    categories: Array<{ id: number; name: string }>;
    filters: {
        search?: string;
        category_id?: string;
    };
}>();

const search = ref(props.filters.search || '');
const categoryId = ref(props.filters.category_id || '');

watch([search, categoryId], () => {
    router.get(route('products.index'), {
        search: search.value,
        category_id: categoryId.value,
    }, {
        preserveState: true,
        replace: true,
    });
});

function deleteProduct(id: number) {
    if (confirm('Apakah Anda yakin ingin menghapus produk ini?')) {
        router.delete(route('products.destroy', id));
    }
}
</script>

<template>
    <Head title="Daftar Produk" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                Katalog Produk
            </h2>
        </template>

        <template #actions>
            <Link
                v-if="$page.props.auth.user.role !== 'viewer'"
                :href="route('products.create')"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Produk
            </Link>
        </template>

        <!-- Filters Bar -->
        <div class="mb-5 flex flex-wrap gap-4 items-center justify-between">
            <div class="flex gap-3 flex-1 max-w-lg">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input
                        type="text"
                        v-model="search"
                        placeholder="Cari kode, nama, atau barcode..."
                        class="w-full rounded-lg border-slate-200 pl-10 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                    />
                </div>

                <select
                    v-model="categoryId"
                    class="rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 shadow-sm min-w-[150px]"
                >
                    <option value="">Semua Kategori</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                        {{ cat.name }}
                    </option>
                </select>
            </div>
        </div>

        <!-- Product Table -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3">Produk</th>
                            <th class="px-6 py-3">Kategori</th>
                            <th class="px-6 py-3">Supplier</th>
                            <th class="px-6 py-3 text-right">Stok Minimal</th>
                            <th class="px-6 py-3 text-right">Stok Aktual</th>
                            <th class="px-6 py-3">Satuan Dasar</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="product in products.data" :key="product.id" class="hover:bg-slate-50">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <img
                                        v-if="product.image"
                                        :src="`/storage/${product.image}`"
                                        class="h-10 w-10 rounded-lg object-cover bg-slate-100 border border-slate-200 flex-shrink-0"
                                        alt=""
                                    />
                                    <div v-else class="h-10 w-10 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 flex-shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900">
                                            <Link :href="route('products.show', product.id)" class="hover:text-indigo-600">
                                                {{ product.name }}
                                            </Link>
                                        </div>
                                        <div class="flex gap-2 items-center mt-0.5 text-xs font-semibold font-mono text-slate-500">
                                            <span>{{ product.code }}</span>
                                            <span v-if="product.barcode" class="text-[10px] bg-slate-100 text-slate-600 px-1 py-0.5 rounded border">
                                                {{ product.barcode }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-semibold text-slate-800">{{ product.category?.name || '-' }}</td>
                            <td class="px-6 py-4 text-slate-500 text-xs">{{ product.supplier?.name || '-' }}</td>
                            <td class="px-6 py-4 text-right font-medium text-slate-500">{{ product.min_stock }}</td>
                            <td class="px-6 py-4 text-right font-bold">
                                <span :class="product.is_low_stock ? 'text-rose-600 bg-rose-50 px-2 py-1 rounded border border-rose-200' : 'text-slate-900'">
                                    {{ product.current_stock }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-slate-500 text-xs font-medium">{{ product.base_unit?.unit_name || '-' }}</td>
                            <td class="px-6 py-4 text-right space-x-3">
                                <Link :href="route('products.show', product.id)" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                    Detail
                                </Link>
                                <Link
                                    v-if="$page.props.auth.user.role !== 'viewer'"
                                    :href="route('products.edit', product.id)"
                                    class="text-xs font-semibold text-slate-600 hover:text-slate-800"
                                >
                                    Edit
                                </Link>
                                <button
                                    v-if="$page.props.auth.user.role !== 'viewer'"
                                    @click="deleteProduct(product.id)"
                                    class="text-xs font-semibold text-rose-600 hover:text-rose-800"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="products.data.length === 0">
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                                Tidak ada produk ditemukan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex items-center justify-between border-t border-slate-100 bg-white px-6 py-4" v-if="products.links.length > 3">
                <div></div>
                <div>
                    <nav class="isolate inline-flex -space-x-px rounded-md shadow-sm">
                        <Link
                            v-for="(link, i) in products.links"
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
