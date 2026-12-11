<script setup>
defineProps({
    title: { type: String, required: true },
    message: { type: String, default: null },
});
</script>

<template>
    <div class="rounded-xl border border-dashed border-slate-300 px-6 py-14 text-center">
        <p class="text-base font-semibold text-slate-900">{{ title }}</p>
        <p v-if="message" class="mt-1 text-sm text-slate-500">{{ message }}</p>
        <slot />
    </div>
</template>
