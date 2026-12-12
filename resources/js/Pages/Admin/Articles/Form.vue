<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import CoverImageField from '@/Components/Admin/CoverImageField.vue';
import MarkdownEditor from '@/Components/Admin/MarkdownEditor.vue';
import Alert from '@/Components/Alert.vue';
import FormField from '@/Components/FormField.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    article: { type: Object, default: null },
    categories: { type: Array, required: true },
    storeUrl: { type: String, required: true },
    displayTimezone: { type: String, required: true },
});

const form = useForm({
    title: props.article?.title ?? '',
    slug: props.article?.slug ?? '',
    category_id: props.article?.category_id ?? '',
    excerpt: props.article?.excerpt ?? '',
    cover_image: props.article?.cover_image ?? '',
    body: props.article?.body ?? '',
    meta_title: props.article?.meta_title ?? '',
    meta_description: props.article?.meta_description ?? '',
    status: props.article?.status ?? 'draft',
    published_at: props.article?.published_at ?? '',
});

function submit() {
    const options = { preserveScroll: true };
    const payload = (data) => ({ ...data, category_id: data.category_id || null, cover_image: data.cover_image || null });

    if (props.article) {
        form.transform(payload).put(props.article.updateUrl, options);
    } else {
        form.transform(payload).post(props.storeUrl, options);
    }
}

function destroy() {
    if (window.confirm(`Hapus artikel "${props.article.title}"? Tindakan ini tidak dapat dibatalkan.`)) {
        router.delete(props.article.destroyUrl);
    }
}
</script>

<template>
    <AdminLayout :title="article ? 'Ubah artikel' : 'Artikel baru'">
        <template #actions>
            <div class="flex items-center gap-3">
                <StatusBadge v-if="article" :status="article.state" />
                <a v-if="article?.publicUrl" :href="article.publicUrl" target="_blank" rel="noopener" class="btn-secondary">Lihat di situs</a>
            </div>
        </template>

        <Alert v-if="article?.sourceClient" tone="warning" class="mb-6">
            Draf ini dibuat AI lewat MCP ({{ article.sourceClient }}). Periksa dengan checklist review di standar konten (docs/15) sebelum diterbitkan:
            fakta dan langkah sudah dicek, tidak ada angka atau testimoni karangan, klaim produk sesuai deskripsi produk.
        </Alert>

        <form class="grid gap-6 lg:grid-cols-3" novalidate @submit.prevent="submit">
            <div class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
                <FormField id="title" label="Judul" :error="form.errors.title" required v-slot="{ describedby, invalid }">
                    <input id="title" v-model="form.title" type="text" maxlength="200" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                </FormField>

                <FormField id="slug" label="Slug (URL)" :error="form.errors.slug" hint="Kosongkan untuk dibuat otomatis dari judul. Bila slug berubah, URL lama otomatis dialihkan ke URL baru." v-slot="{ describedby, invalid }">
                    <input id="slug" v-model="form.slug" type="text" maxlength="220" class="form-input font-mono" :aria-invalid="invalid" :aria-describedby="describedby" />
                </FormField>

                <FormField id="excerpt" label="Ringkasan" :error="form.errors.excerpt" hint="Tampil di daftar artikel. Maksimal 500 karakter." v-slot="{ describedby, invalid }">
                    <textarea id="excerpt" v-model="form.excerpt" rows="3" maxlength="500" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                </FormField>

                <FormField id="body" label="Isi artikel" :error="form.errors.body" hint="Gunakan tombol di toolbar untuk format teks. HTML mentah tidak dirender." required v-slot="{ describedby, invalid }">
                    <MarkdownEditor id="body" v-model="form.body" label="Isi artikel" :describedby="describedby" :invalid="invalid" />
                </FormField>
            </div>

            <div class="space-y-6">
                <div class="space-y-5 rounded-xl border border-slate-200 bg-white p-5">
                    <fieldset>
                        <legend class="text-sm font-medium text-slate-800">Status</legend>
                        <div class="mt-2 space-y-2 text-sm">
                            <label class="flex items-center gap-2">
                                <input v-model="form.status" type="radio" value="draft" class="size-4 text-brand-600" />
                                Draft (tidak tampil di situs)
                            </label>
                            <label class="flex items-center gap-2">
                                <input v-model="form.status" type="radio" value="published" class="size-4 text-brand-600" />
                                Terbitkan
                            </label>
                        </div>
                        <p v-if="form.errors.status" class="mt-1.5 text-sm text-red-600">{{ form.errors.status }}</p>
                    </fieldset>

                    <FormField id="published_at" label="Waktu terbit" :error="form.errors.published_at" :hint="`Zona waktu ${displayTimezone}. Kosongkan untuk terbit sekarang; isi waktu mendatang untuk menjadwalkan.`" v-slot="{ describedby, invalid }">
                        <input id="published_at" v-model="form.published_at" type="datetime-local" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <FormField id="category_id" label="Kategori" :error="form.errors.category_id" v-slot="{ describedby, invalid }">
                        <select id="category_id" v-model="form.category_id" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby">
                            <option value="">Tanpa kategori</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                    </FormField>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <CoverImageField v-model="form.cover_image" :initial-url="article?.coverUrl ?? null" :error="form.errors.cover_image" />
                </div>

                <div class="space-y-5 rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-sm font-medium text-slate-800">SEO</p>
                    <FormField id="meta_title" label="Meta title" :error="form.errors.meta_title" :hint="`${form.meta_title.length}/70 · kosongkan untuk memakai judul`" v-slot="{ describedby, invalid }">
                        <input id="meta_title" v-model="form.meta_title" type="text" maxlength="70" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>
                    <FormField id="meta_description" label="Meta description" :error="form.errors.meta_description" :hint="`${form.meta_description.length}/160 · kosongkan untuk memakai ringkasan`" v-slot="{ describedby, invalid }">
                        <textarea id="meta_description" v-model="form.meta_description" rows="3" maxlength="160" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="btn-primary" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan…' : 'Simpan' }}
                    </button>
                    <Link href="/admin/articles" class="btn-secondary">Kembali</Link>
                    <button v-if="article" type="button" class="btn-danger ml-auto" @click="destroy">Hapus</button>
                </div>
                <p v-if="form.hasErrors" role="alert" class="text-sm text-red-600">Periksa kembali isian yang ditandai.</p>
            </div>
        </form>
    </AdminLayout>
</template>
