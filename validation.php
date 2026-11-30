<?php
/**
 * Booking rules + validation (0.5.0): country list, phone/email checks, rules page, server-side enforcement.
 */
defined('ABSPATH') || exit;

/** Dial codes and national-number lengths (digits after the country code, without the trunk 0). */
function nuvsb_tour_countries() {
    $countries = nuvsb_booking_phone_rules();
    foreach ($countries as &$item) {
        $item['dial'] = $item['code'];
    }
    unset($item);
    return $countries;
}

function nuvsb_tour_rules() {
    $countries = nuvsb_tour_countries();
    $region = wp_timezone_string() === 'Europe/London' ? 'GB' : strtoupper(substr(get_locale(), 3, 2));
    $previous = get_option('nuvsb_booking_settings', array());
    $defaults = array(
        'default_country' => isset($countries[$region]) ? $region : 'GB',
        'allowed_countries' => array(),
        'phone_required' => 0,
        'max_guests' => isset($previous['maximum']) ? (int) $previous['maximum'] : 10,
        'min_notice_hours' => isset($previous['lead']) ? (int) $previous['lead'] : 0,
        'max_advance_days' => 0,
        'dns_check' => 0,
    );
    $saved = get_option('nuvsb_tour_rules', array());
    return wp_parse_args(is_array($saved) ? $saved : array(), $defaults);
}

/** Returns array('empty'=>true) | array('error'=>code) | array('iso','national','e164'). */
function nuvsb_tour_parse_phone($input, $selected_iso) {
    $number = nuvsb_booking_phone($input, $selected_iso);
    if ($number === '') { return array('empty' => true); }
    if ($number === null) { return array('error' => 'number'); }
    return array('iso' => $selected_iso, 'e164' => $number);
}

function nuvsb_tour_valid_email($email, $dns_check = false) {
    if (strlen($email) > 254 || false !== strpos($email, '..') || !nuvsb_booking_valid_email($email)) {
        return false;
    }
    if (!preg_match('/^[^\s@]{1,64}@([a-z0-9-]+\.)+[a-z]{2,}$/i', $email)) {
        return false;
    }
    if ($dns_check && function_exists('checkdnsrr')) {
        $domain = substr(strrchr($email, '@'), 1);
        if (!checkdnsrr($domain . '.', 'MX') && !checkdnsrr($domain . '.', 'A')) {
            return false;
        }
    }
    return true;
}

/** Checks the public form's fields against the rules. Returns errors (field list), a rule code, and normalised values. */
function nuvsb_tour_validate_submission() {
    $rules = nuvsb_tour_rules();
    $errors = array();
    $rule = '';
    $name = trim(sanitize_text_field(nuvsb_tour_field('name')));
    if (!preg_match('/^(?=.{2,100}$).*\p{L}/usD', $name)) {
        $errors[] = 'name';
    }
    $email = strtolower(trim(nuvsb_tour_field('email')));
    if (!nuvsb_tour_valid_email($email, !empty($rules['dns_check']))) {
        $errors[] = 'email';
    }
    $guests = filter_var(nuvsb_tour_field('guests') ?: '1', FILTER_VALIDATE_INT);
    if (!$guests || $guests < 1 || $guests > (int) $rules['max_guests']) {
        $errors[] = 'guests';
    }
    $phone = nuvsb_tour_parse_phone(nuvsb_tour_field('phone'), nuvsb_tour_field('phone_region') ?: $rules['default_country']);
    $e164 = '';
    if (!empty($phone['empty'])) {
        if (!empty($rules['phone_required'])) {
            $errors[] = 'phone';
        }
    } elseif (isset($phone['error'])) {
        $errors[] = 'phone';
    } else {
        $e164 = $phone['e164'];
        if ($rules['allowed_countries'] && !in_array($phone['iso'], (array) $rules['allowed_countries'], true)) {
            $errors[] = 'phone';
            $rule = 'country';
        }
    }
    $start = (int) get_post_meta(absint(nuvsb_tour_field('slot')), '_nuvsb_start', true);
    if ($start) {
        if ((int) $rules['min_notice_hours'] > 0 && $start < time() + (int) $rules['min_notice_hours'] * HOUR_IN_SECONDS) {
            $rule = 'notice';
        } elseif ((int) $rules['max_advance_days'] > 0 && $start > time() + (int) $rules['max_advance_days'] * DAY_IN_SECONDS) {
            $rule = 'advance';
        }
    }
    return array('errors' => $errors, 'rule' => $rule, 'phone' => $e164, 'email' => $email);
}

/** Runs before the original handler (priority 1). Invalid input never reaches it. */
function nuvsb_tour_prevalidate() {
    check_admin_referer('nuvsb_tour_request', '_nuvsb_tour_nonce');
    $result = nuvsb_tour_validate_submission();
    if ($result['errors'] || $result['rule']) {
        $page_id = absint(nuvsb_tour_field('return_page'));
        $return = 'page' === get_post_type($page_id) && 'publish' === get_post_status($page_id) ? get_permalink($page_id) : home_url('/');
        $args = array('nuvsb_tour' => 'invalid');
        $slot = absint(nuvsb_tour_field('slot'));
        if (get_post_type($slot) === 'nuvsb_tour_slot') { $args['nuvsb_service'] = nuvsb_tour_service($slot); }
        if ($result['errors']) {
            $args['nuvsb_errors'] = implode(',', $result['errors']);
        }
        if ($result['rule']) {
            $args['nuvsb_rule'] = $result['rule'];
        }
        wp_safe_redirect(add_query_arg($args, $return), 303);
        exit;
    }
    $_POST['phone'] = wp_slash($result['phone']);
    $_POST['email'] = wp_slash($result['email']);
}
add_action('admin_post_nuvsb_tour_request', 'nuvsb_tour_prevalidate', 1);
add_action('admin_post_nopriv_nuvsb_tour_request', 'nuvsb_tour_prevalidate', 1);

/* ---------- front-end script ---------- */

function nuvsb_tour_enqueue_validation() {
    $rules = nuvsb_tour_rules();
    $countries = array();
    foreach (nuvsb_tour_countries() as $iso => $c) {
        if (!$rules['allowed_countries'] || in_array($iso, (array) $rules['allowed_countries'], true)) {
            $countries[] = array_merge($c, array('iso' => $iso));
        }
    }
    wp_enqueue_script('nuvipello-validation', plugins_url('validation.js', __FILE__), array('nuvipello-schedule'), '0.5.0', true);
    wp_enqueue_style('nuvipello-validation', plugins_url('validation.css', __FILE__), array(), '0.5.0');
    wp_localize_script('nuvipello-validation', 'nuvValidation', array(
        'rules' => array(
            'defaultCountry' => $rules['default_country'],
            'allowed' => array_values((array) $rules['allowed_countries']),
            'phoneRequired' => (bool) $rules['phone_required'],
            'maxGuests' => (int) $rules['max_guests'],
            'minNoticeHours' => (int) $rules['min_notice_hours'],
            'maxAdvanceDays' => (int) $rules['max_advance_days'],
        ),
        'countries' => $countries,
        'emailPattern' => nuvsb_booking_email_pattern(),
        'strings' => array(
            'nameBad' => __('Please enter your full name.', 'nuvipello-schedule-booking'),
            'emailEmpty' => __('Please enter your email address.', 'nuvipello-schedule-booking'),
            'emailBad' => __('This email address does not look right. It should look like name@example.com.', 'nuvipello-schedule-booking'),
            'emailSuggest' => __('Did you mean %s?', 'nuvipello-schedule-booking'),
            'useIt' => __('Use it', 'nuvipello-schedule-booking'),
            'phoneChars' => __('Phone numbers can only contain digits, spaces and + - ( ).', 'nuvipello-schedule-booking'),
            'phoneCode' => __('This country code is not recognised.', 'nuvipello-schedule-booking'),
            'phoneLength' => __('Enter a valid %1$s number. Example: %2$s.', 'nuvipello-schedule-booking'),
            'phoneRequired' => __('Please enter a phone number.', 'nuvipello-schedule-booking'),
            'phoneCountry' => __('Numbers from %s are not accepted for bookings.', 'nuvipello-schedule-booking'),
            'phonePreview' => __('Will be saved as %s', 'nuvipello-schedule-booking'),
            'phonePlaceholder' => __('Phone number', 'nuvipello-schedule-booking'),
            'countryLabel' => __('Country code', 'nuvipello-schedule-booking'),
            'guestsBad' => __('Enter a number of guests between 1 and %d.', 'nuvipello-schedule-booking'),
            'guestsSlot' => __('Only %d places are left at this time.', 'nuvipello-schedule-booking'),
            'tick' => __('Please tick this box to continue.', 'nuvipello-schedule-booking'),
            'summaryOne' => __('Please fix the highlighted field before sending.', 'nuvipello-schedule-booking'),
            'summaryMany' => __('Please fix the %d highlighted fields before sending.', 'nuvipello-schedule-booking'),
            'serverField' => __('Please check this field.', 'nuvipello-schedule-booking'),
            'ruleNotice' => sprintf(__('Bookings must be made at least %d hours in advance. Please choose a later time.', 'nuvipello-schedule-booking'), $rules['min_notice_hours']),
            'ruleAdvance' => sprintf(__('Bookings can only be made up to %d days ahead. Please choose an earlier date.', 'nuvipello-schedule-booking'), $rules['max_advance_days']),
            'ruleCountry' => __('Bookings are not available for that phone number’s country.', 'nuvipello-schedule-booking'),
        ),
    ));
}

/* ---------- rules page (administrators) ---------- */

add_action('admin_menu', function () {
    add_submenu_page('nuvipello-schedule-booking', __('Booking rules', 'nuvipello-schedule-booking'), __('Booking rules', 'nuvipello-schedule-booking'), 'manage_options', 'nuvipello-booking-rules', 'nuvsb_tour_rules_page');
}, 20);

add_action('admin_init', function () {
    register_setting('nuvsb_tour_rules_group', 'nuvsb_tour_rules', array('type' => 'array', 'sanitize_callback' => 'nuvsb_tour_sanitize_rules', 'default' => array()));
});

function nuvsb_tour_sanitize_rules($input) {
    $input = is_array($input) ? $input : array();
    $countries = nuvsb_tour_countries();
    $defaults = nuvsb_tour_rules();
    $default_country = isset($input['default_country']) ? strtoupper(sanitize_text_field($input['default_country'])) : '';
    $allowed = isset($input['allowed_countries']) ? array_map('strtoupper', array_map('sanitize_text_field', (array) $input['allowed_countries'])) : array();
    return array(
        'default_country' => isset($countries[$default_country]) ? $default_country : $defaults['default_country'],
        'allowed_countries' => array_values(array_filter($allowed, function ($iso) use ($countries) { return isset($countries[$iso]); })),
        'phone_required' => empty($input['phone_required']) ? 0 : 1,
        'max_guests' => max(1, min(50, absint(isset($input['max_guests']) ? $input['max_guests'] : 10))),
        'min_notice_hours' => min(720, absint(isset($input['min_notice_hours']) ? $input['min_notice_hours'] : 0)),
        'max_advance_days' => min(730, absint(isset($input['max_advance_days']) ? $input['max_advance_days'] : 0)),
        'dns_check' => empty($input['dns_check']) ? 0 : 1,
    );
}

function nuvsb_tour_rules_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $rules = nuvsb_tour_rules();
    $countries = nuvsb_tour_countries();
    $names = wp_list_pluck($countries, 'name');
    asort($names);
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Booking rules', 'nuvipello-schedule-booking'); ?></h1>
        <p><?php esc_html_e('These rules are checked in the visitor’s browser while they type and again on the server before a request is saved.', 'nuvipello-schedule-booking'); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields('nuvsb_tour_rules_group'); ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row"><label for="nuv-default-country"><?php esc_html_e('Default phone country', 'nuvipello-schedule-booking'); ?></label></th>
                    <td><select id="nuv-default-country" name="nuvsb_tour_rules[default_country]">
                        <?php foreach ($names as $iso => $name) : ?>
                            <option value="<?php echo esc_attr($iso); ?>"<?php selected($rules['default_country'], $iso); ?>><?php echo esc_html($name . ' (+' . $countries[$iso]['dial'] . ')'); ?></option>
                        <?php endforeach; ?></select></td></tr>
                <tr><th scope="row"><label for="nuv-allowed"><?php esc_html_e('Accepted phone countries', 'nuvipello-schedule-booking'); ?></label></th>
                    <td><select id="nuv-allowed" name="nuvsb_tour_rules[allowed_countries][]" multiple size="8">
                        <?php foreach ($names as $iso => $name) : ?>
                            <option value="<?php echo esc_attr($iso); ?>"<?php selected(in_array($iso, (array) $rules['allowed_countries'], true)); ?>><?php echo esc_html($name . ' (+' . $countries[$iso]['dial'] . ')'); ?></option>
                        <?php endforeach; ?></select>
                        <p class="description"><?php esc_html_e('Leave everything unselected to accept all countries. Hold Ctrl or Cmd to select several.', 'nuvipello-schedule-booking'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Phone number', 'nuvipello-schedule-booking'); ?></th>
                    <td><label><input type="checkbox" name="nuvsb_tour_rules[phone_required]" value="1"<?php checked(!empty($rules['phone_required'])); ?>> <?php esc_html_e('Phone number is required', 'nuvipello-schedule-booking'); ?></label></td></tr>
                <tr><th scope="row"><label for="nuv-max-guests"><?php esc_html_e('Maximum guests per request', 'nuvipello-schedule-booking'); ?></label></th>
                    <td><input id="nuv-max-guests" name="nuvsb_tour_rules[max_guests]" type="number" min="1" max="50" value="<?php echo (int) $rules['max_guests']; ?>"></td></tr>
                <tr><th scope="row"><label for="nuv-notice"><?php esc_html_e('Minimum notice (hours)', 'nuvipello-schedule-booking'); ?></label></th>
                    <td><input id="nuv-notice" name="nuvsb_tour_rules[min_notice_hours]" type="number" min="0" max="720" value="<?php echo (int) $rules['min_notice_hours']; ?>">
                        <p class="description"><?php esc_html_e('0 means no minimum. For example 24 blocks bookings less than a day ahead.', 'nuvipello-schedule-booking'); ?></p></td></tr>
                <tr><th scope="row"><label for="nuv-advance"><?php esc_html_e('Booking window (days ahead)', 'nuvipello-schedule-booking'); ?></label></th>
                    <td><input id="nuv-advance" name="nuvsb_tour_rules[max_advance_days]" type="number" min="0" max="730" value="<?php echo (int) $rules['max_advance_days']; ?>">
                        <p class="description"><?php esc_html_e('0 means no limit.', 'nuvipello-schedule-booking'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Email check', 'nuvipello-schedule-booking'); ?></th>
                    <td><label><input type="checkbox" name="nuvsb_tour_rules[dns_check]" value="1"<?php checked(!empty($rules['dns_check'])); ?>> <?php esc_html_e('Also check that the email domain can receive mail (server-side DNS lookup)', 'nuvipello-schedule-booking'); ?></label></td></tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
