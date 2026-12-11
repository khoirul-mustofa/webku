<script setup>
import { nextTick, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormField from '@/Components/FormField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const useRecoveryCode = ref(false);
const codeInput = ref(null);
const recoveryInput = ref(null);

const form = useForm({ code: '', recovery_code: '' });

async function toggleMode() {
    useRecoveryCode.value = !useRecoveryCode.value;
    form.reset();
    form.clearErrors();
    await nextTick();
    (useRecoveryCode.value ? recoveryInput : codeInput).value?.focus();
}

function submit() {
    form.transform((data) => (useRecoveryCode.value ? { recovery_code: data.recovery_code } : { code: data.code }))
        .post('/two-factor-challenge', { onFinish: () => form.reset() });
}
</script>

<template>
    <AuthLayout title="Verifikasi dua faktor">
        <p class="mb-4 text-sm text-slate-600">
            <template v-if="useRecoveryCode">Masukkan salah satu kode pemulihan darurat Anda. Setiap kode hanya bisa dipakai sekali.</template>
            <template v-else>Masukkan 6 digit kode dari aplikasi autentikator Anda.</template>
        </p>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <FormField v-if="!useRecoveryCode" id="code" label="Kode autentikasi" :error="form.errors.code" required v-slot="{ describedby, invalid }">
                <input
                    id="code"
                    ref="codeInput"
                    v-model="form.code"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="6"
                    autocomplete="one-time-code"
                    required
                    autofocus
                    class="form-input tracking-widest"
                    :aria-invalid="invalid"
                    :aria-describedby="describedby"
                />
            </FormField>

            <FormField v-else id="recovery_code" label="Kode pemulihan" :error="form.errors.recovery_code" required v-slot="{ describedby, invalid }">
                <input
                    id="recovery_code"
                    ref="recoveryInput"
                    v-model="form.recovery_code"
                    type="text"
                    autocomplete="off"
                    autocapitalize="off"
                    spellcheck="false"
                    required
                    class="form-input font-mono"
                    :aria-invalid="invalid"
                    :aria-describedby="describedby"
                />
            </FormField>

            <button type="submit" class="btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Memverifikasi…' : 'Verifikasi' }}
            </button>

            <button type="button" class="w-full text-sm font-medium text-brand-700 hover:text-brand-900" @click="toggleMode">
                {{ useRecoveryCode ? 'Pakai kode dari aplikasi autentikator' : 'Pakai kode pemulihan' }}
            </button>
        </form>
    </AuthLayout>
</template>
