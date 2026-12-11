<script setup>
defineProps({
    tone: { type: String, default: 'success' },
});

const tones = {
    success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    warning: 'border-amber-200 bg-amber-50 text-amber-900',
    error: 'border-red-200 bg-red-50 text-red-800',
};
</script>

<template>
    <div
        role="status"
        class="rounded-lg border px-4 py-3 text-sm"
        :class="tones[tone] ?? tones.success"
    >
        <slot />
    </div>
</template>
