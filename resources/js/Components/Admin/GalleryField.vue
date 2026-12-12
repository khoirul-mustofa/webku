<script setup>
/**
 * Galeri screenshot produk. v-model: `[{ path, url, alt }]` berurutan; item pertama menjadi
 * sampul di kartu produk dan pratinjau tautan. Unggahan lewat `uploadImage` satu per satu;
 * server memvalidasi setiap path.
 */
import { computed, ref, useId } from 'vue';
import { ACCEPTED_IMAGE_TYPES, uploadImage } from '@/Components/Admin/uploadImage.js';
import Icon from '@/Components/Icon.vue';

const images = defineModel({ type: Array, default: () => [] });

const props = defineProps({
    limit: { type: Number, required: true },
    /** `form.errors` utuh; dipilih yang berkunci `gallery`, `gallery.N.path`, `gallery.N.alt`. */
    errors: { type: Object, default: () => ({}) },
});

const uid = useId();
const fileInput = ref(null);
const uploading = ref(0);
const uploadErrors = ref([]);
const dragging = ref(false);

const remaining = computed(() => props.limit - images.value.length);
const listError = computed(() => props.errors.gallery ?? null);

function itemError(index) {
    return props.errors[`gallery.${index}.path`] ?? props.errors[`gallery.${index}.alt`] ?? null;
}

async function addFiles(files) {
    const candidates = Array.from(files ?? []).filter((file) => file.type.startsWith('image/'));
    uploadErrors.value = [];

    if (candidates.length > remaining.value) {
        uploadErrors.value.push(`Galeri maksimal ${props.limit} gambar; ${candidates.length - remaining.value} file dilewati.`);
    }

    for (const file of candidates.slice(0, Math.max(remaining.value, 0))) {
        uploading.value++;
        try {
            const result = await uploadImage(file);
            images.value = [...images.value, { path: result.path, url: result.thumbUrl ?? result.url, alt: '' }];
        } catch (error) {
            uploadErrors.value.push(`${file.name}: ${error.message}`);
        } finally {
            uploading.value--;
        }
    }
}

function onChange(event) {
    const files = event.target.files;
    addFiles(files).finally(() => {
        event.target.value = '';
    });
}

function onDrop(event) {
    dragging.value = false;
    addFiles(event.dataTransfer?.files);
}

function move(index, offset) {
    const target = index + offset;
    if (target < 0 || target >= images.value.length) {
        return;
    }
    const next = [...images.value];
    [next[index], next[target]] = [next[target], next[index]];
    images.value = next;
}

function remove(index) {
    images.value = images.value.filter((_, i) => i !== index);
}

function updateAlt(index, alt) {
    images.value = images.value.map((image, i) => (i === index ? { ...image, alt } : image));
}
</script>

<template>
    <div>
        <div class="flex items-baseline justify-between gap-3">
            <p :id="`${uid}-label`" class="text-sm font-medium text-slate-800">Galeri screenshot</p>
            <p class="text-xs tabular-nums text-slate-500">{{ images.length }}/{{ limit }}</p>
        </div>
        <p :id="`${uid}-hint`" class="mt-1 text-xs text-slate-500">
            JPG, PNG, atau WebP, maks 5 MB per gambar. Rasio 16:10 atau 16:9 disarankan. Gambar pertama menjadi sampul di kartu produk dan saat tautan dibagikan.
        </p>

        <ol v-if="images.length" class="mt-3 grid gap-3 sm:grid-cols-2" :aria-labelledby="`${uid}-label`">
            <li v-for="(image, index) in images" :key="image.path" class="overflow-hidden rounded-lg border bg-white" :class="itemError(index) ? 'border-red-300' : 'border-slate-200'">
                <div class="relative">
                    <img :src="image.url" :alt="`Screenshot ${index + 1}`" class="aspect-video w-full bg-slate-100 object-cover" />
                    <span v-if="index === 0" class="absolute left-2 top-2 rounded-full bg-brand-900/90 px-2 py-0.5 text-[11px] font-semibold text-white">Sampul</span>
                    <span v-else class="absolute left-2 top-2 rounded-full bg-white/90 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-slate-700">{{ index + 1 }}</span>
                </div>
                <div class="space-y-2 p-2.5">
                    <label :for="`${uid}-alt-${index}`" class="sr-only">Teks alternatif screenshot {{ index + 1 }}</label>
                    <input
                        :id="`${uid}-alt-${index}`"
                        :value="image.alt"
                        type="text"
                        maxlength="150"
                        placeholder="Deskripsi gambar, mis. Halaman laporan kasir"
                        class="form-input py-1.5 text-sm"
                        @input="updateAlt(index, $event.target.value)"
                    />
                    <div class="flex items-center gap-1.5">
                        <button type="button" class="btn-secondary px-2 py-1" :disabled="index === 0" :aria-label="`Geser screenshot ${index + 1} ke kiri`" @click="move(index, -1)">
                            <Icon name="chevronLeft" class="size-4" />
                        </button>
                        <button type="button" class="btn-secondary px-2 py-1" :disabled="index === images.length - 1" :aria-label="`Geser screenshot ${index + 1} ke kanan`" @click="move(index, 1)">
                            <Icon name="chevronRight" class="size-4" />
                        </button>
                        <button type="button" class="ml-auto inline-flex items-center gap-1 rounded-md px-2 py-1 text-sm font-medium text-red-600 hover:bg-red-50" @click="remove(index)">
                            <Icon name="trash" class="size-4" /> Hapus
                        </button>
                    </div>
                    <p v-if="itemError(index)" class="text-xs text-red-600">{{ itemError(index) }}</p>
                </div>
            </li>
        </ol>

        <button
            v-if="remaining > 0"
            type="button"
            class="mt-3 flex w-full flex-col items-center justify-center gap-1.5 rounded-lg border-2 border-dashed px-4 py-6 text-sm transition-colors"
            :class="dragging ? 'border-brand-600 bg-brand-50 text-brand-700' : 'border-slate-300 text-slate-500 hover:border-slate-400 hover:text-slate-700'"
            :disabled="uploading > 0"
            :aria-describedby="`${uid}-hint`"
            @click="fileInput?.click()"
            @dragover.prevent="dragging = true"
            @dragleave="dragging = false"
            @drop.prevent="onDrop"
        >
            <Icon name="photo" class="size-6" />
            <span class="font-medium">{{ uploading > 0 ? `Mengunggah ${uploading} gambar…` : 'Tambah screenshot (bisa pilih beberapa)' }}</span>
        </button>

        <input ref="fileInput" type="file" multiple :accept="ACCEPTED_IMAGE_TYPES" class="sr-only" tabindex="-1" aria-hidden="true" @change="onChange" />

        <div v-if="uploadErrors.length || listError" class="mt-2 space-y-1" role="alert">
            <p v-if="listError" class="text-sm text-red-600">{{ listError }}</p>
            <p v-for="message in uploadErrors" :key="message" class="text-sm text-red-600">{{ message }}</p>
        </div>
    </div>
</template>
