<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    reports: Object,
});

const resolveReport = (report) => {
    router.patch(route('admin.reports.resolve', report.id), {}, { preserveScroll: true });
};

const suspendTarget = (report) => {
    if (report.target.type === 'listing') {
        router.patch(route('admin.listings.suspend', report.target.id), {}, { preserveScroll: true });
        return;
    }

    router.patch(route('admin.users.suspend', report.target.id), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Admin Moderasi" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-900">Admin Moderasi</h2>
                <p class="mt-1 text-sm text-gray-500">Review laporan masuk dan suspend konten bermasalah.</p>
            </div>
        </template>

        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-lg border border-border bg-white shadow-sm">
                <article v-for="report in reports.data" :key="report.id" class="border-b border-border p-5 last:border-b-0">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-red-50 px-2 py-1 text-xs font-semibold text-red-700">{{ report.reason_label }}</span>
                                <span class="rounded bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">{{ report.status }}</span>
                                <span class="text-xs text-gray-500">{{ report.created_at }}</span>
                            </div>
                            <h3 class="mt-3 text-lg font-semibold text-gray-950">
                                {{ report.target.type === 'listing' ? 'Listing' : 'Akun' }}: {{ report.target.title }}
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Dilaporkan oleh {{ report.reporter.name }} - status target {{ report.target.status }}
                            </p>
                            <p v-if="report.description" class="mt-3 text-sm leading-6 text-gray-700">{{ report.description }}</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap gap-2">
                            <button
                                type="button"
                                class="rounded-md border border-border px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                                @click="resolveReport(report)"
                            >
                                Resolve
                            </button>
                            <button
                                type="button"
                                class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white"
                                @click="suspendTarget(report)"
                            >
                                Suspend {{ report.target.type === 'listing' ? 'Listing' : 'Akun' }}
                            </button>
                        </div>
                    </div>
                </article>

                <div v-if="!reports.data.length" class="p-10 text-center">
                    <h3 class="text-lg font-semibold text-gray-950">Belum ada laporan</h3>
                    <p class="mt-2 text-sm text-gray-500">Antrian moderasi kosong.</p>
                </div>
            </div>

            <div class="mt-8">
                <Pagination :links="reports.links" />
            </div>
        </section>
    </AuthenticatedLayout>
</template>
