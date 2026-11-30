# OCM Clinic — Online Clinic Management

A bilingual (English/Arabic) clinic management system for a Palestinian medical clinic, built with Laravel. Patients browse doctors by specialty, book and manage appointments, and receive visit summaries, prescriptions and reports; doctors manage their schedule, availability and patient records; admins run departments, doctors and site content.

## Features

- **Patients** — register, browse 8 specialties, real-time slot availability, book / reschedule / cancel, booking confirmation with QR-verifiable reference (PDF ticket), visit history, prescriptions, medical reports, reviews, enquiries, notifications, messaging.
- **Doctors** — dashboard with today's schedule, calendar, availability management, patient records (visits, diagnoses, prescriptions, reports), reviews.
- **Admins** — statistics dashboard, user management, appointment oversight, departments, health topics, enquiries.
- **Bilingual UI** — full English/Arabic (RTL) support with per-user language preference.
- **Assistant** — a rule-based chat assistant that points symptoms to the right specialty (never diagnoses).
- **Security** — session auth with CSRF protection, role-based access control, transactional slot booking (no double-booking), rate-limited public endpoints.

## Tech

- Laravel (PHP 8.2+), Blade views, MySQL in production (SQLite for local dev)
- Vanilla JS/CSS front end, no build step
- Shared-hosting friendly: file sessions/cache, sync queue, no cron or CLI required (HTTP setup runner for migrations + seeding)

## Local development

```bash
composer install
cp .env.example .env   # defaults to SQLite
php artisan key:generate
php artisan migrate --seed   # demo data + large realistic dataset
php artisan serve
```

Demo accounts (local/seeded data only):

| Role    | Email                  | Password       |
| ------- | ---------------------- | -------------- |
| Admin   | admin@ocm.clinic       | OCM-Adm#27Kp9x |
| Doctor  | sara.haddad@ocm.clinic | OCM-Doc#48Rm3w |
| Patient | omar.khalil@ocm.clinic | OCM-Pat#59Qs7y |

## Deployment (shared hosting, no SSH)

1. Upload the app and point the docroot `.htaccess` at `public/`.
2. Set the production `.env` (MySQL credentials, `APP_URL`, `OCM_SETUP_TOKEN`).
3. Visit `/_setup/<token>/migrate` then `/_setup/<token>/seed` once; check `/_setup/<token>/status`.

## History

- **v1** — the original plain-PHP release, preserved as the `v1` tag.
- **v2 (main)** — Laravel rewrite of the same application.

## License

Proprietary. QR code generation library under `app/Ocm/lib/` is MIT-licensed (phpqrcode).
