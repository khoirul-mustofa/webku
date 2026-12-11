<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ article: { type: Object, required: true } });
</script>

<template>
    <article class="group relative flex flex-col rounded-xl border border-slate-200 bg-white p-6 transition hover:border-brand-100 hover:shadow-md">
        <img
            v-if="article.coverUrl"
            :src="article.coverUrl"
            alt=""
            loading="lazy"
            class="-mx-6 -mt-6 mb-5 aspect-video w-[calc(100%+3rem)] max-w-none rounded-t-xl border-b border-slate-200 object-cover"
        />
        <div class="flex items-center gap-3 text-xs text-slate-500">
            <span v-if="article.category" class="rounded-full bg-brand-50 px-2.5 py-1 font-medium text-brand-700">
                {{ article.category.name }}
            </span>
            <time :datetime="article.publishedAt">{{ article.publishedAtHuman }}</time>
        </div>
        <h3 class="mt-4 text-lg font-semibold leading-snug text-slate-900 group-hover:text-brand-700">
            <Link :href="article.url" class="after:absolute after:inset-0">{{ article.title }}</Link>
        </h3>
        <p v-if="article.excerpt" class="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600">{{ article.excerpt }}</p>
        <p class="mt-auto pt-4 text-sm font-medium text-brand-700">Baca selengkapnya <span aria-hidden="true">&rarr;</span></p>
    </article>
</template>
