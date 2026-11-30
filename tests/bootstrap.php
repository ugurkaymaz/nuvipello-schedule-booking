<?php
// Uses the WordPress test library installed by bin/install-wp-tests.sh (see CONTRIBUTING.md).
$tests_dir = getenv('WP_TESTS_DIR') ?: '/tmp/wordpress-tests-lib';
require_once $tests_dir . '/includes/functions.php';
tests_add_filter('muplugins_loaded', function () {
    require dirname(__DIR__) . '/nuvipello-schedule-booking.php';
});
require $tests_dir . '/includes/bootstrap.php';
