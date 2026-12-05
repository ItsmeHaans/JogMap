<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthShell from '@/components/AuthShell.vue';

const page = usePage<{ auth?: { user?: unknown } }>();
const loggedIn = computed(() => !!page.props.auth?.user);
</script>

<template>
    <Head title="JogMap" />

    <AuthShell title="Siap lari?" subtitle="Temukan event jogging di peta, gabung, dan lihat pelari lain berkumpul secara langsung.">
        <div class="space-y-2">
            <template v-if="loggedIn">
                <a href="/map" class="jm-auth-btn">🗺 Buka peta</a>
                <a href="/events" class="jm-auth-btn ghost">📋 Lihat daftar event</a>
            </template>
            <template v-else>
                <a href="/login" class="jm-auth-btn">Masuk</a>
                <a href="/register" class="jm-auth-btn ghost">Daftar</a>
            </template>
        </div>
    </AuthShell>
</template>