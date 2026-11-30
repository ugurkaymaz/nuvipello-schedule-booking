<?php
defined('ABSPATH') || exit;

function nuvsb_booking_defaults() {
    return array(
        'palette' => 'daisy', 'business_type' => '', 'recipient' => get_option('admin_email'), 'lead' => 0,
        'maximum' => 50, 'automatic' => 0, 'retention' => 0,
        'school' => get_bloginfo('name'), 'logo' => '', 'address' => '', 'map' => '',
        'intro' => '', 'signature' => '', 'policy' => '',
        'received' => __('Hello {name}, we received your request for {appointment}. We will contact you with a decision.', 'nuvipello-schedule-booking'),
        'approved' => __('Hello {name}, your booking for {appointment} is confirmed.', 'nuvipello-schedule-booking'),
        'declined' => __('Hello {name}, your request for {appointment} has been declined.', 'nuvipello-schedule-booking'),
        'cancelled' => __('Hello {name}, your booking for {appointment} has been cancelled.', 'nuvipello-schedule-booking'),
        'staff' => __('A new booking request from {name} for {appointment}. Guests: {guests}.', 'nuvipello-schedule-booking'),
    );
}

/** What kind of business this site is. Used to point to the matching Pro sector and nothing else. */
function nuvsb_business_types() {
    $td = 'nuvipello-schedule-booking';
    $types = array(
        'education' => __('School or nursery', $td),
        'health' => __('Clinic or wellbeing', $td),
        'beauty' => __('Salon or beauty', $td),
        'fitness' => __('Classes or fitness', $td),
        'professional' => __('Consultant or coach', $td),
        'events' => __('Events or venue', $td),
        'other' => __('Something else', $td),
    );
    $filtered = apply_filters('nuvsb_business_types', $types);
    return is_array($filtered) ? $filtered : $types;
}

/** Link to the Pro page for this site's sector, or an empty string when the sector is unknown. */
function nuvsb_pro_url() {
    $type = nuvsb_booking_settings()['business_type'];
    if ('' === $type || 'other' === $type) {
        return '';
    }
    return esc_url_raw(apply_filters('nuvsb_pro_url', 'https://nuvipello.com/schedule-booking/pro/' . rawurlencode($type), $type));
}

function nuvsb_booking_settings() {
    return wp_parse_args(get_option('nuvsb_booking_settings', array()), nuvsb_booking_defaults());
}

function nuvsb_booking_zone() {
    $zone = wp_timezone_string();
    if ($zone === 'Europe/London') {
        return __('London time (Europe/London)', 'nuvipello-schedule-booking');
    }
    if ($zone === '+00:00' || $zone === 'UTC') {
        return __('Coordinated Universal Time (UTC)', 'nuvipello-schedule-booking');
    }
    return preg_match('/^[+-]/', $zone) ? 'UTC' . $zone : str_replace('_', ' ', $zone);
}

function nuvsb_booking_policy($settings) {
    return $settings['policy'] ?: get_privacy_policy_url();
}

add_action('admin_menu', function () {
    add_submenu_page('nuvipello-schedule-booking', __('Booking settings', 'nuvipello-schedule-booking'), __('Settings', 'nuvipello-schedule-booking'), 'manage_options', 'nuv-booking-settings', 'nuvsb_booking_settings_page');
}, 20);

add_action('admin_init', function () {
    register_setting('nuvsb_booking', 'nuvsb_booking_settings', array('sanitize_callback' => 'nuvsb_booking_sanitize'));
});

function nuvsb_booking_sanitize($input) {
    $defaults = nuvsb_booking_defaults();
    $clean = $defaults;
    $previous = nuvsb_booking_settings();
    $input = is_array($input) ? $input : array();
    foreach ($defaults as $key => $default) {
        if ($key === 'maximum' || $key === 'lead') { $clean[$key] = $previous[$key]; continue; }
        $value = isset($input[$key]) && is_scalar($input[$key]) ? (string) $input[$key] : '';
        if (in_array($key, array('map', 'logo', 'policy'), true)) {
            $clean[$key] = esc_url_raw($value, array('https','http'));
        } elseif ($key === 'business_type') {
            $clean[$key] = isset(nuvsb_business_types()[$value]) ? $value : '';
        } elseif ($key === 'palette') {
            $clean[$key] = in_array($value, array('daisy','lotus','sky','leaf'), true) ? $value : 'daisy';
        } elseif ($key === 'recipient') {
            $clean[$key] = is_email($value) ? $value : get_option('admin_email');
        } elseif ($key === 'automatic') {
            $clean[$key] = (int) ($value === '1');
        } elseif (in_array($key, array('maximum','lead','retention'), true)) {
            $clean[$key] = max($key === 'maximum' ? 1 : 0, min($key === 'maximum' ? 50 : 9999, (int) $value));
        } else {
            $clean[$key] = sanitize_textarea_field($value) ?: $default;
        }
    }
    return $clean;
}

function nuvsb_booking_settings_page() {
    $settings = nuvsb_booking_settings();
    $labels = array(
        'school' => __('Business or organisation name', 'nuvipello-schedule-booking'),
        'logo' => __('Logo URL', 'nuvipello-schedule-booking'), 'address' => __('Address', 'nuvipello-schedule-booking'),
        'map' => __('Map link', 'nuvipello-schedule-booking'), 'intro' => __('Visitor introduction or reply time', 'nuvipello-schedule-booking'),
        'policy' => __('Privacy policy URL (defaults to the WordPress privacy page)', 'nuvipello-schedule-booking'),
        'recipient' => __('Staff notification email', 'nuvipello-schedule-booking'),
        'retention' => __('Anonymise booking contact details this many days after the appointment (0 disables cleanup)', 'nuvipello-schedule-booking'),
        'signature' => __('Email signature', 'nuvipello-schedule-booking'), 'received' => __('Request received email', 'nuvipello-schedule-booking'),
        'approved' => __('Approval email', 'nuvipello-schedule-booking'), 'declined' => __('Decline email', 'nuvipello-schedule-booking'),
        'cancelled' => __('Cancellation email', 'nuvipello-schedule-booking'), 'staff' => __('New request email to staff', 'nuvipello-schedule-booking'),
    );
    echo '<div class="wrap"><h1>' . esc_html__('Booking settings', 'nuvipello-schedule-booking') . '</h1>';
    settings_errors();
    echo '<form method="post" action="options.php">';
    settings_fields('nuvsb_booking');
    echo '<p><label>' . esc_html__('Colour palette', 'nuvipello-schedule-booking') . ' <select name="nuvsb_booking_settings[palette]">';
    foreach (array('daisy','lotus','sky','leaf') as $colour) {
        echo '<option value="' . esc_attr($colour) . '" ' . selected($settings['palette'], $colour, false) . '>' . esc_html(ucfirst($colour)) . '</option>';
    }
    echo '</select></label></p>';
    echo '<p><label>' . esc_html__('Type of business', 'nuvipello-schedule-booking') . ' <select name="nuvsb_booking_settings[business_type]"><option value="">' . esc_html__('Not set', 'nuvipello-schedule-booking') . '</option>';
    foreach (nuvsb_business_types() as $type => $type_label) {
        echo '<option value="' . esc_attr($type) . '" ' . selected($settings['business_type'], $type, false) . '>' . esc_html($type_label) . '</option>';
    }
    echo '</select></label><br><span class="description">' . esc_html__('Used only to show information that fits your business. Nothing is sent anywhere.', 'nuvipello-schedule-booking') . '</span></p>';
    echo '<label><input type="checkbox" name="nuvsb_booking_settings[automatic]" value="1" ' . checked($settings['automatic'], 1, false) . '> ' . esc_html__('Automatically approve new requests', 'nuvipello-schedule-booking') . '</label>';
    echo '<p>' . esc_html__('Email placeholders: {name}, {appointment}, {guests}, {business}.', 'nuvipello-schedule-booking') . '</p><table class="form-table">';
    foreach ($labels as $key => $label) {
        $id = 'nuv-setting-' . $key;
        $name = 'nuvsb_booking_settings[' . $key . ']';
        echo '<tr><th><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
        if (in_array($key, array('received','approved','declined','cancelled','staff','signature','intro'), true)) {
            echo '<textarea rows="3" class="large-text" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">' . esc_textarea($settings[$key]) . '</textarea>';
        } else {
            $type = in_array($key, array('lead','maximum','retention'), true) ? 'number' : (in_array($key, array('logo','map','policy'), true) ? 'url' : ($key === 'recipient' ? 'email' : 'text'));
            echo '<input class="regular-text" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" type="' . esc_attr($type) . '" value="' . esc_attr($settings[$key]) . '">';
        }
        echo '</td></tr>';
    }
    echo '</table>';
    submit_button();
    echo '</form></div>';
}

add_action('admin_notices', function () {
    $screen = get_current_screen();
    if (!$screen || strpos($screen->id, 'nuv') === false || !current_user_can('manage_options')) { return; }
    if (!get_option('timezone_string')) {
        echo '<div class="notice notice-warning"><p><a href="' . esc_url(admin_url('options-general.php#timezone_string')) . '">' . esc_html__('Choose your city in WordPress time zone settings for daylight saving changes.', 'nuvipello-schedule-booking') . '</a></p></div>';
    }
    if (!nuvsb_booking_policy(nuvsb_booking_settings())) {
        echo '<div class="notice notice-warning"><p>' . esc_html__('Publish a privacy policy and select it in WordPress or Booking settings to accept new requests.', 'nuvipello-schedule-booking') . '</p></div>';
    }
});

function nuvsb_booking_mail($id, $event) {
    $s = nuvsb_booking_settings();
    $subjects = array('staff' => __('New booking request', 'nuvipello-schedule-booking'), 'received' => __('Booking request received', 'nuvipello-schedule-booking'), 'approved' => __('Booking confirmed', 'nuvipello-schedule-booking'), 'declined' => __('Booking request declined', 'nuvipello-schedule-booking'), 'cancelled' => __('Booking cancelled', 'nuvipello-schedule-booking'));
    $slot = get_post_meta($id, '_nuvsb_slot', true);
    $cfg = nuvsb_service_config(nuvsb_tour_service($slot));
    $subjects['reminder'] = 'Appointment reminder';
    $subjects['thanks'] = 'Thank you for your visit';
    if ($event === 'approved' && $cfg['confirmation']) { $s[$event] = $cfg['confirmation']; }
    if (in_array($event, array('reminder','thanks'), true)) { $s[$event] = $cfg[$event . '_text']; }
    $tokens = array('{business}' => $s['school'], '{name}' => get_post_meta($id, '_nuvsb_name', true), '{appointment}' => nuvsb_tour_label($slot) . ' (' . nuvsb_booking_zone() . ')', '{guests}' => get_post_meta($id, '_nuvsb_guests', true), '{school}' => $s['school']);
    $body = $s['logo'] ? '<img width="100" src="' . esc_url($s['logo']) . '" alt=""><br>' : '';
    $body .= '<strong>' . esc_html($s['school']) . '</strong><p>' . nl2br(esc_html(strtr($s[$event], $tokens))) . '</p>' . nl2br(esc_html($s['signature']));
    if (in_array($event, array('approved','reminder'), true)) {
        $body .= '<p>' . nl2br(esc_html(trim($s['address'] . "\n" . $cfg['directions']))) . '</p>';
        if ($s['map']) { $body .= '<p><a href="' . esc_url($s['map']) . '">View map</a></p>'; }
    }
    if ($event === 'thanks' && $cfg['registration']) {
        $body .= '<p><a href="' . esc_url($cfg['registration']) . '">Registration and further information</a></p>';
    }
    $to = $event === 'staff' ? $s['recipient'] : get_post_meta($id, '_nuvsb_email', true);
    if (!wp_mail($to, sanitize_text_field($s['school'] . ' · ' . $subjects[$event]), $body, array('Content-Type: text/html; charset=UTF-8'))) {
        nuvsb_tour_audit($id, __('Email could not be sent', 'nuvipello-schedule-booking') . ' · ' . $subjects[$event]);
        return false;
    }
    return true;
}

add_action('init', function () {
    if (!wp_next_scheduled('nuvsb_booking_cleanup')) { wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'nuvsb_booking_cleanup'); }
});
add_action('nuvsb_booking_cleanup', function () {
    $days = nuvsb_booking_settings()['retention'];
    if (!$days) { return; }
    $cutoff = time() - $days * DAY_IN_SECONDS;
    foreach (nuvsb_tour_requests() as $request) {
        $slot = get_post_meta($request->ID, '_nuvsb_slot', true);
        $start = (int) get_post_meta($slot, '_nuvsb_start', true);
        if (!$start || $start >= $cutoff || get_post_meta($request->ID, '_nuvsb_anonymised', true)) { continue; }
        foreach (array('_nuvsb_name','_nuvsb_email','_nuvsb_phone','_nuvsb_note','_nuvsb_policy','_nuvsb_consent_at','_nuvsb_answers') as $field) {
            delete_post_meta($request->ID, $field);
        }
        update_post_meta($request->ID, '_nuvsb_anonymised', 1);
    }
});
