<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthShell from '@/components/AuthShell.vue';

const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });

function submit() {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Daftar" />

    <AuthShell title="Gabung komunitas lari" subtitle="Satu akun, ribuan langkah bareng.">
        <form class="space-y-3" @submit.prevent="submit">
            <div>
                <input v-model="form.name" placeholder="Nama" autocomplete="name" class="jm-auth-input" />
                <p v-if="form.errors.name" class="mt-1 text-xs text-red-400">{{ form.errors.name }}</p>
            </div>
            <div>
                <input v-model="form.email" type="email" placeholder="Email" autocomplete="email" class="jm-auth-input" />
                <p v-if="form.errors.email" class="mt-1 text-xs text-red-400">{{ form.errors.email }}</p>
            </div>
            <div>
                <input
                    v-model="form.password"
                    type="password"
                    placeholder="Kata sandi"
                    autocomplete="new-password"
                    class="jm-auth-input"
                />
                <p v-if="form.errors.password" class="mt-1 text-xs text-red-400">{{ form.errors.password }}</p>
            </div>
            <input
                v-model="form.password_confirmation"
                type="password"
                placeholder="Ulangi kata sandi"
                autocomplete="new-password"
                class="jm-auth-input"
            />

            <button type="submit" :disabled="form.processing" class="jm-auth-btn">Buat akun 🚀</button>
        </form>

        <template #footer>
            Sudah punya akun?
            <Link href="/login" class="font-semibold text-orange-400">Masuk</Link>
        </template>
    </AuthShell>
</template>