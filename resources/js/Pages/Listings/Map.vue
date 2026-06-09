<script setup>
import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster/dist/MarkerCluster.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';
import L from 'leaflet';
import 'leaflet.markercluster';
import { Head, Link, router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    markers: Array,
    filters: Object,
    categories: Array,
    conditions: Array,
    districts: Array,
    sortOptions: Array,
});

const mapElement = ref(null);
const filterForm = ref({
    q: props.filters.q ?? '',
    category: props.filters.category ?? '',
    price_min: props.filters.price_min ?? '',
    price_max: props.filters.price_max ?? '',
    condition: props.filters.condition ?? '',
    district: props.filters.district ?? '',
    nego: props.filters.nego ?? false,
    sort: props.filters.sort ?? 'latest',
});

let map = null;
let clusterGroup = null;

const formatPrice = (value) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

const escapeHtml = (value) =>
    String(value ?? '').replace(
        /[&<>"']/g,
        (character) =>
            ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            })[character],
    );

const cleanFilters = () =>
    Object.fromEntries(
        Object.entries(filterForm.value).filter(([, value]) => value !== '' && value !== false && value !== null),
    );

const submitFilters = () => {
    router.get(route('listings.map'), cleanFilters(), {
        preserveState: true,
        preserveScroll: true,
    });
};

const popupHtml = (listing) => `
    <a href="${escapeHtml(listing.url)}" class="block w-56 overflow-hidden rounded-md bg-white text-gray-900">
        <img src="${escapeHtml(listing.photo_url || 'https://placehold.co/320x220?text=BJBO')}" alt="${escapeHtml(listing.title)}" class="h-28 w-full object-cover" />
        <span class="block px-3 pt-3 text-xs font-semibold text-emerald-700">${escapeHtml(listing.category)}</span>
        <strong class="block px-3 pt-1 text-sm leading-5">${escapeHtml(listing.title)}</strong>
        <span class="block px-3 py-3 text-sm font-bold">${formatPrice(listing.price)}</span>
    </a>
`;

onMounted(() => {
    map = L.map(mapElement.value, {
        zoomControl: true,
        scrollWheelZoom: true,
    }).setView([-1.4897, 102.0797], 11);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    clusterGroup = L.markerClusterGroup();

    props.markers.forEach((listing) => {
        const marker = L.marker([Number(listing.latitude), Number(listing.longitude)]).bindPopup(popupHtml(listing), {
            minWidth: 224,
        });
        clusterGroup.addLayer(marker);
    });

    map.addLayer(clusterGroup);

    if (props.markers.length > 0) {
        const bounds = clusterGroup.getBounds();
        if (bounds.isValid()) {
            map.fitBounds(bounds, { padding: [32, 32], maxZoom: 15 });
        }
    }
});

onBeforeUnmount(() => {
    map?.remove();
});
</script>

<template>
    <Head title="Peta Listing BJBO">
        <meta
            name="description"
            content="Lihat semua listing aktif BJBO di peta Bengkalis dengan marker cluster dan popup preview produk."
        />
    </Head>

    <main class="min-h-screen bg-gray-50">
        <header class="border-b border-border bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
                <Link :href="route('listings.index')" class="text-xl font-bold text-primary">BJBO</Link>
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('listings.index', cleanFilters())"
                        class="rounded-md border border-border px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100"
                    >
                        Feed View
                    </Link>
                    <Link
                        :href="route('listings.map', cleanFilters())"
                        class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground"
                    >
                        Map View
                    </Link>
                </div>
            </div>
        </header>

        <section class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <form class="mb-4 rounded-lg border border-border bg-white p-4 shadow-sm" @submit.prevent="submitFilters">
                <div class="grid gap-3 md:grid-cols-4 lg:grid-cols-8">
                    <input
                        v-model="filterForm.q"
                        type="search"
                        class="rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary lg:col-span-2"
                        placeholder="Cari produk..."
                    />
                    <select v-model="filterForm.category" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary">
                        <option value="">Kategori</option>
                        <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
                    </select>
                    <select v-model="filterForm.condition" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary">
                        <option value="">Kondisi</option>
                        <option v-for="condition in conditions" :key="condition.value" :value="condition.value">{{ condition.label }}</option>
                    </select>
                    <select v-model="filterForm.district" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary">
                        <option value="">Lokasi</option>
                        <option v-for="district in districts" :key="district" :value="district">{{ district }}</option>
                    </select>
                    <select v-model="filterForm.sort" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary">
                        <option v-for="option in sortOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <label class="flex items-center justify-center gap-2 rounded-md border border-border px-3 text-sm font-semibold text-gray-700">
                        <input v-model="filterForm.nego" type="checkbox" class="rounded border-gray-300 text-primary focus:ring-primary" />
                        Nego
                    </label>
                    <button type="submit" class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground">
                        Terapkan
                    </button>
                </div>
            </form>

            <div class="overflow-hidden rounded-lg border border-border bg-white shadow-sm">
                <div ref="mapElement" class="h-[72vh] min-h-[520px] w-full" />
            </div>
        </section>
    </main>
</template>
