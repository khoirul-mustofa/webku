<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Alert from '@/Components/Alert.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({ title: { type: String, required: true } });

const page = usePage();
const nav = computed(() => [
    { label: 'Ringkasan', href: '/akun', active: page.url.split('?')[0] === '/akun' },
    { label: 'Profil & password', href: '/akun/profil', active: page.url.startsWith('/akun/profil') },
]);
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-6xl px-4 pt-10 sm:px-6">
            <p class="text-sm font-medium text-brand-700">Akun saya</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">{{ title }}</h1>

            <div class="mt-6 grid gap-8 lg:grid-cols-[13rem_1fr]">
                <nav aria-label="Menu akun" class="-mx-4 overflow-x-auto px-4 lg:mx-0 lg:px-0">
                    <ul class="flex gap-1 lg:flex-col">
                        <li v-for="item in nav" :key="item.href">
                            <Link
                                :href="item.href"
                                :aria-current="item.active ? 'page' : undefined"
                                class="block whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium transition-colors"
                                :class="item.active ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                            >
                                {{ item.label }}
                            </Link>
                        </li>
                        <li class="lg:mt-2 lg:border-t lg:border-slate-200 lg:pt-2">
                            <Link href="/logout" method="post" as="button" class="block w-full whitespace-nowrap rounded-md px-3 py-2 text-left text-sm font-medium text-slate-600 hover:bg-red-50 hover:text-red-700">
                                Keluar
                            </Link>
                        </li>
                    </ul>
                </nav>

                <div class="min-w-0">
                    <Alert v-if="page.props.flash.success" class="mb-6">{{ page.props.flash.success }}</Alert>
                    <Alert v-if="page.props.flash.error" tone="error" class="mb-6">{{ page.props.flash.error }}</Alert>
                    <slot />
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
