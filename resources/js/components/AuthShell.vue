<script setup lang="ts">
defineProps<{ title: string; subtitle?: string }>();

const colors = ['#f97316', '#22d3ee', '#a78bfa', '#facc15', '#34d399', '#f472b6'];
</script>

<template>
    <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950 text-white">
        <!-- latar: peta malam beranimasi -->
        <svg
            class="pointer-events-none absolute inset-0 h-full w-full"
            viewBox="0 0 800 600"
            preserveAspectRatio="xMidYMid slice"
            aria-hidden="true"
        >
            <defs>
                <radialGradient id="jm-bg" cx="50%" cy="45%" r="75%">
                    <stop offset="0%" stop-color="#1e2a5a" />
                    <stop offset="100%" stop-color="#020617" />
                </radialGradient>
                <filter id="jm-glow"><feGaussianBlur stdDeviation="5" /></filter>
                <path
                    id="jm-loop"
                    d="M200 300 C200 190 330 140 430 170 C560 200 650 260 620 360 C590 460 450 480 340 450 C240 425 200 380 200 300 Z"
                />
            </defs>

            <rect width="800" height="600" fill="url(#jm-bg)" />

            <!-- jalan -->
            <g stroke="#17213b" stroke-width="12" stroke-linecap="round" fill="none">
                <path d="M0 110 H800" />
                <path d="M0 500 H800" />
                <path d="M110 0 V600" />
                <path d="M700 0 V600" />
                <path d="M0 30 L800 570" stroke-width="7" />
            </g>

            <!-- gedung -->
            <g fill="#141d38">
                <rect x="40" y="150" width="46" height="90" rx="4" />
                <rect x="150" y="30" width="60" height="55" rx="4" />
                <rect x="720" y="160" width="50" height="110" rx="4" />
                <rect x="560" y="40" width="70" height="50" rx="4" />
                <rect x="60" y="400" width="55" height="70" rx="4" />
                <rect x="730" y="400" width="44" height="80" rx="4" />
                <rect x="300" y="530" width="90" height="45" rx="4" />
            </g>

            <!-- danau -->
            <ellipse cx="420" cy="310" rx="140" ry="85" fill="#0b3d66" opacity="0.85" />

            <!-- rute menyala -->
            <use href="#jm-loop" fill="none" stroke="#fb923c" stroke-width="16" opacity="0.5" filter="url(#jm-glow)" />
            <use href="#jm-loop" fill="none" stroke="#f97316" stroke-width="4" stroke-dasharray="10 12" class="jm-dash" />

            <!-- pelari -->
            <g v-for="(c, i) in colors" :key="i">
                <circle r="8" :fill="c" stroke="#ffffff" stroke-width="2.5">
                    <animateMotion dur="16s" :begin="`-${i * 2.6}s`" repeatCount="indefinite">
                        <mpath href="#jm-loop" />
                    </animateMotion>
                </circle>
            </g>

            <!-- pin berdenyut -->
            <g fill="#f97316">
                <circle cx="620" cy="360" r="6" />
                <circle cx="620" cy="360" r="8" fill="none" stroke="#f97316" stroke-width="2">
                    <animate attributeName="r" values="8;28" dur="2.2s" repeatCount="indefinite" />
                    <animate attributeName="opacity" values="0.9;0" dur="2.2s" repeatCount="indefinite" />
                </circle>
                <circle cx="200" cy="300" r="6" />
                <circle cx="200" cy="300" r="8" fill="none" stroke="#f97316" stroke-width="2">
                    <animate attributeName="r" values="8;28" dur="2.2s" begin="1.1s" repeatCount="indefinite" />
                    <animate attributeName="opacity" values="0.9;0" dur="2.2s" begin="1.1s" repeatCount="indefinite" />
                </circle>
            </g>
        </svg>

        <!-- isi -->
        <div class="relative mx-auto flex min-h-full max-w-md flex-col justify-center px-4 py-10">
            <div class="text-center">
                <div class="animate-bounce text-5xl">🏃</div>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight">
                    Jog<span class="text-orange-400">Map</span>
                </h1>
                <p class="mt-1 text-sm text-white/60">Lari bareng di Alam Sutera</p>
            </div>

            <div class="mt-6 rounded-3xl border border-white/10 bg-slate-900/70 p-5 shadow-2xl backdrop-blur-xl">
                <h2 class="text-lg font-bold">{{ title }}</h2>
                <p v-if="subtitle" class="text-sm text-white/60">{{ subtitle }}</p>
                <div class="mt-4"><slot /></div>
            </div>

            <p class="mt-4 text-center text-sm text-white/60"><slot name="footer" /></p>
        </div>
    </div>
</template>

<style scoped>
.jm-dash {
    animation: jm-dash 1.2s linear infinite;
}
@keyframes jm-dash {
    to { stroke-dashoffset: -22; }
}
</style>

<style>
.jm-auth-input {
    width: 100%;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.15);
    background: rgba(255, 255, 255, 0.08);
    color: #fff;
    padding: 10px 12px;
    font-size: 14px;
    color-scheme: dark;
}
.jm-auth-input::placeholder { color: rgba(255, 255, 255, 0.4); }
.jm-auth-input:focus { outline: 2px solid #f97316; outline-offset: 0; }
.jm-auth-btn {
    width: 100%;
    border-radius: 12px;
    background: linear-gradient(135deg, #fb923c, #ea580c);
    color: #fff;
    padding: 10px 16px;
    font-size: 14px;
    font-weight: 700;
    transition: transform 0.15s, opacity 0.2s;
    display: block;
    text-align: center;
}
.jm-auth-btn:hover { transform: translateY(-1px); }
.jm-auth-btn:disabled { opacity: 0.5; }
.jm-auth-btn.ghost {
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.25);
}
</style>