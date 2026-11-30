=== Nuvipello Schedule Booking ===
Contributors: nuvipello
Tags: booking, appointments, scheduling, tours, reservations
Requires at least: 6.6
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let visitors request an appointment, tour or session. Staff approve or decline from a simple panel, and capacity is handled for you.

== Description ==

Nuvipello Schedule Booking gives any small business a clear booking flow without a heavy setup.

* Create services with their own capacity, duration, approval rule, form fields, calendar and emails.
* Staff add, edit, close and remove time slots from a front-end manager page or from the WordPress admin.
* Visitors pick a slot and send a request. Pending and approved guests hold places; declined requests release them.
* Live validation for email addresses and international phone numbers, with a country selector and per-country rules.
* Booking rules: booking window, notice period, guest limits and accepted countries.
* Privacy tools: consent checkbox, policy version record, optional automatic removal of contact details after the appointment.
* Translation ready. English is the source language.
* Developer hooks to add services, sectors and fields.

**Schedule Booking Pro** is a separate add-on that adds ready-made templates for schools and nurseries, clinics, salons, fitness, consultants and events, plus automatic reminders. The free plugin is fully usable on its own.

== Installation ==

1. Upload the plugin and activate it.
2. Open Schedule Booking > Services and install the General appointments template, or create your own service.
3. Add a future time slot under Schedule Booking.
4. Place `[nuvipello_schedule service="appointment"]` in a Shortcode block on a page.
5. Optional: create a manager page with `[nuvipello_schedule_manager]` for staff. Exclude it from page caching.
6. Under Schedule Booking > Settings, set the staff email and your privacy policy URL.

== Frequently Asked Questions ==

= Does it need an account with an external service? =
No. The plugin does not contact external services. Email is sent with the WordPress mail function.

= Is personal data stored? =
Names, email addresses and optional phone numbers and notes are stored in your WordPress database. You can set automatic removal after a number of days. Existing backups are outside that cleanup.

= What happens when I delete the plugin? =
Booking data is kept by default. To remove everything, add `define( 'NUVSB_REMOVE_DATA', true );` to wp-config.php before deleting the plugin.

= Which shortcodes are available? =
`[nuvipello_schedule service=""]`, `[nuvipello_schedule_manager]`. The older `[nuvipello_tour_booking]` and `[nuvipello_tour_manager]` still work.

== Changelog ==

= 0.8.0 =
* Plugin slug and text domain are now nuvipello-schedule-booking. Internal prefix changed to nuvsb_ (test builds before 0.8.0 are not upgraded in place).
* Industry templates and reminder emails moved to the separate Pro add-on. The free plugin ships a General appointments template.
* New hooks: nuvsb_request_approved, nuvsb_service_saved, nuvsb_service_save_config, nuvsb_reminders_available, nuvsb_service_admin_email_fields.
* Added uninstall routine.
* New setting: Type of business, used to show only the Pro information that fits your sector.

== Upgrade Notice ==

= 0.8.0 =
Pre-release test data from earlier builds is not migrated. Install on a fresh test site.
