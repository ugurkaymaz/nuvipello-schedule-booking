# Developer hooks

Everything is prefixed `nuvsb_`.

## Filters
| Hook | Purpose |
|---|---|
| `nuvsb_packs` | Add or change templates (packs of services) |
| `nuvsb_wording_sets` | Add wording sets for the visitor form |
| `nuvsb_service_field_groups` | Add groups to the field library |
| `nuvsb_service_fields` | Add optional fields: `key => [label, type, choices, group]` |
| `nuvsb_service_save_config` | Filter the service config before saving: `($config, $slug, $previous)`. Sanitise anything you add |
| `nuvsb_reminders_available` | Return true when an add-on supplies reminders; shows the reminder settings |

## Actions
| Hook | Purpose |
|---|---|
| `nuvsb_request_approved` | A request became approved (manual approval or automatic). Argument: request ID |
| `nuvsb_service_saved` | A service was saved: `($slug, $config)` |
| `nuvsb_service_admin_email_fields` | Output extra fields in the service Emails tab: `($config, $term)` |

## Add a pack
```php
add_filter( 'nuvsb_packs', function ( $packs ) {
    $packs['yoga'] = array(
        'label'       => 'Yoga studio',
        'wording'     => 'default',
        'description' => 'Classes and private sessions.',
        'services'    => array(
            'yoga-class' => array( 'name' => 'Yoga class', 'capacity' => 12, 'duration' => 60,
                                   'approval' => 'automatic', 'colour' => '#5cc489', 'fields' => array( 'how_heard' ) ),
        ),
    );
    return $packs;
} );
```
Service slugs must be unique across packs.
