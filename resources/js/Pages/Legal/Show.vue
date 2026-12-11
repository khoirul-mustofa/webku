<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({
    document: { type: Object, required: true },
    legalLinks: { type: Array, required: true },
});

const page = usePage();
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-3xl px-4 pt-12 sm:px-6">
            <Breadcrumb :items="[{ label: 'Beranda', href: '/' }, { label: document.title }]" />

            <h1 class="mt-6 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ document.title }}</h1>
            <p class="mt-3 text-sm text-slate-500">
                Terakhir diperbarui <time :datetime="document.updatedAt">{{ document.updatedAtHuman }}</time>
            </p>

            <!-- bodyHtml dirender server dari Markdown di resources/markdown (html_input=escape). -->
            <div class="content-body mt-10 border-t border-slate-200 pt-10" v-html="document.bodyHtml" />

            <nav aria-label="Dokumen lainnya" class="mt-14 rounded-xl border border-slate-200 bg-slate-50 p-6">
                <h2 class="text-sm font-semibold text-slate-900">Dokumen lainnya</h2>
                <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    <li v-for="link in legalLinks" :key="link.href">
                        <Link
                            :href="link.href"
                            :aria-current="page.url === link.href ? 'page' : undefined"
                            class="font-medium"
                            :class="page.url === link.href ? 'text-slate-900' : 'text-brand-700 hover:text-brand-900'"
                        >
                            {{ link.label }}
                        </Link>
                    </li>
                    <li><Link href="/kontak" class="font-medium text-brand-700 hover:text-brand-900">Kontak</Link></li>
                </ul>
            </nav>
        </div>
    </PublicLayout>
</template>
