<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import Breadcrumb from '@/Components/Breadcrumb.vue';
import ProductGallery from '@/Components/ProductGallery.vue';
import ProductIcon from '@/Components/ProductIcon.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({ product: { type: Object, required: true } });

const page = usePage();
const checkout = useForm({});

function buy() {
    checkout.post(`/produk/${props.product.slug}/beli`, { preserveScroll: true });
}

/** Klaim di sini harus sesuai Syarat & Ketentuan dan perilaku sistem lisensi. */
const benefits = ['Lisensi berlaku selamanya untuk versi yang dibeli', 'Gratis update selama 1 tahun', 'Kunci lisensi langsung dikirim ke email', 'Refund dalam 7 hari bila ada kendala'];
</script>

<template>
    <PublicLayout>
        <div class="border-b border-slate-200 bg-gradient-to-b from-brand-50/70 to-white">
            <div class="mx-auto max-w-6xl px-4 pb-10 pt-10 sm:px-6">
                <Breadcrumb :items="[{ label: 'Beranda', href: '/' }, { label: 'Produk', href: '/produk' }, { label: product.name }]" />

                <div class="mt-6 flex items-start gap-4 sm:gap-5">
                    <ProductIcon :product="product" class="size-14 rounded-2xl text-2xl shadow-sm sm:size-16" />
                    <div class="min-w-0">
                        <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ product.name }}</h1>
                        <p v-if="product.tagline" class="mt-2 text-lg text-slate-600">{{ product.tagline }}</p>
                        <ul class="mt-4 flex flex-wrap gap-2 text-xs font-medium">
                            <li v-if="product.version" class="rounded-full bg-white px-3 py-1 text-slate-700 ring-1 ring-slate-200">Versi {{ product.version }}</li>
                            <li class="rounded-full bg-white px-3 py-1 text-slate-700 ring-1 ring-slate-200">Lisensi resmi</li>
                            <li class="rounded-full bg-white px-3 py-1 text-slate-700 ring-1 ring-slate-200">Update 1 tahun</li>
                        </ul>
                        <!-- Mobile: harga & tombol beli langsung terlihat; kartu lengkap ada di bawah. -->
                        <div class="mt-5 flex items-center gap-4 lg:hidden">
                            <p class="tabular-nums">
                                <span v-if="product.formattedRegularPrice" class="block text-sm text-slate-400 line-through">
                                    <span class="sr-only">Harga normal</span>{{ product.formattedRegularPrice }}
                                </span>
                                <span class="text-2xl font-bold tracking-tight text-slate-900">{{ product.formattedPrice }}</span>
                            </p>
                            <a href="#ringkasan-harga" class="btn-primary px-5 py-2.5">Beli</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mx-auto max-w-6xl px-4 pt-10 sm:px-6">
            <div class="grid gap-10 lg:grid-cols-3">
                <div class="min-w-0 lg:col-span-2">
                    <ProductGallery v-if="product.gallery.length" :images="product.gallery" :product-name="product.name" class="mb-10" />

                    <h2 class="text-xl font-bold tracking-tight text-slate-900">Tentang aplikasi</h2>
                    <!-- descriptionHtml disanitasi di server (Markdown dengan html_input=escape). -->
                    <div class="content-body mt-4" v-html="product.descriptionHtml" />
                </div>

                <aside id="ringkasan-harga" class="scroll-mt-24 lg:sticky lg:top-24 lg:self-start" aria-label="Ringkasan harga">
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
                        <div class="p-6">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-sm font-medium text-slate-500">Harga lisensi</p>
                                <span v-if="product.formattedRegularPrice" class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Promo</span>
                            </div>
                            <p v-if="product.formattedRegularPrice" class="mt-1 text-sm tabular-nums text-slate-400 line-through">
                                <span class="sr-only">Harga normal</span>{{ product.formattedRegularPrice }}
                            </p>
                            <p class="mt-1 text-3xl font-bold tabular-nums tracking-tight text-slate-900">{{ product.formattedPrice }}</p>
                            <p v-if="product.saleEndsAt" class="mt-1 text-sm font-medium text-amber-800">Promo berakhir {{ product.saleEndsAt }}</p>
                            <p class="mt-1 text-sm text-slate-500">Sekali bayar, tanpa langganan.</p>

                            <Alert v-if="page.props.flash.error" tone="error" class="mt-5">{{ page.props.flash.error }}</Alert>

                            <button v-if="page.props.auth.user" type="button" class="btn-primary mt-6 w-full py-3 text-base" :disabled="checkout.processing" @click="buy">
                                {{ checkout.processing ? 'Menyiapkan pembayaran…' : 'Beli sekarang' }}
                            </button>
                            <Link v-else :href="`/produk/${product.slug}/beli`" class="btn-primary mt-6 w-full py-3 text-base">Masuk untuk membeli</Link>
                            <p class="mt-3 text-center text-xs leading-relaxed text-slate-500">
                                Dengan membeli, Anda menyetujui
                                <Link href="/syarat-ketentuan" class="underline hover:text-slate-900">Syarat &amp; Ketentuan</Link>
                                dan
                                <Link href="/kebijakan-refund" class="underline hover:text-slate-900">Kebijakan Refund</Link>.
                            </p>

                            <ul class="mt-6 space-y-2.5 border-t border-slate-100 pt-5 text-sm text-slate-700">
                                <li v-for="benefit in benefits" :key="benefit" class="flex gap-2.5">
                                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor" class="mt-0.5 size-4 shrink-0 text-brand-600">
                                        <path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd" />
                                    </svg>
                                    {{ benefit }}
                                </li>
                            </ul>
                        </div>
                        <div class="border-t border-slate-200 bg-slate-50 px-6 py-4 text-xs leading-relaxed text-slate-500">
                            Pembayaran aman lewat Xendit: transfer bank (VA), QRIS, e-wallet, atau kartu.
                        </div>
                    </div>
                    <p class="mt-4 text-center text-sm text-slate-500">
                        Ada pertanyaan? <Link href="/kontak" class="font-medium text-brand-700 hover:text-brand-900">Hubungi kami</Link>
                    </p>
                </aside>
            </div>
        </div>
    </PublicLayout>
</template>
