<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link, router } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';

const props = defineProps<{
    product?: {
        id: number;
        category_id: number;
        supplier_id: number | null;
        code: string;
        barcode: string | null;
        name: string;
        description: string | null;
        image: string | null;
        min_stock: number;
        units: Array<{
            id?: number;
            unit_name: string;
            conversion_factor: number;
            is_base_unit: boolean;
        }>;
    };
    categories: Array<{ id: number; name: string }>;
    suppliers: Array<{ id: number; name: string }>;
}>();

const isEdit = !!props.product;

const form = useForm({
    category_id: props.product?.category_id || '',
    supplier_id: props.product?.supplier_id || '',
    code: props.product?.code || '',
    barcode: props.product?.barcode || '',
    name: props.product?.name || '',
    description: props.product?.description || '',
    min_stock: props.product?.min_stock ?? 0,
    units: props.product?.units ? props.product.units.map(u => ({
        unit_name: u.unit_name,
        conversion_factor: u.conversion_factor,
        is_base_unit: u.is_base_unit,
    })) : [
        { unit_name: 'pcs', conversion_factor: 1, is_base_unit: true }
    ],
    image: null as File | null,
});

function addUnit() {
    form.units.push({
        unit_name: '',
        conversion_factor: 1,
        is_base_unit: false,
    });
}

function removeUnit(index: number) {
    if (form.units[index].is_base_unit && form.units.length > 1) {
        // If removing base unit, set another one as base first
        const otherIndex = index === 0 ? 1 : 0;
        form.units[otherIndex].is_base_unit = true;
        form.units[otherIndex].conversion_factor = 1;
    }
    form.units.splice(index, 1);
}

function setBaseUnit(index: number) {
    form.units.forEach((u, i) => {
        if (i === index) {
            u.is_base_unit = true;
            u.conversion_factor = 1;
        } else {
            u.is_base_unit = false;
        }
    });
}

function handleImageChange(e: Event) {
    const files = (e.target as HTMLInputElement).files;
    if (files && files.length > 0) {
        form.image = files[0];
    }
}

function submit() {
    // Client-side verification: exactly one base unit
    const baseCount = form.units.filter(u => u.is_base_unit).length;
    if (baseCount !== 1) {
        alert('Harus ada tepat satu Satuan Dasar.');
        return;
    }

    if (isEdit && props.product) {
        // Inertia file upload PUT workaround
        router.post(route('products.update', props.product.id), {
            _method: 'put',
            ...form.data(),
        } as any);
    } else {
        form.post(route('products.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? 'Edit Produk' : 'Tambah Produk'" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">
                {{ isEdit ? 'Ubah Informasi Produk' : 'Daftarkan Produk Baru' }}
            </h2>
        </template>

        <form @submit.prevent="submit" class="space-y-6 max-w-4xl">
            <!-- Grid Utama -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Data Detail -->
                <div class="md:col-span-2 space-y-5 bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                    <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2">Informasi Utama</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Kode SKU / Produk</label>
                            <input
                                type="text"
                                v-model="form.code"
                                required
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Contoh: ELK-001"
                            />
                            <p v-if="form.errors.code" class="mt-1 text-xs text-rose-600">{{ form.errors.code }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Barcode (EAN/UPC)</label>
                            <input
                                type="text"
                                v-model="form.barcode"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono"
                                placeholder="Scan / masukkan barcode"
                            />
                            <p v-if="form.errors.barcode" class="mt-1 text-xs text-rose-600">{{ form.errors.barcode }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Produk</label>
                        <input
                            type="text"
                            v-model="form.name"
                            required
                            class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Nama lengkap barang"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Kategori</label>
                            <select
                                v-model="form.category_id"
                                required
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="" disabled>Pilih Kategori</option>
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                    {{ cat.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.category_id" class="mt-1 text-xs text-rose-600">{{ form.errors.category_id }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Supplier Default</label>
                            <select
                                v-model="form.supplier_id"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Pilih Supplier (Opsional)</option>
                                <option v-for="sup in suppliers" :key="sup.id" :value="sup.id">
                                    {{ sup.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.supplier_id" class="mt-1 text-xs text-rose-600">{{ form.errors.supplier_id }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Deskripsi Produk</label>
                        <textarea
                            v-model="form.description"
                            rows="4"
                            class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Detail produk, lokasi penyimpanan, dll..."
                        />
                    </div>
                </div>

                <!-- Foto & Stok minimal -->
                <div class="space-y-5 bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-2 mb-4">Pengaturan & Gambar</h3>

                        <!-- Image Upload -->
                        <div class="mb-5">
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Foto Produk</label>
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="props.product?.image && !form.image"
                                    :src="`/storage/${props.product.image}`"
                                    class="h-16 w-16 rounded-lg object-cover border border-slate-200"
                                />
                                <input
                                    type="file"
                                    @change="handleImageChange"
                                    accept="image/*"
                                    class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                                />
                            </div>
                            <p v-if="form.errors.image" class="mt-1 text-xs text-rose-600">{{ form.errors.image }}</p>
                        </div>

                        <!-- Min Stock -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Stok Minimal Alert</label>
                            <input
                                type="number"
                                v-model.number="form.min_stock"
                                min="0"
                                required
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <p class="text-xs text-slate-400 mt-1">Sistem akan menampilkan tanda peringatan jika stok aktual di bawah angka ini.</p>
                            <p v-if="form.errors.min_stock" class="mt-1 text-xs text-rose-600">{{ form.errors.min_stock }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Satuan & Konversi -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Unit Satuan & Multi-Satuan</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Tentukan nama satuan dasar (misal: pcs) dan satuan lainnya yang dikonversi dari satuan dasar.</p>
                    </div>
                    <button
                        type="button"
                        @click="addUnit"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                    >
                        Tambah Satuan
                    </button>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="(unit, index) in form.units"
                        :key="index"
                        class="flex items-center gap-4 bg-slate-50 p-3 rounded-lg border border-slate-100"
                    >
                        <!-- Nama Satuan -->
                        <div class="flex-1">
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Satuan</label>
                            <input
                                type="text"
                                v-model="unit.unit_name"
                                required
                                placeholder="Contoh: pcs, box, lusin, rim"
                                class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 bg-white"
                            />
                        </div>

                        <!-- Faktor Konversi -->
                        <div class="w-48">
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Faktor Konversi</label>
                            <div class="relative">
                                <input
                                    type="number"
                                    step="0.0001"
                                    v-model.number="unit.conversion_factor"
                                    :disabled="unit.is_base_unit"
                                    required
                                    class="w-full rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 bg-white disabled:bg-slate-100 disabled:text-slate-400"
                                />
                                <span class="absolute inset-y-0 right-3 flex items-center text-xs text-slate-400 font-semibold">
                                    Base Unit
                                </span>
                            </div>
                        </div>

                        <!-- Checkbox Satuan Dasar -->
                        <div class="flex items-center pt-5">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input
                                    type="radio"
                                    name="base_unit_selector"
                                    :checked="unit.is_base_unit"
                                    @change="setBaseUnit(index)"
                                    class="rounded-full border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                <span class="text-xs font-semibold text-slate-700">Set Dasar</span>
                            </label>
                        </div>

                        <!-- Hapus Button -->
                        <div class="pt-5" v-if="form.units.length > 1">
                            <button
                                type="button"
                                @click="removeUnit(index)"
                                class="rounded-lg p-2 text-rose-600 hover:bg-rose-50"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aksi Form -->
            <div class="flex justify-end gap-3">
                <Link
                    :href="route('products.index')"
                    class="rounded-lg border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Kembali
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-50"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Produk' }}
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
