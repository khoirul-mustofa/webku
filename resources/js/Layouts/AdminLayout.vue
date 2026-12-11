<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import Icon from '@/Components/Icon.vue';
import AdminSidebar from '@/Components/Admin/AdminSidebar.vue';
import CommandPalette from '@/Components/Admin/CommandPalette.vue';

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
});

const page = usePage();
const paletteOpen = ref(false);

// Sidebar desktop bisa diciutkan menjadi rail ikon. Disimpan di cookie (dibaca server) agar
// SSR langsung merender keadaan yang sama, tanpa kedip dan tanpa hydration mismatch.
const SIDEBAR_COOKIE = 'admin_sidebar';
const collapsed = ref(Boolean(page.props.adminSidebarCollapsed));

function toggleSidebar() {
    collapsed.value = !collapsed.value;
    document.cookie = `${SIDEBAR_COOKIE}=${collapsed.value ? 'collapsed' : 'expanded'}; path=/admin; max-age=31536000; SameSite=Lax`;
}

const drawerOpen = ref(false);
const drawerPanel = ref(null);
const menuButton = ref(null);

function openPalette() {
    drawerOpen.value = false;
    paletteOpen.value = true;
}

watch(drawerOpen, async (isOpen) => {
    if (isOpen) {
        await nextTick();
        drawerPanel.value?.querySelector('a, button')?.focus();
    } else {
        menuButton.value?.focus();
    }
});

function onKeydown(event) {
    if (event.key === 'Escape' && drawerOpen.value) {
        drawerOpen.value = false;
    }

    if ((event.ctrlKey || event.metaKey) && event.key === '\\') {
        event.preventDefault();
        toggleSidebar();
    }
}

// Tutup drawer mobile setiap pindah halaman.
let removeNavigateListener = null;
onMounted(() => {
    removeNavigateListener = router.on('navigate', () => {
        drawerOpen.value = false;
    });
    window.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(() => {
    removeNavigateListener?.();
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:shadow"
        >
            Langsung ke konten
        </a>

        <!-- Sidebar desktop -->
        <aside class="fixed inset-y-0 left-0 z-30 hidden transition-[width] duration-200 motion-reduce:transition-none lg:block" :class="collapsed ? 'w-18' : 'w-64'">
            <AdminSidebar :collapsed="collapsed" collapsible @search="openPalette" @toggle="toggleSidebar" />
        </aside>

        <!-- Bar atas mobile -->
        <header class="sticky top-0 z-20 flex h-14 items-center gap-2 border-b border-slate-200 bg-white/90 px-3 backdrop-blur lg:hidden">
            <button
                ref="menuButton"
                type="button"
                class="grid size-10 place-items-center rounded-lg text-slate-600 hover:bg-slate-100"
                :aria-expanded="drawerOpen"
                aria-controls="drawer-admin"
                @click="drawerOpen = true"
            >
                <Icon name="menu" class="size-6" />
                <span class="sr-only">Buka menu</span>
            </button>
            <span class="flex-1 truncate font-semibold tracking-tight">{{ title }}</span>
            <button type="button" class="grid size-10 place-items-center rounded-lg text-slate-600 hover:bg-slate-100" @click="openPalette">
                <Icon name="search" class="size-5" />
                <span class="sr-only">Cari</span>
            </button>
        </header>

        <!-- Drawer mobile -->
        <div v-if="drawerOpen" id="drawer-admin" class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu admin">
            <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" aria-hidden="true" @click="drawerOpen = false" />
            <div ref="drawerPanel" class="relative h-full w-72 max-w-[85vw] shadow-2xl">
                <AdminSidebar @search="openPalette" />
                <button
                    type="button"
                    class="absolute right-3 top-3.5 grid size-9 place-items-center rounded-lg text-slate-400 hover:bg-white/10 hover:text-white"
                    @click="drawerOpen = false"
                >
                    <Icon name="close" class="size-5" />
                    <span class="sr-only">Tutup menu</span>
                </button>
            </div>
        </div>

        <div class="transition-[padding] duration-200 motion-reduce:transition-none" :class="collapsed ? 'lg:pl-18' : 'lg:pl-64'">
            <main id="konten" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="min-w-0">
                        <slot name="heading">
                            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ title }}</h1>
                            <p v-if="description" class="mt-1 text-sm text-slate-500">{{ description }}</p>
                        </slot>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <slot name="actions" />
                    </div>
                </div>

                <Alert v-if="page.props.flash.success" class="mt-6">{{ page.props.flash.success }}</Alert>

                <div class="mt-6">
                    <slot />
                </div>
            </main>
        </div>

        <CommandPalette v-model:open="paletteOpen" />
    </div>
</template>
