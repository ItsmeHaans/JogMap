<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

type Ev = {
    id: number; title: string; spot_id: number; spot: string;
    date: string; time: string;
    distance_km: string | null; pace: string | null; route_desc: string | null;
    host: string; is_host: boolean; count: number; max: number; joined: boolean;
};
type Me = { name: string; level: number; xp: number; xpInLevel: number; rank: number; total: number };
type Busy = { id: number; name: string; people: number; events: number };
type Runner = { id: number; name: string; xp: number; level: number };

const props = defineProps<{
    events: Ev[];
    me: Me;
    busy: Busy[];
    top: Runner[];
    nextMine: Ev | null;
}>();

const q = ref('');
const filter = ref<'all' | 'joined' | 'mine'>('all');
const error = ref('');
let timer = 0;

const filters = [
    { key: 'all', label: 'Semua' },
    { key: 'joined', label: 'Diikuti' },
    { key: 'mine', label: 'Buatan saya' },
] as const;

const todayCount = computed(() => props.events.filter((e) => e.date === 'Hari ini').length);
const peopleCount = computed(() => props.events.reduce((a, e) => a + e.count, 0));

const shown = computed(() => {
    const s = q.value.trim().toLowerCase();
    return props.events.filter((e) => {
        if (filter.value === 'joined' && !e.joined) return false;
        if (filter.value === 'mine' && !e.is_host) return false;
        return !s || e.title.toLowerCase().includes(s) || e.spot.toLowerCase().includes(s);
    });
});

const groups = computed(() => {
    const out: { date: string; items: Ev[] }[] = [];
    for (const e of shown.value) {
        let g = out.find((x) => x.date === e.date);
        if (!g) {
            g = { date: e.date, items: [] };
            out.push(g);
        }
        g.items.push(e);
    }
    return out;
});

const medal = (i: number) => ['🥇', '🥈', '🥉'][i] ?? `#${i + 1}`;
const onError = (errs: Record<string, string>) => (error.value = Object.values(errs)[0] ?? '');

function join(id: number) {
    error.value = '';
    router.post(`/events/${id}/join`, {}, { preserveScroll: true, onError });
}
function leave(id: number) {
    error.value = '';
    router.delete(`/events/${id}/join`, { preserveScroll: true, onError });
}
function cancel(e: Ev) {
    if (!window.confirm(`Batalkan "${e.title}"?`)) return;
    error.value = '';
    router.delete(`/events/${e.id}`, { preserveScroll: true, onError });
}

onMounted(() => {
    timer = window.setInterval(() => {
        if (!document.hidden) router.reload({ only: ['events', 'me', 'busy', 'top', 'nextMine'] });
    }, 8000);
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <Head title="Daftar Event" />

    <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950 text-white">
        <!-- cahaya latar -->
        <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-orange-500/20 blur-3xl" />
        <div class="pointer-events-none absolute -left-32 top-1/3 h-96 w-96 rounded-full bg-indigo-500/20 blur-3xl" />

        <div class="relative mx-auto max-w-6xl px-4 pb-16 pt-4">
            <!-- nav -->
            <div class="flex items-center justify-between">
                <a href="/map" class="rounded-full border border-white/15 bg-white/5 px-4 py-1.5 text-sm hover:bg-white/10">
                    🗺 Peta
                </a>
                <div class="flex gap-4 text-sm text-white/60">
                    <a href="/me" class="hover:text-white">🏃 Profil</a>
                    <a href="/leaderboard" class="hover:text-white">🏆 Peringkat</a>
                </div>
            </div>

            <!-- judul + statistik -->
            <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-extrabold tracking-tight">Event lari</h1>
                    <p class="text-sm text-white/50">Temukan teman lari di Alam Sutera.</p>
                </div>
                <div class="flex gap-2">
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-2 text-center">
                        <div class="text-xl font-bold">{{ events.length }}</div>
                        <div class="text-[11px] text-white/50">event</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-2 text-center">
                        <div class="text-xl font-bold text-orange-300">{{ todayCount }}</div>
                        <div class="text-[11px] text-white/50">hari ini</div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-2 text-center">
                        <div class="text-xl font-bold">{{ peopleCount }}</div>
                        <div class="text-[11px] text-white/50">peserta</div>
                    </div>
                </div>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
                <!-- kolom utama -->
                <main>
                    <div class="flex flex-wrap items-center gap-3">
                        <input
                            v-model="q"
                            placeholder="Cari event atau lokasi…"
                            class="min-w-[220px] flex-1 rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder-white/40 outline-none focus:border-orange-400"
                        />
                        <div class="flex gap-2">
                            <button
                                v-for="f in filters"
                                :key="f.key"
                                class="rounded-full px-3 py-1.5 text-xs font-medium transition"
                                :class="filter === f.key ? 'bg-orange-500 text-white' : 'border border-white/15 text-white/60 hover:text-white'"
                                @click="filter = f.key"
                            >
                                {{ f.label }}
                            </button>
                        </div>
                    </div>

                    <p v-if="error" class="mt-3 text-xs text-red-400">{{ error }}</p>

                    <div
                        v-if="!groups.length"
                        class="mt-8 rounded-3xl border border-dashed border-white/15 bg-white/5 p-10 text-center"
                    >
                        <div class="text-5xl">🏃</div>
                        <p class="mt-3 font-semibold">Belum ada event yang cocok</p>
                        <p class="text-sm text-white/50">Jadilah yang pertama bikin event hari ini.</p>
                        <a href="/map" class="mt-4 inline-block rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold">
                            Buat di peta
                        </a>
                    </div>

                    <section v-for="g in groups" :key="g.date" class="mt-6">
                        <div class="mb-2 flex items-center gap-3">
                            <span class="text-xs font-semibold uppercase tracking-wide text-white/50">{{ g.date }}</span>
                            <span class="h-px flex-1 bg-white/10" />
                        </div>

                        <div class="grid gap-3 md:grid-cols-2">
                            <article
                                v-for="e in g.items"
                                :key="e.id"
                                class="flex flex-col rounded-2xl border bg-white/5 p-4 transition hover:-translate-y-0.5 hover:bg-white/[0.07]"
                                :class="e.joined ? 'border-emerald-400/40' : 'border-white/10'"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="rounded-lg bg-orange-500/15 px-2 py-1 text-sm font-bold text-orange-300">
                                        {{ e.time }}
                                    </div>
                                    <span v-if="e.joined" class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs text-emerald-300">
                                        ✓ Kamu ikut
                                    </span>
                                    <span v-else-if="e.is_host" class="rounded-full bg-orange-500/15 px-2 py-0.5 text-xs text-orange-300">
                                        Host
                                    </span>
                                </div>

                                <h3 class="mt-3 text-lg font-bold leading-tight">{{ e.title }}</h3>
                                <p class="text-sm text-white/60">📍 {{ e.spot }}</p>

                                <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                                    <span v-if="e.distance_km" class="rounded-full bg-white/10 px-2 py-0.5">{{ e.distance_km }} km</span>
                                    <span v-if="e.pace" class="rounded-full bg-white/10 px-2 py-0.5">pace {{ e.pace }}</span>
                                    <span class="rounded-full bg-white/10 px-2 py-0.5">host {{ e.host }}</span>
                                </div>

                                <p v-if="e.route_desc" class="mt-2 line-clamp-2 text-xs text-white/60">🗺️ {{ e.route_desc }}</p>

                                <div class="mt-3">
                                    <div class="h-1.5 overflow-hidden rounded-full bg-white/10">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-amber-300 to-orange-500 transition-all duration-500"
                                            :style="{ width: Math.min(100, (e.count / e.max) * 100) + '%' }"
                                        />
                                    </div>
                                    <div class="mt-1 text-xs text-white/50">{{ e.count }}/{{ e.max }} peserta</div>
                                </div>

                                <div class="mt-3 flex flex-wrap gap-2 pt-1">
                                    <button
                                        v-if="!e.joined"
                                        class="rounded-lg bg-orange-500 px-3 py-1.5 text-xs font-semibold disabled:opacity-40"
                                        :disabled="e.count >= e.max"
                                        @click="join(e.id)"
                                    >
                                        {{ e.count >= e.max ? 'Penuh' : 'Join' }}
                                    </button>
                                    <button
                                        v-else
                                        class="rounded-lg border border-white/25 px-3 py-1.5 text-xs"
                                        @click="leave(e.id)"
                                    >
                                        Keluar
                                    </button>
                                    <a
                                        :href="`/map?spot=${e.spot_id}`"
                                        class="rounded-lg border border-white/25 px-3 py-1.5 text-xs hover:bg-white/10"
                                    >
                                        Lihat di peta
                                    </a>
                                    <button
                                        v-if="e.is_host && e.count <= 1"
                                        class="rounded-lg px-3 py-1.5 text-xs text-red-300"
                                        @click="cancel(e)"
                                    >
                                        Batalkan
                                    </button>
                                </div>
                            </article>
                        </div>
                    </section>
                </main>

                <!-- sidebar -->
                <aside class="space-y-4 lg:sticky lg:top-4 lg:self-start">
                    <!-- kartu kamu -->
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <div class="flex items-center gap-3">
                            <div
                                class="grid h-12 w-12 place-items-center rounded-full bg-gradient-to-br from-amber-300 to-orange-600 text-lg font-extrabold"
                            >
                                {{ me.name.charAt(0).toUpperCase() }}
                            </div>
                            <div class="flex-1">
                                <div class="font-bold">{{ me.name }}</div>
                                <div class="text-xs text-white/60">
                                    Level {{ me.level }} · {{ me.xp }} XP · peringkat #{{ me.rank }}/{{ me.total }}
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-white/10">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-amber-300 to-orange-500 transition-all duration-700"
                                :style="{ width: me.xpInLevel + '%' }"
                            />
                        </div>
                        <div class="mt-1 text-xs text-white/50">{{ 100 - me.xpInLevel }} XP lagi ke level {{ me.level + 1 }}</div>
                    </div>

                    <!-- event berikutnya -->
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <div class="text-xs font-semibold uppercase tracking-wide text-white/50">Lari kamu berikutnya</div>
                        <div v-if="nextMine" class="mt-2">
                            <div class="font-bold">{{ nextMine.title }}</div>
                            <div class="text-sm text-white/60">{{ nextMine.date }} · {{ nextMine.time }} · {{ nextMine.spot }}</div>
                            <a :href="`/map?spot=${nextMine.spot_id}`" class="mt-2 inline-block text-xs text-orange-300 underline">
                                Lihat di peta
                            </a>
                        </div>
                        <p v-else class="mt-2 text-sm text-white/50">Belum ikut event apa pun. Pilih satu di sebelah kiri!</p>
                    </div>

                    <!-- spot ramai -->
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <div class="text-xs font-semibold uppercase tracking-wide text-white/50">Spot paling ramai</div>
                        <div v-if="busy.length" class="mt-2 space-y-1">
                            <a
                                v-for="b in busy"
                                :key="b.id"
                                :href="`/map?spot=${b.id}`"
                                class="flex items-center justify-between rounded-xl px-2 py-1.5 text-sm hover:bg-white/10"
                            >
                                <span class="truncate">📍 {{ b.name }}</span>
                                <span class="text-xs text-white/50">{{ b.people }} orang · {{ b.events }} event</span>
                            </a>
                        </div>
                        <p v-else class="mt-2 text-sm text-white/50">Belum ada keramaian.</p>
                    </div>

                    <!-- peringkat -->
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <div class="flex items-center justify-between">
                            <div class="text-xs font-semibold uppercase tracking-wide text-white/50">Pelari teratas</div>
                            <a href="/leaderboard" class="text-xs text-orange-300">Lihat semua</a>
                        </div>
                        <div v-if="top.length" class="mt-2 space-y-1">
                            <div v-for="(r, i) in top" :key="r.id" class="flex items-center gap-2 px-2 py-1 text-sm">
                                <span class="w-7">{{ medal(i) }}</span>
                                <span class="flex-1 truncate">{{ r.name }}</span>
                                <span class="text-xs text-white/50">{{ r.xp }} XP</span>
                            </div>
                        </div>
                        <p v-else class="mt-2 text-sm text-white/50">Belum ada yang punya XP.</p>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</template>