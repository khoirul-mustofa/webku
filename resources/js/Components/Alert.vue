<script setup>
defineProps({
    tone: { type: String, default: 'success' },
});
</script>

<template>
    <div
        role="status"
        class="rounded-lg border px-4 py-3 text-sm"
        :class="tone === 'error' ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'"
    >
        <slot />
    </div>
</template>
