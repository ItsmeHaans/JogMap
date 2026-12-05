# 🏃 JogMap

**Find running partners and join jogging events on an interactive 3D map of Alam Sutera.**

JogMap is a map-first community app for joggers. Instead of scrolling through lists of cards, you explore an open-world style 3D map: tap a spot, see who is running there, create an event with a drawn route, and watch little 3D runners gather as more people join.

## Features

- **Interactive 3D map** of Alam Sutera with rotate, tilt, zoom and auto-orbit controls
- **Day / night themes** with sky and fog (defaults to the time of day on your device)
- **Animated 3D runners**: every participant becomes a runner jogging around the spot, or along the event route when one is selected
- **Spots**: favorite spots are protected from deletion, and any other spot can be deleted while nobody has joined an event there
- **Add spots straight from the map**: click anywhere, then press "+ Spot di sini"
- **Events**: title, time, distance, pace, route description and max participants
- **Route drawing**: click points on the map, the distance is calculated automatically, and the route is shown with START / finish flags
- **Join / leave** events, with live updates (auto-refresh every 8 seconds)
- **Event list dashboard**: a minimalist list with search, filters (all / joined / mine), cancel your own events, plus a sidebar with your level, next run, busiest spots and top runners
- **Profile and XP**: level, badges and upcoming events
- **Leaderboard**
- **Custom animated login and register pages**
- Responsive layout (bottom sheet on mobile, side panel on desktop)

### XP rules

| Action | XP |
| --- | --- |
| Join an event | +10 |
| Host an event | +25 |
| Level up | every 100 XP |

## Tech stack

- **Backend:** Laravel 13, PHP 8.4+
- **Frontend:** Vue 3, Inertia.js, Tailwind CSS 4, Vite
- **Map:** MapLibre GL JS with free OpenFreeMap vector tiles (no API key)
- **Database:** SQLite (zero setup)

Everything used here is free and runs locally.

## Requirements

- PHP **8.4 or newer**
- [Composer](https://getcomposer.org/)
- [Node.js](https://nodejs.org/) (current LTS) and npm
- Internet access (map tiles, and the optional spot import)

## Getting started

```bash
git clone https://github.com/ItsmeHaans/jogmap.git
cd jogmap

composer install
npm install

cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate

touch database/database.sqlite   # Windows: New-Item database\database.sqlite -ItemType File
php artisan migrate
```

Set the timezone in `.env` so event times are correct:

```env
APP_TIMEZONE=Asia/Jakarta
```

### Load the spots

Import parks, tracks and sports facilities in Alam Sutera from OpenStreetMap, then mark the favorites:

```bash
php artisan spots:import
php artisan spots:favorites
```

Useful options: `php artisan spots:import --limit=80` imports more spots. Both commands are safe to run more than once.

### Run the app

```bash
composer dev
```

Then open <http://localhost:8000>, register an account, and you will land on the map.

## Testing on your phone

The Vite dev server points to `localhost`, which a phone cannot reach. Build the assets and serve the app on your network instead:

```bash
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

Find your computer's IP address (`ipconfig` on Windows), make sure the phone is on the same Wi-Fi, and open `http://YOUR-IP:8000`. Run `npm run build` again after every code change.

## Project structure

| Path | What it does |
| --- | --- |
| `app/Http/Controllers/MapController.php` | Map data, events, join / leave, spots |
| `app/Http/Controllers/EventListController.php` | Event list dashboard and cancel event |
| `app/Http/Controllers/JourneyController.php` | Profile, XP, badges and leaderboard |
| `app/Console/Commands/ImportSpots.php` | Imports spots from OpenStreetMap |
| `app/Console/Commands/PinFavoriteSpots.php` | Marks favorite (undeletable) spots |
| `resources/js/pages/Map.vue` | The 3D map, runners, route drawing and panels |
| `resources/js/pages/Events.vue` | Event list dashboard |
| `resources/js/pages/Me.vue` / `Leaderboard.vue` | Profile and leaderboard |
| `resources/js/components/AuthShell.vue` | Animated shell for the auth pages |
| `public/maplibre/` | MapLibre worker files (required for the map to render) |

## Troubleshooting

- **`Your Composer dependencies require a PHP version >= 8.4.0`**: the terminal is using an older PHP (for example the one from XAMPP). Put the PHP 8.4 folder first in your `PATH`, then check with `php -v`.
- **`cURL error 60` while importing spots (Windows)**: PHP has no CA certificates configured. Download `cacert.pem` from <https://curl.se/ca/cacert.pem> and set `curl.cainfo` and `openssl.cafile` in `php.ini`.
- **Blank map and "Worker failed to load"**: the MapLibre worker files are missing from `public/maplibre/`. After `npm install`, copy `maplibre-gl-worker.mjs` and `maplibre-gl-shared.mjs` from `node_modules/maplibre-gl/dist/` into `public/maplibre/`.
- **Wrong event times**: set `APP_TIMEZONE=Asia/Jakarta` in `.env` and restart the server.

## Data and credits

- Map data © [OpenStreetMap](https://www.openstreetmap.org/copyright) contributors
- Vector tiles by [OpenFreeMap](https://openfreemap.org/), data from [OpenMapTiles](https://openmaptiles.org/)
- Map rendering by [MapLibre GL JS](https://maplibre.org/)

The map attribution shown in the bottom-right corner is required, please keep it.

## Roadmap

- Demo data seeder for presentations
- Chat inside events
- Notifications and ride history

## License

Built for educational purposes.
