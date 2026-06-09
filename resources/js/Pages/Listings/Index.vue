<script setup>
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    listings: Object,
    filters: Object,
    categories: Array,
    conditions: Array,
    districts: Array,
    sortOptions: Array,
});

const page = usePage();
const searchFocused = ref(false);
const suggestions = ref([]);
let autocompleteTimer = null;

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

const activeFilterCount = computed(() =>
    Object.entries(filterForm.value).filter(([key, value]) => {
        if (key === 'sort') return value !== 'latest';
        return value !== '' && value !== false;
    }).length,
);

const formatPrice = (value) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

const submitFilters = () => {
    router.get(route('listings.index'), cleanFilters(), {
        preserveState: true,
        preserveScroll: true,
    });
};

const cleanFilters = () =>
    Object.fromEntries(
        Object.entries(filterForm.value).filter(([, value]) => value !== '' && value !== false && value !== null),
    );

const resetFilters = () => {
    filterForm.value = {
        q: '',
        category: '',
        price_min: '',
        price_max: '',
        condition: '',
        district: '',
        nego: false,
        sort: 'latest',
    };
    router.get(route('listings.index'));
};

const useSuggestion = (suggestion) => {
    filterForm.value.q = suggestion;
    suggestions.value = [];
    submitFilters();
};

const closeSuggestions = () => {
    window.setTimeout(() => {
        searchFocused.value = false;
    }, 160);
};

watch(
    () => filterForm.value.q,
    (value) => {
        window.clearTimeout(autocompleteTimer);
        if (!value || value.length < 2) {
            suggestions.value = [];
            return;
        }

        autocompleteTimer = window.setTimeout(async () => {
            const response = await window.axios.get(route('listings.autocomplete'), {
                params: { q: value },
            });
            suggestions.value = response.data.suggestions ?? [];
        }, 220);
    },
);
</script>

<template>
    <Head title="Listing Produk Bengkalis">
        <meta
            name="description"
            content="Temukan listing terbaru BJBO: barang lokal Bengkalis dengan filter kategori, harga, kondisi, lokasi, dan nego."
        />
    </Head>

    <main class="min-h-screen bg-gray-50">
        <header class="border-b border-border bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
                <Link :href="route('listings.index')" class="text-xl font-bold text-primary">BJBO</Link>
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('listings.index', cleanFilters())"
                        class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground"
                    >
                        Feed View
                    </Link>
                    <Link
                        :href="route('listings.map', cleanFilters())"
                        class="rounded-md border border-border px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100"
                    >
                        Map View
                    </Link>
                    <Link
                        :href="page.props.auth?.user ? route('seller.listings.index') : route('login')"
                        class="hidden rounded-md px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100 sm:inline-flex"
                    >
                        Jual Barang
                    </Link>
                </div>
            </div>
        </header>

        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-col gap-2">
                <h1 class="text-2xl font-bold text-gray-950">Homepage Feed</h1>
                <p class="text-sm text-gray-500">Listing boosted aktif tampil paling atas, lalu produk terbaru Bengkalis.</p>
            </div>

            <form class="mb-6 rounded-lg border border-border bg-white p-4 shadow-sm" @submit.prevent="submitFilters">
                <div class="grid gap-4 lg:grid-cols-[1.4fr_0.8fr_0.8fr_0.8fr]">
                    <div class="relative">
                        <label class="text-sm font-semibold text-gray-700" for="search">Cari produk</label>
                        <input
                            id="search"
                            v-model="filterForm.q"
                            type="search"
                            autocomplete="off"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                            placeholder="Cari judul atau deskripsi..."
                            @focus="searchFocused = true"
                            @blur="closeSuggestions"
                        />
                        <div
                            v-if="searchFocused && suggestions.length"
                            class="absolute z-20 mt-1 w-full overflow-hidden rounded-md border border-border bg-white shadow-lg"
                        >
                            <button
                                v-for="suggestion in suggestions"
                                :key="suggestion"
                                type="button"
                                class="block w-full px-3 py-2 text-left text-sm hover:bg-emerald-50"
                                @click="useSuggestion(suggestion)"
                            >
                                {{ suggestion }}
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-gray-700" for="category">Kategori</label>
                        <select
                            id="category"
                            v-model="filterForm.category"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                        >
                            <option value="">Semua</option>
                            <option v-for="category in categories" :key="category" :value="category">
                                {{ category }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-gray-700" for="condition">Kondisi</label>
                        <select
                            id="condition"
                            v-model="filterForm.condition"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                        >
                            <option value="">Semua</option>
                            <option v-for="condition in conditions" :key="condition.value" :value="condition.value">
                                {{ condition.label }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-gray-700" for="sort">Sort</label>
                        <select
                            id="sort"
                            v-model="filterForm.sort"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                        >
                            <option v-for="option in sortOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="mt-4 grid gap-4 lg:grid-cols-[0.7fr_0.7fr_0.9fr_auto_auto] lg:items-end">
                    <div>
                        <label class="text-sm font-semibold text-gray-700" for="price_min">Harga min</label>
                        <input
                            id="price_min"
                            v-model="filterForm.price_min"
                            type="number"
                            min="0"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-gray-700" for="price_max">Harga max</label>
                        <input
                            id="price_max"
                            v-model="filterForm.price_max"
                            type="number"
                            min="0"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                        />
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-gray-700" for="district">Lokasi</label>
                        <select
                            id="district"
                            v-model="filterForm.district"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                        >
                            <option value="">Semua kecamatan</option>
                            <option v-for="district in districts" :key="district" :value="district">
                                {{ district }}
                            </option>
                        </select>
                    </div>

                    <label class="flex h-10 items-center gap-3 rounded-md border border-border px-4">
                        <input
                            v-model="filterForm.nego"
                            type="checkbox"
                            class="rounded border-gray-300 text-primary focus:ring-primary"
                        />
                        <span class="text-sm font-semibold text-gray-700">Nego</span>
                    </label>

                    <div class="flex gap-2">
                        <button
                            type="submit"
                            class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground"
                        >
                            Terapkan
                        </button>
                        <button
                            v-if="activeFilterCount"
                            type="button"
                            class="rounded-md border border-border px-4 py-2 text-sm font-semibold text-gray-700"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </div>
                </div>
            </form>

            <div v-if="listings.data.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="listing in listings.data"
                    :key="listing.id"
                    :href="route('listings.show', listing.slug)"
                    class="group overflow-hidden rounded-lg border border-border bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="relative aspect-[4/3] bg-gray-100">
                        <img
                            :src="listing.photo_url || 'https://placehold.co/640x480?text=BJBO'"
                            :alt="listing.title"
                            class="h-full w-full object-cover"
                        />
                        <span
                            v-if="listing.is_boosted"
                            class="absolute left-3 top-3 rounded bg-amber-400 px-2 py-1 text-xs font-bold text-amber-950 shadow"
                        >
                            Boosted
                        </span>
                    </div>
                    <div class="space-y-2 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate text-xs font-semibold text-primary">{{ listing.category }}</span>
                            <span class="rounded bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600">
                                {{ listing.condition_label }}
                            </span>
                        </div>
                        <h2 class="line-clamp-2 min-h-10 font-semibold text-gray-950 group-hover:text-primary">
                            {{ listing.title }}
                        </h2>
                        <p class="font-bold text-gray-950">
                            {{ formatPrice(listing.price) }}
                            <span v-if="listing.is_negotiable" class="text-xs font-semibold text-primary">nego</span>
                        </p>
                        <p class="text-xs text-gray-500">{{ listing.district }} - {{ listing.seller.name }}</p>
                    </div>
                </Link>
            </div>

            <div v-else class="rounded-lg border border-border bg-white p-10 text-center">
                <h2 class="text-lg font-semibold text-gray-950">Tidak ada listing cocok</h2>
                <p class="mt-2 text-sm text-gray-500">Coba longgarkan filter atau kata kunci pencarian.</p>
            </div>

            <div class="mt-8">
                <Pagination :links="listings.links" />
            </div>
        </section>
    </main>
</template>
