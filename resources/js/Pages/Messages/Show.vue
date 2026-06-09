<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    conversation: Object,
    messages: Array,
});

const page = usePage();
const currentUserId = computed(() => page.props.auth.user.id);
const chatMessages = ref([...props.messages]);
const body = ref('');
const image = ref(null);
const imagePreview = ref('');
const isSending = ref(false);
const errors = ref({});
const threadElement = ref(null);

const formatPrice = (value) => {
    if (!value) return '';

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
};

const scrollToBottom = () => {
    nextTick(() => {
        if (!threadElement.value) return;

        threadElement.value.scrollTop = threadElement.value.scrollHeight;
    });
};

const appendMessage = (message) => {
    if (chatMessages.value.some((item) => item.id === message.id)) return;

    chatMessages.value.push(message);
    scrollToBottom();
};

const markConversationAsRead = async () => {
    const response = await window.axios.patch(route('messages.read', props.conversation.id));

    window.dispatchEvent(
        new CustomEvent('bjbo:messages-unread-count', {
            detail: { count: response.data.unread_messages_count },
        }),
    );
};

const onImageChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    image.value = file;
    errors.value = {};

    if (imagePreview.value) {
        URL.revokeObjectURL(imagePreview.value);
    }

    imagePreview.value = file ? URL.createObjectURL(file) : '';
};

const clearImage = () => {
    if (imagePreview.value) {
        URL.revokeObjectURL(imagePreview.value);
    }

    image.value = null;
    imagePreview.value = '';
};

const sendMessage = async () => {
    if (isSending.value || (!body.value.trim() && !image.value)) return;

    isSending.value = true;
    errors.value = {};

    const payload = new FormData();
    payload.append('body', body.value);
    if (image.value) payload.append('image', image.value);

    try {
        const response = await window.axios.post(route('messages.store', props.conversation.id), payload, {
            headers: {
                Accept: 'application/json',
                'Content-Type': 'multipart/form-data',
            },
        });

        appendMessage(response.data.message);
        body.value = '';
        clearImage();
    } catch (error) {
        errors.value = error.response?.data?.errors ?? {
            body: ['Pesan gagal dikirim. Coba lagi.'],
        };
    } finally {
        isSending.value = false;
    }
};

onMounted(() => {
    scrollToBottom();

    if (!window.Echo) return;

    window.Echo.private(`conversation.${props.conversation.id}`)
        .listen('.message.sent', async (event) => {
            appendMessage(event.message);

            if (event.message.sender_id !== currentUserId.value) {
                await markConversationAsRead();
            }
        })
        .listen('.messages.read', (event) => {
            if (event.reader_id === currentUserId.value) return;

            chatMessages.value = chatMessages.value.map((message) =>
                event.message_ids.includes(message.id)
                    ? { ...message, read_at: new Date().toISOString() }
                    : message,
            );
        });
});

onBeforeUnmount(() => {
    if (imagePreview.value) {
        URL.revokeObjectURL(imagePreview.value);
    }

    if (window.Echo) {
        window.Echo.leave(`conversation.${props.conversation.id}`);
    }
});
</script>

<template>
    <Head :title="`Chat ${conversation.other_user.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('messages.index')" class="text-sm font-semibold text-primary">Pesan</Link>
                <span class="text-sm text-gray-400">/</span>
                <h2 class="truncate text-xl font-semibold leading-tight text-gray-800">
                    {{ conversation.other_user.name }}
                </h2>
            </div>
        </template>

        <section class="mx-auto flex h-[calc(100vh-9rem)] max-w-5xl flex-col px-4 py-6 sm:px-6 lg:px-8">
            <div class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-lg border border-border bg-white shadow-sm">
                <header class="flex items-center justify-between gap-4 border-b border-border px-4 py-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <img
                            :src="conversation.listing.photo_url || 'https://placehold.co/96x96?text=BJBO'"
                            :alt="conversation.listing.title"
                            class="h-12 w-12 rounded-md object-cover"
                        />
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-gray-950">{{ conversation.listing.title }}</p>
                            <p class="truncate text-sm text-gray-500">
                                {{ conversation.other_user.name }} - {{ formatPrice(conversation.listing.price) }}
                            </p>
                        </div>
                    </div>
                    <Link
                        v-if="conversation.listing.slug"
                        :href="route('listings.show', conversation.listing.slug)"
                        class="shrink-0 rounded-md border border-border px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Detail
                    </Link>
                </header>

                <div ref="threadElement" class="flex-1 space-y-3 overflow-y-auto bg-emerald-50/40 p-4">
                    <div
                        v-for="message in chatMessages"
                        :key="message.id"
                        class="flex"
                        :class="message.sender_id === currentUserId ? 'justify-end' : 'justify-start'"
                    >
                        <div
                            class="max-w-[78%] rounded-2xl px-4 py-2 shadow-sm"
                            :class="
                                message.sender_id === currentUserId
                                    ? 'rounded-br-sm bg-primary text-primary-foreground'
                                    : 'rounded-bl-sm bg-white text-gray-900'
                            "
                        >
                            <div v-if="message.attachments?.length" class="mb-2 space-y-2">
                                <a
                                    v-for="attachment in message.attachments"
                                    :key="attachment.url"
                                    :href="attachment.url"
                                    target="_blank"
                                    class="block overflow-hidden rounded-lg"
                                >
                                    <img
                                        :src="attachment.thumbnail_url || attachment.url"
                                        alt="Lampiran chat"
                                        class="max-h-72 w-full object-cover"
                                    />
                                </a>
                            </div>
                            <p v-if="message.body" class="whitespace-pre-line text-sm leading-6">{{ message.body }}</p>
                            <div
                                class="mt-1 flex items-center justify-end gap-1 text-[11px]"
                                :class="message.sender_id === currentUserId ? 'text-primary-foreground/80' : 'text-gray-400'"
                            >
                                <span>{{ message.created_at_human }}</span>
                                <span v-if="message.sender_id === currentUserId">
                                    {{ message.read_at ? '✓✓' : '✓' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <form class="border-t border-border bg-white p-3" @submit.prevent="sendMessage">
                    <div v-if="imagePreview" class="mb-3 flex items-center gap-3 rounded-md border border-border p-2">
                        <img :src="imagePreview" alt="Preview gambar" class="h-16 w-16 rounded object-cover" />
                        <button type="button" class="text-sm font-semibold text-red-600" @click="clearImage">
                            Hapus gambar
                        </button>
                    </div>
                    <p v-if="errors.body" class="mb-2 text-sm text-red-600">{{ errors.body[0] }}</p>
                    <p v-if="errors.image" class="mb-2 text-sm text-red-600">{{ errors.image[0] }}</p>
                    <div class="flex items-end gap-2">
                        <label class="cursor-pointer rounded-md border border-border px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                            Foto
                            <input type="file" accept="image/*" class="hidden" @change="onImageChange" />
                        </label>
                        <textarea
                            v-model="body"
                            rows="1"
                            class="max-h-28 min-h-10 flex-1 resize-y rounded-md border-gray-300 text-sm shadow-sm focus:border-primary focus:ring-primary"
                            placeholder="Tulis pesan..."
                            @keydown.enter.exact.prevent="sendMessage"
                        />
                        <button
                            type="submit"
                            :disabled="isSending || (!body.trim() && !image)"
                            class="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Kirim
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
