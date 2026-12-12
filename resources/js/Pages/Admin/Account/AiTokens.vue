<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    tokens: { type: Array, required: true },
    newToken: { type: String, default: null },
    endpoint: { type: String, required: true },
    lifetimes: { type: Array, required: true },
    maxTokens: { type: Number, required: true },
    storeUrl: { type: String, required: true },
});

const form = useForm({ name: '', days: props.lifetimes.at(-1) });
const copied = ref(null);
const tokenText = computed(() => props.newToken ?? 'TOKEN_ANDA');

const clients = computed(() => [
    {
        name: 'Claude Code',
        snippet: `claude mcp add --transport http rakitide ${props.endpoint} --header "Authorization: Bearer ${tokenText.value}"`,
    },
    {
        name: 'Gemini CLI (~/.gemini/settings.json)',
        snippet: JSON.stringify(
            { mcpServers: { rakitide: { httpUrl: props.endpoint, headers: { Authorization: `Bearer ${tokenText.value}` } } } },
            null,
            2,
        ),
    },
    {
        name: 'Claude Desktop (claude_desktop_config.json, butuh Node.js)',
        snippet: JSON.stringify(
            {
                mcpServers: {
                    rakitide: {
                        command: 'npx',
                        args: ['-y', 'mcp-remote', props.endpoint, '--header', `Authorization: Bearer ${tokenText.value}`],
                    },
                },
            },
            null,
            2,
        ),
    },
    {
        name: 'Cursor (.cursor/mcp.json)',
        snippet: JSON.stringify(
            { mcpServers: { rakitide: { url: props.endpoint, headers: { Authorization: `Bearer ${tokenText.value}` } } } },
            null,
            2,
        ),
    },
]);

function submit() {
    form.post(props.storeUrl, { preserveScroll: true, onSuccess: () => form.reset('name') });
}

function revoke(token) {
    if (window.confirm(`Cabut token "${token.name}"? AI yang memakainya tidak bisa terhubung lagi.`)) {
        router.delete(token.destroyUrl, { preserveScroll: true });
    }
}

async function copy(text, key) {
    await navigator.clipboard.writeText(text);
    copied.value = key;
    setTimeout(() => (copied.value = null), 2000);
}
</script>

<template>
    <AdminLayout title="Token AI (MCP)">
        <div class="max-w-3xl space-y-6">
            <p class="text-sm text-slate-600">
                Token ini menghubungkan AI (Claude, Gemini, Cursor, dan klien MCP lain) ke RakitIde. AI hanya bisa membuat dan mengubah
                <strong>draf artikel</strong> atas nama Anda; penerbitan tetap lewat menu Artikel setelah Anda review. AI menerima standar konten
                secara otomatis saat terhubung.
            </p>

            <section v-if="newToken" class="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50 p-5" aria-labelledby="judul-token-baru">
                <h2 id="judul-token-baru" class="font-semibold text-emerald-900">Token baru</h2>
                <p class="text-sm text-emerald-900">Salin dan simpan sekarang. Token tidak akan ditampilkan lagi.</p>
                <div class="flex flex-wrap items-center gap-3">
                    <code class="min-w-0 flex-1 break-all rounded-lg border border-emerald-200 bg-white px-3 py-2 font-mono text-sm">{{ newToken }}</code>
                    <button type="button" class="btn-secondary" @click="copy(newToken, 'token')">{{ copied === 'token' ? 'Tersalin' : 'Salin token' }}</button>
                </div>
            </section>

            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="judul-buat-token">
                <h2 id="judul-buat-token" class="text-lg font-semibold">Buat token</h2>
                <form class="grid gap-4 sm:grid-cols-[1fr_auto_auto] sm:items-end" novalidate @submit.prevent="submit">
                    <FormField id="name" label="Nama token" :error="form.errors.name" hint="Mis. Claude Desktop laptop kantor." required v-slot="{ describedby, invalid }">
                        <input id="name" v-model="form.name" type="text" maxlength="50" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>
                    <FormField id="days" label="Berlaku" :error="form.errors.days" v-slot="{ describedby }">
                        <select id="days" v-model="form.days" class="form-input" :aria-describedby="describedby">
                            <option v-for="days in lifetimes" :key="days" :value="days">{{ days }} hari</option>
                        </select>
                    </FormField>
                    <button type="submit" class="btn-primary" :disabled="form.processing">{{ form.processing ? 'Membuat…' : 'Buat token' }}</button>
                </form>
                <p class="text-xs text-slate-500">Maksimal {{ maxTokens }} token aktif. Buat satu token per aplikasi agar mudah dicabut.</p>
            </section>

            <section class="space-y-3" aria-labelledby="judul-token-aktif">
                <h2 id="judul-token-aktif" class="text-lg font-semibold">Token aktif</h2>
                <div v-if="tokens.length" class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-medium">Nama</th>
                                <th scope="col" class="px-4 py-3 font-medium">Terakhir dipakai</th>
                                <th scope="col" class="px-4 py-3 font-medium">Berlaku sampai</th>
                                <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="token in tokens" :key="token.id">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ token.name }}</p>
                                    <p class="text-xs text-slate-500">Dibuat {{ token.createdAt }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ token.lastUsedAt ?? 'Belum pernah' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ token.expiresAt ?? '-' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <button type="button" class="font-medium text-red-700 hover:text-red-900" @click="revoke(token)">Cabut</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState v-else class="bg-white" title="Belum ada token" message="Buat token untuk menghubungkan AI ke RakitIde." />
            </section>

            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="judul-cara-hubung">
                <div>
                    <h2 id="judul-cara-hubung" class="text-lg font-semibold">Cara menghubungkan</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Alamat server: <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs">{{ endpoint }}</code>.
                        <template v-if="!newToken">Ganti <code class="font-mono text-xs">TOKEN_ANDA</code> dengan token yang Anda simpan.</template>
                    </p>
                </div>
                <div v-for="client in clients" :key="client.name" class="space-y-2">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-sm font-medium text-slate-900">{{ client.name }}</h3>
                        <button type="button" class="text-sm font-medium text-brand-700 hover:text-brand-900" @click="copy(client.snippet, client.name)">
                            {{ copied === client.name ? 'Tersalin' : 'Salin' }}
                        </button>
                    </div>
                    <pre class="overflow-x-auto rounded-lg bg-slate-900 p-3 font-mono text-xs text-slate-100">{{ client.snippet }}</pre>
                </div>
                <Alert tone="warning">
                    Connector di claude.ai web dan ChatGPT belum didukung karena butuh login OAuth (tahap berikutnya ADR 0008). Contoh perintah setelah
                    terhubung: "Tulis draf artikel RakitIde tentang cara backup database Web School."
                </Alert>
            </section>
        </div>
    </AdminLayout>
</template>
