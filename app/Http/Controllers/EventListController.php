<?php

namespace App\Http\Controllers;

use App\Models\RunEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class EventListController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $userId = $user->id;

        $events = RunEvent::where('starts_at', '>=', now())
            ->with(['spot:id,name', 'host:id,name', 'participants:id'])
            ->orderBy('starts_at')
            ->get()
            ->map(fn ($e) => [
                'id' => $e->id,
                'title' => $e->title,
                'spot_id' => $e->spot_id,
                'spot' => $e->spot->name,
                'date' => $e->starts_at->isToday()
                    ? 'Hari ini'
                    : ($e->starts_at->isTomorrow() ? 'Besok' : $e->starts_at->format('D, d M')),
                'time' => $e->starts_at->format('H:i'),
                'distance_km' => $e->distance_km,
                'pace' => $e->pace,
                'route_desc' => $e->route_desc,
                'host' => $e->host->name,
                'is_host' => $e->host_id === $userId,
                'count' => $e->participants->count(),
                'max' => $e->max_participants,
                'joined' => $e->participants->contains('id', $userId),
            ])
            ->values();

        // peringkat (aturan XP sama dengan halaman profil)
        $joined = DB::table('run_event_user')
            ->select('user_id', DB::raw('COUNT(*) as c'))
            ->groupBy('user_id')
            ->pluck('c', 'user_id');

        $hosted = DB::table('run_events')
            ->select('host_id', DB::raw('COUNT(*) as c'))
            ->groupBy('host_id')
            ->pluck('c', 'host_id');

        $ranked = User::select('id', 'name')->get()
            ->map(function ($u) use ($joined, $hosted) {
                $xp = (int) ($joined[$u->id] ?? 0) * 10 + (int) ($hosted[$u->id] ?? 0) * 25;

                return ['id' => $u->id, 'name' => $u->name, 'xp' => $xp, 'level' => intdiv($xp, 100) + 1];
            })
            ->sortByDesc('xp')
            ->values();

        $meRow = $ranked->firstWhere('id', $userId);
        $rank = $ranked->search(fn ($r) => $r['id'] === $userId);

        $busy = $events->groupBy('spot_id')
            ->map(fn ($g) => [
                'id' => $g->first()['spot_id'],
                'name' => $g->first()['spot'],
                'people' => $g->sum('count'),
                'events' => $g->count(),
            ])
            ->sortByDesc('people')
            ->values()
            ->take(4);

        return Inertia::render('Events', [
            'events' => $events,
            'me' => [
                'name' => $user->name,
                'level' => $meRow['level'],
                'xp' => $meRow['xp'],
                'xpInLevel' => $meRow['xp'] % 100,
                'rank' => $rank === false ? $ranked->count() : $rank + 1,
                'total' => $ranked->count(),
            ],
            'busy' => $busy,
            'top' => $ranked->where('xp', '>', 0)->take(5)->values(),
            'nextMine' => $events->first(fn ($e) => $e['joined']),
        ]);
    }

    public function destroy(Request $request, RunEvent $runEvent)
    {
        abort_unless($runEvent->host_id === $request->user()->id, 403);

        $hasOthers = $runEvent->participants()
            ->where('users.id', '!=', $runEvent->host_id)
            ->exists();

        if ($hasOthers) {
            return back()->withErrors(['event' => 'Event ini sudah punya peserta lain, tidak bisa dibatalkan.']);
        }

        $runEvent->delete();

        return back();
    }
}