<script setup>
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    logs: { type: Object, required: true },
    filters: { type: Object, required: true },
    staff: { type: Array, required: true },
});

const search = reactive({ ...props.filters });

function applyFilters() {
    const query = Object.fromEntries(Object.entries(search).filter(([, value]) => value));
    router.get('/admin/audit-log', query, { preserveState: true, replace: true });
}

/** [kalimat, nada titik]; nada: created/updated/deleted/security. */
const actions = {
    'article.created': ['membuat artikel', 'created'],
    'article.updated': ['mengubah artikel', 'updated'],
    'article.deleted': ['menghapus artikel', 'deleted'],
    'article.mcp_created': ['membuat draf artikel lewat AI (MCP)', 'created'],
    'article.mcp_updated': ['mengubah draf artikel lewat AI (MCP)', 'updated'],
    'category.created': ['membuat kategori', 'created'],
    'category.updated': ['mengubah kategori', 'updated'],
    'category.deleted': ['menghapus kategori', 'deleted'],
    'product.created': ['membuat produk', 'created'],
    'product.updated': ['mengubah produk', 'updated'],
    'product.deleted': ['menghapus produk', 'deleted'],
    'order.refunded': ['mencatat refund pesanan', 'deleted'],
    'license.activation_released': ['melepas domain lisensi', 'deleted'],
    'release.created': ['mengunggah rilis produk', 'created'],
    'release.deleted': ['menghapus rilis produk', 'deleted'],
    'user.created': ['membuat akun staf', 'security'],
    'user.role_changed': ['mengubah role', 'security'],
    'user.password_changed': ['mengganti password', 'security'],
    'user.password_reset': ['mereset password lewat email', 'security'],
    'user.two_factor_enabled': ['mengaktifkan 2FA', 'security'],
    'user.two_factor_disabled': ['menonaktifkan 2FA', 'security'],
    'user.recovery_codes_regenerated': ['membuat ulang kode pemulihan 2FA', 'security'],
    'user.ai_token_created': ['membuat token AI (MCP)', 'security'],
    'user.ai_token_revoked': ['mencabut token AI (MCP)', 'security'],
};

/** Tindakan atas akun sendiri: subjek tidak perlu ditulis ulang. */
const selfActions = new Set([
    'user.password_changed',
    'user.password_reset',
    'user.two_factor_enabled',
    'user.two_factor_disabled',
    'user.recovery_codes_regenerated',
    'user.ai_token_created',
    'user.ai_token_revoked',
]);

const dots = {
    created: 'bg-emerald-500',
    updated: 'bg-sky-500',
    deleted: 'bg-rose-500',
    security: 'bg-amber-500',
};

const fields = {
    title: 'Judul',
    name: 'Nama',
    slug: 'Slug',
    category_id: 'Kategori (ID)',
    excerpt: 'Ringkasan',
    body: 'Isi',
    tagline: 'Tagline',
    description: 'Deskripsi',
    price: 'Harga',
    sale_price: 'Harga promo',
    sale_ends_at: 'Akhir promo',
    renewal_price: 'Harga perpanjangan',
    version: 'Versi',
    meta_title: 'Meta title',
    meta_description: 'Meta description',
    status: 'Status',
    refunded_at: 'Waktu refund',
    refund_reason: 'Alasan refund',
    license: 'Lisensi',
    domain: 'Domain',
    app_code: 'Kode aplikasi',
    license_edition: 'Edisi lisensi',
    published_at: 'Waktu terbit',
    role: 'Role',
};

function describe(log) {
    return actions[log.action]?.[0] ?? log.action;
}

function dot(log) {
    return dots[actions[log.action]?.[1]] ?? 'bg-slate-400';
}

function formatValue(field, value) {
    if (value === null || value === '') {
        return 'kosong';
    }

    if (field === 'price' && typeof value === 'number') {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
    }

    return String(value);
}

const hasFilters = () => Boolean(props.filters.type || props.filters.user);
</script>

<template>
    <AdminLayout title="Audit log" description="Riwayat perubahan konten dan keamanan akun staf. Hanya bisa dibaca, tidak bisa diubah atau dihapus.">
        <form class="flex flex-col gap-3 sm:flex-row" @submit.prevent="applyFilters">
            <label for="type" class="sr-only">Jenis</label>
            <select id="type" v-model="search.type" class="form-input sm:max-w-48" @change="applyFilters">
                <option value="">Semua jenis</option>
                <option value="article">Artikel</option>
                <option value="category">Kategori</option>
                <option value="product">Produk</option>
                <option value="order">Pesanan</option>
                <option value="user">Akun staf</option>
            </select>
            <label for="user" class="sr-only">Pelaku</label>
            <select id="user" v-model="search.user" class="form-input sm:max-w-56" @change="applyFilters">
                <option value="">Semua staf</option>
                <option v-for="member in staff" :key="member.id" :value="String(member.id)">{{ member.name }}</option>
            </select>
        </form>

        <ol v-if="logs.data.length" class="mt-6 divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
            <li v-for="log in logs.data" :key="log.id" class="flex gap-3 px-4 py-3.5">
                <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="dot(log)" aria-hidden="true" />
                <div class="min-w-0 flex-1">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between sm:gap-4">
                        <p class="text-sm text-slate-700">
                            <span class="font-semibold text-slate-900">{{ log.actor ?? 'Sistem' }}</span>
                            {{ describe(log) }}
                            <template v-if="log.subjectLabel && !selfActions.has(log.action)">
                                <Link v-if="log.subjectUrl" :href="log.subjectUrl" class="font-medium text-brand-700 hover:text-brand-900">{{ log.subjectLabel }}</Link>
                                <span v-else class="font-medium text-slate-900">{{ log.subjectLabel }}</span>
                            </template>
                        </p>
                        <p class="shrink-0 text-xs text-slate-500">
                            <time :datetime="log.createdAtIso">{{ log.createdAt }}</time>
                            <span v-if="log.ipAddress" class="font-mono"> · {{ log.ipAddress }}</span>
                        </p>
                    </div>

                    <details v-if="log.changes.length" class="mt-2">
                        <summary class="cursor-pointer text-xs font-medium text-slate-500 hover:text-slate-900">
                            {{ log.changes.length }} kolom berubah
                        </summary>
                        <dl class="mt-2 grid gap-2 rounded-lg bg-slate-50 p-3 text-xs sm:grid-cols-[10rem_1fr]">
                            <template v-for="change in log.changes" :key="change.field">
                                <dt class="font-medium text-slate-600">{{ fields[change.field] ?? change.field }}</dt>
                                <dd class="min-w-0 break-words text-slate-700">
                                    <del class="text-slate-500">{{ formatValue(change.field, change.from) }}</del>
                                    <span class="mx-1.5 text-slate-400" aria-label="menjadi">&rarr;</span>
                                    <ins class="font-medium text-slate-900 no-underline">{{ formatValue(change.field, change.to) }}</ins>
                                </dd>
                            </template>
                        </dl>
                    </details>
                </div>
            </li>
        </ol>

        <EmptyState
            v-else
            class="mt-6 bg-white"
            :title="hasFilters() ? 'Tidak ada aktivitas yang cocok' : 'Belum ada aktivitas'"
            :message="hasFilters() ? 'Coba ubah filter jenis atau staf.' : 'Setiap perubahan artikel, kategori, produk, dan keamanan akun staf akan muncul di sini.'"
        />

        <AdminPagination class="mt-6" :paginator="logs" />
    </AdminLayout>
</template>
