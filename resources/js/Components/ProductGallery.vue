<script setup>
/**
 * Galeri screenshot produk: gambar utama + thumbnail, klik untuk memperbesar di <dialog>
 * (fokus terkunci, Esc menutup, panah kiri/kanan berpindah gambar).
 */
import { computed, ref } from 'vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({
    images: { type: Array, required: true },
    productName: { type: String, required: true },
});

const current = ref(0);
const dialog = ref(null);
const active = computed(() => props.images[current.value]);
const many = computed(() => props.images.length > 1);

function show(index) {
    current.value = (index + props.images.length) % props.images.length;
}

function openViewer() {
    dialog.value?.showModal();
}

function closeViewer() {
    dialog.value?.close();
}

function onDialogKeydown(event) {
    if (event.key === 'ArrowRight') {
        show(current.value + 1);
    } else if (event.key === 'ArrowLeft') {
        show(current.value - 1);
    }
}

/** Klik di luar gambar (latar) menutup penampil. */
function onDialogClick(event) {
    if (event.target === dialog.value) {
        closeViewer();
    }
}
</script>

<template>
    <section :aria-label="`Screenshot ${productName}`">
        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
            <button type="button" class="block w-full cursor-zoom-in" :aria-label="`Perbesar: ${active.alt}`" @click="openViewer">
                <img
                    :src="active.url"
                    :srcset="`${active.thumbUrl} 800w, ${active.url} 2000w`"
                    sizes="(min-width: 1024px) 720px, 100vw"
                    :alt="active.alt"
                    class="aspect-[16/10] w-full object-contain"
                />
            </button>
            <template v-if="many">
                <button
                    type="button"
                    class="absolute left-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-slate-800 shadow-md ring-1 ring-slate-900/10 transition hover:bg-white sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100"
                    aria-label="Screenshot sebelumnya"
                    @click="show(current - 1)"
                >
                    <Icon name="chevronLeft" class="size-5" />
                </button>
                <button
                    type="button"
                    class="absolute right-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-slate-800 shadow-md ring-1 ring-slate-900/10 transition hover:bg-white sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100"
                    aria-label="Screenshot berikutnya"
                    @click="show(current + 1)"
                >
                    <Icon name="chevronRight" class="size-5" />
                </button>
                <p class="pointer-events-none absolute bottom-3 right-3 rounded-full bg-slate-900/75 px-2.5 py-1 text-xs font-medium tabular-nums text-white" aria-live="polite">
                    {{ current + 1 }} / {{ images.length }}
                </p>
            </template>
        </div>

        <ul v-if="many" class="mt-3 flex gap-2.5 overflow-x-auto pb-1">
            <li v-for="(image, index) in images" :key="image.url" class="shrink-0">
                <button
                    type="button"
                    class="block overflow-hidden rounded-lg border-2 transition"
                    :class="index === current ? 'border-brand-600' : 'border-transparent opacity-70 hover:opacity-100'"
                    :aria-label="`Tampilkan screenshot ${index + 1}: ${image.alt}`"
                    :aria-current="index === current ? 'true' : undefined"
                    @click="show(index)"
                >
                    <img :src="image.thumbUrl" alt="" loading="lazy" class="aspect-[16/10] w-24 bg-slate-100 object-cover sm:w-28" />
                </button>
            </li>
        </ul>

        <dialog
            ref="dialog"
            class="m-0 size-full max-h-none max-w-none bg-transparent p-0 backdrop:bg-slate-950/95"
            :aria-label="`Screenshot ${productName}`"
            @keydown="onDialogKeydown"
            @click="onDialogClick"
        >
            <div class="flex size-full flex-col" @click.self="closeViewer">
                <div class="flex items-center justify-between px-4 py-3 text-white sm:px-6">
                    <p class="text-sm tabular-nums text-white/80">{{ current + 1 }} / {{ images.length }}</p>
                    <button type="button" class="grid size-10 place-items-center rounded-full bg-white/10 hover:bg-white/20" aria-label="Tutup" @click="closeViewer">
                        <Icon name="close" class="size-5" />
                    </button>
                </div>
                <div class="relative flex min-h-0 flex-1 items-center justify-center px-4 pb-4 sm:px-16" @click.self="closeViewer">
                    <img :src="active.url" :alt="active.alt" class="max-h-full max-w-full rounded-lg object-contain shadow-2xl" />
                    <template v-if="many">
                        <button type="button" class="absolute left-2 grid size-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:left-4" aria-label="Screenshot sebelumnya" @click="show(current - 1)">
                            <Icon name="chevronLeft" class="size-6" />
                        </button>
                        <button type="button" class="absolute right-2 grid size-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:right-4" aria-label="Screenshot berikutnya" @click="show(current + 1)">
                            <Icon name="chevronRight" class="size-6" />
                        </button>
                    </template>
                </div>
                <p class="px-4 pb-5 text-center text-sm text-white/80">{{ active.alt }}</p>
            </div>
        </dialog>
    </section>
</template>
