# Bumpa Achievements & Cashback API

Event-driven backend for the customer-segmentation feature described in the assessment brief:
every purchase can unlock an **achievement**, sets of achievements unlock **badges**, and every
badge earned triggers an automatic **300 Naira Paystack cashback** to the customer.

Built with Laravel 11, MySQL, and Paystack's Transfer API, containerized with Docker Compose.

## Design choices

### Why two different event mechanisms, not one

`AchievementUnlocked` and `BadgeUnlocked` are domain events (they describe something that
happened to the user's achievement/badge state). `EvaluateAchievementsOnPurchase` -- the listener
that unlocks achievements and fires these events -- runs **synchronously, in-process, inside the
same DB transaction as the purchase write** (see `PurchaseController::store`). That's deliberate:
a purchase and the achievement/badge state it earns must never be allowed to drift out of sync.
If anything fails partway through, the whole transaction rolls back and nothing is left
half-unlocked.

The Paystack cashback triggered by `BadgeUnlocked`, on the other hand, is handled by
`DispatchCashbackPayout`, which **implements `ShouldQueue`**. A real bank transfer is external,
non-transactional, and can be slow or fail transiently -- it has no business blocking the API
response or living inside the same transaction as the purchase/achievement writes. It's queued
instead, with retry/backoff (`$tries = 3`, `$backoff = [10, 30, 60]`) and `$afterCommit = true` so
it's only ever attempted once the purchase/achievement/badge state has actually committed.

The queue uses Laravel's `database` driver rather than Redis -- for a system this size that's one
less moving part (no separate broker container) with no real downside; swapping to Redis later is
a one-line config change if throughput ever demands it.

### Idempotency

The `payouts` table has a unique constraint on `(user_id, badge_id)`. `DispatchCashbackPayout` uses
`Payout::firstOrCreate(...)` keyed on that pair: if `BadgeUnlocked` is ever dispatched twice for the
same badge (a retry, a replay, a bug elsewhere), the second attempt finds the existing row and
returns immediately instead of paying the user twice. The same pattern (`whereNotIn` + a unique DB
constraint as a backstop) protects achievement/badge unlocking itself.

### Achievement/badge catalog

The brief only specifies two example achievements ("First Purchase", "5 Purchases") and one
implied badge ("Advanced", earned at 8 total achievements per the brief's own worked example: 5
unlocked + 3 more). The seeded catalog (`database/seeders/AchievementBadgeSeeder.php`):

| Achievement (group: `purchases`) | Threshold |
|---|---|
| First Purchase | 1 |
| 5 Purchases | 5 |
| 10 Purchases | 10 |
| 25 Purchases | 25 |

| Badge | Unlocked at (total achievements) |
|---|---|
| Starter | 1 |
| Bronze | 3 |
| Silver | 5 |
| Advanced | 8 |
| Gold | 12 |

Badges are earned off a user's **total** unlocked-achievement count *across all groups*, not a
single group -- confirmed by the brief's own example. Achievements are organised into named
"groups" (only `purchases` exists today) specifically so a new track (e.g. `referrals`) can be
added later as pure data -- no code change. Note that with only the `purchases` track seeded,
Silver/Advanced/Gold aren't reachable yet through purchases alone; that's expected and by design,
not a bug -- they become reachable the moment a second track is seeded, which is exactly the
"easily expanded in future" property the assessment asks for.

### Why these routes live in `routes/web.php`

The brief is explicit that the achievements endpoint belongs in the "web routes file". Since these
are JSON endpoints, not browser form submissions, they're exempted from CSRF verification in
`bootstrap/app.php` (`$middleware->validateCsrfTokens(except: ['users', 'users/*'])`) so they're
callable directly with curl/Postman.

## API

| Method & path | Purpose |
|---|---|
| `POST /users` | Create a user (name, email, bank account details for the eventual payout). Not part of the brief's required endpoints, but needed to exercise the flow end to end. |
| `POST /users/{user}/purchases` | Record a purchase. Triggers the full achievement -> badge -> payout chain. |
| `GET /users/{user}/achievements` | **The endpoint required by the brief.** See response shape below. |

### `GET /users/{user}/achievements`

```json
{
  "unlocked_achievements": ["First Purchase", "5 Purchases"],
  "next_available_achievements": ["10 Purchases"],
  "current_badge": "Bronze",
  "next_badge": "Silver",
  "remaining_to_unlock_next_badge": 2
}
```

- `next_available_achievements` returns **one entry per group** -- the lowest-threshold
  achievement in that group the user hasn't unlocked yet -- never the full remaining list.
- A brand-new user gets `current_badge: null`, `next_badge` set to the lowest-tier badge.
- A user who has earned every badge gets `next_badge: null`, `remaining_to_unlock_next_badge: 0`.

## Setup

### With Docker (recommended)

```bash
cp .env.example .env
docker compose up --build
```

This builds the app image, starts MySQL, runs migrations, seeds the achievement/badge catalog,
and starts both the API (`http://localhost:8000`) and the queue worker (which processes cashback
payouts).

Fill in `PAYSTACK_SECRET_KEY` in `.env` with a free test key from
[the Paystack dashboard](https://dashboard.paystack.com) before attempting a real (test-mode)
payout. The automated test suite never needs a real key -- every Paystack call in tests is
intercepted with `Http::fake()`.

### Without Docker

```bash
composer install
cp .env.example .env
php artisan key:generate
# point DB_HOST etc. in .env at your own MySQL instance
php artisan migrate --seed
php artisan serve          # in one terminal
php artisan queue:work     # in another, to process cashback payouts
```

## Running the tests

```bash
php artisan test
```

Tests run against an in-memory SQLite database (`phpunit.xml`) with `QUEUE_CONNECTION=sync`, so
no external infrastructure is needed and queued listeners execute inline -- a feature test can
assert on the resulting `Payout` row without a real queue worker running. Every outbound Paystack
call in the suite is intercepted with `Http::fake()`.

Coverage includes: achievement-unlocking boundary conditions (threshold exactly met vs. one
purchase short), idempotency (re-evaluating twice never double-unlocks or double-pays),
`next_available_achievements` grouping, badge-threshold boundaries including the brief's own
worked example (5 unlocked -> 3 more needed for "Advanced"), the full endpoint response shape for
a new/partial/maxed-out user, the full purchase -> achievement -> badge -> payout flow through the
real HTTP endpoints, a failed Paystack transfer being recorded (not silently swallowed), and the
exact `AchievementUnlocked`/`BadgeUnlocked` event payload shape the brief specifies.

## Example usage

```bash
# Create a user
curl -X POST http://localhost:8000/users \
  -H "Content-Type: application/json" \
  -d '{"name":"Ada Lovelace","email":"ada@example.com","bank_account_number":"0123456789","bank_code":"058"}'

# Record purchases (repeat to cross achievement thresholds)
curl -X POST http://localhost:8000/users/1/purchases \
  -H "Content-Type: application/json" \
  -d '{"amount": 1500}'

# Check progress
curl http://localhost:8000/users/1/achievements
```
