# Changelog

## 0.8.0
- New setting *Type of business*. Pro links and tips follow it; nothing is sent anywhere. Filters `nuvsb_business_types`, `nuvsb_pro_url`.
- Plugin slug and text domain are now `nuvipello-schedule-booking`; internal prefix is `nuvsb_`. Test builds before 0.8.0 are not upgraded in place.
- Industry templates and reminder emails moved to the Pro add-on. Free ships a General appointments template.
- New hooks: `nuvsb_request_approved`, `nuvsb_service_saved`, `nuvsb_service_save_config`, `nuvsb_reminders_available`, `nuvsb_service_admin_email_fields`, `nuvsb_service_field_groups`.
- Added uninstall routine (data kept unless `NUVSB_REMOVE_DATA` is defined).

## 0.7.0
- Sector-neutral core, wording sets, field library, delete services.
