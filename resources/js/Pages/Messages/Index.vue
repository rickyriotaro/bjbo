<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    conversations: Array,
});

const formatPrice = (value) => {
    if (!value) return '';

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
};
</script>

<template>
    <Head title="Pesan" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">Pesan</h2>
                    <p class="mt-1 text-sm text-gray-500">Semua percakapan buyer dan seller.</p>
                </div>
                <Link
                    :href="route('listings.index')"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground"
                >
                    Cari Produk
                </Link>
            </div>
        </template>

        <section class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="conversations.length" class="overflow-hidden rounded-lg border border-border bg-white shadow-sm">
                <Link
                    v-for="conversation in conversations"
                    :key="conversation.id"
                    :href="route('messages.show', conversation.id)"
                    class="flex gap-4 border-b border-border p-4 transition last:border-b-0 hover:bg-gray-50"
                >
                    <img
                        :src="conversation.listing.photo_url || 'https://placehold.co/120x120?text=BJBO'"
                        :alt="conversation.listing.title"
                        class="h-16 w-16 rounded-md object-cover"
                    />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="truncate font-semibold text-gray-950">
                                    {{ conversation.listing.title }}
                                </h3>
                                <p class="truncate text-sm text-gray-500">
                                    {{ conversation.other_user.name }} - {{ formatPrice(conversation.listing.price) }}
                                </p>
                            </div>
                            <span v-if="conversation.last_message_at" class="shrink-0 text-xs text-gray-400">
                                {{ conversation.last_message_at }}
                            </span>
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-3">
                            <p class="truncate text-sm text-gray-600">{{ conversation.last_message }}</p>
                            <span
                                v-if="conversation.unread_count > 0"
                                class="rounded-full bg-red-500 px-2 py-0.5 text-xs font-bold text-white"
                            >
                                {{ conversation.unread_count }}
                            </span>
                        </div>
                    </div>
                </Link>
            </div>

            <div v-else class="rounded-lg border border-border bg-white p-10 text-center shadow-sm">
                <h3 class="text-lg font-semibold text-gray-950">Belum ada percakapan</h3>
                <p class="mt-2 text-sm text-gray-500">Mulai dari tombol Chat Penjual di halaman detail listing.</p>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
