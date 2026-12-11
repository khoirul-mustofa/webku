<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useId } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import { accountItems, isActive, navigationGroups, visibleFor } from '@/Components/Admin/navigation.js';

defineEmits(['search']);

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
        <div class="flex h-16 shrink-0 items-center gap-2.5 px-5">
            <Link href="/admin" class="flex items-center gap-2.5 rounded-md font-semibold tracking-tight text-white">
                <span aria-hidden="true" class="grid size-8 place-items-center rounded-lg bg-brand-600 text-sm font-bold text-white shadow-lg shadow-brand-600/30">R</span>
                {{ page.props.appName }}
            </Link>
            <span class="rounded-md bg-white/10 px-1.5 py-0.5 text-[11px] font-medium text-slate-300">Admin</span>
        </div>

        <div class="px-3">
            <button
                type="button"
                class="flex w-full items-center gap-2.5 rounded-lg bg-white/5 px-3 py-2 text-sm text-slate-400 ring-1 ring-inset ring-white/10 hover:bg-white/10 hover:text-slate-200"
                @click="$emit('search')"
            >
                <Icon name="search" class="size-4" />
                <span class="flex-1 text-left">Cari…</span>
                <kbd class="hidden rounded border border-white/15 px-1.5 text-[11px] font-medium text-slate-400 lg:block">Ctrl K</kbd>
            </button>
        </div>

        <nav aria-label="Navigasi admin" class="mt-4 flex-1 space-y-6 overflow-y-auto overscroll-contain px-3 pb-4">
            <div v-for="group in groups" :key="group.label">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ group.label }}</p>
                <ul class="space-y-0.5">
                    <li v-for="item in group.items" :key="item.href">
                        <Link
                            :href="item.href"
                            :aria-current="isActive(item, page.url) ? 'page' : undefined"
                            class="group relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                            :class="isActive(item, page.url) ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white'"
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
                            {{ item.label }}
                        </Link>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="shrink-0 space-y-1 border-t border-white/10 p-3">
            <a href="/" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-300 hover:bg-white/5 hover:text-white">
                <Icon name="external" class="size-5 text-slate-500" />
                Lihat situs
            </a>

            <div ref="menuRoot" class="relative">
                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-lg px-2 py-2 text-left hover:bg-white/5"
                    :aria-expanded="menuOpen"
                    :aria-controls="menuId"
                    @click="menuOpen = !menuOpen"
                >
                    <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-600 to-brand-900 text-xs font-semibold text-white">
                        {{ initials }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-white">{{ user?.name }}</span>
                        <span class="block truncate text-xs text-slate-400">{{ roleLabel }} · {{ user?.email }}</span>
                    </span>
                    <Icon name="chevronUpDown" class="size-4 shrink-0 text-slate-500" />
                    <span class="sr-only">Menu akun</span>
                </button>

                <div
                    v-show="menuOpen"
                    :id="menuId"
                    class="absolute inset-x-0 bottom-full mb-2 rounded-xl bg-white p-1.5 text-sm text-slate-700 shadow-xl ring-1 ring-slate-900/10"
                >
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
