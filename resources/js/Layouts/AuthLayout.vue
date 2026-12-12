<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import AppLogo from '@/Components/AppLogo.vue';

defineProps({ title: { type: String, required: true } });

const page = usePage();
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-12">
        <Link href="/" class="flex items-center gap-2 text-lg font-bold tracking-tight">
            <AppLogo class="size-8" />
            {{ page.props.appName }}
        </Link>
        <main class="mt-8 w-full max-w-sm rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-xl font-bold tracking-tight">{{ title }}</h1>
            <div class="mt-6">
                <slot />
            </div>
        </main>
    </div>
</template>
