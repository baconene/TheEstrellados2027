# Jericho & Camille · Wedding RSVP

A Laravel 13 and Vue 3 wedding invitation for the wedding on January 16, 2027 at 9:00 AM. One private invitation corresponds to one attendee. The hosts can share a printable QR or the equivalent personal URL. Scanning opens a mobile form. Typing `CONFIRMED` confirms the named guest’s seat. Email is optional. Opening the same invitation again shows the confirmation.

## Local setup

Use PHP 8.4.1 or newer with GD and SQLite (or MySQL), Composer 2, and Node 22.12+ with npm.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan wedding:host jericho@example.com Jericho
php artisan wedding:host camille@example.com Camille
php artisan serve
```

Replace the example emails with the couple’s real addresses. Each command prompts privately for a password. On PowerShell, use `Copy-Item .env.example .env` and `New-Item database/database.sqlite -ItemType File` for the two file operations.

Open `/hosts` to add attendees, filter responses, download each QR image or copy its private link. Choose All, Pending, or Confirmed and select **Print QR cards** to print the entire filtered list across all pages. A guest can submit once. Anyone holding an unused invitation link can respond for that seat. Share each invitation directly with its intended guest.

Hosts can open **Wedding settings** at `/hosts/settings` to update the date, times, venues, motif, dress code, contact details, program, reminders and RSVP deadline. Empty fields appear as TBD. Upload the original couple photo there (JPG, PNG or WebP, up to 4 MB); the image is stored in the database and served publicly by the wedding site, not committed to this repository. Only enter information intended for visitors.

## Production

Point the domain at `public/`, configure the database, set the final HTTPS `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, and `SESSION_SECURE_COOKIE=true`. Install dependencies, build the frontend, generate the application key once, run `php artisan migrate --force`, and provision the host accounts. Open the dashboard on the final domain before printing QR codes. Keep the same application key and database across releases.

## Verification

Run `php artisan test` and `npm run build`.
