<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Menerima `meta` dan `links` dari ResourceCollection Laravel yang dipaginasi. */
const props = defineProps({
    meta: { type: Object, required: true },
    links: { type: Object, required: true },
});

// Buang link "Previous"/"Next" bawaan Laravel; label prev/next dibuat sendiri.
const pages = computed(() => props.meta.links.slice(1, -1));
</script>

<template>
    <nav v-if="meta.last_page > 1" aria-label="Navigasi halaman" class="flex items-center justify-between gap-4">
        <Link
            v-if="links.prev"
            :href="links.prev"
            rel="prev"
            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50"
        >
            &larr; Sebelumnya
        </Link>
        <span v-else class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-400" aria-disabled="true">&larr; Sebelumnya</span>

        <ul class="hidden items-center gap-1 sm:flex">
            <li v-for="(link, i) in pages" :key="i">
                <Link
                    v-if="link.url && !link.active"
                    :href="link.url"
                    class="grid size-9 place-items-center rounded-lg text-sm text-slate-700 hover:bg-slate-100"
                >
                    {{ link.label }}
                </Link>
                <span
                    v-else
                    :aria-current="link.active ? 'page' : undefined"
                    class="grid size-9 place-items-center rounded-lg text-sm"
                    :class="link.active ? 'bg-brand-600 font-semibold text-white' : 'text-slate-400'"
                >
                    {{ link.label }}
                </span>
            </li>
        </ul>

        <Link
            v-if="links.next"
            :href="links.next"
            rel="next"
            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50"
        >
            Berikutnya &rarr;
        </Link>
        <span v-else class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-400" aria-disabled="true">Berikutnya &rarr;</span>
    </nav>
</template>
