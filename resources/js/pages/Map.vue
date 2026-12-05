<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import * as maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

import { setWorkerUrl } from 'maplibre-gl';
setWorkerUrl('/maplibre/maplibre-gl-worker.mjs');

type EventItem = {
    id: number; title: string; starts_at: string;
    distance_km: string | null; pace: string | null; route_desc: string | null;
    route_points: number[][];
    max: number; host: string; count: number; joined: boolean;
};
type SpotItem = {
    id: number; name: string; description: string | null;
    lat: number; lng: number; events: EventItem[];
    is_favorite: boolean; deletable: boolean;
};

const props = defineProps<{ spots: SpotItem[] }>();

const mapEl = ref<HTMLDivElement | null>(null);
let map: maplibregl.Map | null = null;
const markers = new Map<number, { marker: maplibregl.Marker; el: HTMLDivElement; total: number }>();

const selectedId = ref<number | null>(null);
const selected = computed(() => props.spots.find((s) => s.id === selectedId.value) ?? null);
const showForm = ref(false);
const spinning = ref(false);
const lastCoord = ref('');
const copied = ref(false);
let raf = 0;
let pollTimer = 0;

const form = useForm({
    spot_id: 0,
    title: '',
    starts_at: '',
    distance_km: '',
    pace: '',
    route_desc: '',
    route_points: [] as number[][],
    max_participants: 20,
});

const spotForm = useForm({ name: '', description: '', lat: 0, lng: 0 });
const showSpotForm = ref(false);

function saveSpot() {
    const [lat, lng] = lastCoord.value.split(',').map((v) => parseFloat(v));
    spotForm.lat = lat;
    spotForm.lng = lng;
    spotForm.post('/spots', {
        preserveScroll: true,
        onSuccess: () => {
            spotForm.reset();
            showSpotForm.value = false;
        },
    });
}

const deleteError = ref('');
watch(selectedId, () => (deleteError.value = ''));

function deleteSpot() {
    if (!selected.value) return;
    if (!window.confirm(`Hapus spot "${selected.value.name}"?`)) return;
    deleteError.value = '';
    router.delete(`/spots/${selected.value.id}`, {
        preserveScroll: true,
        onSuccess: () => closePanel(),
        onError: (errs) => (deleteError.value = Object.values(errs)[0] as string),
    });
}

/* ---------- rute ---------- */
const drawing = ref(false);
const activeEventId = ref<number | null>(null);
const activeEvent = computed(
    () =>
        selected.value?.events.find(
            (e) => e.id === activeEventId.value && (e.route_points?.length ?? 0) >= 2,
        ) ?? null,
);
let routeMarkers: maplibregl.Marker[] = [];

function haversine(a: number[], b: number[]) {
    const R = 6371000;
    const dLat = ((b[1] - a[1]) * Math.PI) / 180;
    const dLng = ((b[0] - a[0]) * Math.PI) / 180;
    const x =
        Math.sin(dLat / 2) ** 2 +
        Math.cos((a[1] * Math.PI) / 180) * Math.cos((b[1] * Math.PI) / 180) * Math.sin(dLng / 2) ** 2;
    return 2 * R * Math.asin(Math.sqrt(x));
}

function routeKm(pts: number[][]) {
    let m = 0;
    for (let i = 1; i < pts.length; i++) m += haversine(pts[i - 1], pts[i]);
    return m / 1000;
}

const draftKm = computed(() => routeKm(form.route_points));

function syncDraft() {
    const src = map?.getSource('route-draft') as maplibregl.GeoJSONSource | undefined;
    if (!src) return;
    const pts = form.route_points;
    const features: GeoJSON.Feature[] = pts.map((p, i) => ({
        type: 'Feature',
        properties: { n: i + 1 },
        geometry: { type: 'Point', coordinates: p },
    }));
    if (pts.length >= 2) {
        features.push({
            type: 'Feature',
            properties: {},
            geometry: { type: 'LineString', coordinates: pts },
        });
    }
    src.setData({ type: 'FeatureCollection', features });
}

function updateDistance() {
    form.distance_km = form.route_points.length >= 2 ? draftKm.value.toFixed(1) : '';
}

function addRoutePoint(lng: number, lat: number) {
    if (form.route_points.length >= 30) return;
    form.route_points = [...form.route_points, [Number(lng.toFixed(6)), Number(lat.toFixed(6))]];
    updateDistance();
    syncDraft();
}

function undoPoint() {
    form.route_points = form.route_points.slice(0, -1);
    updateDistance();
    syncDraft();
}

function clearRoute() {
    form.route_points = [];
    form.distance_km = '';
    syncDraft();
}

function startDrawing() {
    stopSpin();
    drawing.value = true;
}

function finishDrawing() {
    drawing.value = false;
}

function showRoute(e: EventItem) {
    if ((e.route_points?.length ?? 0) >= 2) activeEventId.value = e.id;
}

function syncActiveRoute() {
    if (!map || !crowdReady) return;

    routeMarkers.forEach((m) => m.remove());
    routeMarkers = [];

    const pts = activeEvent.value?.route_points ?? [];
    const src = map.getSource('route-active') as maplibregl.GeoJSONSource | undefined;
    src?.setData(
        pts.length >= 2
            ? { type: 'Feature', properties: {}, geometry: { type: 'LineString', coordinates: pts } }
            : { type: 'FeatureCollection', features: [] },
    );

    if (pts.length >= 2) {
        const add = (p: number[], text: string, cls: string) => {
            const el = document.createElement('div');
            el.className = cls;
            el.textContent = text;
            routeMarkers.push(new maplibregl.Marker({ element: el }).setLngLat(p as [number, number]).addTo(map!));
        };
        add(pts[0], 'START', 'jm-flag start');
        add(pts[pts.length - 1], '🏁', 'jm-flag end');
    }
}

function routeOf(spotId: number): number[][] | null {
    const ev = activeEvent.value;
    if (!ev || selectedId.value !== spotId) return null;
    return (ev.route_points?.length ?? 0) >= 2 ? ev.route_points : null;
}

// kalau event baru dibuat dan ada rute, tampilkan otomatis
watch(
    () => props.spots,
    () => {
        if (selected.value && activeEventId.value === null) {
            activeEventId.value =
                selected.value.events.find((e) => (e.route_points?.length ?? 0) >= 2)?.id ?? null;
        }
    },
    { deep: true },
);
watch([activeEventId, () => props.spots], syncActiveRoute, { deep: true });

watch(drawing, (on) => {
    if (!map) return;
    map.getCanvas().style.cursor = on ? 'crosshair' : '';
    if (on) map.doubleClickZoom.disable();
    else map.doubleClickZoom.enable();
});

/* ---------- tema peta (siang / malam) ---------- */
type Theme = 'day' | 'night';

const hour = new Date().getHours();
const theme = ref<Theme>(hour >= 18 || hour < 6 ? 'night' : 'day');

const THEMES = {
    day: {
        bg: '#e4eed0',
        landuse: '#d3e5bb',
        park: '#93d67c',
        wood: '#6fc16b',
        water: '#4db8f2',
        bldgLow: '#f8e6c8',
        bldgHigh: '#eaa57c',
        roadMinor: '#fffaf0',
        roadMajor: '#ffc83d',
        casing: '#d2c29a',
        text: '#1f2937',
        halo: 'rgba(255,255,255,0.9)',
        sky: { 'sky-color': '#7cc4f5', 'horizon-color': '#fde9c9', 'fog-color': '#fdeed6' },
    },
    night: {
        bg: '#0a1020',
        landuse: '#101a30',
        park: '#0f3a30',
        wood: '#0c3027',
        water: '#0b3d66',
        bldgLow: '#1d2a4a',
        bldgHigh: '#5b6fd1',
        roadMinor: '#2b3a5e',
        roadMajor: '#ff8a1f',
        casing: '#0a1020',
        text: '#cbd5e1',
        halo: 'rgba(10,16,32,0.9)',
        sky: { 'sky-color': '#040814', 'horizon-color': '#1d2c63', 'fog-color': '#0a1020' },
    },
} as const;

function applyTheme(t: Theme) {
    if (!map) return;
    const c = THEMES[t];
    const layers = map.getStyle().layers ?? [];

    for (const layer of layers) {
        const id = layer.id;
        if (id === 'crowd' || id.startsWith('route')) continue; // layer buatan kita punya warna sendiri

        const paint = (prop: string, val: unknown) => {
            try {
                map!.setPaintProperty(id, prop, val as never);
            } catch {
                /* layer tidak punya properti ini, lewati */
            }
        };

        switch (layer.type) {
            case 'background':
                paint('background-color', c.bg);
                break;

            case 'fill-extrusion':
                paint('fill-extrusion-color', [
                    'interpolate', ['linear'], ['coalesce', ['get', 'render_height'], 10],
                    0, c.bldgLow, 150, c.bldgHigh,
                ]);
                paint('fill-extrusion-opacity', 0.92);
                break;

            case 'fill':
                if (/water/.test(id)) paint('fill-color', c.water);
                else if (/(wood|forest)/.test(id)) paint('fill-color', c.wood);
                else if (/(park|grass|wetland)/.test(id)) paint('fill-color', c.park);
                else if (/^building/.test(id)) paint('fill-color', c.bldgLow);
                else if (/^(landuse|landcover|aeroway)/.test(id)) paint('fill-color', c.landuse);
                break;

            case 'line':
                if (/waterway/.test(id)) paint('line-color', c.water);
                else if (/casing/.test(id)) paint('line-color', c.casing);
                else if (/(motorway|trunk|primary)/.test(id)) paint('line-color', c.roadMajor);
                else if (/(road|street|secondary|tertiary|minor|service|path|highway|link)/.test(id))
                    paint('line-color', c.roadMinor);
                break;

            case 'symbol':
                if ((layer as { layout?: Record<string, unknown> }).layout?.['text-field']) {
                    paint('text-color', c.text);
                    paint('text-halo-color', c.halo);
                }
                break;
        }
    }

    try {
        (map as unknown as { setSky?: (s: object) => void }).setSky?.({
            ...c.sky,
            'sky-horizon-blend': 0.5,
            'horizon-fog-blend': 0.5,
            'fog-ground-blend': 0.4,
            'atmosphere-blend': 1,
        });
    } catch {
        /* versi tanpa dukungan sky, lewati */
    }
}

function toggleTheme() {
    theme.value = theme.value === 'night' ? 'day' : 'night';
    applyTheme(theme.value);
}

/* ---------- pelari 3D ---------- */
type Pt = [number, number];

const RUNNER_COLORS = ['#f97316', '#22d3ee', '#a78bfa', '#facc15', '#34d399', '#f472b6', '#60a5fa', '#fb7185'];
const M_LAT = 111320; // meter per derajat lintang

let crowdRaf = 0;
let crowdLast = 0;
let crowdReady = false;

function toLngLat(lng: number, lat: number, dx: number, dy: number): Pt {
    return [lng + dx / (M_LAT * Math.cos((lat * Math.PI) / 180)), lat + dy / M_LAT];
}

// persegi panjang berputar: (cx, cy) = pusat dalam meter, hl = setengah panjang searah hadap, hw = setengah lebar
function rect(lng: number, lat: number, cx: number, cy: number, hl: number, hw: number, ang: number): Pt[] {
    const hx = Math.cos(ang);
    const hy = Math.sin(ang);
    const px = -hy;
    const py = hx;
    const corner = (a: number, b: number) => toLngLat(lng, lat, cx + hx * a + px * b, cy + hy * a + py * b);
    const pts = [corner(hl, hw), corner(hl, -hw), corner(-hl, -hw), corner(-hl, hw)];
    return [...pts, pts[0]];
}

function disc(lng: number, lat: number, r: number, steps = 36): Pt[] {
    const pts: Pt[] = [];
    for (let i = 0; i < steps; i++) {
        const a = (i / steps) * Math.PI * 2;
        pts.push(toLngLat(lng, lat, Math.cos(a) * r, Math.sin(a) * r));
    }
    pts.push(pts[0]);
    return pts;
}

function poly(coords: Pt[], properties: Record<string, unknown>): GeoJSON.Feature<GeoJSON.Polygon> {
    return { type: 'Feature', properties, geometry: { type: 'Polygon', coordinates: [coords] } };
}

function buildCrowd(t: number): GeoJSON.FeatureCollection {
    const features: GeoJSON.Feature[] = [];
    if (!map) return { type: 'FeatureCollection', features };

    // skala mengikuti zoom supaya ukuran di layar kurang lebih tetap
    const k = Math.min(2.5, Math.max(0.5, Math.pow(2, 16.3 - map.getZoom())));
    const view = map.getBounds();

    for (const s of props.spots) {
        const total = s.events.reduce((a, e) => a + e.count, 0);
        const R = (16 + Math.min(total, 40) * 0.9) * k;
        const picked = s.id === selectedId.value;
        const ground = 0.8 * k;

        // lingkaran di tanah (juga area yang bisa diklik)
        features.push(
            poly(disc(s.lng, s.lat, R), {
                spot: s.id,
                b: 0,
                h: ground,
                color: picked ? '#fbbf24' : total > 0 ? '#c2410c' : s.is_favorite ? '#d97706' : '#64748b',
            }),
        );

        if (total === 0 || !view.contains([s.lng, s.lat])) continue;

        const n = Math.min(total, 20);
        const ringR = R * 0.62;

        // kalau ada rute aktif di spot ini, pelari menyusuri rute (bolak-balik)
        const path = routeOf(s.id);
        let mp: Pt[] = [];
        const cum: number[] = [0];
        if (path) {
            const cosLat = Math.cos((s.lat * Math.PI) / 180);
            mp = path.map((p) => [(p[0] - s.lng) * M_LAT * cosLat, (p[1] - s.lat) * M_LAT] as Pt);
            for (let j = 1; j < mp.length; j++) {
                cum.push(cum[j - 1] + Math.hypot(mp[j][0] - mp[j - 1][0], mp[j][1] - mp[j - 1][1]));
            }
        }
        const L = cum[cum.length - 1];
        const follow = !!path && L > 5;

        for (let i = 0; i < n; i++) {
            let cx: number;
            let cy: number;
            let ang: number;

            if (follow) {
                const u = ((t / 25 + i / n) % 1) * 2; // 0..2: pergi lalu pulang
                const fwd = u < 1;
                const f = (fwd ? u : 2 - u) * L;
                let j = 1;
                while (j < cum.length - 1 && cum[j] < f) j++;
                const seg = cum[j] - cum[j - 1] || 1;
                const a = Math.min(1, Math.max(0, (f - cum[j - 1]) / seg));
                const dx = mp[j][0] - mp[j - 1][0];
                const dy = mp[j][1] - mp[j - 1][1];
                ang = Math.atan2(dy, dx) + (fwd ? 0 : Math.PI);
                const lane = ((i % 3) - 1) * 2.4 * k; // 3 jalur supaya tidak bertumpuk
                cx = mp[j - 1][0] + dx * a - Math.sin(ang) * lane;
                cy = mp[j - 1][1] + dy * a + Math.cos(ang) * lane;
            } else {
                const theta = t * 0.4 + (i / n) * Math.PI * 2;
                const r = ringR * (0.85 + 0.15 * Math.sin(i * 1.9));
                cx = Math.cos(theta) * r;
                cy = Math.sin(theta) * r;
                ang = theta + Math.PI / 2; // menghadap arah lari
            }

            const phase = t * 9 + i * 1.3;
            const swing = Math.sin(phase) * 2.6 * k;
            const bob = Math.abs(Math.sin(phase)) * 0.9 * k;

            const hx = Math.cos(ang);
            const hy = Math.sin(ang);
            const px = -hy;
            const py = hx;

            const legTop = ground + 7 * k + bob;
            const torsoTop = legTop + 8 * k;
            const headTop = torsoTop + 5 * k;
            const color = RUNNER_COLORS[(s.id + i) % RUNNER_COLORS.length];

            // dua kaki berayun bergantian
            for (const side of [-1, 1]) {
                features.push(
                    poly(
                        rect(
                            s.lng, s.lat,
                            cx + px * side * 1.3 * k + hx * swing * side,
                            cy + py * side * 1.3 * k + hy * swing * side,
                            1.1 * k, 0.9 * k, ang,
                        ),
                        { spot: s.id, b: ground + bob, h: legTop, color: '#334155' },
                    ),
                );
            }
            // badan
            features.push(
                poly(rect(s.lng, s.lat, cx, cy, 1.6 * k, 2.4 * k, ang), {
                    spot: s.id, b: legTop, h: torsoTop, color,
                }),
            );
            // kepala
            features.push(
                poly(rect(s.lng, s.lat, cx, cy, 1.7 * k, 1.7 * k, ang), {
                    spot: s.id, b: torsoTop, h: headTop, color: '#fcd5b0',
                }),
            );
        }
    }

    return { type: 'FeatureCollection', features };
}

function crowdLoop(now: number) {
    crowdRaf = requestAnimationFrame(crowdLoop);
    if (!map || !crowdReady || now - crowdLast < 40) return; // ~25 fps
    crowdLast = now;
    (map.getSource('crowd') as maplibregl.GeoJSONSource | undefined)?.setData(buildCrowd(now / 1000));
}

/* ---------- label spot (kapsul) ---------- */
function escapeHtml(s: string) {
    return s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]!);
}

function syncMarkers() {
    if (!map) return;

    const ids = new Set(props.spots.map((s) => s.id));
    for (const [id, m] of markers) {
        if (!ids.has(id)) {
            m.marker.remove();
            markers.delete(id);
        }
    }

    for (const s of props.spots) {
        const total = s.events.reduce((a, e) => a + e.count, 0);

        let m = markers.get(s.id);
        if (!m) {
            const el = document.createElement('div');
            el.className = 'jm-spot';
            el.addEventListener('click', (ev) => {
                ev.stopPropagation();
                selectSpot(s.id);
            });
            const marker = new maplibregl.Marker({ element: el, anchor: 'bottom', offset: [0, -26] })
                .setLngLat([s.lng, s.lat])
                .addTo(map);
            m = { marker, el, total: -1 };
            markers.set(s.id, m);
        }

        if (m.total !== total) {
            m.el.classList.toggle('empty', total === 0);
            m.el.innerHTML = `<div class="jm-pill"><b>${total}</b><span>${s.is_favorite ? '⭐ ' : ''}${escapeHtml(s.name)}</span></div>`;
            m.total = total;
        }
        m.el.classList.toggle('is-selected', s.id === selectedId.value);
    }
}

/* ---------- interaksi ---------- */
function selectSpot(id: number) {
    if (drawing.value) return;
    const s = props.spots.find((x) => x.id === id);
    if (!s || !map) return;
    selectedId.value = id;
    activeEventId.value = s.events.find((e) => (e.route_points?.length ?? 0) >= 2)?.id ?? null;
    showForm.value = false;
    stopSpin();
    const desktop = window.innerWidth >= 768;
    map.flyTo({
        center: [s.lng, s.lat],
        zoom: 16.3,
        pitch: 62,
        bearing: map.getBearing() + 25,
        duration: 1400,
        essential: true,
        padding: desktop
            ? { top: 0, bottom: 0, left: 0, right: 384 }
            : { top: 0, bottom: Math.round(window.innerHeight * 0.45), left: 0, right: 0 },
    });
}

function closePanel() {
    selectedId.value = null;
    activeEventId.value = null;
    map?.easeTo({ padding: { top: 0, bottom: 0, left: 0, right: 0 }, duration: 600 });
}

const zoomBy = (d: number) => map?.easeTo({ zoom: map.getZoom() + d, duration: 300 });
const rotateBy = (d: number) => map?.easeTo({ bearing: map.getBearing() + d, duration: 700 });
const toggleTilt = () => map?.easeTo({ pitch: map.getPitch() > 20 ? 0 : 60, duration: 700 });
const resetView = () => map?.easeTo({ bearing: -20, pitch: 58, duration: 900 });

function tick() {
    if (!spinning.value || !map) return;
    map.setBearing(map.getBearing() + 0.1);
    raf = requestAnimationFrame(tick);
}
function stopSpin() {
    spinning.value = false;
    cancelAnimationFrame(raf);
}
function toggleSpin() {
    if (spinning.value) return stopSpin();
    spinning.value = true;
    raf = requestAnimationFrame(tick);
}

async function copyCoord() {
    if (!lastCoord.value) return;
    try {
        await navigator.clipboard.writeText(lastCoord.value);
        copied.value = true;
        setTimeout(() => (copied.value = false), 1200);
    } catch {
        /* abaikan */
    }
}

onMounted(() => {
    if (!mapEl.value) return;

    map = new maplibregl.Map({
        container: mapEl.value,
        style: 'https://tiles.openfreemap.org/styles/liberty',
        center: [106.652, -6.226],
        zoom: 14.3,
        pitch: 0,
        bearing: 0,
        maxPitch: 75,
        maxBounds: [[106.62, -6.25], [106.69, -6.2]],
        attributionControl: { compact: true },
    });

    map.on('error', (e) => console.error('MAP ERROR:', e.error));
    map.on('dragstart', stopSpin);
    map.on('rotatestart', stopSpin);

    map.on('click', (e) => {
        // mode gambar rute: klik = tambah titik
        if (drawing.value) {
            addRoutePoint(e.lngLat.lng, e.lngLat.lat);
            return;
        }
        // klik area kosong: tampilkan koordinat (untuk menambah spot)
        if (crowdReady && map!.queryRenderedFeatures(e.point, { layers: ['crowd'] }).length) return;
        lastCoord.value = `${e.lngLat.lat.toFixed(6)}, ${e.lngLat.lng.toFixed(6)}`;
    });

    map.on('load', () => {
        // --- rute (digambar di bawah pelari) ---
        map!.addSource('route-active', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
        map!.addSource('route-draft', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });

        map!.addLayer({
            id: 'route-glow',
            type: 'line',
            source: 'route-active',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#fb923c', 'line-width': 16, 'line-blur': 10, 'line-opacity': 0.55 },
        });
        map!.addLayer({
            id: 'route-line',
            type: 'line',
            source: 'route-active',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#f97316', 'line-width': 5 },
        });
        map!.addLayer({
            id: 'route-dash',
            type: 'line',
            source: 'route-active',
            paint: { 'line-color': '#ffffff', 'line-width': 1.6, 'line-dasharray': [2, 3] },
        });
        map!.addLayer({
            id: 'route-draft-line',
            type: 'line',
            source: 'route-draft',
            filter: ['==', ['geometry-type'], 'LineString'],
            paint: { 'line-color': '#22d3ee', 'line-width': 4, 'line-dasharray': [2, 1.5] },
        });
        map!.addLayer({
            id: 'route-draft-pts',
            type: 'circle',
            source: 'route-draft',
            filter: ['==', ['geometry-type'], 'Point'],
            paint: {
                'circle-radius': 9,
                'circle-color': '#22d3ee',
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 2,
            },
        });
        map!.addLayer({
            id: 'route-draft-num',
            type: 'symbol',
            source: 'route-draft',
            filter: ['==', ['geometry-type'], 'Point'],
            layout: {
                'text-field': ['to-string', ['get', 'n']],
                'text-font': ['Noto Sans Bold'],
                'text-size': 11,
                'text-allow-overlap': true,
            },
            paint: { 'text-color': '#0f172a' },
        });

        // --- pelari 3D ---
        map!.addSource('crowd', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
        map!.addLayer({
            id: 'crowd',
            type: 'fill-extrusion',
            source: 'crowd',
            paint: {
                'fill-extrusion-color': ['get', 'color'],
                'fill-extrusion-base': ['get', 'b'],
                'fill-extrusion-height': ['get', 'h'],
                'fill-extrusion-opacity': 0.95,
            },
        });

        map!.on('click', 'crowd', (e) => {
            if (drawing.value) return;
            const id = e.features?.[0]?.properties?.spot;
            if (id != null) selectSpot(Number(id));
        });
        map!.on('mouseenter', 'crowd', () => {
            if (!drawing.value) map!.getCanvas().style.cursor = 'pointer';
        });
        map!.on('mouseleave', 'crowd', () => {
            if (!drawing.value) map!.getCanvas().style.cursor = '';
        });

        crowdReady = true;
        crowdRaf = requestAnimationFrame(crowdLoop);
        syncActiveRoute();
        syncDraft();

        applyTheme(theme.value);
                const wanted = Number(new URLSearchParams(window.location.search).get('spot'));
        if (wanted && props.spots.some((s) => s.id === wanted)) {
            selectSpot(wanted);
        } else {
            map!.flyTo({ zoom: 15.2, pitch: 58, bearing: -20, duration: 3500, essential: true });
        }
    });

        pollTimer = window.setInterval(() => {
        if (document.hidden) return;
        router.reload({ only: ['spots'] });
    }, 8000);

    syncMarkers();
});

watch(() => props.spots, syncMarkers, { deep: true });
watch(selectedId, syncMarkers);

onBeforeUnmount(() => {
    clearInterval(pollTimer);
    stopSpin();
    cancelAnimationFrame(crowdRaf);
    crowdReady = false;
    routeMarkers.forEach((m) => m.remove());
    routeMarkers = [];
    markers.forEach((m) => m.marker.remove());
    markers.clear();
    map?.remove();
});

function logout() {
    router.post('/logout');
}

function join(id: number) {
    router.post(`/events/${id}/join`, {}, { preserveScroll: true });
}
function leave(id: number) {
    router.delete(`/events/${id}/join`, { preserveScroll: true });
}
function createEvent() {
    if (!selected.value) return;
    form.spot_id = selected.value.id;
    form.post('/events', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.route_points = [];
            syncDraft();
            showForm.value = false;
        },
    });
}
</script>

<template>
    <Head title="Peta Jogging" />

    <div class="fixed inset-0 z-50 bg-slate-900">
        <div class="absolute inset-0">
            <div ref="mapEl" style="width: 100%; height: 100%" />
        </div>

                <div class="absolute left-3 top-3 z-10 flex flex-wrap gap-2">
            <a href="/me" class="jm-glass rounded-full px-4 py-1.5 text-sm font-medium">🏃 Profil</a>
            <a href="/events" class="jm-glass rounded-full px-4 py-1.5 text-sm font-medium">📋 Daftar</a>
            <a href="/leaderboard" class="jm-glass rounded-full px-4 py-1.5 text-sm font-medium">🏆 Peringkat</a>
            <button class="jm-glass rounded-full px-4 py-1.5 text-sm font-medium" @click="logout">Keluar</button>
        </div>

        <!-- toolbar mode gambar rute -->
        <div
            v-if="drawing"
            class="jm-glass absolute left-1/2 top-16 z-30 flex w-[calc(100%-1.5rem)] max-w-md -translate-x-1/2 flex-wrap items-center justify-center gap-2 rounded-2xl px-3 py-2 text-xs"
        >
            <span>
                ✏️ Klik peta untuk menaruh titik · {{ form.route_points.length }} titik<template
                    v-if="form.route_points.length >= 2"
                > · {{ draftKm.toFixed(1) }} km</template>
            </span>
            <button class="jm-mini" @click="undoPoint">↩ Undo</button>
            <button class="jm-mini" @click="clearRoute">Reset</button>
            <button class="jm-mini accent" @click="finishDrawing">Selesai ✓</button>
        </div>

        <!-- kontrol kamera -->
        <div class="jm-glass absolute left-3 top-1/2 z-10 flex -translate-y-1/2 flex-col gap-1 rounded-2xl p-1.5">
            <button class="jm-btn" title="Zoom in" @click="zoomBy(1)">+</button>
            <button class="jm-btn" title="Zoom out" @click="zoomBy(-1)">−</button>
            <button class="jm-btn" title="Putar kiri" @click="rotateBy(-45)">⟲</button>
            <button class="jm-btn" title="Putar kanan" @click="rotateBy(45)">⟳</button>
            <button class="jm-btn" title="Miring / datar" @click="toggleTilt">◢</button>
            <button class="jm-btn" :class="{ on: spinning }" title="Auto-orbit" @click="toggleSpin">⟳∞</button>
            <button class="jm-btn" title="Reset kamera" @click="resetView">⌖</button>
            <button class="jm-btn" title="Siang / Malam" @click="toggleTheme">
                {{ theme === 'night' ? '☀' : '☾' }}
            </button>
        </div>

        <!-- koordinat + tambah spot -->
        <div v-if="lastCoord && !drawing" class="absolute bottom-3 left-3 z-10 flex flex-col items-start gap-2">
            <form
                v-if="showSpotForm"
                class="jm-glass w-64 space-y-2 rounded-2xl p-3"
                @submit.prevent="saveSpot"
            >
                <div class="text-xs text-white/60">Spot baru di {{ lastCoord }}</div>
                <input v-model="spotForm.name" placeholder="Nama spot" class="jm-field" />
                <input v-model="spotForm.description" placeholder="Deskripsi (opsional)" class="jm-field" />
                <p v-for="(msg, key) in spotForm.errors" :key="key" class="text-xs text-red-400">{{ msg }}</p>
                <div class="flex gap-2">
                    <button type="submit" :disabled="spotForm.processing" class="jm-primary flex-1">Simpan</button>
                    <button type="button" class="jm-ghost" @click="showSpotForm = false">Batal</button>
                </div>
            </form>
            <div class="flex gap-2">
                <button class="jm-glass rounded-full px-3 py-1 text-xs" @click="copyCoord">
                    {{ copied ? 'Tersalin ✓' : lastCoord }}
                </button>
                <button class="jm-glass rounded-full px-3 py-1 text-xs" @click="showSpotForm = !showSpotForm">
                    + Spot di sini
                </button>
            </div>
        </div>

        <!-- panel -->
        <Transition name="jm-sheet">
            <aside
                v-if="selected && !drawing"
                class="jm-glass absolute inset-x-0 bottom-0 z-20 max-h-[55vh] overflow-y-auto rounded-t-3xl p-4
                       md:inset-y-0 md:left-auto md:right-0 md:max-h-none md:w-96 md:rounded-l-3xl md:rounded-tr-none"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold">
                            {{ selected.name }}
                            <span
                                v-if="selected.is_favorite"
                                class="ml-1 rounded-full bg-amber-400/20 px-2 py-0.5 align-middle text-xs font-medium text-amber-300"
                            >⭐ Favorit</span>
                        </h2>
                        <p class="text-sm text-white/60">{{ selected.description }}</p>
                    </div>
                    <button class="text-xl leading-none text-white/50 hover:text-white" @click="closePanel">✕</button>
                </div>

                <div class="mt-4 space-y-3">
                    <p v-if="!selected.events.length" class="text-sm text-white/60">
                        Belum ada event di sini. Jadilah yang pertama! 🏃
                    </p>

                    <div
                        v-for="e in selected.events"
                        :key="e.id"
                        class="rounded-2xl border bg-white/5 p-3 transition"
                        :class="e.id === activeEventId ? 'border-orange-400/70' : 'border-white/10'"
                        @click="showRoute(e)"
                    >
                        <div class="font-semibold">{{ e.title }}</div>
                        <div class="text-sm text-white/60">{{ e.starts_at }} · host {{ e.host }}</div>
                        <div class="text-sm text-white/60">
                            <span v-if="e.distance_km">{{ e.distance_km }} km · </span>
                            <span v-if="e.pace">pace {{ e.pace }}</span>
                        </div>
                        <div v-if="e.route_desc" class="mt-2 rounded-xl bg-white/5 p-2 text-xs text-white/70">
                            🗺️ {{ e.route_desc }}
                        </div>
                        <div v-if="(e.route_points?.length ?? 0) >= 2" class="mt-1 text-xs text-orange-300">
                            📍 Rute di peta · {{ routeKm(e.route_points).toFixed(1) }} km
                            {{ e.id === activeEventId ? '(ditampilkan)' : '(ketuk untuk tampilkan)' }}
                        </div>

                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/10">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-amber-300 to-orange-500 transition-all duration-500"
                                :style="{ width: Math.min(100, (e.count / e.max) * 100) + '%' }"
                            />
                        </div>
                        <div class="mt-1 text-xs text-white/60">{{ e.count }}/{{ e.max }} peserta</div>

                        <button
                            v-if="!e.joined"
                            class="jm-primary mt-2"
                            :disabled="e.count >= e.max"
                            @click.stop="join(e.id)"
                        >
                            {{ e.count >= e.max ? 'Penuh' : 'Join' }}
                        </button>
                        <button v-else class="jm-ghost mt-2" @click.stop="leave(e.id)">Keluar</button>
                    </div>
                </div>

                <button v-if="!showForm" class="jm-primary mt-4 w-full" @click="showForm = true">
                    + Buat event di sini
                </button>

                <form v-else class="mt-4 space-y-2" @submit.prevent="createEvent">
                    <input v-model="form.title" placeholder="Judul event" class="jm-field" />
                    <label class="block text-xs text-white/60">Waktu mulai</label>
                    <input v-model="form.starts_at" type="datetime-local" class="jm-field" />
                    <div class="flex gap-2">
                        <input v-model="form.distance_km" placeholder="Jarak (km)" class="jm-field" />
                        <input v-model="form.pace" placeholder="Pace (6:00/km)" class="jm-field" />
                    </div>
                    <label class="block text-xs text-white/60">Deskripsi rute</label>
                    <textarea
                        v-model="form.route_desc"
                        rows="3"
                        placeholder="Contoh: Start Downtown Lake, keliling danau 2 putaran, finish di taman"
                        class="jm-field"
                    />

                    <div class="rounded-xl border border-white/10 bg-white/5 p-2">
                        <div class="flex items-center justify-between gap-2 text-xs text-white/70">
                            <span>
                                Rute di peta: {{ form.route_points.length }} titik<template
                                    v-if="form.route_points.length >= 2"
                                > · {{ draftKm.toFixed(1) }} km</template>
                            </span>
                            <button type="button" class="jm-mini" @click="startDrawing">✏️ Gambar</button>
                        </div>
                        <button
                            v-if="form.route_points.length"
                            type="button"
                            class="mt-1 text-xs text-red-300"
                            @click="clearRoute"
                        >
                            Hapus rute
                        </button>
                    </div>

                    <label class="block text-xs text-white/60">Maksimal peserta</label>
                    <input v-model.number="form.max_participants" type="number" min="2" class="jm-field" />
                    <p v-for="(msg, key) in form.errors" :key="key" class="text-xs text-red-400">{{ msg }}</p>
                    <div class="flex gap-2">
                        <button type="submit" :disabled="form.processing" class="jm-primary flex-1">Buat</button>
                        <button type="button" class="jm-ghost" @click="showForm = false; clearRoute()">Batal</button>
                    </div>
                </form>

                <div v-if="selected.deletable" class="mt-4 border-t border-white/10 pt-3">
                    <button class="text-xs text-red-300 hover:text-red-200" @click="deleteSpot">
                        🗑 Hapus spot ini (belum ada peserta)
                    </button>
                </div>
                <p v-else-if="!selected.is_favorite" class="mt-4 text-xs text-white/40">
                    Spot yang punya peserta tidak bisa dihapus.
                </p>
                <p v-else class="mt-4 text-xs text-white/40">Spot favorit tidak bisa dihapus.</p>
                <p v-if="deleteError" class="mt-2 text-xs text-red-400">{{ deleteError }}</p>
            </aside>
        </Transition>
    </div>
</template>

<style>
/* kaca gelap */
.jm-glass {
    background: rgba(15, 23, 42, 0.78);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border: 1px solid rgba(255, 255, 255, 0.12);
    color: #fff;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
}
.jm-btn {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    color: #fff;
    font-size: 16px;
    font-weight: 700;
    transition: background 0.2s, transform 0.15s;
}
.jm-btn:hover { background: rgba(255, 255, 255, 0.15); }
.jm-btn:active { transform: scale(0.92); }
.jm-btn.on { background: #ea580c; }

.jm-field {
    width: 100%;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.15);
    background: rgba(255, 255, 255, 0.08);
    color: #fff;
    padding: 8px 12px;
    font-size: 14px;
    color-scheme: dark;
}
.jm-field::placeholder { color: rgba(255, 255, 255, 0.4); }
.jm-field:focus { outline: 2px solid #f97316; outline-offset: 0; }

.jm-primary {
    border-radius: 12px;
    background: linear-gradient(135deg, #fb923c, #ea580c);
    color: #fff;
    padding: 8px 16px;
    font-size: 14px;
    font-weight: 600;
    transition: transform 0.15s, opacity 0.2s;
}
.jm-primary:hover { transform: translateY(-1px); }
.jm-primary:disabled { opacity: 0.4; }
.jm-ghost {
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.25);
    color: #fff;
    padding: 8px 16px;
    font-size: 14px;
}
.jm-mini {
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.25);
    padding: 4px 10px;
    font-size: 12px;
    color: #fff;
    white-space: nowrap;
}
.jm-mini.accent {
    background: #ea580c;
    border-color: #ea580c;
    font-weight: 700;
}

/* panel meluncur */
.jm-sheet-enter-active,
.jm-sheet-leave-active {
    transition: transform 0.35s cubic-bezier(0.2, 0.8, 0.2, 1), opacity 0.35s;
}
.jm-sheet-enter-from,
.jm-sheet-leave-to { transform: translateY(100%); opacity: 0; }
@media (min-width: 768px) {
    .jm-sheet-enter-from,
    .jm-sheet-leave-to { transform: translateX(100%); }
}

/* label spot */
.jm-spot { cursor: pointer; }
.jm-pill {
    position: relative;
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px 3px 4px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.85);
    border: 1px solid rgba(255, 255, 255, 0.25);
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.4);
    transition: transform 0.2s, background 0.2s;
}
.jm-pill b {
    display: grid;
    place-items: center;
    min-width: 22px;
    height: 22px;
    border-radius: 999px;
    background: linear-gradient(135deg, #fb923c, #ea580c);
    font-size: 12px;
}
.jm-spot.empty .jm-pill b { background: #475569; }
.jm-pill::after {
    content: '';
    position: absolute;
    left: 50%;
    bottom: -5px;
    margin-left: -5px;
    border: 5px solid transparent;
    border-bottom: 0;
    border-top-color: rgba(15, 23, 42, 0.85);
}
.jm-spot:hover .jm-pill,
.jm-spot.is-selected .jm-pill { transform: translateY(-3px) scale(1.06); }
.jm-spot.is-selected .jm-pill { background: #ea580c; }

/* penanda start / finish rute */
.jm-flag {
    padding: 2px 8px;
    border-radius: 999px;
    color: #fff;
    font-size: 11px;
    font-weight: 800;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.4);
    pointer-events: none;
}
.jm-flag.start { background: #16a34a; border: 1px solid #fff; }
.jm-flag.end { background: #0f172a; border: 1px solid #fff; font-size: 14px; }
</style>