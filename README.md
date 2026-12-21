# S-Class Navigator

Role-based portal for **Admin** and **Student** (`mahasiswa`) workflows: cohorts (`angkatan`), study/interest clubs, training events with pre/post-tests and clock-in/out attendance, and achievement submissions with admin review and point leaderboards.

Built with **Laravel 13** + **PostgreSQL** (SQLite also works), server-side session auth, and a prototype-matched UI (dark navy sidebar, light/dark theme).

---

## Features

### Admin
- **Achievement Summary** — KPI cards, capaian breakdown, pending queue, student/club rankings, Excel export
- **Angkatan & Club** — master data scoped per cohort; duplicate-name checks; cascade-delete warnings with affected counts
- **Users** — single create/edit, password reset (back to NIM + forced change), bulk CSV-style line import (all-or-nothing)
- **Event Training** — schedule events; toggle Clock In / Clock Out; manage quiz questions (4 options, one correct)
- **Achievement Request** — accept/reject with suggested points; **any point override or reject requires a non-empty note**
- **Attendance** — per-student averages and detail; Excel export

### Student
- **Home** — personal points & rank, Top 10, club ranking, upcoming training
- **Achievement** — submit/resubmit with proof file (PDF/JPG/PNG, max 2 MB); tabs for pending/accepted/rejected
- **Training** — clock in → pre-test → (admin opens clock out) → post-test → feedback → clock-out form; answer review only after post-test
- **Profile** — edit name/email; change password (old password required)

### Cross-cutting
- Login with **NIM or email**
- Forced password change on first login (`must_change_password`)
- Role guards (`admin` / `student`) — wrong role → **403**
- Light + dark theme (moon toggle, persisted in `localStorage`)
- Responsive shell (off-canvas sidebar on mobile)

---

## Tech stack

| Layer | Choice |
|--------|--------|
| Framework | Laravel ^13 (PHP ^8.3) |
| Database | PostgreSQL (dev) or SQLite |
| Auth | Session + Blade, server-side hashing |
| Frontend | Blade + Vite 8, design-system CSS (Plus Jakarta Sans / IBM Plex Mono) |
| Code style | Laravel Pint |
| Architecture | Thin controllers → `app/Domain/...` services |

---

## Requirements

- PHP 8.3+ (extensions: `pdo`, `mbstring`, etc.)
- Composer
- Node.js 18+ & npm
- PostgreSQL 14+ **or** SQLite

---

## Quick start

```bash
# 1. Install PHP deps
composer install

# 2. Env
cp .env.example .env
php artisan key:generate

# 3. Database — pick one

## Option A: SQLite (zero config)
# In .env set:
#   DB_CONNECTION=sqlite
# touch database/database.sqlite

## Option B: PostgreSQL
#   DB_CONNECTION=pgsql
#   DB_HOST=127.0.0.1
#   DB_PORT=5432
#   DB_DATABASE=sclass_navigator
#   DB_USERNAME=your_user
#   DB_PASSWORD=your_password

# 4. Migrate + demo data
php artisan migrate:fresh --seed

# 5. Assets
npm install
npm run build          # or: npm run dev

# 6. Serve
php artisan serve      # http://127.0.0.1:8000
```

`composer run setup` also installs, copies `.env`, and generates the app key if you prefer the scripted path.

---

## Demo accounts

Seeded by `DatabaseSeeder`:

| Role | NIM | Password | Notes |
|------|-----|----------|--------|
| Admin | `ADMIN001` | `Admin@123456` | Ready to use |
| Student (force-change flow) | `2540001` | `2540001` | Must change password on first login |
| Student (ready) | `2540002` | `2540002` | Ready to use |

Also seeded: 2 angkatans, 4 clubs, 4 training events, 6 achievements, sample attendance/feedback.

---

## Domain rules

### Roles
- **admin** — manages master data, users, events/quizzes, achievement review, attendance
- **student** — rankings, achievements, training flow for their club’s events

### Training flow
1. Admin opens **Clock In** → student clocks in → **pre-test** (score 0–100, snapshot on attendance)
2. Admin opens **Clock Out** → closes Clock In and opens **post-test**
3. After post-test: **feedback** (5× 1–6 scales + free text) → **clock-out JSON form**
4. Answer review/explanations only **after** post-test is submitted
5. Editing/deleting questions after submissions does **not** recalculate past scores
6. Questions are **shuffled per student**; answers keyed by question id

### Achievement scoring

Base points × scale multiplier (applies to `competition` and `paper`; `product` is always ×1):

| Category | Status → base points |
|----------|----------------------|
| `competition` | partisipan 3 · semifinalis 6 · finalis 10 · juara 3 15 · juara 2 20 · juara 1 25 · others 3 |
| `paper` | submitted 5 · accepted 15 · presented 25 |
| `product` | draft 5 · selesai 12 · dirilis 25 |

| Scale | Multiplier |
|-------|------------|
| `internal` | ×1 |
| `nasional` | ×2 |
| `internasional` | ×3 |

- Admin may override suggested points, but **override requires a non-empty note**
- **Reject requires a non-empty note**
- Leaderboards sum **accepted** points only (competition ranking: ties share rank)

### Cascading deletes
- `angkatan` → its clubs and events
- `club` → its student users and events
- `user` → their attendance and achievements
- `event` → its attendance records

Delete confirmations show affected counts (`CascadeImpact`).

---

## Project structure

```
laravel/
├── app/
│   ├── Domain/                 # Business logic (no HTTP)
│   │   ├── Achievement/        # AchievementFields, AchievementScoring
│   │   ├── Attendance/         # AttendanceSummary
│   │   ├── Master/             # CascadeImpact
│   │   ├── Ranking/            # StudentRanking
│   │   ├── Training/           # QuestionShuffle
│   │   └── User/               # BulkImport
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/          # summary, master, users, events, requests, attendance
│   │   │   ├── Auth/           # login, force password
│   │   │   └── Student/        # home, achievements, trainings
│   │   └── Middleware/         # EnsureRole, EnsureMustChangePassword, …
│   ├── Models/                 # Eloquent models
│   └── Support/Icons.php       # SVG paths for shell icons
├── database/
│   ├── migrations/             # 13 migrations (incl. domain fields, feedback, clock-out)
│   └── seeders/DatabaseSeeder.php
├── resources/
│   ├── css/app.css             # Prototype design system (light + dark)
│   ├── js/app.js               # Theme toggle + mobile nav
│   └── views/
│       ├── layouts/shell.blade.php   # Sidebar + topbar portal shell
│       ├── layouts/app.blade.php     # Bare auth pages
│       ├── partials/icon.blade.php
│       ├── admin/  student/  profile/  auth/
└── routes/web.php              # 65 routes
```

---

## Routes (overview)

| Area | Path prefix | Middleware |
|------|-------------|------------|
| Guest | `/login`, `/` | guest |
| Force change | `/password/change` | auth, must_change |
| Admin | `/admin/*` | auth, password.not_required, role:admin |
| Student | `/student/*` | auth, password.not_required, role:student |
| Profile | `/profile`, `/profile/password` | auth, password.not_required |
| Logout | `POST /logout` | auth |

Full list: `php artisan route:list --except-vendor`

---

## UI

- Design system ported from the original single-file prototype: CSS custom properties, `.card` / `.btn` / `.badge` / `.rank` / `.table-wrap` / `.kpi`
- Fonts: **Plus Jakarta Sans** + **IBM Plex Mono** (Google Fonts)
- Theme: `data-theme="dark"` on `<html>`, stored under `sclass-theme` in `localStorage`
- After changing CSS/JS: `npm run build` (or run `npm run dev` while developing)

---

## Verification

```bash
vendor/bin/pint --dirty --format agent   # style
php artisan view:cache && php artisan view:clear
npm run build
php artisan test                         # PHPUnit (skeleton examples included)
```

Manual smoke: log in as each role, open every nav page, toggle theme, export Excel files, run the training clock-in → pre-test → clock-out → post-test → feedback flow.

---

## Security notes

- Passwords: server-side bcrypt only; never trust client-side hashes
- Session driver: `database` (see `SESSION_*` in `.env`)
- Uploads: proof files validated (mime + 2 MB) and stored on disk, not in session
- CSRF on all mutating forms; role middleware aborts 403 on mismatch
- `.env` is gitignored — never commit secrets

---

## License

Private project. All rights reserved unless otherwise noted.
