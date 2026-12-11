<script setup>
defineProps({
    status: { type: String, required: true },
    label: { type: String, required: true },
});
</script>

<template>
    <span
        class="inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
        :class="status === 'active' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-700 ring-slate-200'"
    >{{ label }}</span>
</template>
