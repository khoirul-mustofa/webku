<script setup>
/** Label + kontrol (slot) + hint + pesan error yang tertaut lewat aria-describedby. */
defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    error: { type: String, default: null },
    hint: { type: String, default: null },
    required: { type: Boolean, default: false },
});
</script>

<template>
    <div>
        <label :for="id" class="block text-sm font-medium text-slate-800">
            {{ label }}<span v-if="required" class="text-red-600" aria-hidden="true"> *</span>
        </label>
        <div class="mt-1.5">
            <slot :describedby="[hint ? `${id}-hint` : null, error ? `${id}-error` : null].filter(Boolean).join(' ') || undefined" :invalid="!!error" />
        </div>
        <p v-if="hint" :id="`${id}-hint`" class="mt-1.5 text-xs text-slate-500">{{ hint }}</p>
        <p v-if="error" :id="`${id}-error`" class="mt-1.5 text-sm text-red-600">{{ error }}</p>
    </div>
</template>
