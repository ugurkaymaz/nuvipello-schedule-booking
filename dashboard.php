<?php
defined('ABSPATH') || exit;
if (!current_user_can('nuvsb_manage_schedule')) {
    return;
}
$dashboard_id = wp_unique_id('nuv-dashboard-');
$requests = nuvsb_tour_requests();
$slots = nuvsb_tour_slots();
$services = nuvsb_tour_services();
$labels = array(
    '' => __('All requests', 'nuvipello-schedule-booking'),
    'pending' => __('Pending', 'nuvipello-schedule-booking'),
    'approved' => __('Approved', 'nuvipello-schedule-booking'),
    'declined' => __('Declined', 'nuvipello-schedule-booking'),
);
$icons = array(
    '' => 'M3 5h18v14H3z M3 6l9 7 9-7',
    'pending' => 'M6 3h12 M6 21h12 M7 3c0 5 2 6 5 9-3 3-5 4-5 9 M17 3c0 5-2 6-5 9 3 3 5 4 5 9',
    'approved' => 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0z M7.5 12l3 3 6-6',
    'declined' => 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0z M6 6l12 12',
);
$counts = array_fill_keys(array_keys($labels), 0);
$counts[''] = count($requests);
foreach ($requests as $request) {
    $state = get_post_meta($request->ID, '_nuvsb_state', true);
    if ($state && isset($counts[$state])) {
        ++$counts[$state];
    }
}
$selected = isset($_GET['status']) && is_string($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '';
$selected = isset($labels[$selected]) ? $selected : '';
$filtered = array_filter($requests, function ($request) use ($selected) {
    return !$selected || get_post_meta($request->ID, '_nuvsb_state', true) === $selected;
});
$hour = (int) wp_date('G');
$greeting = $hour < 12 ? __('Good morning', 'nuvipello-schedule-booking') : ($hour < 18 ? __('Good afternoon', 'nuvipello-schedule-booking') : __('Good evening', 'nuvipello-schedule-booking'));
?>
<div class="nuv-booking-ui nuv-dashboard" data-palette="<?php echo esc_attr(nuvsb_booking_settings()['palette']); ?>">
  <div class="nuv-db-top"><div class="nuv-db-brand">🌼 <?php esc_html_e('Nuvipello Schedule Booking', 'nuvipello-schedule-booking'); ?><small><?php esc_html_e('Staff dashboard', 'nuvipello-schedule-booking'); ?></small></div><div class="nuv-db-palette-host"></div></div>
  <section class="nuv-db-hero">
    <div><h2><?php echo esc_html(sprintf(__('%1$s, %2$s', 'nuvipello-schedule-booking'), $greeting, wp_get_current_user()->display_name)); ?> 👋</h2>
      <p><?php echo esc_html($counts['pending'] ? sprintf(_n('%d request is waiting for your decision.', '%d requests are waiting for your decision.', $counts['pending'], 'nuvipello-schedule-booking'), $counts['pending']) : __('You are all caught up. Nothing is waiting.', 'nuvipello-schedule-booking')); ?></p></div>
    <div class="nuv-db-acts"><button type="button" class="nuv-db-btn nuv-db-w" data-drawer="<?php echo esc_attr($dashboard_id . 'new'); ?>">＋ <?php esc_html_e('Add slot', 'nuvipello-schedule-booking'); ?></button>
    <a class="nuv-db-btn nuv-db-w" href="<?php echo esc_url(wp_logout_url($manager_page ? get_permalink($manager_page) : home_url('/'))); ?>"><?php esc_html_e('Log out', 'nuvipello-schedule-booking'); ?></a></div>
  </section>
  <?php if (isset($messages[$result])) : ?><p class="<?php echo $result === 'saved' ? 'nuv-toast' : 'nuv-db-panel'; ?>" role="status"><?php echo esc_html($messages[$result]); ?></p><?php endif; ?>
  <div class="nuv-db-stats">
  <?php foreach ($labels as $key => $label) : ?>
    <a href="<?php echo esc_url(add_query_arg('status', $key, nuvsb_tour_manager_url($manager_page))); ?>" <?php if ($key === $selected) { echo 'aria-current="page"'; } ?> class="nuv-db-stat<?php if ('pending' === $key && $counts[$key]) { echo ' nuv-db-hot'; } ?>"><div class="nuv-db-ico" aria-hidden="true"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="<?php echo esc_attr($icons[$key]); ?>"/></svg></div>
    <div><b><?php echo (int) $counts[$key]; ?></b><span><?php echo esc_html($label); ?></span></div></a>
  <?php endforeach; ?>
  </div>
  <div class="nuv-db-grid"><div><section class="nuv-db-panel">
    <div class="nuv-db-ph"><h2><?php esc_html_e('Booking requests', 'nuvipello-schedule-booking'); ?></h2><div class="nuv-db-chips">
    <?php foreach ($labels as $key => $label) : ?>
      <a class="nuv-db-chip" <?php if ($key === $selected) { echo 'aria-current="page"'; } ?> href="<?php echo esc_url(add_query_arg('status', $key, nuvsb_tour_manager_url($manager_page))); ?>"><?php echo esc_html($key ? $label : __('All', 'nuvipello-schedule-booking')); ?></a>
    <?php endforeach; ?></div></div>
    <?php if (!$filtered) : ?><div class="nuv-db-empty"><span class="nuv-db-big" aria-hidden="true">🌼</span><?php esc_html_e('No requests here yet.', 'nuvipello-schedule-booking'); ?></div><?php endif; ?>
    <?php foreach ($filtered as $request) :
        $state = get_post_meta($request->ID, '_nuvsb_state', true);
        $slot = (int) get_post_meta($request->ID, '_nuvsb_slot', true);
        $name = (string) get_post_meta($request->ID, '_nuvsb_name', true);
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        $initials = array_map(function ($part) { return wp_html_excerpt($part, 1); }, array_slice($parts, 0, 2));
        $phone = get_post_meta($request->ID, '_nuvsb_phone', true);
        $note = get_post_meta($request->ID, '_nuvsb_note', true);
    ?>
    <article class="nuv-db-req"><div aria-hidden="true" class="nuv-db-av" style="background:hsl(<?php echo absint(crc32($name)) % 360; ?> 50% 38%)"><?php echo esc_html(implode('', $initials)); ?></div>
      <div><div class="nuv-db-n"><?php echo esc_html($name); ?></div><div class="nuv-db-m"><?php echo esc_html(get_post_meta($request->ID, '_nuvsb_email', true)); ?></div>
      <div class="nuv-db-tags"><span class="nuv-db-tag">📅 <?php echo esc_html(nuvsb_tour_label($slot)); ?></span><span class="nuv-db-tag">👥 <?php echo max(1, (int) get_post_meta($request->ID, '_nuvsb_guests', true)); ?></span><span class="nuv-db-tag"><?php echo esc_html($services[nuvsb_tour_service($slot)] ?? nuvsb_tour_service($slot)); ?></span></div>
      <?php $answers = get_post_meta($request->ID, '_nuvsb_answers', true);
      foreach (is_array($answers) ? $answers : array() as $answer) : ?>
      <div class="nuv-db-contact"><strong><?php echo esc_html($answer['label']); ?></strong> <?php echo esc_html($answer['value']); ?></div>
      <?php endforeach; ?>
      <?php if ($phone !== '') : ?>
        <div class="nuv-db-contact"><strong><?php esc_html_e('Phone:', 'nuvipello-schedule-booking'); ?></strong> <?php echo esc_html($phone); ?></div>
      <?php endif; ?>
      <?php if ($note !== '') : ?>
        <div class="nuv-db-contact"><strong><?php esc_html_e('Note:', 'nuvipello-schedule-booking'); ?></strong> <span class="nuv-db-note-text"><?php echo esc_html($note); ?></span></div>
      <?php endif; ?></div>
      <div class="nuv-db-ra"><span class="nuv-db-badge nuv-badge" data-state="<?php echo esc_attr($state); ?>"><?php echo esc_html(isset($labels[$state]) ? $labels[$state] : ucfirst((string) $state)); ?></span>
      <?php if (in_array($state, array('pending', 'approved'), true)) : ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
          <input type="hidden" name="action" value="nuvsb_tour_decision">
          <input type="hidden" name="nuvsb_manager_page" value="<?php echo esc_attr((string) $manager_page); ?>">
          <input type="hidden" name="request" value="<?php echo esc_attr((string) $request->ID); ?>">
          <?php wp_nonce_field('nuvsb_tour_decision_' . $request->ID); ?>
          <?php if ('pending' === $state) : ?>
            <button class="nuv-db-btn nuv-db-sm nuv-db-ok" name="decision" value="approved"><?php esc_html_e('Approve', 'nuvipello-schedule-booking'); ?></button>
          <?php endif; ?>
          <button class="nuv-db-btn nuv-db-sm nuv-db-no" name="decision" value="declined"><?php echo 'approved' === $state ? esc_html__('Cancel', 'nuvipello-schedule-booking') : esc_html__('Decline', 'nuvipello-schedule-booking'); ?></button>
        </form>
      <?php endif; ?>
      </div></article>
    <?php endforeach; ?>
  </section>
  <section class="nuv-db-panel"><h2><?php esc_html_e('Today’s appointments', 'nuvipello-schedule-booking'); ?></h2>
    <?php $today = wp_date('Y-m-d');
    $listed = false;
    foreach (nuvsb_tour_slots(false) as $item) :
        $start = (int) get_post_meta($item->ID, '_nuvsb_start', true);
        if (wp_date('Y-m-d', $start) !== $today || nuvsb_tour_slot_closed($item->ID)) { continue; }
        $listed = true; ?>
        <p><?php echo esc_html(wp_date(get_option('time_format'), $start) . ' · ' . nuvsb_tour_service($item->ID)); ?></p>
    <?php endforeach;
    if (!$listed) : ?><p><?php esc_html_e('No appointments scheduled today.', 'nuvipello-schedule-booking'); ?></p><?php endif; ?>
  </section></div><div><section class="nuv-db-panel"><div class="nuv-db-ph"><h2><?php esc_html_e('Upcoming slots', 'nuvipello-schedule-booking'); ?></h2><button type="button" class="nuv-db-btn nuv-db-sm nuv-db-gh" data-drawer="<?php echo esc_attr($dashboard_id . 'new'); ?>">＋ <?php esc_html_e('Add', 'nuvipello-schedule-booking'); ?></button></div>
    <?php if (!$slots) : ?><div class="nuv-db-empty"><?php esc_html_e('No slots yet. Add the first one.', 'nuvipello-schedule-booking'); ?></div><?php endif; ?>
    <?php foreach ($slots as $slot) :
        $start = (int) get_post_meta($slot->ID, '_nuvsb_start', true);
        $capacity = (int) get_post_meta($slot->ID, '_nuvsb_capacity', true);
        $left = nuvsb_tour_available($slot->ID);
        $used = $capacity - $left;
        if (nuvsb_tour_slot_archived($slot->ID)) {
            $slot_note = __('Archived', 'nuvipello-schedule-booking');
        } elseif (!nuvsb_service_open(nuvsb_tour_service($slot->ID), $start)) {
            $slot_note = __('Closed by service calendar', 'nuvipello-schedule-booking');
        } elseif (nuvsb_tour_slot_closed($slot->ID)) {
            $slot_note = __('Closed', 'nuvipello-schedule-booking');
        } else {
            $slot_note = sprintf(__('%1$d of %2$d booked', 'nuvipello-schedule-booking'), $used, $capacity);
        }
    ?>
    <div class="nuv-db-slot"><div class="nuv-db-date"><b><?php echo esc_html(wp_date('j', $start)); ?></b><small><?php echo esc_html(wp_date('M', $start)); ?></small></div>
      <div><strong><?php echo esc_html(wp_date(get_option('time_format'), $start)); ?></strong> <span class="nuv-db-tag"><?php echo esc_html($services[nuvsb_tour_service($slot->ID)] ?? nuvsb_tour_service($slot->ID)); ?></span>
      <div class="nuv-db-hint"><?php echo esc_html($slot_note); ?></div></div>
      <div class="nuv-db-ra"><div class="nuv-db-ring<?php if (!$left) { echo ' nuv-db-full'; } ?>" style="--p:<?php echo (int) round(100 * $used / max(1, $capacity)); ?>"><span><?php echo (int) $used . '/' . (int) $capacity; ?></span></div>
      <?php if (!nuvsb_tour_slot_archived($slot->ID)) : ?><button type="button" class="nuv-db-btn nuv-db-sm nuv-db-gh" data-drawer="<?php echo esc_attr($dashboard_id . $slot->ID); ?>"><?php esc_html_e('Edit', 'nuvipello-schedule-booking'); ?></button><?php endif; ?></div>
    </div>
    <?php endforeach; ?>
  </section><section class="nuv-db-panel"><div class="nuv-db-ph"><h2><?php esc_html_e('Recent activity', 'nuvipello-schedule-booking'); ?></h2></div><?php nuvsb_tour_show_audit(); ?></section></div></div>
  <?php foreach (array_merge(array(null), $slots) as $slot) :
      if ($slot && nuvsb_tour_slot_archived($slot->ID)) { continue; }
      $drawer_id = $dashboard_id . ($slot ? $slot->ID : 'new');
      $current_service = $slot ? nuvsb_tour_service($slot->ID) : 'tour';
  ?>
  <dialog class="nuv-db-staff-drawer" id="<?php echo esc_attr($drawer_id); ?>" aria-labelledby="<?php echo esc_attr($drawer_id . '-title'); ?>">
    <div class="nuv-db-ph"><h2 id="<?php echo esc_attr($drawer_id . '-title'); ?>"><?php echo $slot ? esc_html__('Edit slot', 'nuvipello-schedule-booking') : esc_html__('Add slot', 'nuvipello-schedule-booking'); ?></h2><button class="nuv-db-btn nuv-db-sm nuv-db-gh" type="button" data-close aria-label="<?php esc_attr_e('Close', 'nuvipello-schedule-booking'); ?>">✕</button></div>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
      <input type="hidden" name="action" value="<?php echo $slot ? 'nuvsb_tour_manage_slot' : 'nuvsb_tour_slot'; ?>">
      <input type="hidden" name="nuvsb_manager_page" value="<?php echo (int) $manager_page; ?>">
      <?php if ($slot) : ?><input type="hidden" name="slot" value="<?php echo (int) $slot->ID; ?>"><?php endif; ?>
      <?php wp_nonce_field($slot ? 'nuvsb_tour_manage_slot_' . $slot->ID : 'nuvsb_tour_slot', '_wpnonce', true); ?>
      <label><?php esc_html_e('Service', 'nuvipello-schedule-booking'); ?>
        <select name="service" class="nuv-db-service" required>
          <?php foreach ($services as $service_slug => $service_name) : ?>
            <option data-capacity="<?php echo (int) nuvsb_service_config($service_slug)['capacity']; ?>" value="<?php echo esc_attr($service_slug); ?>"<?php selected($current_service, $service_slug); ?>><?php echo esc_html($service_name); ?></option>
          <?php endforeach; ?>
        </select></label>
      <label><?php esc_html_e('Date and time', 'nuvipello-schedule-booking'); ?> <input name="start" type="datetime-local" required value="<?php echo esc_attr($slot ? wp_date('Y-m-d\TH:i', (int) get_post_meta($slot->ID, '_nuvsb_start', true)) : ''); ?>"></label>
      <label><?php esc_html_e('Capacity', 'nuvipello-schedule-booking'); ?> <input name="capacity" type="number" min="1" max="50" required value="<?php echo $slot ? (int) get_post_meta($slot->ID, '_nuvsb_capacity', true) : (int) nuvsb_service_config($current_service)['capacity']; ?>"></label>
      <p class="nuv-db-hint"><?php echo esc_html(sprintf(__('Time zone: %s. Pending and approved requests hold places.', 'nuvipello-schedule-booking'), nuvsb_booking_zone())); ?></p>
      <div class="nuv-db-dr"><button class="nuv-db-btn" name="operation" value="update"><?php esc_html_e('Save slot', 'nuvipello-schedule-booking'); ?></button><button type="button" class="nuv-db-btn nuv-db-gh" data-close><?php esc_html_e('Cancel', 'nuvipello-schedule-booking'); ?></button>
      <?php if ($slot) : ?><button class="nuv-db-btn nuv-db-sm nuv-db-gh" name="operation" value="<?php echo nuvsb_tour_slot_closed($slot->ID) ? 'reopen' : 'close'; ?>" formnovalidate><?php echo nuvsb_tour_slot_closed($slot->ID) ? esc_html__('Reopen slot', 'nuvipello-schedule-booking') : esc_html__('Close slot', 'nuvipello-schedule-booking'); ?></button>
      <button class="nuv-db-btn nuv-db-no nuv-db-sm" name="operation" value="archive" formnovalidate><?php esc_html_e('Remove from schedule', 'nuvipello-schedule-booking'); ?></button><?php endif; ?></div>
    </form>
  </dialog>
  <?php endforeach; ?>
</div>
