<?php

namespace App\Console\Commands;

use App\Models\Spot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class PinFavoriteSpots extends Command
{
    protected $signature = 'spots:favorites';
    protected $description = 'Tandai spot favorit (tidak bisa dihapus). Kalau belum ada, ambil dari OpenStreetMap.';

    // nama yang dicari => deskripsi kalau spot harus dibuat baru
    private const FAVORITES = [
        'Downtown Lake' => 'Jogging keliling danau, titik start favorit.',
        'Taman Kepik' => 'Taman hijau untuk pemanasan dan lari santai.',
        'Escala Park' => 'Taman terbuka untuk jogging pagi.',
        'PLAYCE' => 'Area aktif dengan banyak kegiatan olahraga.',
        'Alam Sutera Town Center' => 'Pusat kawasan, mudah dijangkau untuk kumpul.',
    ];

    public function handle(): int
    {
        $missing = [];

        foreach (self::FAVORITES as $keyword => $desc) {
            $spot = Spot::whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($keyword).'%'])->first();

            if ($spot) {
                $spot->update(['is_favorite' => true]);
                $this->info("⭐ Ditandai: {$spot->name}");
            } else {
                $missing[$keyword] = $desc;
            }
        }

        if ($missing) {
            $this->createMissing($missing);
        }

        return self::SUCCESS;
    }

    private function createMissing(array $missing): void
    {
        $regex = implode('|', array_keys($missing));
        $query = "[out:json][timeout:40][bbox:-6.25,106.62,-6.20,106.69];nwr[\"name\"~\"{$regex}\",i];out center tags;";

        $response = Http::withHeaders(['User-Agent' => 'jogmap-student-project/1.0'])
            ->timeout(60)
            ->withoutVerifying()
            ->asForm()
            ->post('https://overpass-api.de/api/interpreter', ['data' => $query]);

        if ($response->failed()) {
            $this->error('Gagal menghubungi OpenStreetMap: HTTP '.$response->status());
            return;
        }

        $elements = $response->json('elements', []);

        foreach ($missing as $keyword => $desc) {
            $best = null;
            $bestScore = 99;

            foreach ($elements as $el) {
                $name = $el['tags']['name'] ?? '';
                $lat = $el['lat'] ?? $el['center']['lat'] ?? null;
                $lng = $el['lon'] ?? $el['center']['lon'] ?? null;

                if ($name === '' || $lat === null || $lng === null) continue;
                if (mb_stripos($name, $keyword) === false) continue;

                // utamakan taman / area terbuka, lalu air, baru yang lain
                $tags = $el['tags'];
                $score = isset($tags['leisure']) ? 0 : (isset($tags['natural']) || isset($tags['water']) ? 1 : 2);

                if ($score < $bestScore) {
                    $bestScore = $score;
                    $best = compact('name', 'lat', 'lng');
                }
            }

            if (! $best) {
                $this->warn("❌ Tidak ketemu di OpenStreetMap: {$keyword} (tambahkan manual lewat peta)");
                continue;
            }

            Spot::create([
                'name' => $best['name'],
                'description' => $desc,
                'lat' => $best['lat'],
                'lng' => $best['lng'],
                'is_favorite' => true,
            ]);
            $this->info("⭐ Dibuat: {$best['name']}");
        }
    }
}