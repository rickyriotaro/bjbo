<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import MapPicker from '@/Components/MapPicker.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const KECAMATAN_BENGKALIS = [
    'Bengkalis',
    'Bantan',
    'Mandau',
    'Pinggir',
    'Bukit Batu',
    'Siak Kecil',
    'Rupat',
    'Rupat Utara',
];

const props = defineProps({
    listing: {
        type: Object,
        default: null,
    },
    categories: {
        type: Array,
        required: true,
    },
    conditions: {
        type: Array,
        required: true,
    },
    mode: {
        type: String,
        required: true,
    },
});

const existingPhotos = ref(props.listing?.photos ?? []);
const removePhotoIds = ref([]);
const previews = ref([]);
const recommendation = ref(null);
const recommendationError = ref('');
const recommendationLoading = ref(false);

const form = useForm({
    title: props.listing?.title ?? '',
    category: props.listing?.category ?? props.categories[0],
    condition: props.listing?.condition ?? 'used',
    price: props.listing?.price ?? '',
    is_negotiable: props.listing?.is_negotiable ?? true,
    description: props.listing?.description ?? '',
    district: props.listing?.district ?? '',
    latitude: props.listing?.latitude ?? '-1.4897000',
    longitude: props.listing?.longitude ?? '102.0797000',
    photos: [],
    remove_photo_ids: [],
    vehicle: props.listing?.vehicle ?? {
        vehicle_type: 'motorcycle',
        brand: '',
        model: '',
        year: '',
        engine_capacity_cc: '',
        condition_score: 3,
        documents: 'both',
    },
});

const totalPhotoCount = computed(
    () => existingPhotos.value.length - removePhotoIds.value.length + form.photos.length,
);

const isVehicleCategory = computed(() => form.category === 'Kendaraan');

const formatPrice = (value) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

// Harga dengan titik pemisah ribuan
const priceDisplay = computed(() => {
    if (!form.price && form.price !== 0) return '';
    return new Intl.NumberFormat('id-ID').format(form.price);
});

const handlePriceInput = (event) => {
    const raw = event.target.value.replace(/\D/g, '');
    form.price = raw ? Number(raw) : '';
    event.target.value = raw ? new Intl.NumberFormat('id-ID').format(Number(raw)) : '';
};

const choosePhotos = (event) => {
    const files = Array.from(event.target.files ?? []);
    form.photos = files.slice(0, Math.max(0, 8 - existingPhotos.value.length + removePhotoIds.value.length));
    previews.value.forEach((preview) => URL.revokeObjectURL(preview.url));
    previews.value = form.photos.map((file) => ({
        name: file.name,
        url: URL.createObjectURL(file),
    }));
};

const removeExistingPhoto = (photoId) => {
    if (!removePhotoIds.value.includes(photoId)) {
        removePhotoIds.value.push(photoId);
    }
};

const restoreExistingPhoto = (photoId) => {
    removePhotoIds.value = removePhotoIds.value.filter((id) => id !== photoId);
};

const getPriceRecommendation = async () => {
    recommendation.value = null;
    recommendationError.value = '';
    recommendationLoading.value = true;

    try {
        const response = await window.axios.post(route('seller.vehicle-price-recommendation'), {
            ...form.vehicle,
            current_price: form.price || null,
        });

        recommendation.value = response.data.recommendation;
    } catch (error) {
        recommendationError.value =
            error.response?.data?.message || 'Rekomendasi harga belum bisa dibuat. Periksa spesifikasi kendaraan.';
    } finally {
        recommendationLoading.value = false;
    }
};

const useIdealPrice = () => {
    if (!recommendation.value) return;

    form.price = recommendation.value.price_ideal;
};

const submit = () => {
    form.remove_photo_ids = removePhotoIds.value;

    if (props.mode === 'create') {
        form.post(route('seller.listings.store'), {
            forceFormData: true,
        });

        return;
    }

    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route('seller.listings.update', props.listing.id), {
        forceFormData: true,
    });
};
</script>

<template>
    <form class="space-y-8" @submit.prevent="submit">
        <section class="grid gap-6 lg:grid-cols-[1.1fr_0.9fr]">
            <div class="space-y-5 rounded-lg border border-border bg-white p-6 shadow-sm">
                <div>
                    <InputLabel for="title" value="Judul produk" />
                    <TextInput
                        id="title"
                        v-model="form.title"
                        class="mt-2 block w-full"
                        placeholder="Contoh: iPhone 13 128GB mulus"
                    />
                    <InputError class="mt-2" :message="form.errors.title" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="category" value="Kategori" />
                        <select
                            id="category"
                            v-model="form.category"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                        >
                            <option v-for="category in categories" :key="category" :value="category">
                                {{ category }}
                            </option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.category" />
                    </div>

                    <div>
                        <InputLabel for="condition" value="Kondisi" />
                        <select
                            id="condition"
                            v-model="form.condition"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                        >
                            <option
                                v-for="condition in conditions"
                                :key="condition.value"
                                :value="condition.value"
                            >
                                {{ condition.label }}
                            </option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.condition" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
                    <div>
                        <InputLabel for="price" value="Harga (Rp)" />
                        <div class="relative mt-2">
                            <span class="absolute inset-y-0 left-3 flex items-center text-sm text-gray-500">Rp</span>
                            <input
                                id="price"
                                type="text"
                                inputmode="numeric"
                                :value="priceDisplay"
                                class="block w-full rounded-md border-gray-300 py-2 pl-9 pr-3 shadow-sm focus:border-primary focus:ring-primary"
                                placeholder="2.500.000"
                                @input="handlePriceInput"
                            />
                        </div>
                        <InputError class="mt-2" :message="form.errors.price" />
                    </div>

                    <label class="flex h-11 items-center gap-3 rounded-md border border-border px-4">
                        <input
                            v-model="form.is_negotiable"
                            type="checkbox"
                            class="rounded border-gray-300 text-primary focus:ring-primary"
                        />
                        <span class="text-sm font-medium text-gray-700">Bisa nego</span>
                    </label>
                </div>

                <div>
                    <InputLabel for="description" value="Deskripsi" />
                    <textarea
                        id="description"
                        v-model="form.description"
                        rows="7"
                        class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                        placeholder="Tulis kondisi barang, kelengkapan, alasan dijual, dan cara transaksi."
                    />
                    <InputError class="mt-2" :message="form.errors.description" />
                </div>
            </div>

            <div class="space-y-5 rounded-lg border border-border bg-white p-6 shadow-sm">
                <div>
                    <InputLabel for="photos" value="Foto produk" />
                    <input
                        id="photos"
                        type="file"
                        multiple
                        accept="image/png,image/jpeg,image/webp"
                        class="mt-2 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-primary file:px-4 file:py-2 file:text-sm file:font-semibold file:text-primary-foreground hover:file:bg-emerald-700"
                        @change="choosePhotos"
                    />
                    <p class="mt-2 text-xs text-gray-500">
                        Minimal 1 foto, maksimal 8 foto. Saat ini {{ totalPhotoCount }} foto.
                    </p>
                    <InputError class="mt-2" :message="form.errors.photos" />
                    <InputError class="mt-2" :message="form.errors['photos.0']" />
                </div>

                <div v-if="existingPhotos.length || previews.length" class="grid grid-cols-3 gap-3">
                    <div
                        v-for="photo in existingPhotos"
                        :key="photo.id"
                        class="relative aspect-square overflow-hidden rounded-md border border-border bg-gray-100"
                        :class="{ 'opacity-40': removePhotoIds.includes(photo.id) }"
                    >
                        <img :src="photo.thumbnail_url || photo.url" class="h-full w-full object-cover" />
                        <button
                            v-if="!removePhotoIds.includes(photo.id)"
                            type="button"
                            class="absolute right-1 top-1 rounded bg-white px-2 py-1 text-xs font-semibold text-red-600 shadow"
                            @click="removeExistingPhoto(photo.id)"
                        >
                            Hapus
                        </button>
                        <button
                            v-else
                            type="button"
                            class="absolute right-1 top-1 rounded bg-white px-2 py-1 text-xs font-semibold text-primary shadow"
                            @click="restoreExistingPhoto(photo.id)"
                        >
                            Batal
                        </button>
                    </div>

                    <div
                        v-for="preview in previews"
                        :key="preview.url"
                        class="aspect-square overflow-hidden rounded-md border border-border bg-gray-100"
                    >
                        <img :src="preview.url" :alt="preview.name" class="h-full w-full object-cover" />
                    </div>
                </div>
            </div>
        </section>

        <section
            v-if="isVehicleCategory"
            class="rounded-lg border border-border bg-white p-6 shadow-sm"
        >
            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-950">Spesifikasi kendaraan</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Data ini dipakai untuk detail listing dan rekomendasi harga AI.
                    </p>
                </div>
                <PrimaryButton
                    type="button"
                    :disabled="recommendationLoading"
                    :class="{ 'opacity-50': recommendationLoading }"
                    @click="getPriceRecommendation"
                >
                    {{ recommendationLoading ? 'Meminta rekomendasi...' : 'Dapatkan Rekomendasi Harga' }}
                </PrimaryButton>
            </div>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div>
                    <InputLabel for="vehicle_type" value="Jenis" />
                    <select
                        id="vehicle_type"
                        v-model="form.vehicle.vehicle_type"
                        class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                    >
                        <option value="motorcycle">Motor</option>
                        <option value="car">Mobil</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors['vehicle.vehicle_type']" />
                </div>

                <div>
                    <InputLabel for="vehicle_brand" value="Merek" />
                    <TextInput id="vehicle_brand" v-model="form.vehicle.brand" class="mt-2 block w-full" />
                    <InputError class="mt-2" :message="form.errors['vehicle.brand']" />
                </div>

                <div>
                    <InputLabel for="vehicle_model" value="Model" />
                    <TextInput id="vehicle_model" v-model="form.vehicle.model" class="mt-2 block w-full" />
                    <InputError class="mt-2" :message="form.errors['vehicle.model']" />
                </div>

                <div>
                    <InputLabel for="vehicle_year" value="Tahun" />
                    <TextInput
                        id="vehicle_year"
                        v-model="form.vehicle.year"
                        type="number"
                        class="mt-2 block w-full"
                    />
                    <InputError class="mt-2" :message="form.errors['vehicle.year']" />
                </div>

                <div>
                    <InputLabel for="engine_capacity_cc" value="Kapasitas Mesin (CC)" />
                    <TextInput
                        id="engine_capacity_cc"
                        v-model="form.vehicle.engine_capacity_cc"
                        type="number"
                        class="mt-2 block w-full"
                    />
                    <InputError class="mt-2" :message="form.errors['vehicle.engine_capacity_cc']" />
                </div>

                <div>
                    <InputLabel for="condition_score" value="Kondisi (1-5)" />
                    <select
                        id="condition_score"
                        v-model="form.vehicle.condition_score"
                        class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                    >
                        <option v-for="score in [1, 2, 3, 4, 5]" :key="score" :value="score">
                            {{ score }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors['vehicle.condition_score']" />
                </div>

                <div class="lg:col-span-2">
                    <InputLabel for="documents" value="Kelengkapan Surat" />
                    <select
                        id="documents"
                        v-model="form.vehicle.documents"
                        class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                    >
                        <option value="stnk">STNK</option>
                        <option value="bpkb">BPKB</option>
                        <option value="both">Keduanya</option>
                        <option value="none">Tidak Ada</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors['vehicle.documents']" />
                </div>
            </div>

            <div
                v-if="recommendation"
                class="mt-6 grid gap-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4 lg:grid-cols-[repeat(3,1fr)_1.2fr]"
            >
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Minimum</p>
                    <p class="mt-1 text-lg font-bold text-gray-950">{{ formatPrice(recommendation.price_min) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Ideal</p>
                    <p class="mt-1 text-lg font-bold text-gray-950">{{ formatPrice(recommendation.price_ideal) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Maksimum</p>
                    <p class="mt-1 text-lg font-bold text-gray-950">{{ formatPrice(recommendation.price_max) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">
                        {{ recommendation.market_label }}
                        <span v-if="recommendation.cached" class="font-normal normal-case text-emerald-600">
                            · cache
                        </span>
                    </p>
                    <p class="mt-1 text-sm leading-5 text-gray-700">{{ recommendation.explanation }}</p>
                    <button
                        type="button"
                        class="mt-3 rounded-md bg-white px-3 py-2 text-sm font-semibold text-primary shadow-sm transition hover:bg-emerald-100"
                        @click="useIdealPrice"
                    >
                        Pakai harga ideal
                    </button>
                </div>
            </div>

            <p v-if="recommendationError" class="mt-4 text-sm font-medium text-red-600">
                {{ recommendationError }}
            </p>
        </section>

        <section class="rounded-lg border border-border bg-white p-6 shadow-sm">
            <div class="mb-5 grid gap-4 sm:grid-cols-3">
                <div>
                    <InputLabel for="district" value="Kecamatan" />
                    <select
                        id="district"
                        v-model="form.district"
                        class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary"
                    >
                        <option value="" disabled>-- Pilih Kecamatan --</option>
                        <option v-for="kec in KECAMATAN_BENGKALIS" :key="kec" :value="kec">
                            {{ kec }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.district" />
                </div>
                <div>
                    <InputLabel for="latitude" value="Koordinat Lintang" />
                    <TextInput
                        id="latitude"
                        v-model="form.latitude"
                        class="mt-2 block w-full bg-gray-50"
                        readonly
                    />
                    <p class="mt-1 text-xs text-gray-400">Diisi otomatis dari peta di bawah</p>
                    <InputError class="mt-2" :message="form.errors.latitude" />
                </div>
                <div>
                    <InputLabel for="longitude" value="Koordinat Bujur" />
                    <TextInput
                        id="longitude"
                        v-model="form.longitude"
                        class="mt-2 block w-full bg-gray-50"
                        readonly
                    />
                    <p class="mt-1 text-xs text-gray-400">Diisi otomatis dari peta di bawah</p>
                    <InputError class="mt-2" :message="form.errors.longitude" />
                </div>
            </div>

            <MapPicker v-model:latitude="form.latitude" v-model:longitude="form.longitude" />
        </section>

        <div class="flex items-center justify-end gap-3">
            <Link :href="route('seller.listings.index')">
                <SecondaryButton type="button">Batal</SecondaryButton>
            </Link>
            <PrimaryButton :disabled="form.processing" :class="{ 'opacity-50': form.processing }">
                {{ mode === 'create' ? 'Terbitkan listing' : 'Simpan perubahan' }}
            </PrimaryButton>
        </div>
    </form>
</template>
