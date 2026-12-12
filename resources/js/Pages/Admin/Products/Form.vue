<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import CoverImageField from '@/Components/Admin/CoverImageField.vue';
import GalleryField from '@/Components/Admin/GalleryField.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import MarkdownEditor from '@/Components/Admin/MarkdownEditor.vue';
import FormField from '@/Components/FormField.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    product: { type: Object, default: null },
    storeUrl: { type: String, required: true },
    galleryLimit: { type: Number, required: true },
    editions: { type: Array, required: true },
    displayTimezone: { type: String, required: true },
});

const form = useForm({
    name: props.product?.name ?? '',
    slug: props.product?.slug ?? '',
    tagline: props.product?.tagline ?? '',
    icon_image: props.product?.icon_image ?? '',
    gallery: props.product?.gallery ?? [],
    description: props.product?.description ?? '',
    price: props.product?.price ?? '',
    sale_price: props.product?.sale_price ?? '',
    sale_ends_at: props.product?.sale_ends_at ?? '',
    renewal_price: props.product?.renewal_price ?? '',
    version: props.product?.version ?? '',
    activation_limit: props.product?.activation_limit ?? '',
    app_code: props.product?.app_code ?? '',
    license_edition: props.product?.license_edition ?? '',
    meta_title: props.product?.meta_title ?? '',
    meta_description: props.product?.meta_description ?? '',
    status: props.product?.status ?? 'draft',
});

function rupiah(input) {
    const value = Number(input);
    return input !== '' && input !== null && Number.isInteger(value) && value >= 0
        ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value)
        : null;
}

const pricePreview = computed(() => rupiah(form.price));
const salePricePreview = computed(() => rupiah(form.sale_price));
const renewalPricePreview = computed(() => rupiah(form.renewal_price));

/** `url` hanya untuk pratinjau; server menerima path + alt. */
form.transform((data) => ({
    ...data,
    icon_image: data.icon_image || null,
    app_code: data.app_code || null,
    renewal_price: data.renewal_price === '' || data.renewal_price === null ? null : data.renewal_price,
    sale_price: data.sale_price === '' || data.sale_price === null ? null : data.sale_price,
    sale_ends_at: data.sale_price === '' || data.sale_price === null ? null : data.sale_ends_at || null,
    license_edition: data.app_code ? data.license_edition || null : null,
    gallery: data.gallery.map(({ path, alt }) => ({ path, alt })),
}));

function submit() {
    if (props.product) {
        form.put(props.product.updateUrl, { preserveScroll: true });
    } else {
        form.post(props.storeUrl, { preserveScroll: true });
    }
}

function destroy() {
    if (window.confirm(`Hapus produk "${props.product.name}"? Tindakan ini tidak dapat dibatalkan.`)) {
        router.delete(props.product.destroyUrl);
    }
}
</script>

<template>
    <AdminLayout :title="product ? 'Ubah produk' : 'Produk baru'">
        <template #actions>
            <div class="flex items-center gap-3">
                <StatusBadge v-if="product" :status="product.status" />
                <Link v-if="product" :href="product.releasesUrl" class="btn-secondary">Rilis &amp; unduhan</Link>
                <a v-if="product?.publicUrl" :href="product.publicUrl" target="_blank" rel="noopener" class="btn-secondary">Lihat di situs</a>
            </div>
        </template>

        <form class="grid gap-6 lg:grid-cols-3" novalidate @submit.prevent="submit">
            <div class="space-y-6 lg:col-span-2">
                <div class="space-y-5 rounded-xl border border-slate-200 bg-white p-5">
                    <FormField id="name" label="Nama produk" :error="form.errors.name" required v-slot="{ describedby, invalid }">
                        <input id="name" v-model="form.name" type="text" maxlength="150" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <FormField id="slug" label="Slug (URL)" :error="form.errors.slug" hint="Kosongkan untuk dibuat otomatis dari nama. Bila slug berubah, URL lama otomatis dialihkan ke URL baru." v-slot="{ describedby, invalid }">
                        <input id="slug" v-model="form.slug" type="text" maxlength="170" class="form-input font-mono" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <FormField id="tagline" label="Tagline" :error="form.errors.tagline" v-slot="{ describedby, invalid }">
                        <input id="tagline" v-model="form.tagline" type="text" maxlength="200" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <FormField id="description" label="Deskripsi" :error="form.errors.description" hint="Gunakan tombol di toolbar untuk format teks. HTML mentah tidak dirender." required v-slot="{ describedby, invalid }">
                        <MarkdownEditor id="description" v-model="form.description" label="Deskripsi" :describedby="describedby" :invalid="invalid" />
                    </FormField>
                </div>

                <div class="space-y-6 rounded-xl border border-slate-200 bg-white p-5">
                    <CoverImageField
                        v-model="form.icon_image"
                        :initial-url="product?.iconUrl ?? null"
                        :error="form.errors.icon_image"
                        label="Ikon produk"
                        hint="Gambar persegi, min. 256×256 px, JPG, PNG, atau WebP. Tampil di kartu dan halaman produk."
                        frame-class="aspect-square w-28"
                    />
                    <GalleryField v-model="form.gallery" :limit="galleryLimit" :errors="form.errors" />
                </div>
            </div>

            <div class="space-y-6">
                <div class="space-y-5 rounded-xl border border-slate-200 bg-white p-5">
                    <fieldset>
                        <legend class="text-sm font-medium text-slate-800">Status</legend>
                        <div class="mt-2 space-y-2 text-sm">
                            <label class="flex items-center gap-2">
                                <input v-model="form.status" type="radio" value="draft" class="size-4 text-brand-600" />
                                Draft (tidak tampil di katalog)
                            </label>
                            <label class="flex items-center gap-2">
                                <input v-model="form.status" type="radio" value="active" class="size-4 text-brand-600" />
                                Aktif
                            </label>
                        </div>
                        <p v-if="form.errors.status" class="mt-1.5 text-sm text-red-600">{{ form.errors.status }}</p>
                    </fieldset>

                    <FormField id="price" label="Harga (rupiah)" :error="form.errors.price" :hint="pricePreview ?? 'Bilangan bulat tanpa titik, mis. 149000.'" required v-slot="{ describedby, invalid }">
                        <input id="price" v-model="form.price" type="number" inputmode="numeric" min="0" step="1" required class="form-input tabular-nums" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField id="sale_price" label="Harga promo (opsional)" :error="form.errors.sale_price" :hint="salePricePreview ?? 'Bila diisi, harga normal tampil dicoret dan pembeli membayar harga ini.'" v-slot="{ describedby, invalid }">
                            <input id="sale_price" v-model="form.sale_price" type="number" inputmode="numeric" min="0" step="1" placeholder="Tanpa promo" class="form-input tabular-nums" :aria-invalid="invalid" :aria-describedby="describedby" />
                        </FormField>
                        <FormField id="sale_ends_at" label="Promo berakhir" :error="form.errors.sale_ends_at" :hint="`Zona waktu ${displayTimezone}. Kosongkan bila promo berlaku sampai dihapus manual.`" v-slot="{ describedby, invalid }">
                            <input id="sale_ends_at" v-model="form.sale_ends_at" type="datetime-local" :disabled="form.sale_price === '' || form.sale_price === null" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                        </FormField>
                    </div>

                    <FormField id="renewal_price" label="Harga perpanjangan update (opsional)" :error="form.errors.renewal_price" :hint="renewalPricePreview ? `${renewalPricePreview} per tahun. Ditawarkan ke pemegang lisensi 60 hari sebelum masa update berakhir.` : 'Kosongkan bila perpanjangan tidak dijual.'" v-slot="{ describedby, invalid }">
                        <input id="renewal_price" v-model="form.renewal_price" type="number" inputmode="numeric" min="1" step="1" placeholder="Tidak dijual" class="form-input tabular-nums" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <FormField id="version" label="Versi" :error="form.errors.version" v-slot="{ describedby, invalid }">
                        <input id="version" v-model="form.version" type="text" maxlength="30" placeholder="1.0.0" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <FormField id="activation_limit" label="Batas aktivasi" :error="form.errors.activation_limit" hint="Jumlah perangkat/domain per lisensi. Kosongkan bila tanpa batas. Hanya berlaku untuk lisensi yang terbit setelah diubah." v-slot="{ describedby, invalid }">
                        <input id="activation_limit" v-model="form.activation_limit" type="number" inputmode="numeric" min="1" max="1000" step="1" placeholder="Tanpa batas" class="form-input tabular-nums" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField id="app_code" label="Kode aplikasi" :error="form.errors.app_code" hint="Isi bila aplikasi memakai server lisensi RakitIde, mis. web-school. Kosongkan untuk produk biasa." v-slot="{ describedby, invalid }">
                            <input id="app_code" v-model="form.app_code" type="text" maxlength="50" placeholder="web-school" class="form-input font-mono" :aria-invalid="invalid" :aria-describedby="describedby" />
                        </FormField>
                        <FormField id="license_edition" label="Edisi lisensi" :error="form.errors.license_edition" hint="Dikirim ke aplikasi di dalam token aktivasi." v-slot="{ describedby, invalid }">
                            <select id="license_edition" v-model="form.license_edition" class="form-input" :disabled="!form.app_code" :aria-invalid="invalid" :aria-describedby="describedby">
                                <option value="">Pilih edisi</option>
                                <option v-for="edition in editions" :key="edition.value" :value="edition.value">{{ edition.label }}</option>
                            </select>
                        </FormField>
                    </div>
                </div>

                <div class="space-y-5 rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-sm font-medium text-slate-800">SEO</p>
                    <FormField id="meta_title" label="Meta title" :error="form.errors.meta_title" :hint="`${form.meta_title.length}/70 · kosongkan untuk memakai nama`" v-slot="{ describedby, invalid }">
                        <input id="meta_title" v-model="form.meta_title" type="text" maxlength="70" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>
                    <FormField id="meta_description" label="Meta description" :error="form.errors.meta_description" :hint="`${form.meta_description.length}/160 · kosongkan untuk memakai tagline`" v-slot="{ describedby, invalid }">
                        <textarea id="meta_description" v-model="form.meta_description" rows="3" maxlength="160" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="btn-primary" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : 'Simpan' }}</button>
                    <Link href="/admin/products" class="btn-secondary">Kembali</Link>
                    <button v-if="product" type="button" class="btn-danger ml-auto" @click="destroy">Hapus</button>
                </div>
                <p v-if="form.hasErrors" role="alert" class="text-sm text-red-600">Periksa kembali isian yang ditandai.</p>
            </div>
        </form>
    </AdminLayout>
</template>
