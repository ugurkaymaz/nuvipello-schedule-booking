<?php
defined('ABSPATH') || exit;

/*
 * Industry packs, wording sets and the field library.
 * Everything here is data. Other plugins can add sectors with the filters
 * nuvsb_packs, nuvsb_wording_sets, nuvsb_service_field_groups and nuvsb_service_fields.
 * Sector packs ship in the separate Schedule Booking Pro add-on.
 */

/** Labels shown on the visitor form. A service picks one set. */
function nuvsb_wording_sets() {
    $td = 'nuvipello-schedule-booking';
    $sets = array(
        'default' => array(__('Standard', $td), __('Your name', $td), __('Number of guests', $td)),
    );
    $out = array();
    foreach ($sets as $id => $set) {
        $out[$id] = array('label' => $set[0], 'name' => $set[1], 'guests' => $set[2]);
    }
    $filtered = apply_filters('nuvsb_wording_sets', $out);
    return is_array($filtered) && isset($filtered['default']) ? $filtered : $out;
}

function nuvsb_service_wording($config) {
    $sets = nuvsb_wording_sets();
    $id = isset($config['wording']) ? (string) $config['wording'] : '';
    if (!isset($sets[$id])) {
        $id = !empty($config['school']) && isset($sets['education']) ? 'education' : 'default'; // services saved before wording sets existed
    }
    return $sets[$id] + $sets['default'];
}

function nuvsb_service_field_groups() {
    $td = 'nuvipello-schedule-booking';
    $groups = array(
        'general' => __('General', $td),
        'appointments' => __('Appointments', $td),
    );
    $filtered = apply_filters('nuvsb_service_field_groups', $groups);
    return is_array($filtered) ? $filtered : $groups;
}

/** Ready-made optional fields: key => array(label, type, choices, group). */
function nuvsb_service_fields() {
    $td = 'nuvipello-schedule-booking';
    $fields = array(
        'company' => array(__('Company or organisation', $td), 'text', array(), 'general'),
        'reason' => array(__('Reason for booking', $td), 'text', array(), 'general'),
        'contact_method' => array(__('Preferred way to be contacted', $td), 'select', array(__('Email', $td), __('Phone', $td), __('Either', $td)), 'general'),
        'how_heard' => array(__('How did you hear about us?', $td), 'text', array(), 'general'),
        'accessibility' => array(__('Access or accessibility needs', $td), 'text', array(), 'general'),
        'returning' => array(__('I have booked before', $td), 'checkbox', array(), 'general'),
        'preferred_staff' => array(__('Preferred team member', $td), 'text', array(), 'appointments'),
        'topic' => array(__('What would you like to discuss?', $td), 'text', array(), 'appointments'),
    );
    $filtered = apply_filters('nuvsb_service_fields', $fields);
    return is_array($filtered) ? $filtered : $fields;
}

/** The built-in sector packs. A pack is a bundle of services with sensible defaults. */
function nuvsb_packs() {
    $td = 'nuvipello-schedule-booking';
    $packs = array(
        'general' => array('label' => __('General appointments', $td), 'wording' => 'default',
            'description' => __('A simple starting point: appointments, meetings and group sessions. Industry templates are available in Schedule Booking Pro.', $td),
            'services' => array(
                'appointment' => array('name' => __('Appointment', $td), 'capacity' => 1, 'duration' => 30, 'approval' => 'manual', 'colour' => '#45908a', 'fields' => array('reason', 'contact_method')),
                'meeting' => array('name' => __('Meeting', $td), 'capacity' => 2, 'duration' => 45, 'approval' => 'manual', 'colour' => '#4aa3e8', 'fields' => array('company', 'topic')),
                'group-session' => array('name' => __('Group session', $td), 'capacity' => 10, 'duration' => 60, 'approval' => 'automatic', 'colour' => '#f2b705', 'fields' => array('how_heard')),
            )),
    );
    $filtered = apply_filters('nuvsb_packs', $packs);
    return is_array($filtered) ? $filtered : $packs;
}

/** Validate a service definition from a pack (packs can come from other plugins). */
function nuvsb_pack_service_config($pack, $row) {
    $sets = nuvsb_wording_sets();
    $approval = isset($row['approval']) && in_array($row['approval'], array('inherit', 'manual', 'automatic'), true) ? $row['approval'] : 'manual';
    $fields = isset($row['fields']) ? array_values(array_intersect((array) $row['fields'], array_keys(nuvsb_service_fields()))) : array();
    $wording = isset($pack['wording'], $sets[$pack['wording']]) ? $pack['wording'] : 'default';
    return array_merge(nuvsb_service_defaults(), array(
        'capacity' => max(1, min(50, (int) (isset($row['capacity']) ? $row['capacity'] : 1))),
        'duration' => max(1, min(1440, (int) (isset($row['duration']) ? $row['duration'] : 30))),
        'approval' => $approval,
        'wording' => $wording,
        'fields' => $fields,
        'reminder' => empty($row['reminder']) ? 0 : 1,
        'thanks' => empty($row['thanks']) ? 0 : 1,
        'colour' => sanitize_hex_color(isset($row['colour']) ? $row['colour'] : '') ?: '#45908a',
    ));
}

function nuvsb_pack_installed($id) {
    $packs = nuvsb_packs();
    if (empty($packs[$id]['services'])) {
        return false;
    }
    foreach (array_keys($packs[$id]['services']) as $slug) {
        $term = nuvsb_service_term(sanitize_title($slug));
        if (!$term || !metadata_exists('term', $term->term_id, '_nuvsb_config')) {
            return false;
        }
    }
    return true;
}

/** Creates the pack's services. Services you already configured are left alone. Returns the first slug or WP_Error. */
function nuvsb_install_pack($id) {
    $packs = nuvsb_packs();
    if (!isset($packs[$id]['services']) || !is_array($packs[$id]['services'])) {
        return new WP_Error('nuvsb_pack');
    }
    $first = '';
    foreach ($packs[$id]['services'] as $slug => $row) {
        $slug = sanitize_title($slug);
        $name = sanitize_text_field(isset($row['name']) ? $row['name'] : '');
        if (!$slug || !$name) {
            continue;
        }
        $first = $first ?: $slug;
        $term = nuvsb_service_term($slug);
        if ($term && metadata_exists('term', $term->term_id, '_nuvsb_config')) {
            continue;
        }
        $args = array('name' => $name, 'slug' => $slug, 'description' => sanitize_textarea_field(isset($row['description']) ? $row['description'] : ''));
        $data = $term ? wp_update_term($term->term_id, 'nuvsb_service', $args) : wp_insert_term($name, 'nuvsb_service', $args);
        if (is_wp_error($data)) {
            return $data;
        }
        update_term_meta($data['term_id'], '_nuvsb_config', wp_slash(nuvsb_pack_service_config($packs[$id], $row)));
    }
    return $first ? $first : new WP_Error('nuvsb_pack');
}
