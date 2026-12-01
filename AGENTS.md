# NAPPS Member Schools Platform

Laravel 13 modular monolith for the National Association of Proprietors of
Private Schools: membership and dues, school fees and collections, debt claims,
records, leases, surveys, templates, announcements and a members-only community.

## Stack

PHP 8.4, Laravel 13, Blade + Alpine.js + Tailwind CSS 4 (Vite), MySQL 8 in
production (SQLite for tests/quick local runs). Fortify (2FA, password sign-in)
plus custom phone-OTP sign-in; Spatie permission/activitylog/medialibrary;
Horizon, Reverb, Scout, DomPDF, Laravel Excel; Pest, Larastan, Pint.

## Where things live

- `app/` - shared kernel: org hierarchy (State → Chapter → School), users,
  role assignments, active-role scoping, auth, SMS, UI kit, navigation.
- `modules/{Name}/` - domain modules; conventions in `modules/README.md`.
- `resources/views/components/ui/` - Blade UI kit (`<x-ui.button>`, `<x-ui.card>`,
  `<x-ui.input>`, `<x-ui.stat>`, `<x-ui.modal>`, ...). Layouts in
  `components/layouts/` (`app`, `auth`, `public`).
- `resources/js/motion.js` - `x-reveal`, `x-count-up`, `x-pop` on the native Web
  Animations API (no library download; first-screen content is never hidden).
- `app/Services/Payments/` - gateway-agnostic online payments (Paystack; a
  simulated checkout locally). Modules start them with `PaymentService::start()`
  and record money in a `PaymentConfirmed` listener; never call Paystack directly.
- `App\Support\Dashboard\DashboardWidgets` - modules add cards to role home
  dashboards (fed by their own view composers).
- Money is integer kobo everywhere; `App\Support\Money` formats and parses naira.
- Long text (news, job and event descriptions) is Markdown: edit it with
  `<x-ui.markdown>` (toolbar + server preview), render it with
  `Modules\Announcements\Support\Markdown::render()` (raw HTML stripped,
  unsafe links dropped) inside a `.prose-napps` block.
- Job applicants have no account: they get a reference and a signed status
  link by SMS. Only the employer (the school, for a school's vacancy) sees
  their details and CVs (`JobListingPolicy::reviewApplications`).

## Access model

- A user holds any number of `RoleAssignment`s: a Spatie role + a place in the
  org chain (`national`, `state:{id}`, `chapter:{id}`, `school:{id}`, `personal`).
- `App\Support\Scope\ActiveContext` resolves the active assignment (role switcher
  stores it in the session) and narrows queries: `School` via
  `SchoolVisibilityScope`, school-owned module models via `BelongsToSchool`.
- No authenticated user (console, queue, guest pages) = unrestricted system
  context. Jobs and public controllers must filter explicitly.
- Dotted abilities (`fees.invoices.manage`) resolve against the active role's
  permissions (`PermissionMatrix`). Executives, bursars and secretariat must have
  2FA (`two-factor.required`, part of the `member` middleware group).

## Commands

```sh
php artisan migrate:fresh --seed     # states, placeholder chapters, roles, secretariat (+ demo data locally)
vendor/bin/pest                      # tests
vendor/bin/pint                      # format
vendor/bin/phpstan analyse           # static analysis (level 5)
npm run dev / npm run build
```

On this Windows dev box, OPcache is enabled for the CLI and breaks phar tools;
prefix PHP tools with `php -d opcache.enable_cli=0` if Pint/Composer scripts hang
or fail.

Performance notes:

- `composer run dev` (= `php artisan dev`) runs the web server, one `queue:work`
  and Vite. Horizon and Reverb are skipped where they cannot work (no Redis/pcntl,
  broadcasting not on Reverb) — see `AppServiceProvider::tuneDevCommand()`.
  Restart it after changing job code.
- `php artisan serve` handles one request at a time on Windows (no worker pool),
  so a slow request blocks the page. Laravel Herd (nginx + PHP workers) is much
  faster locally.
- SQLite runs in WAL mode with a 5 s busy timeout (`config/database.php`).
- Deploys: `php artisan optimize` (config, routes, events, views and the Blade
  Icons manifest).
- `resources/js/navigate.js` soft-navigates both shells (`meta[name=napps-shell]`
  is `app` or `public`) and prefetches links on hover; give swappable blocks
  `data-nav-region` plus an `id`.
- The cache only unserialises scalars and arrays (`cache.serializable_classes`
  is false): cache ids, names and counts, never Eloquent models.
- First visits after a pull are slow on Windows because Blade compiles every
  view (~25 s for all of them here); `php artisan view:cache` does it up front.
- Community pages: `SpaceDirectory` memoises spaces per request and
  `prime()`s author profiles in bulk; preload a page's authors before rendering
  post cards. `RoleAssignment::preloadScopeModels()` batch-loads org units.

## Conventions

- User-facing strings go through `__()` (English ships; Hausa, Yoruba, Igbo and
  Pidgin come later as JSON translations).
- Every screen must work at 360 px wide, with touch targets ≥ 44 px, and meet WCAG 2.1 AA.
- Motion: ≤ 300 ms, transform/opacity only, respect `prefers-reduced-motion`.
- Money and records changes are audit-logged.

## Plan

Build plan: `~/.cursor/plans/napps_platform_build_dc6ada49.plan.md` (phases 0-8).
Phases 0 (foundation) and 1 (Membership & dues: MEM-1..3) are done; next is
Phase 2 (Fees & collections + parent portal).
