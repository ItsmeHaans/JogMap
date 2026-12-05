<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';

type Upcoming = {
    id: number; title: string; spot: string; starts_at: string;
    count: number; max: number; host: boolean;
};
type Badge = { key: string; name: string; desc: string; icon: string; unlocked: boolean };

defineProps<{
    userName: string;
    level: number;
    xp: number;
    xpInLevel: number;
    joinedCount: number;
    hostedCount: number;
    upcoming: Upcoming[];
    badges: Badge[];
}>();

function leave(id: number) {
    router.delete(`/events/${id}/join`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Profil Pelari" />

    <div class="fixed inset-0 z-50 overflow-y-auto bg-gradient-to-b from-slate-900 via-slate-900 to-indigo-950 text-white">
        <div class="mx-auto max-w-2xl p-4 pb-16">
            <div class="flex items-center justify-between">
                <a href="/map" class="rounded-full border border-white/15 bg-white/10 px-4 py-1.5 text-sm font-medium">← Peta</a>
                <a href="/leaderboard" class="text-sm text-white/60 hover:text-white">🏆 Peringkat</a>
            </div>

            <!-- kartu pemain -->
            <div class="mt-4 rounded-3xl border border-white/10 bg-white/5 p-5">
                <div class="flex items-center gap-4">
                    <div class="grid h-16 w-16 place-items-center rounded-full bg-gradient-to-br from-amber-300 to-orange-600 text-2xl font-extrabold">
                        {{ userName.charAt(0).toUpperCase() }}
                    </div>
                    <div class="flex-1">
                        <div class="text-lg font-bold">{{ userName }}</div>
                        <div class="text-sm text-white/60">Level {{ level }} · {{ xp }} XP</div>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-white/10">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-amber-300 to-orange-500 transition-all duration-700"
                                :style="{ width: xpInLevel + '%' }"
                            />
                        </div>
                        <div class="mt-1 text-xs text-white/50">{{ 100 - xpInLevel }} XP lagi ke level {{ level + 1 }}</div>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 text-center">
                    <div class="rounded-2xl bg-white/5 p-3">
                        <div class="text-2xl font-bold">{{ joinedCount }}</div>
                        <div class="text-xs text-white/60">Event diikuti</div>
                    </div>
                    <div class="rounded-2xl bg-white/5 p-3">
                        <div class="text-2xl font-bold">{{ hostedCount }}</div>
                        <div class="text-xs text-white/60">Event dibuat</div>
                    </div>
                </div>
            </div>

            <!-- badge -->
            <h2 class="mt-6 text-sm font-semibold uppercase tracking-wide text-white/60">Badge</h2>
            <div class="mt-2 grid grid-cols-2 gap-3">
                <div
                    v-for="b in badges"
                    :key="b.key"
                    class="rounded-2xl border p-3 transition"
                    :class="b.unlocked ? 'border-amber-400/40 bg-amber-400/10' : 'border-white/10 bg-white/5 opacity-50'"
                >
                    <div class="text-2xl" :class="{ grayscale: !b.unlocked }">{{ b.icon }}</div>
                    <div class="mt-1 text-sm font-semibold">{{ b.name }}</div>
                    <div class="text-xs text-white/60">{{ b.desc }}</div>
                </div>
            </div>

            <!-- event mendatang -->
            <h2 class="mt-6 text-sm font-semibold uppercase tracking-wide text-white/60">Event mendatang</h2>
            <div class="mt-2 space-y-3">
                <p v-if="!upcoming.length" class="text-sm text-white/60">
                    Belum ada. <a href="/map" class="text-orange-400 underline">Cari event di peta</a>.
                </p>
                <div v-for="e in upcoming" :key="e.id" class="rounded-2xl border border-white/10 bg-white/5 p-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold">{{ e.title }}</div>
                            <div class="text-sm text-white/60">{{ e.spot }} · {{ e.starts_at }}</div>
                            <div class="text-xs text-white/50">{{ e.count }}/{{ e.max }} peserta</div>
                        </div>
                        <span v-if="e.host" class="rounded-full bg-orange-500/20 px-2 py-0.5 text-xs text-orange-300">Host</span>
                    </div>
                    <button
                        class="mt-2 rounded-xl border border-white/25 px-3 py-1 text-sm"
                        @click="leave(e.id)"
                    >
                        Keluar
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>