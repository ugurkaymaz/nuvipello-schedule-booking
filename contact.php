<?php
defined('ABSPATH') || exit;

function nuvsb_booking_phone_rules() {
    static $rules;
    if (!isset($rules)) {
        $rules = json_decode(file_get_contents(__DIR__ . '/data/phone.json'), true);
    }
    return $rules;
}

function nuvsb_booking_email_pattern() {
    return "[A-Za-z0-9!#$%&'*+/=?^_`{|}~-]+(?:\\.[A-Za-z0-9!#$%&'*+/=?^_`{|}~-]+)*@[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?(?:\\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)+";
}

function nuvsb_booking_valid_email($email) {
    return strlen($email) <= 254 && strpos($email, '@') <= 64
        && preg_match(';^(?:' . nuvsb_booking_email_pattern() . ')$;D', $email) && is_email($email);
}

// An empty string is a valid omitted optional phone. Null means invalid.
function nuvsb_booking_phone($raw, $region) {
    $raw = trim($raw);
    if ($raw === '') { return ''; }
    $rules = nuvsb_booking_phone_rules();
    if (!isset($rules[$region]) || strlen($raw) > 40 || !preg_match('/^\+?[0-9 ()\-.]+$/D', $raw)) { return null; }
    $rule = $rules[$region];
    $digits = preg_replace('/[^0-9]/', '', $raw);
    $international = $raw[0] === '+' || strpos($digits, '00') === 0;
    if ($international) {
        if ($raw[0] !== '+') { $digits = substr($digits, 2); }
        if (strpos($digits, $rule['code']) !== 0) { return null; }
        $digits = substr($digits, strlen($rule['code']));
    }
    $pattern = '/^(?:' . $rule['pattern'] . ')$/D';
    if (!$international && !preg_match($pattern, $digits) && $rule['prefix'] !== '') {
        $prefix = '/^(?:' . $rule['prefix'] . ')/';
        if (preg_match($prefix, $digits, $groups) && $groups[0] !== '') {
            $replace = count($groups) > 1 ? $rule['transform'] : '';
            $digits = preg_replace($prefix, $replace, $digits, 1);
        }
    }
    return strlen($rule['code'] . $digits) <= 15 && preg_match($pattern, $digits) ? '+' . $rule['code'] . $digits : null;
}
