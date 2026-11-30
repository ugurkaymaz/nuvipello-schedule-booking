<?php
/**
 * Plugin Name: Nuvipello Schedule Booking
 * Description: Offer appointments and manage booking requests from WordPress.
 * Version: 0.8.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Plugin URI: https://nuvipello.com/schedule-booking
 * Author: Nuvipello
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: nuvipello-schedule-booking
 * Domain Path: /languages
 */
defined('ABSPATH') || exit;
define('NUVSB_VERSION', '0.8.0');
require_once __DIR__ . '/contact.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/includes/services.php';
register_deactivation_hook(__FILE__, function () { wp_clear_scheduled_hook('nuvsb_booking_cleanup'); });


require_once __DIR__ . '/validation.php';

add_action('init', function () {
    load_plugin_textdomain('nuvipello-schedule-booking', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

add_action('init', function () {
    foreach (array('nuvsb_tour_slot', 'nuvsb_tour_request') as $type) {
        register_post_type($type, array('public' => false, 'show_ui' => false, 'supports' => array('title')));
    }
});

function nuvsb_tour_install_roles() {
    if ('1' === get_option('nuvsb_schedule_roles_version')) {
        return;
    }
    add_role('nuvsb_tour_manager', __('Tour Manager', 'nuvipello-schedule-booking'), array('read' => true, 'nuvsb_manage_schedule' => true));
    foreach (array('administrator', 'nuvsb_tour_manager') as $name) {
        $role = get_role($name);
        if ($role) {
            $role->add_cap('nuvsb_manage_schedule');
        }
    }
    update_option('nuvsb_schedule_roles_version', '1', false);
}
register_activation_hook(__FILE__, 'nuvsb_tour_install_roles');
add_action('admin_init', 'nuvsb_tour_install_roles');

function nuvsb_tour_audit($record, $event) {
    add_post_meta($record, '_nuvsb_audit', array(
        'start' => (int) get_post_meta(get_post_type($record) === 'nuvsb_tour_slot' ? $record : get_post_meta($record, '_nuvsb_slot', true), '_nuvsb_start', true),
        'event' => $event, 'user' => get_current_user_id(), 'time' => time(),
    ));
}

add_action('admin_menu', function () {
    add_menu_page(__('Schedule Booking', 'nuvipello-schedule-booking'), __('Schedule Booking', 'nuvipello-schedule-booking'), 'nuvsb_manage_schedule', 'nuvipello-schedule-booking', 'nuvsb_tour_admin', 'dashicons-calendar-alt');
});

function nuvsb_tour_slots($future = true) {
    $args = array(
        'post_type' => 'nuvsb_tour_slot', 'post_status' => 'private', 'posts_per_page' => -1,
        'meta_key' => '_nuvsb_start', 'orderby' => 'meta_value_num', 'order' => 'ASC', 'no_found_rows' => true,
    );
    if ($future) {
        $args['meta_query'] = array(array('key' => '_nuvsb_start', 'value' => time(), 'compare' => '>', 'type' => 'NUMERIC'));
    }
    return get_posts($args);
}

function nuvsb_tour_requests($slot = 0) {
    $args = array('post_type' => 'nuvsb_tour_request', 'post_status' => 'private', 'posts_per_page' => -1, 'no_found_rows' => true);
    if ($slot) {
        $args['meta_query'] = array(array('key' => '_nuvsb_slot', 'value' => $slot, 'type' => 'NUMERIC'));
    }
    return get_posts($args);
}

function nuvsb_tour_available($slot) {
    $capacity = (int) get_post_meta($slot, '_nuvsb_capacity', true);
    foreach (nuvsb_tour_requests($slot) as $request) {
        if (in_array(get_post_meta($request->ID, '_nuvsb_state', true), array('pending', 'approved'), true)) {
            $capacity -= max(1, (int) get_post_meta($request->ID, '_nuvsb_guests', true));
        }
    }
    return max(0, $capacity);
}

function nuvsb_tour_field($name) {
    return isset($_POST[$name]) && is_string($_POST[$name]) ? wp_unslash($_POST[$name]) : '';
}

function nuvsb_tour_admin_redirect($result) {
    $page = absint(nuvsb_tour_field('nuvsb_manager_page'));
    $url = nuvsb_tour_manager_url($page);
    wp_safe_redirect(add_query_arg('nuvsb_tour_result', $result, $url), 303);
    exit;
}

function nuvsb_tour_manager_url($page) {
    if ($page && 'page' === get_post_type($page) && 'publish' === get_post_status($page)) {
        return get_permalink($page);
    }
    return add_query_arg('page', 'nuvipello-schedule-booking', admin_url('admin.php'));
}

function nuvsb_tour_slot_archived($slot) {
    return '1' === get_post_meta($slot, '_nuvsb_archived', true);
}

function nuvsb_tour_slot_closed($slot) {
    return '1' === get_post_meta($slot, '_nuvsb_closed', true) || nuvsb_tour_slot_archived($slot);
}

function nuvsb_tour_lock($slot, $callback) {
    global $wpdb;
    $lock = 'nuvsb_tour_' . md5(DB_NAME . ':' . $wpdb->prefix . ':' . $slot);
    if ('1' !== (string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 3)', $lock))) {
        return 'retry';
    }
    try {
        return $callback();
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
}

function nuvsb_tour_service($slot) {
    $id = (int) get_post_meta($slot, '_nuvsb_service_id', true);
    $term = $id ? get_term($id, 'nuvsb_service') : null;
    return $term && !is_wp_error($term) ? $term->slug : (get_post_meta($slot, '_nuvsb_service', true) ?: 'tour');
}

function nuvsb_tour_service_label($service) {
    return ucfirst(str_replace('-', ' ', (string) $service));
}

function nuvsb_tour_services() {
    $services = array();
    $terms = get_terms(array('taxonomy'=>'nuvsb_service', 'hide_empty'=>false));
    if (!is_wp_error($terms)) {
        foreach ($terms as $term) { $services[$term->slug] = $term->name; }
    }
    natcasesort($services);
    return $services;
}

function nuvsb_tour_posted_service() {
    $selected = nuvsb_tour_field('service');
    return nuvsb_service_term($selected) ? $selected : '';
}

function nuvsb_tour_event_label($event) {
    $known = array(
        'Slot created' => __('Slot created', 'nuvipello-schedule-booking'),
        'Slot updated' => __('Slot updated', 'nuvipello-schedule-booking'),
        'Slot closed' => __('Slot closed', 'nuvipello-schedule-booking'),
        'Slot reopened' => __('Slot reopened', 'nuvipello-schedule-booking'),
        'Slot archived' => __('Slot archived', 'nuvipello-schedule-booking'),
        'Request approved' => __('Request approved', 'nuvipello-schedule-booking'),
        'Request declined' => __('Request declined', 'nuvipello-schedule-booking'),
    );
    return isset($known[$event]) ? $known[$event] : $event;
}

function nuvsb_tour_localize_script() {
    wp_localize_script('nuvipello-schedule', 'nuvBookingText', array(
        'palette' => __('Colour palette', 'nuvipello-schedule-booking'),
        'date' => __('Choose a date', 'nuvipello-schedule-booking'),
        'time' => __('Choose a time', 'nuvipello-schedule-booking'),
        'selectDate' => __('Select a date to see available times.', 'nuvipello-schedule-booking'),
        'enough' => __('Choose a time with enough places for your group.', 'nuvipello-schedule-booking'),
        'selectTime' => __('Choose a date and time.', 'nuvipello-schedule-booking'),
        'oneLeft' => __('Only 1 spot left', 'nuvipello-schedule-booking'),
        'twoLeft' => __('Only 2 spots left', 'nuvipello-schedule-booking'),
        'free' => __('%d places free', 'nuvipello-schedule-booking'),
        'available' => __('%d available', 'nuvipello-schedule-booking'),
        'Daisy' => __('Daisy', 'nuvipello-schedule-booking'),
        'Lotus' => __('Lotus', 'nuvipello-schedule-booking'),
        'Sky' => __('Sky', 'nuvipello-schedule-booking'),
        'Leaf' => __('Leaf', 'nuvipello-schedule-booking'),
    ));
}

function nuvsb_tour_label($slot) {
    $time = (int) get_post_meta($slot, '_nuvsb_start', true);
    return $time ? wp_date(get_option('date_format') . ' · ' . get_option('time_format'), $time) : __('Unavailable', 'nuvipello-schedule-booking');
}

add_action('admin_post_nuvsb_tour_slot', function () {
    if (!current_user_can('nuvsb_manage_schedule')) {
        wp_die('Access denied.', '', array('response' => 403));
    }
    check_admin_referer('nuvsb_tour_slot');
    $raw = nuvsb_tour_field('start');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $raw)) {
        nuvsb_tour_admin_redirect('invalid');
    }
    $service = nuvsb_tour_posted_service();
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $raw, wp_timezone());
    $capacity = filter_var(nuvsb_tour_field('capacity'), FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 50)));
    if (!$service || !$date || $date->format('Y-m-d\TH:i') !== $raw || $date->getTimestamp() <= time() || !$capacity || !nuvsb_service_open($service, $date->getTimestamp())) {
        nuvsb_tour_admin_redirect('invalid');
    }
    foreach (nuvsb_tour_slots() as $slot) {
        if (!nuvsb_tour_slot_archived($slot->ID) && (int) get_post_meta($slot->ID, '_nuvsb_start', true) === $date->getTimestamp() && nuvsb_tour_service($slot->ID) === $service) {
            nuvsb_tour_admin_redirect('duplicate');
        }
    }
    $id = wp_insert_post(array(
        'post_type' => 'nuvsb_tour_slot', 'post_status' => 'private', 'post_title' => $raw,
        'meta_input' => array('_nuvsb_start' => $date->getTimestamp(), '_nuvsb_capacity' => $capacity, '_nuvsb_service' => $service, '_nuvsb_service_id' => nuvsb_service_term($service)->term_id),
    ), true);
    if (!is_wp_error($id) && $id) {
        nuvsb_tour_audit($id, 'Slot created');
    }
    nuvsb_tour_admin_redirect(is_wp_error($id) || !$id ? 'failed' : 'saved');
});

add_action('admin_post_nuvsb_tour_decision', function () {
    if (!current_user_can('nuvsb_manage_schedule')) {
        wp_die(__('Access denied.', 'nuvipello-schedule-booking'), '', array('response' => 403));
    }
    $id = absint(nuvsb_tour_field('request'));
    check_admin_referer('nuvsb_tour_decision_' . $id);
    $state = nuvsb_tour_field('decision');
    $current = get_post_meta($id, '_nuvsb_state', true);

    if ('nuvsb_tour_request' !== get_post_type($id) || !in_array($state, array('approved', 'declined'), true)
        || !in_array($current, array('pending', 'approved'), true)
        || ('approved' === $state && 'pending' !== $current)) {
        nuvsb_tour_admin_redirect('invalid');
    }
    $updated = update_post_meta($id, '_nuvsb_state', $state, $current);
    if ($updated) {
        if ($state === 'approved') { do_action('nuvsb_request_approved', $id); }
        if (get_post_meta($id, '_nuvsb_email', true)) {
            nuvsb_booking_mail($id, $current === 'approved' ? 'cancelled' : $state);
        }
        nuvsb_tour_audit($id, $current === 'approved' && $state === 'declined' ? 'Request cancelled' : 'Request ' . $state);
    }
    nuvsb_tour_admin_redirect($updated ? 'saved' : 'failed');
});

function nuvsb_tour_admin($manager_page = 0) {
    if (!current_user_can('nuvsb_manage_schedule')) {
        return;
    }
    $messages = array('saved' => __('Saved.', 'nuvipello-schedule-booking'), 'invalid' => __('Check the date, capacity or request status.', 'nuvipello-schedule-booking'), 'failed' => __('The change could not be saved.', 'nuvipello-schedule-booking'), 'duplicate' => __('A slot already exists at that time.', 'nuvipello-schedule-booking'), 'reserved' => __('A slot with reserved places cannot be removed or have capacity lowered below those places. A slot with booking history keeps its date and service.', 'nuvipello-schedule-booking'), 'retry' => __('The slot is busy. Please try again.', 'nuvipello-schedule-booking'));
    $result = isset($_GET['nuvsb_tour_result']) && is_string($_GET['nuvsb_tour_result']) ? sanitize_key(wp_unslash($_GET['nuvsb_tour_result'])) : '';
    require __DIR__ . '/dashboard.php';
}

function nuvsb_tour_show_audit() {
    if (!current_user_can('nuvsb_manage_schedule')) {
        return;
    }
    $events = array();
    foreach (array_merge(nuvsb_tour_slots(false), nuvsb_tour_requests()) as $record) {
        foreach (get_post_meta($record->ID, '_nuvsb_audit') as $event) {
            $event['record'] = $record->ID;
            $events[] = $event;
        }
    }
    usort($events, function ($a, $b) {
        return $b['time'] <=> $a['time'];
    });
    if (!$events) {
        echo '<p>' . esc_html(__('No activity yet.', 'nuvipello-schedule-booking')) . '</p>';
        return;
    }
    $actions = array(
        'Slot created' => __('Slot created', 'nuvipello-schedule-booking'),
        'Slot archived' => __('Slot archived', 'nuvipello-schedule-booking'),
        'Slot reopened' => __('Slot reopened', 'nuvipello-schedule-booking'),
        'Slot updated' => __('Slot updated', 'nuvipello-schedule-booking'),
        'Slot closed' => __('Slot closed', 'nuvipello-schedule-booking'),
        'Request approved' => __('Request approved', 'nuvipello-schedule-booking'),
        'Request declined' => __('Request declined', 'nuvipello-schedule-booking'),
        'Request cancelled' => __('Request cancelled', 'nuvipello-schedule-booking'),
    );
    echo '<ul class="nuv-db-tl">';
    foreach (array_slice($events, 0, 25) as $event) {
        $record = $event['record'];
        $start = $event['start'] ?? 0;
        if (!$start) {
            $slot = get_post_type($record) === 'nuvsb_tour_slot' ? $record : (int) get_post_meta($record, '_nuvsb_slot', true);
            $start = (int) get_post_meta($slot, '_nuvsb_start', true);
        }
        $action = $actions[$event['event']] ?? $event['event'];
        $is_request = get_post_type($record) === 'nuvsb_tour_request';
        $subject = $is_request ? get_post_meta($record, '_nuvsb_name', true) : ucfirst(str_replace('-', ' ', nuvsb_tour_service($record)));
        if ($subject !== '') {
            $action .= ' · ' . $subject;
        }
        $title = $start ? $action . ' · ' . wp_date('j M ' . get_option('time_format'), $start) : $action;
        $day = wp_date('Y-m-d', $event['time']) === wp_date('Y-m-d') ? __('Today', 'nuvipello-schedule-booking') : wp_date('j M', $event['time']);
        $actor = get_userdata($event['user']);
        $person = $actor ? $actor->display_name : sprintf(__('User #%d', 'nuvipello-schedule-booking'), $event['user']);
        echo '<li><strong>' . esc_html($title) . '</strong><small>' . esc_html($day . ' · ' . wp_date(get_option('time_format'), $event['time']) . ' · ' . $person) . '</small></li>';
    }
    echo '</ul>';
}

add_action('wp_enqueue_scripts', function () {
    wp_register_script('nuvipello-schedule', plugins_url('schedule.js', __FILE__), array(), '0.5.0', true);
    nuvsb_tour_localize_script();
    wp_register_style('nuvipello-schedule', plugins_url('schedule.css', __FILE__), array(), '0.5.0');
    $post = get_queried_object();
    if ($post instanceof WP_Post && (has_shortcode($post->post_content, 'nuvipello_schedule') || has_shortcode($post->post_content, 'nuvipello_tour_booking'))) {
        wp_enqueue_style('nuvipello-validation', plugins_url('validation.css', __FILE__), array(), '0.5.0');
        wp_enqueue_style('nuvipello-visitor', plugins_url('visitor.css', __FILE__), array('nuvipello-schedule', 'nuvipello-validation'), '0.5.0');
    }
    if ($post instanceof WP_Post && (has_shortcode($post->post_content, 'nuvipello_schedule') || has_shortcode($post->post_content, 'nuvipello_tour_booking') || has_shortcode($post->post_content, 'nuvipello_schedule_manager') || has_shortcode($post->post_content, 'nuvipello_tour_manager'))) {
        wp_enqueue_style('nuvipello-schedule');
    }
});

function nuvsb_tour_booking_form($attributes = array(), $content = null, $tag = '') {
    $settings = nuvsb_booking_settings();
    $rules = nuvsb_tour_rules();
    $policy = nuvsb_booking_policy($settings);
    $attributes = shortcode_atts(array('demo' => '0', 'service' => $tag === 'nuvipello_tour_booking' ? 'tour' : ''), (array) $attributes);
    $service = sanitize_title($attributes['service']);
    $choose_service = !$service;
    if (!$service && isset($_GET['nuvsb_service']) && is_string($_GET['nuvsb_service'])) {
        $candidate = sanitize_title(wp_unslash($_GET['nuvsb_service']));
        if (nuvsb_service_term($candidate)) { $service = $candidate; }
    }
    $config = nuvsb_service_config($service);
    $settings['automatic'] = nuvsb_service_auto($config);
    nuvsb_tour_enqueue_validation();
    wp_enqueue_script('nuvipello-schedule');
    wp_enqueue_style('nuvipello-schedule');
    $options = array();
    foreach (nuvsb_tour_slots() as $slot) {
        $start = (int) get_post_meta($slot->ID, '_nuvsb_start', true);
        if (($rules['max_advance_days'] && $start > time() + $rules['max_advance_days'] * DAY_IN_SECONDS) || $start <= time() + $rules['min_notice_hours'] * HOUR_IN_SECONDS || nuvsb_tour_slot_closed($slot->ID) || !nuvsb_service_open(nuvsb_tour_service($slot->ID), $start) || ($service && $service !== nuvsb_tour_service($slot->ID))) {
            continue;
        }
        $available = nuvsb_tour_available($slot->ID);
        if ($available) {
            $start = (int) get_post_meta($slot->ID, '_nuvsb_start', true);
            $options[$slot->ID] = array(
                'key' => wp_date('Y-m-d', $start),
                'weekday' => wp_date('D', $start),
                'day' => wp_date('j', $start),
                'month' => wp_date('M Y', $start),
                'date' => wp_date(get_option('date_format'), $start),
                'time' => wp_date(get_option('time_format'), $start) . ($service ? '' : ' · ' . nuvsb_tour_service($slot->ID)),
                'available' => $available,
                'capacity' => (int) get_post_meta($slot->ID, '_nuvsb_capacity', true),
            );
        }
    }
    $messages = array(
        'confirmed' => __('Your booking is confirmed.', 'nuvipello-schedule-booking'),
        'received' => __('Your request was received. The organiser will review it.', 'nuvipello-schedule-booking'),
        'invalid' => __('Check your details and try again.', 'nuvipello-schedule-booking'),
        'unavailable' => __('That appointment is no longer available. Please choose another.', 'nuvipello-schedule-booking'),
        'retry' => __('Your request could not be saved. Please try again.', 'nuvipello-schedule-booking'),
    );
    $result = isset($_GET['nuvsb_tour']) && is_string($_GET['nuvsb_tour']) ? sanitize_key(wp_unslash($_GET['nuvsb_tour'])) : '';
    wp_enqueue_style('nuvipello-visitor', plugins_url('visitor.css', __FILE__), array('nuvipello-schedule', 'nuvipello-validation'), '0.5.0');
    $uid = wp_unique_id('nuv-visit-');
    ob_start();
    include __DIR__ . '/visitor.php';
    return ob_get_clean();
}
add_shortcode('nuvipello_tour_booking', 'nuvsb_tour_booking_form');
add_shortcode('nuvipello_schedule', 'nuvsb_tour_booking_form');

function nuvsb_tour_submit_request() {
    $settings = nuvsb_booking_settings();
    $page_id = absint(nuvsb_tour_field('return_page'));
    $return = 'page' === get_post_type($page_id) && 'publish' === get_post_status($page_id) ? get_permalink($page_id) : home_url('/');
    $slot = absint(nuvsb_tour_field('slot'));
    $name = trim(sanitize_text_field(nuvsb_tour_field('name')));
    $email = sanitize_email(nuvsb_tour_field('email'));
    $guests = filter_var(nuvsb_tour_field('guests') ?: '1', FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 50)));
    $phone = sanitize_text_field(nuvsb_tour_field('phone'));
    $note = sanitize_textarea_field(nuvsb_tour_field('note'));
    $result = 'invalid';
    if (wp_verify_nonce(nuvsb_tour_field('_nuvsb_tour_nonce'), 'nuvsb_tour_request') && nuvsb_booking_policy($settings) && hash_equals(hash('sha256', nuvsb_booking_policy($settings)), nuvsb_tour_field('policy_version')) && nuvsb_tour_field('privacy_ack') === '1' && $guests <= nuvsb_tour_rules()['max_guests'] && $name && strlen($name) <= 400 && is_email($email) && $guests && strlen($phone) <= 160 && strlen($note) <= 2000) {
        $result = nuvsb_tour_lock($slot, function () use ($slot, $name, $email, $guests, $phone, $note) {
            return nuvsb_tour_save_request($slot, $name, $email, $guests, $phone, $note);
        });
    }
    if (is_int($result)) {
        $id = $result;
        $approved = get_post_meta($id, '_nuvsb_state', true) === 'approved';
        if ($approved) { do_action('nuvsb_request_approved', $id); }
        nuvsb_booking_mail($id, $approved ? 'approved' : 'received');
        nuvsb_booking_mail($id, 'staff');
        $result = $approved ? 'confirmed' : 'received';
        $receipt = wp_generate_password(32, false);
        set_transient('nuvsb_visit_' . $receipt, array(
            'page' => $page_id, 'service' => nuvsb_tour_service($slot), 'result' => $result,
            'start' => (int) get_post_meta($slot, '_nuvsb_start', true), 'guests' => (int) $guests,
        ), 15 * MINUTE_IN_SECONDS);
        $return = add_query_arg('nuvsb_receipt', $receipt, $return);
    }
    if ($slot && get_post_type($slot) === 'nuvsb_tour_slot') { $return = add_query_arg('nuvsb_service', nuvsb_tour_service($slot), $return); }
    wp_safe_redirect(add_query_arg('nuvsb_tour', $result, $return), 303);
    exit;
}

function nuvsb_tour_save_request($slot, $name, $email, $guests, $phone, $note) {
    $settings = nuvsb_booking_settings();
    if ('nuvsb_tour_slot' !== get_post_type($slot) || 'private' !== get_post_status($slot) || nuvsb_tour_slot_closed($slot)
        || (int) get_post_meta($slot, '_nuvsb_start', true) <= time() + nuvsb_tour_rules()['min_notice_hours'] * HOUR_IN_SECONDS) {
        return 'unavailable';
    }
    $slug = nuvsb_tour_service($slot);
    $start = (int) get_post_meta($slot, '_nuvsb_start', true);
    if (!nuvsb_service_open($slug, $start)) { return 'unavailable'; }
    $config = nuvsb_service_config($slug);
    $answers = nuvsb_service_answers($config);
    if ($answers === false) { return 'invalid'; }
    foreach (nuvsb_tour_requests($slot) as $request) {
        if (in_array(get_post_meta($request->ID, '_nuvsb_state', true), array('pending', 'approved'), true)
            && 0 === strcasecmp($email, (string) get_post_meta($request->ID, '_nuvsb_email', true))) {
            return 'received';
        }
    }
    if ($guests > nuvsb_tour_available($slot)) {
        return 'unavailable';
    }
    $id = wp_insert_post(wp_slash(array(
        'post_type' => 'nuvsb_tour_request', 'post_status' => 'private', 'post_title' => __('Tour request', 'nuvipello-schedule-booking'),
        'meta_input' => array('_nuvsb_slot' => $slot, '_nuvsb_name' => $name, '_nuvsb_email' => $email, '_nuvsb_guests' => $guests, '_nuvsb_phone' => $phone, '_nuvsb_note' => $note, '_nuvsb_answers' => $answers, '_nuvsb_state' => nuvsb_service_auto($config) ? 'approved' : 'pending', '_nuvsb_policy' => nuvsb_booking_policy($settings), '_nuvsb_consent_at' => time()),
    )), true);
    return is_wp_error($id) || !$id ? 'retry' : (int) $id;
}
add_action('admin_post_nuvsb_tour_request', 'nuvsb_tour_submit_request');
add_action('admin_post_nopriv_nuvsb_tour_request', 'nuvsb_tour_submit_request');

add_action('template_redirect', function () {
    $page = get_queried_object();
    if ($page instanceof WP_Post && (has_shortcode($page->post_content, 'nuvipello_schedule_manager') || has_shortcode($page->post_content, 'nuvipello_tour_manager'))) {
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
    }
});

function nuvsb_tour_manager_panel() {
    if (!is_singular('page')) {
        return '';
    }
    $page = get_queried_object_id();
    $url = nuvsb_tour_manager_url($page);
    wp_enqueue_script('nuvipello-schedule');
    wp_enqueue_style('nuvipello-schedule');
    if (!is_user_logged_in()) {
        return '<div class="nuv-booking-ui nuv-login"><section class="nuv-card"><h2>' . esc_html__('Staff sign in', 'nuvipello-schedule-booking') . '</h2>' . wp_login_form(array('echo' => false, 'redirect' => $url))
            . '<p><a href="' . esc_url(wp_lostpassword_url($url)) . '">' . esc_html__('Forgot your password?', 'nuvipello-schedule-booking') . '</a></p></section></div>';
    }
    if (!current_user_can('nuvsb_manage_schedule')) {
        return '<p>' . esc_html__('This account does not have permission to manage bookings.', 'nuvipello-schedule-booking') . '</p>';
    }
    wp_enqueue_style('nuvipello-schedule');
    ob_start();
    nuvsb_tour_admin($page);
    return ob_get_clean();
}
add_shortcode('nuvipello_schedule_manager', 'nuvsb_tour_manager_panel');
add_shortcode('nuvipello_tour_manager', 'nuvsb_tour_manager_panel');

add_action('admin_post_nuvsb_tour_manage_slot', function () {
    if (!current_user_can('nuvsb_manage_schedule')) {
        wp_die('Access denied.', '', array('response' => 403));
    }
    $slot = absint(nuvsb_tour_field('slot'));
    check_admin_referer('nuvsb_tour_manage_slot_' . $slot);
    if ('nuvsb_tour_slot' !== get_post_type($slot) || 'private' !== get_post_status($slot)) {
        nuvsb_tour_admin_redirect('invalid');
    }
    $operation = nuvsb_tour_field('operation');
    $result = nuvsb_tour_lock($slot, function () use ($slot, $operation) {
        if (nuvsb_tour_slot_archived($slot)) {
            return 'invalid';
        }
        if ('archive' === $operation) {
            $capacity = (int) get_post_meta($slot, '_nuvsb_capacity', true);
            if (nuvsb_tour_available($slot) < $capacity) {
                return 'reserved';
            }
            if (!update_post_meta($slot, '_nuvsb_archived', '1')) {
                return 'failed';
            }
            nuvsb_tour_audit($slot, 'Slot archived');
            return 'saved';
        }
        if (in_array($operation, array('close', 'reopen'), true)) {
            $flag = $operation === 'close' ? '1' : '0';
            update_post_meta($slot, '_nuvsb_closed', $flag);
            if ($flag !== get_post_meta($slot, '_nuvsb_closed', true)) {
                return 'failed';
            }
            nuvsb_tour_audit($slot, $operation === 'close' ? 'Slot closed' : 'Slot reopened');
            return 'saved';
        }
        if ('update' !== $operation) {
            return 'invalid';
        }
        $raw = nuvsb_tour_field('start');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $raw)) {
            return 'invalid';
        }
        $service = nuvsb_tour_posted_service();
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $raw, wp_timezone());
        $capacity = filter_var(nuvsb_tour_field('capacity'), FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 50)));
        if (!$service || !$date || $date->format('Y-m-d\TH:i') !== $raw || !$capacity || $date->getTimestamp() <= time() || !nuvsb_service_open($service, $date->getTimestamp())) {
            return 'invalid';
        }
        $start = $date->getTimestamp();
        $old_capacity = (int) get_post_meta($slot, '_nuvsb_capacity', true);
        $reserved = $old_capacity - nuvsb_tour_available($slot);
        if ($capacity < $reserved || (nuvsb_tour_requests($slot)
            && ($start !== (int) get_post_meta($slot, '_nuvsb_start', true) || $service !== nuvsb_tour_service($slot)))) {
            return 'reserved';
        }
        foreach (nuvsb_tour_slots() as $other) {
            if ((int) $other->ID !== $slot && !nuvsb_tour_slot_archived($other->ID) && $start === (int) get_post_meta($other->ID, '_nuvsb_start', true)
                && $service === nuvsb_tour_service($other->ID)) {
                return 'duplicate';
            }
        }
        $updated = wp_update_post(array(
            'ID' => $slot,
            'post_title' => $raw,
            'meta_input' => array('_nuvsb_start' => $start, '_nuvsb_capacity' => $capacity, '_nuvsb_service' => $service, '_nuvsb_service_id' => nuvsb_service_term($service)->term_id),
        ), true);
        if (is_wp_error($updated) || !$updated) {
            return 'failed';
        }
        nuvsb_tour_audit($slot, 'Slot updated');
        return 'saved';
    });
    nuvsb_tour_admin_redirect($result);
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ('toplevel_page_nuvipello-schedule-booking' === $hook) {
        wp_enqueue_script('nuvipello-schedule', plugins_url('schedule.js', __FILE__), array(), '0.5.0', true);
        nuvsb_tour_localize_script();
        wp_enqueue_style('nuvipello-schedule', plugins_url('schedule.css', __FILE__), array(), '0.5.0');
    }
});
