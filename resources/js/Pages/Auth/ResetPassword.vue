<script setup>
import { useForm } from '@inertiajs/vue3';
import FormField from '@/Components/FormField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });

function submit() {
    form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <AuthLayout title="Atur ulang password">
        <form class="space-y-4" novalidate @submit.prevent="submit">
            <FormField id="email" label="Email" :error="form.errors.email" required v-slot="{ describedby, invalid }">
                <input id="email" v-model="form.email" type="email" autocomplete="username" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <FormField id="password" label="Password baru" :error="form.errors.password" hint="Minimal 10 karakter, berisi huruf dan angka." required v-slot="{ describedby, invalid }">
                <input id="password" v-model="form.password" type="password" autocomplete="new-password" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <FormField id="password_confirmation" label="Ulangi password baru" required v-slot="{ describedby }">
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" required class="form-input" :aria-describedby="describedby" />
            </FormField>

            <button type="submit" class="btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan…' : 'Simpan password' }}
            </button>
        </form>
    </AuthLayout>
</template>
