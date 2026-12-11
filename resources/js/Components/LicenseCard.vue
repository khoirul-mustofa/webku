<script setup>
import { Link } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import LicenseStatusBadge from '@/Components/LicenseStatusBadge.vue';

const props = defineProps({
    license: { type: Object, required: true },
    showOrderLink: { type: Boolean, default: true },
});

const copied = ref(false);
let resetTimer = null;

async function copyKey() {
    try {
        await navigator.clipboard.writeText(props.license.key);
        copied.value = true;
        clearTimeout(resetTimer);
        resetTimer = setTimeout(() => (copied.value = false), 2000);
    } catch {
        copied.value = false;
    }
}

onBeforeUnmount(() => clearTimeout(resetTimer));
</script>

<template>
    <article class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
                <h3 class="truncate font-semibold text-slate-900">{{ license.productName }}</h3>
                <p v-if="license.productVersion" class="text-xs text-slate-500">Versi {{ license.productVersion }}</p>
            </div>
            <LicenseStatusBadge :status="license.status" :label="license.statusLabel" />
        </div>

        <div v-if="license.key" class="mt-4 flex flex-wrap items-center gap-2">
            <code class="min-w-0 break-all rounded-lg bg-slate-50 px-3 py-2 font-mono text-sm tracking-wide text-slate-900 ring-1 ring-inset ring-slate-200" aria-label="Kunci lisensi">{{ license.key }}</code>
            <button type="button" class="btn-secondary" @click="copyKey">{{ copied ? 'Tersalin' : 'Salin' }}</button>
            <span class="sr-only" aria-live="polite">{{ copied ? 'Kunci lisensi tersalin' : '' }}</span>
        </div>
        <p v-else class="mt-4 text-sm text-slate-500">Lisensi ini sudah dicabut dan kuncinya tidak berlaku lagi.</p>

        <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-slate-500">Update hingga</dt>
                <dd class="text-slate-900">
                    {{ license.updatesUntil }}
                    <span v-if="license.status === 'active' && !license.hasUpdates" class="text-amber-700">(sudah berakhir)</span>
                </dd>
            </div>
            <div>
                <dt class="text-slate-500">Batas aktivasi</dt>
                <dd class="text-slate-900">{{ license.activationLimit ? `${license.activationLimit} perangkat` : 'Tanpa batas' }}</dd>
            </div>
        </dl>

        <Link v-if="showOrderLink && license.orderUrl" :href="license.orderUrl" class="mt-4 inline-block text-sm font-medium text-brand-700 hover:text-brand-900">Lihat pesanan</Link>
    </article>
</template>
