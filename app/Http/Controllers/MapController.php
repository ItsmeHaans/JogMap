<?php

namespace App\Http\Controllers;

use App\Models\RunEvent;
use App\Models\Spot;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class MapController extends Controller
{
    public function index(Request $request)
{
    $userId = $request->user()->id;

    // spot yang pernah punya peserta (event lama maupun baru)
    $busySpotIds = DB::table('run_event_user')
        ->join('run_events', 'run_events.id', '=', 'run_event_user.run_event_id')
        ->pluck('run_events.spot_id')
        ->unique()
        ->all();

    $spots = Spot::with(['runEvents' => function ($q) {
        $q->where('starts_at', '>=', now())
          ->orderBy('starts_at')
          ->with(['host:id,name', 'participants:id']);
    }])->get()->map(fn ($s) => [
        'id' => $s->id,
        'name' => $s->name,
        'description' => $s->description,
        'lat' => (float) $s->lat,
        'lng' => (float) $s->lng,
        'is_favorite' => (bool) $s->is_favorite,
        'deletable' => ! $s->is_favorite && ! in_array($s->id, $busySpotIds),
        'events' => $s->runEvents->map(fn ($e) => [
            'id' => $e->id,
            'title' => $e->title,
            'starts_at' => $e->starts_at->format('D, d M Y H:i'),
            'distance_km' => $e->distance_km,
            'pace' => $e->pace,
            'route_desc' => $e->route_desc,
            'route_points' => $e->route_points ?? [],
            'max' => $e->max_participants,
            'host' => $e->host->name,
            'count' => $e->participants->count(),
            'joined' => $e->participants->contains('id', $userId),
        ])->values(),
    ]);

    return Inertia::render('Map', ['spots' => $spots]);
}

    public function store(Request $request)
    {
        $data = $request->validate([
            'spot_id' => ['required', 'exists:spots,id'],
            'title' => ['required', 'string', 'max:100'],
            'starts_at' => ['required', 'date', 'after:now'],
            'distance_km' => ['nullable', 'numeric', 'min:0.5', 'max:100'],
            'route_desc' => ['nullable', 'string', 'max:500'],
            'pace' => ['nullable', 'string', 'max:20'],
            'max_participants' => ['required', 'integer', 'min:2', 'max:500'],
            'route_points' => ['nullable', 'array', 'max:30'],
'route_points.*' => ['array', 'size:2'],
'route_points.*.0' => ['numeric', 'between:106.61,106.70'],
'route_points.*.1' => ['numeric', 'between:-6.26,-6.19'],
        ]);

        $event = RunEvent::create($data + ['host_id' => $request->user()->id]);
        $event->participants()->attach($request->user()->id); // host otomatis ikut

        return back();
    }

    public function join(Request $request, RunEvent $runEvent)
    {
        if ($runEvent->participants()->count() >= $runEvent->max_participants) {
            return back()->withErrors(['event' => 'Event sudah penuh.']);
        }

        $runEvent->participants()->syncWithoutDetaching([$request->user()->id]);

        return back();
    }

    public function leave(Request $request, RunEvent $runEvent)
    {
        $runEvent->participants()->detach($request->user()->id);

        return back();
    }
    public function storeSpot(Request $request)
{
    $data = $request->validate([
        'name' => ['required', 'string', 'max:60'],
        'description' => ['nullable', 'string', 'max:200'],
        'lat' => ['required', 'numeric', 'between:-6.26,-6.19'],
        'lng' => ['required', 'numeric', 'between:106.61,106.70'],
    ]);

    Spot::create($data);

    return back();
}
public function destroySpot(Spot $spot)
{
    if ($spot->is_favorite) {
        return back()->withErrors(['spot' => 'Spot favorit tidak bisa dihapus.']);
    }

    $hasPeople = DB::table('run_event_user')
        ->join('run_events', 'run_events.id', '=', 'run_event_user.run_event_id')
        ->where('run_events.spot_id', $spot->id)
        ->exists();

    if ($hasPeople) {
        return back()->withErrors(['spot' => 'Spot ini punya peserta, tidak bisa dihapus.']);
    }

    $spot->delete();

    return back();
}
}