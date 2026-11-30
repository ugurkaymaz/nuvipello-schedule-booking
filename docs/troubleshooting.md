# Troubleshooting

**Visitors see no slots.** The slot may be in the past, closed, outside the service's term dates, outside the booking window, or the shortcode `service` slug is wrong.

**Emails do not arrive.** Check spam, then install an SMTP plugin. In LocalWP use a mail catcher.

**Manager page asks for login repeatedly.** Exclude it from page cache and CDN cache.

**"Access denied" on Services.** Services and Settings need an administrator account.

**Wrong times.** Select a city in Settings > General instead of a UTC offset.

**Phone number rejected.** Check the country in the selector matches the number, or add the country in Booking rules.

**Reminders missing.** They need the Pro add-on and WP-Cron. On low-traffic sites trigger WP-Cron with a real server cron job.
