<?php
if (!defined('ABSPATH')) exit; // Exit if accessed directly

// 8.18: Help page redesigned in the dashboard / settings style.
$ahcfree_help_counters = array(
    array('[ahc_today_visitors]', "Today's visitors"),
    array('[ahc_today_visits]', "Today's page views"),
    array('[ahc_yesterday_total_visitors]', "Yesterday's visitors"),
    array('[ahc_yesterday_total_visits]', "Yesterday's page views"),
    array('[ahc_total_visitors]', 'Total visitors'),
    array('[ahc_total_visits]', 'Total page views'),
);
$ahcfree_help_attrs = array(
    array('title', 'Heading shown above the list.', 'empty'),
    array('fontsize', 'Text size in pixels.', '14'),
    array('fonttype', 'Font family, for example <code>Arial</code>.', 'theme font'),
    array('display_today_visitors', "Show today's visitors.", 'true'),
    array('display_today_pageviwes', "Show today's page views.", 'true'),
    array('display_total_visitors', 'Show total visitors.', 'true'),
    array('display_total_pageviwes', 'Show total page views.', 'true'),
);
$ahcfree_help_example = '[ahc_stats_widget title="Site statistics" fontsize="16" display_total_visitors=false]';
$ahcfree_settings_url = admin_url('admin.php?page=ahc_hits_counter_settings');
?>
<style>
    .ahcfree-help { --h-ink: #101828; --h-ink2: #475467; --h-ink3: #667085; --h-line: #eaecf0; --h-blue: #2271b1;
        max-width: 1180px; margin: 20px 20px 24px 2px; color: var(--h-ink2); font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 13px; }
    .ahcfree-help *, .ahcfree-help *::before, .ahcfree-help *::after { box-sizing: border-box; }
    .ahcfree-help-hdr { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; margin-bottom: 18px; padding: 16px 20px; border: 1px solid var(--h-line); border-radius: 12px; background: #fff; }
    .ahcfree-help-hdr img { width: 40px; height: 40px; }
    .ahcfree-help-hdr h1 { margin: 0; padding: 0; color: var(--h-ink); font-size: 19px; font-weight: 700; line-height: 1.3; }
    .ahcfree-help-hdr p { margin: 2px 0 0; color: var(--h-ink3); font-size: 12.5px; }
    .ahcfree-help-hdr .acts { display: flex; gap: 8px; margin-left: auto; }
    .ahcfree-help-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border: 1px solid var(--h-line); border-radius: 8px; background: #fff; color: var(--h-ink2); font-weight: 600; text-decoration: none; cursor: pointer; }
    .ahcfree-help-btn:hover { border-color: var(--h-blue); color: var(--h-blue); }
    .ahcfree-help-btn .dashicons { width: 16px; height: 16px; font-size: 16px; }

    .ahcfree-help-quick { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 16px; }
    .ahcfree-help-quick a { display: flex; align-items: flex-start; gap: 12px; padding: 16px 18px; border: 1px solid var(--h-line); border-radius: 12px; background: #fff; color: var(--h-ink2); text-decoration: none; transition: border-color .15s, box-shadow .15s; }
    .ahcfree-help-quick a:hover { border-color: #b9d3ee; box-shadow: 0 4px 14px rgba(16, 24, 40, .06); }
    .ahcfree-help-quick b { display: block; margin-bottom: 2px; color: var(--h-ink); font-size: 14px; }
    .ahcfree-help-quick span.d { font-size: 12.5px; line-height: 1.5; }
    .ahcfree-help-ico { flex: none; display: inline-flex !important; align-items: center; justify-content: center; width: 38px !important; height: 38px !important; border-radius: 10px; background: #eef4fb; color: var(--h-blue); font-size: 19px !important; }
    .ahcfree-help-ico.is-green { background: #ecfdf3; color: #067647; }
    .ahcfree-help-ico.is-amber { background: #fffaeb; color: #b54708; }

    .ahcfree-help-cols { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); gap: 16px; align-items: start; }
    .ahcfree-help-stack { display: grid; gap: 16px; }
    .ahcfree-help-card { border: 1px solid var(--h-line); border-radius: 12px; background: #fff; }
    .ahcfree-help-card-hd { display: flex; align-items: flex-start; gap: 12px; padding: 16px 20px; border-bottom: 1px solid var(--h-line); }
    .ahcfree-help-card-hd h2 { margin: 0; padding: 0; color: var(--h-ink); font-size: 15px; font-weight: 700; line-height: 1.4; }
    .ahcfree-help-card-hd p { margin: 2px 0 0; color: var(--h-ink3); font-size: 12.5px; }
    .ahcfree-help-card-bd { padding: 16px 20px 20px; }

    .ahcfree-help-table { width: 100%; border-collapse: collapse; }
    .ahcfree-help-table th { padding: 8px 10px; border-bottom: 1px solid var(--h-line); color: var(--h-ink3); font-size: 12px; font-weight: 600; text-align: left; }
    .ahcfree-help-table td { padding: 9px 10px; border-bottom: 1px solid #f2f4f7; vertical-align: middle; }
    .ahcfree-help-table tr:last-child td { border-bottom: 0; }
    .ahcfree-help code, .ahcfree-help-code { padding: 2px 6px; border-radius: 5px; background: #f2f4f7; color: #1d2939; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; }
    .ahcfree-help-sc { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .ahcfree-help-copy { flex: none; display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border: 1px solid var(--h-line); border-radius: 6px; background: #fff; color: var(--h-ink3); font-size: 11.5px; font-weight: 600; cursor: pointer; }
    .ahcfree-help-copy:hover { border-color: var(--h-blue); color: var(--h-blue); }
    .ahcfree-help-copy.is-done { border-color: #abefc6; color: #067647; }
    .ahcfree-help-copy .dashicons { width: 14px; height: 14px; font-size: 14px; }

    .ahcfree-help-example { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 14px; padding: 12px 14px; border-radius: 10px; background: #101828; }
    .ahcfree-help-example code { flex: 1 1 auto; padding: 0; background: none; color: #e4e7ec; font-size: 12.5px; line-height: 1.6; word-break: break-word; }
    .ahcfree-help-example .ahcfree-help-copy { border-color: #344054; background: #1d2939; color: #d0d5dd; }
    .ahcfree-help-tip { display: flex; align-items: flex-start; gap: 8px; margin: 14px 0 0; padding: 10px 12px; border-radius: 10px; background: #eef4fb; color: #1d4f8a; font-size: 12.5px; line-height: 1.5; }
    .ahcfree-help-tip .dashicons { flex: none; width: 16px; height: 16px; font-size: 16px; }

    .ahcfree-help-faq details { border-bottom: 1px solid #f2f4f7; }
    .ahcfree-help-faq details:last-child { border-bottom: 0; }
    .ahcfree-help-faq summary { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 0; color: var(--h-ink); font-size: 13.5px; font-weight: 600; list-style: none; cursor: pointer; }
    .ahcfree-help-faq summary::-webkit-details-marker { display: none; }
    .ahcfree-help-faq summary::after { content: "\f347"; font-family: dashicons; color: var(--h-ink3); transition: transform .15s; }
    .ahcfree-help-faq details[open] summary::after { transform: rotate(180deg); }
    .ahcfree-help-faq details p { margin: 0 0 12px; line-height: 1.6; }

    .ahcfree-help-about { margin-top: 16px; color: var(--h-ink3); font-size: 12px; text-align: center; }
    .ahcfree-help-about a { color: var(--h-ink3); }

    @media (max-width: 960px) { .ahcfree-help-cols, .ahcfree-help-quick { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 640px) { .ahcfree-help { margin: 12px 10px 20px 0; } .ahcfree-help-hdr .acts { margin-left: 0; } }
</style>

<div class="ahcfree-help">
    <div class="ahcfree-help-hdr">
        <img src="<?php echo esc_url(plugins_url('images/logo.png', AHCFREE_PLUGIN_MAIN_FILE)); ?>" alt="">
        <div>
            <h1>Help &amp; shortcodes</h1>
            <p>Visitor Traffic Real Time Statistics &middot; version <?php echo esc_html(AHCFREE_VERSION); ?></p>
        </div>
        <div class="acts">
            <a class="ahcfree-help-btn" href="<?php echo esc_url($ahcfree_settings_url); ?>"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>Settings</a>
            <a class="ahcfree-help-btn" href="<?php echo esc_url(admin_url('admin.php?page=ahc_hits_counter_menu_free')); ?>"><span class="dashicons dashicons-arrow-left-alt" aria-hidden="true"></span>Dashboard</a>
        </div>
    </div>

    <div class="ahcfree-help-quick">
        <a href="https://wordpress.org/plugins/visitors-traffic-real-time-statistics/#faq" target="_blank" rel="noopener">
            <span class="ahcfree-help-ico dashicons dashicons-editor-help" aria-hidden="true"></span>
            <span><b>Read the FAQ</b><span class="d">Answers to the most common questions on wordpress.org.</span></span>
        </a>
        <a href="https://www.wp-buy.com/support-center/" target="_blank" rel="noopener">
            <span class="ahcfree-help-ico is-green dashicons dashicons-sos" aria-hidden="true"></span>
            <span><b>Open a support ticket</b><span class="d">Something not working? Our team will help you.</span></span>
        </a>
        <a href="https://wordpress.org/support/plugin/visitors-traffic-real-time-statistics/reviews/#new-post" target="_blank" rel="noopener">
            <span class="ahcfree-help-ico is-amber dashicons dashicons-star-filled" aria-hidden="true"></span>
            <span><b>Rate the plugin</b><span class="d">Enjoying it? A short review helps us a lot.</span></span>
        </a>
    </div>

    <div class="ahcfree-help-cols">
        <div class="ahcfree-help-stack">
            <section class="ahcfree-help-card">
                <div class="ahcfree-help-card-hd">
                    <span class="ahcfree-help-ico dashicons dashicons-shortcode" aria-hidden="true"></span>
                    <div><h2>Shortcodes</h2><p>Paste one into any post, page or text widget to show a number.</p></div>
                </div>
                <div class="ahcfree-help-card-bd">
                    <table class="ahcfree-help-table">
                        <thead><tr><th>Shortcode</th><th>Shows</th></tr></thead>
                        <tbody>
                            <?php foreach ($ahcfree_help_counters as $sc) : ?>
                                <tr>
                                    <td><span class="ahcfree-help-sc"><code><?php echo esc_html($sc[0]); ?></code><button type="button" class="ahcfree-help-copy" data-copy="<?php echo esc_attr($sc[0]); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span>Copy</button></span></td>
                                    <td><?php echo esc_html($sc[1]); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="ahcfree-help-card">
                <div class="ahcfree-help-card-hd">
                    <span class="ahcfree-help-ico dashicons dashicons-chart-bar" aria-hidden="true"></span>
                    <div><h2>Statistics box</h2><p><code>[ahc_stats_widget]</code> shows several numbers in one list. Every option is optional.</p></div>
                </div>
                <div class="ahcfree-help-card-bd">
                    <div class="ahcfree-help-example">
                        <code><?php echo esc_html($ahcfree_help_example); ?></code>
                        <button type="button" class="ahcfree-help-copy" data-copy="<?php echo esc_attr($ahcfree_help_example); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span>Copy</button>
                    </div>
                    <table class="ahcfree-help-table">
                        <thead><tr><th>Option</th><th>What it does</th><th>Default</th></tr></thead>
                        <tbody>
                            <?php foreach ($ahcfree_help_attrs as $at) : ?>
                                <tr>
                                    <td><code><?php echo esc_html($at[0]); ?></code></td>
                                    <td><?php echo wp_kses($at[1], array('code' => array())); ?></td>
                                    <td><?php echo esc_html($at[2]); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p class="ahcfree-help-tip"><span class="dashicons dashicons-welcome-widgets-menus" aria-hidden="true"></span><span>Prefer a widget? Add <b>Visitor Traffic</b> from <a href="<?php echo esc_url(admin_url('widgets.php')); ?>">Appearance &rsaquo; Widgets</a> and tick the numbers you want to show.</span></p>
                </div>
            </section>
        </div>

        <section class="ahcfree-help-card">
            <div class="ahcfree-help-card-hd">
                <span class="ahcfree-help-ico dashicons dashicons-lightbulb" aria-hidden="true"></span>
                <div><h2>Troubleshooting</h2><p>Quick answers before you open a ticket.</p></div>
            </div>
            <div class="ahcfree-help-card-bd ahcfree-help-faq">
                <details open>
                    <summary>My own visits are not counted</summary>
                    <p>Check <a href="<?php echo esc_url($ahcfree_settings_url . '#ahcfree-set-exclusions'); ?>">Settings &rsaquo; Tracking exclusions</a>: logged-in users with an excluded role (often Administrator) and excluded IP addresses are not tracked. To test, open your site in a private window.</p>
                </details>
                <details>
                    <summary>Countries or cities show as unknown</summary>
                    <p>Download the local geolocation database in <a href="<?php echo esc_url($ahcfree_settings_url . '#ahcfree-set-geo'); ?>">Settings &rsaquo; Geolocation</a>. It is refreshed automatically every month after that.</p>
                </details>
                <details>
                    <summary>The numbers are lower than in other tools</summary>
                    <p>Search engine crawlers, monitoring services and other bots are filtered out, and pages the browser preloads are only counted when the visitor actually opens them. The numbers show real people.</p>
                </details>
                <details>
                    <summary>How is time on site measured?</summary>
                    <p>Only while the page is visible and the visitor has been active in the last two minutes. Background tabs and idle time are not counted, so the averages are realistic.</p>
                </details>
                <details>
                    <summary>The dashboard shows today in the wrong timezone</summary>
                    <p>Set your timezone in <a href="<?php echo esc_url($ahcfree_settings_url . '#ahcfree-set-statistics'); ?>">Settings &rsaquo; Statistics</a>. It is used for "today", hours and dates in every report.</p>
                </details>
                <details>
                    <summary>Search keywords are empty</summary>
                    <p>Google and Bing no longer share the words people searched for with any analytics plugin. The <b>Search Traffic</b> box on the dashboard shows the pages search visitors land on and what they type into your own site search instead.</p>
                </details>
            </div>
        </section>
    </div>

    <p class="ahcfree-help-about">Made by <a href="https://www.wp-buy.com/" target="_blank" rel="noopener">wp-buy.com</a> &middot; WordPress plugins and themes</p>
</div>

<script>
    (function () {
        function done(btn) {
            var html = btn.innerHTML;
            btn.classList.add('is-done');
            btn.innerHTML = '<span class="dashicons dashicons-yes" aria-hidden="true"></span>Copied';
            setTimeout(function () { btn.classList.remove('is-done'); btn.innerHTML = html; }, 1500);
        }
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.ahcfree-help-copy');
            if (!btn) return;
            var text = btn.getAttribute('data-copy');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(function () { done(btn); });
                return;
            }
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); done(btn); } catch (err) { /* nothing to do */ }
            document.body.removeChild(ta);
        });
    })();
</script>
