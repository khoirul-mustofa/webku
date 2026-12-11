<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Alert from '@/Components/Alert.vue';
import FormField from '@/Components/FormField.vue';
import AccountLayout from '@/Layouts/AccountLayout.vue';

const props = defineProps({
    profile: { type: Object, required: true },
    status: { type: String, default: null },
});

const page = usePage();
const unverified = computed(() => page.props.auth.user && !page.props.auth.user.emailVerified);

const profileForm = useForm({ name: props.profile.name, email: props.profile.email });
const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });

function saveProfile() {
    profileForm.put('/user/profile-information', { preserveScroll: true });
}

function savePassword() {
    passwordForm.put('/user/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
        onError: () => passwordForm.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <AccountLayout title="Profil & password">
        <div class="max-w-xl space-y-8">
            <Alert v-if="unverified" tone="warning">
                Email Anda belum diverifikasi. Buka tautan yang kami kirim ke {{ profile.email }} untuk mengaktifkan akun.
            </Alert>

            <section aria-labelledby="profil-title" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 id="profil-title" class="text-lg font-semibold tracking-tight">Profil</h2>
                <form class="mt-4 space-y-4" novalidate @submit.prevent="saveProfile">
                    <Alert v-if="status === 'profile-information-updated'">Profil disimpan.</Alert>

                    <FormField id="name" label="Nama" :error="profileForm.errors.name" required v-slot="{ describedby, invalid }">
                        <input id="name" v-model="profileForm.name" type="text" autocomplete="name" maxlength="100" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <FormField id="email" label="Email" :error="profileForm.errors.email" hint="Mengganti email membutuhkan verifikasi ulang." required v-slot="{ describedby, invalid }">
                        <input id="email" v-model="profileForm.email" type="email" autocomplete="email" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <button type="submit" class="btn-primary" :disabled="profileForm.processing">{{ profileForm.processing ? 'Menyimpan…' : 'Simpan profil' }}</button>
                </form>
            </section>

            <section aria-labelledby="password-title" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 id="password-title" class="text-lg font-semibold tracking-tight">Ganti password</h2>
                <form class="mt-4 space-y-4" novalidate @submit.prevent="savePassword">
                    <Alert v-if="status === 'password-updated'">Password berhasil diganti.</Alert>

                    <FormField id="current_password" label="Password saat ini" :error="passwordForm.errors.current_password" required v-slot="{ describedby, invalid }">
                        <input id="current_password" v-model="passwordForm.current_password" type="password" autocomplete="current-password" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <FormField id="password" label="Password baru" :error="passwordForm.errors.password" hint="Minimal 10 karakter, berisi huruf dan angka." required v-slot="{ describedby, invalid }">
                        <input id="password" v-model="passwordForm.password" type="password" autocomplete="new-password" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>

                    <FormField id="password_confirmation" label="Ulangi password baru" required v-slot="{ describedby }">
                        <input id="password_confirmation" v-model="passwordForm.password_confirmation" type="password" autocomplete="new-password" required class="form-input" :aria-describedby="describedby" />
                    </FormField>

                    <button type="submit" class="btn-primary" :disabled="passwordForm.processing">{{ passwordForm.processing ? 'Menyimpan…' : 'Simpan password' }}</button>
                </form>
            </section>
        </div>
    </AccountLayout>
</template>
