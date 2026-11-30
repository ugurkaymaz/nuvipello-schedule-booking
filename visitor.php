<?php
defined('ABSPATH') || exit;
$token = isset($_GET['nuvsb_receipt']) && is_string($_GET['nuvsb_receipt']) ? wp_unslash($_GET['nuvsb_receipt']) : '';
$receipt = preg_match('/^[A-Za-z0-9]{32}$/D', $token) ? get_transient('nuvsb_visit_' . $token) : false;
if ($receipt && ($receipt['page'] !== get_queried_object_id() || ($service && $receipt['service'] !== $service))) {
    $receipt = false;
}
?>
<div class="nuv-visitor" data-palette="<?php echo esc_attr($settings['palette']); ?>">
<?php if ($settings['logo']) : ?><img class="nuv-v-logo" alt="" src="<?php echo esc_url($settings['logo']); ?>"><?php endif; ?>
  <p class="nuv-v-lead"><?php echo esc_html($settings['intro'] ?: __('Choose a time and tell us who will be coming.', 'nuvipello-schedule-booking')); ?></p>
  <?php if ($settings['address'] || $settings['map']) : ?><p><?php echo esc_html($settings['address']); ?> <?php if ($settings['map']) : ?><a href="<?php echo esc_url($settings['map']); ?>"><?php esc_html_e('View map', 'nuvipello-schedule-booking'); ?></a><?php endif; ?></p><?php endif; ?>
  <ul class="nuv-v-trust">
    <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><?php esc_html_e('No payment at booking', 'nuvipello-schedule-booking'); ?></li>
    <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><?php esc_html_e('Email updates', 'nuvipello-schedule-booking'); ?></li>
    <li><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><?php esc_html_e('Your details stay private', 'nuvipello-schedule-booking'); ?></li>
  </ul>

  <?php if ($choose_service && !$receipt) : ?><nav class="nuv-v-dates" aria-label="Choose a service">
  <?php foreach (nuvsb_tour_services() as $key=>$name) : ?><a class="nuv-v-service-link" href="<?php echo esc_url(add_query_arg('nuvsb_service', $key, get_permalink())); ?>"><?php echo esc_html($name); ?></a><?php endforeach; ?></nav><?php endif; ?>
  <?php if ($choose_service && !$service && !$receipt) : ?></div><?php return; endif; ?>
  <?php $term = nuvsb_service_term($service);
  if ($term && metadata_exists('term',$term->term_id,'_nuvsb_config') && !$receipt) : ?>
  <div class="nuv-v-service-info" style="border-inline-start-color:<?php echo esc_attr(sanitize_hex_color($config['colour'])); ?>">
  <strong><?php echo esc_html($term->name); ?></strong> · <?php echo esc_html(sprintf(__('%d minutes','nuvipello-schedule-booking'),$config['duration'])); ?>
  <?php if ($config['price']) { echo ' · ' . esc_html($config['price']); } ?>
  <?php if ($term->description) : ?><p><?php echo esc_html($term->description); ?></p><?php endif; ?></div>
  <?php endif; ?>
  <?php if ($receipt) : ?>
    <section class="nuv-v-card nuv-v-done" role="status"><div class="nuv-v-tick"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></div><h2><?php esc_html_e('Request sent', 'nuvipello-schedule-booking'); ?></h2>
    <p><?php echo esc_html($messages[$receipt['result']]); ?></p><p><?php echo esc_html(wp_date(get_option('date_format') . ' · ' . get_option('time_format'), $receipt['start']) . ' · ' . sprintf(_n('%d guest','%d guests',$receipt['guests'],'nuvipello-schedule-booking'), $receipt['guests'])); ?></p></section>
  <?php else : ?>
  <?php if (isset($messages[$result]) && !isset($_GET['nuvsb_receipt']) && $result !== 'confirmed') : ?><p role="status"><?php echo esc_html($messages[$result]); ?></p><?php endif; ?>
  <?php if (!$policy || !$options) : ?><section class="nuv-v-card"><?php echo esc_html($policy ? __('No appointment times are currently available.', 'nuvipello-schedule-booking') : __('Online booking is currently unavailable. Please contact the organiser.', 'nuvipello-schedule-booking')); ?></section>
  <?php else : ?>
  <div class="nuv-v-layout" id="<?php echo esc_attr($uid); ?>main" data-v="main">
    <form class="nuv-schedule" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="nuvsb_tour_request">
        <input type="hidden" name="policy_version" value="<?php echo esc_attr(hash('sha256', $policy)); ?>">
        <input type="hidden" name="return_page" value="<?php echo esc_attr((string) get_queried_object_id()); ?>">
        <?php wp_nonce_field('nuvsb_tour_request', '_nuvsb_tour_nonce', false); ?>

      <div class="nuv-v-summary" id="<?php echo esc_attr($uid); ?>sm" data-v="sm" role="alert"></div>
      <section class="nuv-v-card">
        <div class="nuv-v-step"><i>1</i><h2><?php esc_html_e('Choose a date', 'nuvipello-schedule-booking'); ?></h2></div>
        <div data-native><label><?php echo esc_html(__('Appointment date and time', 'nuvipello-schedule-booking')); ?><br><select name="slot" required>
            <option value=""><?php echo esc_html(__('Choose a time', 'nuvipello-schedule-booking')); ?></option>
            <?php foreach ($options as $id => $option) : ?>
                <option value="<?php echo esc_attr((string) $id); ?>" data-key="<?php echo esc_attr($option['key']); ?>" data-weekday="<?php echo esc_attr($option['weekday']); ?>" data-day="<?php echo esc_attr($option['day']); ?>" data-month="<?php echo esc_attr($option['month']); ?>" data-date="<?php echo esc_attr($option['date']); ?>" data-time="<?php echo esc_attr($option['time']); ?>" data-count="<?php echo esc_attr((string) $option['available']); ?>" data-capacity="<?php echo esc_attr((string) $option['capacity']); ?>"><?php echo esc_html($option['date'] . ' · ' . $option['time'] . ' · ' . sprintf(__('%d available', 'nuvipello-schedule-booking'), $option['available'])); ?></option>
            <?php endforeach; ?>
        </select></label></div>
        <div class="nuv-v-dates" id="<?php echo esc_attr($uid); ?>dates" data-v="dates"></div>
        <div data-time-head hidden class="nuv-v-step" style="margin-top:22px"><i>2</i><h2><?php esc_html_e('Choose a time', 'nuvipello-schedule-booking'); ?></h2></div>
        <div class="nuv-v-times" id="<?php echo esc_attr($uid); ?>times" data-v="times"><span class="nuv-v-note"><?php esc_html_e('Select a date first.', 'nuvipello-schedule-booking'); ?></span></div>
        <p class="nuv-v-note"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><?php echo esc_html(sprintf(__('Times shown in %s.', 'nuvipello-schedule-booking'), nuvsb_booking_zone())); ?></p>
      </section>

      <section class="nuv-v-card">
        <div class="nuv-v-step"><i>3</i><h2><?php esc_html_e('Your details', 'nuvipello-schedule-booking'); ?></h2></div>
        <div class="nuv-v-grid">
          <div data-nuv-field="name"><label class="nuv-v-l" for="<?php echo esc_attr($uid); ?>name"><?php echo esc_html(nuvsb_service_wording($config)['name']); ?></label><input class="nuv-v-in" id="<?php echo esc_attr($uid); ?>name" data-v="name" name="name" required maxlength="100" autocomplete="name" placeholder="e.g. Sarah Mitchell"></div>
          <div data-nuv-field="email"><label class="nuv-v-l" for="<?php echo esc_attr($uid); ?>email"><?php esc_html_e('Email address', 'nuvipello-schedule-booking'); ?></label><input class="nuv-v-in" id="<?php echo esc_attr($uid); ?>email" data-v="email" name="email" required maxlength="254" type="email" autocomplete="email" placeholder="name@example.com" spellcheck="false" autocapitalize="off"></div>
          <div data-nuv-field="phone"><label class="nuv-v-l" for="<?php echo esc_attr($uid); ?>phone"><?php esc_html_e('Phone', 'nuvipello-schedule-booking'); ?> <?php if (!$rules['phone_required']) : ?><em><?php esc_html_e('(optional)', 'nuvipello-schedule-booking'); ?></em><?php endif; ?></label>
            <div class="nuv-v-join" id="<?php echo esc_attr($uid); ?>j-phone" data-v="j-phone"><select id="<?php echo esc_attr($uid); ?>cc" data-v="cc" name="phone_region" aria-label="Country code"><?php foreach (nuvsb_tour_countries() as $iso => $country) :
            if ($rules['allowed_countries'] && !in_array($iso, $rules['allowed_countries'], true)) { continue; } ?>
            <option data-label="<?php echo esc_attr($iso . ' +' . $country['dial']); ?>" value="<?php echo esc_attr($iso); ?>" <?php selected($rules['default_country'], $iso); ?>><?php echo esc_html($country['name'] . ' (+' . $country['dial'] . ')'); ?></option>
        <?php endforeach; ?></select><input id="<?php echo esc_attr($uid); ?>phone" data-v="phone" name="phone" maxlength="40" <?php if ($rules['phone_required']) echo 'required'; ?> type="tel" inputmode="tel" autocomplete="tel-national" placeholder="7400 123456"></div></div>
          <div data-nuv-field="guests"><label class="nuv-v-l" id="<?php echo esc_attr($uid); ?>gl" data-v="gl" for="<?php echo esc_attr($uid); ?>gv"><?php echo esc_html(nuvsb_service_wording($config)['guests']); ?></label>
            <div class="nuv-v-step2" role="group" aria-labelledby="<?php echo esc_attr($uid); ?>gl"><button type="button" id="<?php echo esc_attr($uid); ?>gm" data-v="gm" aria-label="One fewer guest">−</button><input type="number" id="<?php echo esc_attr($uid); ?>gv" data-v="gv" name="guests" min="1" max="<?php echo (int) $rules['max_guests']; ?>" value="1" required><button type="button" id="<?php echo esc_attr($uid); ?>gp" data-v="gp" aria-label="One more guest">+</button></div></div>
          <?php foreach (nuvsb_service_form_fields($config) as $key=>$field) : ?>
          <div><label class="nuv-v-l" for="<?php echo esc_attr($uid . $key); ?>"><?php echo esc_html($field[0]); ?> <em>(optional)</em></label>
          <?php if ($field[1] === 'select') : ?><select class="nuv-v-in" id="<?php echo esc_attr($uid . $key); ?>" name="nuvsb_field_<?php echo esc_attr($key); ?>"><option value="">—</option>
          <?php foreach ($field[2] as $choice) : ?><option value="<?php echo esc_attr($choice); ?>"><?php echo esc_html($choice); ?></option><?php endforeach; ?></select>
          <?php else : ?><input class="<?php echo $field[1] === 'checkbox' ? '' : 'nuv-v-in'; ?>" id="<?php echo esc_attr($uid . $key); ?>" name="nuvsb_field_<?php echo esc_attr($key); ?>" type="<?php echo esc_attr($field[1]); ?>" <?php if ($field[1] === 'checkbox') echo 'value="1"'; ?> maxlength="150"><?php endif; ?></div>
          <?php endforeach; ?>
          <div class="nuv-v-full"><label class="nuv-v-l" for="<?php echo esc_attr($uid); ?>note"><?php esc_html_e('Note', 'nuvipello-schedule-booking'); ?> <em><?php esc_html_e('(optional)', 'nuvipello-schedule-booking'); ?></em></label><textarea class="nuv-v-in" id="<?php echo esc_attr($uid); ?>note" data-v="note" name="note" maxlength="500" placeholder="<?php esc_attr_e('Anything else we should know about your booking?', 'nuvipello-schedule-booking'); ?>"></textarea></div>
          <div class="nuv-v-full" data-nuv-field="consent"><label class="nuv-v-consent" id="<?php echo esc_attr($uid); ?>cb" data-v="cb"><input type="checkbox" id="<?php echo esc_attr($uid); ?>consent" data-v="consent" name="privacy_ack" required value="1"><span><?php esc_html_e('I have read the', 'nuvipello-schedule-booking'); ?> <a href="<?php echo esc_url($policy); ?>" target="_blank" rel="noopener"><?php esc_html_e('privacy policy', 'nuvipello-schedule-booking'); ?></a> <?php esc_html_e('and agree that the organiser may use these details to reply to my request.', 'nuvipello-schedule-booking'); ?></span></label></div>
        </div>
      </section>
      <button class="nuv-v-btn nuv-v-block" type="submit"><?php esc_html_e('Request a booking', 'nuvipello-schedule-booking'); ?></button>
      <p class="nuv-v-fine"><?php esc_html_e('Booking updates are sent to the email address you provide.', 'nuvipello-schedule-booking'); ?></p>
    </form>

    <aside class="nuv-v-card nuv-v-sum" id="<?php echo esc_attr($uid); ?>sum" data-v="sum" aria-live="polite">
      <h3><?php esc_html_e('Your request', 'nuvipello-schedule-booking'); ?></h3>
      <div class="nuv-v-row"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M16 3v4M8 3v4M3 11h18"/></svg><div><small><?php esc_html_e('Date', 'nuvipello-schedule-booking'); ?></small><span class="nuv-v-v nuv-v-empty" id="<?php echo esc_attr($uid); ?>s-d" data-v="s-d"><?php esc_html_e('Not chosen yet', 'nuvipello-schedule-booking'); ?></span></div></div>
      <div class="nuv-v-row"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><div><small><?php esc_html_e('Time', 'nuvipello-schedule-booking'); ?></small><span class="nuv-v-v nuv-v-empty" id="<?php echo esc_attr($uid); ?>s-t" data-v="s-t"><?php esc_html_e('Not chosen yet', 'nuvipello-schedule-booking'); ?></span></div></div>
      <div class="nuv-v-row"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M17 4a4 4 0 0 1 0 7M22 21a6 6 0 0 0-4-5.6"/></svg><div><small><?php echo esc_html($config['school'] ? __('People attending','nuvipello-schedule-booking') : __('Guests','nuvipello-schedule-booking')); ?></small><span class="nuv-v-v" id="<?php echo esc_attr($uid); ?>s-g" data-v="s-g">1</span></div></div>
      <span class="nuv-v-pill"><?php echo esc_html($settings['automatic'] ? __('Automatic confirmation', 'nuvipello-schedule-booking') : __('Pending until the organiser confirms', 'nuvipello-schedule-booking')); ?></span>
    </aside>
  </div>
<?php endif; endif; ?>
</div>
