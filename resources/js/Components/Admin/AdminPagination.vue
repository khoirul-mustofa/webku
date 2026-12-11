<script setup>
import { Link } from '@inertiajs/vue3';

/** Paginator Laravel yang diserialisasi langsung (bukan ResourceCollection). */
defineProps({ paginator: { type: Object, required: true } });
</script>

<template>
    <nav v-if="paginator.last_page > 1" aria-label="Navigasi halaman" class="flex items-center justify-between gap-4 text-sm">
        <p class="text-slate-500">Halaman {{ paginator.current_page }} dari {{ paginator.last_page }} · {{ paginator.total }} data</p>
        <div class="flex gap-2">
            <Link v-if="paginator.prev_page_url" :href="paginator.prev_page_url" class="btn-secondary" preserve-scroll>&larr; Sebelumnya</Link>
            <Link v-if="paginator.next_page_url" :href="paginator.next_page_url" class="btn-secondary" preserve-scroll>Berikutnya &rarr;</Link>
        </div>
    </nav>
</template>
