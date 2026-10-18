<?php
if (!defined('ABSPATH')) exit; // Exit if accessed directly
?>
<script language="javascript" type="text/javascript">
    function imgFlagError(image) {
        image.onerror = "";
        image.src = "<?php echo plugins_url('images/flags/noFlag.png', AHCFREE_PLUGIN_MAIN_FILE) ?>";
        return true;
    }
</script>

<?php
$msg = '';
$save_btn = (isset($_POST['save'])) ? sanitize_text_field($_POST['save']) : '';
$saved_suc = false;

if (!empty($save_btn)) {
    $verify = isset($_POST['ahc_settings_send']) ? wp_verify_nonce(sanitize_text_field($_POST['ahc_settings_send']), 'ahc_settings_action') : false;

    if ($verify && current_user_can('manage_options')) {
        if (ahcfree_savesettings()) {
            $saved_suc = true;
        }
    }
}

$ahcfree_get_save_settings = ahcfree_get_save_settings();
$hits_days = $ahcfree_get_save_settings[0]->set_hits_days;
$ajax_check = ($ahcfree_get_save_settings[0]->set_ajax_check * 1000);
$set_ips = $ahcfree_get_save_settings[0]->set_ips;
if ($set_ips != '') {
    $set_ips = str_ireplace(' ', '&#10;', $set_ips);
}

$delete_plugin_data = get_option('ahcfree_delete_plugin_data_on_uninstall');
$ahcfree_hide_top_bar_icon = get_option('ahcfree_hide_top_bar_icon');
$ahcproExcludeRoles = get_option('ahcproExcludeRoles');
$ahcfree_ahcfree_haships = get_option('ahcfree_ahcfree_haships');
$ahcfree_save_ips = get_option('ahcfree_save_ips_opn');
$ahcproUserRoles = get_option('ahcproUserRoles');
$ahcproRobots = get_option('ahcproRobots');

// Geolocation options
$geoip_enabled       = get_option('ahcfree_geoip_enabled', '1');
$geoip_fallback      = get_option('ahcfree_geoip_ext_fallback', '1');
$geoip_account_id    = get_option('ahcfree_geoip_account_id', '');
$geoip_license_key   = get_option('ahcfree_geoip_license_key', '');
$geoip_db_exists     = function_exists('ahcfree_geoip_db_exists') ? ahcfree_geoip_db_exists() : false;
$geoip_last_update   = get_option('ahcfree_geoip_db_last_update', '');
$geoip_last_error    = get_option('ahcfree_geoip_db_last_error', '');
$geoip_dl_status     = isset($_GET['ahcfree_geoip_dl']) ? sanitize_text_field($_GET['ahcfree_geoip_dl']) : '';

global $wp_roles;
if (!isset($wp_roles)) $wp_roles = new WP_Roles();
$available_roles_capable = array();
foreach ($wp_roles->get_names() as $role_key => $role_name) {
    $available_roles_capable[$role_key] = $role_name;
}

$wp_timezone_string = get_option('timezone_string');
$custom_timezone_offset = (get_option('ahcfree_custom_timezone') != '') ? get_option('ahcfree_custom_timezone') : $wp_timezone_string;

// 8.18: settings page redesigned in the dashboard style (cards, side navigation,
// switches, sticky save bar). Field names are unchanged - see ahcfree_savesettings().
$ahcfree_set_sections = array(
    'statistics' => array('dashicons-chart-bar', 'Statistics'),
    'exclusions' => array('dashicons-hidden', 'Tracking exclusions'),
    'access'     => array('dashicons-admin-users', 'Access'),
    'privacy'    => array('dashicons-shield', 'Privacy & display'),
    'geo'        => array('dashicons-location-alt', 'Geolocation'),
    'data'       => array('dashicons-database', 'Data'),
);
?>

<style>
    .ahcfree-set { --s-ink: #101828; --s-ink2: #475467; --s-ink3: #667085; --s-line: #eaecf0; --s-blue: #2271b1; --s-bg: #f9fafb;
        max-width: 1180px; margin: 20px 20px 0 2px; color: var(--s-ink2); font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 13px; }
    .ahcfree-set *, .ahcfree-set *::before, .ahcfree-set *::after { box-sizing: border-box; }
    .ahcfree-set-hdr { display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding: 16px 20px; border: 1px solid var(--s-line); border-radius: 12px; background: #fff; }
    .ahcfree-set-hdr img { width: 40px; height: 40px; }
    .ahcfree-set-hdr h1 { margin: 0; padding: 0; color: var(--s-ink); font-size: 19px; font-weight: 700; line-height: 1.3; }
    .ahcfree-set-hdr p { margin: 2px 0 0; color: var(--s-ink3); font-size: 12.5px; }
    .ahcfree-set-hdr a.ahcfree-set-back { margin-left: auto; display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border: 1px solid var(--s-line); border-radius: 8px; color: var(--s-ink2); font-weight: 600; text-decoration: none; }
    .ahcfree-set-hdr a.ahcfree-set-back:hover { border-color: var(--s-blue); color: var(--s-blue); }

    .ahcfree-set-notice { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; padding: 12px 16px; border: 1px solid #abefc6; border-radius: 10px; background: #ecfdf3; color: #067647; font-weight: 600; }
    .ahcfree-set-notice .dashicons { color: #12b76a; }
    .ahcfree-set-notice a { margin-left: auto; color: #067647; }

    .ahcfree-set-layout { display: grid; grid-template-columns: 210px minmax(0, 1fr); gap: 20px; align-items: start; }
    .ahcfree-set-nav { position: sticky; top: 46px; display: grid; gap: 2px; padding: 8px; border: 1px solid var(--s-line); border-radius: 12px; background: #fff; }
    .ahcfree-set-nav a { display: flex; align-items: center; gap: 9px; padding: 9px 10px; border-radius: 8px; color: var(--s-ink2); font-weight: 600; text-decoration: none; }
    .ahcfree-set-nav a .dashicons { width: 18px; height: 18px; color: #98a2b3; font-size: 18px; }
    .ahcfree-set-nav a:hover, .ahcfree-set-nav a.is-on { background: #eef4fb; color: var(--s-blue); }
    .ahcfree-set-nav a:hover .dashicons, .ahcfree-set-nav a.is-on .dashicons { color: var(--s-blue); }
    .ahcfree-set-nav a:focus { box-shadow: none; outline: none; }
    .ahcfree-set-nav a:focus-visible { outline: 2px solid var(--s-blue); outline-offset: 1px; }

    .ahcfree-set-main { display: grid; gap: 16px; }
    .ahcfree-set-card { scroll-margin-top: 50px; border: 1px solid var(--s-line); border-radius: 12px; background: #fff; }
    .ahcfree-set-card-hd { display: flex; align-items: flex-start; gap: 12px; padding: 16px 20px; border-bottom: 1px solid var(--s-line); }
    .ahcfree-set-ico { flex: none; display: inline-flex !important; align-items: center; justify-content: center; width: 36px !important; height: 36px !important; border-radius: 10px; background: #eef4fb; color: var(--s-blue); font-size: 18px !important; }
    .ahcfree-set-card-hd h2 { margin: 0; padding: 0; color: var(--s-ink); font-size: 15px; font-weight: 700; line-height: 1.4; }
    .ahcfree-set-card-hd p { margin: 2px 0 0; color: var(--s-ink3); font-size: 12.5px; }
    .ahcfree-set-card-hd .ahcfree-set-badge { margin-left: auto; }
    .ahcfree-set-card-bd { display: grid; gap: 18px; padding: 18px 20px 20px; }

    .ahcfree-set-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
    .ahcfree-set-field label.l { display: block; margin-bottom: 6px; color: var(--s-ink); font-size: 13px; font-weight: 600; }
    .ahcfree-set-field .h { margin-top: 6px; color: var(--s-ink3); font-size: 12px; line-height: 1.5; }
    .ahcfree-set input[type="number"], .ahcfree-set input[type="text"], .ahcfree-set input[type="password"], .ahcfree-set select.ahcfree-set-select, .ahcfree-set textarea {
        width: 100%; max-width: none; min-height: 38px; padding: 8px 11px; border: 1px solid #d0d5dd; border-radius: 8px; background: #fff; color: var(--s-ink); font-size: 13.5px; line-height: 1.4; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
    .ahcfree-set textarea { min-height: 104px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12.5px; }
    .ahcfree-set input:focus, .ahcfree-set select:focus, .ahcfree-set textarea:focus { border-color: var(--s-blue); outline: none; box-shadow: 0 0 0 3px rgba(34, 113, 177, .15); }
    .ahcfree-set .ahcfree-set-unit { display: flex; align-items: center; gap: 8px; }
    .ahcfree-set .ahcfree-set-unit input { width: 110px; }
    .ahcfree-set .ahcfree-set-unit span { color: var(--s-ink3); }
    .ahcfree-set .ss-main { min-height: 38px; border: 1px solid #d0d5dd; border-radius: 8px; }

    /* Switch rows (the checkbox stays a real checkbox for the form) */
    .ahcfree-set-switch { display: flex; align-items: flex-start; gap: 14px; padding: 14px 16px; border: 1px solid var(--s-line); border-radius: 10px; background: var(--s-bg); cursor: pointer; }
    .ahcfree-set-switch:hover { border-color: #d0d5dd; }
    .ahcfree-set-switch .t { flex: 1 1 auto; }
    .ahcfree-set-switch .t b { display: block; margin-bottom: 2px; color: var(--s-ink); font-size: 13.5px; }
    .ahcfree-set-switch .t span { color: var(--s-ink3); font-size: 12.5px; line-height: 1.5; }
    .ahcfree-set-switch input[type="checkbox"] { position: relative; flex: none; width: 38px !important; height: 22px !important; margin: 1px 0 0 !important; border: 0; border-radius: 999px; background: #d0d5dd; box-shadow: none; cursor: pointer; transition: background .15s; -webkit-appearance: none; appearance: none; }
    .ahcfree-set-switch input[type="checkbox"]::before { content: "" !important; position: absolute; top: 3px; left: 3px; width: 16px !important; height: 16px !important; margin: 0 !important; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(16, 24, 40, .25); transition: transform .15s; }
    .ahcfree-set-switch input[type="checkbox"]:checked { background: var(--s-blue); }
    .ahcfree-set-switch input[type="checkbox"]:checked::before { transform: translateX(16px); }
    .ahcfree-set-switch input[type="checkbox"]:focus-visible { outline: 2px solid var(--s-blue); outline-offset: 2px; }
    .ahcfree-set-switch.is-danger input[type="checkbox"]:checked { background: #d92d20; }

    .ahcfree-set-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .ahcfree-set-badge.is-ok { background: #ecfdf3; color: #067647; }
    .ahcfree-set-badge.is-warn { background: #fef3f2; color: #b42318; }
    .ahcfree-set-info { padding: 12px 14px; border-radius: 10px; background: #eef4fb; color: #1d4f8a; font-size: 12.5px; line-height: 1.55; }
    .ahcfree-set-msg { padding: 10px 14px; border-radius: 10px; font-weight: 600; }
    .ahcfree-set-msg.is-ok { background: #ecfdf3; color: #067647; }
    .ahcfree-set-msg.is-err { background: #fef3f2; color: #b42318; }
    .ahcfree-set-msg small { display: block; margin-top: 3px; font-weight: 400; }
    .ahcfree-set-geo-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; }
    .ahcfree-set-geo-row .h { margin: 0; color: var(--s-ink3); font-size: 12px; }
    .ahcfree-set details summary { color: var(--s-blue); font-weight: 600; cursor: pointer; }
    .ahcfree-set details[open] summary { margin-bottom: 14px; }

    .ahcfree-set-btn { display: inline-flex; align-items: center; gap: 6px; min-height: 38px; padding: 8px 16px; border: 1px solid #d0d5dd; border-radius: 8px; background: #fff; color: var(--s-ink); font-size: 13.5px; font-weight: 600; text-decoration: none; cursor: pointer; }
    .ahcfree-set-btn:hover { border-color: var(--s-blue); color: var(--s-blue); }
    .ahcfree-set-btn.is-primary { border-color: var(--s-blue); background: var(--s-blue); color: #fff; }
    .ahcfree-set-btn.is-primary:hover { background: #135e96; color: #fff; }
    .ahcfree-set-btn .dashicons { width: 16px; height: 16px; font-size: 16px; }

    .ahcfree-set-card.is-danger { border-color: #fecdca; }
    .ahcfree-set-card.is-danger .ahcfree-set-ico { background: #fef3f2; color: #d92d20; }

    .ahcfree-set-bar { position: sticky; bottom: 0; z-index: 5; display: flex; align-items: center; gap: 10px; margin-top: 4px; padding: 12px 20px; border: 1px solid var(--s-line); border-radius: 12px 12px 0 0; background: rgba(255, 255, 255, .96); box-shadow: 0 -6px 16px rgba(16, 24, 40, .06); }
    .ahcfree-set-bar .note { color: var(--s-ink3); font-size: 12.5px; }
    .ahcfree-set-bar .note.is-dirty { color: #b54708; font-weight: 600; }
    .ahcfree-set-bar .ahcfree-set-btn.is-primary { margin-left: auto; }

    @media (max-width: 960px) {
        .ahcfree-set-layout { grid-template-columns: minmax(0, 1fr); }
        .ahcfree-set-nav { position: static; display: flex; flex-wrap: wrap; }
    }
    @media (max-width: 640px) {
        .ahcfree-set { margin: 12px 10px 0 0; }
        .ahcfree-set-grid { grid-template-columns: minmax(0, 1fr); }
        .ahcfree-set-hdr { flex-wrap: wrap; }
        .ahcfree-set-hdr a.ahcfree-set-back { margin-left: 0; }
        .ahcfree-set-card-hd { flex-wrap: wrap; }
        .ahcfree-set-bar .note { display: none; }
    }
</style>

<div class="ahcfree-set">
    <div class="ahcfree-set-hdr">
        <img src="<?php echo esc_url(plugins_url('images/logo.png', AHCFREE_PLUGIN_MAIN_FILE)); ?>" alt="">
        <div>
            <h1>Settings</h1>
            <p>Visitor Traffic Real Time Statistics &middot; version <?php echo esc_html(AHCFREE_VERSION); ?></p>
        </div>
        <a class="ahcfree-set-back" href="<?php echo esc_url(admin_url('admin.php?page=ahc_hits_counter_menu_free')); ?>"><span class="dashicons dashicons-arrow-left-alt" aria-hidden="true"></span> Back to dashboard</a>
    </div>

    <?php if ($saved_suc) : ?>
        <div class="ahcfree-set-notice" role="status">
            <span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> Settings saved.
            <a href="<?php echo esc_url(admin_url('admin.php?page=ahc_hits_counter_menu_free')); ?>">Go to the dashboard</a>
        </div>
    <?php endif; ?>

    <div class="ahcfree-set-layout">
        <nav class="ahcfree-set-nav" aria-label="Settings sections">
            <?php foreach ($ahcfree_set_sections as $id => $s) : ?>
                <a href="#ahcfree-set-<?php echo esc_attr($id); ?>"><span class="dashicons <?php echo esc_attr($s[0]); ?>" aria-hidden="true"></span><?php echo esc_html($s[1]); ?></a>
            <?php endforeach; ?>
        </nav>

        <form method="post" enctype="multipart/form-data" name="myform" class="ahcfree-set-main">
            <?php $nonce = wp_create_nonce('ahc_settings_action'); ?>
            <input type="hidden" name="ahc_settings_send" value="<?php echo esc_attr($nonce); ?>" />

            <!-- Statistics -->
            <section class="ahcfree-set-card" id="ahcfree-set-statistics">
                <div class="ahcfree-set-card-hd">
                    <span class="ahcfree-set-ico dashicons dashicons-chart-bar" aria-hidden="true"></span>
                    <div><h2>Statistics</h2><p>Time range, timezone and refresh rate used by the dashboard.</p></div>
                </div>
                <div class="ahcfree-set-card-bd">
                    <div class="ahcfree-set-grid">
                        <div class="ahcfree-set-field">
                            <label class="l" for="set_hits_days">Statistics time range</label>
                            <div class="ahcfree-set-unit"><input type="number" value="<?php echo esc_attr($hits_days); ?>" id="set_hits_days" name="set_hits_days" min="1" max="365" placeholder="14"><span>days</span></div>
                            <div class="h">Days shown in the statistics charts (1&ndash;365, default 14).</div>
                        </div>
                        <div class="ahcfree-set-field">
                            <label class="l" for="set_ajax_check">Online users check interval</label>
                            <div class="ahcfree-set-unit"><input type="number" value="<?php echo esc_attr(intval($ajax_check) / 1000); ?>" id="set_ajax_check" name="set_ajax_check" min="5" max="300" placeholder="10"><span>seconds</span></div>
                            <div class="h">How often online users are checked (5&ndash;300, default 10).</div>
                        </div>
                    </div>
                    <div class="ahcfree-set-field">
                        <label class="l" for="set_custom_timezone">Timezone</label>
                        <select class="ahcfree-set-select" id="set_custom_timezone" name="set_custom_timezone" style="max-width:420px">
                            <?php foreach (DateTimeZone::listIdentifiers(DateTimeZone::ALL) as $value) : ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($value, $custom_timezone_offset); ?>><?php echo esc_html($value); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="h">Used for "today", hours and dates in every report. Defaults to the timezone in <a href="<?php echo esc_url(admin_url('options-general.php')); ?>">Settings &rsaquo; General</a>.</div>
                    </div>
                </div>
            </section>

            <!-- Exclusions -->
            <section class="ahcfree-set-card" id="ahcfree-set-exclusions">
                <div class="ahcfree-set-card-hd">
                    <span class="ahcfree-set-ico dashicons dashicons-hidden" aria-hidden="true"></span>
                    <div><h2>Tracking exclusions</h2><p>Keep your own visits and your team out of the statistics.</p></div>
                </div>
                <div class="ahcfree-set-card-bd">
                    <div class="ahcfree-set-grid">
                        <div class="ahcfree-set-field">
                            <label class="l" for="set_ips">IP addresses to exclude</label>
                            <textarea placeholder="192.168.1.1&#10;192.168.1.2" name="set_ips" id="set_ips" rows="4"><?php echo esc_html($set_ips); ?></textarea>
                            <div class="h">One IP address per line. Visits from these addresses are not recorded.</div>
                        </div>
                        <div class="ahcfree-set-field">
                            <label class="l" for="ahcproExcludeRoles">User roles to exclude</label>
                            <select id="ahcproExcludeRoles" name="ahcproExcludeRoles[]" multiple="true" class="multi-select">
                                <?php
                                $UserRoles_arr = explode(',', (string) get_option('ahcproExcludeRoles'));
                                foreach ($available_roles_capable as $role) : ?>
                                    <option <?php echo in_array($role, $UserRoles_arr) ? 'selected="selected"' : ''; ?> value="<?php echo esc_attr($role); ?>"><?php echo esc_html($role); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="h">Logged-in users with these roles are not tracked (for example Administrator, so your own visits don't count).</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Access -->
            <section class="ahcfree-set-card" id="ahcfree-set-access">
                <div class="ahcfree-set-card-hd">
                    <span class="ahcfree-set-ico dashicons dashicons-admin-users" aria-hidden="true"></span>
                    <div><h2>Access</h2><p>Who can open the statistics dashboard.</p></div>
                </div>
                <div class="ahcfree-set-card-bd">
                    <div class="ahcfree-set-field">
                        <label class="l" for="ahcproUserRoles">Roles that can view the dashboard</label>
                        <select id="ahcproUserRoles" name="ahcproUserRoles[]" multiple="true" class="multi-select">
                            <?php
                            $UserRoles_arr = explode(',', (string) get_option('ahcproUserRoles'));
                            foreach ($available_roles_capable as $role) :
                                $is_admin = ($role == 'Administrator' || $role == 'Super Admin'); ?>
                                <option <?php echo (in_array($role, $UserRoles_arr) || $is_admin) ? 'selected="selected"' : ''; ?> value="<?php echo esc_attr($role); ?>"><?php echo esc_html($role); ?><?php echo $is_admin ? ' (always)' : ''; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="h">Administrators always have access. Settings can only be changed by administrators.</div>
                    </div>
                </div>
            </section>

            <!-- Privacy & display -->
            <section class="ahcfree-set-card" id="ahcfree-set-privacy">
                <div class="ahcfree-set-card-hd">
                    <span class="ahcfree-set-ico dashicons dashicons-shield" aria-hidden="true"></span>
                    <div><h2>Privacy &amp; display</h2><p>How visitor data is shown in WordPress.</p></div>
                </div>
                <div class="ahcfree-set-card-bd">
                    <label class="ahcfree-set-switch" for="ahcfree_ahcfree_haships">
                        <span class="t"><b>Mask IP addresses</b><span>Hide the last part of every visitor IP address in the dashboard.</span></span>
                        <input type="checkbox" id="ahcfree_ahcfree_haships" value="1" name="ahcfree_ahcfree_haships" <?php checked($ahcfree_ahcfree_haships, 1); ?>>
                    </label>
                    <label class="ahcfree-set-switch" for="ahcfree_hide_top_bar_icon">
                        <span class="t"><b>Hide the top bar icon</b><span>Remove the statistics icon from the WordPress admin bar.</span></span>
                        <input type="checkbox" id="ahcfree_hide_top_bar_icon" value="1" name="ahcfree_hide_top_bar_icon" <?php checked($ahcfree_hide_top_bar_icon, 1); ?>>
                    </label>
                </div>
            </section>

            <!-- Geolocation -->
            <section class="ahcfree-set-card" id="ahcfree-set-geo">
                <div class="ahcfree-set-card-hd">
                    <span class="ahcfree-set-ico dashicons dashicons-location-alt" aria-hidden="true"></span>
                    <div><h2>Geolocation</h2><p>Visitor country, region and city from a local database on your server (fast, no API call per visit).</p></div>
                    <?php if ($geoip_db_exists) : ?>
                        <span class="ahcfree-set-badge is-ok"><span class="dashicons dashicons-yes" aria-hidden="true"></span>Database installed</span>
                    <?php else : ?>
                        <span class="ahcfree-set-badge is-warn"><span class="dashicons dashicons-warning" aria-hidden="true"></span>Database not downloaded</span>
                    <?php endif; ?>
                </div>
                <div class="ahcfree-set-card-bd">
                    <?php if ($geoip_dl_status === 'ok') : ?>
                        <div class="ahcfree-set-msg is-ok">Database downloaded successfully.</div>
                    <?php elseif ($geoip_dl_status === 'fail') : ?>
                        <div class="ahcfree-set-msg is-err">Download failed.<?php if ($geoip_last_error) : ?><small><?php echo esc_html($geoip_last_error); ?></small><?php endif; ?></div>
                    <?php endif; ?>

                    <div class="ahcfree-set-geo-row">
                        <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=ahcfree_geoip_download'), 'ahcfree_geoip_download_action', 'ahcfree_geoip_download_nonce')); ?>" class="ahcfree-set-btn<?php echo $geoip_db_exists ? '' : ' is-primary'; ?>">
                            <span class="dashicons dashicons-download" aria-hidden="true"></span><?php echo $geoip_db_exists ? 'Update database now' : 'Download database now'; ?>
                        </a>
                        <p class="h">
                            <?php if ($geoip_db_exists && $geoip_last_update) : ?>Last updated <?php echo esc_html($geoip_last_update); ?>. <?php endif; ?>
                            Refreshed automatically once a month.
                        </p>
                    </div>

                    <label class="ahcfree-set-switch" for="ahcfree_geoip_enabled">
                        <span class="t"><b>Detect visitor location</b><span>Country, region and city for each visitor.</span></span>
                        <input type="checkbox" id="ahcfree_geoip_enabled" value="1" name="ahcfree_geoip_enabled" <?php checked($geoip_enabled, '1'); ?>>
                    </label>
                    <label class="ahcfree-set-switch" for="ahcfree_geoip_ext_fallback">
                        <span class="t"><b>External lookup until the database is ready</b><span>Used only while the local database has not been downloaded. You can turn it off once the database is installed.</span></span>
                        <input type="checkbox" id="ahcfree_geoip_ext_fallback" value="1" name="ahcfree_geoip_ext_fallback" <?php checked($geoip_fallback, '1'); ?>>
                    </label>

                    <details <?php echo ($geoip_account_id !== '' || $geoip_license_key !== '') ? 'open' : ''; ?>>
                        <summary>MaxMind account (optional)</summary>
                        <div class="ahcfree-set-grid">
                            <div class="ahcfree-set-field">
                                <label class="l" for="ahcfree_geoip_account_id">Account ID</label>
                                <input type="text" value="<?php echo esc_attr($geoip_account_id); ?>" id="ahcfree_geoip_account_id" name="ahcfree_geoip_account_id" autocomplete="off">
                            </div>
                            <div class="ahcfree-set-field">
                                <label class="l" for="ahcfree_geoip_license_key">License key</label>
                                <input type="password" value="<?php echo esc_attr($geoip_license_key); ?>" id="ahcfree_geoip_license_key" name="ahcfree_geoip_license_key" autocomplete="off">
                            </div>
                        </div>
                        <div class="h" style="margin-top:8px">Only needed for updates straight from MaxMind (free GeoLite2 key at maxmind.com). Leave empty to use the free public mirror.</div>
                    </details>
                </div>
            </section>

            <!-- Data -->
            <section class="ahcfree-set-card is-danger" id="ahcfree-set-data">
                <div class="ahcfree-set-card-hd">
                    <span class="ahcfree-set-ico dashicons dashicons-database" aria-hidden="true"></span>
                    <div><h2>Data</h2><p>What happens to your statistics when the plugin is deleted.</p></div>
                </div>
                <div class="ahcfree-set-card-bd">
                    <label class="ahcfree-set-switch is-danger" for="delete_plugin_data">
                        <span class="t"><b>Delete all statistics when the plugin is deleted</b><span>All visits and reports are permanently removed when you delete the plugin from the Plugins page. This cannot be undone. Deactivating the plugin never deletes data.</span></span>
                        <input type="checkbox" id="delete_plugin_data" value="1" name="delete_plugin_data" <?php checked($delete_plugin_data, 1); ?>>
                    </label>
                </div>
            </section>

            <div class="ahcfree-set-bar">
                <span class="note" id="ahcfree_set_note">All changes are saved together.</span>
                <button type="submit" name="save" value="save settings" class="ahcfree-set-btn is-primary"><span class="dashicons dashicons-saved" aria-hidden="true"></span>Save settings</button>
            </div>
        </form>
    </div>
</div>

<script language="javascript" type="text/javascript">
    jQuery(document).ready(function() {
        if (typeof SlimSelect !== 'undefined') {
            new SlimSelect({
                select: '#ahcproExcludeRoles',
                placeholder: 'No roles excluded',
                settings: { placeholderText: 'No roles excluded', searchText: 'No roles found', searchPlaceholder: 'Search roles...' }
            });
            new SlimSelect({
                select: '#ahcproUserRoles',
                placeholder: 'Administrators only',
                settings: { placeholderText: 'Administrators only', searchText: 'No roles found', searchPlaceholder: 'Search roles...' }
            });
        }

        var $form = jQuery('form[name="myform"]');
        // Unsaved-changes hint in the save bar.
        $form.on('change input', function() {
            jQuery('#ahcfree_set_note').text('You have unsaved changes.').addClass('is-dirty');
        });

        $form.on('submit', function(e) {
            var hits_days = parseInt(jQuery('#set_hits_days').val(), 10);
            var ajax_check = parseInt(jQuery('#set_ajax_check').val(), 10);
            if (!(hits_days >= 1 && hits_days <= 365)) {
                alert('Statistics time range must be between 1 and 365 days.');
                jQuery('#set_hits_days').focus();
                e.preventDefault();
                return false;
            }
            if (!(ajax_check >= 5 && ajax_check <= 300)) {
                alert('Online users check interval must be between 5 and 300 seconds.');
                jQuery('#set_ajax_check').focus();
                e.preventDefault();
                return false;
            }
            if (jQuery('#delete_plugin_data').is(':checked') && !jQuery('#delete_plugin_data').data('confirmed') && <?php echo $delete_plugin_data ? 'false' : 'true'; ?>) {
                if (!confirm('All statistics will be permanently deleted when the plugin is deleted. Turn this on?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });

        // Highlight the section in view in the side navigation.
        var links = document.querySelectorAll('.ahcfree-set-nav a');
        if ('IntersectionObserver' in window && links.length) {
            var io = new IntersectionObserver(function(entries) {
                entries.forEach(function(en) {
                    if (!en.isIntersecting) return;
                    links.forEach(function(a) { a.classList.toggle('is-on', a.getAttribute('href') === '#' + en.target.id); });
                });
            }, { rootMargin: '-40% 0px -55% 0px' });
            document.querySelectorAll('.ahcfree-set-card').forEach(function(c) { io.observe(c); });
        }
    });
</script>
