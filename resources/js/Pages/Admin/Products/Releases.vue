<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    product: { type: Object, required: true },
    releases: { type: Array, required: true },
    today: { type: String, required: true },
    maxUploadMb: { type: Number, required: true },
    placeholder: { type: String, required: true },
});

const form = useForm({ version: '', released_at: props.today, notes: '', file: null });

function submit() {
    form.post(props.product.storeUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function destroy(release) {
    if (confirm(`Hapus rilis ${release.version}? Pembeli tidak bisa mengunduhnya lagi. File asli ikut terhapus dari server.`)) {
        router.delete(release.destroyUrl, { preserveScroll: true });
    }
}
</script>

<template>
    <AdminLayout :title="`Rilis ${product.name}`">
        <template #actions>
            <Link :href="product.editUrl" class="btn-secondary">Kembali ke produk</Link>
        </template>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                <div v-if="releases.length" class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-medium">Versi</th>
                                <th scope="col" class="px-4 py-3 font-medium">File</th>
                                <th scope="col" class="px-4 py-3 font-medium">Watermark</th>
                                <th scope="col" class="px-4 py-3 font-medium">Unduhan</th>
                                <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="release in releases" :key="release.id" class="align-top">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="block font-semibold text-slate-900">{{ release.version }}</span>
                                    <span class="block text-xs text-slate-500">{{ release.releasedAt }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="block break-all text-slate-700" :title="`SHA-256 ${release.checksum}`">{{ release.fileName }}</span>
                                    <span class="block text-xs text-slate-500">{{ release.fileSize }} · SHA-256 {{ release.checksum.slice(0, 12) }}…</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span v-if="release.watermarkCount" class="text-emerald-700">{{ release.watermarkCount }} file</span>
                                    <span v-else class="text-amber-700">Tidak ada</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums text-slate-600">{{ release.downloadsCount }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <button type="button" class="font-medium text-red-700 hover:text-red-900" @click="destroy(release)">Hapus</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState v-else class="bg-white" title="Belum ada rilis" message="Unggah file ZIP aplikasi agar pemegang lisensi bisa mengunduhnya dari halaman akun." />

                <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
                    <p class="font-medium text-slate-800">Cara kerja unduhan</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li>Pemegang lisensi aktif bisa mengunduh rilis yang tanggal rilisnya masih dalam masa update lisensinya.</li>
                        <li>Tulis <code class="rounded bg-slate-100 px-1 font-mono text-xs">{{ placeholder }}</code> di beberapa file aplikasi. Saat diunduh, penanda itu diganti sidik jari lisensi pembeli agar salinan yang bocor bisa dilacak.</li>
                        <li>File di atas {{ maxUploadMb }} MB: unggah ke server dengan scp lalu jalankan <code class="rounded bg-slate-100 px-1 font-mono text-xs">php artisan releases:add</code>.</li>
                        <li v-if="!product.appCode" class="text-amber-700">Produk ini belum punya kode aplikasi, jadi tidak memakai server lisensi.</li>
                    </ul>
                </div>
            </div>

            <form class="space-y-5 self-start rounded-xl border border-slate-200 bg-white p-5" novalidate @submit.prevent="submit">
                <p class="text-sm font-medium text-slate-800">Unggah rilis baru</p>

                <FormField id="version" label="Versi" required :error="form.errors.version" hint="Mis. 3.0.0" v-slot="{ describedby, invalid }">
                    <input id="version" v-model="form.version" type="text" maxlength="30" class="form-input font-mono" :aria-invalid="invalid" :aria-describedby="describedby" />
                </FormField>

                <FormField id="released_at" label="Tanggal rilis" required :error="form.errors.released_at" v-slot="{ describedby, invalid }">
                    <input id="released_at" v-model="form.released_at" type="date" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                </FormField>

                <FormField id="notes" label="Catatan rilis" :error="form.errors.notes" hint="Markdown, tampil di halaman akun pembeli." v-slot="{ describedby, invalid }">
                    <textarea id="notes" v-model="form.notes" rows="5" class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                </FormField>

                <FormField id="file" label="File ZIP" required :error="form.errors.file" :hint="`Maksimal ${maxUploadMb} MB.`" v-slot="{ describedby, invalid }">
                    <input id="file" type="file" accept=".zip,application/zip" class="block w-full text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200" :aria-invalid="invalid" :aria-describedby="describedby" @input="form.file = $event.target.files[0] ?? null" />
                </FormField>

                <progress v-if="form.progress" :value="form.progress.percentage" max="100" class="w-full">{{ form.progress.percentage }}%</progress>

                <button type="submit" class="btn-primary w-full" :disabled="form.processing">{{ form.processing ? 'Mengunggah…' : 'Unggah rilis' }}</button>
            </form>
        </div>
    </AdminLayout>
</template>
