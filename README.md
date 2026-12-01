# JammoTV Portal

The web portal where JammoTV **staff** and **creators** see how titles are performing and manage
content. It's a Laravel 10 app with **no database of its own**: every figure, including revenue,
comes from the JammoTV streamer API (`jammotv-streamer`), which calculates it. The portal only
displays it.

## Who sees what

Staff and creators are **portal users**, kept in their own table in the API (`portal_user`) and
separate from viewers' streaming accounts. They have their own sign-in, and their tokens don't work
on any streaming endpoint.

| | Admin | Staff | Finance | Creator |
|---|---|---|---|---|
| Dashboard and titles: how titles are watched | ✓ | ✓ | ✓ | own titles only, no repeat views |
| Money: revenue & payouts, creator earnings, splits, the pool | ✓ | — | ✓ | own earnings only, never the pool |
| Who watched each video | ✓ | ✓ | ✓ | — |
| Streamers, their subscriptions, billing & payments (view) | ✓ | ✓ | ✓ | — |
| Add/edit titles, upload artwork, add videos and episodes | ✓ | ✓ | — | — |
| Set a title's revenue split and contract | ✓ | — | — | — |
| Check pending payments with M-Pesa (transaction query) | ✓ | — | ✓ | — |
| Plans: view | ✓ | ✓ | ✓ | — |
| Plans: create, change price or length, retire | ✓ | — | — | — |
| Set the payout pool | ✓ | — | — | — |
| Team, Creators and Roles (add users, change roles, reset passwords, remove access) | ✓ | — | — | — |

Staff can't delete anything: the only removals (taking away a user's access, clearing a pool
override) are admin-only. Finance can only view. There's always at least one active admin.

Every title is owned by one creator. Creators only ever see titles they own. The API enforces
this, and the restrictions above, not just the portal.

## How earnings are calculated (by the API)

1. Only **unique** watch time is paid: each second of a video counts once per viewer.
   Repeat views are recorded and shown, but not paid.
2. A title's **share** of a month = its unique watch hours ÷ unique watch hours of all titles on an
   **active** contract that month.
3. **Content revenue** = share × the month's **pool**. The pool is the month's subscription revenue
   (× `STREAMER_PAYOUT_POOL_PCT`, default 100%), unless staff set it by hand on the Revenue page.
4. The creator gets their split of the content revenue (default **70/30**). The platform keeps the rest.

This is the same model as the old Sinema portal and payout service, which counted
`unique_watched_min` from the `watch_time_event` ledger and split by `percentage_share`. The
difference is that the API now calculates it, in KES, instead of the portal showing percentages.

## Running it

Requirements: PHP 8.1+, Composer, and the streamer API running.

```bash
composer install
cp .env.example .env && php artisan key:generate
# point JAMMO_API_URL in .env at the API, e.g. http://127.0.0.1:8000
php artisan serve --port=8100          # http://127.0.0.1:8100
```

Create the first admin on the API server, then sign in and add everyone else under
**Team** and **Creators**:

```bash
.venv/bin/streamer portal-user you@jammo.tv --role admin --name "Your Name"
```

Viewers' streaming accounts can't sign in to the portal.

In production, serve `public/` with nginx and PHP-FPM, run it over HTTPS, and run
`php artisan config:cache route:cache view:cache`. Sessions are file-based, so on several servers
use a shared session driver such as Redis.

## How it talks to the API

`app/Services/JammoApi.php` signs in with `POST /portal/auth/login` and keeps the portal token in the
**server-side session**; the browser never sees it. The token lasts a working day (8 hours). When the
API stops accepting it (it expired, the user signed out or changed their password, or staff removed
their access), the user is sent back to the sign-in page.

API errors become friendly messages (`app/Exceptions/Handler.php`): a 404 or 403 shows the error page, a failed form goes back with the message, and an unreachable API shows a clear
"can't reach the API" page.

The endpoints it uses are documented in the API repo, `docs/API.md` → *Portal: creators,
analytics and revenue*.

## Tests

```bash
php artisan test
```

The tests fake the API. They cover:

- signing in and out;
- an ended sign-in going back to the login page;
- creators never seeing the pool, and being blocked from editing, uploads, videos, the pool, staff pages and other creators' titles;
- an API outage;
- setting the pool, adding a creator, and changing a password.

The revenue maths itself is tested in the API (`tests/test_portal.py`).
