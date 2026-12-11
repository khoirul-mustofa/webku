<script setup>
import { computed } from 'vue';

const props = defineProps({ status: { type: String, required: true } });

const variants = {
    published: ['Terbit', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
    active: ['Aktif', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
    scheduled: ['Terjadwal', 'bg-amber-50 text-amber-800 ring-amber-200'],
    draft: ['Draft', 'bg-slate-100 text-slate-700 ring-slate-200'],
};

const variant = computed(() => variants[props.status] ?? variants.draft);
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset" :class="variant[1]">
        {{ variant[0] }}
    </span>
</template>
