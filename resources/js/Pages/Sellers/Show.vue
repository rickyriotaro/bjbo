<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps({
    seller: Object,
    reviews: Array,
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const showReport = ref(false);
const reportForm = useForm({
    reason: '',
    description: '',
});

const reasons = [
    { value: 'fraud', label: 'Penipuan' },
    { value: 'unfair_price', label: 'Harga Tidak Wajar' },
    { value: 'inappropriate_content', label: 'Konten Tidak Sesuai' },
    { value: 'spam', label: 'Spam' },
    { value: 'other', label: 'Lainnya' },
];

const submitReport = (sellerId) => {
    reportForm.post(route('sellers.reports.store', sellerId), {
        preserveScroll: true,
        onSuccess: () => {
            reportForm.reset();
            showReport.value = false;
        },
    });
};
</script>

<template>
    <Head :title="seller.name" />

    <main class="min-h-screen bg-gray-50">
        <header class="border-b border-border bg-white">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
                <Link :href="route('listings.index')" class="text-xl font-bold text-primary">BJBO</Link>
                <Link :href="route('wtb.index')" class="text-sm font-semibold text-gray-700">WTB</Link>
            </div>
        </header>

        <section class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="rounded-lg border border-border bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4">
                        <img
                            :src="seller.avatar_url || 'https://placehold.co/120x120?text=BJBO'"
                            :alt="seller.name"
                            class="h-20 w-20 rounded-full object-cover"
                        />
                        <div>
                            <h1 class="text-2xl font-bold text-gray-950">{{ seller.name }}</h1>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ [seller.district, seller.city].filter(Boolean).join(', ') || 'Bengkalis' }}
                            </p>
                            <p class="mt-1 text-sm text-gray-500">Bergabung {{ seller.joined_at }}</p>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <div class="rounded-md bg-amber-50 px-4 py-3 text-center">
                            <p class="text-xl font-bold text-amber-700">★ {{ seller.rating_avg || 0 }}</p>
                            <p class="text-xs font-medium text-amber-700">{{ seller.reviews_count }} ulasan</p>
                        </div>
                        <div class="rounded-md bg-emerald-50 px-4 py-3 text-center">
                            <p class="text-xl font-bold text-emerald-700">{{ seller.transactions_count }}</p>
                            <p class="text-xs font-medium text-emerald-700">transaksi</p>
                        </div>
                        <button
                            v-if="user && user.id !== seller.id"
                            type="button"
                            class="rounded-md border border-red-200 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50"
                            @click="showReport = !showReport"
                        >
                            Laporkan
                        </button>
                    </div>
                </div>

                <form v-if="showReport" class="mt-6 rounded-md border border-red-100 bg-red-50 p-4" @submit.prevent="submitReport(seller.id)">
                    <div class="grid gap-3 md:grid-cols-[0.8fr_1fr_auto] md:items-end">
                        <div>
                            <label class="text-sm font-semibold text-gray-700">Alasan</label>
                            <select v-model="reportForm.reason" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary">
                                <option value="">Pilih alasan</option>
                                <option v-for="reason in reasons" :key="reason.value" :value="reason.value">{{ reason.label }}</option>
                            </select>
                            <p v-if="reportForm.errors.reason" class="mt-1 text-sm text-red-600">{{ reportForm.errors.reason }}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-gray-700">Catatan</label>
                            <input v-model="reportForm.description" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary" />
                        </div>
                        <button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white">
                            Kirim
                        </button>
                    </div>
                </form>
            </div>

            <div class="mt-6 space-y-4">
                <article v-for="review in reviews" :key="review.id" class="rounded-lg border border-border bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="font-semibold text-gray-950">{{ review.reviewer.name }}</p>
                            <p class="text-sm text-amber-600">{{ '★'.repeat(review.rating) }}{{ '☆'.repeat(5 - review.rating) }}</p>
                        </div>
                        <span class="text-xs text-gray-400">{{ review.created_at }}</span>
                    </div>
                    <p v-if="review.comment" class="mt-3 text-sm leading-6 text-gray-700">{{ review.comment }}</p>
                    <Link
                        v-if="review.listing.slug"
                        :href="route('listings.show', review.listing.slug)"
                        class="mt-3 inline-flex text-sm font-semibold text-primary"
                    >
                        {{ review.listing.title }}
                    </Link>
                </article>
            </div>
        </section>
    </main>
</template>
