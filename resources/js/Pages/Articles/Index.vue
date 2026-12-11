<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ArticleCard from '@/Components/ArticleCard.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    articles: { type: Object, required: true },
    categories: { type: Array, required: true },
    currentCategory: { type: Object, default: null },
    allArticlesUrl: { type: String, required: true },
});

const heading = computed(() => (props.currentCategory ? `Kategori ${props.currentCategory.name}` : 'Artikel & Tutorial'));

const breadcrumb = computed(() =>
    props.currentCategory
        ? [{ label: 'Beranda', href: '/' }, { label: 'Artikel', href: props.allArticlesUrl }, { label: props.currentCategory.name }]
        : [{ label: 'Beranda', href: '/' }, { label: 'Artikel' }],
);

const chipClass = (active) =>
    active ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50';
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-6xl px-4 pt-12 sm:px-6">
            <Breadcrumb :items="breadcrumb" />

            <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">{{ heading }}</h1>
            <p v-if="currentCategory?.description" class="mt-3 max-w-2xl text-slate-600">{{ currentCategory.description }}</p>

            <nav v-if="categories.length" aria-label="Kategori" class="mt-8">
                <ul class="flex flex-wrap gap-2">
                    <li>
                        <Link
                            :href="allArticlesUrl"
                            :aria-current="!currentCategory ? 'page' : undefined"
                            class="rounded-full border px-4 py-1.5 text-sm font-medium"
                            :class="chipClass(!currentCategory)"
                        >
                            Semua
                        </Link>
                    </li>
                    <li v-for="category in categories" :key="category.slug">
                        <Link
                            :href="category.url"
                            :aria-current="currentCategory?.slug === category.slug ? 'page' : undefined"
                            class="rounded-full border px-4 py-1.5 text-sm font-medium"
                            :class="chipClass(currentCategory?.slug === category.slug)"
                        >
                            {{ category.name }}
                        </Link>
                    </li>
                </ul>
            </nav>

            <div v-if="articles.data.length === 0" class="mt-8">
                <EmptyState title="Belum ada artikel" message="Belum ada artikel yang terbit di sini.">
                    <Link v-if="currentCategory" :href="allArticlesUrl" class="mt-4 inline-block text-sm font-medium text-brand-700">Lihat semua artikel</Link>
                </EmptyState>
            </div>
            <template v-else>
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <ArticleCard v-for="article in articles.data" :key="article.slug" :article="article" />
                </div>
                <div class="mt-10">
                    <Pagination :meta="articles.meta" :links="articles.links" />
                </div>
            </template>
        </div>
    </PublicLayout>
</template>
