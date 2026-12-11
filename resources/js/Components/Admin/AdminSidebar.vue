<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useId } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import { accountItems, isActive, navigationGroups, visibleFor } from '@/Components/Admin/navigation.js';

defineEmits(['search', 'toggle']);

/**
 * `collapsed`: rail ikon (desktop). Label tetap ada untuk pembaca layar (sr-only) dan muncul
 * sebagai tooltip saat hover/fokus. `collapsible`: tampilkan tombol ciutkan (tidak di drawer mobile).
 */
defineProps({
    collapsed: { type: Boolean, default: false },
    collapsible: { type: Boolean, default: false },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const groups = computed(() =>
    navigationGroups
        .map((group) => ({ ...group, items: visibleFor(group.items, Boolean(user.value?.isAdmin)) }))
        .filter((group) => group.items.length),
);

const initials = computed(() =>
    (user.value?.name ?? '?')
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word[0]?.toUpperCase())
        .join(''),
);

const roleLabel = computed(() => ({ admin: 'Admin', editor: 'Editor' })[user.value?.role] ?? 'Staf');

// Menu akun (disclosure): tutup saat klik di luar atau Esc.
const menuOpen = ref(false);
const menuId = useId();
const menuRoot = ref(null);

function onDocumentClick(event) {
    if (menuOpen.value && !menuRoot.value?.contains(event.target)) {
        menuOpen.value = false;
    }
}

function onDocumentKeydown(event) {
    if (event.key === 'Escape') {
        menuOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onDocumentKeydown);
});
onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onDocumentKeydown);
});
</script>

<template>
    <div class="flex h-full flex-col bg-slate-950 text-slate-300">
        <div class="flex h-16 shrink-0 items-center gap-2.5" :class="collapsed ? 'justify-center px-3' : 'px-5'">
            <Link href="/admin" class="flex items-center gap-2.5 rounded-md font-semibold tracking-tight text-white">
                <span aria-hidden="true" class="grid size-8 place-items-center rounded-lg bg-brand-600 text-sm font-bold text-white shadow-lg shadow-brand-600/30">R</span>
                <span :class="collapsed ? 'sr-only' : ''">{{ page.props.appName }}</span>
            </Link>
            <span v-if="!collapsed" class="rounded-md bg-white/10 px-1.5 py-0.5 text-[11px] font-medium text-slate-300">Admin</span>
            <button
                v-if="collapsible && !collapsed"
                type="button"
                class="ml-auto grid size-8 place-items-center rounded-lg text-slate-500 hover:bg-white/10 hover:text-white"
                title="Ciutkan menu (Ctrl+\)"
                aria-label="Ciutkan menu"
                :aria-expanded="true"
                @click="$emit('toggle')"
            >
                <Icon name="chevronDoubleLeft" class="size-4" />
            </button>
        </div>

        <div class="px-3">
            <button
                type="button"
                class="group/tip relative flex w-full items-center gap-2.5 rounded-lg bg-white/5 py-2 text-sm text-slate-400 ring-1 ring-inset ring-white/10 hover:bg-white/10 hover:text-slate-200"
                :class="collapsed ? 'justify-center px-0' : 'px-3'"
                @click="$emit('search')"
            >
                <Icon name="search" class="size-4" />
                <span :class="collapsed ? 'sr-only' : 'flex-1 text-left'">Cari…</span>
                <kbd v-if="!collapsed" class="hidden rounded border border-white/15 px-1.5 text-[11px] font-medium text-slate-400 lg:block">Ctrl K</kbd>
                <span v-if="collapsed" aria-hidden="true" class="rail-tip">Cari (Ctrl K)</span>
            </button>
        </div>

        <!-- Rail: tanpa overflow agar tooltip tidak terpotong (item sedikit, muat di layar). -->
        <nav aria-label="Navigasi admin" class="mt-4 flex-1 px-3 pb-4" :class="collapsed ? 'space-y-3' : 'space-y-6 overflow-y-auto overscroll-contain'">
            <div v-for="(group, index) in groups" :key="group.label">
                <p v-if="!collapsed" class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ group.label }}</p>
                <p v-else class="sr-only">{{ group.label }}</p>
                <div v-if="collapsed && index > 0" class="mx-2 mb-3 border-t border-white/10" aria-hidden="true" />
                <ul class="space-y-0.5">
                    <li v-for="item in group.items" :key="item.href">
                        <Link
                            :href="item.href"
                            :aria-current="isActive(item, page.url) ? 'page' : undefined"
                            class="group group/tip relative flex items-center gap-3 rounded-lg py-2 text-sm font-medium transition-colors"
                            :class="[
                                isActive(item, page.url) ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white',
                                collapsed ? 'justify-center px-0' : 'px-3',
                            ]"
                        >
                            <span
                                v-if="isActive(item, page.url)"
                                aria-hidden="true"
                                class="absolute inset-y-1.5 left-0 w-0.5 rounded-full bg-brand-100"
                            />
                            <Icon
                                :name="item.icon"
                                class="size-5 shrink-0"
                                :class="isActive(item, page.url) ? 'text-brand-100' : 'text-slate-500 group-hover:text-slate-300'"
                            />
                            <span :class="collapsed ? 'sr-only' : ''">{{ item.label }}</span>
                            <span v-if="collapsed" aria-hidden="true" class="rail-tip">{{ item.label }}</span>
                        </Link>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="shrink-0 space-y-1 border-t border-white/10 p-3">
            <button
                v-if="collapsible && collapsed"
                type="button"
                class="group/tip relative flex w-full items-center justify-center rounded-lg py-2 text-slate-400 hover:bg-white/5 hover:text-white"
                aria-label="Bentangkan menu"
                :aria-expanded="false"
                @click="$emit('toggle')"
            >
                <Icon name="chevronDoubleRight" class="size-5" />
                <span aria-hidden="true" class="rail-tip">Bentangkan menu (Ctrl+\)</span>
            </button>
            <a
                href="/"
                class="group/tip relative flex items-center gap-3 rounded-lg py-2 text-sm font-medium text-slate-300 hover:bg-white/5 hover:text-white"
                :class="collapsed ? 'justify-center px-0' : 'px-3'"
            >
                <Icon name="external" class="size-5 text-slate-500" />
                <span :class="collapsed ? 'sr-only' : ''">Lihat situs</span>
                <span v-if="collapsed" aria-hidden="true" class="rail-tip">Lihat situs</span>
            </a>

            <div ref="menuRoot" class="relative">
                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-lg py-2 text-left hover:bg-white/5"
                    :class="collapsed ? 'justify-center px-0' : 'px-2'"
                    :aria-expanded="menuOpen"
                    :aria-controls="menuId"
                    @click="menuOpen = !menuOpen"
                >
                    <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-600 to-brand-900 text-xs font-semibold text-white">
                        {{ initials }}
                    </span>
                    <span v-if="!collapsed" class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-white">{{ user?.name }}</span>
                        <span class="block truncate text-xs text-slate-400">{{ roleLabel }} · {{ user?.email }}</span>
                    </span>
                    <Icon v-if="!collapsed" name="chevronUpDown" class="size-4 shrink-0 text-slate-500" />
                    <span class="sr-only">Menu akun</span>
                </button>

                <div
                    v-show="menuOpen"
                    :id="menuId"
                    class="absolute z-10 rounded-xl bg-white p-1.5 text-sm text-slate-700 shadow-xl ring-1 ring-slate-900/10"
                    :class="collapsed ? 'bottom-0 left-full ml-3 w-56' : 'inset-x-0 bottom-full mb-2'"
                >
                    <p v-if="collapsed" class="truncate px-3 pb-1.5 pt-1 text-xs text-slate-500">{{ user?.name }} · {{ roleLabel }}</p>
                    <Link
                        v-for="item in accountItems"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-2.5 rounded-lg px-3 py-2 hover:bg-slate-100"
                        @click="menuOpen = false"
                    >
                        <Icon :name="item.icon" class="size-4 text-slate-400" />
                        {{ item.label }}
                    </Link>
                    <div class="my-1 border-t border-slate-100" />
                    <Link href="/logout" method="post" as="button" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-red-700 hover:bg-red-50">
                        <Icon name="logout" class="size-4" />
                        Keluar
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
