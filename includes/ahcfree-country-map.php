<?php
/**
 * "Visitors by Country" map (8.18): countries shaded by visitor count + a
 * ranked list, with a Today / 7 days / 30 days / All time switcher.
 *
 * Same component as the Pro dashboard (Pro also has "Online now").
 * Borders come from js/ahcfree-world.js (Natural Earth, no tile server).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Ranges the map can show.
 *
 * @return array key => array('label' => button text, 'days' => int|null, 'cmp' => comparison text)
 */
function ahcfree_cmap_ranges()
{
    return array(
        'today' => array('label' => 'Today', 'days' => 1, 'cmp' => 'vs. same time yesterday'),
        '7' => array('label' => '7 days', 'days' => 7, 'cmp' => 'vs. the previous 7 days'),
        '30' => array('label' => '30 days', 'days' => 30, 'cmp' => 'vs. the previous 30 days'),
        'all' => array('label' => 'All time', 'days' => null, 'cmp' => ''),
    );
}

/**
 * @param string $value
 * @return string A key of ahcfree_cmap_ranges().
 */
function ahcfree_cmap_normalize_range($value)
{
    $value = strtolower(trim((string) $value));
    $ranges = ahcfree_cmap_ranges();
    return isset($ranges[$value]) ? $value : 'today';
}

/**
 * Visitors per country for a range, plus the previous period for comparison.
 *
 * A visitor = one row of ahc_recent_visitors (one per visitor per day), the
 * same unit as the "Visitors" numbers elsewhere. Visitors whose country is
 * unknown are not counted.
 *
 * @param string $range A key of ahcfree_cmap_ranges().
 * @return array {range, cmp, total, prev_total, countries: [{c, n, v, p, la, lo}]} sorted by visitors.
 */
function ahcfree_get_country_map_data($range)
{
    global $wpdb;

    $range = ahcfree_cmap_normalize_range($range);
    $ranges = ahcfree_cmap_ranges();
    $site_id = get_current_blog_id();
    $counts = array(); // ctr_id => array(cur, prev)
    $has_prev = false;

    if ($range === 'all') {
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT ctr_id, ctr_visitors AS cur FROM `ahc_countries` WHERE site_id = %d AND ctr_visitors > 0",
            $site_id
        ));
        foreach ((array) $rows as $row) {
            $counts[(int) $row->ctr_id] = array((int) $row->cur, 0);
        }
    } else {
        // Current period: from local midnight (days-1) days ago until now.
        // Previous period: the same span shifted back by `days` (so "today so
        // far" is compared with yesterday up to the same time).
        $days = (int) $ranges[$range]['days'];
        try {
            $tz = new DateTimeZone(ahcfree_get_timezone_string());
        } catch (Exception $e) {
            $tz = new DateTimeZone('UTC');
        }
        $utc = new DateTimeZone('UTC');
        $now = new DateTime('now', $tz);
        $from = new DateTime('today', $tz);
        $from->modify('-' . ($days - 1) . ' days');
        $p_from = (clone $from)->modify('-' . $days . ' days');
        $p_to = (clone $now)->modify('-' . $days . ' days');

        foreach (array($now, $from, $p_from, $p_to) as $d) {
            $d->setTimezone($utc); // vtr_date / vtr_time are stored in UTC
        }
        $f = 'Y-m-d H:i:s';

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT r.ctr_id,
                    SUM(TIMESTAMP(r.vtr_date, r.vtr_time) >= %s) AS cur,
                    SUM(TIMESTAMP(r.vtr_date, r.vtr_time) < %s) AS prev
             FROM `ahc_recent_visitors` AS r
             WHERE r.site_id = %d AND r.ctr_id IS NOT NULL
               AND r.vtr_date BETWEEN %s AND %s
               AND TIMESTAMP(r.vtr_date, r.vtr_time) >= %s
             GROUP BY r.ctr_id",
            $from->format($f),
            $p_to->format($f),
            $site_id,
            $p_from->format('Y-m-d'),
            $now->format('Y-m-d'),
            $p_from->format($f)
        ));
        foreach ((array) $rows as $row) {
            $counts[(int) $row->ctr_id] = array((int) $row->cur, (int) $row->prev);
        }
        $has_prev = true;
    }

    $countries = array();
    $total = 0;
    $prev_total = 0;
    if ($counts) {
        $ids = implode(',', array_map('intval', array_keys($counts)));
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integer list built above.
        $info = $wpdb->get_results("SELECT ctr_id, ctr_name, ctr_internet_code, ctr_latitude, ctr_longitude FROM `ahc_countries` WHERE ctr_id IN ($ids)");
        foreach ((array) $info as $c) {
            list($cur, $prev) = $counts[(int) $c->ctr_id];
            $prev_total += $prev;
            // "XX" = country unknown: not a place on the map.
            if ($cur <= 0 || strtoupper((string) $c->ctr_internet_code) === 'XX') {
                continue;
            }
            $total += $cur;
            $countries[] = array(
                'c' => strtoupper((string) $c->ctr_internet_code),
                'n' => (string) $c->ctr_name,
                'v' => $cur,
                'p' => $has_prev ? $prev : null,
                'la' => (float) $c->ctr_latitude,
                'lo' => (float) $c->ctr_longitude,
            );
        }
        usort($countries, function ($a, $b) {
            return $b['v'] - $a['v'];
        });
    }

    return array(
        'range' => $range,
        'cmp' => $ranges[$range]['cmp'],
        'total' => $total,
        'prev_total' => $has_prev ? $prev_total : null,
        'countries' => $countries,
    );
}

/**
 * AJAX: map data for another range (dashboard switcher).
 */
function ahcfree_country_map_ajax()
{
    if (!check_ajax_referer('ahcfree_ajax_nonce', 'ahcfree_nonce', false)) {
        wp_send_json(array('success' => false, 'message' => 'Security check failed. Please reload the page and try again.'), 403);
    }
    $range = isset($_POST['range']) ? sanitize_text_field(wp_unslash($_POST['range'])) : 'today';
    wp_send_json(array('success' => true, 'data' => ahcfree_get_country_map_data($range)));
}
add_action('wp_ajax_ahcfree_country_map', 'ahcfree_country_map_ajax');

/**
 * Enqueues Leaflet, the world borders and the map script.
 */
function ahcfree_cmap_enqueue()
{
    if (!wp_style_is('ahc_leaflet_css', 'registered')) {
        wp_register_style('ahc_leaflet_css', plugins_url('css/leaflet.css', AHCFREE_PLUGIN_MAIN_FILE), array(), '1.4.0');
    }
    if (!wp_script_is('ahc_leaflet_js', 'registered')) {
        wp_register_script('ahc_leaflet_js', plugins_url('js/leaflet.js', AHCFREE_PLUGIN_MAIN_FILE), array(), '1.4.0', true);
    }
    wp_enqueue_style('ahc_leaflet_css');
    $dir = AHCFREE_PLUGIN_ROOT_DIR . '/js/';
    wp_enqueue_script('ahcfree_world_js', plugins_url('js/ahcfree-world.js', AHCFREE_PLUGIN_MAIN_FILE), array(), AHCFREE_VERSION . '.' . @filemtime($dir . 'ahcfree-world.js'), true);
    wp_enqueue_script('ahcfree_cmap_js', plugins_url('js/ahcfree-country-map.js', AHCFREE_PLUGIN_MAIN_FILE), array('jquery', 'ahc_leaflet_js', 'ahcfree_world_js'), AHCFREE_VERSION . '.' . @filemtime($dir . 'ahcfree-country-map.js'), true);
}

/**
 * Map styles (printed once).
 *
 * @return string
 */
function ahcfree_cmap_styles()
{
    static $done = false;
    if ($done) {
        return '';
    }
    $done = true;
    return '<style>
.ahcfree-cmap{--cm-ink:#101828;--cm-ink2:#475467;--cm-ink3:#6b7486;--cm-line:#e6e9ef;--cm-sunken:#f4f6f9;--cm-accent:#2271b1;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:13px;color:var(--cm-ink)}
.ahcfree-cmap *{box-sizing:border-box}
.ahcfree-cmap-hd{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px 16px;margin:0 0 14px}
.ahcfree-cmap-sum{color:var(--cm-ink3);font-size:12.5px}
.ahcfree-cmap-sum b{color:var(--cm-ink);font-weight:600}
.ahcfree-cmap-seg{display:inline-flex;flex-wrap:wrap;padding:3px;border-radius:9px;background:var(--cm-sunken)}
.ahcfree-cmap-seg button{border:0;background:transparent;color:var(--cm-ink2);font-size:12px;font-weight:600;line-height:1.2;padding:6px 11px;border-radius:7px;cursor:pointer}
.ahcfree-cmap-seg button:hover{color:var(--cm-ink)}
.ahcfree-cmap-seg button[aria-pressed="true"]{background:#fff;color:var(--cm-ink);box-shadow:0 1px 3px rgba(16,24,40,.14)}
.ahcfree-cmap-seg button:focus{outline:none}.ahcfree-cmap-seg button:focus-visible{outline:2px solid var(--cm-accent);outline-offset:2px}
.ahcfree-cmap-body{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:18px;align-items:start}
.ahcfree-cmap.no-list .ahcfree-cmap-body{grid-template-columns:minmax(0,1fr)}
.ahcfree-cmap-mapwrap{position:relative;border-radius:10px;overflow:hidden;background:#f3f6fa}
.ahcfree-cmap-map{width:100%;background:#f3f6fa}
.ahcfree-cmap .leaflet-container{font-family:inherit;background:#f3f6fa}
.ahcfree-cmap.is-loading .ahcfree-cmap-mapwrap,.ahcfree-cmap.is-loading .ahcfree-cmap-list{opacity:.45;transition:opacity .15s}
.ahcfree-cmap-scale{position:absolute;left:12px;bottom:12px;z-index:500;padding:7px 10px;border-radius:8px;background:rgba(255,255,255,.92);color:var(--cm-ink2);font-size:11px;pointer-events:none}
.ahcfree-cmap-scale .sw{display:flex;margin:4px 0 2px}.ahcfree-cmap-scale .sw i{width:26px;height:8px}
.ahcfree-cmap-scale .lb{display:flex;justify-content:space-between;font-variant-numeric:tabular-nums}
.leaflet-tooltip.ahcfree-cmap-tip{padding:8px 11px;border:0;border-radius:8px;background:#101828;color:#fff;font-size:12px;line-height:1.5;box-shadow:0 8px 20px rgba(16,24,40,.25)}
.leaflet-tooltip.ahcfree-cmap-tip:before{display:none}
.ahcfree-cmap-tip b{font-size:13px}.ahcfree-cmap-tip .up{color:#6ce9a6}.ahcfree-cmap-tip .down{color:#fda29b}.ahcfree-cmap-tip .flat{color:#d0d5dd}
.ahc_main_container .ahcfree-cmap-side h3{display:flex;justify-content:space-between;margin:0 0 10px;padding:0;color:var(--cm-ink3);font-size:11.5px;font-weight:600;letter-spacing:.04em;text-transform:uppercase}
.ahcfree-cmap-list{list-style:none;margin:0;padding:0;display:grid;gap:3px}
.ahcfree-cmap-list.is-all{max-height:420px;overflow-y:auto;padding-right:4px}
.ahcfree-cmap-list li{display:grid;grid-template-columns:20px minmax(0,1fr) auto 56px;grid-template-areas:"f n v c" "f bar bar p";align-items:center;column-gap:8px;row-gap:4px;margin:0;padding:7px 8px;border-radius:8px;cursor:default}
.ahcfree-cmap-list li:hover,.ahcfree-cmap-list li.is-on{background:#f0f6fc}
.ahcfree-cmap-list img{grid-area:f;width:18px;height:12px;margin-top:3px;align-self:start;border-radius:2px}
.ahcfree-cmap-list .n{grid-area:n;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:500}
.ahcfree-cmap-list .v{grid-area:v;font-weight:700;font-variant-numeric:tabular-nums}
.ahcfree-cmap-list .c{grid-area:c;text-align:right;font-size:11.5px;font-weight:600;white-space:nowrap}
.ahcfree-cmap-list .bar{grid-area:bar;height:5px;border-radius:3px;background:#eef1f5;overflow:hidden}
.ahcfree-cmap-list .bar i{display:block;height:100%;border-radius:3px;background:var(--cm-accent)}
.ahcfree-cmap-list .p{grid-area:p;text-align:right;color:var(--cm-ink3);font-size:11.5px;font-variant-numeric:tabular-nums}
.ahcfree-cmap .up{color:#067647}.ahcfree-cmap .down{color:#b42318}.ahcfree-cmap .flat{color:#98a2b3}.ahcfree-cmap .new{color:#2271b1}
.ahcfree-cmap-more{margin-top:8px;padding:0;border:0;background:none;color:var(--cm-accent);font-size:12px;font-weight:600;cursor:pointer}
.ahcfree-cmap-more[hidden]{display:none}
.ahcfree-cmap-locked{position:relative;min-height:300px}
.ahcfree-cmap-locked-data{overflow:hidden;filter:blur(3px);opacity:.75;pointer-events:none;user-select:none}
.ahcfree-cmap-locked .vtrts-locked__overlay{top:28px;border-radius:10px}
.ahcfree-cmap-empty{padding:18px 8px;color:var(--cm-ink3);text-align:center}
.ahcfree-cmap-foot{margin-top:12px;color:var(--cm-ink3);font-size:12px}
@media (max-width:900px){.ahcfree-cmap-body{grid-template-columns:minmax(0,1fr)}}
@media (max-width:600px){.ahcfree-cmap-scale{left:8px;bottom:8px;padding:4px 7px;font-size:10px}.ahcfree-cmap-scale .sw i{width:14px;height:6px}}
</style>';
}

/**
 * Renders the map component.
 *
 * @param array $args range, show_list (bool), lock_list (bool), switcher (bool), height (int px), footer (string HTML)
 * @return string HTML
 */
function ahcfree_render_country_map($args = array())
{
    $args = wp_parse_args($args, array(
        'range' => 'today',
        'show_list' => true,
        'lock_list' => false, // free dashboard: the ranked list is a Pro teaser (illustrative sample)
        'switcher' => false,
        'height' => 430,
        'footer' => '',
    ));
    $range = ahcfree_cmap_normalize_range($args['range']);
    $height = max(200, min(900, (int) $args['height']));

    ahcfree_cmap_enqueue();

    $config = array(
        'data' => ahcfree_get_country_map_data($range),
        'flags' => plugins_url('images/flags/', AHCFREE_PLUGIN_MAIN_FILE),
        'list' => $args['show_list'] && !$args['lock_list'],
    );
    if ($args['switcher']) {
        $config['ajax'] = admin_url('admin-ajax.php');
        $config['nonce'] = wp_create_nonce('ahcfree_ajax_nonce');
    }

    $html = ahcfree_cmap_styles();
    $html .= '<div class="ahcfree-cmap' . ($args['show_list'] ? '' : ' no-list') . '" data-config="' . esc_attr(wp_json_encode($config)) . '">';
    $html .= '<div class="ahcfree-cmap-hd"><div class="ahcfree-cmap-sum" aria-live="polite"></div>';
    if ($args['switcher']) {
        $html .= '<div class="ahcfree-cmap-seg" role="group" aria-label="Map range">';
        foreach (ahcfree_cmap_ranges() as $key => $r) {
            $html .= '<button type="button" data-range="' . esc_attr($key) . '" aria-pressed="' . ($key === $range ? 'true' : 'false') . '">' . esc_html($r['label']) . '</button>';
        }
        $html .= '</div>';
    }
    $html .= '</div>';
    $html .= '<div class="ahcfree-cmap-body">';
    $html .= '<div class="ahcfree-cmap-mapwrap"><div class="ahcfree-cmap-map" style="height:' . $height . 'px" role="img" aria-label="Map of visitors by country"></div>';
    $html .= '<div class="ahcfree-cmap-scale" aria-hidden="true">Visitors<div class="sw"><i style="background:#dbe8f6"></i><i style="background:#a9c8ea"></i><i style="background:#6fa3d8"></i><i style="background:#3a7cc0"></i><i style="background:#1d4f8a"></i></div><div class="lb"><span class="lo">1</span><span class="hi"></span></div></div></div>';
    if ($args['show_list'] && $args['lock_list']) {
        $html .= ahcfree_cmap_locked_list();
    } elseif ($args['show_list']) {
        $html .= '<div class="ahcfree-cmap-side"><h3><span>Top countries</span><span>Visitors</span></h3><ul class="ahcfree-cmap-list"></ul><button type="button" class="ahcfree-cmap-more" hidden></button></div>';
    }
    $html .= '</div>';
    if ($args['footer'] !== '') {
        $html .= '<div class="ahcfree-cmap-foot">' . $args['footer'] . '</div>';
    }
    $html .= '</div>';

    return $html;
}

/**
 * Free version: the ranked country list is a Pro feature. Shows a blurred,
 * illustrative sample (never the site's real data) with an upgrade prompt.
 *
 * @return string HTML
 */
function ahcfree_cmap_locked_list()
{
    $sample = array(
        array('us', 'United States', 1240, 'up', '▲ 12%', 34),
        array('gb', 'United Kingdom', 865, 'up', '▲ 8%', 24),
        array('de', 'Germany', 612, 'down', '▼ 3%', 17),
        array('in', 'India', 540, 'up', '▲ 21%', 15),
        array('ca', 'Canada', 398, 'new', 'New', 10),
    );
    $flags = plugins_url('images/flags/', AHCFREE_PLUGIN_MAIN_FILE);
    $top = $sample[0][2];
    $items = '';
    foreach ($sample as $s) {
        $items .= '<li><img src="' . esc_url($flags . $s[0] . '.png') . '" alt="">'
            . '<span class="n">' . esc_html($s[1]) . '</span>'
            . '<span class="v">' . esc_html(number_format_i18n($s[2])) . '</span>'
            . '<span class="c ' . esc_attr($s[3]) . '">' . esc_html($s[4]) . '</span>'
            . '<span class="bar"><i style="width:' . round($s[2] / $top * 100, 1) . '%"></i></span>'
            . '<span class="p">' . (int) $s[5] . '%</span></li>';
    }
    $upgrade_url = 'https://www.wp-buy.com/product/visitors-traffic-real-time-statistics-pro/?attribute_license=Single%20License%2029$&countries_list=true';

    return '<div class="ahcfree-cmap-side ahcfree-cmap-locked">'
        . '<h3><span>Top countries</span><span>Visitors</span></h3>'
        . '<div class="ahcfree-cmap-locked-data" aria-hidden="true"><ul class="ahcfree-cmap-list">' . $items . '</ul></div>'
        . '<div class="vtrts-locked__overlay">'
        . '<div class="vtrts-locked__lock"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="5" y="11" width="14" height="9" rx="2" stroke="#fff" stroke-width="2"/><path d="M8 11V8a4 4 0 018 0v3" stroke="#fff" stroke-width="2"/></svg></div>'
        . '<div class="vtrts-locked__headline">See your top countries</div>'
        . '<div class="vtrts-locked__subline">Pro ranks every country by visitors, with share and change vs. the previous period.</div>'
        . '<a class="vtrts-locked__btn" target="_blank" rel="noopener" href="' . esc_url($upgrade_url) . '">Unlock with Pro</a>'
        . '</div></div>';
}
