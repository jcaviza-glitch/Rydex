# Rydex

**Motorcycle rental and reservation management for a Philippine rental shop.**

Rydex runs the counter of a motorcycle rental business: the fleet, customers and their driver's licences, bookings from request to return, payments and refunds, maintenance, and a dashboard that shows the shop at a glance. Customers browse the fleet and request bookings on a public site without an account; staff confirm them by phone.

Built with Laravel 13, Blade, Tailwind CSS 4 and Alpine.js. Money is shown in Philippine pesos (`₱1,250.00`) and time in `Asia/Manila`.

![Dashboard](docs/screenshots/01-dashboard.png)

---

## Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [Tech stack](#tech-stack)
- [Getting started (Windows + Laragon)](#getting-started-windows--laragon)
- [Demo accounts and data](#demo-accounts-and-data)
- [How it works](#how-it-works)
- [Project structure](#project-structure)
- [Testing](#testing)
- [Troubleshooting](#troubleshooting)

---

## Features

**Fleet**
- Motorcycles with plate, type (scooter, underbone, manual, big bike), engine, colour, daily rate and photo. Bikes without a photo get a designed placeholder.
- Status: available, in maintenance or retired. "On rent" is worked out from active rentals, never stored.
- Search and filters; upcoming bookings, rental history and maintenance history on each bike's page.

**Customers**
- Contact details and driver's licence with a status badge: valid, expiring within 30 days, or expired.
- Philippine mobile numbers are normalised (`+63 917…` → `0917 123 4567`); licence numbers are stored in capitals.

**Reservations and rentals**
- One record follows a rental from booking to return: pending → confirmed → on rent → completed, with cancelled and no-show as exits.
- New reservation form with server-side customer search, only bookable bikes, booked dates for the next 90 days, and a live price, clash and licence check.
- Walk-in rental: book from today and hand over the keys in one step.
- Check-out records the odometer; return calculates late fees and adds damage charges.
- Overdue rentals are flagged everywhere.

**Payments and refunds**
- Cash, GCash and card, with reference numbers. Deposits before pick-up, balances on return.
- Balance and Paid / Partially paid / Unpaid status on every booking.
- Refunds for cancelled bookings and no-shows, with a required reason.

**Maintenance**
- Start and finish workshop jobs from a bike's page; the bike cannot be booked or checked out meanwhile.

**Public booking site**
- Fleet grid with type filters, a 60-day availability calendar per bike, and a booking form that creates a pending request.
- Throttled, protected against bots, and never reveals other customers' bookings. The confirmation page is a signed link.

**Dashboard and reports**
- Live tiles, today's pick-ups and returns, overdue rentals and pending online requests.
- Charts: monthly revenue, reservations by status, most-rented bikes, fleet utilisation. Each has a table view.
- Printable revenue and rentals reports for any date range up to a year.

**Staff accounts**
- Two roles: **Admin** and **Staff**. Admins also change daily rates, retire bikes and manage accounts.
- Deactivated users are signed out on their next click. Nobody can demote or deactivate themselves, and the last active admin is always kept.

---

## Screenshots

| | |
|---|---|
| ![Dashboard with charts](docs/screenshots/02-charts.png) | ![Fleet](docs/screenshots/03-fleet.png) |
| **Dashboard**: tiles, today's work and charts | **Fleet**: every bike, its rate and status |
| ![Overdue rental](docs/screenshots/04-reservation-overdue.png) | ![New reservation](docs/screenshots/05-new-reservation.png) |
| **Reservation**: an overdue rental with the late fee preview | **New reservation**: customer search, bike picker, live price |
| ![Reports](docs/screenshots/06-reports.png) | ![Sign in](docs/screenshots/09-login.png) |
| **Reports**: revenue by day and method, printable | **Staff sign-in** |
| ![Public site](docs/screenshots/07-public-home.png) | ![Public booking](docs/screenshots/08-public-booking.png) |
| **Public site** | **Public booking**: availability calendar and request form |

Every screen works on a phone (375 px):

![Phone views](docs/screenshots/10-phones.png)

---

## Tech stack

| Layer | Choice |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Database | MySQL 8 (Laragon); SQLite in memory for tests |
| Frontend | Blade, Tailwind CSS 4 (Vite), Alpine.js |
| Charts | Chart.js |
| Icons | Blade Heroicons |
| Fonts | Barlow and Barlow Condensed, self-hosted via `@fontsource` |
| Tests | PHPUnit, Laravel Pint |

No admin template, UI kit, Livewire or SPA framework. Sign-in is hand-written on Laravel's session auth; there is no public registration and no password-reset email (admins set passwords).

---

## Getting started (Windows + Laragon)

### Requirements

- [Laragon](https://laragon.org/) with PHP 8.3 or newer and MySQL 8
- Composer
- Node.js 20 or newer and npm

### Setup

1. **Start Laragon** (Start All) so MySQL is running.
2. **Clone and install:**

   ```powershell
   git clone https://github.com/jcaviza-glitch/Rydex.git
   cd Rydex
   composer install
   npm install
   ```

   If `NODE_ENV=production` is set on your machine, use `npm install --include=dev`.

3. **Configure the environment:**

   ```powershell
   copy .env.example .env
   php artisan key:generate
   ```

   The defaults match Laragon: database `rydex`, user `root`, empty password, port `3306`, timezone `Asia/Manila`.

4. **Create the database** (HeidiSQL in Laragon, or the MySQL console):

   ```sql
   CREATE DATABASE rydex CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. **Migrate, seed the demo data and link storage** (for motorcycle photos):

   ```powershell
   php artisan migrate --seed
   php artisan storage:link
   ```

6. **Build the front end and run:**

   ```powershell
   npm run build
   php artisan serve
   ```

   Open <http://127.0.0.1:8000> for the public site and <http://127.0.0.1:8000/login> for staff. With Laragon's auto virtual hosts you can also use <http://rydex.test>.

   For development, `npm run dev` rebuilds assets on save.

---

## Demo accounts and data

| Role | Email | Password |
|---|---|---|
| Admin | `admin@rydex.test` | `password` |
| Staff | `staff@rydex.test` | `password` |

The demo seeder builds a believable shop around **today's date**:

- 15 motorcycles (2 in the workshop, 1 retired) and 30 customers, including 3 with expired licences and 3 expiring soon.
- About six months of completed rentals with deposits, balances, late returns, damage charges, cancellations, refunds, no-shows and workshop jobs.
- A busy today: a rental out on time, one due back, one overdue, two pick-ups (one will be refused for a licence that expires too soon), a missed pick-up, upcoming bookings and four online requests waiting for a call back.

Demo data only seeds when `APP_ENV` is `local` or `testing`; the seeders refuse to run in production. Seeding again rebuilds the same story for the current date:

```powershell
php artisan migrate:fresh --seed
```

**[DEMO.md](DEMO.md)** is a guided walkthrough of the seeded records with the expected result of each step.

---

## How it works

### Reservation lifecycle

```
pending ──confirm──> confirmed ──check out──> on rent ──return──> completed
   │                     │
   └──cancel──> cancelled <──cancel──┘        confirmed ──(not picked up)──> no-show
```

- **Online requests** start as *pending*; staff call the customer, then confirm or cancel.
- **Counter and phone bookings** made by staff start as *confirmed*.
- A **walk-in rental** is booked from today and checked out in one step.

### Business rules

All rules live in services (`app/Services`) and run in database transactions that lock the motorcycle row, so two bookings made at the same moment cannot both pass.

- **No double-booking.** Dates are inclusive: a booking ending on the 12th clashes with one starting on the 12th; one starting on the 13th does not.
- Only **available** bikes can be booked or checked out (not in maintenance, not retired).
- The start date cannot be in the past; the longest booking is **30 days** (`config/rental.php`).
- **Pricing:** days × daily rate. The rate is copied onto the booking, so later rate changes never alter it.
- **Check-out:** confirmed bookings from their start date. The customer's licence must not expire before the return date. A bike still out on another rental cannot go out again.
- **Return:** late days × daily rate × late-fee multiplier (default 1.0, in `config/rental.php`), plus any damage fee. The odometer cannot go backwards.
- **Overdue** = on rent and past the return date. It is derived, never stored.
- **Payments** must be more than ₱0 and cannot exceed the balance; none on cancelled bookings.
- **Refunds** only on cancelled bookings and no-shows, up to what was paid and not yet refunded.
- **Maintenance** cannot start while a bike is on rent or has a confirmed pick-up today; finishing it makes the bike available again.
- Bikes and customers with any booking are never deleted. Retiring a bike is refused while it is on rent, in maintenance, or has upcoming bookings.

### Roles

| | Staff | Admin |
|---|:---:|:---:|
| Dashboard, fleet, customers, reservations, payments, maintenance, reports | ✓ | ✓ |
| Change daily rates, retire, reinstate and delete motorcycles | | ✓ |
| Staff accounts | | ✓ |

---

## Project structure

```
app/
  Enums/              Statuses, types, roles and payment methods, each with a label
  Exceptions/         BusinessRuleException and its Reservation, Payment and Maintenance variants
  Http/Controllers/   Thin controllers: validate, authorise, call a service, respond
  Http/Middleware/    active (signs out deactivated users), role:admin
  Http/Requests/      Form requests with plain-English messages
  Models/             Eloquent models with query scopes (search, filters, overdue, overlapping, ...)
  Policies/           Staff vs admin permissions
  Queries/            DashboardMetrics and Reports
  Services/           ReservationService, PaymentService, MaintenanceService, MotorcycleService,
                      CustomerService, StaffService: where every business rule lives
  Support/            Money formatting, phone numbers, date ranges, reservation codes
config/rental.php     Longest booking and late-fee multiplier
database/seeders/     StaffSeeder and DemoSeeder (local and testing only)
resources/
  css/app.css         Design tokens (night, maroon, red, ...) and print styles
  js/                 Alpine components: booking forms and dashboard charts
  views/components/   Reusable Blade components: button, fields, badge, card, stat tile, table,
                      confirm dialog, flash, money, chart card, availability calendar, ...
tests/                Feature and unit tests (PHPUnit)
```

---

## Testing

Tests run on an in-memory SQLite database, so MySQL does not need to be running:

```powershell
php artisan test
vendor/bin/pint --test
npm run build
```

The suite covers every business rule (including the overlap boundaries, late fees, licence checks, payment limits and refunds), access control, the public booking flow, dashboard numbers, reports, staff-account protections, the consistency of the demo data, and a smoke test that opens every page.

---

## Troubleshooting

| Problem | Fix |
|---|---|
| `SQLSTATE[HY000] [2002] No connection could be made` | MySQL is not running. Start Laragon. |
| `Unknown database 'rydex'` | Create it (step 4 of the setup). |
| Page has no styling, or `Vite manifest not found` | Run `npm run build`, or keep `npm run dev` running. |
| Motorcycle photos do not show | Run `php artisan storage:link`. |
| `npm run build` fails with missing Vite or Tailwind | `NODE_ENV=production` skipped dev packages: `npm install --include=dev`. |
| Dates or "today" look a day off | Check `APP_TIMEZONE=Asia/Manila` in `.env`, then `php artisan config:clear`. |
| "Too many sign-in attempts" | Sign-in locks for a minute after 5 failed tries. Wait, then try again. |
| "Too many booking requests" on the public site | The booking form allows 5 requests a minute per connection. Wait a minute. |
| Demo dates look stale | The demo is built around the day you seeded it. Run `php artisan migrate:fresh --seed`. |
