<script setup>
import { Link, router } from '@inertiajs/vue3';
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

const releasing = ref(null);
const releaseError = ref('');

const paying = ref(null);

function pay(kind, url) {
    router.post(url, {}, {
        preserveScroll: true,
        onStart: () => (paying.value = kind),
        onFinish: () => (paying.value = null),
    });
}

function release(activation) {
    if (!confirm(`Lepas domain ${activation.domain}? Website di domain ini akan kehilangan lisensinya saat pengecekan berikutnya. Pelepasan hanya bisa dilakukan sekali dalam 30 hari.`)) {
        return;
    }

    releaseError.value = '';
    router.post(activation.releaseUrl, {}, {
        preserveScroll: true,
        onStart: () => (releasing.value = activation.id),
        onFinish: () => (releasing.value = null),
        onError: (errors) => (releaseError.value = errors.activation ?? 'Domain gagal dilepas. Coba lagi.'),
    });
}
</script>

<template>
    <article class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
                <h3 class="truncate font-semibold text-slate-900">
                    {{ license.productName }}
                    <span v-if="license.edition && !license.productName.includes(license.edition)" class="ml-1 rounded bg-brand-50 px-1.5 py-0.5 text-xs font-semibold text-brand-700">{{ license.edition }}</span>
                </h3>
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
                <dd class="text-slate-900">{{ license.activationLimit ? `${license.activationLimit} ${license.activations ? 'domain' : 'perangkat'}` : 'Tanpa batas' }}</dd>
            </div>
        </dl>

        <div v-if="license.upgrade" class="mt-4 rounded-lg bg-brand-50 p-3 ring-1 ring-inset ring-brand-100 sm:p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0 text-sm">
                    <p class="font-semibold text-slate-900">Upgrade ke {{ license.upgrade.productName }}</p>
                    <p class="text-slate-600">Cukup bayar selisihnya <span class="font-semibold tabular-nums text-slate-900">{{ license.upgrade.price }}</span>. Kunci dan domain tetap sama.</p>
                </div>
                <button type="button" class="btn-primary text-sm" :disabled="paying !== null" @click="pay('upgrade', license.upgrade.url)">{{ paying === 'upgrade' ? 'Menyiapkan pembayaran…' : 'Upgrade sekarang' }}</button>
            </div>
            <p class="mt-2 text-xs text-slate-500">Setelah lunas, buka pengaturan lisensi di aplikasi lalu aktifkan ulang kunci yang sama agar fitur Pro terbuka.</p>
        </div>

        <div v-if="license.renewal" class="mt-4 rounded-lg bg-amber-50 p-3 ring-1 ring-inset ring-amber-200 sm:p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0 text-sm">
                    <p class="font-semibold text-slate-900">{{ license.hasUpdates ? 'Masa update segera berakhir' : 'Masa update sudah berakhir' }}</p>
                    <p class="text-slate-600">Perpanjang 1 tahun <span class="font-semibold tabular-nums text-slate-900">{{ license.renewal.price }}</span>, update sampai sekitar {{ license.renewal.newUntil }}.</p>
                </div>
                <button type="button" class="btn-primary text-sm" :disabled="paying !== null" @click="pay('renewal', license.renewal.url)">{{ paying === 'renewal' ? 'Menyiapkan pembayaran…' : 'Perpanjang' }}</button>
            </div>
            <p class="mt-2 text-xs text-slate-500">Tanpa perpanjangan, aplikasi tetap bisa dipakai selamanya. Perpanjangan membuka versi baru dan dukungan.</p>
        </div>

        <div v-if="license.activations" class="mt-4 border-t border-slate-100 pt-4">
            <p class="text-sm font-medium text-slate-900">Domain aktif</p>
            <ul v-if="license.activations.length" class="mt-2 divide-y divide-slate-100 rounded-lg ring-1 ring-inset ring-slate-200">
                <li v-for="activation in license.activations" :key="activation.id" class="flex flex-wrap items-center justify-between gap-2 px-3 py-2">
                    <div class="min-w-0 text-sm">
                        <p class="break-all font-medium text-slate-900">{{ activation.domain }}</p>
                        <p class="text-xs text-slate-500">
                            Aktif sejak {{ activation.activatedAt }} · cek terakhir {{ activation.lastCheckedAt }}<template v-if="activation.appVersion"> · versi {{ activation.appVersion }}</template>
                        </p>
                    </div>
                    <button type="button" class="btn-secondary text-xs" :disabled="releasing === activation.id" @click="release(activation)">
                        {{ releasing === activation.id ? 'Melepas…' : 'Lepas domain' }}
                    </button>
                </li>
            </ul>
            <p v-else class="mt-1 text-sm text-slate-500">Belum dipakai. Masukkan kunci di menu pengaturan lisensi aplikasi untuk mengaktifkannya.</p>
            <p v-if="releaseError" role="alert" class="mt-2 text-sm text-red-600">{{ releaseError }}</p>
            <p class="mt-2 text-xs text-slate-500">Uji coba di <code>localhost</code> atau domain <code>.test</code> tidak memakai kuota.</p>
        </div>

        <div v-if="license.releases?.length" class="mt-4 border-t border-slate-100 pt-4">
            <p class="text-sm font-medium text-slate-900">Unduh aplikasi</p>
            <ul class="mt-2 divide-y divide-slate-100 rounded-lg ring-1 ring-inset ring-slate-200">
                <li v-for="release in license.releases" :key="release.id" class="px-3 py-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0 text-sm">
                            <p class="font-medium text-slate-900">Versi {{ release.version }}</p>
                            <p class="text-xs text-slate-500">{{ release.releasedAt }} · {{ release.fileSize }}</p>
                        </div>
                        <a v-if="release.downloadUrl" :href="release.downloadUrl" class="btn-secondary text-xs">Unduh ZIP</a>
                        <span v-else-if="!release.covered" class="text-xs text-amber-700">Di luar masa update</span>
                    </div>
                    <details v-if="release.notesHtml" class="mt-1 text-xs text-slate-600">
                        <summary class="cursor-pointer text-brand-700 hover:text-brand-900">Catatan rilis</summary>
                        <div class="content-body mt-2 text-sm" v-html="release.notesHtml" />
                    </details>
                </li>
            </ul>
            <p class="mt-2 text-xs text-slate-500">File berisi penanda lisensi Anda. Jangan bagikan file ini ke pihak lain.</p>
        </div>

        <Link v-if="showOrderLink && license.orderUrl" :href="license.orderUrl" class="mt-4 inline-block text-sm font-medium text-brand-700 hover:text-brand-900">Lihat pesanan</Link>
    </article>
</template>
