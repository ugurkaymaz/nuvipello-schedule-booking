<?php
defined('ABSPATH') || exit;

/** Redirect back to the Services screen with an inline error instead of a dead-end error page. */
function nuvsb_service_fail($code, $slug = '') {
    wp_safe_redirect(add_query_arg('nuvsb_err', sanitize_key($code), nuvsb_service_admin_url($slug)));
    exit;
}

add_action('admin_enqueue_scripts', function () {
    if (!isset($_GET['page']) || 'nuv-services' !== sanitize_key(wp_unslash($_GET['page']))) {
        return;
    }
    $main = dirname(__DIR__) . '/nuvipello-schedule-booking.php';
    wp_enqueue_style('nuv-services-admin', plugins_url('admin-services.css', $main), array(), NUVSB_VERSION);
    wp_enqueue_script('nuv-services-admin', plugins_url('admin-services.js', $main), array(), NUVSB_VERSION, true);
    wp_localize_script('nuv-services-admin', 'nuvServices', array(
        'business' => (string) nuvsb_booking_settings()['school'],
        'zone' => nuvsb_booking_zone(),
        'locale' => str_replace('_', '-', determine_locale()),
        'reserved' => array_keys(nuvsb_service_fields()),
        's' => array(
            'fieldLabel' => __('Label', 'nuvipello-schedule-booking'),
            'fieldType' => __('Type', 'nuvipello-schedule-booking'),
            'typeText' => __('Text', 'nuvipello-schedule-booking'),
            'typeDate' => __('Date', 'nuvipello-schedule-booking'),
            'typeCheckbox' => __('Checkbox', 'nuvipello-schedule-booking'),
            'typeSelect' => __('Choice list', 'nuvipello-schedule-booking'),
            'choices' => __('Choices, separated by commas', 'nuvipello-schedule-booking'),
            'addField' => __('Add a field', 'nuvipello-schedule-booking'),
            'remove' => __('Remove', 'nuvipello-schedule-booking'),
            'from' => __('From', 'nuvipello-schedule-booking'),
            'to' => __('To (optional)', 'nuvipello-schedule-booking'),
            'addPeriod' => __('Add a period', 'nuvipello-schedule-booking'),
            'addXmas' => __('Add Christmas break', 'nuvipello-schedule-booking'),
            'noFields' => __('No extra fields yet.', 'nuvipello-schedule-booking'),
            'noPeriods' => __('Nothing added yet.', 'nuvipello-schedule-booking'),
            'badRange' => __('The end date is before the start date.', 'nuvipello-schedule-booking'),
            'needChoices' => __('Add at least one choice.', 'nuvipello-schedule-booking'),
            'needLabel' => __('Give every field a label.', 'nuvipello-schedule-booking'),
            'prev' => __('Previous month', 'nuvipello-schedule-booking'),
            'next' => __('Next month', 'nuvipello-schedule-booking'),
            'legendOpen' => __('Bookable', 'nuvipello-schedule-booking'),
            'legendClosed' => __('Closed', 'nuvipello-schedule-booking'),
            'legendOutside' => __('Outside term', 'nuvipello-schedule-booking'),
            'copy' => __('Copy', 'nuvipello-schedule-booking'),
            'copied' => __('Copied', 'nuvipello-schedule-booking'),
            'sample' => __('Sarah', 'nuvipello-schedule-booking'),
            'previewEmpty' => __('Nothing here yet. The site default text is used.', 'nuvipello-schedule-booking'),
            'needName' => __('Please enter a service name.', 'nuvipello-schedule-booking'),
        ),
    ));
});

function nuvsb_service_notice() {
    $messages = array(
        'saved' => __('Service saved.', 'nuvipello-schedule-booking'),
        'preset' => __('Template installed. Review each service, then add slots.', 'nuvipello-schedule-booking'),
        'pack' => __('Template installed. Review each service, then add slots.', 'nuvipello-schedule-booking'),
        'deleted' => __('Service deleted.', 'nuvipello-schedule-booking'),
    );
    $errors = array(
        'name' => __('Choose a unique service name.', 'nuvipello-schedule-booking'),
        'number' => __('Places must be between 1 and 50, and the duration between 1 and 1440 minutes.', 'nuvipello-schedule-booking'),
        'dates' => __('Check the dates. Every period needs a valid start date that is not after its end date.', 'nuvipello-schedule-booking'),
        'fields' => __('Check the extra fields. Every field needs a label, and choice lists need at least one choice.', 'nuvipello-schedule-booking'),
        'approval' => __('Choose how bookings are approved.', 'nuvipello-schedule-booking'),
        'failed' => __('The service could not be saved. Please try again.', 'nuvipello-schedule-booking'),
        'inuse' => __('This service still has slots. Remove or move those slots first.', 'nuvipello-schedule-booking'),
    );
    $msg = isset($_GET['nuvsb_msg']) ? sanitize_key(wp_unslash($_GET['nuvsb_msg'])) : '';
    $err = isset($_GET['nuvsb_err']) ? sanitize_key(wp_unslash($_GET['nuvsb_err'])) : '';
    if (isset($errors[$err])) {
        return '<div class="nuvs-note is-error" role="alert">' . esc_html($errors[$err]) . '</div>';
    }
    return isset($messages[$msg]) ? '<div class="nuvs-note" role="status">' . esc_html($messages[$msg]) . '</div>' : '';
}

function nuvsb_service_admin() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $services = nuvsb_tour_services();
    $slug = isset($_GET['service']) && is_string($_GET['service']) ? sanitize_title(wp_unslash($_GET['service'])) : '';
    $is_new = isset($_GET['new']);
    if (!$slug && !$is_new && $services) {
        $keys = array_keys($services);
        $slug = (string) $keys[0];
    }
    $show_templates = isset($_GET['templates']) || (!$services && !$is_new);
    $term = $is_new ? false : nuvsb_service_term($slug);
    $config = nuvsb_service_config($term ? $term->slug : '');
    $approvals = array(
        'inherit' => __('Site default', 'nuvipello-schedule-booking'),
        'manual' => __('Manual approval', 'nuvipello-schedule-booking'),
        'automatic' => __('Auto-confirm', 'nuvipello-schedule-booking'),
    );
    $custom_lines = array();
    foreach ($config['custom'] as $key => $field) {
        $custom_lines[] = implode(' | ', array($key, $field[0], $field[1])) . ($field[2] ? ' | ' . implode(', ', $field[2]) : '');
    }
    $action = esc_url(admin_url('admin-post.php'));
    $wording_sets = nuvsb_wording_sets();
    $current_wording = isset($wording_sets[$config['wording']]) ? $config['wording'] : (!empty($config['school']) && isset($wording_sets['education']) ? 'education' : 'default');
    ?>
    <div class="wrap nuvs">
      <div class="nuvs-head">
        <div><h1><?php esc_html_e('Services', 'nuvipello-schedule-booking'); ?></h1>
        <p><?php esc_html_e('Each service has its own length, places, approval, form fields, calendar and emails.', 'nuvipello-schedule-booking'); ?></p></div>
        <a class="nuvs-btn" href="<?php echo esc_url(add_query_arg('new', 1, nuvsb_service_admin_url())); ?>">＋ <?php esc_html_e('Add service', 'nuvipello-schedule-booking'); ?></a>
      </div>
      <?php echo nuvsb_service_notice(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
      <div class="nuvs-layout">
        <aside class="nuvs-side">
          <?php foreach ($services as $key => $label) :
              $c = nuvsb_service_config($key);
              $auto = nuvsb_service_auto($c); ?>
            <a class="nuvs-item<?php echo $term && $term->slug === (string) $key ? ' is-active' : ''; ?>" href="<?php echo esc_url(nuvsb_service_admin_url((string) $key)); ?>">
              <span class="nuvs-dot" style="background:<?php echo esc_attr(sanitize_hex_color($c['colour']) ?: '#45908a'); ?>"></span>
              <span class="nuvs-item-body"><strong><?php echo esc_html($label); ?></strong>
              <small><?php echo esc_html(sprintf(__('%1$d places · %2$d min', 'nuvipello-schedule-booking'), (int) $c['capacity'], (int) $c['duration'])); ?></small></span>
              <span class="nuvs-chip<?php echo $auto ? ' is-auto' : ''; ?>"><?php echo $auto ? esc_html__('Auto', 'nuvipello-schedule-booking') : esc_html__('Manual', 'nuvipello-schedule-booking'); ?></span>
            </a>
          <?php endforeach; ?>
          <div class="nuvs-template">
            <strong><?php esc_html_e('Templates', 'nuvipello-schedule-booking'); ?></strong>
            <p><?php esc_html_e('Start from a ready-made set of services for your sector: schools, clinics, salons, classes, consultants and events.', 'nuvipello-schedule-booking'); ?></p>
            <a class="nuvs-btn is-ghost" href="<?php echo esc_url(add_query_arg('templates', 1, nuvsb_service_admin_url())); ?>"><?php esc_html_e('Browse templates', 'nuvipello-schedule-booking'); ?></a>
          </div>
        </aside>

        <?php if ($show_templates) : nuvsb_service_gallery($action); else : ?>
        <form class="nuvs-edit" method="post" action="<?php echo $action; // phpcs:ignore ?>" data-nuvs data-today="<?php echo esc_attr(wp_date('Y-m-d')); ?>">
          <?php wp_nonce_field('nuvsb_service_save'); ?>
          <input type="hidden" name="action" value="nuvsb_service_save">
          <input type="hidden" name="existing" value="<?php echo esc_attr($term ? $term->slug : ''); ?>">
          <div class="nuvs-edit-head">
            <h2><?php echo esc_html($term ? $term->name : __('New service', 'nuvipello-schedule-booking')); ?></h2>
            <?php if ($term) : $short = '[nuvipello_schedule service="' . $term->slug . '"]'; ?>
              <span class="nuvs-code"><code><?php echo esc_html($short); ?></code> <button type="button" class="nuvs-link" data-copy="<?php echo esc_attr($short); ?>"><?php esc_html_e('Copy', 'nuvipello-schedule-booking'); ?></button></span>
            <?php endif; ?>
          </div>
          <div class="nuvs-tabs" role="tablist">
            <?php foreach (array('basics' => __('Basics', 'nuvipello-schedule-booking'), 'form' => __('Form fields', 'nuvipello-schedule-booking'), 'calendar' => __('Calendar', 'nuvipello-schedule-booking'), 'emails' => __('Emails', 'nuvipello-schedule-booking')) as $id => $label) : ?>
              <button type="button" role="tab" class="nuvs-tab" data-tab="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></button>
            <?php endforeach; ?>
          </div>

          <section class="nuvs-panel" data-panel="basics">
            <div class="nuvs-grid">
              <label class="nuvs-full"><span><?php esc_html_e('Service name', 'nuvipello-schedule-booking'); ?></span><input name="title" required maxlength="80" value="<?php echo esc_attr($term ? $term->name : ''); ?>"></label>
              <label class="nuvs-full"><span><?php esc_html_e('Description', 'nuvipello-schedule-booking'); ?></span><textarea name="description" rows="2"><?php echo esc_textarea($term ? $term->description : ''); ?></textarea></label>
              <label><span><?php esc_html_e('Places per slot', 'nuvipello-schedule-booking'); ?></span><input type="number" name="capacity" min="1" max="50" required value="<?php echo (int) $config['capacity']; ?>"></label>
              <label><span><?php esc_html_e('Length in minutes', 'nuvipello-schedule-booking'); ?></span><input type="number" name="duration" min="1" max="1440" required value="<?php echo (int) $config['duration']; ?>"></label>
              <label><span><?php esc_html_e('Display price (optional)', 'nuvipello-schedule-booking'); ?></span><input name="price" maxlength="40" value="<?php echo esc_attr($config['price']); ?>"></label>
              <label><span><?php esc_html_e('Colour', 'nuvipello-schedule-booking'); ?></span><input type="color" name="colour" value="<?php echo esc_attr(sanitize_hex_color($config['colour']) ?: '#45908a'); ?>"></label>
              <label class="nuvs-full"><span><?php esc_html_e('Registration or prospectus link (optional)', 'nuvipello-schedule-booking'); ?></span><input type="url" name="registration" value="<?php echo esc_attr($config['registration']); ?>" placeholder="https://"></label>
            </div>
            <fieldset class="nuvs-seg"><legend><?php esc_html_e('When someone requests this service', 'nuvipello-schedule-booking'); ?></legend>
              <?php foreach ($approvals as $value => $label) : ?>
                <label><input type="radio" name="approval" value="<?php echo esc_attr($value); ?>" <?php checked($config['approval'], $value); ?>><span><?php echo esc_html($label); ?></span></label>
              <?php endforeach; ?>
            </fieldset>
            <label class="nuvs-full nuvs-wording"><span><?php esc_html_e('Wording on the visitor form', 'nuvipello-schedule-booking'); ?></span>
              <select name="wording"><?php foreach ($wording_sets as $id => $set) : ?>
                <option value="<?php echo esc_attr($id); ?>" <?php selected($current_wording, $id); ?>><?php echo esc_html($set['label'] . ' — ' . $set['name'] . ' / ' . $set['guests']); ?></option>
              <?php endforeach; ?></select></label>
          </section>

          <section class="nuvs-panel" data-panel="form" hidden>
            <p class="nuvs-help"><?php esc_html_e('Name, email, phone and consent are always asked. Add only what you really need. Extra details can be personal data, so keep the retention period in Booking settings short.', 'nuvipello-schedule-booking'); ?></p>
            <?php
            $library = nuvsb_service_fields();
            $groups = nuvsb_service_field_groups();
            foreach ($groups as $gid => $glabel) :
                $keys = array_filter(array_keys($library), function ($k) use ($library, $groups, $gid) {
                    $g = isset($library[$k][3]) && isset($groups[$library[$k][3]]) ? $library[$k][3] : 'general';
                    return $g === $gid;
                });
                if (!$keys) { continue; } ?>
              <h3><?php echo esc_html($glabel); ?></h3>
              <div class="nuvs-checks">
                <?php foreach ($keys as $key) : ?>
                  <label class="nuvs-check"><input type="checkbox" name="field_<?php echo esc_attr($key); ?>" value="1" <?php checked(in_array($key, $config['fields'], true)); ?>><span><?php echo esc_html($library[$key][0]); ?></span></label>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
            <h3><?php esc_html_e('Extra fields', 'nuvipello-schedule-booking'); ?></h3>
            <div data-fields></div>
            <textarea class="nuvs-raw code" name="custom" rows="4" data-raw="custom"><?php echo esc_textarea(implode("\n", $custom_lines)); ?></textarea>
            <p class="nuvs-help nuvs-raw-help"><?php esc_html_e('One per line: key | label | type. Types: text, date, checkbox, select. For a choice list add the choices after a fourth bar.', 'nuvipello-schedule-booking'); ?></p>
          </section>

          <section class="nuvs-panel" data-panel="calendar" hidden>
            <div class="nuvs-two">
              <div>
                <h3><?php esc_html_e('Open terms', 'nuvipello-schedule-booking'); ?></h3>
                <p class="nuvs-help"><?php esc_html_e('Visitors can only book inside these periods. Leave empty to allow every date.', 'nuvipello-schedule-booking'); ?></p>
                <div data-ranges="terms"></div>
                <textarea class="nuvs-raw code" name="terms" rows="3" data-raw="terms"><?php echo esc_textarea($config['terms']); ?></textarea>
                <h3><?php esc_html_e('Closures and holidays', 'nuvipello-schedule-booking'); ?></h3>
                <p class="nuvs-help"><?php esc_html_e('These dates disappear from the visitor form. Dates follow the site time zone.', 'nuvipello-schedule-booking'); ?></p>
                <div data-ranges="holidays"></div>
                <textarea class="nuvs-raw code" name="holidays" rows="3" data-raw="holidays"><?php echo esc_textarea($config['holidays']); ?></textarea>
              </div>
              <div class="nuvs-cal-wrap"><h3><?php esc_html_e('What visitors can book', 'nuvipello-schedule-booking'); ?></h3><div data-calendar></div></div>
            </div>
          </section>

          <section class="nuvs-panel" data-panel="emails" hidden>
            <p class="nuvs-help"><?php esc_html_e('Placeholders:', 'nuvipello-schedule-booking'); ?> <button type="button" class="nuvs-link" data-token="{name}">{name}</button> <button type="button" class="nuvs-link" data-token="{appointment}">{appointment}</button> <button type="button" class="nuvs-link" data-token="{guests}">{guests}</button> <button type="button" class="nuvs-link" data-token="{business}">{business}</button></p>
            <div class="nuvs-two">
              <div>
                <?php foreach (array(
                    'confirmation' => __('Confirmation email (blank uses the site template)', 'nuvipello-schedule-booking'),
                    'directions' => __('Parking, directions and what to bring', 'nuvipello-schedule-booking'),
                ) as $key => $label) : ?>
                  <label class="nuvs-full"><span><?php echo esc_html($label); ?></span><textarea name="<?php echo esc_attr($key); ?>" rows="3" data-mail><?php echo esc_textarea($config[$key]); ?></textarea></label>
                <?php endforeach; ?>
                <?php if (nuvsb_service_reminders_available()) : ?>
                  <?php foreach (array('reminder_text' => __('Reminder, sent 24 hours before', 'nuvipello-schedule-booking'), 'thanks_text' => __('Thank-you, sent after the visit', 'nuvipello-schedule-booking')) as $key => $label) : ?>
                    <label class="nuvs-full"><span><?php echo esc_html($label); ?></span><textarea name="<?php echo esc_attr($key); ?>" rows="3" data-mail><?php echo esc_textarea($config[$key]); ?></textarea></label>
                  <?php endforeach; ?>
                  <label class="nuvs-check"><input type="checkbox" name="reminder" value="1" <?php checked($config['reminder']); ?>><span><?php esc_html_e('Send a reminder 24 hours before', 'nuvipello-schedule-booking'); ?></span></label>
                  <label class="nuvs-check"><input type="checkbox" name="thanks" value="1" <?php checked($config['thanks']); ?>><span><?php esc_html_e('Send a thank-you after the visit', 'nuvipello-schedule-booking'); ?></span></label>
                <?php else : ?>
                  <p class="nuvs-help"><?php esc_html_e('Automatic reminders and thank-you emails are available in Schedule Booking Pro.', 'nuvipello-schedule-booking'); ?> <?php if (nuvsb_pro_url()) : ?><a href="<?php echo esc_url(nuvsb_pro_url()); ?>" target="_blank" rel="noopener"><?php esc_html_e('Learn more', 'nuvipello-schedule-booking'); ?></a><?php endif; ?></p>
                <?php endif; ?>
                <?php do_action('nuvsb_service_admin_email_fields', $config, $term); ?>
              </div>
              <div><h3><?php esc_html_e('Preview', 'nuvipello-schedule-booking'); ?></h3><div class="nuvs-mail" data-preview></div></div>
            </div>
          </section>

          <div class="nuvs-bar"><button class="nuvs-btn" type="submit"><?php esc_html_e('Save service', 'nuvipello-schedule-booking'); ?></button><span class="nuvs-error" data-error role="alert"></span><?php if ($term) : ?><button type="submit" form="nuvs-delete" class="nuvs-link is-danger nuvs-push" onclick="return confirm(<?php echo esc_attr(wp_json_encode(__('Delete this service? Slots must be removed first.', 'nuvipello-schedule-booking'))); ?>);"><?php esc_html_e('Delete service', 'nuvipello-schedule-booking'); ?></button><?php endif; ?></div>
        </form>
        <?php if ($term) : ?>
        <form id="nuvs-delete" method="post" action="<?php echo $action; // phpcs:ignore ?>">
          <?php wp_nonce_field('nuvsb_service_delete'); ?><input type="hidden" name="action" value="nuvsb_service_delete"><input type="hidden" name="service" value="<?php echo esc_attr($term->slug); ?>">
        </form>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
    <?php
}

function nuvsb_service_gallery($action) {
    $td = 'nuvipello-schedule-booking';
    ?>
    <section class="nuvs-edit nuvs-gallery">
      <div class="nuvs-edit-head"><h2><?php esc_html_e('Start from a template', $td); ?></h2></div>
      <p class="nuvs-help"><?php esc_html_e('A template adds ready-made services for your sector, with sensible places, lengths, wording and form fields. Services you have already configured are never overwritten, and you can install more than one template.', $td); ?></p>
      <?php $type = nuvsb_booking_settings()['business_type']; $types = nuvsb_business_types(); ?>
      <?php if (nuvsb_pro_url() && !isset(nuvsb_packs()[$type]) && isset($types[$type])) : ?>
        <p class="nuvs-help"><?php echo esc_html(sprintf(/* translators: %s: business type, for example "School or nursery" */ __('A ready-made template for your business type (%s) is available in Schedule Booking Pro.', 'nuvipello-schedule-booking'), $types[$type])); ?> <a href="<?php echo esc_url(nuvsb_pro_url()); ?>" target="_blank" rel="noopener"><?php esc_html_e('Learn more', 'nuvipello-schedule-booking'); ?></a></p>
      <?php elseif ('' === $type) : ?>
        <p class="nuvs-help"><?php esc_html_e('Tip: set your type of business under Settings so we can show what fits you.', 'nuvipello-schedule-booking'); ?></p>
      <?php endif; ?>
      <div class="nuvs-packs">
        <?php foreach (nuvsb_packs() as $id => $pack) :
            $installed = nuvsb_pack_installed($id); ?>
          <article class="nuvs-pack<?php echo $installed ? ' is-installed' : ''; ?>">
            <h3><?php echo esc_html(isset($pack['label']) ? $pack['label'] : $id); ?></h3>
            <p><?php echo esc_html(isset($pack['description']) ? $pack['description'] : ''); ?></p>
            <ul class="nuvs-tags">
              <?php foreach ((array) $pack['services'] as $row) : ?><li><?php echo esc_html(isset($row['name']) ? $row['name'] : ''); ?></li><?php endforeach; ?>
            </ul>
            <form method="post" action="<?php echo $action; // phpcs:ignore ?>">
              <?php wp_nonce_field('nuvsb_service_save'); ?><input type="hidden" name="action" value="nuvsb_service_save">
              <button class="nuvs-btn<?php echo $installed ? ' is-ghost' : ''; ?>" name="preset" value="<?php echo esc_attr($id); ?>"><?php echo $installed ? esc_html__('Installed', $td) : esc_html__('Install template', $td); ?></button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
      <p class="nuvs-help"><?php esc_html_e('Prefer to start from nothing? Use “Add service” at the top.', $td); ?></p>
    </section>
    <?php
}

add_action('admin_post_nuvsb_service_delete', function () {
    if (!current_user_can('manage_options')) { wp_die(esc_html__('Access denied.', 'nuvipello-schedule-booking'), 403); }
    check_admin_referer('nuvsb_service_delete');
    $slug = sanitize_title(nuvsb_tour_field('service'));
    $term = nuvsb_service_term($slug);
    if (!$term) { nuvsb_service_fail('failed'); }
    foreach (nuvsb_tour_slots(false) as $slot) {
        if (nuvsb_tour_service($slot->ID) === $slug) { nuvsb_service_fail('inuse', $slug); }
    }
    if (is_wp_error(wp_delete_term($term->term_id, 'nuvsb_service'))) { nuvsb_service_fail('failed', $slug); }
    wp_safe_redirect(add_query_arg('nuvsb_msg', 'deleted', nuvsb_service_admin_url())); exit;
});
