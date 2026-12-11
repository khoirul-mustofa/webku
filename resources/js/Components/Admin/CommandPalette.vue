<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import { accountItems, navigationGroups, quickActions, visibleFor } from '@/Components/Admin/navigation.js';

/**
 * Command palette (Ctrl+K / ⌘K): lompat ke halaman, jalankan aksi cepat,
 * atau cari artikel berdasarkan judul. Pola combobox + listbox WAI-ARIA.
 */
const open = defineModel('open', { type: Boolean, default: false });

const page = usePage();
const query = ref('');
const activeIndex = ref(0);
const input = ref(null);
let returnFocusTo = null;

const isAdmin = computed(() => Boolean(page.props.auth.user?.isAdmin));

const sections = computed(() => {
    const q = query.value.trim().toLowerCase();
    const matches = (item) => !q || `${item.label} ${item.keywords ?? ''}`.toLowerCase().includes(q);

    const result = [];
    if (q) {
        result.push({
            label: 'Cari',
            items: [{ label: `Cari artikel “${query.value.trim()}”`, href: `/admin/articles?q=${encodeURIComponent(query.value.trim())}`, icon: 'search' }],
        });
    }

    const pages = navigationGroups.flatMap((group) => visibleFor(group.items, isAdmin.value)).filter(matches);
    const actions = visibleFor(quickActions, isAdmin.value).filter(matches);
    const account = [
        ...accountItems,
        { label: 'Lihat situs', href: '/', icon: 'external', keywords: 'publik beranda' },
        { label: 'Keluar', href: '/logout', method: 'post', icon: 'logout', keywords: 'logout' },
    ].filter(matches);

    if (actions.length) result.push({ label: 'Aksi cepat', items: actions });
    if (pages.length) result.push({ label: 'Halaman', items: pages });
    if (account.length) result.push({ label: 'Akun', items: account });

    return result;
});

const flatItems = computed(() => sections.value.flatMap((section) => section.items));

function indexOf(item) {
    return flatItems.value.indexOf(item);
}

function close() {
    open.value = false;
}

function run(item) {
    close();
    router.visit(item.href, { method: item.method ?? 'get' });
}

function onKeydown(event) {
    const total = flatItems.value.length;
    if (event.key === 'ArrowDown' && total) {
        event.preventDefault();
        activeIndex.value = (activeIndex.value + 1) % total;
    } else if (event.key === 'ArrowUp' && total) {
        event.preventDefault();
        activeIndex.value = (activeIndex.value - 1 + total) % total;
    } else if (event.key === 'Enter' && flatItems.value[activeIndex.value]) {
        event.preventDefault();
        run(flatItems.value[activeIndex.value]);
    } else if (event.key === 'Escape') {
        event.preventDefault();
        close();
    }
}

function onGlobalKeydown(event) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        open.value = !open.value;
    }
}

watch(query, () => {
    activeIndex.value = 0;
});

watch(activeIndex, async () => {
    await nextTick();
    document.getElementById(`cmd-opsi-${activeIndex.value}`)?.scrollIntoView({ block: 'nearest' });
});

watch(open, async (isOpen) => {
    if (isOpen) {
        returnFocusTo = document.activeElement;
        query.value = '';
        activeIndex.value = 0;
        await nextTick();
        input.value?.focus();
    } else {
        returnFocusTo?.focus?.();
    }
});

// Teleport baru dipasang setelah mount: SSR Inertia tidak menyisipkan konten teleport ke <body>,
// sehingga render di server memicu hydration mismatch.
const mounted = ref(false);

onMounted(() => {
    mounted.value = true;
    window.addEventListener('keydown', onGlobalKeydown);
});
onBeforeUnmount(() => window.removeEventListener('keydown', onGlobalKeydown));
</script>

<template>
    <Teleport v-if="mounted" to="body">
        <div v-if="open" class="fixed inset-0 z-50 flex items-start justify-center p-4 pt-[12vh]">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" aria-hidden="true" @click="close" />

            <div
                role="dialog"
                aria-modal="true"
                aria-label="Command palette"
                class="relative w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10"
            >
                <div class="flex items-center gap-3 border-b border-slate-200 px-4">
                    <Icon name="search" class="size-5 shrink-0 text-slate-400" />
                    <input
                        ref="input"
                        v-model="query"
                        type="text"
                        role="combobox"
                        aria-expanded="true"
                        aria-controls="cmd-daftar"
                        :aria-activedescendant="flatItems.length ? `cmd-opsi-${activeIndex}` : undefined"
                        aria-label="Cari halaman, aksi, atau artikel"
                        placeholder="Cari halaman, aksi, atau judul artikel…"
                        autocomplete="off"
                        spellcheck="false"
                        class="h-14 w-full border-0 bg-transparent text-base text-slate-900 placeholder:text-slate-400 focus:outline-none"
                        @keydown="onKeydown"
                    />
                    <kbd class="hidden rounded border border-slate-200 px-1.5 py-0.5 text-[11px] font-medium text-slate-500 sm:block">Esc</kbd>
                </div>

                <ul id="cmd-daftar" role="listbox" aria-label="Hasil" class="max-h-[60vh] overflow-y-auto overscroll-contain p-2">
                    <template v-for="section in sections" :key="section.label">
                        <li role="presentation" class="px-3 pb-1 pt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ section.label }}</li>
                        <li
                            v-for="item in section.items"
                            :id="`cmd-opsi-${indexOf(item)}`"
                            :key="item.href + item.label"
                            role="option"
                            :aria-selected="indexOf(item) === activeIndex"
                            class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm"
                            :class="indexOf(item) === activeIndex ? 'bg-brand-600 text-white' : 'text-slate-700'"
                            @mousemove="activeIndex = indexOf(item)"
                            @click="run(item)"
                        >
                            <Icon :name="item.icon" class="size-5 shrink-0" :class="indexOf(item) === activeIndex ? 'text-white' : 'text-slate-400'" />
                            <span class="truncate">{{ item.label }}</span>
                        </li>
                    </template>
                    <li v-if="!flatItems.length" role="presentation" class="px-3 py-10 text-center text-sm text-slate-500">Tidak ada hasil.</li>
                </ul>

                <div class="hidden items-center gap-4 border-t border-slate-200 bg-slate-50 px-4 py-2.5 text-xs text-slate-500 sm:flex">
                    <span><kbd class="font-sans font-medium">↑↓</kbd> pilih</span>
                    <span><kbd class="font-sans font-medium">Enter</kbd> buka</span>
                    <span><kbd class="font-sans font-medium">Ctrl K</kbd> buka/tutup</span>
                </div>
            </div>
        </div>
    </Teleport>
</template>
