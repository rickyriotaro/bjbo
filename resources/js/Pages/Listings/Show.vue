<script setup>
import MapPicker from '@/Components/MapPicker.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    listing: Object,
    seo: Object,
});

const activePhoto = ref(props.listing.photos[0]?.url ?? props.listing.photo_url);
const latitude = computed(() => props.listing.latitude);
const longitude = computed(() => props.listing.longitude);
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);
const canChatSeller = computed(() => currentUser.value && currentUser.value.id !== props.listing.seller.id);
const showReport = ref(false);
const reviewForm = useForm({
    rating: 5,
    comment: '',
});
const reportForm = useForm({
    reason: '',
    description: '',
});
const reportReasons = [
    { value: 'fraud', label: 'Penipuan' },
    { value: 'unfair_price', label: 'Harga Tidak Wajar' },
    { value: 'inappropriate_content', label: 'Konten Tidak Sesuai' },
    { value: 'spam', label: 'Spam' },
    { value: 'other', label: 'Lainnya' },
];

const formatPrice = (value) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

const submitReview = () => {
    reviewForm.post(route('listings.reviews.store', props.listing.slug), {
        preserveScroll: true,
        onSuccess: () => reviewForm.reset('comment'),
    });
};

const submitReport = () => {
    reportForm.post(route('listings.reports.store', props.listing.slug), {
        preserveScroll: true,
        onSuccess: () => {
            reportForm.reset();
            showReport.value = false;
        },
    });
};
</script>

<template>
    <Head :title="seo.title">
        <meta name="description" :content="seo.description" />
        <meta property="og:title" :content="seo.title" />
        <meta property="og:description" :content="seo.description" />
        <meta property="og:type" :content="seo.type" />
        <meta property="og:url" :content="seo.url" />
        <meta v-if="seo.image" property="og:image" :content="seo.image" />
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" :content="seo.title" />
        <meta name="twitter:description" :content="seo.description" />
        <meta v-if="seo.image" name="twitter:image" :content="seo.image" />
    </Head>

    <main class="min-h-screen bg-gray-50">
        <header class="border-b border-border bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
                <Link :href="route('listings.index')" class="text-xl font-bold text-primary">BJBO</Link>
                <Link
                    :href="route('seller.listings.index')"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground"
                >
                    Jual Barang
                </Link>
            </div>
        </header>

        <section class="mx-auto grid max-w-7xl gap-8 px-4 py-8 lg:grid-cols-[1.15fr_0.85fr] sm:px-6 lg:px-8">
            <div class="space-y-4">
                <div class="overflow-hidden rounded-lg border border-border bg-white shadow-sm">
                    <img
                        :src="activePhoto || 'https://placehold.co/960x720?text=BJBO'"
                        :alt="listing.title"
                        class="aspect-[4/3] w-full object-cover"
                    />
                </div>

                <div class="grid grid-cols-4 gap-3 sm:grid-cols-8">
                    <button
                        v-for="photo in listing.photos"
                        :key="photo.id"
                        type="button"
                        class="aspect-square overflow-hidden rounded-md border bg-white"
                        :class="photo.url === activePhoto ? 'border-primary ring-2 ring-primary/20' : 'border-border'"
                        @click="activePhoto = photo.url"
                    >
                        <img :src="photo.thumbnail_url || photo.url" class="h-full w-full object-cover" />
                    </button>
                </div>

                <article class="rounded-lg border border-border bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-950">Deskripsi</h2>
                    <p class="mt-4 whitespace-pre-line text-sm leading-6 text-gray-700">
                        {{ listing.description }}
                    </p>
                </article>

                <article
                    v-if="listing.vehicle_detail"
                    class="rounded-lg border border-border bg-white p-6 shadow-sm"
                >
                    <h2 class="text-lg font-semibold text-gray-950">Spesifikasi kendaraan</h2>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-md bg-gray-50 p-3">
                            <dt class="text-xs font-medium text-gray-500">Jenis</dt>
                            <dd class="mt-1 font-semibold text-gray-950">{{ listing.vehicle_detail.vehicle_type_label }}</dd>
                        </div>
                        <div class="rounded-md bg-gray-50 p-3">
                            <dt class="text-xs font-medium text-gray-500">Merek</dt>
                            <dd class="mt-1 font-semibold text-gray-950">{{ listing.vehicle_detail.brand }}</dd>
                        </div>
                        <div class="rounded-md bg-gray-50 p-3">
                            <dt class="text-xs font-medium text-gray-500">Model</dt>
                            <dd class="mt-1 font-semibold text-gray-950">{{ listing.vehicle_detail.model }}</dd>
                        </div>
                        <div class="rounded-md bg-gray-50 p-3">
                            <dt class="text-xs font-medium text-gray-500">Tahun</dt>
                            <dd class="mt-1 font-semibold text-gray-950">{{ listing.vehicle_detail.year }}</dd>
                        </div>
                        <div class="rounded-md bg-gray-50 p-3">
                            <dt class="text-xs font-medium text-gray-500">Mesin</dt>
                            <dd class="mt-1 font-semibold text-gray-950">{{ listing.vehicle_detail.engine_capacity_cc }} CC</dd>
                        </div>
                        <div class="rounded-md bg-gray-50 p-3">
                            <dt class="text-xs font-medium text-gray-500">Kondisi</dt>
                            <dd class="mt-1 font-semibold text-gray-950">{{ listing.vehicle_detail.condition_score }}/5</dd>
                        </div>
                        <div class="rounded-md bg-gray-50 p-3 sm:col-span-2">
                            <dt class="text-xs font-medium text-gray-500">Surat</dt>
                            <dd class="mt-1 font-semibold text-gray-950">{{ listing.vehicle_detail.documents_label }}</dd>
                        </div>
                    </dl>
                </article>

                <article class="rounded-lg border border-border bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-lg font-semibold text-gray-950">Lokasi transaksi</h2>
                    <MapPicker :latitude="latitude" :longitude="longitude" />
                    <p class="mt-3 text-sm text-gray-500">
                        {{ listing.district }}, {{ listing.city }} · {{ listing.latitude }}, {{ listing.longitude }}
                    </p>
                </article>
            </div>

            <aside class="space-y-4">
                <section class="rounded-lg border border-border bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-2">
                        <span class="rounded bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">
                            {{ listing.status_label }}
                        </span>
                        <span class="text-xs font-medium text-gray-500">{{ listing.category }}</span>
                    </div>
                    <h1 class="mt-4 text-2xl font-bold leading-tight text-gray-950">
                        {{ listing.title }}
                    </h1>
                    <p class="mt-4 text-3xl font-bold text-gray-950">
                        {{ formatPrice(listing.price) }}
                    </p>
                    <p v-if="listing.is_negotiable" class="mt-1 text-sm font-medium text-primary">Harga bisa nego</p>
                    <div class="mt-6">
                        <Link
                            v-if="canChatSeller"
                            :href="route('listings.chat', listing.slug)"
                            method="post"
                            as="button"
                            class="w-full rounded-md bg-primary px-4 py-3 text-center text-sm font-semibold text-primary-foreground"
                        >
                            Chat Penjual
                        </Link>
                        <Link
                            v-else-if="!currentUser"
                            :href="route('login')"
                            class="block w-full rounded-md bg-primary px-4 py-3 text-center text-sm font-semibold text-primary-foreground"
                        >
                            Login untuk Chat Penjual
                        </Link>
                    </div>

                    <dl class="mt-6 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-md bg-gray-50 p-3">
                            <dt class="text-gray-500">Kondisi</dt>
                            <dd class="mt-1 font-semibold text-gray-950">
                                {{ listing.condition_label }}
                            </dd>
                        </div>
                        <div class="rounded-md bg-gray-50 p-3">
                            <dt class="text-gray-500">Kecamatan</dt>
                            <dd class="mt-1 font-semibold text-gray-950">{{ listing.district }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-lg border border-border bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-950">Seller</h2>
                    <div class="mt-4 flex items-center gap-3">
                        <img
                            :src="listing.seller.avatar_url || 'https://placehold.co/96x96?text=BJBO'"
                            :alt="listing.seller.name"
                            class="h-14 w-14 rounded-full object-cover"
                        />
                        <div>
                            <p class="font-semibold text-gray-950">{{ listing.seller.name }}</p>
                            <p class="text-sm text-gray-500">Bergabung {{ listing.seller.joined_at }}</p>
                        </div>
                    </div>
                    <div class="mt-5 space-y-2 text-sm text-gray-700">
                        <p v-if="listing.seller.phone">Telepon: {{ listing.seller.phone }}</p>
                        <p>Email: {{ listing.seller.email }}</p>
                        <p v-if="listing.seller.district || listing.seller.city">
                            Lokasi: {{ [listing.seller.district, listing.seller.city].filter(Boolean).join(', ') }}
                        </p>
                        <p>
                            Rating: ★ {{ listing.seller_rating.average || 0 }} dari {{ listing.seller_rating.count }} ulasan
                        </p>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <Link
                            :href="route('sellers.show', listing.seller.id)"
                            class="rounded-md border border-border px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            Profil Seller
                        </Link>
                        <button
                            v-if="currentUser && currentUser.id !== listing.seller.id"
                            type="button"
                            class="rounded-md border border-red-200 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50"
                            @click="showReport = !showReport"
                        >
                            Laporkan
                        </button>
                    </div>
                    <form v-if="showReport" class="mt-5 rounded-md border border-red-100 bg-red-50 p-4" @submit.prevent="submitReport">
                        <label class="text-sm font-semibold text-gray-700">Alasan laporan</label>
                        <select v-model="reportForm.reason" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary">
                            <option value="">Pilih alasan</option>
                            <option v-for="reason in reportReasons" :key="reason.value" :value="reason.value">{{ reason.label }}</option>
                        </select>
                        <p v-if="reportForm.errors.reason" class="mt-1 text-sm text-red-600">{{ reportForm.errors.reason }}</p>
                        <textarea
                            v-model="reportForm.description"
                            rows="3"
                            class="mt-3 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary"
                            placeholder="Catatan tambahan"
                        />
                        <button type="submit" class="mt-3 rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white">
                            Kirim Laporan
                        </button>
                    </form>
                </section>

                <section v-if="listing.can_review" class="rounded-lg border border-border bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-950">Beri Rating Seller</h2>
                    <form class="mt-4 space-y-4" @submit.prevent="submitReview">
                        <div>
                            <label class="text-sm font-semibold text-gray-700">Rating</label>
                            <select v-model="reviewForm.rating" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary">
                                <option v-for="rating in [5, 4, 3, 2, 1]" :key="rating" :value="rating">
                                    {{ rating }} bintang
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-gray-700">Ulasan opsional</label>
                            <textarea v-model="reviewForm.comment" rows="3" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary" />
                        </div>
                        <button type="submit" class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground">
                            Kirim Ulasan
                        </button>
                    </form>
                </section>
            </aside>
        </section>
    </main>
</template>
