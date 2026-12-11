<script setup>
/**
 * Pilih gambar sampul: unggah lewat `uploadImage`, simpan path hasil upload di v-model.
 * Server memvalidasi bahwa path memang hasil upload yang ada di disk.
 */
import { ref, useId } from 'vue';
import { ACCEPTED_IMAGE_TYPES, uploadImage } from '@/Components/Admin/uploadImage.js';
import Icon from '@/Components/Icon.vue';

const path = defineModel({ type: String, default: '' });

const props = defineProps({
    initialUrl: { type: String, default: null },
    error: { type: String, default: null },
});

const uid = useId();
const previewUrl = ref(props.initialUrl);
const uploading = ref(false);
const uploadError = ref('');
const fileInput = ref(null);
const dragging = ref(false);

async function upload(file) {
    if (!file) {
        return;
    }

    uploading.value = true;
    uploadError.value = '';

    try {
        const result = await uploadImage(file);
        path.value = result.path;
        previewUrl.value = result.url;
    } catch (error) {
        uploadError.value = error.message;
    } finally {
        uploading.value = false;
    }
}

function onChange(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    upload(file);
}

function onDrop(event) {
    dragging.value = false;
    upload(Array.from(event.dataTransfer?.files ?? []).find((file) => file.type.startsWith('image/')));
}

function remove() {
    path.value = '';
    previewUrl.value = null;
}
</script>

<template>
    <div>
        <p :id="`${uid}-label`" class="text-sm font-medium text-slate-800">Gambar sampul</p>

        <div v-if="previewUrl" class="mt-2">
            <img :src="previewUrl" alt="Pratinjau gambar sampul" class="aspect-video w-full rounded-lg border border-slate-200 object-cover" />
            <div class="mt-2 flex gap-2">
                <button type="button" class="btn-secondary flex-1 py-1.5" :disabled="uploading" @click="fileInput?.click()">
                    {{ uploading ? 'Mengunggah…' : 'Ganti' }}
                </button>
                <button type="button" class="btn-danger py-1.5" :disabled="uploading" @click="remove">Hapus</button>
            </div>
        </div>

        <button
            v-else
            type="button"
            class="mt-2 flex aspect-video w-full flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed text-sm transition-colors"
            :class="dragging ? 'border-brand-600 bg-brand-50 text-brand-700' : 'border-slate-300 text-slate-500 hover:border-slate-400 hover:text-slate-700'"
            :disabled="uploading"
            :aria-labelledby="`${uid}-label`"
            :aria-describedby="`${uid}-hint`"
            @click="fileInput?.click()"
            @dragover.prevent="dragging = true"
            @dragleave="dragging = false"
            @drop.prevent="onDrop"
        >
            <Icon name="photo" class="size-7" />
            <span class="font-medium">{{ uploading ? 'Mengunggah…' : 'Pilih atau seret gambar' }}</span>
        </button>

        <input ref="fileInput" type="file" :accept="ACCEPTED_IMAGE_TYPES" class="sr-only" tabindex="-1" aria-hidden="true" @change="onChange" />

        <p :id="`${uid}-hint`" class="mt-1.5 text-xs text-slate-500">JPG, PNG, atau WebP, maks 5 MB. Rasio 16:9 disarankan; dipakai di kartu artikel dan pratinjau saat dibagikan.</p>
        <p v-if="uploadError || error" class="mt-1.5 text-sm text-red-600" role="alert">{{ uploadError || error }}</p>
    </div>
</template>
