<script setup>
import { Link } from '@inertiajs/vue3';

/** items: [{ label, href? }] — item terakhir tanpa href dianggap halaman aktif. */
defineProps({ items: { type: Array, required: true } });
</script>

<template>
    <nav aria-label="Breadcrumb" class="text-sm text-slate-500">
        <ol class="flex flex-wrap items-center gap-2">
            <template v-for="(item, i) in items" :key="i">
                <li v-if="i > 0" aria-hidden="true">/</li>
                <li>
                    <Link v-if="item.href" :href="item.href" class="hover:text-slate-900">{{ item.label }}</Link>
                    <span v-else aria-current="page" class="text-slate-900">{{ item.label }}</span>
                </li>
            </template>
        </ol>
    </nav>
</template>
