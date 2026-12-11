<script setup>
import { computed } from 'vue';
import ArticleCard from '@/Components/ArticleCard.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    article: { type: Object, required: true },
    related: { type: Array, required: true },
});

const breadcrumb = computed(() => {
    const items = [{ label: 'Beranda', href: '/' }, { label: 'Artikel', href: '/artikel' }];
    if (props.article.category) {
        items.push({ label: props.article.category.name, href: props.article.category.url });
    }
    return items;
});
</script>

<template>
    <PublicLayout>
        <article class="mx-auto max-w-3xl px-4 pt-12 sm:px-6">
            <Breadcrumb :items="breadcrumb" />

            <header class="mt-6">
                <h1 class="text-3xl font-bold leading-tight tracking-tight sm:text-4xl">{{ article.title }}</h1>
                <p class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-500">
                    <template v-if="article.author">
                        <span>Oleh {{ article.author }}</span>
                        <span aria-hidden="true">&middot;</span>
                    </template>
                    <time :datetime="article.publishedAt">{{ article.publishedAtLong }}</time>
                    <span aria-hidden="true">&middot;</span>
                    <span>{{ article.readingMinutes }} menit baca</span>
                </p>
                <p v-if="article.excerpt" class="mt-6 text-lg leading-relaxed text-slate-600">{{ article.excerpt }}</p>
            </header>

            <img
                v-if="article.coverUrl"
                :src="article.coverUrl"
                alt=""
                class="mt-8 aspect-video w-full rounded-2xl border border-slate-200 object-cover"
                fetchpriority="high"
            />

            <!-- bodyHtml disanitasi di server (Markdown dengan html_input=escape). -->
            <div class="content-body mt-10 border-t border-slate-200 pt-10" v-html="article.bodyHtml" />
        </article>

        <section v-if="related.length" class="mx-auto mt-20 max-w-6xl px-4 sm:px-6" aria-labelledby="artikel-terkait">
            <h2 id="artikel-terkait" class="text-2xl font-bold tracking-tight">Artikel terkait</h2>
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <ArticleCard v-for="item in related" :key="item.slug" :article="item" />
            </div>
        </section>
    </PublicLayout>
</template>
