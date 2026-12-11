<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ product: { type: Object, required: true } });
</script>

<template>
    <article class="group relative flex flex-col rounded-xl border border-slate-200 bg-white p-6 transition hover:border-brand-100 hover:shadow-md">
        <div aria-hidden="true" class="grid size-12 place-items-center rounded-xl bg-gradient-to-br from-brand-600 to-brand-900 text-lg font-bold text-white">
            {{ product.name.charAt(0) }}
        </div>
        <h3 class="mt-4 text-lg font-semibold text-slate-900 group-hover:text-brand-700">
            <Link :href="product.url" class="after:absolute after:inset-0">{{ product.name }}</Link>
        </h3>
        <p v-if="product.tagline" class="mt-2 text-sm leading-relaxed text-slate-600">{{ product.tagline }}</p>
        <div class="mt-auto flex items-center justify-between pt-5">
            <p class="text-base font-semibold text-slate-900">{{ product.formattedPrice }}</p>
            <p v-if="product.version" class="text-xs text-slate-500">v{{ product.version }}</p>
        </div>
    </article>
</template>
