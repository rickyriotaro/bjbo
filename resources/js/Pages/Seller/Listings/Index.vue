<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

defineProps({
    listings: Object,
    statusOptions: Array,
});

const page = usePage();

const formatPrice = (value) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

const updateStatus = (listing, event) => {
    router.patch(route('seller.listings.status', listing.id), {
        status: event.target.value,
    }, {
        preserveScroll: true,
    });
};

const destroy = (listing) => {
    if (!window.confirm(`Hapus listing "${listing.title}"?`)) return;

    router.delete(route('seller.listings.destroy', listing.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Dashboard Seller" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-900">Dashboard Seller</h2>
                    <p class="mt-1 text-sm text-gray-500">Kelola listing, status stok, dan publikasi produkmu.</p>
                </div>
                <Link :href="route('seller.listings.create')">
                    <PrimaryButton>Buat Listing</PrimaryButton>
                </Link>
                <Link :href="route('seller.boosts.index')">
                    <SecondaryButton>Boost Listing</SecondaryButton>
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
                <div
                    v-if="page.props.flash?.success"
                    class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"
                >
                    {{ page.props.flash.success }}
                </div>

                <div class="overflow-hidden rounded-lg border border-border bg-white shadow-sm">
                    <div v-if="listings.data.length" class="divide-y divide-border">
                        <article
                            v-for="listing in listings.data"
                            :key="listing.id"
                            class="grid gap-4 p-4 md:grid-cols-[96px_1fr_auto] md:items-center"
                        >
                            <img
                                :src="listing.photo_url || 'https://placehold.co/320x240?text=BJBO'"
                                :alt="listing.title"
                                class="h-24 w-24 rounded-md object-cover"
                            />

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">
                                        {{ listing.status_label }}
                                    </span>
                                    <span class="text-xs text-gray-500">{{ listing.category }}</span>
                                </div>
                                <h3 class="mt-2 truncate text-base font-semibold text-gray-950">
                                    {{ listing.title }}
                                </h3>
                                <p class="mt-1 text-sm font-semibold text-gray-800">
                                    {{ formatPrice(listing.price) }}
                                    <span v-if="listing.is_negotiable" class="font-normal text-gray-500">nego</span>
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ listing.district }} · {{ listing.created_at }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 md:justify-end">
                                <select
                                    :value="listing.status"
                                    class="rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary"
                                    @change="updateStatus(listing, $event)"
                                >
                                    <option
                                        v-for="option in statusOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
                                </select>

                                <Link :href="route('seller.listings.edit', listing.id)">
                                    <SecondaryButton>Edit</SecondaryButton>
                                </Link>
                                <button
                                    type="button"
                                    class="rounded-md border border-red-200 px-4 py-2 text-sm font-semibold text-red-600 transition hover:bg-red-50"
                                    @click="destroy(listing)"
                                >
                                    Hapus
                                </button>
                            </div>
                        </article>
                    </div>

                    <div v-else class="p-10 text-center">
                        <h3 class="text-lg font-semibold text-gray-950">Belum ada listing</h3>
                        <p class="mt-2 text-sm text-gray-500">Mulai dari satu produk dengan foto yang jelas.</p>
                        <Link class="mt-5 inline-flex" :href="route('seller.listings.create')">
                            <PrimaryButton>Buat Listing</PrimaryButton>
                        </Link>
                    </div>
                </div>

                <Pagination :links="listings.links" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
