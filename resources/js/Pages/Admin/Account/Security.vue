<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import FormField from '@/Components/FormField.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    twoFactor: { type: Object, required: true },
    setup: { type: Object, default: null },
    recoveryCodes: { type: Array, default: null },
    status: { type: String, default: null },
});

const statusMessages = {
    'two-factor-authentication-confirmed': '2FA aktif. Simpan kode pemulihan di bawah ini di tempat aman.',
    'two-factor-authentication-disabled': '2FA dinonaktifkan.',
    'recovery-codes-generated': 'Kode pemulihan baru dibuat. Kode lama tidak berlaku lagi.',
};
const statusMessage = computed(() => statusMessages[props.status] ?? null);
const mustSetUp = computed(() => props.twoFactor.required && !props.twoFactor.enabled);

const confirmForm = useForm({ code: '' });
const actionForm = useForm({});

function enable() {
    actionForm.post('/user/two-factor-authentication', { preserveScroll: true });
}

function confirm() {
    confirmForm.post('/user/confirmed-two-factor-authentication', {
        errorBag: 'confirmTwoFactorAuthentication',
        preserveScroll: true,
        onFinish: () => confirmForm.reset(),
    });
}

function cancelSetup() {
    actionForm.delete('/user/two-factor-authentication', { preserveScroll: true });
}

function regenerateRecoveryCodes() {
    if (!window.confirm('Buat kode pemulihan baru? Kode lama akan langsung tidak berlaku.')) {
        return;
    }
    actionForm.post('/user/two-factor-recovery-codes', { preserveScroll: true });
}

function disable() {
    if (!window.confirm('Nonaktifkan 2FA? Akun hanya akan dilindungi password.')) {
        return;
    }
    actionForm.delete('/user/two-factor-authentication', { preserveScroll: true });
}
</script>

<template>
    <AdminLayout title="Keamanan akun">
        <div class="max-w-2xl space-y-6">
            <Alert v-if="mustSetUp" tone="warning">Akun admin wajib mengaktifkan autentikasi dua faktor (2FA) sebelum bisa memakai panel admin.</Alert>
            <Alert v-if="statusMessage">{{ statusMessage }}</Alert>

            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="judul-2fa">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="judul-2fa" class="text-lg font-semibold">Autentikasi dua faktor (2FA)</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Setelah login dengan password, Anda juga harus memasukkan kode dari aplikasi autentikator
                            (misalnya Google Authenticator, Microsoft Authenticator, atau 1Password).
                        </p>
                    </div>
                    <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="twoFactor.enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700'"
                    >
                        {{ twoFactor.enabled ? 'Aktif' : twoFactor.pending ? 'Menunggu konfirmasi' : 'Nonaktif' }}
                    </span>
                </div>

                <p v-if="twoFactor.required && twoFactor.enabled" class="text-sm text-slate-600">2FA wajib untuk akun admin, sehingga tidak bisa dinonaktifkan.</p>

                <!-- Belum aktif -->
                <div v-if="!twoFactor.enabled && !twoFactor.pending">
                    <button type="button" class="btn-primary" :disabled="actionForm.processing" @click="enable">
                        {{ actionForm.processing ? 'Menyiapkan…' : 'Aktifkan 2FA' }}
                    </button>
                </div>

                <!-- Langkah konfirmasi: pindai QR lalu masukkan kode -->
                <div v-else-if="twoFactor.pending && setup" class="space-y-4">
                    <ol class="list-decimal space-y-1 pl-5 text-sm text-slate-700">
                        <li>Pindai kode QR ini dengan aplikasi autentikator, atau masukkan kunci setup secara manual.</li>
                        <li>Masukkan 6 digit kode yang muncul di aplikasi untuk menyelesaikan aktivasi.</li>
                    </ol>

                    <div class="flex flex-wrap items-center gap-6">
                        <img
                            :src="`data:image/svg+xml;base64,${setup.qrCodeSvg}`"
                            alt="Kode QR untuk aplikasi autentikator"
                            width="192"
                            height="192"
                            class="size-48 rounded-lg border border-slate-200 bg-white p-2"
                        />
                        <div class="min-w-0 text-sm">
                            <p class="font-medium text-slate-900">Kunci setup</p>
                            <code class="mt-1 block break-all rounded bg-slate-100 px-2 py-1 font-mono text-slate-800">{{ setup.secretKey }}</code>
                        </div>
                    </div>

                    <form class="max-w-xs space-y-4" novalidate @submit.prevent="confirm">
                        <FormField id="code" label="Kode dari aplikasi" :error="confirmForm.errors.code" required v-slot="{ describedby, invalid }">
                            <input
                                id="code"
                                v-model="confirmForm.code"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="6"
                                autocomplete="one-time-code"
                                required
                                class="form-input tracking-widest"
                                :aria-invalid="invalid"
                                :aria-describedby="describedby"
                            />
                        </FormField>
                        <div class="flex flex-wrap gap-3">
                            <button type="submit" class="btn-primary" :disabled="confirmForm.processing">
                                {{ confirmForm.processing ? 'Memeriksa…' : 'Konfirmasi & aktifkan' }}
                            </button>
                            <button type="button" class="btn-secondary" :disabled="actionForm.processing" @click="cancelSetup">Batal</button>
                        </div>
                    </form>
                </div>

                <!-- Sudah aktif -->
                <div v-else class="space-y-4">
                    <p v-if="twoFactor.confirmedAt" class="text-sm text-slate-600">Aktif sejak {{ twoFactor.confirmedAt }}.</p>

                    <div v-if="recoveryCodes" class="space-y-2">
                        <p class="text-sm font-medium text-slate-900">Kode pemulihan</p>
                        <p class="text-sm text-slate-600">
                            Simpan di pengelola password. Kode ini dipakai bila Anda kehilangan akses ke aplikasi autentikator,
                            dan hanya ditampilkan sekarang.
                        </p>
                        <ul class="grid gap-1 rounded-lg bg-slate-100 p-4 font-mono text-sm text-slate-800 sm:grid-cols-2">
                            <li v-for="code in recoveryCodes" :key="code">{{ code }}</li>
                        </ul>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button type="button" class="btn-secondary" :disabled="actionForm.processing" @click="regenerateRecoveryCodes">
                            Buat ulang kode pemulihan
                        </button>
                        <button v-if="!twoFactor.required" type="button" class="btn-danger" :disabled="actionForm.processing" @click="disable">
                            Nonaktifkan 2FA
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
