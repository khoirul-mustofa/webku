<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    owner: { type: String, required: true },
    email: { type: String, default: null },
    whatsapp: { type: String, default: null },
    city: { type: String, default: null },
    address: { type: String, default: null },
    legalLinks: { type: Array, required: true },
});

/** Tampilan nomor: 6281234567890 → +62 812-3456-7890. */
const whatsappLabel = computed(() => {
    if (!props.whatsapp) {
        return null;
    }
    const local = props.whatsapp.replace(/^62/, '');

    return `+62 ${local.replace(/(\d{3})(\d{4})(\d+)/, '$1-$2-$3')}`;
});

const hasContact = computed(() => Boolean(props.email || props.whatsapp));
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-3xl px-4 pt-12 sm:px-6">
            <Breadcrumb :items="[{ label: 'Beranda', href: '/' }, { label: 'Kontak' }]" />

            <h1 class="mt-6 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Hubungi kami</h1>
            <p class="mt-4 text-lg leading-relaxed text-slate-600">
                Ada pertanyaan tentang produk, pesanan, lisensi, atau refund? Kirim pesan dan kami balas dalam 2 hari kerja.
            </p>

            <ul v-if="hasContact" class="mt-10 grid gap-4 sm:grid-cols-2">
                <li v-if="email">
                    <a :href="`mailto:${email}`" class="group flex h-full items-start gap-4 rounded-xl border border-slate-200 p-5 transition hover:border-brand-100 hover:shadow-md">
                        <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-700">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5 12 13l9-5.5M4.5 5h15A1.5 1.5 0 0 1 21 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5v-11A1.5 1.5 0 0 1 4.5 5Z" />
                            </svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900">Email</span>
                            <span class="mt-1 block break-all text-sm text-brand-700 group-hover:text-brand-900">{{ email }}</span>
                        </span>
                    </a>
                </li>
                <li v-if="whatsapp">
                    <a
                        :href="`https://wa.me/${whatsapp}`"
                        target="_blank"
                        rel="noopener"
                        class="group flex h-full items-start gap-4 rounded-xl border border-slate-200 p-5 transition hover:border-brand-100 hover:shadow-md"
                    >
                        <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-700">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 19.5 3 21l1.5-4.5A8.5 8.5 0 1 1 7.5 19.5Z" />
                            </svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900">WhatsApp</span>
                            <span class="mt-1 block text-sm text-brand-700 group-hover:text-brand-900">{{ whatsappLabel }}</span>
                        </span>
                    </a>
                </li>
            </ul>
            <p v-else class="mt-10 rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-600">
                Kontak sedang disiapkan. Silakan kembali lagi nanti.
            </p>

            <div class="mt-10 space-y-3 text-sm leading-relaxed text-slate-600">
                <p>
                    <span class="font-semibold text-slate-900">Pertanyaan tentang pesanan?</span>
                    Sertakan nomor pesanan (diawali <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">RI-</code>) dan kirim dari email yang terdaftar di akun Anda.
                </p>
                <p>
                    <span class="font-semibold text-slate-900">Ingin refund?</span>
                    Baca dulu <Link href="/kebijakan-refund" class="font-medium text-brand-700 hover:text-brand-900">Kebijakan Refund</Link> untuk syarat dan prosesnya.
                </p>
                <p>
                    Situs ini dikelola oleh {{ owner }}<template v-if="address">, {{ address }}</template><template v-else-if="city">, {{ city }}</template>.
                </p>
            </div>

            <nav aria-label="Dokumen hukum" class="mt-14 rounded-xl border border-slate-200 bg-slate-50 p-6">
                <h2 class="text-sm font-semibold text-slate-900">Dokumen hukum</h2>
                <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    <li v-for="link in legalLinks" :key="link.href">
                        <Link :href="link.href" class="font-medium text-brand-700 hover:text-brand-900">{{ link.label }}</Link>
                    </li>
                </ul>
            </nav>
        </div>
    </PublicLayout>
</template>
