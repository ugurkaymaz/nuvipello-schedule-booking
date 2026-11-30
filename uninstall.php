<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Booking data (slots, requests, services) is kept unless wp-config.php defines
 * define( 'NUVSB_REMOVE_DATA', true ); before the plugin is deleted.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

wp_clear_scheduled_hook('nuvsb_booking_cleanup');

foreach (array('administrator', 'nuvsb_tour_manager') as $role_name) {
    $role = get_role($role_name);
    if ($role) {
        $role->remove_cap('nuvsb_manage_schedule');
    }
}
remove_role('nuvsb_tour_manager');
delete_option('nuvsb_schedule_roles_version');

if (defined('NUVSB_REMOVE_DATA') && NUVSB_REMOVE_DATA) {
    foreach (array('nuvsb_booking_settings', 'nuvsb_tour_rules', 'nuvsb_service_schema') as $option) {
        delete_option($option);
    }
    foreach (array('nuvsb_tour_slot', 'nuvsb_tour_request') as $type) {
        $ids = get_posts(array('post_type' => $type, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids'));
        foreach ($ids as $id) {
            wp_delete_post($id, true);
        }
    }
    $terms = get_terms(array('taxonomy' => 'nuvsb_service', 'hide_empty' => false, 'fields' => 'ids'));
    if (!is_wp_error($terms)) {
        foreach ($terms as $term_id) {
            wp_delete_term($term_id, 'nuvsb_service');
        }
    }
}
