<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
    listings: Array,
    packages: Object,
    midtransClientKey: String,
    isProduction: Boolean,
});

const selectedListingId = ref(props.listings[0]?.id ?? '');
const selectedPackage = ref('basic');
const isLoading = ref(false);
const error = ref('');

const selectedListing = computed(() => props.listings.find((listing) => listing.id === selectedListingId.value));
const packageList = computed(() => Object.entries(props.packages).map(([key, value]) => ({ key, ...value })));

const formatPrice = (value) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

onMounted(() => {
    if (window.snap || !props.midtransClientKey) return;

    const script = document.createElement('script');
    script.src = props.isProduction
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js';
    script.setAttribute('data-client-key', props.midtransClientKey);
    document.head.appendChild(script);
});

const pay = async () => {
    if (!selectedListingId.value) return;

    isLoading.value = true;
    error.value = '';

    try {
        const response = await window.axios.post(route('seller.listings.boosts.store', selectedListingId.value), {
            package: selectedPackage.value,
        });

        if (window.snap && response.data.snap_token) {
            window.snap.pay(response.data.snap_token, {
                onSuccess: () => window.location.assign(route('seller.boosts.index')),
                onPending: () => window.location.assign(route('seller.boosts.index')),
                onError: () => {
                    error.value = 'Pembayaran gagal diproses Midtrans.';
                },
            });
            return;
        }

        if (response.data.redirect_url) {
            window.location.assign(response.data.redirect_url);
        }
    } catch (requestError) {
        error.value = requestError.response?.data?.message ?? 'Gagal membuat pembayaran boost.';
    } finally {
        isLoading.value = false;
    }
};
</script>

<template>
    <Head title="Boost Listing" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900">Boost Listing</h2>
                <p class="mt-1 text-sm text-gray-500">Pilih paket untuk menaikkan listing ke posisi prioritas feed.</p>
            </div>
        </template>

        <section class="mx-auto grid max-w-6xl gap-6 px-4 py-8 lg:grid-cols-[0.8fr_1.2fr] sm:px-6 lg:px-8">
            <aside class="rounded-lg border border-border bg-white p-5 shadow-sm">
                <h3 class="font-semibold text-gray-950">Listing</h3>
                <select v-model="selectedListingId" class="mt-3 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary">
                    <option v-for="listing in listings" :key="listing.id" :value="listing.id">{{ listing.title }}</option>
                </select>
                <div v-if="selectedListing" class="mt-4 flex gap-3 rounded-md bg-gray-50 p-3">
                    <img
                        :src="selectedListing.photo_url || 'https://placehold.co/120x120?text=BJBO'"
                        :alt="selectedListing.title"
                        class="h-16 w-16 rounded object-cover"
                    />
                    <div>
                        <p class="font-semibold text-gray-950">{{ selectedListing.title }}</p>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ selectedListing.is_boosted ? `Boost aktif sampai ${selectedListing.boost_expires_at}` : 'Belum boost aktif' }}
                        </p>
                    </div>
                </div>
            </aside>

            <div>
                <div class="grid gap-4 md:grid-cols-3">
                    <button
                        v-for="boostPackage in packageList"
                        :key="boostPackage.key"
                        type="button"
                        class="rounded-lg border bg-white p-5 text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                        :class="selectedPackage === boostPackage.key ? 'border-primary ring-2 ring-primary/20' : 'border-border'"
                        @click="selectedPackage = boostPackage.key"
                    >
                        <h3 class="text-lg font-bold text-gray-950">{{ boostPackage.name }}</h3>
                        <p class="mt-2 text-2xl font-bold text-primary">{{ formatPrice(boostPackage.amount) }}</p>
                        <p class="mt-2 text-sm text-gray-500">{{ boostPackage.description }}</p>
                    </button>
                </div>

                <div class="mt-6 rounded-lg border border-border bg-white p-5 shadow-sm">
                    <p v-if="error" class="mb-3 rounded-md bg-red-50 px-3 py-2 text-sm font-semibold text-red-700">{{ error }}</p>
                    <button
                        type="button"
                        :disabled="isLoading || !selectedListingId"
                        class="rounded-md bg-primary px-5 py-3 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                        @click="pay"
                    >
                        {{ isLoading ? 'Memproses...' : 'Bayar dengan Midtrans' }}
                    </button>
                </div>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
