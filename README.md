# Race to the Stars

A story-driven single-page app about human spaceflight, built for the IT110 final project. It walks
through five chapters, from the first Mercury capsules to Artemis, and every photo comes live from the
[NASA Image and Video Library](https://images.nasa.gov). Signed-in users keep a private **Mission Log**
of the photos they save, with a note and a 1–5 star rating.

**Stack:** Laravel 13 · Inertia 3 · Vue 3 (TypeScript) · Tailwind CSS 4 · PostgreSQL (SQLite also works)

The brief's examples use React, but its stack setup allows "React, Vue, or frontend library of your choice"
with Inertia. This project uses Vue 3 through the official Laravel Vue starter kit.

**Repository:** https://github.com/Al741R/Race-to-the-Stars

## The story

| #   | Chapter                     | Years       | Moments (each one is a query to the NASA API)                    |
| --- | --------------------------- | ----------- | ---------------------------------------------------------------- |
| —   | Intro                       | 1959 → now  | Hero photo: _Earthrise_ (Apollo 8)                               |
| 1   | Mercury & Gemini            | 1959 – 1966 | The Mercury Seven · Friendship 7 · Stepping outside · Rendezvous |
| 2   | Apollo                      | 1967 – 1972 | Apollo 8 · Apollo 11 · Apollo 13 · Driving on the Moon           |
| 3   | Space Shuttle               | 1981 – 2011 | STS-1 · Launching Hubble · Liftoff · The final flight            |
| 4   | International Space Station | 1998 – now  | Assembly · Spacewalks · Life on board · Earth from orbit         |
| 5   | Artemis                     | 2019 – next | Artemis I · Space Launch System · Orion · The Artemis II crew    |

The chapters, their narration and their API queries all live in [`config/missions.php`](config/missions.php).

### Why the NASA Image and Video Library

- Every item has a title, date, NASA-written description and mission keywords, so photos can be ordered
  into chapters on a timeline instead of shown as a plain list.
- It covers the whole story, from the late 1950s to Artemis.
- It needs no API key, and its image hosts load on our network. (Our first pick, the Art Institute of
  Chicago API, served images through a service our local network blocked.)

## Features and where to find them

| Requirement                        | Where                                                                                                                          |
| ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| Public API via Laravel HTTP client | [`app/Services/NasaImageService.php`](app/Services/NasaImageService.php)                                                       |
| Caching with a justified TTL       | Search results 6 h, single photos 24 h (`config/services.php` → `nasa`)                                                        |
| Fallback when the API fails        | Cache → live → stale copy → database snapshot (`nasa_photos` table), plus a 60 s cool-down after a failure                     |
| Pagination / lazy loading          | "Load more" on each moment (Inertia merge prop), deferred chapter covers on the intro, `loading="lazy"` images                 |
| Load-time evidence                 | The badge on every gallery and photo shows the source (live / cache / snapshot) and server time in ms                          |
| Narrative structure                | Intro → 5 ordered chapters, chapter "bridges", a timeline rail, scroll reveal and a "lift-off" page entrance                   |
| Auth                               | Laravel Fortify: register, login, logout, password reset, email verification, 2FA, passkeys                                    |
| CRUD linked to API data            | Mission Log: create from a photo page, list, edit note/rating, delete                                                          |
| Users change only their own data   | [`app/Policies/MissionLogPolicy.php`](app/Policies/MissionLogPolicy.php), enforced in `MissionLogController` and form requests |
| Missing API items                  | Log entries are re-checked every 12 h; photos NASA removed are flagged "No longer in NASA's library"                           |
| Validation                         | `StoreMissionLogRequest`, `UpdateMissionLogRequest` (rating 1–5, note ≤ 1000, no duplicates)                                   |

### Cookies, sessions and requests

- **Session:** logging in creates a row in the `sessions` table (`SESSION_DRIVER=database`, 120 minute
  lifetime). The browser only holds an encrypted, HttpOnly session cookie that points to it.
- **CSRF:** Laravel also sets an `XSRF-TOKEN` cookie. Inertia's requests send it back in the
  `X-XSRF-TOKEN` header, and Laravel rejects any form post whose token does not match.
- **Requests:** clicking a link makes Inertia send an XHR request with the `X-Inertia` header. Laravel
  answers with JSON (page component + props) instead of a full HTML page, so the page swaps without a
  reload. The session cookie rides along, which is how the `auth` middleware knows who is asking.
- **Logout:** invalidates the session and regenerates the CSRF token.

To see this in the demo: open DevTools → Application → Cookies (`race-to-the-stars-session` and
`XSRF-TOKEN`), then the Network tab while clicking between chapters (XHR requests with `X-Inertia`).

### How a NASA request flows

```
page request
   │
   ▼
NasaImageService ──► 1. fresh cache hit?          → "cache"     (a few ms)
                     2. call images-api.nasa.gov  → "live"      (saves to cache, stale copy and nasa_photos)
                     3. failed? last good copy    → "stale"
                     4. none? nasa_photos table   → "snapshot"
                     5. nothing at all            → "offline"   (page explains, nothing crashes)
```

Images are never downloaded, proxied or bundled. The browser loads them straight from
`images-assets.nasa.gov`; the app only stores their URLs.

**Why these TTLs:** NASA adds photos to the library rarely and almost never edits old ones. Six hours
keeps search results fresh enough for a story site while making repeat visits instant; a single
photo's metadata is effectively permanent, so 24 hours is safe. The 60 second cool-down stops a slow or
broken API from making every page wait for the full timeout.

## Setup (Windows + Laragon)

Needs PHP 8.3+ (Laragon's PHP 8.4 is fine), Composer, Node 22+, and PostgreSQL (or SQLite).

1. In Laragon, make sure these PHP extensions are on (Menu → PHP → Extensions): `zip`, `pdo_pgsql`,
   `pgsql`, `fileinfo`, `curl`, `openssl`.
2. Clone and install:

    ```bat
    git clone https://github.com/Al741R/Race-to-the-Stars.git
    cd Race-to-the-Stars
    composer install
    npm install
    copy .env.example .env
    php artisan key:generate
    ```

3. Database. For PostgreSQL, create an empty database called `race_to_the_stars` (Laragon → Database,
   or `createdb race_to_the_stars`), then in `.env` switch to the `pgsql` block:

    ```dotenv
    DB_CONNECTION=pgsql
    DB_HOST=127.0.0.1
    DB_PORT=5432
    DB_DATABASE=race_to_the_stars
    DB_USERNAME=postgres
    DB_PASSWORD=your-password
    ```

    For SQLite instead, leave `DB_CONNECTION=sqlite` and run `type nul > database\database.sqlite`.

4. Create the tables and the demo data:

    ```bat
    php artisan migrate --seed
    ```

5. Run it:

    ```bat
    composer run dev
    ```

    Open http://localhost:8000. Demo login: **demo@example.com** / **password**.

### Check that Laravel can reach NASA

Run this once on the machine you will present from. It should print `200`:

```bat
php artisan tinker --execute="echo Http::get('https://images-api.nasa.gov/search', ['q' => 'apollo 11', 'media_type' => 'image'])->status();"
```

If it prints a `cURL error 60` (SSL certificate problem), PHP has no CA bundle: in Laragon's `php.ini`
set `curl.cainfo` and `openssl.cafile` to `C:\laragon\etc\ssl\cacert.pem`, restart Laragon and try again.

### Refresh the offline snapshot before the demo

The repo ships with a small hand-checked snapshot (2 photos per moment). To store a fuller backup
(12 photos per moment) from the live API:

```bat
php artisan nasa:snapshot
php artisan db:seed --class=NasaSnapshotSeeder
```

Every live page view also saves the photos it showed into the `nasa_photos` table, so clicking through
each chapter once before presenting fills the backup too.

### Measuring load times (for the report)

1. `php artisan cache:clear`, open a chapter: the badge shows **Live from NASA · ~1000 ms**.
2. Reload: the badge shows **From cache · ~2 ms**.
3. To show the fallback, set `NASA_IMAGES_URL=https://invalid.example` in `.env`, run
   `php artisan config:clear` and `php artisan cache:clear`, and reload: **Offline snapshot**. Put the
   URL back afterwards.

The browser's DevTools → Network tab gives the full page timings for the same three cases.

## Tests

```bat
npm run build
php artisan test
```

The tests never call the real API (`Http::preventStrayRequests()`); they fake NASA's responses. They
cover the service (live, cache, stale, snapshot, cool-down, missing photos), the story pages, and the
Mission Log (validation, duplicates, policies, the missing flag, the demo seed).

## Project map

```
app/Services/NasaImageService.php      API client, caching, fallbacks
app/Support/Story.php                  reads config/missions.php
app/Http/Controllers/                  JourneyController, ChapterController, PhotoController, MissionLogController
app/Policies/MissionLogPolicy.php      own-records-only rule
app/Console/Commands/NasaSnapshot.php  php artisan nasa:snapshot
database/data/nasa-snapshot.json       offline backup (text and URLs only)
resources/js/pages/                    Journey, chapters/Show, photos/Show, mission-log/Index, mission-log/Edit
resources/js/components/story/         NasaImage, TimelineRail, PhotoCard, StarRating, ApiBadge
```

## Team

| Member                   | Role                                  |
| ------------------------ | ------------------------------------- |
| Chris Jowil S. Casillano | Project Lead / Quality Assurance Lead |
|                          | Technical Lead (Backend)              |
|                          | Technical Lead (Frontend)             |
|                          | Documentation & Styling Lead          |

## AI tools, templates and borrowed code

- **Claude (Anthropic)** helped plan the story, write and review code (NASA service, Mission Log, Vue
  pages, tests) and draft this README and the report. The team reviewed, ran and tested all of it.
- **[Laravel Vue starter kit](https://github.com/laravel/vue-starter-kit):** project skeleton, Fortify
  auth pages, settings pages, layouts.
- **[shadcn-vue](https://www.shadcn-vue.com)** components (from the starter kit), **Lucide** icons, and
  the **Space Grotesk** font.

## Credits

Photos and metadata: [NASA Image and Video Library](https://images.nasa.gov). NASA does not endorse this
project.
