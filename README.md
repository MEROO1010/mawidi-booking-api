# Mawidi Booking API — موعدي

An appointment-booking REST API built with **Laravel**, designed to power a clinic / salon / service-center booking app (a Flutter client is on the roadmap). It generates real availability slots from working hours, breaks, time off, service duration and buffer time — and guarantees that two customers can never book the same slot.

> نظام حجز مواعيد كواجهة برمجية (API) مبني بـ Laravel: توليد خانات متاحة حسب الدوام والاستراحات والإجازات، منع الحجز المزدوج داخل Transaction مع قفل، أدوار (مدير/مقدم خدمة/عميل)، وتذكيرات تلقائية قبل الموعد.

> **Note:** This is a personal portfolio project. "Mawidi Medical Center", all provider names, accounts, and seed data are fictional demo data — not a real business or real people.

## Features

- **Smart availability** — slots are generated per provider + service + day from working hours, breaks, time off, existing bookings, service duration **and buffer time**; past times are excluded.
- **Double-booking prevention** — booking runs inside a DB transaction with `lockForUpdate()` on the provider row plus an overlap check (buffer included). Conflicts return **HTTP 409**.
- **Roles & auth** — Laravel Sanctum bearer tokens; `admin` / `provider` / `customer` roles enforced by a custom `role` middleware. Self-registration always creates a customer.
- **Customer flow** — book, list my appointments, cancel (frees the slot), reschedule (same conflict checks, reminder reset).
- **Admin management** — CRUD for branches, services, providers (with service assignment), working hours, and time off; appointment list with filters, status changes, and a stats endpoint (today's appointments, occupancy rate, most-booked service/provider).
- **Provider schedule** — providers see their own appointments, filterable by date.
- **Automatic reminders** — `appointments:send-reminders` artisan command, scheduled hourly, sends a database + mail notification for appointments starting within 24 hours, exactly once per appointment (`reminder_sent_at`).
- **Arabic-first demo** — Arabic RTL landing page, Arabic error messages, `Asia/Riyadh` timezone, SQLite by default for zero-config local runs.
- **Tested** — PHPUnit feature tests cover slot generation with breaks, booked-slot exclusion, 409 double-booking, cancel/reschedule behaviour, authorization, and the reminder command. CI runs on GitHub Actions.

## Tech Stack

| Layer | Choice |
|---|---|
| Framework | Laravel (PHP 8.2+) |
| Auth | Laravel Sanctum |
| Database | SQLite by default (MySQL/PostgreSQL ready) |
| Validation | Form Requests |
| Responses | API Resources |
| Notifications | Database + Mail, queued |
| Tests | PHPUnit + GitHub Actions |

## Database Schema

```mermaid
erDiagram
    users ||--o| providers : "has profile"
    users ||--o{ appointments : "books (customer)"
    branches ||--o{ providers : "employs"
    branches ||--o{ appointments : "hosts"
    providers ||--o{ working_hours : "works"
    providers ||--o{ time_offs : "takes"
    providers ||--o{ appointments : "serves"
    providers }o--o{ services : "offers (provider_service)"
    services ||--o{ appointments : "booked as"

    users {
        bigint id
        string name
        string email
        string role "admin|provider|customer"
    }
    branches {
        bigint id
        string name
        string city
        boolean is_active
    }
    services {
        bigint id
        string name
        int duration_minutes
        int buffer_minutes
        decimal price
    }
    providers {
        bigint id
        bigint user_id
        bigint branch_id
        string title
        boolean is_active
    }
    working_hours {
        bigint id
        bigint provider_id
        tinyint weekday "0=Sun..6=Sat"
        time start_time
        time end_time
        time break_start
        time break_end
    }
    time_offs {
        bigint id
        bigint provider_id
        datetime starts_at
        datetime ends_at
    }
    appointments {
        bigint id
        bigint customer_id
        bigint provider_id
        bigint service_id
        bigint branch_id
        datetime starts_at
        datetime ends_at
        string status "pending|confirmed|completed|cancelled|no_show"
        datetime reminder_sent_at
        datetime cancelled_at
    }
```

## API Endpoints

Base URL: `http://localhost:8000/api` — authenticated routes need `Authorization: Bearer <token>`.

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/register` | — | Register as customer, returns token |
| POST | `/login` | — | Login, returns token |
| GET | `/me` | Sanctum | Current user |
| POST | `/logout` | Sanctum | Revoke current token |
| GET | `/branches` · `/branches/{id}` | — | List / show branches |
| GET | `/services` · `/services/{id}` | — | List / show services |
| GET | `/providers` · `/providers/{id}` | — | List / show providers (with services & working hours) |
| GET | `/providers/{id}/availability?date=YYYY-MM-DD&service_id={id}` | — | Bookable slots for a day |
| POST | `/appointments` | Customer | Book an appointment (**409** on conflict) |
| GET | `/my-appointments` | Customer | My appointments (paginated) |
| PATCH | `/appointments/{id}/cancel` | Owner | Cancel (frees the slot) |
| PATCH | `/appointments/{id}/reschedule` | Owner | Move to a new `starts_at` |
| GET | `/provider/appointments?date=YYYY-MM-DD` | Provider | Provider's schedule |
| GET/POST/PUT/DELETE | `/admin/branches` | Admin | Branch CRUD |
| GET/POST/PUT/DELETE | `/admin/services` | Admin | Service CRUD |
| GET/POST/PUT/DELETE | `/admin/providers` | Admin | Provider CRUD (`service_ids` to assign services) |
| GET/POST/PUT/DELETE | `/admin/working-hours` | Admin | Working-hours CRUD (upsert per weekday) |
| GET/POST/PUT/DELETE | `/admin/time-offs` | Admin | Time-off CRUD |
| GET | `/admin/appointments?date=&status=&provider_id=` | Admin | All appointments with filters |
| PATCH | `/admin/appointments/{id}/status` | Admin | Change appointment status |
| GET | `/admin/stats` | Admin | Today's count, occupancy rate, most-booked service/provider |

A ready-to-import Postman collection is in [`docs/mawidi-booking-api.postman_collection.json`](docs/mawidi-booking-api.postman_collection.json).

### Example: check availability and book

```bash
curl "http://localhost:8000/api/providers/1/availability?date=2026-12-20&service_id=1"

curl -X POST http://localhost:8000/api/appointments \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"provider_id":1,"service_id":1,"starts_at":"2026-12-20 10:00:00"}'
```

## Getting Started

Requirements: PHP 8.2+ with `mbstring`, `xml`, `curl`, `zip`, `sqlite3`, `bcmath`, `intl` extensions, and Composer.

```bash
git clone https://github.com/MEROO1010/mawidi-booking-api.git
cd mawidi-booking-api

composer install
cp .env.example .env
php artisan key:generate

# SQLite is the default database — just create the file:
touch database/database.sqlite
php artisan migrate --seed

php artisan serve
# Landing page: http://localhost:8000
# API base:     http://localhost:8000/api
```

To use MySQL instead, set `DB_CONNECTION=mysql` and the `DB_*` values in `.env`, then re-run `php artisan migrate --seed`.

For reminders and queued notifications in a real deployment, run a queue worker and the scheduler:

```bash
php artisan queue:work
php artisan schedule:work   # runs appointments:send-reminders hourly
```

## Demo Accounts

Seeded by `php artisan migrate --seed` (all data is fictional):

| Role | Email | Password |
|---|---|---|
| Admin | `admin@mawidi.test` | `password` |
| Provider | `provider@mawidi.test` | `password` |
| Customer | `customer@mawidi.test` | `password` |

The seed creates "مركز موعدي الطبي — جدة" (fictional), three services (كشف عام 30m, تنظيف أسنان 45m, علاج طبيعي 60m), three fictional providers working Sunday–Thursday 09:00–17:00 with a 13:00–14:00 break, Saturday 10:00–14:00, Friday off, plus a couple of upcoming demo appointments.

## Running Tests

```bash
php artisan test
```

Feature tests (`tests/Feature/BookingTest.php`) cover: slot generation respecting breaks, booked-slot exclusion, double-booking returning 409, cancellation freeing a slot, reschedule conflict rejection, guest/customer authorization boundaries, services a provider doesn't offer, booking during a break, the reminder command sending exactly once, the register/login/me flow, and admin stats.

## Project Structure Highlights

- `app/Services/AvailabilityService.php` — slot generation logic
- `app/Services/BookingService.php` — transactional booking / cancel / reschedule with overlap checks
- `app/Http/Middleware/EnsureRole.php` — role authorization (`role:admin`, …)
- `app/Console/Commands/SendAppointmentReminders.php` — reminder command (scheduled hourly in `routes/console.php`)
- `app/Notifications/AppointmentReminder.php` — database + mail reminder

## Roadmap

- [ ] Online payment (Moyasar / Stripe) with deposit-on-booking
- [ ] Flutter mobile app consuming this API
- [ ] WhatsApp reminders via a messaging provider
- [ ] Waitlist for fully-booked days
- [ ] Multi-branch provider schedules

## Author

**Marwah Alsaggaf** — Software Engineer (Frontend, Flutter, UI/UX & Data Analysis), Jeddah, Saudi Arabia.
GitHub: [@MEROO1010](https://github.com/MEROO1010)
