<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthShell from '@/components/AuthShell.vue';

defineProps<{ status?: string; canResetPassword?: boolean; canRegister?: boolean }>();

const form = useForm({ email: '', password: '', remember: false });

function submit() {
    form.post('/login', { onFinish: () => form.reset('password') });
}
</script>

<template>
    <Head title="Masuk" />

    <AuthShell title="Selamat datang kembali" subtitle="Masuk untuk lihat siapa yang lari hari ini.">
        <p v-if="status" class="mb-3 text-sm text-emerald-400">{{ status }}</p>

        <form class="space-y-3" @submit.prevent="submit">
            <div>
                <input v-model="form.email" type="email" placeholder="Email" autocomplete="email" class="jm-auth-input" />
                <p v-if="form.errors.email" class="mt-1 text-xs text-red-400">{{ form.errors.email }}</p>
            </div>
            <div>
                <input
                    v-model="form.password"
                    type="password"
                    placeholder="Kata sandi"
                    autocomplete="current-password"
                    class="jm-auth-input"
                />
                <p v-if="form.errors.password" class="mt-1 text-xs text-red-400">{{ form.errors.password }}</p>
            </div>

            <div class="flex items-center justify-between text-xs text-white/60">
                <label class="flex items-center gap-2">
                    <input v-model="form.remember" type="checkbox" class="accent-orange-500" />
                    Ingat saya
                </label>
                <Link v-if="canResetPassword" href="/forgot-password" class="hover:text-white">Lupa sandi?</Link>
            </div>

            <button type="submit" :disabled="form.processing" class="jm-auth-btn">Masuk 🏃</button>
        </form>

        <template #footer>
            Belum punya akun?
            <Link href="/register" class="font-semibold text-orange-400">Daftar</Link>
        </template>
    </AuthShell>
</template>