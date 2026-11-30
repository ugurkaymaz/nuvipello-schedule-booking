# Emails and placeholders

The plugin sends: request received, approved, declined, cancelled, and a staff notification. Pro adds a reminder (24 hours before) and a thank-you (after the appointment).

## Placeholders
| Placeholder | Replaced with |
|---|---|
| `{name}` | Visitor name |
| `{appointment}` | Date and time of the slot |
| `{guests}` | Number of guests |
| `{business}` | Business name from Settings |

Edit the site-wide texts under Schedule Booking > Settings. A service can override the confirmation text.

## Deliverability
WordPress sends mail with the server's mail function, which often lands in spam. For a live site install an SMTP or transactional mail plugin and send from an address on your own domain.
