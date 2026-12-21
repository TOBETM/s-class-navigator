# Prototype UI/UX Restyle Implementation Plan

> **For Hermes:** Use subagent-driven-development skill to implement this plan task-by-task.

**Goal:** Restyle the entire Laravel portal to visually match `/home/tobetm/Downloads/S-Class Navigator(1).html` (dark-navy sidebar shell, Plus Jakarta Sans, KPI cards, dense tables, light+dark themes).

**Architecture:** Port the prototype’s CSS design system (custom properties + semantic classes) into `resources/css/app.css`. Rebuild layouts as a single shell (sidebar + sticky topbar + content). Restyle every Blade view to use `.card` / `.btn` / `.badge` / `.rank` / `.table-wrap` markup. Theme toggle persists `data-theme` on `<html>` via localStorage. Controllers/routes/business logic stay unchanged.

**Tech Stack:** Laravel 13 Blade, Tailwind v4 (kept for rare one-offs; design system CSS loads after and wins), Vite, plain CSS + small `app.js` for theme/burger.

**Source of truth:** Prototype file + extracted CSS at `/tmp/opencode/prototype-full.css` (16.7k chars). ICONS map in prototype JS.

**Decisions (confirmed):**
1. Port prototype CSS design system (not Tailwind-only theme swap)
2. Light + dark theme with moon toggle
3. Restyle **all** screens (~30 blades)

---

## Design tokens (reference — copy into app.css)

```css
:root{
  --bg:#f4f6fb; --glow:#c9d8ff66; --card:#ffffff; --card2:#ffffff; --inset:#f5f7fc; --input:#ffffff;
  --line:#e2e7f1; --line-soft:#edf0f7; --txt:#0f1833; --muted:#5a6785;
  --acc:#2f56e0; --acc-hi:#2442bd; --acc2:#0b8a6a; --on-acc:#ffffff;
  --btn:#eef2fb; --btn-hover:#e0e8f9; --hover:#e9eefb; --row-hover:#f1f5fd;
  --side-a:#111a2e; --side-b:#0c1323; --side-txt:#e9eefb; --side-muted:#8e9bb8; --side-line:#232f4a; --side-hover:#1c2742;
  --navtxt:#c2cfe8; --nav-a:#2f56e0; --nav-b:#2442bd; --top:#f4f6fbe6;
  --ok-bg:#dcf5e8; --ok-ink:#0d6b3f; --ok-line:#9bd8b6;
  --warn-bg:#fdf0d4; --warn-ink:#8a5a06; --warn-line:#ebcb85;
  --bad-bg:#fde3e6; --bad-ink:#a3202f; --bad-line:#f0a8b1;
  --acc-bg:#e3ebff; --acc-ink:#2442bd; --acc-line:#b5c8ff;
  --code:#e9eefb; --scrim:#0f183380; --shadow:#1a2547;
  --font:'Plus Jakarta Sans',ui-sans-serif,system-ui,sans-serif;
  --mono:'IBM Plex Mono',ui-monospace,Menlo,monospace;
  --radius:14px;
  color-scheme:light;
}
:root[data-theme="dark"]{ /* full dark set from prototype lines 26–38 */ }
```

**NAV (from prototype):**
- Admin: summary/chart, master/layers, users/users, events/calendar, requests/inbox, attendance/clock
- Student: home/home, achievements/trophy, trainings/book
- Umum: profile/user
- Pending badge in topbar → `admin.requests.index`

---

### Task 1: Port design-system CSS + fonts

**Objective:** Make `app.css` contain the full prototype stylesheet (tokens, layout, components, responsive) while keeping Tailwind import first.

**Files:**
- Modify: `resources/css/app.css`
- Reference: `/tmp/opencode/prototype-full.css` (or re-extract from prototype HTML)
- Modify: `resources/views/layouts/*.blade.php` (Google Fonts links — done in Task 2)

**Steps:**
1. Replace `resources/css/app.css` with:

```css
@import 'tailwindcss';

@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../storage/framework/views/*.php';

@theme {
  --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
}

/* ===== Prototype design system (after Tailwind so component classes win) ===== */
/* Paste FULL contents of /tmp/opencode/prototype-full.css here */
```

2. Do **not** remove Tailwind — some residual utilities may remain mid-migration.
3. Build: `npm run build` → expect success, no CSS errors.

**Verify:** `grep -c "\-\-acc:" resources/css/app.css` ≥ 2 (light+dark). `npm run build` exits 0.

---

### Task 2: Icon partial + theme/burger JS

**Objective:** Blade-renderable SVG icons and client-side theme toggle + mobile sidebar.

**Files:**
- Create: `resources/views/partials/icon.blade.php`
- Modify: `resources/js/app.js` (currently empty)

**Step 1 — icon partial** (`partials/icon.blade.php`):

```blade
@props(['name'])
<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ [\App\Support\Icons::PATHS[$name] ?? ''] }}"/></svg>
```

**Step 2 — PHP icon map** `app/Support/Icons.php`:

```php
<?php
namespace App\Support;
final class Icons {
    public const PATHS = [
        'chart' => 'M4 20V10M10 20V4M16 20v-7M21 20H3',
        'layers' => 'M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5',
        'users' => 'M16 19v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 17.5V19M10 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7M20 19v-1.5a3.5 3.5 0 0 0-2.5-3.35M15.5 4.2a3.5 3.5 0 0 1 0 6.6',
        'calendar' => 'M4 6.5h16V20H4zM4 10.5h16M8 3.5v4M16 3.5v4',
        'inbox' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8 12.5l3 3 5-6',
        'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3 2',
        'home' => 'M4 11l8-7 8 7M6 9.5V20h12V9.5',
        'trophy' => 'M8 4h8v5a4 4 0 0 1-8 0zM8 6H4.5v1.5A3 3 0 0 0 8 10.5M16 6h3.5v1.5a3 3 0 0 1-3.5 3M12 13v4M8.5 20h7',
        'book' => 'M5 4.5h10a3 3 0 0 1 3 3V20H8a3 3 0 0 1-3-3zM5 17a3 3 0 0 1 3-3h10',
        'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4.5 20a7.5 7.5 0 0 1 15 0',
        'menu' => 'M4 7h16M4 12h16M4 17h16',
        'moon' => 'M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z',
        'compass' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM15.5 8.5l-2 5-5 2 2-5z',
        'check' => 'M5 12.5l4.5 4.5L19 7.5',
        'cross' => 'M6 6l12 12M18 6L6 18',
    ];
}
```

**Step 3 — `resources/js/app.js`:**

```js
const KEY = 'sclass-theme';
function applyTheme(t) {
  document.documentElement.setAttribute('data-theme', t);
}
applyTheme(localStorage.getItem(KEY) || 'light');
document.addEventListener('click', (e) => {
  const t = e.target.closest('[data-action="theme"]');
  if (t) {
    const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    localStorage.setItem(KEY, next);
    applyTheme(next);
  }
  const b = e.target.closest('[data-action="nav-toggle"]');
  if (b) document.getElementById('sidebar')?.classList.toggle('open');
  const s = e.target.closest('[data-action="nav-close"]');
  if (s) document.getElementById('sidebar')?.classList.remove('open');
});
```

**Verify:** `npm run build` OK.

---

### Task 3: Unified shell layouts

**Objective:** One shell layout with dark sidebar + sticky topbar; login/force-password stay bare.

**Files:**
- Create: `resources/views/layouts/shell.blade.php`
- Modify: `resources/views/layouts/admin.blade.php` → thin wrapper OR replace extends on all admin views to shell
- Modify: `resources/views/layouts/student.blade.php`
- Modify: `resources/views/layouts/app.blade.php` (login shell)
- Delete/stop using: `resources/views/layouts/profile.blade.php`
- Modify all admin views: `@section('body')` → `@section('content')`

**Shell skeleton** (`layouts/shell.blade.php`):

```blade
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>@yield('title', 'S-Class Navigator')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script>
    try { var t = localStorage.getItem('sclass-theme'); if (t) document.documentElement.setAttribute('data-theme', t); } catch (e) {}
  </script>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  @stack('scripts')
</head>
<body>
@php
  $u = auth()->user();
  $isAdmin = $u->isAdmin();
  $nav = $isAdmin
    ? [
        ['summary', 'Achievement Summary', 'chart', route('admin.summary'), request()->routeIs('admin.summary')],
        ['master', 'Angkatan & Club', 'layers', route('admin.angkatans.index'), request()->routeIs('admin.angkatans.*', 'admin.clubs.*')],
        ['users', 'Users', 'users', route('admin.users.index'), request()->routeIs('admin.users.*')],
        ['events', 'Event Training', 'calendar', route('admin.events.index'), request()->routeIs('admin.events.*')],
        ['requests', 'Achievement Request', 'inbox', route('admin.requests.index'), request()->routeIs('admin.requests.*', 'admin.achievements.*')],
        ['attendance', 'Attendance', 'clock', route('admin.attendance.index'), request()->routeIs('admin.attendance.*')],
      ]
    : [
        ['home', 'Home', 'home', route('student.home'), request()->routeIs('student.home')],
        ['achievements', 'Achievement', 'trophy', route('student.achievements.index'), request()->routeIs('student.achievements.*')],
        ['trainings', 'Training', 'book', route('student.trainings.index'), request()->routeIs('student.trainings.*')],
      ];
  $pendingCount = $isAdmin ? \App\Models\Achievement::where('state', 'pending')->count() : 0;
@endphp

<div class="shell">
  <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="brand">
      @include('partials.icon', ['name' => 'compass'])
      <div>S-Class <span>Navigator</span><small>{{ $isAdmin ? 'Admin' : 'Mahasiswa' }}</small></div>
    </div>
    <nav>
      <div class="navgroup-label">{{ $isAdmin ? 'Admin' : 'Mahasiswa' }}</div>
      @foreach ($nav as $item)
        <a class="navlink" href="{{ $item[3] }}" @if($item[4]) aria-current="page" @endif>
          @include('partials.icon', ['name' => $item[2]]){{ $item[1] }}
        </a>
      @endforeach
      <div class="navgroup-label">Umum</div>
      <a class="navlink" href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
        @include('partials.icon', ['name' => 'user'])Profil
      </a>
    </nav>
    <div class="side-foot">
      <div class="who">{{ $u->name }}<small>{{ $u->nim }} · {{ $isAdmin ? 'Admin' : 'Mahasiswa' }}</small></div>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn danger block">Logout</button>
      </form>
    </div>
  </aside>
  <div class="scrim" data-action="nav-close"></div>

  <div class="main">
    <header class="topbar">
      <button type="button" class="iconbtn burger" data-action="nav-toggle" aria-label="Buka menu">
        @include('partials.icon', ['name' => 'menu'])
      </button>
      <h1>@yield('page-title', 'S-Class Navigator')</h1>
      @if ($pendingCount > 0)
        <a href="{{ route('admin.requests.index') }}" class="badge warn pillbtn">{{ $pendingCount }} permintaan</a>
      @endif
      <button type="button" class="iconbtn" data-action="theme" aria-label="Ganti tema">
        @include('partials.icon', ['name' => 'moon'])
      </button>
    </header>
    <main class="content" id="main" tabindex="-1">
      @if (session('status'))
        <div class="toast" role="status">{{ session('status') }}</div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
</body>
</html>
```

**Migration for each portal view:**
- `@extends('layouts.admin')` or `layouts.student` → `@extends('layouts.shell')`
- `@section('body')` → `@section('content')`
- Add `@section('page-title', '...')` matching prototype titles (optional; topbar h1 can reuse existing title text)

**profile/edit + profile/password:** extend shell (role-aware nav already in shell). Fix `profile/edit` which currently mixes `layouts.admin` + `@section('content')`.

**login + force-password:** keep `layouts.app`; restyle in Task 4.

**Delete** `layouts/profile.blade.php` after password view points to shell.

**Verify:**
```bash
grep -rn "layouts.admin\|layouts.student\|layouts.profile\|section('body')" resources/views --include='*.blade.php'
# expect: only login/force use layouts.app; everything else layouts.shell; no body sections
php artisan view:cache && php artisan view:clear
```

---

### Task 4: Auth screens (login + force password)

**Objective:** Match prototype `.login-wrap` / `.login-card`.

**Files:**
- Modify: `resources/views/auth/login.blade.php`
- Modify: `resources/views/auth/force-password.blade.php`
- Modify: `resources/views/layouts/app.blade.php` (fonts + theme script)

**login.blade.php structure:**

```blade
@extends('layouts.app')
@section('title', 'Login — S-Class Navigator')
@section('content')
<div class="login-wrap">
  <form method="POST" action="{{ route('login.store') }}" class="login-card">
    <h1>@include('partials.icon', ['name' => 'compass']) S-Class Navigator</h1>
    <p class="muted small" style="margin-bottom:18px">Masuk menggunakan NIM atau email Binus.</p>
    <label for="username">NIM / Email
      <input id="username" name="username" autocomplete="username" required autofocus value="{{ old('username') }}">
    </label>
    @error('username')<div class="form-err" role="alert">{{ $message }}</div>@enderror
    <label for="password">Password
      <input id="password" name="password" type="password" autocomplete="current-password" required>
    </label>
    @error('password')<div class="form-err" role="alert">{{ $message }}</div>@enderror
    @csrf
    <button class="btn primary block mt-14" type="submit">Login</button>
  </form>
</div>
@endsection
```

Same pattern for force-password (no old password field; confirmation fields as now).

**Verify:** curl login page 200; login still works (HTTP smoke Task 9).

---

### Task 5: Restyle admin views (batch A — summary, master, users)

**Objective:** Replace gray/blue Tailwind cards with `.card`, `.kpi`, `.table-wrap`, `.btn`, `.badge`.

**Files:**
- `resources/views/admin/summary/index.blade.php`
- `resources/views/admin/master.blade.php`
- `resources/views/admin/angkatans/edit.blade.php`
- `resources/views/admin/clubs/edit.blade.php`
- `resources/views/admin/users/{index,create,edit,bulk}.blade.php`

**Mapping rules:**

| Old (Tailwind) | New (prototype) |
|---|---|
| `rounded-xl border border-gray-200 bg-white p-5 shadow-sm` | `card` |
| `grid gap-4 sm:grid-cols-2 lg:grid-cols-4` KPI tiles | `grid four` with `card kpi` + `.k` / `.big` |
| `rounded-md bg-blue-600 ... text-white` | `btn primary` |
| `rounded-md border border-gray-300 ...` secondary | `btn` |
| `rounded-md border border-red-200 text-red-600` | `btn danger sm` |
| badge pills (amber/emerald/red) | `badge warn` / `badge ok` / `badge bad` |
| `overflow-x-auto table ...` | `table-wrap > table` |
| `th ... uppercase text-gray-500` | bare `th` (CSS styles it) |
| form inputs `rounded-md border-gray-300` | bare `input`/`select`/`textarea` (CSS styles them) |
| labels `text-sm font-medium` | bare `label` |
| error `text-red-600` | `form-err` |
| empty state | `.empty` |
| ranking rows (home) | `.rank` + `.no` + `.nm` + `.pt` + `top1/top2/top3` + `me` |

**Summary page KPI example:**

```blade
<div class="grid four">
  <div class="card kpi">
    <div class="k">Total Prestasi</div>
    <div class="big">{{ $totalAchievements }}</div>
    <div class="muted small">{{ $totalAchievements }} diterima dari {{ $totalRequests }} total permintaan</div>
  </div>
  <!-- ... 3 more, pending/events as a.kpi -->
</div>
```

**Verify:** `npm run build`; open `/admin/summary` — no `Whoops`; visual: sidebar dark, KPI numbers large.

---

### Task 6: Restyle admin views (batch B — events, requests, attendance)

**Files:**
- `resources/views/admin/events/{index,create,edit,show}.blade.php`
- `resources/views/admin/requests/index.blade.php`
- `resources/views/admin/attendance/{index,show}.blade.php`
- `resources/views/admin/dashboard.blade.php` (if still routed — else leave)

**Special patterns:**
- Clock In/Out toggles: `btn sm` + `badge ok` when open, plain when closed (prototype: `btn '+(open?'ok':'')`)
- Tabs (requests): `.tabs` + `.tab[aria-selected]`
- Request cards: `.card` with state border via `badge ok/bad/warn`
- Attendance detail: `.kv` grid for metrics
- Proof link: normal `a` or `btn sm`

**Verify:** pages 200; reject form still posts; tabs switch.

---

### Task 7: Restyle student views

**Files:**
- `resources/views/student/home/index.blade.php`
- `resources/views/student/achievements/{index,create}.blade.php`
- `resources/views/student/trainings/{index,show,clock-out}.blade.php`

**Patterns:**
- Home greeting + points: `.card` + `.stat` or `.kpi`
- Top 10 / club rank: `.rank` rows (gold/silver/bronze via `top1/top2/top3`, highlight self with `me`)
- Upcoming training: `.dchip` date chip + list row
- Achievement list: `.card` + `.badge` for state
- Training show: `.kv` for event meta; quiz questions `.q` + `.opt` labels; scores `.badge ok`
- Clock-out: `.card` + monospace `textarea` (`.modal textarea.csv` style or class `mono`)

**Verify:** student pages 200; pre-test form still submits.

---

### Task 8: Restyle profile views + polish

**Files:**
- `resources/views/profile/edit.blade.php`
- `resources/views/profile/password.blade.php`
- Ensure `@extends('layouts.shell')` + `@section('content')`
- Optional: `partials/toast` already via session status → `.toast` in shell

**Verify:** profile 200 for admin and student; password change flow still works.

---

### Task 9: Full verification

**Commands (from `laravel/`):**

```bash
npm run build
vendor/bin/pint --dirty --format agent   # only if PHP files touched (Icons.php)
php artisan view:cache && php artisan view:clear
php artisan serve --host=127.0.0.1 --port=8000 &
```

**HTTP smoke (fresh CSRF per request):**

| Check | Expect |
|---|---|
| GET /login | 200, contains `login-card` |
| POST login ADMIN001 | 302 → admin.summary |
| GET admin summary/masters/users/events/requests/attendance | 200, contains `class="sidebar"` |
| GET student home/achievements/trainings | 200, sidebar present |
| GET profile | 200 |
| Theme: page has `data-theme` script; `data-action="theme"` button | present |
| Burger button on topbar | present |
| CSV exports | still `text/csv` attachment |
| Role 403s | unchanged |
| Grep leftover gray/blue primary classes in portal views | minimal / none for cards & primary buttons |

```bash
# leftover utility scan (should be ~0 for card/btn patterns)
grep -rn "rounded-xl border border-gray\|bg-blue-600 px-4" resources/views --include='*.blade.php' | grep -v welcome || true
```

**Visual checklist vs prototype:**
1. Dark navy 250px sidebar, gradient, active nav blue gradient
2. Sticky translucent topbar with h1 + moon toggle
3. Plus Jakarta Sans body, IBM Plex Mono for NIM/scores
4. Light bg `#f4f6fb` with radial glow; cards white radius 14
5. Dark mode: bg `#0a0f1e`, cards `#141e3a` after moon click
6. Mobile ≤860px: sidebar off-canvas + scrim + burger

---

### Task 10: Cleanup

- Remove dead `layouts/profile.blade.php` if unused
- Remove unused dashboard blades if unrouted (optional)
- Confirm `welcome.blade.php` untouched (not part of portal)
- Final `npm run build` + pint + smoke

---

## Out of scope
- Controllers, routes, migrations, scoring logic
- Prototype localStorage seed data / demo account fill buttons (real auth stays)
- Pixel-perfect JS SPA routing (hash routes → real Blade routes)

## Risk notes
- Tailwind preflight vs prototype CSS: design system is imported **after** Tailwind; if a conflict appears, bump specificity or disable conflicting preflight rules — do not fork the prototype CSS ad hoc.
- Section rename `body`→`content` must cover **every** admin view or pages render blank.
- Profile currently extends `layouts.admin` with `content` section — unify carefully in Task 3.
- FOUC on theme: inline head script before Vite CSS.
- `@props(['name'])` requires Blade component or use `@include('partials.icon', ['name'=>...])` with `$name` variable — use include style shown above (no anonymous component needed).

## Execution order
1 → 2 → 3 → 4 → 5 → 6 → 7 → 8 → 9 → 10 (each task commits when done).
