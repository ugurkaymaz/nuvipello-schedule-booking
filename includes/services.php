<?php
defined('ABSPATH') || exit;
require_once __DIR__ . '/packs.php';

function nuvsb_service_defaults() {
    return array('capacity'=>1, 'duration'=>30, 'approval'=>'inherit', 'school'=>0, 'wording'=>'', 'fields'=>array(), 'custom'=>array(),
        'terms'=>'', 'holidays'=>'', 'directions'=>'', 'registration'=>'', 'reminder'=>0, 'thanks'=>0,
        'confirmation'=>'', 'reminder_text'=>'Upcoming appointment: {appointment}.',
        'thanks_text'=>'Thank you for your visit, {name}.', 'colour'=>'#45908a', 'price'=>'');
}

function nuvsb_service_term($slug) {
    return $slug ? get_term_by('slug', $slug, 'nuvsb_service') : false;
}

function nuvsb_service_config($slug) {
    $term = nuvsb_service_term($slug);
    $data = $term ? get_term_meta($term->term_id, '_nuvsb_config', true) : array();
    return array_merge(nuvsb_service_defaults(), is_array($data) ? $data : array());
}

function nuvsb_service_auto($config) {
    return $config['approval'] === 'inherit' ? (bool) nuvsb_booking_settings()['automatic'] : $config['approval'] === 'automatic';
}

add_action('init', function () {
    register_taxonomy('nuvsb_service', 'nuvsb_tour_slot', array('public'=>false, 'show_ui'=>false, 'rewrite'=>false, 'query_var'=>false));
    if (get_option('nuvsb_service_schema') === '1') { return; }
    $slugs = array('tour'=>true, 'consultation'=>true);
    $slots = nuvsb_tour_slots(false);
    foreach ($slots as $slot) { $slugs[nuvsb_tour_service($slot->ID)] = true; }
    foreach (array_keys($slugs) as $slug) {
        $slug = (string) $slug;
        if (!nuvsb_service_term($slug)) {
            $created = wp_insert_term(nuvsb_tour_service_label($slug), 'nuvsb_service', array('slug'=>$slug));
            if (is_wp_error($created) && !nuvsb_service_term($slug)) { return; }
        }
    }
    foreach ($slots as $slot) {
        $term = nuvsb_service_term(nuvsb_tour_service($slot->ID));
        if (!$term) { return; }
        update_post_meta($slot->ID, '_nuvsb_service_id', $term->term_id);
        if ((int) get_post_meta($slot->ID, '_nuvsb_service_id', true) !== (int) $term->term_id) { return; }
    }
    update_option('nuvsb_service_schema', '1', false);
}, 12);

function nuvsb_service_form_fields($config) {
    $fields = array_intersect_key(nuvsb_service_fields(), array_flip($config['fields']));
    return $fields + $config['custom'];
}

// Store a stable machine key separately from its editable display label.
function nuvsb_service_parse_fields($input) {
    $fields = array();
    foreach (preg_split('/\R/', trim($input), -1, PREG_SPLIT_NO_EMPTY) as $line) {
        $parts = array_map('trim', explode('|', $line));
        if (count($parts) < 3 || count($parts) > 4) { return false; }
        list($key, $label, $type) = $parts;
        if (!preg_match('/^[a-z][a-z0-9_]{0,30}$/D', $key) || !$label || isset($fields[$key]) || isset(nuvsb_service_fields()[$key])
            || !in_array($type, array('text','date','select','checkbox'), true)) { return false; }
        $choices = isset($parts[3]) ? array_values(array_unique(array_filter(array_map('trim', explode(',', $parts[3])), 'strlen'))) : array();
        if (($type === 'select') !== (bool) $choices || count($choices) > 40 || count($fields) >= 20) { return false; }
        $fields[$key] = array($label, $type, $choices);
    }
    return $fields;
}

function nuvsb_service_date($date) {
    $value = DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());
    return $value && $value->format('Y-m-d') === $date;
}

// A line is a single local date or an inclusive range separated by two dots.
function nuvsb_service_ranges($text) {
    $ranges = array();
    foreach (preg_split('/\R/', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $line) {
        $pair = array_map('trim', explode('..', trim($line)));
        $first = $pair[0];
        $last = $pair[1] ?? $first;
        if (count($pair) > 2 || !nuvsb_service_date($first) || !nuvsb_service_date($last) || $first > $last) { return false; }
        $ranges[] = array($first, $last);
    }
    return $ranges;
}

function nuvsb_service_in_ranges($day, $ranges) {
    foreach ($ranges as $range) {
        if ($range[0] <= $day && $day <= $range[1]) { return true; }
    }
    return false;
}

function nuvsb_service_open($slug, $start) {
    $config = nuvsb_service_config($slug);
    $day = wp_date('Y-m-d', $start);
    $terms = nuvsb_service_ranges($config['terms']);
    $holidays = nuvsb_service_ranges($config['holidays']);
    return is_array($terms) && is_array($holidays) && (!$terms || nuvsb_service_in_ranges($day, $terms)) && !nuvsb_service_in_ranges($day, $holidays);
}

/** True when an add-on (Schedule Booking Pro) supplies reminder and thank-you emails. */
function nuvsb_service_reminders_available() {
    return (bool) apply_filters('nuvsb_reminders_available', false);
}

function nuvsb_service_answers($config) {
    $answers = array();
    foreach (nuvsb_service_form_fields($config) as $key => $field) {
        $value = sanitize_text_field(nuvsb_tour_field('nuvsb_field_' . $key));
        if ($value === '') { continue; }
        if (wp_html_excerpt($value, 150) !== $value || ($field[1] === 'date' && !nuvsb_service_date($value))
            || ($field[1] === 'select' && !in_array($value, $field[2], true)) || ($field[1] === 'checkbox' && $value !== '1')) { return false; }
        $answers[$key] = array('label'=>$field[0], 'value'=>$field[1] === 'checkbox' ? 'Yes' : $value);
    }
    return $answers;
}

function nuvsb_service_admin_url($slug = '') {
    return add_query_arg(array('page'=>'nuv-services','service'=>$slug), admin_url('admin.php'));
}

add_action('admin_menu', function () {
    add_submenu_page('nuvipello-schedule-booking',__('Services', 'nuvipello-schedule-booking'),__('Services', 'nuvipello-schedule-booking'),'manage_options','nuv-services','nuvsb_service_admin');
}, 20);

add_action('admin_post_nuvsb_service_save', function () {
    if (!current_user_can('manage_options')) { wp_die(esc_html__('Access denied.', 'nuvipello-schedule-booking'), 403); }
    check_admin_referer('nuvsb_service_save');
    $preset = sanitize_key(nuvsb_tour_field('preset'));
    if ($preset !== '') {
        $first = nuvsb_install_pack($preset);
        if (is_wp_error($first)) { nuvsb_service_fail('failed'); }
        wp_safe_redirect(add_query_arg('nuvsb_msg', 'pack', nuvsb_service_admin_url($first))); exit;
    }
    $name = sanitize_text_field(nuvsb_tour_field('title'));
    $existing = nuvsb_tour_field('existing');
    $slug = $existing ?: sanitize_title($name);
    $term = nuvsb_service_term($slug);
    if (!$name || !$slug || ($existing ? !$term : $term)) { nuvsb_service_fail('name', $existing); }
    $config = nuvsb_service_defaults();
    foreach (array('duration'=>1440,'capacity'=>50) as $key=>$max) {
        $config[$key] = filter_var(nuvsb_tour_field($key), FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1,'max_range'=>$max)));
        if (!$config[$key]) { nuvsb_service_fail('number', $existing); }
    }
    $previous = $term ? nuvsb_service_config($slug) : nuvsb_service_defaults();
    foreach (array('terms','holidays','directions','confirmation','reminder_text','thanks_text') as $key) {
        $config[$key] = (!nuvsb_service_reminders_available() && in_array($key, array('reminder_text','thanks_text'), true)) ? $previous[$key] : sanitize_textarea_field(nuvsb_tour_field($key));
    }
    if (false === nuvsb_service_ranges($config['terms']) || false === nuvsb_service_ranges($config['holidays'])) { nuvsb_service_fail('dates', $existing); }
    $previous = $term ? nuvsb_service_config($slug) : nuvsb_service_defaults();
    foreach (array('reminder','thanks') as $key) { $config[$key] = nuvsb_service_reminders_available() ? nuvsb_tour_field($key) === '1' : $previous[$key]; }
    $config['fields'] = array_values(array_filter(array_keys(nuvsb_service_fields()), function ($key) { return nuvsb_tour_field('field_' . $key) === '1'; }));
    $config['custom'] = nuvsb_service_parse_fields(sanitize_textarea_field(nuvsb_tour_field('custom')));
    if (false === $config['custom']) { nuvsb_service_fail('fields', $existing); }
    $config['wording'] = nuvsb_tour_field('wording');
    if (!isset(nuvsb_wording_sets()[$config['wording']])) { $config['wording'] = 'default'; }
    $config['approval'] = nuvsb_tour_field('approval');
    if (!in_array($config['approval'], array('inherit','manual','automatic'), true)) { nuvsb_service_fail('approval', $existing); }
    $config['registration'] = esc_url_raw(nuvsb_tour_field('registration'), array('https','http'));
    $config['price'] = sanitize_text_field(nuvsb_tour_field('price'));
    $config['colour'] = sanitize_hex_color(nuvsb_tour_field('colour')) ?: '#45908a';
    $args = array('name'=>$name,'slug'=>$slug,'description'=>sanitize_textarea_field(nuvsb_tour_field('description')));
    $data = $term ? wp_update_term($term->term_id, 'nuvsb_service', $args) : wp_insert_term($name, 'nuvsb_service', $args);
    if (is_wp_error($data)) { nuvsb_service_fail('failed', isset($slug) ? $slug : ''); }
    $extended = apply_filters('nuvsb_service_save_config', $config, $slug, $previous);
    if (is_array($extended)) { $config = array_merge($config, $extended); } // add-ons must sanitise what they add
    update_term_meta($data['term_id'], '_nuvsb_config', wp_slash($config));
    do_action('nuvsb_service_saved', $slug, $config);
    wp_safe_redirect(add_query_arg('nuvsb_msg', 'saved', nuvsb_service_admin_url($slug))); exit;
});

require_once __DIR__ . '/services-admin.php';
