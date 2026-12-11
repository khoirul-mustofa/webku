<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import FormField from '@/Components/FormField.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    category: { type: Object, default: null },
    storeUrl: { type: String, required: true },
});

const form = useForm({
    name: props.category?.name ?? '',
    slug: props.category?.slug ?? '',
    description: props.category?.description ?? '',
});

function submit() {
    if (props.category) {
        form.put(props.category.updateUrl);
    } else {
        form.post(props.storeUrl);
    }
}

function destroy() {
    const note = props.category.articlesCount ? ` ${props.category.articlesCount} artikel di dalamnya akan menjadi tanpa kategori.` : '';
    if (window.confirm(`Hapus kategori "${props.category.name}"?${note}`)) {
        router.delete(props.category.destroyUrl);
    }
}
</script>

<template>
    <AdminLayout :title="category ? 'Ubah kategori' : 'Kategori baru'">
        <form class="max-w-xl space-y-5 rounded-xl border border-slate-200 bg-white p-5" novalidate @submit.prevent="submit">
            <FormField id="name" label="Nama" :error="form.errors.name" required v-slot="{ describedby, invalid }">
                <input id="name" v-model="form.name" type="text" maxlength="100" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <FormField id="slug" label="Slug (URL)" :error="form.errors.slug" hint="Kosongkan untuk dibuat otomatis dari nama." v-slot="{ describedby, invalid }">
                <input id="slug" v-model="form.slug" type="text" maxlength="120" class="form-input font-mono" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <FormField id="description" label="Deskripsi" :error="form.errors.description" hint="Tampil di halaman kategori dan dipakai sebagai meta description." v-slot="{ describedby, invalid }">
                <textarea id="description" v-model="form.description" rows="3" maxlength="300" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="btn-primary" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : 'Simpan' }}</button>
                <Link href="/admin/categories" class="btn-secondary">Kembali</Link>
                <button v-if="category" type="button" class="btn-danger ml-auto" @click="destroy">Hapus</button>
            </div>
        </form>
    </AdminLayout>
</template>
