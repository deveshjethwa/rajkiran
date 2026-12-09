# RajKiran Tailors & Boutique

Business management system and website for a ladies tailoring boutique. It covers:

- a public website
- an admin back office
- a customer portal
- a staff (tailor) portal

Built with Laravel 13, PHP 8.4, MySQL 8, Tailwind CSS v4, Alpine.js and Chart.js.

## Features

| Area | What it does |
| --- | --- |
| Public website | Home, about, services, design gallery with enquiries, contact form, online appointment booking with live slot availability, legal pages. All content is managed from the admin panel. |
| Customers | Profiles with auto-generated IDs, search, portal accounts linked by phone number, order and payment history. |
| Measurements | Template-based fields plus custom fields, inch/cm conversion, full history (a new record is created each time and older ones are never overwritten), side-by-side comparison, printable PDF. |
| Orders | Multi-garment orders, design and measurement linking, reference images, priority, trial and delivery dates, an 11-step status flow with a timeline, tailor assignment, work notes with progress %, and a printable receipt. |
| Billing | Automatic invoices (financial-year numbering), GST (intra-state CGST+SGST or inter-state IGST), flat or % discounts, advance and partial payments, overpayment prevention, PDF invoices and receipts. All maths is done in paise. |
| Appointments | Configurable hours, slot length, capacity and closed days. Pending and confirmed bookings both hold their slot, so a slot can't be double-booked. Approve, reject, reschedule, calendar view, and WhatsApp reminders the day before. |
| WhatsApp | WhatsApp Business Cloud API with queued sending, editable templates (with optional Meta-approved template names), and delivery/read tracking through a signed webhook. Without API credentials, every message falls back to a click-to-chat link. A message is only marked *Delivered* when WhatsApp confirms it. |
| Inventory | Fabrics, laces and materials with stock in/out/adjustment history, suppliers, and low-stock alerts. |
| Reports | Daily/monthly/yearly sales, orders (all, pending, delivered, cancelled), payments, outstanding balances, categories and staff performance. Each report exports to PDF and Excel. |
| Roles | Super Admin, Admin, Staff (per-module permissions) and Customer. Customers only ever see their own data, and staff only see orders assigned to them. |

## Requirements

- PHP 8.4 with the `gd`, `mbstring`, `pdo_mysql` and `zip` extensions
- Composer 2
- MySQL 8 (or MariaDB 10.6+)
- Node.js 20+ and npm

## Installation

```bash
git clone <repository-url> rajkiran && cd rajkiran
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

```dotenv
APP_URL=http://rajkiran.test
APP_TIMEZONE=Asia/Kolkata

DB_DATABASE=rajkiran_tailors
DB_USERNAME=your_user
DB_PASSWORD=your_password

ADMIN_NAME="Super Admin"
ADMIN_EMAIL=admin@rajkiran.test
ADMIN_PASSWORD=choose-a-strong-password
```

Create the database, then run:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build
```

The seeders create:

- the super-admin account from `ADMIN_*` in `.env`
- garment categories and services
- measurement templates (Blouse, Gown, Lehenga, Kurti, Salwar Suit, Pant/Palazzo)
- the About, Privacy and Terms pages
- the default WhatsApp message templates

No demo customers or orders are created.

Sign in at `/login` with `ADMIN_EMAIL` / `ADMIN_PASSWORD`. Then fill in **Settings** (shop details, contact, GST, appointment hours, WhatsApp) before going live.

## Running locally

```bash
composer run dev   # web server, queue worker, logs and Vite together
```

With Laravel Herd, the site is served at `http://rajkiran.test`. You then only need `npm run dev` and `php artisan queue:work`.

## Background processes (production)

WhatsApp messages are sent through the queue, and appointment reminders through the scheduler. Both must run in production.

**Queue worker** (keep it running with Supervisor or systemd):

```bash
php artisan queue:work --tries=3 --max-time=3600
```

**Scheduler** (cron entry):

```cron
* * * * * cd /path/to/rajkiran && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler runs `appointments:remind` every day at 10:00. You can also run it by hand: `php artisan appointments:remind --date=2026-12-24`.

## WhatsApp Business Cloud API setup

1. Create an app in Meta for Developers and add the **WhatsApp** product.
2. Generate a permanent System User access token with the `whatsapp_business_messaging` permission.
3. In **Admin → Settings → Notifications & WhatsApp**, enter:
   - the Phone number ID
   - the access token
   - the app secret
   - a verify token of your choice

   The token and secret are stored encrypted.
4. In Meta, set the webhook callback URL to `https://your-domain/webhooks/whatsapp` (shown on the settings page), use the same verify token, and subscribe to the `messages` field.
5. Outside the 24-hour customer-service window, WhatsApp only accepts approved templates. Create them in Meta Business Manager and enter each template name under **WhatsApp → Message templates**. Body variables `{{1}}, {{2}}…` are filled from the placeholders, in the order they appear in your message.

Until credentials are saved, every notification is logged with a **Send** button that opens WhatsApp with the message pre-filled.

## Testing

The tests use a separate MySQL database, `rajkiran_tailors_test` (see `phpunit.xml`). Create it once, then run:

```bash
php artisan test
```

The suite covers:

- authentication and role/permission access
- customer data isolation
- GST and discount calculations
- payment overpayment prevention and invoice sync
- appointment double-booking prevention
- measurement history
- PDF and Excel generation
- WhatsApp fallback and webhook handling
- rendering every admin, customer and staff screen

## Deployment checklist

- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`
- `composer install --no-dev --optimize-autoloader`
- `npm ci && npm run build`
- `php artisan migrate --force`
- `php artisan storage:link`
- `php artisan config:cache route:cache view:cache`
- Queue worker and scheduler running (see above)
- Writable `storage/` and `bootstrap/cache/`
- Regular backups of the database and `storage/app/public` (uploaded designs, logos and order images)
