<script setup>
import { useForm } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import FormField from '@/Components/FormField.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const form = useForm({ current_password: '', password: '', password_confirmation: '' });

function submit() {
    form.put('/user/password', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <AdminLayout title="Ganti password">
        <form class="max-w-md space-y-5 rounded-xl border border-slate-200 bg-white p-5" novalidate @submit.prevent="submit">
            <Alert v-if="form.recentlySuccessful">Password berhasil diganti.</Alert>

            <FormField id="current_password" label="Password saat ini" :error="form.errors.current_password" required v-slot="{ describedby, invalid }">
                <input id="current_password" v-model="form.current_password" type="password" autocomplete="current-password" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <FormField id="password" label="Password baru" :error="form.errors.password" hint="Minimal 10 karakter, berisi huruf dan angka." required v-slot="{ describedby, invalid }">
                <input id="password" v-model="form.password" type="password" autocomplete="new-password" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <FormField id="password_confirmation" label="Ulangi password baru" required v-slot="{ describedby }">
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" required class="form-input" :aria-describedby="describedby" />
            </FormField>

            <button type="submit" class="btn-primary" :disabled="form.processing">{{ form.processing ? 'Menyimpan…' : 'Simpan password' }}</button>
        </form>
    </AdminLayout>
</template>
