<?php


$custom_timezone_offset = ahcfree_get_current_timezone_offset();
$custom_timezone_string = ahcfree_get_timezone_string();

if (!function_exists('ahcfree_render_locked_country_panel')) {
    /**
     * Render a "Pro" panel that shows a representative SAMPLE country table
     * behind a soft blur, with an upgrade overlay on top.
     *
     * Note: this intentionally uses sample (not real) data. The blur is purely
     * cosmetic and can be removed client-side, so real visitor data must never
     * be placed behind it. The sample conveys what the Pro view looks like
     * without exposing the site's actual figures.
     *
     * @param string $variant 'today' | 'all' | 'referring'
     */
    function ahcfree_render_locked_country_panel($variant = 'all')
    {
        // Representative SAMPLE data only — never the site's real figures,
        // because the blur can be removed in the browser.
        $rows = array();
        $sample = array(
            array('us', 'United States', 1240),
            array('gb', 'United Kingdom', 880),
            array('de', 'Germany', 645),
            array('in', 'India', 590),
            array('fr', 'France', 410),
            array('ca', 'Canada', 305),
            array('au', 'Australia', 240),
            array('br', 'Brazil', 180),
        );
        foreach ($sample as $s) {
            $furl = plugins_url('images/flags/' . $s[0] . '.png', AHCFREE_PLUGIN_MAIN_FILE);
            $rows[] = array(
                'flag'     => '<img src="' . esc_url($furl) . '" width="26" height="17" alt="" onerror="imgFlagError(this)" />',
                'name'     => $s[1],
                'visitors' => $s[2],
            );
        }

        $headline = ($variant === 'referring')
            ? 'See which countries refer you the most'
            : 'Unlock full country-level insights';
        $subline = ($variant === 'referring')
            ? 'Pro reveals referring countries, ranked by traffic, with full history.'
            : 'Pro adds visits, visitors and trends per country — with unlimited history.';

        $upgrade_url = 'https://www.wp-buy.com/product/visitors-traffic-real-time-statistics-pro/?attribute_license=Single%20License%2029$&box=true';
        ?>
        <div class="vtrts-locked">
            <div class="vtrts-locked__data" aria-hidden="true">
                <table class="vtrts-locked__table">
                    <thead>
                        <tr><th>#</th><th>Country</th><th>Visitors</th></tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; foreach ($rows as $r) : ?>
                        <tr>
                            <td><?php echo intval($i); ?></td>
                            <td><span class="vtrts-locked__flag"><?php echo $r['flag']; ?></span><?php echo esc_html($r['name']); ?></td>
                            <td><?php echo number_format_i18n(intval($r['visitors'])); ?></td>
                        </tr>
                        <?php $i++; endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="vtrts-locked__overlay">
                <div class="vtrts-locked__lock">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="5" y="11" width="14" height="9" rx="2" stroke="#fff" stroke-width="2"/>
                        <path d="M8 11V8a4 4 0 018 0v3" stroke="#fff" stroke-width="2"/>
                    </svg>
                </div>
                <div class="vtrts-locked__headline"><?php echo esc_html($headline); ?></div>
                <div class="vtrts-locked__subline"><?php echo esc_html($subline); ?></div>
                <a class="vtrts-locked__btn" target="_blank" rel="noopener" href="<?php echo esc_url($upgrade_url); ?>">
                    Unlock with Pro
                </a>
            </div>
        </div>
        <?php
    }
}



$ahcfree_save_ips = get_option('ahcfree_save_ips_opn');
if ($custom_timezone_string) {
    $custom_timezone = new DateTimeZone(ahcfree_get_timezone_string());
}

$myend_date = new DateTime();
$myend_date->setTimezone(new DateTimeZone('UTC'));
//$myend_date->setTimezone($custom_timezone);
$myend_date_full = ahcfree_localtime('Y-m-d H:i:s');
$myend_date = ahcfree_localtime('Y-m-d');

$mystart_date = new DateTime($myend_date);
$mystart_date->modify(' - ' . (AHCFREE_VISITORS_VISITS_LIMIT - 1) . ' days');
$mystart_date->setTimezone(new DateTimeZone('UTC'));
//$mystart_date->setTimezone($custom_timezone);
$mystart_date_full = $mystart_date->format('Y-m-d H:i:s');
$mystart_date = $mystart_date->format('Y-m-d');

//echo date('Y-m-d H:i:s',time());
?>
<style>
    body {
        background: #F1F1F1 !important
    }

    /* Friendly empty-state used across reports that have no data yet */
    .vtrts-empty {
        text-align: center;
        padding: 34px 20px;
        color: #50575e;
        min-height: 240px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .vtrts-empty__icon {
        width: 60px;
        height: 60px;
        margin: 0 auto 12px;
        border-radius: 50%;
        background: rgba(34, 113, 177, 0.08);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .vtrts-empty__title {
        font-size: 15px;
        font-weight: 600;
        color: #1d2327;
        margin-bottom: 5px;
    }
    .vtrts-empty__text {
        font-size: 13px;
        line-height: 1.55;
        max-width: 360px;
        margin: 0 auto;
        color: #646970;
    }

    /* Locked Pro panel: real/sample data blurred with an upgrade overlay */
    .vtrts-locked {
        position: relative;
        overflow: hidden;
        border-radius: 0 0 7px 7px;
        min-height: 280px;
        flex: 1 1 auto;
    }
    .vtrts-locked__data {
        filter: blur(2px);
        opacity: 0.9;
        pointer-events: none;
        user-select: none;
        padding: 6px 12px 12px;
    }
    .vtrts-locked__table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .vtrts-locked__table th {
        text-align: left;
        font-weight: 600;
        color: #50575e;
        padding: 8px 10px;
        border-bottom: 1px solid #e2e4e7;
    }
    .vtrts-locked__table td {
        padding: 9px 10px;
        border-bottom: 1px solid #f0f0f1;
        color: #1d2327;
    }
    .vtrts-locked__flag {
        display: inline-block;
        vertical-align: middle;
        margin-right: 8px;
    }
    .vtrts-locked__flag img { vertical-align: middle; border-radius: 2px; }
    .vtrts-locked__overlay {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 20px;
        background: linear-gradient(180deg, rgba(255,255,255,0.12) 0%, rgba(255,255,255,0.55) 45%, rgba(255,255,255,0.75) 100%);
    }
    .vtrts-locked__lock {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: #2271b1;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        box-shadow: 0 6px 16px rgba(34,113,177,0.32), 0 0 0 6px rgba(255,255,255,0.7);
    }
    .vtrts-locked__headline {
        font-size: 16px;
        font-weight: 700;
        color: #1d2327;
        margin-bottom: 6px;
        max-width: 340px;
        background: rgba(255,255,255,0.85);
        padding: 4px 12px;
        border-radius: 6px;
    }
    .vtrts-locked__subline {
        font-size: 13px;
        line-height: 1.55;
        color: #3c434a;
        max-width: 340px;
        margin-bottom: 16px;
        background: rgba(255,255,255,0.85);
        padding: 4px 12px;
        border-radius: 6px;
    }
    .vtrts-locked__btn {
        display: inline-block;
        background: #2271b1;
        color: #fff !important;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        padding: 10px 22px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(34,113,177,0.3);
        transition: transform .15s ease, background .15s ease, box-shadow .15s ease;
    }
    .vtrts-locked__btn:hover {
        background: #135e96;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(19,94,150,0.4);
    }

    .swal2-content {
        font-size: 18px;
        text-aight: center !important;
    }

    .swal-noscroll h2 {
        display: none
    }

    .swal2-modal {
        margin: auto !important;
        top: 50% !important;
        left: 50% !important;
        transform: translate(-50%, -50%) !important;
        position: fixed !important;
        text-aight: center !important;

    }

    .swal2-modal {
        width: 800px !important;
        max-width: 95%;
        padding: 10px;
        margin: 0 auto;
        /* يحاول يوسّط بالعرض */

    }

    .swal2-container {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
</style>


<script language="javascript" type="text/javascript">
    function imgFlagError(image) {
        image.onerror = "";
        image.src = "<?php echo plugins_url('images/flags/noFlag.png', AHCFREE_PLUGIN_MAIN_FILE) ?>";
        return true;
    }

    // Header clock: the site's time zone (the one all stats use), not the
    // browser's. Falls back to the browser clock if the zone is unknown.
    (function () {
        var tz = <?php echo wp_json_encode($custom_timezone_string); ?>;
        var dateFmt, timeFmt;
        try {
            dateFmt = new Intl.DateTimeFormat('en-GB', { timeZone: tz, weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
            timeFmt = new Intl.DateTimeFormat('en-GB', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
        } catch (e) {
            dateFmt = new Intl.DateTimeFormat('en-GB', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
            timeFmt = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
        }
        function tick() {
            var now = new Date();
            var t = document.getElementById('ahcfree_currenttime');
            var d = document.getElementById('ahcfree_currentdate');
            if (t) t.textContent = timeFmt.format(now);
            if (d) d.textContent = dateFmt.format(now);
        }
        setInterval(tick, 1000);
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', tick); else tick();
    })();
</script>



<div class="ahc_main_container">
    <!-- Top note in admin page -->

    <?php
    // Show the newsletter banner only if this user hasn't dismissed it.
    $ahcfree_sub_dismissed = get_user_meta(get_current_user_id(), 'ahcfree_subscribe_dismissed', true);

    // Pre-fill with the logged-in admin's email; fall back to the site admin email.
    $ahcfree_admin_email = '';
    if (function_exists('wp_get_current_user')) {
        $ahcfree_current_user = wp_get_current_user();
        if ($ahcfree_current_user && !empty($ahcfree_current_user->user_email)) {
            $ahcfree_admin_email = $ahcfree_current_user->user_email;
        }
    }
    if ($ahcfree_admin_email === '') {
        $ahcfree_admin_email = get_option('admin_email', '');
    }

    if ($ahcfree_sub_dismissed !== '1') :
    ?>
    <div class="row">
        <div class="col-lg-12">
            <br />
            <div id="vtrts_subscribe" role="region" aria-label="Newsletter">
                <div class="vtrts-sub__inner">
                    <div class="vtrts-sub__left">
                        <div class="vtrts-sub__icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M3 7l9 6 9-6" stroke="#2271b1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                <rect x="3" y="5" width="18" height="14" rx="2.5" stroke="#2271b1" stroke-width="2" />
                            </svg>
                        </div>
                        <div class="vtrts-sub__copy">
                            <div class="vtrts-sub__title">Stay in the loop</div>
                            <div class="vtrts-sub__text">
                                Get new releases, helpful tips, and the occasional
                                <strong>discount coupon</strong> by email. That&rsquo;s it &mdash; no spam.
                            </div>
                        </div>
                    </div>

                    <div class="vtrts-sub__actions">
                        <input type="email" id="ahc_admin_email" placeholder="you@example.com"
                            value="<?php echo esc_attr($ahcfree_admin_email); ?>">
                        <button type="button" class="vtrts-sub__btn"
                            onclick="vtrts_open_subscribe_link('<?php echo esc_js($ahcfree_admin_email); ?>')">
                            Subscribe
                        </button>
                        <button type="button" class="vtrts-sub__dismiss" onclick="vtrts_dismiss_notice()">
                            No thanks
                        </button>
                    </div>
                </div>
            </div>

            <style>
                #vtrts_subscribe {
                    position: relative;
                    margin: 5px 0 15px;
                    padding: 16px 20px;
                    border: 1px solid #dcdcde;
                    border-left: 4px solid #2271b1;
                    border-radius: 8px;
                    background: #fff;
                    box-shadow: 0 1px 2px rgba(0,0,0,0.04);
                }
                .vtrts-sub__inner {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 20px;
                    flex-wrap: wrap;
                }
                .vtrts-sub__left {
                    display: flex;
                    align-items: flex-start;
                    gap: 13px;
                    flex: 1 1 360px;
                    min-width: 260px;
                }
                .vtrts-sub__icon {
                    flex: 0 0 auto;
                    width: 38px;
                    height: 38px;
                    border-radius: 8px;
                    background: rgba(34,113,177,0.08);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin-top: 1px;
                }
                .vtrts-sub__title {
                    font-size: 15px;
                    font-weight: 600;
                    color: #1d2327;
                    line-height: 1.3;
                    margin-bottom: 3px;
                }
                .vtrts-sub__text {
                    font-size: 13px;
                    line-height: 1.5;
                    color: #50575e;
                }
                .vtrts-sub__text strong { color: #1d2327; }
                .vtrts-sub__actions {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    flex: 0 0 auto;
                    flex-wrap: wrap;
                }
                .vtrts-sub__actions input {
                    padding: 7px 11px;
                    border: 1px solid #8c8f94;
                    border-radius: 5px;
                    font-size: 13px;
                    width: 190px;
                    max-width: 100%;
                    background: #fff;
                    color: #2c3338;
                    box-sizing: border-box;
                    transition: border-color .15s ease, box-shadow .15s ease;
                }
                .vtrts-sub__actions input:focus {
                    outline: none;
                    border-color: #2271b1;
                    box-shadow: 0 0 0 1px #2271b1;
                }
                .vtrts-sub__btn {
                    padding: 7px 16px;
                    border: 1px solid #2271b1;
                    border-radius: 5px;
                    background: #2271b1;
                    color: #fff;
                    font-size: 13px;
                    font-weight: 600;
                    cursor: pointer;
                    white-space: nowrap;
                    transition: background .15s ease, border-color .15s ease;
                }
                .vtrts-sub__btn:hover { background: #135e96; border-color: #135e96; }
                .vtrts-sub__dismiss {
                    padding: 7px 10px;
                    border: none;
                    background: none;
                    color: #787c82;
                    font-size: 13px;
                    cursor: pointer;
                    text-decoration: underline;
                    transition: color .15s ease;
                }
                .vtrts-sub__dismiss:hover { color: #50575e; }

                @media (max-width: 600px) {
                    .vtrts-sub__actions { flex: 1 1 100%; }
                    .vtrts-sub__actions input { flex: 1 1 auto; width: auto; }
                }
            </style>

            <script>
                function vtrts_dismiss_notice() {
                    var notice = document.getElementById("vtrts_subscribe");
                    if (notice) {
                        notice.style.transition = "opacity .2s ease";
                        notice.style.opacity = "0";
                        setTimeout(function () { notice.style.display = "none"; }, 200);
                    }
                    try {
                        jQuery.post(ajaxurl, {
                            action: "ahcfree_dismiss_subscribe_notice",
                            nonce: "<?php echo esc_js(wp_create_nonce('ahcfree_subscribe_nonce')); ?>"
                        });
                    } catch (e) {}
                }

                function vtrts_open_subscribe_link(defaultEmail) {
                    var emailInput = document.getElementById("ahc_admin_email");
                    var adminEmail = emailInput ? emailInput.value : defaultEmail;

                    if (!adminEmail || !vtrts_isValidEmail(adminEmail)) {
                        alert('Please enter a valid email address.');
                        if (emailInput) { emailInput.focus(); }
                        return;
                    }

                    window.open('https://www.wp-buy.com/vtrts-subscribe/?email=' + encodeURIComponent(adminEmail), '_blank');
                }

                function vtrts_isValidEmail(email) {
                    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    return emailRegex.test(email);
                }
            </script>
        </div>
    </div>
    <?php endif; ?>

    <!-- Header Name and Timezone -->

    <div class="ahcfree-hdr">
        <div class="ahcfree-hdr-brand">
            <span class="ahcfree-hdr-logo">
                <img src="<?php echo esc_url(plugins_url('images/logo.png', AHCFREE_PLUGIN_MAIN_FILE)); ?>" alt="">
            </span>
            <div class="ahcfree-hdr-text">
                <h1 class="ahcfree-hdr-title">Visitor Traffic Real Time Statistics <span class="ahcfree-hdr-badge">FREE</span></h1>
                <p class="ahcfree-hdr-sub"><span class="ahcfree-hdr-dot" aria-hidden="true"></span><?php echo esc_html(wp_parse_url(home_url(), PHP_URL_HOST)); ?> &middot; Live statistics</p>
            </div>
        </div>
        <div class="ahcfree-hdr-side">
            <div class="ahcfree-hdr-clock" title="Site time (<?php echo esc_attr($custom_timezone_string); ?>) &mdash; all statistics use this time zone">
                <span id="ahcfree_currenttime"></span>
                <span class="d"><span id="ahcfree_currentdate"></span> &middot; <?php echo esc_html($custom_timezone_string); ?></span>
            </div>
            <a class="ahcfree-hdr-upgrade" target="_blank" rel="noopener" href="https://www.wp-buy.com/product/visitors-traffic-real-time-statistics-pro/?attribute_license=Single%20License%2029$&header=true">
                <span class="dashicons dashicons-star-filled" aria-hidden="true"></span>Upgrade to PRO
            </a>
            <?php if (current_user_can('manage_options')) { ?>
                <a class="ahcfree-hdr-btn" href="<?php echo esc_url(admin_url('admin.php?page=ahc_hits_counter_settings')); ?>" title="Settings" aria-label="Settings">
                    <span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>
                </a>
            <?php } ?>
        </div>
    </div>

    <?php
    // ===== Geolocation setup notice =====
    // If the local GeoIP database has not been downloaded yet, invite the admin
    // to finish the one-click setup instead of silently relying on WP-Cron
    // (which may be disabled on some hosts).
    if (
        current_user_can('manage_options')
        && function_exists('ahcfree_geoip_db_exists')
        && get_option('ahcfree_geoip_enabled', '1') == '1'
        && !ahcfree_geoip_db_exists()
    ) {
        $ahcfree_setup_url = wp_nonce_url(
            admin_url('admin-post.php?action=ahcfree_geoip_download'),
            'ahcfree_geoip_download_action',
            'ahcfree_geoip_download_nonce'
        );
    ?>
    <div class="ahcfree-setup-notice">
        <div class="ahcfree-setup-notice__icon">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 110-5 2.5 2.5 0 010 5z" fill="#ffffff"/>
            </svg>
        </div>
        <div class="ahcfree-setup-notice__body">
            <div class="ahcfree-setup-notice__title">One quick step to finish setup</div>
            <div class="ahcfree-setup-notice__text">
                To show your visitors&rsquo; country, region and city, the local geolocation
                database needs to be downloaded once. It updates automatically every month afterwards.
            </div>
        </div>
        <a class="ahcfree-setup-notice__btn" href="<?php echo esc_url($ahcfree_setup_url); ?>">
            Complete setup
        </a>
    </div>
    <style>
        .ahcfree-setup-notice {
            display: flex;
            align-items: center;
            gap: 16px;
            margin: 0 0 22px;
            padding: 18px 22px;
            border-radius: 12px;
            background: linear-gradient(135deg, #2271b1 0%, #135e96 100%);
            box-shadow: 0 6px 18px rgba(19, 94, 150, 0.25);
            color: #fff;
            flex-wrap: wrap;
        }
        .ahcfree-setup-notice__icon {
            flex: 0 0 auto;
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.18);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .ahcfree-setup-notice__body {
            flex: 1 1 320px;
            min-width: 240px;
        }
        .ahcfree-setup-notice__title {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 4px;
            line-height: 1.3;
        }
        .ahcfree-setup-notice__text {
            font-size: 13.5px;
            line-height: 1.6;
            opacity: 0.95;
        }
        .ahcfree-setup-notice__btn {
            flex: 0 0 auto;
            display: inline-block;
            background: #fff;
            color: #135e96 !important;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            padding: 11px 22px;
            border-radius: 8px;
            transition: transform .15s ease, box-shadow .15s ease;
            white-space: nowrap;
        }
        .ahcfree-setup-notice__btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
        }
    </style>
    <?php
    }
    ?>

    <!-- Top 4 boxes in admin page -->

    <?php
    // ===== Modern Dashboard Boxes Data =====
    // Independently fetch data directly (the $ahc_sum_stat var is defined later in this file)
    $ahcfree_box_today     = ahcfree_get_visitors_visits_in_period('today');
    // Compared with yesterday up to the same time of day (a full yesterday vs.
    // today-so-far showed a red arrow almost all day).
    $ahcfree_box_yesterday = ahcfree_get_visitors_visits_in_period('yesterday_so_far');

    $ahcfree_today_visitors     = isset($ahcfree_box_today['visitors'])     ? (int) $ahcfree_box_today['visitors']     : 0;
    $ahcfree_today_visits       = isset($ahcfree_box_today['visits'])       ? (int) $ahcfree_box_today['visits']       : 0;
    $ahcfree_yesterday_visitors = isset($ahcfree_box_yesterday['visitors']) ? (int) $ahcfree_box_yesterday['visitors'] : 0;
    $ahcfree_yesterday_visits   = isset($ahcfree_box_yesterday['visits'])   ? (int) $ahcfree_box_yesterday['visits']   : 0;

    // All-time search engine totals
    $ahcfree_alltime_se = ahcfree_get_hits_search_engines_referers('alltime');
    $ahcfree_total_search = 0;
    if (is_array($ahcfree_alltime_se)) {
        foreach ($ahcfree_alltime_se as $v) { $ahcfree_total_search += (int) $v; }
    }
    // Today's search engine count (for the "+N today" badge)
    $ahcfree_today_se = ahcfree_get_hits_search_engines_referers('today');
    $ahcfree_today_search = 0;
    if (is_array($ahcfree_today_se)) {
        foreach ($ahcfree_today_se as $v) { $ahcfree_today_search += (int) $v; }
    }

    // 7 days breakdown for sparklines
    $ahcfree_last_7_days = ahcfree_get_last_7_days_data();
    $ahcfree_visitors_sparkline = array_map(function ($d) { return $d['visitors']; }, $ahcfree_last_7_days);
    $ahcfree_visits_sparkline   = array_map(function ($d) { return $d['visits']; },   $ahcfree_last_7_days);

    // 8.18: the free version shows the live number of visitors online;
    // who they are (the "Online Now" list) stays a Pro feature.
    global $wpdb;
    $ahcfree_online_count = ahcfree_get_online_count();

    // 8.18: first run (no visit recorded yet) - tell the new user that tracking
    // is already on and how to see the first visit, instead of empty charts only.
    $ahcfree_all_time = ahcfree_get_visitors_visits_in_period('total');
    if ((int) $ahcfree_all_time['visits'] === 0) :
        $ahcfree_excl = trim((string) get_option('ahcproExcludeRoles'));
    ?>
    <div class="ahcfree-start">
        <div class="ahcfree-start-head">
            <span class="ahcfree-start-ok"><span class="dashicons dashicons-yes" aria-hidden="true"></span></span>
            <div>
                <div class="ahcfree-start-title">Tracking is on</div>
                <div class="ahcfree-start-sub">No visits recorded yet. New visits show up on this page within seconds; just reload it.</div>
            </div>
        </div>
        <ol class="ahcfree-start-steps">
            <li><b>See your first visit:</b> open <a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener">your site</a> in a private window, then reload this page.</li>
            <li><b>Keep your own visits out</b> (optional): <?php echo $ahcfree_excl !== '' ? 'excluded roles: ' . esc_html(str_replace(',', ', ', $ahcfree_excl)) . '. Change this in' : 'exclude your role or IP address in'; ?> <a href="<?php echo esc_url(admin_url('admin.php?page=ahc_hits_counter_settings#ahcfree-set-exclusions')); ?>">Settings &rsaquo; Tracking exclusions</a>.</li>
            <li><b>Show visitors on your site</b> (optional): add a shortcode such as <code>[ahc_today_visitors]</code>, see <a href="<?php echo esc_url(admin_url('admin.php?page=ahc_hits_counter_help')); ?>">Help &amp; shortcodes</a>.</li>
        </ol>
    </div>
    <?php endif; ?>

    <div class="row ahcfree-modern-boxes">
        <!-- Box 1: Online Users (live number; the visitor list is a Pro feature) -->
        <div class="col-lg-3 col-md-6">
            <div class="ahcfree-mbox ahcfree-online-trigger" data-color="purple" id="ahcfree_online_box" role="button"
                tabindex="0" aria-haspopup="dialog" aria-controls="ahcfree_online_modal" title="Show visitors online now">
                <div class="ahcfree-mbox-head">
                    <span class="ahcfree-mbox-title"><span class="ahcfree-mbox-dot"></span> Online Users</span>
                    <span class="ahcfree-mbox-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a8 8 0 0 1 16 0v1"/></svg>
                    </span>
                </div>
                <div class="ahcfree-mbox-value" id="ahcfree_online_count"><?php echo (int) $ahcfree_online_count; ?></div>
                <div class="ahcfree-mbox-meta">
                    <span class="ahcfree-mbox-badge <?php echo $ahcfree_online_count > 0 ? 'ahcfree-mbox-badge-up' : 'ahcfree-mbox-badge-neutral'; ?>" id="ahcfree_online_badge"><?php echo $ahcfree_online_count > 0 ? '&#9679; Active' : '&mdash; Idle'; ?></span>
                    <span class="ahcfree-mbox-sub">Live</span>
                    <span class="ahcfree-online-view">View visitors &rsaquo;</span>
                </div>
                <div class="ahcfree-mbox-spark" data-spark="online"></div>
            </div>
        </div>

        <!-- Box 2: Today's Visitors -->
        <div class="col-lg-3 col-md-6">
            <div class="ahcfree-mbox" data-color="orange">
                <div class="ahcfree-mbox-head">
                    <span class="ahcfree-mbox-title"><span class="ahcfree-mbox-dot"></span> Today's Visitors</span>
                    <span class="ahcfree-mbox-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 17 9 11 13 15 21 7"/><polyline points="14 7 21 7 21 14"/></svg>
                    </span>
                </div>
                <div class="ahcfree-mbox-value" id="today_visitors_box"><?php echo ahcfree_NumFormat($ahcfree_today_visitors); ?></div>
                <div class="ahcfree-mbox-meta">
                    <?php echo ahcfree_change_badge($ahcfree_today_visitors, $ahcfree_yesterday_visitors); ?>
                    <span class="ahcfree-mbox-sub" title="Yesterday up to the same time of day">vs. same time yesterday (<?php echo ahcfree_NumFormat($ahcfree_yesterday_visitors); ?>)</span>
                </div>
                <div class="ahcfree-mbox-spark" data-spark="points" data-points="<?php echo esc_attr(implode(',', array_map('intval', $ahcfree_visitors_sparkline))); ?>"></div>
            </div>
        </div>

        <!-- Box 3: Today's Page Views -->
        <div class="col-lg-3 col-md-6">
            <div class="ahcfree-mbox" data-color="blue">
                <div class="ahcfree-mbox-head">
                    <span class="ahcfree-mbox-title"><span class="ahcfree-mbox-dot"></span> Today's Page Views</span>
                    <span class="ahcfree-mbox-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    </span>
                </div>
                <div class="ahcfree-mbox-value" id="today_visits_box"><?php echo ahcfree_NumFormat($ahcfree_today_visits); ?></div>
                <div class="ahcfree-mbox-meta">
                    <?php echo ahcfree_change_badge($ahcfree_today_visits, $ahcfree_yesterday_visits); ?>
                    <span class="ahcfree-mbox-sub" title="Yesterday up to the same time of day">vs. same time yesterday (<?php echo ahcfree_NumFormat($ahcfree_yesterday_visits); ?>)</span>
                </div>
                <div class="ahcfree-mbox-spark" data-spark="points" data-points="<?php echo esc_attr(implode(',', array_map('intval', $ahcfree_visits_sparkline))); ?>"></div>
            </div>
        </div>

        <!-- Box 4: Search Engine Visits (all time) -->
        <div class="col-lg-3 col-md-6">
            <div class="ahcfree-mbox" data-color="green">
                <div class="ahcfree-mbox-head">
                    <span class="ahcfree-mbox-title"><span class="ahcfree-mbox-dot"></span> Search Engine Visits</span>
                    <span class="ahcfree-mbox-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </span>
                </div>
                <div class="ahcfree-mbox-value" id="today_search_box"><?php echo ahcfree_NumFormat($ahcfree_total_search); ?></div>
                <div class="ahcfree-mbox-meta">
                    <?php if ($ahcfree_today_search > 0) : ?>
                        <span class="ahcfree-mbox-badge ahcfree-mbox-badge-up">&#8593; +<?php echo ahcfree_NumFormat($ahcfree_today_search); ?> today</span>
                    <?php else : ?>
                        <span class="ahcfree-mbox-badge ahcfree-mbox-badge-neutral">&mdash; 0 today</span>
                    <?php endif; ?>
                    <span class="ahcfree-mbox-sub">All time</span>
                </div>
                <div class="ahcfree-mbox-spark" data-spark="search" data-total="<?php echo (int) $ahcfree_total_search; ?>" data-today="<?php echo (int) $ahcfree_today_search; ?>"></div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            // Tiny SVG sparkline renderer (same as the Pro dashboard).
            function drawSpark(el, points, color) {
                if (!points || points.length < 2) {
                    el.innerHTML = '';
                    return;
                }
                var w = 200, h = 36, pad = 2;
                var max = Math.max.apply(null, points);
                var min = Math.min.apply(null, points);
                if (max === min) max = min + 1;
                var step = (w - pad * 2) / (points.length - 1);
                var coords = points.map(function (v, i) {
                    return [pad + i * step, h - pad - ((v - min) / (max - min)) * (h - pad * 2)];
                });
                var line = coords.map(function (p, i) {
                    return (i === 0 ? 'M' : 'L') + p[0].toFixed(1) + ',' + p[1].toFixed(1);
                }).join(' ');
                var area = line + ' L' + coords[coords.length - 1][0].toFixed(1) + ',' + h + ' L' + coords[0][0].toFixed(1) + ',' + h + ' Z';
                var last = coords[coords.length - 1];
                var gradId = 'ahcfg_' + Math.random().toString(36).substr(2, 5);
                el.innerHTML =
                    '<svg viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="none">' +
                    '<defs><linearGradient id="' + gradId + '" x1="0" x2="0" y1="0" y2="1">' +
                    '<stop offset="0%" stop-color="' + color + '" stop-opacity="0.25"/>' +
                    '<stop offset="100%" stop-color="' + color + '" stop-opacity="0"/>' +
                    '</linearGradient></defs>' +
                    '<path d="' + area + '" fill="url(#' + gradId + ')"/>' +
                    '<path d="' + line + '" fill="none" stroke="' + color + '" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>' +
                    '<circle cx="' + last[0].toFixed(1) + '" cy="' + last[1].toFixed(1) + '" r="2.5" fill="' + color + '"/>' +
                    '</svg>';
            }

            // Shared with the Online Users box (redrawn on every live refresh).
            window.ahcfreeDrawSpark = drawSpark;

            var colors = { purple: '#7c3aed', orange: '#f59e0b', blue: '#0ea5e9', green: '#1D9E75' };

            function render() {
                document.querySelectorAll('.ahcfree-mbox-spark').forEach(function (el) {
                    var box = el.closest('.ahcfree-mbox');
                    var color = colors[box.getAttribute('data-color')] || '#667085';
                    var type = el.getAttribute('data-spark');
                    if (type === 'points') {
                        var raw = el.getAttribute('data-points') || '';
                        drawSpark(el, raw ? raw.split(',').map(function (n) { return parseFloat(n) || 0; }) : [], color);
                    } else if (type === 'search') {
                        // Smooth ascent from (total - today) to total.
                        var total = parseInt(el.getAttribute('data-total') || '0', 10) || 0;
                        var today = parseInt(el.getAttribute('data-today') || '0', 10) || 0;
                        if (total > 0) {
                            var start = Math.max(0, total - today), pts = [];
                            for (var i = 0; i < 7; i++) { pts.push(start + today * (i / 6)); }
                            drawSpark(el, pts, color);
                        }
                    }
                });
            }

            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', render); else render();
        })();
    </script>

    <!-- "Online Now" window: real count, locked visitor list (Pro feature).
         The rows are an illustrative, blurred SAMPLE - never real visitors,
         because a blur can be removed in the browser. -->
    <div class="ahcfree-om-overlay" id="ahcfree_online_modal" hidden
        data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
        data-nonce="<?php echo esc_attr(wp_create_nonce('ahcfree_ajax_nonce')); ?>">
        <div class="ahcfree-om-dialog" role="dialog" aria-modal="true" aria-labelledby="ahcfree_om_title">
            <div class="ahcfree-om-head">
                <div class="ahcfree-om-head-text">
                    <h2 class="ahcfree-om-title" id="ahcfree_om_title">
                        <span class="ahcfree-om-live" aria-hidden="true"></span>
                        Online Now
                        <span class="ahcfree-om-count" id="ahcfree_om_count"><?php echo (int) $ahcfree_online_count; ?> <?php echo $ahcfree_online_count === 1 ? 'visitor' : 'visitors'; ?></span>
                    </h2>
                    <div class="ahcfree-om-sub">Visitors active in the last 5 minutes</div>
                </div>
                <button type="button" class="ahcfree-om-x" data-ahcfree-om-close aria-label="Close">&times;</button>
            </div>
            <div class="ahcfree-om-body">
                <div class="ahcfree-om-locked">
                    <table class="ahcfree-om-table" aria-hidden="true">
                        <thead>
                            <tr><th>Visitor</th><th>Viewing now</th><th>Device</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $ahcfree_om_sample = array(
                                array('us', '203.0.113.24', 'New York, United States', 'Pricing', '/pricing/', 'Chrome · Windows', 'Active'),
                                array('gb', '198.51.100.7', 'London, United Kingdom', 'Documentation', '/docs/getting-started/', 'Safari · iPhone', 'Active'),
                                array('de', '192.0.2.181', 'Berlin, Germany', 'Home', '/', 'Firefox · Linux', 'Idle 1 min'),
                                array('in', '203.0.113.90', 'Mumbai, India', 'Contact Us', '/contact/', 'Chrome · Android', 'Active'),
                                array('ca', '198.51.100.44', 'Toronto, Canada', 'Features', '/features/', 'Edge · Windows', 'Idle 3 min'),
                            );
                            foreach ($ahcfree_om_sample as $s) : ?>
                                <tr>
                                    <td><span class="ahcfree-om-line"><img src="<?php echo esc_url(plugins_url('images/flags/' . $s[0] . '.png', AHCFREE_PLUGIN_MAIN_FILE)); ?>" width="20" alt=""><span><?php echo esc_html($s[1]); ?></span><span class="ahcfree-om-place"><?php echo esc_html($s[2]); ?></span></span></td>
                                    <td><span class="ahcfree-om-line"><span class="ahcfree-om-page"><?php echo esc_html($s[3]); ?></span><span class="ahcfree-om-place"><?php echo esc_html($s[4]); ?></span></span></td>
                                    <td><?php echo esc_html($s[5]); ?></td>
                                    <td><span class="ahcfree-om-status <?php echo $s[6] === 'Active' ? 'is-active' : 'is-idle'; ?>"><?php echo esc_html($s[6]); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="ahcfree-om-lock">
                        <span class="ahcfree-om-lock-icon"><span class="dashicons dashicons-lock" aria-hidden="true"></span></span>
                        <div class="ahcfree-om-lock-title">See who is on your site right now</div>
                        <div class="ahcfree-om-lock-text">Pro shows every visitor online: location, the page they are reading, device and whether they are active &mdash; updated every few seconds.</div>
                        <a class="ahcfree-om-lock-btn" target="_blank" rel="noopener" href="https://www.wp-buy.com/product/visitors-traffic-real-time-statistics-pro/?attribute_license=Single%20License%2029$&online=true">Unlock with Pro</a>
                    </div>
                </div>
            </div>
            <div class="ahcfree-om-foot">
                <span class="ahcfree-om-note">The number of visitors online is free and updates automatically.</span>
                <button type="button" class="button button-primary" data-ahcfree-om-close>Close</button>
            </div>
        </div>
    </div>

    <!-- 8.18: upgrade invitation (replaces the old SweetAlert popup). Shown once
         per session after a few seconds, when the site has some traffic today;
         "Don't show again" hides it for good in this browser. -->
    <?php $ahcfree_up_url = 'https://www.wp-buy.com/product/visitors-traffic-real-time-statistics-pro/?popup=1'; ?>
    <div class="ahcfree-up-overlay" id="ahcfree_upgrade_modal" hidden>
        <div class="ahcfree-up-dialog" role="dialog" aria-modal="true" aria-labelledby="ahcfree_up_title">
            <button type="button" class="ahcfree-up-x" data-ahcfree-up="later" aria-label="Close">&times;</button>
            <div class="ahcfree-up-hero">
                <span class="ahcfree-up-badge"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> Visitor Traffic PRO</span>
                <h2 class="ahcfree-up-title" id="ahcfree_up_title">Turn your traffic into marketing decisions</h2>
                <p class="ahcfree-up-lead">You already know <b>how many</b> people visit. PRO shows <b>who they are, where they come from and what they do</b>, so you can put your time and ad budget where it actually works.</p>
            </div>
            <div class="ahcfree-up-body">
                <ul class="ahcfree-up-features">
                    <li><span class="ahcfree-up-ico dashicons dashicons-megaphone" aria-hidden="true"></span><div><b>Every traffic source, with history</b><span>See which campaigns, social posts and referring sites really bring visitors, and double down on the winners.</span></div></li>
                    <li><span class="ahcfree-up-ico dashicons dashicons-location-alt" aria-hidden="true"></span><div><b>Country &amp; city insights</b><span>Find your strongest markets and target ads, language and content at the regions that visit most.</span></div></li>
                    <li><span class="ahcfree-up-ico dashicons dashicons-randomize" aria-hidden="true"></span><div><b>Visitor journeys</b><span>Follow the path each visitor takes through your pages, and spot where they leave before converting.</span></div></li>
                    <li><span class="ahcfree-up-ico dashicons dashicons-chart-area" aria-hidden="true"></span><div><b>Per-page performance</b><span>Views, visitors, time on page and sources for every post, so you know which content to promote.</span></div></li>
                    <li><span class="ahcfree-up-ico dashicons dashicons-visibility" aria-hidden="true"></span><div><b>Live visitors, in real time</b><span>Watch who is on your site right now and what they are reading, ideal during launches and campaigns.</span></div></li>
                    <li><span class="ahcfree-up-ico dashicons dashicons-clock" aria-hidden="true"></span><div><b>Engagement &amp; visit duration</b><span>See how long people really stay, and separate interested readers from quick bounces.</span></div></li>
                </ul>
                <div class="ahcfree-up-trust">
                    <span><span class="ahcfree-up-stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</span> 4.9/5 from 458 reviews</span>
                    <span><span class="dashicons dashicons-shield" aria-hidden="true"></span> 30-day money-back guarantee</span>
                    <span><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> One-time payment, lifetime license</span>
                </div>
            </div>
            <div class="ahcfree-up-foot">
                <a class="ahcfree-up-cta" href="<?php echo esc_url($ahcfree_up_url); ?>" target="_blank" rel="noopener" data-ahcfree-up="go">Upgrade to PRO <span aria-hidden="true">&rarr;</span></a>
                <a class="ahcfree-up-compare" href="<?php echo esc_url($ahcfree_up_url); ?>" target="_blank" rel="noopener">Compare Free vs PRO</a>
                <span class="ahcfree-up-spacer"></span>
                <button type="button" class="ahcfree-up-link" data-ahcfree-up="later">Maybe later</button>
                <button type="button" class="ahcfree-up-link" data-ahcfree-up="never">Don&rsquo;t show again</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var modal = document.getElementById('ahcfree_upgrade_modal');
            if (!modal) return;
            document.body.appendChild(modal);
            function store(kind, key, val) {
                try { return val === undefined ? window[kind].getItem(key) : window[kind].setItem(key, val); } catch (e) { return null; }
            }
            function close() {
                modal.hidden = true;
                document.documentElement.style.overflow = '';
            }
            modal.addEventListener('click', function (e) {
                var b = e.target.closest('[data-ahcfree-up]');
                if (e.target === modal) { close(); return; }
                if (!b) return;
                var act = b.getAttribute('data-ahcfree-up');
                if (act === 'never' || act === 'go') store('localStorage', 'ahcfreemsg', '1');
                close();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !modal.hidden) close();
            });
            // Called from the dashboard after load (see below the page markup).
            window.ahcfreeMaybeShowUpgrade = function () {
                if (store('localStorage', 'ahcfreemsg') || store('sessionStorage', 'ahcfreemsg_seen')) return;
                var el = document.getElementById('today_visitors_box');
                var today = el ? parseInt(el.textContent.replace(/[^0-9]/g, ''), 10) || 0 : 0;
                if (today <= 5) return;
                setTimeout(function () {
                    var other = document.querySelector('.ahcfree-om-overlay:not([hidden])');
                    if (other) return; // never on top of another window
                    store('sessionStorage', 'ahcfreemsg_seen', '1');
                    modal.hidden = false;
                    document.documentElement.style.overflow = 'hidden';
                    var cta = modal.querySelector('.ahcfree-up-cta');
                    if (cta) cta.focus();
                }, 5000);
            };
        })();
    </script>

    <script>
        (function () {
            var modal = document.getElementById('ahcfree_online_modal');
            var box = document.getElementById('ahcfree_online_box');
            if (!modal || !box) return;
            // Keep the fixed window out of the box (its hover transform would move it).
            document.body.appendChild(modal);
            var lastFocus = null;

            function open() {
                lastFocus = document.activeElement;
                modal.hidden = false;
                document.documentElement.style.overflow = 'hidden';
                var x = modal.querySelector('.ahcfree-om-x');
                if (x) x.focus();
            }
            function close() {
                modal.hidden = true;
                document.documentElement.style.overflow = '';
                if (lastFocus && lastFocus.focus) lastFocus.focus();
            }

            box.addEventListener('click', open);
            box.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); }
            });
            modal.addEventListener('click', function (e) {
                if (e.target === modal || e.target.closest('[data-ahcfree-om-close]')) close();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !modal.hidden) close();
            });

            // Live number: refresh every 30 seconds (count only).
            var history = [parseInt(document.getElementById('ahcfree_online_count').textContent, 10) || 0];
            function setCount(n) {
                document.getElementById('ahcfree_online_count').textContent = n;
                var badge = document.getElementById('ahcfree_online_badge');
                badge.className = 'ahcfree-mbox-badge ' + (n > 0 ? 'ahcfree-mbox-badge-up' : 'ahcfree-mbox-badge-neutral');
                badge.innerHTML = n > 0 ? '&#9679; Active' : '&mdash; Idle';
                document.getElementById('ahcfree_om_count').textContent = n + (n === 1 ? ' visitor' : ' visitors');
                history.push(n);
                if (history.length > 12) history.shift();
                if (window.ahcfreeDrawSpark) {
                    window.ahcfreeDrawSpark(box.querySelector('.ahcfree-mbox-spark'), history.length > 1 ? history : [n, n], '#7c3aed');
                }
            }
            setInterval(function () {
                if (document.hidden) return;
                var body = new URLSearchParams({ action: 'ahcfree_online_count', ahcfree_nonce: modal.getAttribute('data-nonce') });
                fetch(modal.getAttribute('data-ajax-url'), { method: 'POST', credentials: 'same-origin', body: body })
                    .then(function (r) { return r.json(); })
                    .then(function (res) { if (res && res.success) setCount(parseInt(res.count, 10) || 0); })
                    .catch(function () {});
            }, 30000);
            if (window.ahcfreeDrawSpark) {
                window.ahcfreeDrawSpark(box.querySelector('.ahcfree-mbox-spark'), [history[0], history[0]], '#7c3aed');
            }
        })();
    </script>



    <!-- Traffic Chart in admin page -->

    <?php
    // Range buttons (same look as the Pro dashboard). The values are the ones
    // the existing ahcfree_get_hits_by_custom_duration AJAX handler accepts.
    $ahcfree_tr_ranges = array(
        ''              => array('button' => AHCFREE_VISITORS_VISITS_LIMIT . ' days', 'label' => 'Last ' . AHCFREE_VISITORS_VISITS_LIMIT . ' days'),
        '7'             => array('button' => '7 days', 'label' => 'Last 7 days'),
        '30'            => array('button' => '30 days', 'label' => 'Last 30 days'),
        'current_month' => array('button' => 'This month', 'label' => 'This month'),
        'last_month'    => array('button' => 'Last month', 'label' => 'Last month'),
        '0'             => array('button' => 'All time', 'label' => 'Since installing the plugin'),
    );
    // The default period can itself be 7 or 30 days: don't show the same button twice.
    if (isset($ahcfree_tr_ranges[(string) AHCFREE_VISITORS_VISITS_LIMIT])) {
        unset($ahcfree_tr_ranges[(string) AHCFREE_VISITORS_VISITS_LIMIT]);
    }
    $summary_from_dt = isset($_POST['summary_from_dt']) ? ahc_free_sanitize_text_or_array_field($_POST['summary_from_dt']) : '';
    $summary_to_dt = isset($_POST['summary_to_dt']) ? ahc_free_sanitize_text_or_array_field($_POST['summary_to_dt']) : '';
    ?>
    <div class="row">
        <div class="col-lg-12">

            <div class="panel">
                <h2 class="box-heading has-subtitle" style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important">
                    Traffic Report
                    <span class="ahcfree-box-subtitle" id="ahcfree_tr_note"><?php echo esc_html($ahcfree_tr_ranges['']['label']); ?></span>
                </h2>
                <div class="hits_duration_select ahcfree-tr-bar">
                    <div class="ahcfree-tr-controls">
                        <div class="ahcfree-tr-seg" role="group" aria-label="Date range">
                            <?php foreach ($ahcfree_tr_ranges as $range_key => $range) { ?>
                                <button type="button" data-duration="<?php echo esc_attr($range_key); ?>" data-label="<?php echo esc_attr($range['label']); ?>"
                                    aria-pressed="<?php echo ((string) $range_key === '') ? 'true' : 'false'; ?>"><?php echo esc_html($range['button']); ?></button>
                            <?php } ?>
                            <button type="button" data-duration="range" data-label="Custom period" aria-pressed="false">Custom</button>
                        </div>

                        <?php // The original select stays (hidden) so the existing change handler and AJAX loading work unchanged. ?>
                        <select id="hits-duration" class="hits-duration" hidden aria-hidden="true" tabindex="-1" style="display:none">
                            <?php foreach ($ahcfree_tr_ranges as $range_key => $range) { ?>
                                <option value="<?php echo esc_attr($range_key); ?>"><?php echo esc_html($range['label']); ?></option>
                            <?php } ?>
                            <option value="range">Custom Period</option>
                        </select>

                        <span id="duration_area">
                            <input type="text" readonly="readonly" placeholder="From Date" class="ahc_clear" name="summary_from_dt" id="summary_from_dt" autocomplete="off" value="<?php echo esc_attr($summary_from_dt); ?>" />
                            <input type="text" readonly="readonly" placeholder="To Date" class="ahc_clear" name="summary_to_dt" id="summary_to_dt" autocomplete="off" value="<?php echo esc_attr($summary_to_dt); ?>" />
                        </span>
                    </div>
                    <div class="ahcfree-tr-legend" id="ahcfree_tr_legend">
                        <span><i class="ahcfree-tr-sw is-col" style="background:#2271b1"></i>Visitors <b data-tr-total="visitors">0</b></span>
                        <span><i class="ahcfree-tr-sw" style="background:#12b76a"></i>Page views <b data-tr-total="views">0</b></span>
                    </div>
                </div>
                <div class="panelcontent ahcfree-tr-chart" id="visitors_graph_stats" style="width:100% !important; overflow:hidden">
                    <canvas id="visitscount" style="height:320px; width:100% !important;"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Range buttons -> hidden select (existing handlers do the loading).
        jQuery(function ($) {
            $(document).on('click', '.ahcfree-tr-seg button', function () {
                var $b = $(this);
                $('.ahcfree-tr-seg button').attr('aria-pressed', 'false');
                $b.attr('aria-pressed', 'true');
                $('#ahcfree_tr_note').text($b.data('label'));
                $('#hits-duration').val(String($b.data('duration'))).trigger('change');
            });
        });
    </script>

    <!--  Visitors by Country map / Summary Statistics (same layout as Pro) -->

    <div class="row ahcfree-map-row" style="display:flex; flex-wrap:wrap;">
        <div class="col-lg-8" style="display:flex;">
            <div class="panel" style="width:100% !important; display:flex; flex-direction:column;">
                <h2 class="box-heading" style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important">
                    Visitors by Country
                </h2>
                <div class="panelcontent" style="width:100% !important; flex:1 1 auto; display:flex; flex-direction:column;">
                    <?php
                    echo ahcfree_render_country_map(array(
                        'range' => 'today',
                        'switcher' => true,
                        'lock_list' => true,
                    ));
                    ?>
                </div>
            </div>
        </div>
        <?php
        $ahc_sum_stat = ahcfree_get_summary_statistics();

        $ahcfree_today_v = (int) $ahc_sum_stat['today']['visitors'];
        $ahcfree_yday_v = (int) $ahc_sum_stat['yesterday']['visitors'];
        $ahcfree_30_v = (int) $ahc_sum_stat['month']['visitors'];

        // New = visitors whose very first visit falls in the period; the rest of
        // the period's visits are by people who had been here before.
        $ahcfree_new_30 = min($ahcfree_30_v, ahcfree_get_first_time_visitors(30));
        $ahcfree_new_today = min($ahcfree_today_v, ahcfree_get_first_time_visitors(1));
        $ahcfree_ret_30 = max(0, $ahcfree_30_v - $ahcfree_new_30);
        $ahcfree_new_pct = $ahcfree_30_v > 0 ? min(100, round($ahcfree_new_30 / $ahcfree_30_v * 100)) : 0;

        $ahcfree_pct = function ($part, $whole) {
            return $whole > 0 ? round($part / $whole * 100) . '%' : '—';
        };
        // Today so far vs. yesterday up to the same time (not the whole day).
        $ahcfree_yday_sofar = ahcfree_get_visitors_visits_in_period('yesterday_so_far');
        $ahcfree_yday_sofar_v = (int) $ahcfree_yday_sofar['visitors'];
        $ahcfree_chg = $ahcfree_yday_sofar_v > 0 ? round(($ahcfree_today_v - $ahcfree_yday_sofar_v) / $ahcfree_yday_sofar_v * 100) : null;
        ?>
        <div class="col-lg-4" style="display:flex;">
            <div class="panel" style="width:100% !important">
                <h2 class="box-heading" style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important">
                    <?php echo ahc_summary_statistics ?>
                    <span class="export_data">
                        <a href="#" class="dashicons dashicons-media-spreadsheet" title="Export to Excel"></a>
                    </span>
                </h2>
                <div class="panelcontent ahcfree-sum" style="width:100% !important">

                    <!-- Traffic -->
                    <div>
                        <h3>Traffic</h3>
                        <table width="100%" border="0" cellspacing="0" id="summary_statistics">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th><?php echo ahc_visitors ?></th>
                                    <th>Page Views</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><?php echo ahc_today ?></td>
                                    <td class="values">
                                        <span id="today_visitors"><?php echo ahcfree_NumFormat($ahcfree_today_v); ?></span><?php
                                        if ($ahcfree_chg !== null && $ahcfree_chg != 0) {
                                            echo '<span class="chg ' . ($ahcfree_chg > 0 ? 'up' : 'down') . '" title="vs. same time yesterday (' . (int) $ahcfree_yday_sofar_v . ')">' . ($ahcfree_chg > 0 ? '&#9650;' : '&#9660;') . abs($ahcfree_chg) . '%</span>';
                                        } ?>
                                    </td>
                                    <td class="values"><span id="today_visits"><?php echo ahcfree_NumFormat($ahc_sum_stat['today']['visits']); ?></span></td>
                                </tr>
                                <tr>
                                    <td><?php echo ahc_yesterday ?></td>
                                    <td class="values"><?php echo ahcfree_NumFormat($ahc_sum_stat['yesterday']['visitors']); ?></td>
                                    <td class="values"><?php echo ahcfree_NumFormat($ahc_sum_stat['yesterday']['visits']); ?></td>
                                </tr>
                                <tr>
                                    <td><?php echo ahc_this_week ?></td>
                                    <td class="values"><?php echo ahcfree_NumFormat($ahc_sum_stat['week']['visitors']); ?></td>
                                    <td class="values"><?php echo ahcfree_NumFormat($ahc_sum_stat['week']['visits']); ?></td>
                                </tr>
                                <tr>
                                    <td><?php echo ahc_this_month ?></td>
                                    <td class="values"><?php echo ahcfree_NumFormat($ahc_sum_stat['month']['visitors']); ?></td>
                                    <td class="values"><?php echo ahcfree_NumFormat($ahc_sum_stat['month']['visits']); ?></td>
                                </tr>
                                <tr>
                                    <td>This Year</td>
                                    <td class="values"><?php echo ahcfree_NumFormat($ahc_sum_stat['year']['visitors']); ?></td>
                                    <td class="values"><?php echo ahcfree_NumFormat($ahc_sum_stat['year']['visits']); ?></td>
                                </tr>
                                <tr class="is-total">
                                    <td><?php echo ahc_total ?></td>
                                    <td class="values"><?php echo ahcfree_NumFormat($ahc_sum_stat['total']['visitors']); ?></td>
                                    <td class="values"><?php echo ahcfree_NumFormat($ahc_sum_stat['total']['visits']); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- New vs returning -->
                    <div>
                        <h3>New vs returning <small>last 30 days</small></h3>
                        <div class="ahcfree-sum-split" role="img" aria-label="<?php echo esc_attr($ahcfree_new_pct . '% new visitors'); ?>"><i style="width:<?php echo (int) $ahcfree_new_pct; ?>%"></i></div>
                        <div class="ahcfree-sum-legend">
                            <div><span class="k" style="--c:#f79009">New visitors</span><span class="v"><?php echo ahcfree_NumFormat($ahcfree_new_30); ?><small><?php echo (int) $ahcfree_new_pct; ?>%</small></span></div>
                            <div><span class="k" style="--c:#2271b1">Returning visits</span><span class="v"><?php echo ahcfree_NumFormat($ahcfree_ret_30); ?><small><?php echo $ahcfree_30_v > 0 ? 100 - (int) $ahcfree_new_pct : 0; ?>%</small></span></div>
                        </div>
                        <?php if ($ahcfree_today_v > 0) : ?>
                            <div class="ahcfree-sum-note">Today: <b><?php echo ahcfree_NumFormat($ahcfree_new_today); ?></b> new of <?php echo ahcfree_NumFormat($ahcfree_today_v); ?> visitors (<?php echo esc_html($ahcfree_pct($ahcfree_new_today, $ahcfree_today_v)); ?>)</div>
                        <?php else : ?>
                            <div class="ahcfree-sum-note">No visitors yet today.</div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <div class="row ahcfree-eqrow" style="display:flex; flex-wrap:wrap;">
        <div class="col-lg-8 ahcfree-stack">
            <div class="panel" style="width:100% !important; display:flex; flex-direction:column;">
                <h2 class="box-heading"
                    style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important">
                    Recent visitors by IP<span class="search_data"><a href="#" class="dashicons dashicons-search"
                            title="Search"></a></span></h2>
                <div
                    class="search-panel <?php echo (isset($_POST['section']) && $_POST['section'] == "recent_visitor_by_ip") ? "open" : ''; ?>">
                    <form method="post" class="search_frm">

                        <?php
                        $r_from_dt = isset($_POST['r_from_dt']) ? ahc_free_sanitize_text_or_array_field($_POST['r_from_dt']) : '';
                        $r_to_dt = isset($_POST['r_to_dt']) ? ahc_free_sanitize_text_or_array_field($_POST['r_to_dt']) : '';
                        $ip_addr = isset($_POST['ip_addr']) ? ahc_free_sanitize_text_or_array_field($_POST['ip_addr']) : '';
                        ?>

                        <label>Search: </label>
                        <input type="hidden" name="page" value="ahc_hits_counter_menu_free" />
                        <input type="hidden" name="section" value="recent_visitor_by_ip" />
                        <input type="text" readonly="readonly" placeholder="From Date" class="ahc_clear"
                            name="r_from_dt" id="r_from_dt" autocomplete="off"
                            value="<?php echo esc_attr($r_from_dt); ?>" />
                        <input type="text" readonly="readonly" placeholder="To Date" class="ahc_clear" name="r_to_dt"
                            id="r_to_dt" autocomplete="off" value="<?php echo esc_attr($r_to_dt); ?>" />
                        <input type="text" name="ip_addr" id="ip_addr" placeholder="IP address" class="ahc_clear"
                            value="<?php echo esc_attr($ip_addr); ?>" />
                        <input type="submit" class="button button-primary" />
                        <input type="button" class="button button-primary clear_form" value="Clear" />
                    </form>
                </div>
                <div class="panelcontent" style="width:100% !important;">

                    <table width="95%" tableborder="0" cellspacing="0" class="recentv" id="recent_visit_by_ip">
                        <thead>
                            <tr>
                                <th>IP Address</th>
                                <th>Location</th>
                                <th>Time</th>
                                <th>Duration</th>
                                <th>Pages</th>
                            </tr>
                        </thead>

                        <tbody>

                        </tbody>

                    </table>

                </div>
            </div>

            <!-- Visits by Hour (under Recent visitors) -->
            <?php
            $vfrom_dt = isset($_POST['vfrom_dt']) ? ahc_free_sanitize_text_or_array_field($_POST['vfrom_dt']) : '';
            $vto_dt = isset($_POST['vto_dt']) ? ahc_free_sanitize_text_or_array_field($_POST['vto_dt']) : '';
            $ahcfree_hours_is_today = !(isset($_POST['section']) && $_POST['section'] == 'visit_time' && $vfrom_dt !== '');

            // 24 rows (0-23, site time zone); respects the search form above.
            $ahcfree_hours = ahcfree_get_time_visits(1);
            $ahcfree_hours = is_array($ahcfree_hours) ? array_values($ahcfree_hours) : array();
            $ahcfree_h_max = 0;
            $ahcfree_h_total = 0;
            $ahcfree_h_peak = -1;
            foreach ($ahcfree_hours as $ahcfree_i => $ahcfree_h) {
                $ahcfree_v = (int) $ahcfree_h['vtm_visitors'];
                $ahcfree_h_total += $ahcfree_v;
                if ($ahcfree_v > $ahcfree_h_max) {
                    $ahcfree_h_max = $ahcfree_v;
                    $ahcfree_h_peak = $ahcfree_i;
                }
            }
            $ahcfree_now_hour = (int) ahcfree_localtime('G');
            $ahcfree_hour_label = function ($h) {
                $h = (int) $h % 24;
                return ($h % 12 === 0 ? 12 : $h % 12) . ' ' . ($h < 12 ? 'AM' : 'PM');
            };
            ?>
            <div class="panel" style="width:100% !important">
                <h2 class="box-heading has-subtitle" style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important">
                    Visits by Hour
                    <span class="search_data"><a href="#" class="dashicons dashicons-search" title="Search"></a></span>
                    <span class="export_data">
                        <a href="#" class="dashicons dashicons-media-spreadsheet" title="Export to Excel"></a>
                    </span>
                    <span class="ahcfree-box-subtitle">
                        <?php
                        if ($ahcfree_hours_is_today) {
                            echo 'Today &middot; site time (' . esc_html($custom_timezone_string) . ')';
                        } else {
                            echo esc_html($vfrom_dt . ($vto_dt !== '' ? ' – ' . $vto_dt : '')) . ' &middot; site time';
                        }
                        ?>
                    </span>
                </h2>
                <div class="search-panel <?php echo (isset($_POST['section']) && $_POST['section'] == "visit_time") ? "open" : ''; ?>">
                    <form method="post" class="search_frm">
                        <label>Search by date: </label>
                        <input type="hidden" name="page" value="ahc_hits_counter_menu_free" />
                        <input type="hidden" name="section" value="visit_time" />
                        <input type="text" readonly="readonly" placeholder="From Date" class="ahc_clear" name="vfrom_dt" id="vfrom_dt" autocomplete="off" value="<?php echo esc_attr($vfrom_dt); ?>" />
                        <input type="text" readonly="readonly" placeholder="To Date" class="ahc_clear" name="vto_dt" id="vto_dt" autocomplete="off" value="<?php echo esc_attr($vto_dt); ?>" />
                        <input type="submit" class="button button-primary" />
                        <input type="button" class="button button-primary clear_form" value="Clear" />
                    </form>
                </div>
                <div class="panelcontent" style="width:100% !important">
                    <?php if ($ahcfree_h_total > 0) : ?>
                        <?php
                        // Parts of the day (site time) for the tiles and the split bar.
                        $ahcfree_parts = array(
                            array('name' => 'Night', 'range' => '12 AM – 6 AM', 'from' => 0, 'to' => 5, 'v' => 0, 'color' => '#1d4f8a'),
                            array('name' => 'Morning', 'range' => '6 AM – 12 PM', 'from' => 6, 'to' => 11, 'v' => 0, 'color' => '#6fa3d8'),
                            array('name' => 'Afternoon', 'range' => '12 PM – 6 PM', 'from' => 12, 'to' => 17, 'v' => 0, 'color' => '#f5b544'),
                            array('name' => 'Evening', 'range' => '6 PM – 12 AM', 'from' => 18, 'to' => 23, 'v' => 0, 'color' => '#8a74c9'),
                        );
                        foreach ($ahcfree_hours as $ahcfree_i => $ahcfree_h) {
                            foreach ($ahcfree_parts as $ahcfree_pk => $ahcfree_p) {
                                if ($ahcfree_i >= $ahcfree_p['from'] && $ahcfree_i <= $ahcfree_p['to']) {
                                    $ahcfree_parts[$ahcfree_pk]['v'] += (int) $ahcfree_h['vtm_visitors'];
                                }
                            }
                        }
                        $ahcfree_top_part = $ahcfree_parts[0];
                        foreach ($ahcfree_parts as $ahcfree_p) {
                            if ($ahcfree_p['v'] > $ahcfree_top_part['v']) {
                                $ahcfree_top_part = $ahcfree_p;
                            }
                        }
                        $ahcfree_share = function ($v) use ($ahcfree_h_total) {
                            return $ahcfree_h_total > 0 ? round($v / $ahcfree_h_total * 100) : 0;
                        };
                        // Today: this hour vs. the average of the hours already passed.
                        $ahcfree_now_v = isset($ahcfree_hours[$ahcfree_now_hour]) ? (int) $ahcfree_hours[$ahcfree_now_hour]['vtm_visitors'] : 0;
                        $ahcfree_passed = max(1, $ahcfree_now_hour);
                        $ahcfree_avg_before = 0;
                        for ($ahcfree_i = 0; $ahcfree_i < $ahcfree_now_hour; $ahcfree_i++) {
                            $ahcfree_avg_before += isset($ahcfree_hours[$ahcfree_i]) ? (int) $ahcfree_hours[$ahcfree_i]['vtm_visitors'] : 0;
                        }
                        $ahcfree_avg_before = $ahcfree_now_hour > 0 ? $ahcfree_avg_before / $ahcfree_passed : 0;
                        ?>
                        <div class="ahcfree-hours-tiles">
                            <div class="ahcfree-hours-tile" style="--c:#2271b1">
                                <span class="k"><?php echo $ahcfree_hours_is_today ? 'Today so far' : 'In this period'; ?></span>
                                <span class="v"><?php echo esc_html(number_format_i18n($ahcfree_h_total)); ?></span>
                                <span class="s">visitors</span>
                            </div>
                            <div class="ahcfree-hours-tile" style="--c:#1d4f8a">
                                <span class="k">Busiest hour</span>
                                <span class="v"><?php echo esc_html($ahcfree_hour_label($ahcfree_h_peak) . ' – ' . $ahcfree_hour_label($ahcfree_h_peak + 1)); ?></span>
                                <span class="s"><?php echo esc_html(number_format_i18n($ahcfree_h_max) . ($ahcfree_h_max === 1 ? ' visitor' : ' visitors')); ?></span>
                            </div>
                            <div class="ahcfree-hours-tile" style="--c:<?php echo esc_attr($ahcfree_top_part['color']); ?>">
                                <span class="k">Busiest part of day</span>
                                <span class="v"><?php echo esc_html($ahcfree_top_part['name']); ?></span>
                                <span class="s"><?php echo esc_html($ahcfree_share($ahcfree_top_part['v']) . '% of visitors · ' . $ahcfree_top_part['range']); ?></span>
                            </div>
                            <?php if ($ahcfree_hours_is_today) : ?>
                                <div class="ahcfree-hours-tile" style="--c:#f79009">
                                    <span class="k">This hour so far</span>
                                    <span class="v"><?php echo esc_html(number_format_i18n($ahcfree_now_v)); ?> <small><?php echo $ahcfree_now_v === 1 ? 'visitor' : 'visitors'; ?></small></span>
                                    <span class="s"><?php
                                        // The current hour is still running, so it is shown next to
                                        // the average of the finished hours instead of as a +/- %.
                                        if ($ahcfree_now_hour > 0) {
                                            echo 'Avg. hour today: ' . esc_html(number_format_i18n(round($ahcfree_avg_before, 1)));
                                        } else {
                                            echo esc_html($ahcfree_hour_label($ahcfree_now_hour) . ' – ' . $ahcfree_hour_label($ahcfree_now_hour + 1));
                                        }
                                    ?></span>
                                </div>
                            <?php else : ?>
                                <div class="ahcfree-hours-tile" style="--c:#f79009">
                                    <span class="k">Average per hour</span>
                                    <span class="v"><?php echo esc_html(number_format_i18n(round($ahcfree_h_total / 24, 1))); ?></span>
                                    <span class="s">visitors</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="ahcfree-hours" role="img" aria-label="Visitors per hour">
                            <?php foreach ($ahcfree_hours as $ahcfree_i => $ahcfree_h) :
                                $ahcfree_v = (int) $ahcfree_h['vtm_visitors'];
                                $ahcfree_cls = array();
                                if ($ahcfree_i === $ahcfree_h_peak) {
                                    $ahcfree_cls[] = 'is-peak';
                                }
                                if ($ahcfree_hours_is_today && $ahcfree_i === $ahcfree_now_hour) {
                                    $ahcfree_cls[] = 'is-now';
                                }
                                if ($ahcfree_hours_is_today && $ahcfree_i > $ahcfree_now_hour) {
                                    $ahcfree_cls[] = 'is-future';
                                }
                                $ahcfree_height = $ahcfree_h_max > 0 ? max($ahcfree_v > 0 ? 4 : 0, round($ahcfree_v / $ahcfree_h_max * 100)) : 0;
                                $ahcfree_tip = $ahcfree_hour_label($ahcfree_i) . ' – ' . $ahcfree_hour_label($ahcfree_i + 1) . ': ' . $ahcfree_v . ' visitors, ' . (int) $ahcfree_h['vtm_visits'] . ' page views';
                            ?>
                                <div class="ahcfree-hours-col <?php echo esc_attr(implode(' ', $ahcfree_cls)); ?>" title="<?php echo esc_attr($ahcfree_tip); ?>">
                                    <i style="height:<?php echo (int) $ahcfree_height; ?>%"></i>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="ahcfree-hours-axis" aria-hidden="true">
                            <span>12 AM</span><span>6 AM</span><span>12 PM</span><span>6 PM</span><span>11 PM</span>
                        </div>
                        <?php if ($ahcfree_hours_is_today) : ?>
                            <div class="ahcfree-hours-key"><i class="is-now"></i> Current hour <i class="is-peak"></i> Busiest hour</div>
                        <?php else : ?>
                            <div class="ahcfree-hours-key"><i class="is-peak"></i> Busiest hour</div>
                        <?php endif; ?>

                        <!-- Share of visitors per part of the day -->
                        <div class="ahcfree-hours-split" role="img" aria-label="Visitors per part of the day">
                            <?php foreach ($ahcfree_parts as $ahcfree_p) :
                                if ($ahcfree_p['v'] <= 0) {
                                    continue;
                                } ?>
                                <i style="width:<?php echo esc_attr($ahcfree_share($ahcfree_p['v'])); ?>%; background:<?php echo esc_attr($ahcfree_p['color']); ?>" title="<?php echo esc_attr($ahcfree_p['name'] . ': ' . $ahcfree_p['v'] . ' visitors'); ?>"></i>
                            <?php endforeach; ?>
                        </div>
                        <div class="ahcfree-hours-parts">
                            <?php foreach ($ahcfree_parts as $ahcfree_p) : ?>
                                <div style="--c:<?php echo esc_attr($ahcfree_p['color']); ?>">
                                    <span class="k"><?php echo esc_html($ahcfree_p['name']); ?> <small><?php echo esc_html($ahcfree_p['range']); ?></small></span>
                                    <span class="v"><?php echo esc_html($ahcfree_share($ahcfree_p['v'])); ?>%</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else : ?>
                        <div class="vtrts-empty" style="min-height:160px">
                            <div class="vtrts-empty__title">No visits <?php echo $ahcfree_hours_is_today ? 'yet today' : 'in this period'; ?></div>
                            <div class="vtrts-empty__text">The busiest hours of the day will show up here.</div>
                        </div>
                    <?php endif; ?>

                    <?php // Hidden: kept only for the Excel export (DataTables button, loads all 24 hours). ?>
                    <div style="display:none">
                        <table width="100%" tableborder="0" cellspacing="0" id="visit_time_graph_table">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Visitors Graph</th>
                                    <th>Visitors</th>
                                    <th>Visits</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php

        $countries  = array();
        ?>
        <div class="col-lg-4 ahcfree-stack">
            <div class="panel" style="width:100% !important; display:flex; flex-direction:column;">
                <h2 class="box-heading" style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important">
                    <?php
                    if (isset($_POST['t_from_dt']) && $_POST['t_from_dt'] != '' && isset($_POST['section']) && $_POST['section'] == "traffic_index_country") {
                        echo "Traffic by Country";
                    } else {
                        echo "Today's Traffic by Country ";
                    }
                    ?>
                    <span class="search_data"><a href="#" class="dashicons dashicons-search" title="Search"></a></span>
                </h2>

                <div class="panelcontent" style="width:100% !important; flex:1 1 auto; display:flex; flex-direction:column;">
                    <?php ahcfree_render_locked_country_panel('today'); ?>
                </div>

            </div>

            <!-- Browsers & Search Engines (replaces the two pie charts; same card as Pro) -->
            <div class="panel" style="width:100% !important">
                <h2 class="box-heading has-subtitle" style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important">
                    Browsers &amp; Search Engines
                    <span class="ahcfree-box-subtitle">All-time visits</span>
                </h2>
                <div class="panelcontent" style="width:100% !important">
                    <div class="ahcfree-rank-panel">
                        <?php
                        ahcfree_render_rank_section('Browsers', ahcfree_get_rank_items('browsers'), '%1$s leads with %2$s of all visits.', 'No browser data has been recorded yet.');
                        ahcfree_render_rank_section('Search engines', ahcfree_get_rank_items('engines'), '%1$s sends %2$s of all search visits.', 'No visits from search engines have been recorded yet.');
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom: two stacked columns, no empty gaps (Traffic by Title + Traffic Sources | Referring Sites + Search Keywords) -->
    <div class="row ahcfree-eqrow" style="display:flex; flex-wrap:wrap;">
        <div class="col-lg-8 ahcfree-stack">
            <?php
            // $tTitles = ahcfree_get_traffic_by_title();
            $tTitles = array();
            ?>
            <div class="panel"
                style="width:100% !important; border-radius: 7px !important; border: 0 !important; box-shadow: 0 4px 25px 0 rgb(168 180 208 / 10%) !important; display:flex; flex-direction:column;">
                <h2 class="box-heading"
                    style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important">
                    Traffic by Title
                    <span class="search_data"><a href="#" class="dashicons dashicons-search" title="Search"></a></span>
                    <span class="export_data">
                        <a href="#" class="dashicons dashicons-media-spreadsheet" title="Export to Excel"></a>
                    </span>
                </h2>

                <div class="panelcontent" style="border-radius:0 0 7px 7px !important;">
                    <table width="100%" border="0" cellspacing="0" id="traffic_by_title">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Page</th>
                                <th id="hits">Hits</th>
                                <th>Share</th>
                                <th></th>
                            </tr>

                        </thead>
                        <tbody>
                            <?php
                            $norecord = "";
                            if (is_array($tTitles) && count($tTitles) > 0) {
                                foreach ($tTitles as $t) {
                            ?>
                                    <tr>
                                        <td class="values"><?php echo intval($t['rank']) ?></td>
                                        <td class="values">
                                            <a href="<?php echo esc_url(get_permalink($t['til_page_id'])); ?>" target="_blank">
                                                <?php echo esc_html($t['til_page_title']); ?>
                                            </a>
                                        </td>
                                        <td class="values"><?php echo ahcfree_NumFormat(intval($t['til_hits'])); ?></td>
                                        <td class="values"><?php echo esc_html($t['percent']) ?></td>
                                    </tr>
                            <?php
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel" style="width:100% !important; display:flex; flex-direction:column;">
                <h2 class="box-heading"
                    style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important">
                    Traffic Sources</h2>
                <div style="display:none;"
                    class="search-panel <?php echo (isset($_POST['section']) && $_POST['section'] == "traffic_sources") ? "open" : ''; ?>">
                    <form method="post" class="search_frm">
                        <label>Search by date: </label>
                        <input type="hidden" name="page" value="ahc_hits_counter_menu_free" />
                        <input type="hidden" name="section" value="traffic_sources" />
                        <input type="text" readonly="readonly" placeholder="From Date" class="ahc_clear" name="from_dt"
                            id="traffic_from_dt" autocomplete="off"
                            value="<?php echo isset($_POST['from_dt']) ? esc_attr(ahc_free_sanitize_text_or_array_field($_POST['from_dt'])) : ''; ?>" />
                        <input type="text" readonly="readonly" placeholder="To Date" class="ahc_clear" name="to_dt"
                            id="traffic_to_dt" autocomplete="off"
                            value="<?php echo isset($_POST['to_dt']) ? esc_attr(ahc_free_sanitize_text_or_array_field($_POST['to_dt'])) : ''; ?>" />
                        <input type="submit" class="button button-primary" />
                        <input type="button" class="button button-primary clear_form" value="Clear" />
                    </form>
                </div>
                <?php
                // Traffic Sources is a Pro feature shown as a blurred sample;
                // no real data is fetched here.
                $trafficSources = array();
                ?>
                <div class="panelcontent" style="border-radius:0 0 7px 7px !important; padding-right: 50px;">

                    <div class="vtrts-locked">
                        <div class="vtrts-locked__data" aria-hidden="true">
                    <table width="100%" border="0" cellspacing="0" id="traffic_sources_locked">
                        <thead>
                            <tr>
                                <th width="5%">Rank</th>
                                <th width="20%">Referrer</th>
                                <th width="20%">Sessions</th>
                                <th width="30%">Hits %</th>
                                <th width="25%">Source Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Always use SAMPLE data here — never real figures —
                            // because the blur can be removed client-side.
                            if (false) {
                                foreach ($trafficSources as $source) {
                            ?>
                                    <tr>
                                        <td class="values"><?php echo intval($source['rank']); ?></td>
                                        <td class="values">
                                            <span class="traffic-source-item">
                                                <span class="source-icon"><?php echo esc_html($source['icon']); ?></span>
                                                <span class="source-name"><?php echo esc_html($source['name']); ?></span>
                                            </span>
                                        </td>
                                        <td class="values"><?php echo number_format(intval($source['sessions'])); ?></td>
                                        <td class="values">
                                            <div class="traffic-percentage-container">
                                                <div class="visitorsGraphContainer">
                                                    <div class="<?php
                                                                if (ceil($source['percent']) > 25 && ceil($source['percent']) < 50) {
                                                                    echo 'visitorsGraph2';
                                                                } else if (ceil($source['percent']) > 50) {
                                                                    echo 'visitorsGraph3';
                                                                } else {
                                                                    echo 'visitorsGraph';
                                                                }
                                                                ?>"
                                                        <?php echo (!empty($source['percent']) ? 'style="width: ' . ceil($source['percent']) . '%;"' : '') ?>>
                                                        &nbsp;(<?php echo ceil($source['percent']); ?>)%</div>
                                                    <div class="cleaner"></div>
                                                </div>

                                            </div>
                                        </td>
                                        <td class="values">
                                            <span
                                                class="source-type <?php echo strtolower(str_replace(' ', '-', $source['type'])); ?>">
                                                <?php echo esc_html($source['type']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php
                                }
                            } else {
                                // Representative sample so the locked panel never looks empty.
                                $vtrts_src_sample = array(
                                    array('Direct Traffic', 87, 64, 'DIRECT'),
                                    array('google.com', 23, 17, 'REFERRAL'),
                                    array('facebook.com', 12, 9, 'REFERRAL'),
                                    array('t.co', 6, 4, 'REFERRAL'),
                                    array('bing.com', 4, 3, 'REFERRAL'),
                                    array('linkedin.com', 3, 2, 'REFERRAL'),
                                );
                                $vtrts_src_rank = 1;
                                foreach ($vtrts_src_sample as $s) {
                                ?>
                                <tr>
                                    <td class="values"><?php echo intval($vtrts_src_rank); ?></td>
                                    <td class="values">
                                        <span class="traffic-source-item">
                                            <span class="source-name"><?php echo esc_html($s[0]); ?></span>
                                        </span>
                                    </td>
                                    <td class="values"><?php echo number_format($s[1]); ?></td>
                                    <td class="values">
                                        <div class="traffic-percentage-container">
                                            <div class="visitorsGraphContainer">
                                                <div class="<?php echo ($s[2] > 50 ? 'visitorsGraph3' : ($s[2] > 25 ? 'visitorsGraph2' : 'visitorsGraph')); ?>" style="width: <?php echo intval($s[2]); ?>%;">
                                                    &nbsp;(<?php echo intval($s[2]); ?>)%</div>
                                                <div class="cleaner"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="values">
                                        <span class="source-type <?php echo strtolower($s[3]); ?>"><?php echo esc_html($s[3]); ?></span>
                                    </td>
                                </tr>
                                <?php
                                    $vtrts_src_rank++;
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                        </div>
                        <div class="vtrts-locked__overlay">
                            <div class="vtrts-locked__lock">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="5" y="11" width="14" height="9" rx="2" stroke="#fff" stroke-width="2"/>
                                    <path d="M8 11V8a4 4 0 018 0v3" stroke="#fff" stroke-width="2"/>
                                </svg>
                            </div>
                            <div class="vtrts-locked__headline">See where your traffic comes from</div>
                            <div class="vtrts-locked__subline">Pro reveals every traffic source &mdash; direct, search, social and referrals &mdash; with full history.</div>
                            <a class="vtrts-locked__btn" target="_blank" rel="noopener" href="https://www.wp-buy.com/product/visitors-traffic-real-time-statistics-pro/?attribute_license=Single%20License%2029$&box=true">
                                Unlock with Pro
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 ahcfree-stack">
            <div class="panel" style="width:100% !important; display:flex; flex-direction:column;">
                <h2 class="box-heading" style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important"><?php echo ahc_refering_sites ?><span class="export_data">
                        <a href="#" class="dashicons dashicons-media-spreadsheet" title="Export to Excel"></a>
                    </span></h2>
                <div class="panelcontent" style="width:100% !important;">
                    <table width="95%" tableborder="0" cellspacing="0" id="top_refering_sites">
                        <thead>
                            <tr>
                                <th width="70%"><?php echo ahc_site_name ?></th>
                                <th width="30%"><?php echo ahc_total_times ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $googlehits = 0;

                            $norecord = "";
                            $referingSites = ahcfree_get_top_refering_sites();
                            if (is_array($referingSites) && count($referingSites) > 0) {
                                foreach ($referingSites as $site) {
                                    /*if (strpos($site['site_name'], 'google')) {
										$googlehits += $site['total_hits'];
									} else {
*/

                                    str_replace('https://', '', $site['site_name']);
                            ?>
                                    <tr>
                                        <td class="values"><?php echo esc_html($site['site_name']); ?>&nbsp;<a href="https://<?php echo str_replace('http://', '', esc_url($site['site_name'])) ?>" target="_blank"><img src="<?php echo esc_url(plugins_url('images/openW.jpg', AHCFREE_PLUGIN_MAIN_FILE)) ?>" title="<?php echo esc_attr(ahc_view_referer) ?>"></a></td>
                                        <td class="values"><?php echo intval($site['total_hits']); ?></td>
                                    </tr>

                            <?php
                                    //}
                                }
                            } else {
                                $norecord = 1;
                            }
                            ?>
                        </tbody>
                    </table>
                    <?php
                    if ($norecord == "1") {
                    ?>
                        <div class="vtrts-empty">
                            <div class="vtrts-empty__icon">
                                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M10 13a5 5 0 007.07 0l3-3a5 5 0 00-7.07-7.07L11.5 4.5" stroke="#2271b1" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11a5 5 0 00-7.07 0l-3 3a5 5 0 007.07 7.07L12.5 19.5" stroke="#2271b1" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <div class="vtrts-empty__title">No referring sites yet</div>
                            <div class="vtrts-empty__text">When visitors arrive from other websites, you&rsquo;ll see which sites send you the most traffic here.</div>
                        </div>
                    <?php
                    }
                    ?>
                </div>
            </div>

            <!-- Search Traffic: landing pages + site search (free), search-engine keywords (PRO preview) -->
            <div class="panel" style="width:100% !important; display:flex; flex-direction:column;">
                <h2 class="box-heading" style="border-radius: 7px 7px 0 0 !important; padding:12px 15px !important ; border-bottom:0 !important">Search Traffic</h2>
                <?php
                $ahcfree_sl = ahcfree_get_search_landing_pages(30);
                $ahcfree_ss = ahcfree_get_site_searches(30);
                ?>
                <div class="panelcontent ahcfree-st">
                    <div class="ahcfree-st-tabs" role="tablist" aria-label="Search traffic">
                        <button type="button" role="tab" id="ahcfree_st_tab_landing" aria-controls="ahcfree_st_landing" aria-selected="true">Landing pages</button>
                        <button type="button" role="tab" id="ahcfree_st_tab_site" aria-controls="ahcfree_st_site" aria-selected="false" tabindex="-1">Site search</button>
                        <button type="button" role="tab" id="ahcfree_st_tab_keywords" aria-controls="ahcfree_st_keywords" aria-selected="false" tabindex="-1">Keywords <span class="ahcfree-st-pro">PRO</span></button>
                    </div>

                    <!-- Pages that search-engine visitors landed on (last 30 days). -->
                    <div class="ahcfree-st-pane" role="tabpanel" id="ahcfree_st_landing" aria-labelledby="ahcfree_st_tab_landing">
                        <?php if ($ahcfree_sl['total'] > 0) : $ahcfree_sl_top = max(1, $ahcfree_sl['rows'][0]['visits']); ?>
                            <p class="ahcfree-st-intro"><b><?php echo esc_html(number_format_i18n($ahcfree_sl['total'])); ?></b> <?php echo $ahcfree_sl['total'] === 1 ? 'visit' : 'visits'; ?> from search engines in the last 30 days. These pages bring them in:</p>
                            <ol class="ahcfree-st-list">
                                <?php foreach ($ahcfree_sl['rows'] as $r) : ?>
                                    <li>
                                        <div class="ahcfree-st-line">
                                            <a class="ahcfree-st-name" href="<?php echo esc_url($r['url']); ?>" target="_blank" rel="noopener" title="<?php echo esc_attr($r['title']); ?>"><?php echo esc_html($r['title']); ?></a>
                                            <span class="ahcfree-st-num"><b><?php echo esc_html(number_format_i18n($r['visits'])); ?></b> &middot; <?php echo esc_html(round($r['visits'] / $ahcfree_sl['total'] * 100)); ?>%</span>
                                        </div>
                                        <div class="ahcfree-st-bar"><span style="width:<?php echo esc_attr(number_format($r['visits'] / $ahcfree_sl_top * 100, 1, '.', '')); ?>%"></span></div>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        <?php else : ?>
                            <div class="vtrts-empty">
                                <div class="vtrts-empty__icon"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span></div>
                                <div class="vtrts-empty__title">No search visits in the last 30 days</div>
                                <div class="vtrts-empty__text">When visitors arrive from Google, Bing or other search engines, the pages they land on will be ranked here.</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- What visitors type into the site's own search box (last 30 days). -->
                    <div class="ahcfree-st-pane" role="tabpanel" id="ahcfree_st_site" aria-labelledby="ahcfree_st_tab_site" hidden>
                        <?php if ($ahcfree_ss['total'] > 0) : ?>
                            <div class="ahcfree-st-kpis">
                                <div><span class="v"><?php echo esc_html(number_format_i18n($ahcfree_ss['total'])); ?></span><span class="k">Searches</span></div>
                                <div><span class="v"><?php echo esc_html(number_format_i18n($ahcfree_ss['terms'])); ?></span><span class="k">Different terms</span></div>
                                <div class="<?php echo $ahcfree_ss['no_results'] ? 'is-warn' : ''; ?>"><span class="v"><?php echo esc_html(number_format_i18n($ahcfree_ss['no_results'])); ?></span><span class="k">No results</span></div>
                            </div>
                            <table class="ahcfree-st-table">
                                <thead><tr><th>Term</th><th>Searches</th><th>Results</th></tr></thead>
                                <tbody>
                                    <?php foreach ($ahcfree_ss['rows'] as $r) : ?>
                                        <tr>
                                            <td class="t" title="<?php echo esc_attr($r['term']); ?>"><?php echo esc_html($r['term']); ?></td>
                                            <td><b><?php echo esc_html(number_format_i18n($r['searches'])); ?></b></td>
                                            <td><?php if ($r['results'] === 0) : ?><span class="ahcfree-st-none" title="Visitors searched for this and found nothing">None</span><?php else : echo esc_html(number_format_i18n($r['results'])); endif; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <p class="ahcfree-st-tip"><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span> Searches with no results show content your visitors want but can't find.</p>
                        <?php else : ?>
                            <div class="vtrts-empty">
                                <div class="vtrts-empty__icon"><span class="dashicons dashicons-search" aria-hidden="true"></span></div>
                                <div class="vtrts-empty__title">No site searches yet</div>
                                <div class="vtrts-empty__text">What visitors type into your site's search box will show up here, including searches that found nothing.</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- PRO preview. The rows are an illustrative, blurred SAMPLE, never real data. -->
                    <div class="ahcfree-st-pane" role="tabpanel" id="ahcfree_st_keywords" aria-labelledby="ahcfree_st_tab_keywords" hidden>
                        <div class="ahcfree-st-locked">
                            <table class="ahcfree-st-table ahcfree-st-sample" aria-hidden="true">
                                <thead><tr><th>Google search</th><th>Clicks</th><th>Position</th></tr></thead>
                                <tbody>
                                    <?php
                                    $ahcfree_kw_sample = array(
                                        array('best visitor counter plugin', 184, '3.2'),
                                        array('real time website statistics', 131, '5.8'),
                                        array('wordpress traffic stats', 97, '4.1'),
                                        array('see who visits my website', 76, '7.4'),
                                        array('free analytics without cookies', 52, '9.0'),
                                        array('live visitors wordpress', 38, '6.3'),
                                    );
                                    foreach ($ahcfree_kw_sample as $s) : ?>
                                        <tr><td class="t"><?php echo esc_html($s[0]); ?></td><td><b><?php echo (int) $s[1]; ?></b></td><td><?php echo esc_html($s[2]); ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <div class="vtrts-locked__overlay">
                                <div class="vtrts-locked__lock">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="5" y="11" width="14" height="9" rx="2" stroke="#fff" stroke-width="2"/><path d="M8 11V8a4 4 0 018 0v3" stroke="#fff" stroke-width="2"/></svg>
                                </div>
                                <div class="vtrts-locked__headline">See the exact Google searches behind your traffic</div>
                                <div class="vtrts-locked__subline">Google hides search keywords from every analytics plugin. PRO gets them straight from Google Search Console: the real queries, clicks and ranking for each page.</div>
                                <span class="ahcfree-st-soon">Coming soon to PRO</span>
                                <a class="vtrts-locked__btn" target="_blank" rel="noopener" href="https://www.wp-buy.com/product/visitors-traffic-real-time-statistics-pro/?attribute_license=Single%20License%2029$&search_keywords=true">See PRO features</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                (function () {
                    var box = document.querySelector('.ahcfree-st');
                    if (!box) return;
                    var tabs = box.querySelectorAll('[role="tab"]');
                    function select(tab) {
                        Array.prototype.forEach.call(tabs, function (t) {
                            var on = t === tab;
                            t.setAttribute('aria-selected', on ? 'true' : 'false');
                            t.tabIndex = on ? 0 : -1;
                            document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
                        });
                    }
                    Array.prototype.forEach.call(tabs, function (t, i) {
                        t.addEventListener('click', function () { select(t); });
                        t.addEventListener('keydown', function (e) {
                            var d = e.key === 'ArrowRight' ? 1 : (e.key === 'ArrowLeft' ? -1 : 0);
                            if (!d) return;
                            var n = tabs[(i + d + tabs.length) % tabs.length];
                            n.focus(); select(n);
                        });
                    });
                })();
            </script>
            <?php /*}*/ ?>
        </div>
    </div>
    <style>
        /* General styling for export icons */
        .export_data a {
            transition: all 0.3s ease;
        }

        .export_data a:hover {
            opacity: 0.7;
        }

        /* If using dashicons-media-spreadsheet, you can color it green */
        .dashicons-media-spreadsheet {
            color: #217346 !important;
        }

        .dashicons-media-spreadsheet:hover {
            color: #1e6b3e !important;
        }

        /* Traffic Sources Styling */
        .traffic-source-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .source-icon {
            font-size: 16px;
            width: 20px;
            text-align: center;
        }

        .source-name {
            font-weight: 500;
            color: #1d2327;
        }

        .traffic-percentage-container {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .source-type {
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 12px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .source-type.direct {
            background-color: #e3f2fd;
            color: #1976d2;
        }

        .source-type.organic-search {
            background-color: #e8f5e8;
            color: #2e7d32;
        }

        .source-type.referral {
            background-color: #fff3e0;
            color: #f57c00;
        }

        .source-type.social-media {
            background-color: #fce4ec;
            color: #c2185b;
        }
    </style>
    <div class="row">
        <div class="col-12">
            <div class="upgrade-footer-panel">
                <div class="upgrade-content">
                    <div class="upgrade-text">
                        <h3>Need More Statistics?</h3>
                        <p>Upgrade to PRO to see who is online right now, where every visit comes from, each visitor's
                            journey through your pages and detailed statistics for every page, with unlimited history.
                        </p>
                    </div>
                    <div class="upgrade-action">
                        <a target="_blank"
                            href="https://www.wp-buy.com/product/visitors-traffic-real-time-statistics-pro/?attribute_license=Single%20License%2029$&footer=true"
                            class="upgrade-btn">
                            <span class="btn-text">Upgrade Now</span>
                            <span class="btn-discount">50% OFF</span>
                        </a>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .upgrade-footer-panel {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .upgrade-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            max-width: 1000px;
            margin: 0 auto;
        }

        .upgrade-text {
            flex: 1;
            text-align: left;
        }

        .upgrade-text h3 {
            color: #2c3e50;
            font-size: 20px;
            font-weight: 600;
            margin: 0 0 8px 0;
        }

        .upgrade-text p {
            color: #495057;
            font-size: 14px;
            line-height: 1.4;
            margin: 0;
        }

        .upgrade-action {
            text-align: center;
            flex-shrink: 0;
        }

        .upgrade-btn {
            display: inline-block;
            background: linear-gradient(135deg, #ffd700 0%, #ffb347 100%);
            color: #2c3e50;
            padding: 12px 24px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            transition: all 0.3s ease;
            box-shadow: 0 3px 12px rgba(255, 215, 0, 0.3);
            border: 2px solid #ffd700;
        }

        .upgrade-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 215, 0, 0.4);
            background: linear-gradient(135deg, #ffb347 0%, #ffd700 100%);
            text-decoration: none;
            color: #2c3e50;
        }

        .btn-text {
            margin-right: 12px;
        }

        .btn-discount {
            background: #e74c3c;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 700;
            position: absolute;
            top: -6px;
            right: -6px;
            box-shadow: 0 2px 6px rgba(231, 76, 60, 0.3);
        }

        .payment-badges {
            margin-top: 10px;
            opacity: 0.8;
        }

        .payment-badges img {
            max-height: 25px;
            width: auto;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .upgrade-content {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }

            .upgrade-text h3 {
                font-size: 18px;
            }

            .upgrade-text p {
                font-size: 13px;
            }

            .upgrade-btn {
                padding: 10px 20px;
                font-size: 14px;
            }

            .upgrade-footer-panel {
                padding: 15px;
                margin: 15px 0;
            }
        }
    </style>
    <?php
    $visits_visitors_data = ahcfree_get_visits_by_custom_duration_callback($mystart_date, $myend_date, $stat = '');
    ?>


    <script language="javascript" type="text/javascript">
        // Global chart instance for managing updates
        let visitsChart = null;
        let chartJsLoaded = false;

        function loadChartJS(callback) {
            if (chartJsLoaded) {
                callback();
                return;
            }

            // Check if Chart.js is already loaded
            if (typeof Chart !== 'undefined') {
                chartJsLoaded = true;
                callback();
                return;
            }

            // Load Chart.js dynamically
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js';
            script.onload = function() {
                chartJsLoaded = true;
                callback();
            };
            script.onerror = function() {
                console.error('Failed to load Chart.js');
            };
            document.head.appendChild(script);
        }

        function drawVisitsLineChart(start_date, end_date, interval, visitors, visits, duration) {
            loadChartJS(function() {
                drawChart();
            });

            function drawChart() {
                const ctx = document.getElementById('visitscount');

                // Destroy existing chart if it exists
                if (visitsChart) {
                    visitsChart.destroy();
                }

                // Prepare data
                const labels = [];
                const visitorsData = [];
                const visitsData = [];

                // "2026-10-03" -> "3 Oct" (monthly keys like "2026-10" -> "Oct 2026").
                const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                // "All time" is grouped per month (keys "YYYY-MM-01").
                const monthly = String(interval || '').indexOf('month') !== -1;
                const shortLabel = function (raw) {
                    const m = String(raw).match(/^(\d{4})-(\d{2})(?:-(\d{2}))?/);
                    if (!m) return String(raw);
                    return (m[3] && !monthly) ? parseInt(m[3], 10) + ' ' + monthNames[parseInt(m[2], 10) - 1] : monthNames[parseInt(m[2], 10) - 1] + ' ' + m[1];
                };

                let totalVisitors = 0, totalViews = 0;
                for (let i = 0; i < visitors.length; i++) {
                    labels.push(shortLabel(visitors[i][0]));
                    const v = parseFloat(visitors[i][1]) || 0;
                    const p = parseFloat(visits[i] ? visits[i][1] : 0) || 0;
                    visitorsData.push(v);
                    visitsData.push(p);
                    totalVisitors += v;
                    totalViews += p;
                }

                // Totals in the legend above the chart (Pro look).
                jQuery('[data-tr-total="visitors"]').text(Math.round(totalVisitors).toLocaleString('en-US'));
                jQuery('[data-tr-total="views"]').text(Math.round(totalViews).toLocaleString('en-US'));

                // Visitors = blue columns, page views = green line (same as Pro).
                visitsChart = new Chart(ctx, {
                    data: {
                        labels: labels,
                        datasets: [{
                            type: 'line',
                            label: 'Page views',
                            data: visitsData,
                            borderColor: '#12b76a',
                            backgroundColor: '#12b76a',
                            borderWidth: 2,
                            tension: 0,
                            fill: false,
                            pointRadius: 2.5,
                            pointHoverRadius: 5,
                            order: 1
                        }, {
                            type: 'bar',
                            label: 'Visitors',
                            data: visitorsData,
                            backgroundColor: '#2271b1',
                            hoverBackgroundColor: '#135e96',
                            borderRadius: { topLeft: 3, topRight: 3 },
                            maxBarThickness: 40,
                            categoryPercentage: 0.7,
                            order: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                                backgroundColor: '#101828',
                                titleColor: '#fff',
                                bodyColor: '#fff',
                                padding: 10,
                                cornerRadius: 8,
                                boxPadding: 4,
                                usePointStyle: true
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                border: { color: '#d0d5dd' },
                                ticks: { color: '#667085', font: { size: 11 }, maxRotation: 0, autoSkip: true, autoSkipPadding: 12 }
                            },
                            y: {
                                beginAtZero: true,
                                grid: { color: '#eef1f5' },
                                border: { display: false },
                                ticks: { color: '#667085', font: { size: 11 }, precision: 0, maxTicksLimit: 6 }
                            }
                        },
                        interaction: {
                            mode: 'index',
                            intersect: false
                        }
                    }
                });

            }
        }

        // 8.18: the Browsers / Search Engines pie charts were replaced by the
        // server-rendered "Browsers & Search Engines" card (no Google Charts).

        var mystart_date = "<?php echo esc_js($mystart_date); ?>";
        var myend_date = "<?php echo esc_js($myend_date); ?>";
        var mystart_date_full = "<?php echo esc_js($mystart_date_full); ?>";
        var myend_date_full = "<?php echo esc_js($myend_date_full); ?>";


        var countriesData = <?php echo json_encode(ahcfree_get_top_countries(10, "", "", "", false)); ?>;
        var visits_data = <?php echo json_encode($visits_visitors_data['visits']); ?>;
        var visitors_data = <?php echo json_encode($visits_visitors_data['visitors']); ?>;
        //console.log(visits_data);
        // console.log(visitors_data);
        jQuery(document).ready(function() {
            jQuery('#duration_area').hide();

            //------------------------------------------
            //if(visitsData.success && typeof visitsData.data != 'undefined'){
            var duration = jQuery('#hits-duration').val();
            drawVisitsLineChart(mystart_date, myend_date, '1 day', visitors_data, visits_data, duration);
            //}
            //------------------------------------------








            var save_method; //for save method string
            var host = window.location.hostname;
            var fullpath = window.location.pathname;
            var fullparam = window.location.search.split('&');

            var firstparam = fullparam[0];

            if (firstparam == "?page=ahc_hits_counter_menu_free" && window.ahcfreeMaybeShowUpgrade) {
                window.ahcfreeMaybeShowUpgrade();
            }

        });

        jQuery(document).on('change', '#hits-duration', function() {


            var self = jQuery(this);
            var duration = self.val();
            if (duration == 'range') {
                jQuery('#duration_area').show();

            } else {
                jQuery('#duration_area').hide();

                jQuery('#visitors_graph_stats').addClass('loader');
                jQuery.ajax({
                    url: ahc_ajax.ajax_url,
                    data: {
                        action: 'ahcfree_get_hits_by_custom_duration',
                        'hits_duration': duration
                    },
                    method: 'post',
                    success: function(res) {
                        if (res) {
                            var data = jQuery.parseJSON(res);

                            var start_date = data.mystart_date;
                            var end_date = data.myend_date;
                            var full_start_date = data.full_start_date;
                            var full_end_date = data.full_end_date;
                            var interval = data.interval;
                            var visitors = JSON.parse(data.visitors_data);
                            var visits = JSON.parse(data.visits_data);

                            drawVisitsLineChart(start_date, end_date, interval, visitors, visits, duration);
                            jQuery('#visitors_graph_stats').removeClass('loader');
                            return false;
                        }
                    }
                });
            }
        });

        jQuery(document).on('change', '#summary_from_dt, #summary_to_dt', function() {
            var self = jQuery(this);
            var duration = jQuery('#summary_from_dt').val() + '#' + self.val();

            if (jQuery('#summary_to_dt').val() != '') {
                jQuery('#visitors_graph_stats').addClass('loader');

                jQuery.ajax({
                    url: ahc_ajax.ajax_url,
                    data: {
                        action: 'ahcfree_get_hits_by_custom_duration',
                        'hits_duration_from': jQuery('#summary_from_dt').val(),
                        'hits_duration_to': jQuery('#summary_to_dt').val(),
                        'hits_duration': 'range'
                    },
                    method: 'post',
                    success: function(res) {
                        if (res) {
                            var data = jQuery.parseJSON(res);
                            //console.log(data);
                            var start_date = data.full_start_date;
                            var end_date = data.full_end_date;
                            var full_start_date = data.full_start_date;
                            var full_end_date = data.full_end_date;
                            var interval = data.interval;
                            var visitors = JSON.parse(data.visitors_data);
                            var visits = JSON.parse(data.visits_data);
                            // console.log(visitors);
                            // console.log(visits);
                            drawVisitsLineChart(start_date, end_date, interval, visitors, visits, 'range');
                            jQuery('#visitors_graph_stats').removeClass('loader');
                            return false;
                        }
                    }
                });
            }
        });

        document.getElementById('today_visitors_box').innerHTML = (document.getElementById('today_visitors').innerHTML);
        //document.getElementById('today_visitors_detail_cnt').innerHTML = (document.getElementById('today_visitors').innerHTML);
        document.getElementById('today_visits_box').innerHTML = (document.getElementById('today_visits').innerHTML);
    </script>