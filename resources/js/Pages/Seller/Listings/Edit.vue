<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ListingForm from './Partials/ListingForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    listing: Object,
    categories: Array,
    conditions: Array,
});
</script>

<template>
    <Head title="Edit Listing" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900">Edit Listing</h2>
                <p class="mt-1 text-sm text-gray-500">Perbarui detail produk tanpa kehilangan foto yang sudah ada.</p>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <ListingForm
                    mode="edit"
                    :listing="listing"
                    :categories="categories"
                    :conditions="conditions"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
