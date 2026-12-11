<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
    label: { type: String, required: true },
});

const tones = {
    paid: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    pending: 'bg-amber-50 text-amber-800 ring-amber-200',
    refunded: 'bg-sky-50 text-sky-700 ring-sky-200',
    expired: 'bg-slate-100 text-slate-700 ring-slate-200',
    failed: 'bg-red-50 text-red-700 ring-red-200',
};

const tone = computed(() => tones[props.status] ?? tones.expired);
</script>

<template>
    <span class="inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset" :class="tone">{{ label }}</span>
</template>
