<script setup>
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps({
    wtbs: Object,
    categories: Array,
    districts: Array,
});

const page = usePage();
const showForm = ref(false);
const user = computed(() => page.props.auth?.user);

const form = useForm({
    title: '',
    category: '',
    description: '',
    budget_min: '',
    budget_max: '',
    district: '',
});

const formatPrice = (value) => {
    if (!value) return 'Terbuka';

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
};

const budgetLabel = (wtb) => {
    if (wtb.budget_min && wtb.budget_max) return `${formatPrice(wtb.budget_min)} - ${formatPrice(wtb.budget_max)}`;
    if (wtb.budget_min) return `Mulai ${formatPrice(wtb.budget_min)}`;
    if (wtb.budget_max) return `Maks ${formatPrice(wtb.budget_max)}`;
    return 'Budget terbuka';
};

const submit = () => {
    form.post(route('wtb.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
    });
};

const updateStatus = (wtb, status) => {
    router.patch(route('wtb.status', wtb.id), { status }, { preserveScroll: true });
};
</script>

<template>
    <Head title="Want to Buy" />

    <main class="min-h-screen bg-gray-50">
        <header class="border-b border-border bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
                <Link :href="route('listings.index')" class="text-xl font-bold text-primary">BJBO</Link>
                <div class="flex items-center gap-3">
                    <Link :href="route('listings.index')" class="text-sm font-semibold text-gray-700">Marketplace</Link>
                    <button
                        v-if="user"
                        type="button"
                        class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground"
                        @click="showForm = !showForm"
                    >
                        Buat WTB
                    </button>
                    <Link v-else :href="route('login')" class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground">
                        Login untuk WTB
                    </Link>
                </div>
            </div>
        </header>

        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-950">Want to Buy</h1>
                <p class="mt-1 text-sm text-gray-500">Buyer mencari barang, seller bisa langsung menawarkan lewat chat.</p>
            </div>

            <form v-if="showForm" class="mb-6 rounded-lg border border-border bg-white p-5 shadow-sm" @submit.prevent="submit">
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Judul kebutuhan</label>
                        <input v-model="form.title" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary" />
                        <p v-if="form.errors.title" class="mt-1 text-sm text-red-600">{{ form.errors.title }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Kategori</label>
                        <select v-model="form.category" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary">
                            <option value="">Pilih kategori</option>
                            <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
                        </select>
                        <p v-if="form.errors.category" class="mt-1 text-sm text-red-600">{{ form.errors.category }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Budget min</label>
                        <input v-model="form.budget_min" type="number" min="0" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary" />
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Budget max</label>
                        <input v-model="form.budget_max" type="number" min="0" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary" />
                        <p v-if="form.errors.budget_max" class="mt-1 text-sm text-red-600">{{ form.errors.budget_max }}</p>
                    </div>
                    <div>
                        <label class="text-sm font-semibold text-gray-700">Lokasi kecamatan</label>
                        <select v-model="form.district" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary">
                            <option value="">Pilih kecamatan</option>
                            <option v-for="district in districts" :key="district" :value="district">{{ district }}</option>
                        </select>
                        <p v-if="form.errors.district" class="mt-1 text-sm text-red-600">{{ form.errors.district }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-sm font-semibold text-gray-700">Deskripsi</label>
                        <textarea v-model="form.description" rows="4" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary" />
                        <p v-if="form.errors.description" class="mt-1 text-sm text-red-600">{{ form.errors.description }}</p>
                    </div>
                </div>
                <div class="mt-4 flex justify-end">
                    <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground disabled:opacity-50">
                        Posting WTB
                    </button>
                </div>
            </form>

            <div v-if="wtbs.data.length" class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <article v-for="wtb in wtbs.data" :key="wtb.id" class="rounded-lg border border-border bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <span class="rounded bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">{{ wtb.status_label }}</span>
                        <span class="text-xs text-gray-500">{{ wtb.created_at }}</span>
                    </div>
                    <h2 class="mt-3 text-lg font-semibold text-gray-950">{{ wtb.title }}</h2>
                    <p class="mt-2 line-clamp-3 text-sm leading-6 text-gray-600">{{ wtb.description }}</p>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-md bg-gray-50 p-3">
                            <dt class="text-gray-500">Budget</dt>
                            <dd class="mt-1 font-semibold text-gray-950">{{ budgetLabel(wtb) }}</dd>
                        </div>
                        <div class="rounded-md bg-gray-50 p-3">
                            <dt class="text-gray-500">Lokasi</dt>
                            <dd class="mt-1 font-semibold text-gray-950">{{ wtb.district }}</dd>
                        </div>
                    </dl>
                    <div class="mt-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-gray-950">{{ wtb.buyer.name }}</p>
                            <p class="text-xs text-gray-500">{{ wtb.category }}</p>
                        </div>
                        <Link
                            v-if="user && user.id !== wtb.buyer.id"
                            :href="route('wtb.chat', wtb.id)"
                            method="post"
                            as="button"
                            class="rounded-md bg-primary px-3 py-2 text-sm font-semibold text-primary-foreground"
                        >
                            Chat Buyer
                        </Link>
                        <button
                            v-else-if="user && user.id === wtb.buyer.id"
                            type="button"
                            class="rounded-md border border-border px-3 py-2 text-sm font-semibold text-gray-700"
                            @click="updateStatus(wtb, 'fulfilled')"
                        >
                            Sudah Mendapatkan
                        </button>
                    </div>
                </article>
            </div>

            <div v-else class="rounded-lg border border-border bg-white p-10 text-center shadow-sm">
                <h2 class="text-lg font-semibold text-gray-950">Belum ada WTB aktif</h2>
                <p class="mt-2 text-sm text-gray-500">Posting kebutuhan pertama agar seller bisa menawarkan barang.</p>
            </div>

            <div class="mt-8">
                <Pagination :links="wtbs.links" />
            </div>
        </section>
    </main>
</template>
