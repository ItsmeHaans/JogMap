<?php

namespace App\Http\Controllers;

use App\Models\RunEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class JourneyController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $joined = RunEvent::whereHas('participants', fn ($q) => $q->where('users.id', $user->id))
            ->with('spot:id,name')
            ->withCount('participants')
            ->orderBy('starts_at')
            ->get();

        $joinedCount = $joined->count();
        $hostedCount = RunEvent::where('host_id', $user->id)->count();

        $xp = $joinedCount * 10 + $hostedCount * 25;

        $upcoming = $joined
            ->filter(fn ($e) => $e->starts_at->isFuture())
            ->values()
            ->map(fn ($e) => [
                'id' => $e->id,
                'title' => $e->title,
                'spot' => $e->spot->name,
                'starts_at' => $e->starts_at->format('D, d M Y H:i'),
                'count' => $e->participants_count,
                'max' => $e->max_participants,
                'host' => $e->host_id === $user->id,
            ]);

        $badges = [
            ['key' => 'first', 'name' => 'Langkah Pertama', 'desc' => 'Ikut 1 event', 'icon' => '👟', 'unlocked' => $joinedCount >= 1],
            ['key' => 'host', 'name' => 'Tuan Rumah', 'desc' => 'Buat 1 event', 'icon' => '🏠', 'unlocked' => $hostedCount >= 1],
            ['key' => 'regular', 'name' => 'Rajin Lari', 'desc' => 'Ikut 5 event', 'icon' => '🔥', 'unlocked' => $joinedCount >= 5],
            ['key' => 'community', 'name' => 'Penjaga Komunitas', 'desc' => 'Buat 3 event', 'icon' => '🏅', 'unlocked' => $hostedCount >= 3],
        ];

        return Inertia::render('Me', [
            'userName' => $user->name,
            'level' => intdiv($xp, 100) + 1,
            'xp' => $xp,
            'xpInLevel' => $xp % 100,
            'joinedCount' => $joinedCount,
            'hostedCount' => $hostedCount,
            'upcoming' => $upcoming,
            'badges' => $badges,
        ]);
    }
    public function leaderboard(Request $request)
{
    $joined = DB::table('run_event_user')
        ->select('user_id', DB::raw('COUNT(*) as c'))
        ->groupBy('user_id')
        ->pluck('c', 'user_id');

    $hosted = DB::table('run_events')
        ->select('host_id', DB::raw('COUNT(*) as c'))
        ->groupBy('host_id')
        ->pluck('c', 'host_id');

    $all = User::select('id', 'name')->get()
        ->map(function ($u) use ($joined, $hosted) {
            $j = (int) ($joined[$u->id] ?? 0);
            $h = (int) ($hosted[$u->id] ?? 0);
            $xp = $j * 10 + $h * 25; // aturan XP sama dengan halaman profil

            return [
                'id' => $u->id,
                'name' => $u->name,
                'xp' => $xp,
                'level' => intdiv($xp, 100) + 1,
                'joined' => $j,
                'hosted' => $h,
            ];
        })
        ->sortByDesc('xp')
        ->values()
        ->map(fn ($row, $i) => $row + ['rank' => $i + 1]);

    $meId = $request->user()->id;

    return Inertia::render('Leaderboard', [
        'top' => $all->where('xp', '>', 0)->take(20)->values(),
        'me' => $all->firstWhere('id', $meId),
        'meId' => $meId,
    ]);
}
}