# Staff panel and roles

## Front-end manager page
Create a page with `[nuvipello_schedule_manager]`. Staff sign in with their normal WordPress account and can add, edit, close and remove slots and approve or decline requests.

- Exclude this page from page caching and CDN caching.
- Keep it out of menus if you do not want visitors to find it.

## Roles
- **Administrator** can do everything.
- **Tour Manager** (role created by the plugin) can manage slots and requests only. Assign it under Users.

The capability is `nuvsb_manage_schedule`. Settings and Services need `manage_options` (administrators).

## Approving requests
Pending requests show approve and decline buttons. Approving sends the confirmation email; declining after approval sends a cancellation email.
