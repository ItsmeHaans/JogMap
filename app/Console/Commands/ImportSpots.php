<?php

namespace App\Console\Commands;

use App\Models\Spot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ImportSpots extends Command
{
    protected $signature = 'spots:import {--limit=40 : Maksimal spot yang diimpor}';
    protected $description = 'Impor taman & fasilitas olahraga Alam Sutera dari OpenStreetMap';

    public function handle(): int
    {
        // [prioritas, deskripsi]
        $types = [
            'park'          => [1, 'Taman: cocok untuk jogging santai dan pemanasan.'],
            'track'         => [2, 'Lintasan lari.'],
            'stadium'       => [3, 'Stadion: bisa untuk interval dan sprint.'],
            'sports_centre' => [4, 'Pusat olahraga.'],
            'pitch'         => [5, 'Lapangan olahraga.'],
            'garden'        => [6, 'Taman kota.'],
            'fitness_centre'=> [7, 'Pusat kebugaran.'],
            'playground'    => [8, 'Area bermain.'],
        ];

        $filter = '["leisure"~"^(park|track|stadium|sports_centre|pitch|garden|fitness_centre|playground)$"]["name"]';
        $query = "[out:json][timeout:40][bbox:-6.25,106.62,-6.20,106.69];(node{$filter};way{$filter};);out center tags;";

        $response = Http::withHeaders(['User-Agent' => 'jogmap-student-project/1.0'])
            ->timeout(60)
            ->asForm()
            ->post('https://overpass-api.de/api/interpreter', ['data' => $query]);

        if ($response->failed()) {
            $this->error('Gagal mengambil data: HTTP '.$response->status());
            return self::FAILURE;
        }

        $existing = Spot::pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $found = [];

        foreach ($response->json('elements', []) as $el) {
            $tags = $el['tags'] ?? [];
            $name = trim($tags['name'] ?? '');
            $type = $tags['leisure'] ?? null;
            $lat = $el['lat'] ?? $el['center']['lat'] ?? null;
            $lng = $el['lon'] ?? $el['center']['lon'] ?? null;

            if ($name === '' || ! isset($types[$type]) || $lat === null || $lng === null) {
                continue;
            }

            $key = mb_strtolower($name);
            if (in_array($key, $existing, true) || isset($found[$key])) {
                continue;
            }

            $found[$key] = compact('name', 'type', 'lat', 'lng');
        }

        usort($found, fn ($a, $b) => $types[$a['type']][0] <=> $types[$b['type']][0]);
        $found = array_slice($found, 0, (int) $this->option('limit'));

        foreach ($found as $f) {
            Spot::create([
                'name' => $f['name'],
                'description' => $types[$f['type']][1],
                'lat' => $f['lat'],
                'lng' => $f['lng'],
            ]);
        }

        $this->info(count($found).' spot baru ditambahkan.');
        return self::SUCCESS;
    }
}