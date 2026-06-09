<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <nav v-if="links.length > 3" class="flex flex-wrap items-center gap-2">
        <template v-for="link in links" :key="link.label">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="rounded-md border px-3 py-2 text-sm transition"
                :class="
                    link.active
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-border bg-white text-gray-700 hover:bg-gray-50'
                "
                v-html="link.label"
            />
            <span
                v-else
                class="rounded-md border border-border bg-gray-50 px-3 py-2 text-sm text-gray-400"
                v-html="link.label"
            />
        </template>
    </nav>
</template>
