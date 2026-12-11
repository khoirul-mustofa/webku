<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({ product: { type: Object, required: true } });

const page = usePage();
const checkout = useForm({});

function buy() {
    checkout.post(`/produk/${props.product.slug}/beli`, { preserveScroll: true });
}
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-6xl px-4 pt-12 sm:px-6">
            <Breadcrumb :items="[{ label: 'Beranda', href: '/' }, { label: 'Produk', href: '/produk' }, { label: product.name }]" />

            <div class="mt-6 grid gap-10 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <div class="flex items-center gap-4">
                        <div aria-hidden="true" class="grid size-16 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-brand-600 to-brand-900 text-2xl font-bold text-white">
                            {{ product.name.charAt(0) }}
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ product.name }}</h1>
                            <p v-if="product.tagline" class="mt-1 text-slate-600">{{ product.tagline }}</p>
                        </div>
                    </div>
                    <!-- descriptionHtml disanitasi di server (Markdown dengan html_input=escape). -->
                    <div class="content-body mt-10 border-t border-slate-200 pt-10" v-html="product.descriptionHtml" />
                </div>

                <aside class="lg:sticky lg:top-24 lg:self-start" aria-label="Ringkasan harga">
                    <div class="rounded-xl border border-slate-200 p-6 shadow-sm">
                        <p class="text-sm text-slate-500">Harga lisensi</p>
                        <p class="mt-1 text-3xl font-bold text-slate-900">{{ product.formattedPrice }}</p>
                        <p v-if="product.version" class="mt-2 text-sm text-slate-500">Versi {{ product.version }}</p>
                        <Alert v-if="page.props.flash.error" tone="error" class="mt-5">{{ page.props.flash.error }}</Alert>

                        <button v-if="page.props.auth.user" type="button" class="btn-primary mt-6 w-full py-3" :disabled="checkout.processing" @click="buy">
                            {{ checkout.processing ? 'Menyiapkan pembayaran…' : 'Beli sekarang' }}
                        </button>
                        <Link v-else :href="`/produk/${product.slug}/beli`" class="btn-primary mt-6 w-full py-3">Masuk untuk membeli</Link>
                        <p class="mt-3 text-center text-xs leading-relaxed text-slate-500">
                            Dengan membeli, Anda menyetujui
                            <Link href="/syarat-ketentuan" class="underline hover:text-slate-900">Syarat &amp; Ketentuan</Link>
                            dan
                            <Link href="/kebijakan-refund" class="underline hover:text-slate-900">Kebijakan Refund</Link>.
                        </p>

                        <ul class="mt-4 space-y-1.5 text-xs text-slate-500">
                            <li>Sekali bayar, lisensi berlaku selamanya.</li>
                            <li>Gratis update selama 1 tahun.</li>
                            <li>Bayar lewat transfer bank (VA), QRIS, e-wallet, atau kartu melalui Xendit.</li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </PublicLayout>
</template>
