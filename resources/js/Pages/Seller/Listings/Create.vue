<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ListingForm from './Partials/ListingForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    categories: Array,
    conditions: Array,
});
</script>

<template>
    <Head title="Buat Listing" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900">Buat Listing Baru</h2>
                <p class="mt-1 text-sm text-gray-500">Lengkapi info produk, foto, dan titik lokasi transaksi.</p>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <ListingForm mode="create" :categories="categories" :conditions="conditions" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
