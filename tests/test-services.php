<?php
// Load the plugin in the WordPress PHPUnit bootstrap before running this suite.
if (!class_exists('WP_UnitTestCase')) { return; }

class Nuv_Service_Test extends WP_UnitTestCase {
    public function test_calendar_ranges_are_inclusive_and_validate_real_dates() {
        $ranges = nuvsb_service_ranges("2028-02-28..2028-02-29\n2028-03-04");
        $this->assertTrue(nuvsb_service_in_ranges('2028-02-29', $ranges));
        $this->assertFalse(nuvsb_service_in_ranges('2028-03-01', $ranges));
        $this->assertFalse(nuvsb_service_ranges('2027-02-29'));
        $this->assertFalse(nuvsb_service_ranges('2028-12-05..2028-12-01'));
    }

    public function test_custom_fields_reject_duplicates_and_require_choices() {
        $this->assertFalse(nuvsb_service_parse_fields("track | Track | text\ntrack | Track | date"));
        $this->assertFalse(nuvsb_service_parse_fields('track | Track | select'));
        $this->assertFalse(nuvsb_service_parse_fields('child_name | Label | text'));
        $fields = nuvsb_service_parse_fields('track | Track | select | AM, PM');
        $this->assertSame(array('AM','PM'), $fields['track'][2]);
    }

    public function test_holiday_overrides_term_and_full_slot_cannot_accept_another_request() {
        $service = wp_insert_term('Test class', 'nuvsb_service', array('slug'=>'test-class'));
        $this->assertIsArray($service);
        $cfg = array_merge(nuvsb_service_defaults(), array('approval'=>'automatic'));
        $start = time() + 4 * DAY_IN_SECONDS;
        $day = wp_date('Y-m-d', $start);
        $slot = self::factory()->post->create(array('post_type'=>'nuvsb_tour_slot','post_status'=>'private',
            'meta_input'=>array('_nuvsb_service_id'=>$service['term_id'],'_nuvsb_capacity'=>1,'_nuvsb_start'=>$start)));
        $cfg['terms'] = $cfg['holidays'] = $day;
        update_term_meta($service['term_id'], '_nuvsb_config', $cfg);
        $this->assertSame('unavailable', nuvsb_tour_save_request($slot, 'A Person','a@example.org',1,'',''));
        $cfg['holidays'] = '';
        update_term_meta($service['term_id'], '_nuvsb_config', $cfg);
        $id = nuvsb_tour_save_request($slot, 'A Person','a@example.org',1,'','');
        $this->assertIsInt($id);
        $this->assertSame('approved', get_post_meta($id, '_nuvsb_state', true));
        $this->assertSame('unavailable', nuvsb_tour_save_request($slot, 'B Person','b@example.org',1,'',''));
    }
}

class Nuv_Pack_Test extends WP_UnitTestCase {
    public function test_every_pack_service_uses_known_fields_and_wording() {
        $fields = nuvsb_service_fields();
        $sets = nuvsb_wording_sets();
        foreach (nuvsb_packs() as $id => $pack) {
            $this->assertArrayHasKey($pack['wording'], $sets, $id);
            foreach ($pack['services'] as $slug => $row) {
                $this->assertSame($slug, sanitize_title($slug));
                foreach ($row['fields'] as $key) { $this->assertArrayHasKey($key, $fields, $id . '/' . $slug); }
            }
        }
    }

    public function test_pack_slugs_are_unique_across_packs() {
        $seen = array();
        foreach (nuvsb_packs() as $pack) {
            foreach (array_keys($pack['services']) as $slug) {
                $this->assertArrayNotHasKey($slug, $seen);
                $seen[$slug] = true;
            }
        }
    }

    public function test_installing_a_pack_keeps_existing_service_settings() {
        $first = nuvsb_install_pack('general');
        $this->assertSame('appointment', $first);
        $term = nuvsb_service_term('appointment');
        $config = nuvsb_service_config('appointment');
        $config['capacity'] = 7;
        update_term_meta($term->term_id, '_nuvsb_config', wp_slash($config));
        nuvsb_install_pack('general');
        $this->assertSame(7, nuvsb_service_config('appointment')['capacity']);
        $this->assertTrue(nuvsb_pack_installed('general'));
    }

    public function test_services_saved_before_wording_sets_keep_school_labels() {
        add_filter('nuvsb_wording_sets', function ($sets) { $sets['education'] = array('label' => 'Education', 'name' => 'Parent or guardian name', 'guests' => 'People attending'); return $sets; });
        $this->assertSame('Parent or guardian name', nuvsb_service_wording(array('school' => 1))['name']);
        $this->assertSame('Number of guests', nuvsb_service_wording(array('school' => 0))['guests']);
    }
}

class Nuv_Core_Hook_Test extends WP_UnitTestCase {
    public function test_core_ships_only_the_general_pack() {
        $this->assertSame(array('general'), array_keys(nuvsb_packs()));
    }

    public function test_reminders_are_unavailable_without_the_add_on() {
        $this->assertFalse(nuvsb_service_reminders_available());
        add_filter('nuvsb_reminders_available', '__return_true');
        $this->assertTrue(nuvsb_service_reminders_available());
        remove_filter('nuvsb_reminders_available', '__return_true');
    }

    public function test_add_ons_can_register_packs() {
        add_filter('nuvsb_packs', function ($packs) {
            $packs['demo'] = array('label' => 'Demo', 'wording' => 'default', 'services' => array('demo-visit' => array('name' => 'Demo visit', 'fields' => array())));
            return $packs;
        });
        $this->assertSame('demo-visit', nuvsb_install_pack('demo'));
    }
}

class Nuv_Business_Type_Test extends WP_UnitTestCase {
    public function test_unknown_business_types_are_rejected() {
        $clean = nuvsb_booking_sanitize(array('business_type' => 'spaceship'));
        $this->assertSame('', $clean['business_type']);
        $clean = nuvsb_booking_sanitize(array('business_type' => 'education'));
        $this->assertSame('education', $clean['business_type']);
    }

    public function test_pro_link_follows_the_business_type() {
        update_option('nuvsb_booking_settings', array('business_type' => 'beauty'));
        $this->assertStringContainsString('/pro/beauty', nuvsb_pro_url());
        update_option('nuvsb_booking_settings', array('business_type' => 'other'));
        $this->assertSame('', nuvsb_pro_url());
        delete_option('nuvsb_booking_settings');
    }
}
