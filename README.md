# Nuvipello Schedule Booking

Appointment, tour and session booking for WordPress. Visitors request a time slot, staff approve or decline, and capacity is managed automatically.

This repository is the **free core** of Nuvipello Schedule Booking. Industry templates and reminder emails live in the separate **Schedule Booking Pro** add-on.

## Features
- Services with their own capacity, duration, approval rule, form fields, calendar and emails
- Front-end staff manager page and WordPress admin screens
- Live email and international phone validation with per-country rules
- Booking window, notice period and guest limits
- Consent record and optional automatic removal of contact data
- Translation ready (English source)
- Hooks for add-ons

## Requirements
WordPress 6.6+, PHP 7.4+.

## Install
Build the installable ZIP with `bash bin/build-zip.sh`, then upload it under *Plugins → Add New → Upload Plugin*.

## Quick start
1. Schedule Booking > Services > install **General appointments**.
2. Add a time slot.
3. Put `[nuvipello_schedule service="appointment"]` on a page.
4. Optional: `[nuvipello_schedule_manager]` on a private page for staff.

See [docs/](docs/) for the full guide.

## Developing
```bash
composer install
composer lint
bash bin/install-wp-tests.sh wp_test root '' 127.0.0.1 latest
composer test
./bin/build-zip.sh      # dist/nuvipello-schedule-booking-<version>.zip
```
Local testing with LocalWP: build the zip and upload it, or symlink the folder into `wp-content/plugins/`.

## Extending
See [docs/developers.md](docs/developers.md).

## Licence
GPL-2.0-or-later. Phone metadata in `data/` is derived from libphonenumber (Apache-2.0); see `data/NOTICE.txt`.
