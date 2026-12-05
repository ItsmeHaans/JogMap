<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

type Row = {
    id: number; name: string; xp: number; level: number;
    joined: number; hosted: number; rank: number;
};

defineProps<{ top: Row[]; me: Row | null; meId: number }>();

const medal = (rank: number) => (rank === 1 ? '🥇' : rank === 2 ? '🥈' : rank === 3 ? '🥉' : `#${rank}`);
</script>

<template>
    <Head title="Peringkat" />

    <div class="fixed inset-0 z-50 overflow-y-auto bg-gradient-to-b from-slate-900 via-slate-900 to-indigo-950 text-white">
        <div class="mx-auto max-w-2xl p-4 pb-16">
            <div class="flex items-center justify-between">
                <a href="/map" class="rounded-full border border-white/15 bg-white/10 px-4 py-1.5 text-sm font-medium">← Peta</a>
                <a href="/me" class="text-sm text-white/60 hover:text-white">🏃 Profil</a>
            </div>

            <h1 class="mt-4 text-2xl font-extrabold">🏆 Peringkat Pelari</h1>
            <p class="text-sm text-white/60">XP: +10 tiap event yang diikuti, +25 tiap event yang dibuat.</p>

            <div class="mt-4 space-y-2">
                <p v-if="!top.length" class="text-sm text-white/60">
                    Belum ada yang punya XP. <a href="/map" class="text-orange-400 underline">Ikut event pertama</a>!
                </p>

                <div
                    v-for="r in top"
                    :key="r.id"
                    class="flex items-center gap-3 rounded-2xl border p-3"
                    :class="
                        r.id === meId
                            ? 'border-orange-400/70 bg-orange-500/10'
                            : r.rank <= 3
                              ? 'border-amber-400/30 bg-amber-400/5'
                              : 'border-white/10 bg-white/5'
                    "
                >
                    <div class="w-10 text-center text-xl font-bold">{{ medal(r.rank) }}</div>
                    <div
                        class="grid h-10 w-10 place-items-center rounded-full bg-gradient-to-br from-amber-300 to-orange-600 font-extrabold"
                    >
                        {{ r.name.charAt(0).toUpperCase() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="truncate font-semibold">
                            {{ r.name }}
                            <span v-if="r.id === meId" class="ml-1 text-xs text-orange-300">(kamu)</span>
                        </div>
                        <div class="text-xs text-white/60">
                            Level {{ r.level }} · {{ r.joined }} diikuti · {{ r.hosted }} dibuat
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-lg font-bold">{{ r.xp }}</div>
                        <div class="text-xs text-white/50">XP</div>
                    </div>
                </div>
            </div>

            <div
                v-if="me && !top.some((t) => t.id === meId)"
                class="mt-4 rounded-2xl border border-orange-400/50 bg-orange-500/10 p-3 text-sm"
            >
                Kamu di peringkat <b>#{{ me.rank }}</b> dengan {{ me.xp }} XP.
                <a href="/map" class="text-orange-300 underline">Cari event di peta</a> untuk naik.
            </div>
        </div>
    </div>
</template>