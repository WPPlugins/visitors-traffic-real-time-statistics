<?php
add_shortcode('ahc_stats_widget',  'ahc_stats_widget_func');
//[ahc_stats_widget title="" fontsize="16" fonttype="" display_today_visitors=true display_today_pageviwes=true display_total_visitors=true display_total_pageviwes=true ]
// Hook to run when the plugin is activated

function ahcfree_admin_notice_to_set_timezone()
{
    // Get the custom timezone value
    $ahcfree_custom_timezone = get_option('ahcfree_custom_timezone', false);

    // Check if the timezone is invalid or empty
    if (!$ahcfree_custom_timezone || !in_array($ahcfree_custom_timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL))) {
        $class = 'notice notice-error';
        $name = 'Visitor Traffic Real Time Statistics Free - Invalid Timezone';
        $message = sprintf(
            __('Invalid timezone. Please open the <a href="%s">settings</a> page and select your timezone.'),
            esc_url(admin_url('admin.php?page=ahc_hits_counter_settings'))
        );

        printf(
            '<br><div class="%1$s" style="padding-top:5px;"><b>%2$s</b><p>%3$s</p></div>',
            esc_attr($class),
            esc_html($name),
            $message
        );
    }
}
add_action('admin_notices', 'ahcfree_admin_notice_to_set_timezone');

function ahc_stats_widget_func($instance = [])
{

    $args = shortcode_atts(array(

        'fontsize' => '14',
        'title' => '',
        'fonttype' => '',
        'display_today_visitors' => "true",
        'display_today_pageviwes' => "true",
        'display_total_visitors' => "true",
        'display_total_pageviwes' => "true"


    ), $instance);


    $ret  = '';


    $ahc_sum_stats = ahcfree_get_summary_statistics();
    // 8.18: no empty heading, no invalid "font-family: !important" when the
    // option is not set, and every label is "Label: value".
    $ret .= (trim((string) $args['title']) !== '') ? '<h3 class="ahc_stats_widget_title">' . esc_html($args['title']) . '</h3>' : '';

    $fontsize = intval($args['fontsize']) > 0 ? intval($args['fontsize']) : 14;
    $style = 'list-style:none; font-size:' . $fontsize . 'px !important;';
    if (trim((string) $args['fonttype']) !== '') {
        $style .= ' font-family:' . $args['fonttype'] . ' !important;';
    }
    $ret .= '<ul class="ahc_stats_widget" style="' . esc_attr($style) . '">';

    if ($args['display_today_visitors'] != 'false' && $args['display_today_visitors']  != false) {
        $ret .= ahcfree_stats_widget_item(__("Today's visitors:", 'visitors-traffic-real-time-statistics'), $ahc_sum_stats['today']['visitors']);
    }
    if ($args['display_today_pageviwes']  != 'false' && $args['display_today_pageviwes']  != false) {
        $ret .= ahcfree_stats_widget_item(__("Today's page views", 'visitors-traffic-real-time-statistics'), $ahc_sum_stats['today']['visits']);
    }

    if ($args['display_total_visitors'] != 'false' && $args['display_total_visitors'] != false) {
        $ret .= ahcfree_stats_widget_item(__("Total visitors", 'visitors-traffic-real-time-statistics'), $ahc_sum_stats['total']['visitors']);
    }

    if ($args['display_total_pageviwes'] != 'false' && $args['display_total_pageviwes'] != false) {
        $ret .= ahcfree_stats_widget_item(__("Total page views", 'visitors-traffic-real-time-statistics'), $ahc_sum_stats['total']['visits']);
    }


    $ret .= '</ul>';


    return  $ret;
}

/**
 * Dashboard box badge: today vs. yesterday at the same time.
 * Nothing to compare (both 0) shows a neutral dash instead of a green "0%",
 * and a day with visits after an empty one shows "New" instead of "0%".
 *
 * @param int $today
 * @param int $yesterday
 * @return string HTML
 */
function ahcfree_change_badge($today, $yesterday)
{
    $today = (int) $today;
    $yesterday = (int) $yesterday;
    if ($yesterday <= 0) {
        return $today > 0
            ? '<span class="ahcfree-mbox-badge ahcfree-mbox-badge-up">&#8593; New</span>'
            : '<span class="ahcfree-mbox-badge ahcfree-mbox-badge-neutral">&mdash;</span>';
    }
    $pct = round((($today - $yesterday) / $yesterday) * 100, 1);
    $up = $pct >= 0;
    return '<span class="ahcfree-mbox-badge ' . ($up ? 'ahcfree-mbox-badge-up' : 'ahcfree-mbox-badge-down') . '">' . ($up ? '&#8593;' : '&#8595;') . ' ' . abs($pct) . '%</span>';
}

/**
 * One "Label: value" row of the statistics box / widget. The label keeps its
 * translatable text; a trailing colon is normalized so every row looks alike.
 *
 * @param string $label
 * @param int    $value
 * @return string
 */
function ahcfree_stats_widget_item($label, $value)
{
    $label = rtrim((string) $label, " :\t");
    return '<li><b>' . esc_html($label) . ':</b> <span>' . esc_html(ahcfree_NumFormat(intval($value))) . '</span></li>';
}


add_shortcode('ahc_today_visitors',  'ahc_today_visitors_func');

function ahc_today_visitors_func()
{

    $ahc_sum_stats = ahcfree_get_visitors_visits_in_period('today');
    return ahcfree_NumFormat(intval($ahc_sum_stats['visitors']));
}


add_shortcode('ahc_today_visits',  'ahc_today_visits_func');

function ahc_today_visits_func()
{

    $ahc_sum_stats = ahcfree_get_visitors_visits_in_period('today');
    return ahcfree_NumFormat(intval($ahc_sum_stats['visits']));
}

add_shortcode('ahc_total_visitors',  'ahc_total_visitors_func');

function ahc_total_visitors_func()
{

    $ahc_sum_stats = ahcfree_get_visitors_visits_in_period('total');
    return ahcfree_NumFormat(intval($ahc_sum_stats['visitors']));
}

add_shortcode('ahc_total_visits',  'ahc_total_visits_func');

function ahc_total_visits_func()
{

    $ahc_sum_stats = ahcfree_get_visitors_visits_in_period('total');
    return ahcfree_NumFormat(intval($ahc_sum_stats['visits']));
}


add_shortcode('ahc_yesterday_total_visits',  'ahc_yesterday_total_visits_func');

function ahc_yesterday_total_visits_func()
{

    $ahc_sum_stats = ahcfree_get_visitors_visits_in_period('yesterday');
    return ahcfree_NumFormat(intval($ahc_sum_stats['visits']));
}
add_shortcode('ahc_yesterday_total_visitors',  'ahc_yesterday_total_visitors_func');

function ahc_yesterday_total_visitors_func()
{

    $ahc_sum_stats = ahcfree_get_visitors_visits_in_period('yesterday');
    return ahcfree_NumFormat(intval($ahc_sum_stats['visitors']));
}


/**
 * Recursive sanitation for text or array
 * 
 * @param $array_or_string (array|string)
 * @since  0.1
 * @return mixed
 */
function ahc_free_sanitize_text_or_array_field($array_or_string)
{
    if (is_string($array_or_string)) {
        $array_or_string = sanitize_text_field($array_or_string);
    } elseif (is_array($array_or_string)) {
        foreach ($array_or_string as $key => &$value) {
            if (is_array($value)) {
                $value = ahc_free_sanitize_text_or_array_field($value);
            } else {
                $value = sanitize_text_field($value);
            }
        }
    }

    return $array_or_string;
}



function vtrts_free_top_bar_enqueue_style()
{
    wp_enqueue_style('admin-bar');
    $custom_css = '
    .canvasjs-chart-credit{
        display: none !important;
    }
    #vtrtsFreeChart canvas {
    border-radius: 6px;
}

.vtrts-free-adminbar-weekly-title {
    font-weight: bold;
    font-size: 14px;
    color: #fff;
    margin-bottom: 6px;
}

        #wpadminbar #wp-admin-bar-vtrts_free_top_button .ab-icon:before {
            content: "\f185";
            color: #1DAE22;
            top: 3px;
        }
    #wp-admin-bar-vtrts_pro_top_button .ab-item {
        min-width: 180px;
    }
    .vtrts-free-adminbar-dropdown {
        min-width: 420px ;
        padding: 18px 18px 12px 18px;
        background: #23282d;
        color: #fff;
        border-radius: 8px;
        box-shadow: 0 4px 24px rgba(0,0,0,0.15);
        margin-top: 10px;
    }
    .vtrts-free-adminbar-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px 18px; /* row-gap column-gap */
        margin-bottom: 18px;
    }
    .vtrts-free-adminbar-card {
        background: #2c3338;
        border-radius: 8px;
        padding: 18px 18px 12px 18px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }
    /* Extra margin for the right column */
    .vtrts-free-adminbar-card:nth-child(2),
    .vtrts-free-adminbar-card:nth-child(4) {
        margin-left: 10px !important;
        padding-left: 10px !important;
                padding-top: 6px !important;

        margin-right: 10px !important;
        padding-right : 10px !important;
        margin-top: 10px !important;
    }
    .vtrts-free-adminbar-card:nth-child(1),
    .vtrts-free-adminbar-card:nth-child(3) {
        margin-left: 10px !important;
        padding-left: 10px !important;
                padding-top: 6px !important;

        margin-top: 10px !important;
                padding-right : 10px !important;

    }
    /* Extra margin for the bottom row */
    .vtrts-free-adminbar-card:nth-child(3),
    .vtrts-free-adminbar-card:nth-child(4) {
        margin-top: 6px !important;
        padding-top: 6px !important;
        margin-top: 10px !important;
    }
    .vtrts-free-adminbar-card-title {
        font-size: 14px;
        font-weight: 800;
        margin-bottom: 6px;
        color: #fff;
    }
    .vtrts-free-adminbar-card-value {
        font-size: 22px;
        font-weight: bold;
        color: #1DAE22;
        margin-bottom: 4px;
    }
    .vtrts-free-adminbar-card-sub {
        font-size: 12px;
        color: #aaa;
    }
    .vtrts-free-adminbar-btn-wrap {
        text-align: center;
        margin-top: 8px;
    }

    #wp-admin-bar-vtrts_free_top_button .ab-item{
    min-width: 80px !important;
        padding: 0px !important;
    .vtrts-free-adminbar-btn {
        display: inline-block;
        background: #1DAE22;
        color: #fff !important;
        font-weight: bold;
        padding: 8px 28px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 15px;
        transition: background 0.2s;
        margin-top: 8px;
    }
    .vtrts-free-adminbar-btn:hover {
        background: #15991b;
        color: #fff !important;
    }

    .vtrts-free-adminbar-dropdown-wrap { min-width: 0; padding: 0; }
    #wpadminbar #wp-admin-bar-vtrts_free_top_button .vtrts-free-adminbar-dropdown { display: none; position: absolute; left: 0; top: 100%; z-index: 99999; }
    #wpadminbar #wp-admin-bar-vtrts_free_top_button:hover .vtrts-free-adminbar-dropdown { display: block; }
    
        .ab-empty-item #wp-admin-bar-vtrts_free_top_button-default .ab-empty-item{
    height:0px !important;
    padding :0px !important;
     }
            #wpadminbar .quicklinks .ab-empty-item{
        padding:0px !important;
    }
    .vtrts-free-adminbar-dropdown {
    min-width: 420px;
    padding: 18px 18px 12px 18px;
    background: #23282d;
    color: #fff;
    border-radius: 12px; /* more rounded */
    box-shadow: 0 8px 32px rgba(0,0,0,0.25); /* deeper shadow */
    margin-top: 10px;
}

.vtrts-free-adminbar-btn-wrap {
    text-align: center;
    margin-top: 18px; /* more space above */
}

.vtrts-free-adminbar-btn {
    display: inline-block;
    background: #1DAE22;
    color: #fff !important;
    font-weight: bold;
    padding: 5px 22px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 17px;
    transition: background 0.2s, box-shadow 0.2s;
    margin-top: 8px;
    box-shadow: 0 2px 8px rgba(29,174,34,0.15);
    text-align: center;
    line-height: 1.6;
    
}
.vtrts-free-adminbar-btn:hover {
    background: #15991b;
    color: #fff !important;
    box-shadow: 0 4px 16px rgba(29,174,34,0.25);
}
    

';
    wp_add_inline_style('admin-bar', $custom_css);
}
function ahcfree_get_visits_and_visitors_by_day_range($start_date, $end_date)
{
    global $wpdb;

    // Initialize day map
    $day_map = [];
    $current = new DateTime($start_date);
    $end = new DateTime($end_date);
    $end->modify('+1 day');

    while ($current < $end) {
        $day_key = $current->format('Y-m-d');
        $day_map[$day_key] = [
            'day' => $day_key,
            'visitors' => 0,
            'visits' => 0
        ];
        $current->modify('+1 day');
    }

    // Query actual data from ahc_visitors
    $results = $wpdb->get_results(
        $wpdb->prepare("
            SELECT DATE(`vst_date`) as day, 
                   SUM(`vst_visitors`) as visitors, 
                   SUM(`vst_visits`) as visits
            FROM `ahc_visitors`
            WHERE DATE(`vst_date`) BETWEEN %s AND %s
              AND `site_id` = %d
            GROUP BY day
            ORDER BY day ASC
        ", $start_date, $end_date, get_current_blog_id()),
        ARRAY_A
    );

    // Fill day map with real data
    foreach ($results as $row) {
        if (isset($day_map[$row['day']])) {
            $day_map[$row['day']]['visitors'] = (int)$row['visitors'];
            $day_map[$row['day']]['visits'] = (int)$row['visits'];
        }
    }

    // Prepare chart arrays
    $dates = [];
    $visitors = [];
    $visits = [];

    foreach ($day_map as $day_data) {
        $dates[] = date('d/m', strtotime($day_data['day']));
        $visitors[] = $day_data['visitors'];
        $visits[] = $day_data['visits'];
    }

    return [
        'dates' => $dates,
        'visitors' => $visitors,
        'visits' => $visits
    ];
}

// Enqueue CanvasJS for Free version
function enqueue_canvasjs_free()
{
    wp_enqueue_script('canvasjs-free', 'https://cdn.canvasjs.com/canvasjs.min.js', array(), null, true);
}

// Main function to add admin bar items for Free version
function vtrts_free_add_items($admin_bar)
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $ahc_sum_stat = ahcfree_get_summary_statistics();

    // Build chart data
    $chart_data = ahcfree_get_visits_and_visitors_by_day_range(
        date('Y-m-d', strtotime('-6 days')),
        date('Y-m-d')
    );

    // Store data for use in footer
    $GLOBALS['vtrts_free_chart_data'] = [
        'labels' => $chart_data['dates'],
        'data' => $chart_data['visitors']
    ];

    // Chart HTML
    $chart_html = '<div class="vtrts-free-adminbar-weekly">'
        . '<div class="vtrts-free-adminbar-weekly-title">' . __('Visitors - Last 7 Days', 'visitors-traffic-real-time-statistics') . '</div>'
        . '<div id="vtrtsFreeChart" style="height: 200px; width: 420px; background-color: #23282d; border-radius: 6px;"></div>'
        . '</div>';

    // Build dropdown HTML
    $dropdown_html = '<div class="vtrts-free-adminbar-dropdown">'
        . '<div class="vtrts-free-adminbar-grid">'
        . '<div class="vtrts-free-adminbar-card">'
        . '<div class="vtrts-free-adminbar-card-title">' . __('Visitors Today', 'visitors-traffic-real-time-statistics') . '</div>'
        . '<div class="vtrts-free-adminbar-card-value">' . ahcfree_NumFormat($ahc_sum_stat['today']['visitors']) . '</div>'
        . '<div class="vtrts-free-adminbar-card-sub">' . sprintf(__('%s visitors yesterday', 'visitors-traffic-real-time-statistics'), ahcfree_NumFormat($ahc_sum_stat['yesterday']['visitors'])) . '</div>'
        . '</div>'
        . '<div class="vtrts-free-adminbar-card">'
        . '<div class="vtrts-free-adminbar-card-title">' . __('Views Today', 'visitors-traffic-real-time-statistics') . '</div>'
        . '<div class="vtrts-free-adminbar-card-value">' . ahcfree_NumFormat($ahc_sum_stat['today']['visits']) . '</div>'
        . '<div class="vtrts-free-adminbar-card-sub">' . sprintf(__('%s views yesterday', 'visitors-traffic-real-time-statistics'), ahcfree_NumFormat($ahc_sum_stat['yesterday']['visits'])) . '</div>'
        . '</div>'
        . '<div class="vtrts-free-adminbar-card">'
        . '<div class="vtrts-free-adminbar-card-title">' . __('Total Visitors', 'visitors-traffic-real-time-statistics') . '</div>'
        . '<div class="vtrts-free-adminbar-card-value">' . ahcfree_NumFormat($ahc_sum_stat['total']['visitors']) . '</div>'
        . '<div class="vtrts-free-adminbar-card-sub">' . __('All Time', 'visitors-traffic-real-time-statistics') . '</div>'
        . '</div>'
        . '<div class="vtrts-free-adminbar-card">'
        . '<div class="vtrts-free-adminbar-card-title">' . __('Total Views', 'visitors-traffic-real-time-statistics') . '</div>'
        . '<div class="vtrts-free-adminbar-card-value">' . ahcfree_NumFormat($ahc_sum_stat['total']['visits']) . '</div>'
        . '<div class="vtrts-free-adminbar-card-sub">' . __('All Time', 'visitors-traffic-real-time-statistics') . '</div>'
        . '</div>'
        . '</div>' . $chart_html
        . '<div class="vtrts-free-adminbar-btn-wrap">'
        . '<a href="' . esc_url(admin_url('admin.php?page=ahc_hits_counter_menu_free')) . '" class="vtrts-free-adminbar-btn">'
        . __('Explore Details', 'visitors-traffic-real-time-statistics') . '</a>'
        . '</div>'
        . '</div>';

    // Menu title - Static "Stats" text
    $menu_title = '<span class="ab-icon"></span> ' . __('Stats', 'visitors-traffic-real-time-statistics');

    $admin_bar->add_menu(array(
        'id'    => 'vtrts_free_top_button',
        'title' => $menu_title,
        'href'  => false,
        'meta'  => array(
            'title' => __('Visitor Traffic Real Time Statistics', 'visitors-traffic-real-time-statistics'),
            'class' => 'vtrts-free-admin-bar',
        )
    ));

    $admin_bar->add_menu(array(
        'id'     => 'vtrts_free_top_button_dropdown',
        'parent' => 'vtrts_free_top_button',
        'title'  => $dropdown_html,
        'href'   => false,
        'meta'   => array('class' => 'vtrts-free-adminbar-dropdown-wrap')
    ));
}

// Chart rendering function for Free version
function vtrts_free_adminbar_chart()
{
    if (!isset($GLOBALS['vtrts_free_chart_data'])) return;

    $chart_data = $GLOBALS['vtrts_free_chart_data'];
    $data_points = [];

    foreach ($chart_data['labels'] as $index => $label) {
        $data_points[] = [
            'label' => $label,
            'y'     => isset($chart_data['data'][$index]) ? (int)$chart_data['data'][$index] : 0
        ];
    }
?>
    <script type="text/javascript">
        document.addEventListener("DOMContentLoaded", function() {
            const dataPoints = <?php echo json_encode($data_points, JSON_NUMERIC_CHECK); ?>;

            function calculateYAxisSettings(dataPoints) {
                if (!dataPoints || dataPoints.length === 0) {
                    return {
                        interval: 1,
                        maximum: 10
                    };
                }

                // Find min and max values
                const values = dataPoints.map(point => point.y);
                const maxValue = Math.max(...values);

                // If all values are the same or very small
                if (maxValue <= 1) {
                    return {
                        interval: 1,
                        maximum: null
                    };
                }

                // بما أن الشارت يستخدم includeZero:true فالنطاق الفعلي هو [0, maxValue]
                // نحسب الـ interval على أساس maxValue لضمان عدد معقول من الـ labels (5-8 labels)
                let interval;

                if (maxValue <= 10) {
                    interval = 1;        //  1, 2, 3, ..., 10
                } else if (maxValue <= 20) {
                    interval = 5;        //  5, 10, 15, 20
                } else if (maxValue <= 50) {
                    interval = 10;       //  10, 20, 30, 40, 50
                } else if (maxValue <= 100) {
                    interval = 20;       //  20, 40, 60, 80, 100
                } else if (maxValue <= 200) {
                    interval = 50;       //  50, 100, 150, 200
                } else if (maxValue <= 500) {
                    interval = 100;      //  100, 200, 300, 400, 500
                } else if (maxValue <= 1000) {
                    interval = 200;      //  200, 400, 600, 800, 1000
                } else if (maxValue <= 5000) {
                    interval = 1000;     //  1K, 2K, 3K, 4K, 5K
                } else if (maxValue <= 10000) {
                    interval = 2000;     //  2K, 4K, 6K, 8K, 10K
                } else if (maxValue <= 50000) {
                    interval = 10000;    //  10K, 20K, 30K, 40K, 50K
                } else if (maxValue <= 100000) {
                    interval = 20000;    //  20K, 40K, 60K, 80K, 100K
                } else {
                    // للأرقام الضخمة: قسم إلى ~5 intervals
                    const magnitude = Math.pow(10, Math.floor(Math.log10(maxValue)) - 1);
                    interval = Math.ceil(maxValue / 5 / magnitude) * magnitude;
                }

                return {
                    interval: interval,
                    maximum: null // Let CanvasJS decide the maximum
                };
            }

            const yAxisSettings = calculateYAxisSettings(dataPoints);

            const chart = new CanvasJS.Chart("vtrtsFreeChart", {
                backgroundColor: "#23282d",
                animationEnabled: true,
                width: 420,
                height: 200,
                axisX: {
                    labelFontColor: "#ccc",
                    lineColor: "#444",
                    tickColor: "#444"
                },
                axisY: {
                    labelFontColor: "#ccc",
                    lineColor: "#444",
                    tickColor: "#444",
                    gridColor: "#444",
                    includeZero: true,
                    interval: yAxisSettings.interval,
                    maximum: yAxisSettings.maximum,
                    // Ensure labels are always whole numbers with thousands separator
                    labelFormatter: function(e) {
                        return Math.round(e.value).toLocaleString('en-US');
                    }
                },
                legend: {
                    fontColor: "#fff",
                    fontSize: 12,
                    horizontalAlign: "center",
                    verticalAlign: "bottom",
                    dockInsidePlotArea: false
                },
                data: [{
                    type: "line",
                    name: "Visitors",
                    showInLegend: true,
                    markerType: "circle",
                    markerSize: 8,
                    markerColor: "#1DAE22",
                    color: "#1DAE22",
                    lineThickness: 2,
                    dataPoints: dataPoints
                }]
            });

            chart.render();
        });
    </script>
    <?php
}
/**
 * Called when plugin is activated or upgraded
 *
 * @uses add_option()
 * @uses get_option()
 *
 * @return void
 */


function ahcfree_localtime($format = 'Y-m-d H:i:s')
{
    $timezone_name = ahcfree_get_timezone_string();

    try {
        $timezone = new DateTimeZone($timezone_name);
        $datetime = new DateTime('now', $timezone);
        return $datetime->format($format);
    } catch (Exception $e) {
        error_log('ahcfree_localtime error: ' . $e->getMessage());
        $datetime = new DateTime('now', new DateTimeZone('UTC'));
        return $datetime->format($format);
    }
}


function vtrts_free_remove_dokan_js_files()
{
    if (isset($_GET['page']) && $_GET['page'] == 'ahc_hits_counter_menu_free') {
        wp_dequeue_script('dokan-tinymce-plugin');
        wp_deregister_script('dokan-tinymce-plugin');
        wp_dequeue_script('dokan-moment');
        wp_deregister_script('dokan-moment');
        wp_dequeue_script('dokan-chart');
        wp_deregister_script('dokan-chart');
        wp_dequeue_script('vue-vendor');
        wp_deregister_script('vue-vendor');
        wp_dequeue_script('dokan-promo-notice-js');
        wp_deregister_script('dokan-promo-notice-js');
        wp_dequeue_script('dps-custom-admin-js');
        wp_deregister_script('dps-custom-admin-js');
    }
}
add_action('admin_print_scripts', 'vtrts_free_remove_dokan_js_files', 1);


function ahcfree_getVisitsTime($site_id = '')
{
    if ($site_id == '') {
        $site_id = get_current_blog_id();
    }
    global $wpdb;
    $table_exist = ahcfree_check_table_exists('ahc_visits_time');
    if ($table_exist) {
        if (!ahcfree_check_table_column_exists('ahc_visits_time', 'site_id')) {
            ahcfree_multisite_init();
        }
        $result = $wpdb->get_results("SELECT COUNT(  `vtm_id` ) cnt FROM ahc_visits_time where site_id =" . $site_id, OBJECT);
        if ($result !== false) {
            return $result[0]->cnt;
        }
    }
    return false;
}


/**
 * change plugin settings
 * @return void
 */

function ahcfree_savesettings()
{

    global $wpdb;

    $ahcproUserRoles_ = '';
    $ahcproExcludeRoles_  = '';
    $verify = isset($_POST['ahc_settings_send']) ? wp_verify_nonce(sanitize_text_field($_POST['ahc_settings_send']), 'ahc_settings_action') : false;

    if ($verify && current_user_can('manage_options')) {

        $set_hits_days = intval($_POST['set_hits_days']);
        $set_ajax_check = intval($_POST['set_ajax_check']);
        $posts_type = '';
        $set_ips = ahc_free_sanitize_text_or_array_field($_POST['set_ips']);

        $set_google_map = '';
        $ahcfree_hide_top_bar_icon = isset($_POST['ahcfree_hide_top_bar_icon']) ? intval($_POST['ahcfree_hide_top_bar_icon']) : '0';
        $ahcfree_ahcfree_haships = isset($_POST['ahcfree_ahcfree_haships']) ? intval($_POST['ahcfree_ahcfree_haships']) : '0';
        $delete_plugin_data = isset($_POST['delete_plugin_data']) ? intval($_POST['delete_plugin_data']) : '';

        $custom_timezone_offset = ahc_free_sanitize_text_or_array_field($_POST['set_custom_timezone']);
        if ($custom_timezone_offset && $custom_timezone_offset != '') {
            update_option('ahcfree_custom_timezone', $custom_timezone_offset);
        }

        $delete_plugin_data = (isset($delete_plugin_data)) ? intval($delete_plugin_data) : 0;
        update_option('ahcfree_ahcfree_haships', $ahcfree_ahcfree_haships);
        update_option('ahcfree_delete_plugin_data_on_uninstall', $delete_plugin_data);
        update_option('ahcfree_hide_top_bar_icon', $ahcfree_hide_top_bar_icon);

        $ahcproExcludeRoles = (isset($_POST['ahcproExcludeRoles']) && is_array($_POST['ahcproExcludeRoles'])) ? ahc_free_sanitize_text_or_array_field($_POST['ahcproExcludeRoles']) : ''; // sanitize inside the loop

        // 8.18: an empty selection is saved too (before, the last role could
        // never be removed, and an empty access list caused a PHP warning).
        $ahcproExcludeRoles_ = is_array($ahcproExcludeRoles) ? implode(',', $ahcproExcludeRoles) : '';
        update_option('ahcproExcludeRoles', $ahcproExcludeRoles_);

        $ahcproUserRoles = (isset($_POST['ahcproUserRoles']) && is_array($_POST['ahcproUserRoles'])) ? ahc_free_sanitize_text_or_array_field($_POST['ahcproUserRoles']) : ''; // sanitize inside the loop
        $ahcproUserRoles_ = is_array($ahcproUserRoles) ? implode(',', $ahcproUserRoles) : '';
        update_option('ahcproUserRoles', $ahcproUserRoles_);

        // --- Geolocation settings ---------------------------------------
        $geo_enabled  = isset($_POST['ahcfree_geoip_enabled']) ? '1' : '0';
        $geo_fallback = isset($_POST['ahcfree_geoip_ext_fallback']) ? '1' : '0';
        update_option('ahcfree_geoip_enabled', $geo_enabled);
        update_option('ahcfree_geoip_ext_fallback', $geo_fallback);

        if (isset($_POST['ahcfree_geoip_account_id'])) {
            update_option('ahcfree_geoip_account_id', sanitize_text_field(wp_unslash($_POST['ahcfree_geoip_account_id'])));
        }
        if (isset($_POST['ahcfree_geoip_license_key'])) {
            update_option('ahcfree_geoip_license_key', sanitize_text_field(wp_unslash($_POST['ahcfree_geoip_license_key'])));
        }
        // ----------------------------------------------------------------

        ahcfree_update_tables();
        $post_id = $wpdb->get_results("SELECT `set_id` FROM `ahc_settings` WHERE `site_id` =" . get_current_blog_id());
        if (empty($post_id)) {
            $sql = $wpdb->prepare("INSERT INTO `ahc_settings` (`set_id`, `set_hits_days`, `set_ajax_check`, `set_ips`, `set_google_map`, `site_id`) VALUES (NULL, %s, %s, %s, %s ,%s); ", $set_hits_days, $set_ajax_check, $set_ips, $set_google_map, get_current_blog_id());
        } else {
            $sql = $wpdb->prepare(
                "UPDATE `ahc_settings` set `set_hits_days` = %s, `set_ajax_check` = %s, `set_ips` = %s, `set_google_map` = %s  where `site_id`= %d",
                $set_hits_days,
                $set_ajax_check,
                $set_ips,
                $set_google_map,
                get_current_blog_id()
            );
        }

        if ($wpdb->query($sql) !== false) {

            return true;
        }
    }

    return false;
}

//--------------------------------------------
/*
function ahcfree_rate_us($plugin_url, $box_color = '#1D1F21') {

    $ret = '
	
	<script language="javascript">
	setTimeout(function() {
		$(\'#ratingdiv\').hide();
	}, 1000);
	</script>
    
	<style type="text/css">
	
	.rate_box{
		
		background-color:' . esc_js($box_color) . ';
		color:#ffffff;
		padding:3px;
	
		
	}
	.rating {
	  unicode-bidi: bidi-override;
	  direction: rtl;
  
	}
	.link_wp{
		
		color:#EDAE42 !important
	}
	
	.rating > span:hover:before,
	.rating > span:hover ~ span:before {
	   content: "\2605";
	   position: absolute;
	   color:yellow;
	}
	
	.rating > span {
	  display: inline-block;
	  position: relative;
	  width: 1.1em;
	  font-size:40px;
	 color:yellow;
	  content: "\2605";
	}
	</style>';

    $ret .= '<div class="row rate_box" id="ratingdiv">
<div class="col-md-6">
<br />
<p>
<strong>Do you like this plugin?</strong><br /> Please take a few seconds to <a class="link_wp" href="' . esc_url($plugin_url) . '" target="_blank">rate it on WordPress.org!</a></p>
</div>
<div class="col-md-6">
<div class="rating">';

    for ($r = 1; $r <= 5; $r++) {

        $ret .= '<span onclick="window.open(\'' . esc_js($plugin_url) . '\',\'_blank\')">☆</span>';
    }

    $ret .= '</div>
</div>
</div>';
    return $ret;
}*/

function ahcfree_get_save_settings()
{
    global $wpdb;
    $table_exist = ahcfree_check_table_exists('ahc_settings');
    if ($table_exist) {
        if (!ahcfree_check_table_column_exists('ahc_settings', 'site_id')) {
            ahcfree_multisite_init();
        }
        $result = $wpdb->get_results("SELECT set_hits_days, set_ajax_check, set_ips, set_google_map FROM ahc_settings where site_id=" . get_current_blog_id(), OBJECT);
        if ($result !== false) {
            return $result;
        }
    }

    return false;
}



function ahcfree_CleanupTimeZoneString($tzString)
{
    $time = new DateTime('now', new DateTimeZone($tzString));
    return $time->format('P');

    /*$offset=$tzString;
     
     
     if (preg_match('/^UTC[+-]/', $tzString)) {
       $tzString= preg_replace('/UTC\+?/', '', $tzString);
    }
    if(is_numeric($tzString)){
        $offset=sprintf('%02d:%02d', (int) $tzString, fmod(abs($tzString), 1) * 60);
        if((int) $tzString>0){
            $offset='+'.$offset;
        }
    }
    return $offset;*/
}



function ahcfree_get_timezone_string()
{
    // First, try the custom timezone option
    $custom_timezone = get_option('ahcfree_custom_timezone');
    if (!empty($custom_timezone) && in_array($custom_timezone, timezone_identifiers_list())) {
        return $custom_timezone;
    }

    // Fallback to WordPress timezone_string
    $wp_timezone = get_option('timezone_string');
    if (!empty($wp_timezone) && in_array($wp_timezone, timezone_identifiers_list())) {
        return $wp_timezone;
    }

    // Final fallback
    return 'UTC';
}


/**
 * Get WordPress timezone string with proper fallback (matches pro version)
 */
function ahcfree_GetWPTimezoneString()
{
    // if site timezone string exists, return it
    if ($timezone = get_option('timezone_string'))
        return $timezone;

    // get UTC offset, if it isn't set then return UTC
    if (0 === ($utc_offset = get_option('gmt_offset', 0)))
        return 'UTC';

    // adjust UTC offset from hours to seconds
    $utc_offset *= 3600;

    // attempt to guess the timezone string from the UTC offset
    if ($timezone = timezone_name_from_abbr('', $utc_offset, 0)) {
        return $timezone;
    }

    // last try, guess timezone string manually
    $is_dst = date('I');

    foreach (timezone_abbreviations_list() as $abbr) {
        foreach ($abbr as $city) {
            if ($city['dst'] == $is_dst && $city['offset'] == $utc_offset)
                return $city['timezone_id'];
        }
    }

    // fallback to UTC
    return 'UTC';
}
function ahcfree_get_current_timezone_offset()
{
    $timezone_name = ahcfree_get_timezone_string();

    try {
        $timezone = new DateTimeZone($timezone_name);
        $datetime = new DateTime('now', $timezone);
        return $datetime->format('P'); // Returns +03:00 format
    } catch (Exception $e) {
        error_log('ahcfree_get_current_timezone_offset error: ' . $e->getMessage());
        return '+00:00';
    }
}

function ahcfree_last_hit_date()
{
    global $wpdb;
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $sql = "SELECT max(CONVERT_TZ(vtr_date,'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "')) as last_date FROM ahc_recent_visitors where site_id =" . get_current_blog_id();
    //echo $sql = "SELECT max(vtr_date)) as last_date FROM ahc_recent_visitors";
    $result = $wpdb->get_results($sql, OBJECT);
    if ($result !== false) {
        return $result[0]->last_date;
    }
    return ahcfree_localtime('Y-m-d', time());
}

function ahcfree_getCountriesCount($site_id = '')
{
    if ($site_id == '') {
        $site_id = get_current_blog_id();
    }
    global $wpdb;
    $table_exist = ahcfree_check_table_exists('ahc_countries');
    if ($table_exist) {
        if (!ahcfree_check_table_column_exists('ahc_countries', 'site_id')) {
            ahcfree_multisite_init();
        }
        $result = $wpdb->get_results("SELECT COUNT(  `ctr_id` ) cnt FROM ahc_countries where site_id = " . $site_id, OBJECT);
        if ($result !== false) {
            return isset($result[0]->cnt) ? $result[0]->cnt : 0;
        }
    }
    return false;
}

function ahcfree_getBrowsersCount($site_id = '')
{
    if ($site_id == '') {
        $site_id = get_current_blog_id();
    }
    global $wpdb;
    $table_exist = ahcfree_check_table_exists('ahc_browsers');
    if ($table_exist) {
        if (!ahcfree_check_table_column_exists('ahc_browsers', 'site_id')) {
            ahcfree_multisite_init();
        }
        $result = $wpdb->get_results("SELECT COUNT(  `bsr_id` ) cnt FROM ahc_browsers  where site_id = " . $site_id, OBJECT);
        if ($result !== false) {
            return $result[0]->cnt;
        }
    }
    return false;
}

function ahcfree_getSearchEnginesCount()
{
    global $wpdb;
    $result = $wpdb->get_results("SELECT COUNT(  `srh_id` ) cnt FROM ahc_search_engines", OBJECT);
    if ($result !== false) {
        return $result[0]->cnt;
    }
    return false;
}

function ahcfree_set_default_options()
{


    //if (is_multisite())
    //   die('<b style="color:red">Sorry, This plugin can\'t be activated networkwide :(</b>');


    // plugin activation

    if (is_plugin_active('visitors-traffic-real-time-statistics-pro/visitors-traffic-real-time-statistics-pro.php')) {
        deactivate_plugins('visitors-traffic-real-time-statistics-pro/visitors-traffic-real-time-statistics-pro.php');
    }
    require_once("database_basics_data.php");
    if (get_option('ahcfree_wp_hits_counter_options') === false) {


        $plugin_options = array();
        $plugin_options['ahc_version'] = '1.0';
        $plugin_options['available_languages'] = array('ar' => 'عربي', 'en' => 'English');
        $plugin_options['ahc_lang'] = 'en';
        $plugin_options['user_roles_to_not_track'] = array('administrator' => true, 'editor' => true, 'author' => true, 'contributor' => true, 'subscriber' => false);
        add_option('ahcfree_wp_hits_counter_options', $plugin_options);
    }
    set_time_limit(300);
    if (ahcfree_create_database_tables()) {

        if (is_multisite()) {
            $get_site_ids = get_sites();
            foreach ($get_site_ids as $row) {
                if (ahcfree_getCountriesCount($row->blog_id) == 0) {
                    ahcfree_insert_countries_into_table($internetCountryCodes, $contriesLatLng, $row->blog_id);
                }
                if (ahcfree_getVisitsTime($row->blog_id) == 0) {
                    ahcfree_insert_visit_times_into_table($dayHours, $row->blog_id);
                }
                if (ahcfree_getBrowsersCount($row->blog_id) == 0) {
                    ahcfree_insert_browsers_into_table($browsers, $row->blog_id);
                }
            }
        } else {
            if (ahcfree_getCountriesCount(1) == 0) {
                ahcfree_insert_countries_into_table($internetCountryCodes, $contriesLatLng, 1);
            }
            if (ahcfree_getVisitsTime(1) == 0) {
                ahcfree_insert_visit_times_into_table($dayHours, 1);
            }
            if (ahcfree_getBrowsersCount(1) == 0) {
                ahcfree_insert_browsers_into_table($browsers, 1);
            }
        }

        if (ahcfree_getSearchEnginesCount() == 0) {
            ahcfree_insert_search_engines_into_table($searchEngines);
        }
    }
}


if (is_multisite()) {
    add_action('wp_initialize_site', 'ahcfree_action_wp_initialize_site', 900);
    function ahcfree_action_wp_initialize_site(WP_Site $new_site)
    {
        $site_id = $new_site->blog_id;
        require_once("database_basics_data.php");
        if (ahcfree_getCountriesCount($site_id) == 0) {
            ahcfree_insert_countries_into_table($internetCountryCodes, $contriesLatLng, $site_id);
        }
        if (ahcfree_getVisitsTime($site_id) == 0) {
            ahcfree_insert_visit_times_into_table($dayHours, $site_id);
        }
        if (ahcfree_getBrowsersCount($site_id) == 0) {
            ahcfree_insert_browsers_into_table($browsers, $site_id);
        }
    }
}
//--------------------------------------------
/**
 * Creates plugin page link in the admin menu
 *
 * @uses add_menu_page()
 * @uses plugins_url()
 *
 * @return void
 */
function ahcfree_create_admin_menu_link()
{

    global $current_user;
    $ahcUserRoles = str_ireplace('Array', '', get_option('ahcproUserRoles'));

    $ahcproUserRole = explode(',', $ahcUserRoles);

    $roles_arr = array();

    foreach ($ahcproUserRole as $k => $v) {

        $roles_arr[] = strtolower($v);
    }

    $current_use_roles_ = $current_user->roles;
    // $current_use_roles_ = strtolower($current_use_roles_[0]);
    $current_use_roles_ = isset($current_use_roles_[1]) ? strtolower($current_use_roles_[1]) : strtolower($current_use_roles_[0]);

    if (!in_array($current_use_roles_, $roles_arr) && !current_user_can('manage_options')) {
        return;
    }



    add_menu_page('Visitor Traffic Real Time Statistics Free', 'Visitor Traffic', 'read', 'ahc_hits_counter_menu_free', 'ahcfree_create_plugin_overview_page', plugins_url('images/vtrts.png', AHCFREE_PLUGIN_MAIN_FILE));
    add_submenu_page('ahc_hits_counter_menu_free', 'Settings', 'Settings', 'manage_options', 'ahc_hits_counter_settings', 'ahcfree_create_plugin_settings_page');
    add_submenu_page('ahc_hits_counter_menu_free', 'Contact Support', 'Help', 'manage_options', 'ahc_hits_counter_help', 'ahcfree_create_plugin_help_page');



    $ahcfree_custom_timezone = get_option('ahcfree_custom_timezone', false);
    if (!$ahcfree_custom_timezone) {

        update_option('ahcfree_custom_timezone', get_option('timezone_string'));
        add_action('admin_notices', 'ahcfree_admin_notice_to_set_timezone');
    }
    $page = isset($_GET['page']) ? ahc_free_sanitize_text_or_array_field($_GET['page']) : '';



    if ($page == 'ahc_hits_counter_settings') {
        remove_action('admin_notices', 'ahcfree_admin_notice_to_set_timezone');
    }
}

//--------------------------------------------
/**
 * Format numbers
 *
 * @return number
 */
function ahcfree_NumFormat($num)
{
    if ($num > 1000) {
        return number_format($num, 0, ',', ',');
    } else {
        return $num;
    }
}




function ahcfree_init()
{
    //add_action('wp_ajax_ahcfree_countOnlineusers','ahcfree_countOnlineusers');	
    add_action('wp_ajax_ahcfree_track_visitor', 'ahcfree_track_visitor');
    add_action('wp_ajax_nopriv_ahcfree_track_visitor', 'ahcfree_track_visitor');
    add_action('wp_ajax_ahcfree_track_engagement', 'ahcfree_track_engagement');
    add_action('wp_ajax_nopriv_ahcfree_track_engagement', 'ahcfree_track_engagement');
}
add_action('admin_init', 'ahcfree_init');

/**
 * Runs the schema checks / upgrades ONCE per plugin version.
 *
 * Before 8.18 ahcfree_multisite_init() (≈15 INFORMATION_SCHEMA queries + 2
 * ALTER TABLE) and ahcfree_update_tables() ran on EVERY request, including
 * every tracking request. Under traffic the ALTERs take metadata locks on the
 * stats tables, which slowed the site and made tracking requests fail.
 *
 * @return void
 */
function ahcfree_maybe_upgrade_schema()
{
    // Bump when a new schema step is added within the same plugin version.
    $schema_rev = 4;
    if (get_option('ahcfree_schema_version') === AHCFREE_VERSION && (int) get_option('ahcfree_schema_rev') >= $schema_rev) {
        return;
    }
    // Tables are created on activation; nothing to upgrade before that.
    if (!ahcfree_check_table_exists('ahc_hits')) {
        return;
    }

    ahcfree_multisite_init();
    ahcfree_update_tables();

    global $wpdb;
    // 8.18: engaged seconds per page view. Existing rows get NULL ("recorded
    // before 8.18, unknown"), new rows default to 0 - so the INSERT in
    // WPHitsCounter does not need to know about the column at all.
    if (!ahcfree_check_table_column_exists('ahc_hits', 'hit_duration')) {
        $wpdb->query("ALTER TABLE `ahc_hits` ADD `hit_duration` INT(11) UNSIGNED NULL DEFAULT NULL");
        $wpdb->query("ALTER TABLE `ahc_hits` ALTER COLUMN `hit_duration` SET DEFAULT 0");
    }

    // rev 2: "new vs returning" looks up earlier visits of the same IP.
    if (ahcfree_check_table_exists('ahc_recent_visitors')) {
        $has_index = $wpdb->get_var("SHOW INDEX FROM `ahc_recent_visitors` WHERE Key_name = 'ahcfree_idx_site_ip_date'");
        if (!$has_index) {
            $wpdb->query("ALTER TABLE `ahc_recent_visitors` ADD INDEX `ahcfree_idx_site_ip_date` (`site_id`, `vtr_ip_address`, `vtr_date`)");
        }
    }

    // rev 3: every traffic report / summary sums ahc_visitors by site and date.
    // A covering index answers those queries from the index alone.
    if (ahcfree_check_table_exists('ahc_visitors') && ahcfree_check_table_column_exists('ahc_visitors', 'site_id')) {
        $has_index = $wpdb->get_var("SHOW INDEX FROM `ahc_visitors` WHERE Key_name = 'ahcfree_idx_site_date'");
        if (!$has_index) {
            $wpdb->query("ALTER TABLE `ahc_visitors` ADD INDEX `ahcfree_idx_site_date` (`site_id`, `vst_date`, `vst_visitors`, `vst_visits`)");
        }
    }

    // rev 4: what visitors type into the site's own search box (one row per
    // term per day; srch_results = number of results the last search returned).
    $wpdb->query("CREATE TABLE IF NOT EXISTS `ahc_site_searches` (
        `srch_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
        `site_id` INT(11) NOT NULL DEFAULT 1,
        `srch_date` DATE NOT NULL,
        `srch_term` VARCHAR(100) NOT NULL,
        `srch_count` INT(11) UNSIGNED NOT NULL DEFAULT 0,
        `srch_results` INT(11) UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`srch_id`),
        UNIQUE KEY `ahcfree_uq_site_date_term` (`site_id`, `srch_date`, `srch_term`)
    ) DEFAULT CHARSET=utf8mb4");

    if (
        ahcfree_check_table_column_exists('ahc_hits', 'site_id')
        && ahcfree_check_table_column_exists('ahc_hits', 'hit_duration')
    ) {
        update_option('ahcfree_schema_version', AHCFREE_VERSION);
        update_option('ahcfree_schema_rev', $schema_rev);
    }
}

function ahcfree_enqueue_scripts()
{
    global $post, $wp_query;
    $post_id = "HOMEPAGE";
    $page_title = '';
    $post_type = '';
    if (is_singular() || is_page()) {
        $post_id = $post->ID;
        $page_title = get_the_title($post->ID);
        $post_type = get_post_type($post->ID);
    }
    if (is_home()) {
        $post_id = "BLOGPAGE";
    }
    if (is_archive()) {
        $post_id = get_the_archive_title();
    }
    // 8.18: site search. A page id per term, so each different search is its
    // own page view (repeat views of the same search the same day are not).
    $search_term = '';
    $search_results = 0;
    if (is_search() && !is_admin()) {
        $search_term = ahcfree_normalize_search_term(get_search_query(false));
        if ($search_term !== '') {
            $post_id = 'SEARCH_' . substr(md5($search_term), 0, 12);
            $page_title = 'Search: ' . $search_term;
            $search_results = isset($wp_query->found_posts) ? (int) $wp_query->found_posts : 0;
        }
    }
    // 8.18: front.js is self-contained (no jQuery, no WordPress Heartbeat).
    // Heartbeat was removed from the front end: it loaded jQuery + heartbeat.js
    // for every visitor, kept pinging from idle/background tabs (inflating
    // "time on site"), and relied on the visitor IP printed into the page -
    // which page-cache plugins then served to every other visitor.
    wp_register_script('ahc_front_js', plugins_url('js/front.js', AHCFREE_PLUGIN_MAIN_FILE), array(), AHCFREE_VERSION, true);
    wp_enqueue_script('ahc_front_js');

    wp_localize_script('ahc_front_js', 'ahc_ajax_front', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'plugin_url' => plugin_dir_url(__FILE__), // Add this line
        'page_id' => $post_id,
        'page_title' => $page_title,
        'post_type' => $post_type,
        'search_term' => $search_term,
        'search_results' => $search_results,
    ));
}
add_action('wp_enqueue_scripts', 'ahcfree_enqueue_scripts', 1);

/**
 * Normalizes a site-search term for counting: plain text, lower case, single
 * spaces, at most 100 characters.
 *
 * @param string $term
 * @return string
 */
function ahcfree_normalize_search_term($term)
{
    $term = sanitize_text_field((string) $term);
    $term = trim(preg_replace('/\s+/u', ' ', $term));
    $term = function_exists('mb_strtolower') ? mb_strtolower($term, 'UTF-8') : strtolower($term);
    return function_exists('mb_substr') ? mb_substr($term, 0, 100, 'UTF-8') : substr($term, 0, 100);
}

/**
 * Counts one site search (called once per new search page view).
 *
 * @param string $term    Raw term as posted by the page script.
 * @param int    $results Number of results WordPress found.
 * @return void
 */
function ahcfree_record_site_search($term, $results)
{
    if ((int) get_option('ahcfree_schema_rev') < 4) {
        return; // table not created yet
    }
    $term = ahcfree_normalize_search_term($term);
    if ($term === '') {
        return;
    }
    global $wpdb;
    $wpdb->query($wpdb->prepare(
        "INSERT INTO `ahc_site_searches` (`site_id`, `srch_date`, `srch_term`, `srch_count`, `srch_results`)
         VALUES (%d, %s, %s, 1, %d)
         ON DUPLICATE KEY UPDATE `srch_count` = `srch_count` + 1, `srch_results` = VALUES(`srch_results`)",
        get_current_blog_id(),
        ahcfree_localtime('Y-m-d'),
        $term,
        max(0, min(1000000, (int) $results))
    ));
}

/**
 * Search traffic: the pages search-engine visitors landed on (last $days days).
 * Uses the search engine already stored on each page view, so it works even
 * though Google and Bing no longer pass the search keywords.
 *
 * @param int $days
 * @return array{total:int, rows:array}
 */
function ahcfree_get_search_landing_pages($days = 30)
{
    $days = max(1, (int) $days);
    $key = 'ahcfree_sl_' . get_current_blog_id() . '_' . $days;
    $cached = get_transient($key);
    if (is_array($cached)) {
        return $cached;
    }

    global $wpdb;
    $from = gmdate('Y-m-d', strtotime(ahcfree_localtime('Y-m-d') . ' -' . ($days - 1) . ' days'));
    $where = $wpdb->prepare("site_id = %d AND hit_date >= %s AND srh_id > 0", get_current_blog_id(), $from);

    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where is prepared above.
    $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM `ahc_hits` WHERE $where");
    $rows = array();
    if ($total > 0) {
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where is prepared above.
        $res = $wpdb->get_results("SELECT hit_page_id, MAX(hit_page_title) AS title, MAX(hit_request_uri) AS uri, COUNT(*) AS visits
            FROM `ahc_hits` WHERE $where GROUP BY hit_page_id ORDER BY visits DESC LIMIT 8");
        foreach ((array) $res as $r) {
            $id = (string) $r->hit_page_id;
            $title = trim((string) $r->title);
            if ($id === 'HOMEPAGE') {
                $title = 'Home page';
            } elseif ($id === 'BLOGPAGE') {
                $title = $title !== '' ? $title : 'Blog page';
            } elseif ($title === '') {
                $title = $id;
            }
            $rows[] = array(
                'title'  => wp_strip_all_tags(html_entity_decode($title, ENT_QUOTES, 'UTF-8')),
                'url'    => home_url('/' . ltrim((string) $r->uri, '/')),
                'visits' => (int) $r->visits,
            );
        }
    }

    $data = array('total' => $total, 'rows' => $rows);
    set_transient($key, $data, HOUR_IN_SECONDS);
    return $data;
}

/**
 * Site search: the most searched terms (last $days days).
 *
 * @param int $days
 * @return array{total:int, terms:int, no_results:int, rows:array}
 */
function ahcfree_get_site_searches($days = 30)
{
    $empty = array('total' => 0, 'terms' => 0, 'no_results' => 0, 'rows' => array());
    if ((int) get_option('ahcfree_schema_rev') < 4) {
        return $empty;
    }
    global $wpdb;
    $from = gmdate('Y-m-d', strtotime(ahcfree_localtime('Y-m-d') . ' -' . (max(1, (int) $days) - 1) . ' days'));
    $site = get_current_blog_id();

    $sum = $wpdb->get_row($wpdb->prepare(
        "SELECT SUM(srch_count) AS total, COUNT(DISTINCT srch_term) AS terms, SUM(IF(srch_results = 0, srch_count, 0)) AS no_results
           FROM `ahc_site_searches` WHERE site_id = %d AND srch_date >= %s",
        $site,
        $from
    ));
    if (!$sum || !(int) $sum->total) {
        return $empty;
    }
    // srch_results of the most recent day = what the search returns now.
    $res = $wpdb->get_results($wpdb->prepare(
        "SELECT srch_term, SUM(srch_count) AS searches,
                SUBSTRING_INDEX(GROUP_CONCAT(srch_results ORDER BY srch_date DESC), ',', 1) AS results
           FROM `ahc_site_searches` WHERE site_id = %d AND srch_date >= %s
          GROUP BY srch_term ORDER BY searches DESC, MAX(srch_date) DESC LIMIT 8",
        $site,
        $from
    ));
    $rows = array();
    foreach ((array) $res as $r) {
        $rows[] = array('term' => (string) $r->srch_term, 'searches' => (int) $r->searches, 'results' => (int) $r->results);
    }
    return array(
        'total'      => (int) $sum->total,
        'terms'      => (int) $sum->terms,
        'no_results' => (int) $sum->no_results,
        'rows'       => $rows,
    );
}
//--------------------------------------------
/**
 * Creates the main overview page
 *
 * @return void
 */
function ahcfree_create_plugin_overview_page()
{
    require_once(AHCFREE_PLUGIN_ROOT_DIR . AHCFREE_DS . 'lang' . AHCFREE_DS . GlobalsAHC::$lang . '_lang.php');
    include("overview.php");
}

//--------------------------------------------
/**
 * Creates the plugin settings
 *
 * @return void
 */
function ahcfree_create_plugin_settings_page()
{

    require_once(AHCFREE_PLUGIN_ROOT_DIR . AHCFREE_DS . 'lang' . AHCFREE_DS . GlobalsAHC::$lang . '_lang.php');
    include("ahc_settings.php");
}

//--------------------------------------------
/**
 * Creates the plugin help page
 *
 * @return void
 */
function ahcfree_create_plugin_help_page()
{

    require_once(AHCFREE_PLUGIN_ROOT_DIR . AHCFREE_DS . 'lang' . AHCFREE_DS . GlobalsAHC::$lang . '_lang.php');
    include("ahc_help.php");
}

//--------------------------------------------
/**
 * Creates the plugin help page
 *
 * @return void
 */
function ahcfree_create_plugin_about_page()
{

    require_once(AHCFREE_PLUGIN_ROOT_DIR . AHCFREE_DS . 'lang' . AHCFREE_DS . GlobalsAHC::$lang . '_lang.php');
    include("ahc_about.php");
}

//--------------------------------------------
/**
 * Returns links array of available languages
 *
 * @uses get_option()
 * @uses add_query_arg()
 *
 * @return array
 */
function ahcfree_get_change_lang_links()
{
    $plugin_options = get_option('ahcfree_wp_hits_counter_options');
    $links = array();
    $i = 0;
    foreach ($plugin_options['available_languages'] as $key => $value) {
        if (GlobalsAHC::$lang != $key) {
            $links[$i]['name'] = $value;
            $links[$i]['href'] = add_query_arg('ahc_lang', $key);
            $i++;
        }
    }
    unset($plugin_options);
    unset($i);
    return $links;
}

//--------------------------------------------
/**
 * Decides whether or not should track the current visitor
 *
 * @uses is_user_logged_in()
 * @uses WP_User::$roles
 *
 * @return boolean
 */
function ahcfree_should_track_visitor()
{
    global $current_user;
    $allow = true;


    if (is_user_logged_in()) {
        $user = new WP_User($current_user->ID);
        if (!empty($user->roles) && is_array($user->roles)) {
            foreach ($user->roles as $role) {

                $ahcproExcludeRoles = get_option('ahcproExcludeRoles');
                if (isset($ahcproExcludeRoles)) {

                    $ahcproExcludeRoles = explode(',', $ahcproExcludeRoles);
                    foreach ($ahcproExcludeRoles as $k => $v) {
                        if (strtolower($v) == strtolower($role)) {
                            return false;
                        }
                    }
                }
                /*$found = (isset(GlobalsPro::$plugin_options['user_roles_to_not_track'][$role])) ? GlobalsPro::$plugin_options['user_roles_to_not_track'][$role] : false;
                if ($found) {
                    $allow = false;
                    break;
                }*/
            }
        }
    }
    return true;
}

//--------------------------------------------
/**
 * Returns true if the current user has administrator role
 *
 * @uses is_user_logged_in()
 * @uses WP_User::$roles
 *
 * @return boolean
 */
function ahcfree_has_administrator_role()
{
    global $user_ID;
    $is_admin = false;
    if (is_user_logged_in()) {
        $user = new WP_User($user_ID);
        if (!empty($user->roles) && is_array($user->roles)) {
            foreach ($user->roles as $role) {
                if ($role == 'administrator') {
                    $is_admin = true;
                    break;
                }
            }
        }
    }
    return $is_admin;
}

//--------------------------------------------
/**
 * Check if column exist or not
 *
 * @uses wpdb::query()
 *
 * @return boolean
 */
function ahcfree_check_table_column_exists($table_name, $column_name)
{
    global $wpdb;
    $column = $wpdb->get_row($wpdb->prepare("SELECT * FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = %s ", DB_NAME, $table_name, $column_name));

    if (!empty($column)) {
        return true;
    }
    return false;
}

//--------------------------------------------
/**
 * Check if index exist or not
 *
 * @uses wpdb::query()
 *
 * @return boolean
 */
function ahcfree_check_column_index_exists($table_name, $column_name)
{
    global $wpdb;

    $column = $wpdb->get_row("show index from " . $table_name . " where column_name='" . $column_name . "' ");

    if (!empty($column)) {

        return true;
    }

    return false;
}


//--------------------------------------------
/**
 * Check if Table exist or not
 *
 * @uses wpdb::query()
 *
 * @return boolean
 */
function ahcfree_check_table_exists($table_name)
{
    global $wpdb;
    $table_data = $wpdb->get_row($wpdb->prepare("SELECT * FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s", DB_NAME, $table_name));

    if (!empty($table_data)) {

        return true;
    }

    return false;
}


//--------------------------------------------
/**
 * Creates database updates plugin tables
 *
 * @uses wpdb::query()
 *
 * @return boolean
 */
function ahcfree_update_tables()
{
    global $wpdb;
    $sqlQueries = array();



    if (!ahcfree_check_column_index_exists('ahc_visitors', 'vst_date')) {

        $sqlQueries[] = "alter table ahc_visitors add index idx_vst_date(vst_date)";
    }

    foreach ($sqlQueries as $sql) {
        $wpdb->query($sql);
    }
	
	
	 if (get_option('ahc_db_indexes_ahc_online_users_added')) {
        return;
    }
	

    $wpdb->query("ALTER TABLE ahc_hits ADD INDEX idx_hit_date (hit_date)");
    $wpdb->query("ALTER TABLE ahc_hits ADD INDEX idx_ip_page (hit_ip_address, hit_page_id)");
    $wpdb->query("ALTER TABLE ahc_online_users ADD INDEX idx_online_date (`date`)");

    update_option('ahc_db_indexes_ahc_online_users_added', 1);
}

function ahcfree_add_settings()
{

    global $wpdb;

    $sql_ahc_settings = "CREATE TABLE  IF NOT EXISTS `ahc_settings` (
			  `set_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  `set_hits_days` int(10) unsigned NOT NULL DEFAULT '14',
			  `set_ajax_check` int(10) unsigned NOT NULL DEFAULT '10',
			  `set_ips` text DEFAULT NULL,
			  `set_google_map` varchar(100) NOT NULL DEFAULT 'today_visitors',
			  `site_id` INT(11) NOT NULL DEFAULT '1',
			  
			  PRIMARY KEY (`set_id`)
			)  DEFAULT CHARSET=utf8";

    $wpdb->query($sql_ahc_settings);


    //  $sql1 = "truncate table `ahc_settings`";
    //  $wpdb->query($sql1);

    $sql = "insert ignore  into `ahc_settings` ( set_hits_days, set_ajax_check, set_ips, set_google_map,site_id) values (14, 15, null, 'today_visitors'," . get_current_blog_id() . ")";


    if ($wpdb->query($sql) === false) {
        //return false;
    }
    return true;
}

//--------------------------------------------
/**
 * Creates database plugin tables
 *
 * @uses wpdb::query()
 *
 * @return boolean
 */
function ahcfree_create_database_tables()
{
    global $wpdb;
    $sqlQueries = array();

    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_online_users`
			(
			`id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY(`id`),
			`hit_ip_address` VARCHAR(50) NOT NULL,
			`hit_page_id` VARCHAR(30) NOT NULL,
			`date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
			)  DEFAULT CHARSET=utf8";

    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_hits`
			(
			`hit_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY(`hit_id`),
			`hit_ip_address` VARCHAR(50) NOT NULL,
			`hit_user_agent` VARCHAR(200) NOT NULL,
			`hit_request_uri` VARCHAR(200) NULL,
			`hit_page_id` VARCHAR(30) NOT NULL,
			`hit_page_title` VARCHAR(200) NULL,
			`ctr_id` INT(3) UNSIGNED NULL,
			`hit_referer` VARCHAR(300) NULL,
			`hit_referer_site` VARCHAR(100) NULL,
			`srh_id` INT(3) UNSIGNED NULL,
			`hit_search_words` VARCHAR(200) NULL,
			`bsr_id` INT(3) UNSIGNED NOT NULL,
			`hit_date` DATE NOT NULL,
			`hit_time` TIME NOT NULL
			)  DEFAULT CHARSET=utf8";


    $sqlQueries[] = "CREATE TABLE  IF NOT EXISTS `ahc_settings` (
			  `set_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			  `set_hits_days` int(10) unsigned NOT NULL DEFAULT '14',
			  `set_ajax_check` int(10) unsigned NOT NULL DEFAULT '10',
			  `set_ips` text DEFAULT NULL,
			  `set_google_map` varchar(100) NOT NULL DEFAULT 'today_visitors',
			  
			  PRIMARY KEY (`set_id`)
			)  DEFAULT CHARSET=utf8";





    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_browsers`
			(
			`bsr_id` INT(3) UNSIGNED NOT NULL,
			PRIMARY KEY(`bsr_id`),
			`bsr_name` VARCHAR(100) NOT NULL,
			`bsr_icon` VARCHAR(50),
			`bsr_visits` INT(11) NOT NULL DEFAULT 0
			)  DEFAULT CHARSET=utf8";

    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_search_engines`
			(
			`srh_id` INT(3) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY(`srh_id`),
			`srh_name` VARCHAR(100) NOT NULL,
			`srh_query_parameter` VARCHAR(10) NOT NULL,
			`srh_icon` VARCHAR(50),
			`srh_identifier` VARCHAR(50)
			)  DEFAULT CHARSET=utf8";

    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_search_engine_crawlers`
			(
			`bot_name` VARCHAR(50) NOT NULL,
			`srh_id` INT(3) UNSIGNED NOT NULL
			)  DEFAULT CHARSET=utf8";

    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_countries`
			(
			`ctr_id` INT(5) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY(`ctr_id`),
			`ctr_name` VARCHAR(100) NOT NULL,
			`ctr_internet_code` VARCHAR(5) NOT NULL,
			`ctr_latitude` VARCHAR(30) NULL,
			`ctr_longitude` VARCHAR(30) NULL,
			`ctr_visitors` INT(11) NOT NULL DEFAULT 0,
			`ctr_visits` INT(11) NOT NULL DEFAULT 0
			)  DEFAULT CHARSET=utf8";





    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_visitors`
			(
			`vst_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY (`vst_id`),
			`vst_date` DATE NOT NULL,
			`vst_visitors` INT(11) UNSIGNED NULL DEFAULT 0,
			`vst_visits` INT(11) UNSIGNED NULL DEFAULT 0
			)  DEFAULT CHARSET=utf8";

    $sqlQueries[] = "ALTER TABLE `ahc_visitors` CHANGE `vst_date` `vst_date` DATETIME NOT NULL";

    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_daily_visitors_stats`
			(
			`id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY (`id`),
			`vst_date` DATETIME NOT NULL,
			`vst_visitors` INT(11) UNSIGNED NULL DEFAULT 0,
			`vst_visits` INT(11) UNSIGNED NULL DEFAULT 0
			)  DEFAULT CHARSET=utf8";


    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_searching_visits`
			(
			`vtsh_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY (`vtsh_id`),
			`srh_id` INT(3) UNSIGNED NOT NULL,
			`vtsh_date` DATE NOT NULL,
			`vtsh_visits` INT(11) UNSIGNED NOT NULL DEFAULT 0
			)  DEFAULT CHARSET=utf8";

    $sqlQueries[] = "ALTER TABLE `ahc_searching_visits` CHANGE `vtsh_date` `vtsh_date` DATETIME NOT NULL";

    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_refering_sites`
			(
			`rfr_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY (`rfr_id`),
			`rfr_site_name` VARCHAR(100) NOT NULL,
			`rfr_visits` INT(11) UNSIGNED NULL DEFAULT 0
			)  DEFAULT CHARSET=utf8";




    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_recent_visitors`
			(
			`vtr_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY (`vtr_id`),
			`vtr_ip_address` VARCHAR(50) NOT NULL,
			`vtr_referer` VARCHAR(300) NULL,
			`srh_id` INT(3) UNSIGNED NULL,
			`bsr_id` INT(3) UNSIGNED NOT NULL,
			`ctr_id` INT(5) UNSIGNED NULL,
			`vtr_date` DATE NOT NULL,
			`vtr_time` TIME NOT NULL,
			`ahc_city` varchar(230) NULL,
			`ahc_region` varchar(230) NULL
			)  DEFAULT CHARSET=utf8";

    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_keywords`
			(
			`kwd_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY (`kwd_id`),
			`kwd_ip_address` VARCHAR(50) NOT NULL,
			`kwd_keywords` VARCHAR(200) NOT NULL,
			`kwd_referer` VARCHAR(300) NOT NULL,
			`srh_id` INT(3) UNSIGNED NOT NULL,
			`ctr_id` INT(5) UNSIGNED NULL,
			`bsr_id` INT(3) UNSIGNED NOT NULL,
			`kwd_date` DATE NOT NULL,
			`kwd_time` TIME NOT NULL
			)  DEFAULT CHARSET=utf8";

    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_title_traffic`
			(
			`til_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY (`til_id`),
			`til_page_id` VARCHAR(30) NOT NULL,
			`til_page_title` VARCHAR(100),
			`til_hits` INT(11) UNSIGNED NOT NULL
			)  DEFAULT CHARSET=utf8";

    $sqlQueries[] = "CREATE TABLE IF NOT EXISTS `ahc_visits_time`
			(
			`vtm_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
			PRIMARY KEY (`vtm_id`),
			`vtm_time_from` TIME NOT NULL,
			`vtm_time_to` TIME NOT NULL,
			`vtm_visitors` INT(11) UNSIGNED NOT NULL DEFAULT 0,
			`vtm_visits` INT(11) UNSIGNED NOT NULL DEFAULT 0
			)  DEFAULT CHARSET=utf8";



    foreach ($sqlQueries as $sql) {
        if ($wpdb->query($sql) === false) {
            return false;
        }
    }
    return true;
}
function ahcfree_multisite_init()
{

    global $wpdb;
    $sqlQueries = array();
    if (ahcfree_check_table_exists('ahc_browsers') === true && !ahcfree_check_table_column_exists('ahc_browsers', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_browsers` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_countries') === true && !ahcfree_check_table_column_exists('ahc_countries', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_countries` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_daily_visitors_stats') === true && !ahcfree_check_table_column_exists('ahc_daily_visitors_stats', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_daily_visitors_stats` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_hits') === true && !ahcfree_check_table_column_exists('ahc_hits', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_hits` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_keywords') === true && !ahcfree_check_table_column_exists('ahc_keywords', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_keywords` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_online_users') === true && !ahcfree_check_table_column_exists('ahc_online_users', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_online_users` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_recent_visitors') === true && !ahcfree_check_table_column_exists('ahc_recent_visitors', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_recent_visitors` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_refering_sites') === true && !ahcfree_check_table_column_exists('ahc_refering_sites', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_refering_sites` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_searching_visits') === true && !ahcfree_check_table_column_exists('ahc_searching_visits', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_searching_visits` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_search_engine_crawlers') === true && !ahcfree_check_table_column_exists('ahc_search_engine_crawlers', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_search_engine_crawlers` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_settings') === true && !ahcfree_check_table_column_exists('ahc_settings', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_settings` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_title_traffic') === true && !ahcfree_check_table_column_exists('ahc_title_traffic', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_title_traffic` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_visitors') === true && !ahcfree_check_table_column_exists('ahc_visitors', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_visitors` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    if (ahcfree_check_table_exists('ahc_visits_time') === true && !ahcfree_check_table_column_exists('ahc_visits_time', 'site_id')) {
        $sqlQueries[] = "ALTER TABLE `ahc_visits_time` ADD `site_id` INT(11) NOT NULL DEFAULT '1';";
    }
    $sqlQueries[] = "ALTER TABLE `ahc_settings` CHANGE `set_id` `set_id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT";

    $sqlQueries[] = "ALTER TABLE `ahc_browsers` CHANGE `bsr_id` `bsr_id` INT(3) UNSIGNED NOT NULL AUTO_INCREMENT";
    if (count($sqlQueries)) {
        foreach ($sqlQueries as $sql) {
            $wpdb->query($sql);
        }
    }
}

//--------------------------------------------
/**
 * Inserts countries into ahc_countroes table
 *
 * @uses wpdb::insert()
 *
 * @param array $internetCountryCodes. internet codes and names of countries
 * @param array $contriesLatLng. LatLng of countries
 * @return boolean
 */
function ahcfree_insert_countries_into_table($internetCountryCodes, $contriesLatLng, $site_id = 1)
{
    global $wpdb;
    $c = 1;
    $length = count($internetCountryCodes);
    foreach ($internetCountryCodes as $internetCode => $countryName) {
        $ctr_latitude = $ctr_longitude = NULL;
        if (isset($contriesLatLng[$internetCode])) {
            $ctr_latitude = $contriesLatLng[$internetCode][0];
            $ctr_longitude = $contriesLatLng[$internetCode][1];
        }
        $result = $wpdb->insert(
            'ahc_countries',
            array(
                'ctr_name' => $countryName,
                'ctr_internet_code' => $internetCode,
                'ctr_latitude' => $ctr_latitude,
                'ctr_longitude' => $ctr_longitude,
                'site_id' => $site_id
            ),
            array(
                '%s',
                '%s',
                '%s',
                '%s',
                '%d'
            )
        );
        if ($result === false) {
            return false;
        }
    }
    return true;
}

//--------------------------------------------
/**
 * Inserts search engines into ahc_search_engines table
 *
 * @uses wpdb::insert()
 * @uses wpdb::$insert_id
 *
 * @param array $searchEngines.
 * @return boolean
 */
function ahcfree_insert_search_engines_into_table($searchEngines)
{
    global $wpdb;
    foreach ($searchEngines as $se) {
        $result = $wpdb->insert(
            'ahc_search_engines',
            array(
                'srh_name' => $se['srh_name'],
                'srh_query_parameter' => $se['srh_query_parameter'],
                'srh_icon' => $se['srh_icon'],
                'srh_identifier' => $se['srh_identifier']
            ),
            array(
                '%s',
                '%s',
                '%s',
                '%s'
            )
        );
        if ($result !== false) {
            $srh_id = $wpdb->insert_id;
            if (is_multisite()) {
                $get_site_ids = get_sites();
                foreach ($get_site_ids as $row) {

                    foreach ($se['crawlers'] as $crawler) {
                        $result2 = $wpdb->insert(
                            'ahc_search_engine_crawlers',
                            array(
                                'bot_name' => $crawler,
                                'srh_id' => $srh_id,
                                'site_id' => $row->blog_id
                            ),
                            array(
                                '%s',
                                '%d',
                                '%d'
                            )
                        );
                        if ($result2 === false) {
                            return false;
                        }
                    }
                }
            } else {
                foreach ($se['crawlers'] as $crawler) {
                    $result2 = $wpdb->insert(
                        'ahc_search_engine_crawlers',
                        array(
                            'bot_name' => $crawler,
                            'srh_id' => $srh_id,
                            'site_id' => 1
                        ),
                        array(
                            '%s',
                            '%d',
                            '%d'
                        )
                    );
                    if ($result2 === false) {
                        return false;
                    }
                }
            }
        } else {
            return false;
        }
    }
    return true;
}

//--------------------------------------------
/**
 * Inserts browsers into ahc_browsers table
 *
 * @uses wpdb::insert()
 *
 * @param array $browsers
 * @return boolean
 */
function ahcfree_insert_browsers_into_table($browsers, $site_id = 1)
{
    global $wpdb;
    foreach ($browsers as $browser) {
        $result = $wpdb->insert(
            'ahc_browsers',
            array(
                'bsr_id' => $browser['bsr_id'],
                'bsr_name' => $browser['bsr_name'],
                'bsr_icon' => $browser['bsr_icon'],
                'site_id' => $site_id
            ),
            array(
                '%d',
                '%s',
                '%s',
                '%d'
            )
        );
        if ($result === false) {
            return false;
        }
    }
    return true;
}

//--------------------------------------------
/**
 * Inserts periods into ahc_visits_time table
 *
 * @uses wpdb::insert()
 *
 * @param array $dayHours
 * @return boolean
 */
function ahcfree_insert_visit_times_into_table($dayHours, $site_id = 1)
{
    global $wpdb;
    foreach ($dayHours as $t) {
        $result = $wpdb->insert(
            'ahc_visits_time',
            array(
                'vtm_time_from' => $t['vtm_time_from'],
                'vtm_time_to' => $t['vtm_time_to'],
                'vtm_visitors' => 0,
                'site_id' => $site_id
            ),
            array(
                '%s',
                '%s',
                '%d',
                '%d'
            )
        );
        if ($result === false) {
            return false;
        }
    }
    return true;
}

//--------------------------------------------
/**
 * Returns the first and last days of the week of the date you pass
 *
 * @param string $date
 * @param string $format Optional
 * @return array
 */
function ahcfree_get_week_limits($date, $format = 'Y-m-d')
{
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $beginingDay = new DateTime($date);
    $custom_timezone = new DateTimeZone(ahcfree_get_timezone_string());
    $endingDay = new DateTime($date);
    $date = new DateTime($date);
    /*
    switch ($date->format('w')) {
        case 0: // sun
            //$beginingDay->modify('-1 day');
            $endingDay->modify('+6 day');
            break;

        case 1: // mon
            $beginingDay->modify('-1 day');
            $endingDay->modify('+5 day');
            break;

        case 2: // Tue
            $beginingDay->modify('-2 day');
            $endingDay->modify('+4 day');
            break;

        case 3: // Wed
            $beginingDay->modify('-3 day');
            $endingDay->modify('+3 day');
            break;

        case 4: // Thu
            $beginingDay->modify('-4 day');
            $endingDay->modify('+2 day');
            break;

        case 6: // Fri
            $beginingDay->modify('-5 day');
            $endingDay->modify('+1 day');
            break;
    }*/

    $beginingDay->modify('-6 day');
    //$endingDay->modify();

    $day = ahcfree_localtime('w');

    //$beginingDay->modify('-'.$day.' days');
    //$endingDay->modify('+'.(6-$day).' days');
    return array(0 => $beginingDay->format($format), 1 => $endingDay->format($format));
}

//--------------------------------------------
/**
 * Return summary statistics of visitors and visits
 *
 * @return array
 */
function ahcfree_get_summary_statistics()
{
    $arr = array();
    $arr['today'] = ahcfree_get_visitors_visits_in_period('today');
    $arr['yesterday'] = ahcfree_get_visitors_visits_in_period('yesterday');
    $arr['week'] = ahcfree_get_visitors_visits_in_period('week'); // last 7 days
    $arr['month'] = ahcfree_get_visitors_visits_in_period('month');
    $arr['year'] = ahcfree_get_visitors_visits_in_period('year');
    $arr['total'] = ahcfree_get_visitors_visits_in_period();

    // Add enhanced statistics for TOTAL only
    $arr['total']['new_visitors'] = ahcfree_get_new_visitors_total();
    $arr['total']['returning_visitors'] = ahcfree_get_returning_visitors_total();
    $arr['total']['bounce_rate'] = ahcfree_get_bounce_rate_total();
    $arr['total']['avg_session_duration'] = ahcfree_get_avg_session_duration_total();

    return $arr;
}

/**
 * Get last 7 days breakdown for sparkline charts in dashboard boxes
 * Returns visitors and visits per day for the last 7 days (oldest to newest)
 *
 * @return array [['date'=>'YYYY-MM-DD','visitors'=>int,'visits'=>int], ...]
 */
function ahcfree_get_last_7_days_data()
{
    global $wpdb;
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $custom_timezone = new DateTimeZone(ahcfree_get_timezone_string());
    $site_id = get_current_blog_id();

    // Build array for last 7 days (oldest to newest)
    $days = array();
    for ($i = 6; $i >= 0; $i--) {
        $d = new DateTime('now', $custom_timezone);
        $d->modify('-' . $i . ' day');
        $days[$d->format('Y-m-d')] = array(
            'date'     => $d->format('Y-m-d'),
            'visitors' => 0,
            'visits'   => 0,
        );
    }

    $start_date = array_keys($days)[0];
    $end_date   = array_keys($days)[6];

    // Index-friendly: filter on the raw vst_date column (see ahcfree_utc_bounds()).
    list($utc_from, $utc_to) = ahcfree_utc_bounds($start_date, $end_date);
    $sql = $wpdb->prepare(
        "SELECT DATE(CONVERT_TZ(vst_date, %s, %s)) AS dt,
                SUM(vst_visitors) AS visitors,
                SUM(vst_visits)   AS visits
         FROM `ahc_visitors`
         WHERE site_id = %d
           AND vst_date BETWEEN %s AND %s
         GROUP BY dt",
        AHCFREE_SERVER_CURRENT_TIMEZONE, $custom_timezone_offset,
        $site_id,
        $utc_from, $utc_to
    );

    $results = $wpdb->get_results($sql, OBJECT);
    if (is_array($results)) {
        foreach ($results as $row) {
            if (isset($days[$row->dt])) {
                $days[$row->dt]['visitors'] = (int) $row->visitors;
                $days[$row->dt]['visits']   = (int) $row->visits;
            }
        }
    }

    return array_values($days);
}

//--------------------------------------------
/**
 * Return counts visitors and visits in certain day (today|yesterday), certain period(last week, last month, last year) or total
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @param string $period Optional
 * @return mixed
 */
function ahcfree_get_visitors_visits_in_period($period = 'total')
{
    global $wpdb;
    $site_id = get_current_blog_id();

    // Local day ranges (today included); 8.18: filtered on the raw vst_date
    // column through ahcfree_utc_bounds(), so MySQL uses the index instead of
    // converting every row of ahc_visitors.
    $today = ahcfree_localtime('Y-m-d');
    $days_back = array('today' => 0, 'yesterday' => 1, 'week' => 6, 'month' => 29, 'year' => 364);

    if ($period === 'yesterday') {
        $y = date('Y-m-d', strtotime($today . ' -1 day'));
        list($from, $to) = ahcfree_utc_bounds($y, $y);
    } elseif ($period === 'yesterday_so_far') {
        // Yesterday from midnight up to the current time of day. "Today so far"
        // must be compared with this, not with the whole of yesterday (that
        // made every "vs. yesterday" badge red until late in the evening).
        try {
            $tz = new DateTimeZone(ahcfree_get_current_timezone_offset());
        } catch (Exception $e) {
            $tz = new DateTimeZone('UTC');
        }
        $same_time = new DateTime('now', $tz);
        $same_time->modify('-1 day');
        list($from) = ahcfree_utc_bounds($same_time->format('Y-m-d'), $same_time->format('Y-m-d'));
        $same_time->setTimezone(new DateTimeZone('UTC'));
        $to = $same_time->format('Y-m-d H:i:s');
    } elseif (isset($days_back[$period])) {
        list($from, $to) = ahcfree_utc_bounds(date('Y-m-d', strtotime($today . ' -' . $days_back[$period] . ' days')), $today);
    } else {
        $from = $to = null; // total
    }

    if ($from !== null) {
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT SUM(vst_visitors) AS vst_visitors, SUM(vst_visits) AS vst_visits
               FROM `ahc_visitors` WHERE site_id = %d AND vst_date BETWEEN %s AND %s",
            $site_id,
            $from,
            $to
        ));
    } else {
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT SUM(vst_visitors) AS vst_visitors, SUM(vst_visits) AS vst_visits FROM `ahc_visitors` WHERE site_id = %d",
            $site_id
        ));
    }

    return array(
        'visitors' => ($row && !empty($row->vst_visitors)) ? $row->vst_visitors : 0,
        'visits' => ($row && !empty($row->vst_visits)) ? $row->vst_visits : 0,
    );
}

/**
 * Visitors online now: distinct visitors seen in the last 5 minutes (a page
 * view, or an engagement report from js/front.js while they read).
 *
 * @return int
 */
function ahcfree_get_online_count()
{
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(DISTINCT hit_ip_address)
           FROM `ahc_online_users`
          WHERE site_id = %d AND `date` >= DATE_SUB(%s, INTERVAL 5 MINUTE)",
        get_current_blog_id(),
        ahcfree_localtime('Y-m-d H:i:s')
    ));
}

/**
 * AJAX: live "Online Users" number for the dashboard box (count only; the
 * visitor details are a Pro feature).
 */
function ahcfree_online_count_ajax()
{
    if (!check_ajax_referer('ahcfree_ajax_nonce', 'ahcfree_nonce', false)) {
        wp_send_json(array('success' => false), 403);
    }
    wp_send_json(array('success' => true, 'count' => ahcfree_get_online_count()));
}
add_action('wp_ajax_ahcfree_online_count', 'ahcfree_online_count_ajax');

/**
 * First-time visitors in the last N days (today included): visitors seen in
 * the period who had never visited before it. Uses ahc_recent_visitors (one
 * row per visitor per day, never cleaned), so "before" means since the plugin
 * was installed.
 *
 * @param int $days 1 = today.
 * @return int
 */
function ahcfree_get_first_time_visitors($days)
{
    global $wpdb;
    try {
        $tz = new DateTimeZone(ahcfree_get_timezone_string());
    } catch (Exception $e) {
        $tz = new DateTimeZone('UTC');
    }
    $from = new DateTime('today', $tz);
    $from->modify('-' . max(0, (int) $days - 1) . ' days');
    $from->setTimezone(new DateTimeZone('UTC')); // vtr_date / vtr_time are UTC
    $from_ts = $from->format('Y-m-d H:i:s');

    return (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(DISTINCT r.vtr_ip_address)
           FROM `ahc_recent_visitors` r
          WHERE r.site_id = %d
            AND r.vtr_date >= %s
            AND TIMESTAMP(r.vtr_date, r.vtr_time) >= %s
            AND r.vtr_ip_address NOT LIKE 'UNKNOWN%%'
            AND NOT EXISTS (
                SELECT 1 FROM `ahc_recent_visitors` p
                 WHERE p.site_id = r.site_id
                   AND p.vtr_ip_address = r.vtr_ip_address
                   AND p.vtr_date <= %s
                   AND TIMESTAMP(p.vtr_date, p.vtr_time) < %s
            )",
        get_current_blog_id(),
        substr($from_ts, 0, 10),
        $from_ts,
        substr($from_ts, 0, 10),
        $from_ts
    ));
}

// Get total new visitors (all-time unique IPs) - FIXED: No prepare needed for simple query
function ahcfree_get_new_visitors_total()
{
    global $wpdb;

    // Count all unique IP addresses that have ever visited - no prepare needed
    $sql = "SELECT COUNT(DISTINCT vtr_ip_address) as new_visitors FROM ahc_recent_visitors";

    $result = $wpdb->get_var($sql);
    return $result ? (int)$result : 0;
}

// Get total returning visitors (IPs with multiple visits on different dates)
function ahcfree_get_returning_visitors_total()
{
    global $wpdb;
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();

    // Count IP addresses that have visited on multiple different dates
    $sql = $wpdb->prepare(
        "SELECT COUNT(*) as returning_visitors
        FROM (
            SELECT vtr_ip_address
            FROM ahc_recent_visitors
            GROUP BY vtr_ip_address
            HAVING COUNT(DISTINCT DATE(CONVERT_TZ(CONCAT(vtr_date, ' ', vtr_time), %s, %s))) > 1
        ) as returning_ips",
        AHCFREE_SERVER_CURRENT_TIMEZONE,
        $custom_timezone_offset
    );

    $result = $wpdb->get_var($sql);
    return $result ? (int)$result : 0;
}

// Calculate total bounce rate (all-time)
function ahcfree_get_bounce_rate_total()
{
    global $wpdb;
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();

    // Count sessions with only one page view (all-time)
    $single_page_sessions = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) as single_sessions
        FROM (
            SELECT CONCAT(hit_ip_address, '-', DATE(CONVERT_TZ(CONCAT(hit_date, ' ', hit_time), %s, %s))) as session_id
            FROM ahc_hits
            GROUP BY session_id
            HAVING COUNT(*) = 1
        ) as single_session_data",
        AHCFREE_SERVER_CURRENT_TIMEZONE,
        $custom_timezone_offset
    ));

    // Get total sessions (all-time)
    $total_sessions = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(DISTINCT CONCAT(hit_ip_address, '-', DATE(CONVERT_TZ(CONCAT(hit_date, ' ', hit_time), %s, %s)))) as total_sessions
        FROM ahc_hits",
        AHCFREE_SERVER_CURRENT_TIMEZONE,
        $custom_timezone_offset
    ));

    if ($total_sessions > 0) {
        return round(($single_page_sessions / $total_sessions) * 100, 1);
    }

    return 0;
}

// Calculate total average session duration (all-time)
function ahcfree_get_avg_session_duration_total()
{
    global $wpdb;

    // 8.18: average ENGAGED time per visit (visitor + day), measured in the
    // browser (visible tab + recent interaction) - the same idea as Google
    // Analytics' "average engagement time".
    //
    // The old formula averaged "first to last hit of the same IP over the whole
    // day" and silently dropped every single-page visit (HAVING COUNT(*) > 1),
    // so someone reading at 9:00 and again at 17:00 counted as an 8-hour
    // session and quick bounces were never part of the average.
    //
    // Rows recorded before 8.18 have hit_duration = NULL and are ignored.
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT SUM(hit_duration) AS total_seconds,
                COUNT(DISTINCT hit_ip_address, hit_date) AS visits
           FROM ahc_hits
          WHERE site_id = %d AND hit_duration IS NOT NULL",
        get_current_blog_id()
    ));

    if (!$row || (int) $row->visits === 0) {
        return 0;
    }
    return (int) round($row->total_seconds / $row->visits);
}

// Helper function to format session duration
function ahcfree_format_duration($seconds)
{
    if ($seconds < 60) {
        return $seconds . 's';
    } elseif ($seconds < 3600) {
        $minutes = floor($seconds / 60);
        $remaining_seconds = $seconds % 60;
        return $minutes . 'm ' . $remaining_seconds . 's';
    } else {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        return $hours . 'h ' . $minutes . 'm';
    }
}

//--------------------------------------------
/**
 * Return visits in a period from today 
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @return array
 */
function ahcfree_get_visitors_visits_by_date()
{
    global $wpdb;
    $lastDays = AHCFREE_VISITORS_VISITS_LIMIT - 1;
    $response = array();
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $custom_timezone = new DateTimeZone(ahcfree_get_timezone_string());
    $beginning = new DateTime();
    $beginning->setTimezone($custom_timezone);
    $beginning->modify('-' . $lastDays . ' day');

    $sql = "SELECT DATE(CONVERT_TZ(vst_date,'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "')) as vst_date, vst_visitors, vst_visits 
            FROM ahc_visitors 
            WHERE site_id = " . get_current_blog_id() . " and DATE(CONVERT_TZ(vst_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) >= DATE(CONVERT_TZ(%s, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "'))";

    $results = $wpdb->get_results($wpdb->prepare($sql, $beginning->format('Y-m-d')), OBJECT);
    if ($results !== false) {
        $response['success'] = true;
        $response['date'] = array();
        for ($i = count($results); $i < $lastDays; $i++) {
            $beginning->modify('+1 day');
            $response['data']['dates'][] = $beginning->format('d/m');
            $response['data']['visitors'][] = 0;
            $response['data']['visits'][] = 0;
        }

        foreach ($results as $r) {
            $hitDate = new DateTime($r->vst_date);
            //$hitDate->setTimezone($custom_timezone);
            $response['data']['dates'][] = $hitDate->format('d/m');
            $response['data']['visitors'][] = $r->vst_visitors;
            $response['data']['visits'][] = $r->vst_visits;
        }
    } else {
        $response['success'] = false;
    }
    return $response;
}

function ahcfree_get_visitors_by_date()
{
    global $wpdb;
    $lastDays = AHCFREE_VISITORS_VISITS_LIMIT;
    $response = array();
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $custom_timezone = new DateTimeZone(ahcfree_get_timezone_string());
    $beginning = new DateTime();
    $beginning->setTimezone($custom_timezone);
    $beginning->modify('-' . $lastDays . ' day');


    $sql = "SELECT DATE(CONVERT_TZ(vst_date,'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "')) as vst_date, vst_visitors 
            FROM ahc_visitors 
            WHERE site_id = " . get_current_blog_id() . " and DATE(CONVERT_TZ(vst_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) >= DATE(CONVERT_TZ(%s, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "'))";

    $results = $wpdb->get_results($wpdb->prepare($sql, $beginning->format('Y-m-d')), OBJECT);

    if ($results !== false) {
        for ($i = count($results); $i < $lastDays; $i++) {
            $beginning->modify('+1 day');
            $xx .= "['" . $beginning->format('Y-m-d') . "', 0], ";
        }
        foreach ($results as $r) {

            $hitDate = new DateTime($r->vst_date);
            //$hitDate->setTimezone($custom_timezone);
            $xx .= "['" . $hitDate->format('Y-m-d') . "', " . $r->vst_visitors . "], ";
        }
    }
    return '[' . $xx . ']';
}

function ahcfree_get_visits_by_date()
{
    global $wpdb;
    $lastDays = AHCFREE_VISITORS_VISITS_LIMIT;
    $response = array();
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $custom_timezone = new DateTimeZone(ahcfree_get_timezone_string());
    $beginning = new DateTime();
    $beginning->setTimezone($custom_timezone);
    $beginning->modify('-' . $lastDays . ' day');

    $sql = "SELECT DATE(CONVERT_TZ(vst_date,'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "')) as vst_date, vst_visits 
            FROM ahc_visitors 
            WHERE site_id = " . get_current_blog_id() . " and DATE(CONVERT_TZ(vst_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) >= DATE(CONVERT_TZ(%s, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "'))";


    $results = $wpdb->get_results($wpdb->prepare($sql, $beginning->format('Y-m-d')), OBJECT);
    if ($results !== false) {
        for ($i = count($results); $i < $lastDays; $i++) {
            $beginning->modify('+1 day');
            $x .= "['" . $beginning->format('Y-m-d') . "', 0], ";
        }
        foreach ($results as $r) {
            $hitDate = new DateTime($r->vst_date);
            //$hitDate->setTimezone($custom_timezone);
            $x .= "['" . $hitDate->format('Y-m-d') . "', " . $r->vst_visits . "], ";
        }
    }
    return '[' . $x . ']';
}

//--------------------------------------------
/**
 * Return visitors visits that came from search engine in a period from today 
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @return array
 */




function ahcfree_get_serch_visits_by_date()
{
    global $wpdb;

    $response = array();
    $sql = "SELECT ase.srh_name, asv.vtsh_date, asv.srh_id, SUM(asv.vtsh_visits) as vtsh_visits FROM `ahc_searching_visits` asv, `ahc_search_engines` ase where asv.site_id = " . get_current_blog_id() . " and asv.srh_id = ase.srh_id GROUP by asv.srh_id order by SUM(asv.vtsh_visits) DESC";


    $results = $wpdb->get_results($sql, OBJECT);




    if ($results !== false) {
        $response['success'] = true;
        $data = '';
        $c = 0;
        foreach ($results as $r) {
            $data .= "['" . $r->srh_name . "', " . $r->vtsh_visits . "],";
            $c++;
        }
    } else {
        $data = '';
    }
    $data = substr($data, 0, -1);
    return $data;
}


//--------------------------------------------
/**
 * Returns the total visits by search engines
 *
 * @uses wpdb::get_results()
 *
 * @return mixed
 */
function ahcfree_get_total_visits_by_search_engines()
{
    global $wpdb;
    $result = $wpdb->get_results("SELECT SUM(vtsh_visits) AS total FROM ahc_searching_visits where site_id = " . get_current_blog_id(), OBJECT);
    if ($result !== false) {
        return $result[0]->total;
    }
    return false;
}

//--------------------------------------------
/**
 * Return counts visits happened by search engine result in certain day (today|yesterday), certain period(last week, last month, last year) or total
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @param string $period Optional
 * @return mixed
 */
function ahcfree_get_hits_search_engines_referers($period = 'total')
{
    global $wpdb;
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $custom_timezone = new DateTimeZone(ahcfree_get_timezone_string());
    $date = new DateTime();
    $date->setTimezone($custom_timezone);
    $sql = "SELECT ase.srh_name, asv.vtsh_date, asv.srh_id, SUM(asv.vtsh_visits) as vtsh_visits FROM `ahc_searching_visits` asv, `ahc_search_engines` ase where asv.site_id = " . get_current_blog_id() . " and asv.srh_id = ase.srh_id ";
    $results = false;
    switch ($period) {
        case 'today':
            $sql .= " AND DATE(CONVERT_TZ(asv.vtsh_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) = '" . ahcfree_localtime('Y-m-d') . "'";

            $results = $wpdb->get_results($sql, OBJECT);
            break;

        case 'yesterday':
            $date->modify('-1 day');
            $sql .= " AND DATE(CONVERT_TZ(asv.vtsh_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) = DATE(CONVERT_TZ(%s, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "'))";
            $results = $wpdb->get_results($wpdb->prepare($sql, $date->format('Y-m-d')), OBJECT);
            break;

        case 'week':
            $limits = ahcfree_get_week_limits($date->format('Y-m-d'));
            $sql .= " AND DATE(CONVERT_TZ(asv.vtsh_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) >= DATE(CONVERT_TZ(%s, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) AND DATE(CONVERT_TZ(asv.vtsh_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) <= DATE(CONVERT_TZ(%s, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "'))";
            $results = $wpdb->get_results($wpdb->prepare($sql, $limits[0], $limits[1]), OBJECT);
            break;

        case 'month':
            $sql .= " AND DATE(CONVERT_TZ(asv.vtsh_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) >= DATE(CONVERT_TZ('" . $date->format('Y-m-01') . "', '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) AND DATE(CONVERT_TZ(asv.vtsh_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) <= DATE(CONVERT_TZ('" . $date->format('Y-m-t') . "', '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "'))";
            $results = $wpdb->get_results($sql, $limits[0], $limits[1], OBJECT);
            break;

        case 'year':
            $sql .= " AND DATE(CONVERT_TZ(asv.vtsh_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) >= DATE(CONVERT_TZ(%s, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) AND DATE(CONVERT_TZ(asv.vtsh_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')) <= DATE(CONVERT_TZ(%s, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "'))";
            $results = $wpdb->get_results($wpdb->prepare($sql, $date->format('Y-01-01'), $date->format('Y-12-31')), OBJECT);
            break;

        case 'alltime':

            $sql .= " GROUP by asv.srh_id order by SUM(asv.vtsh_visits) DESC";

            $results = $wpdb->get_results($sql, OBJECT);
            break;

        default:
    }

    $hitsReferers = array();
    if ($results !== false) {
        foreach ($results as $r) {

            $hitsReferers[$r->srh_name] = $r->vtsh_visits;
        }
        return $hitsReferers;
    }
    return false;
}

//--------------------------------------------
/**
 * Retrieves all search engines
 *
 * @uses wpdb::get_results()
 *
 * @return mixed
 */
function ahcfree_get_all_search_engines()
{
    global $wpdb;
    $sql = "SELECT `srh_id`, `srh_name`, `srh_icon` FROM `ahc_search_engines`";
    $searchEngines = array();
    $c = 0;
    $results = $wpdb->get_results($sql, OBJECT);
    if ($results !== false) {
        foreach ($results as $re) {
            $searchEngines[$c]['srh_id'] = $re->srh_id;
            $searchEngines[$c]['srh_name'] = $re->srh_name;
            $searchEngines[$c]['srh_icon'] = $re->srh_icon;
            $c++;
        }
        return $searchEngines;
    }
    return false;
}

//--------------------------------------------
/**
 * Retrieves count of visits order by browsers
 *
 * @uses wpdb::get_results()
 *
 * @return array
 */
/**
 * All-time visits per browser or per search engine, as name => visits
 * (largest first). Feeds the "Browsers & Search Engines" card.
 *
 * @param string $type 'browsers' | 'engines'
 * @return array
 */
function ahcfree_get_rank_items($type)
{
    global $wpdb;
    $site_id = get_current_blog_id();

    if ($type === 'engines') {
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT ase.srh_name AS name, SUM(asv.vtsh_visits) AS visits
               FROM `ahc_searching_visits` asv
               JOIN `ahc_search_engines` ase ON ase.srh_id = asv.srh_id
              WHERE asv.site_id = %d
              GROUP BY asv.srh_id, ase.srh_name",
            $site_id
        ));
    } else {
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT bsr_name AS name, bsr_visits AS visits FROM `ahc_browsers` WHERE site_id = %d AND bsr_visits > 0",
            $site_id
        ));
    }

    $items = array();
    foreach ((array) $rows as $r) {
        $name = trim((string) $r->name);
        if (strtolower($name) === 'unknown') {
            $name = 'Unknown';
        }
        if ($name !== '' && (int) $r->visits > 0) {
            $items[$name] = (isset($items[$name]) ? $items[$name] : 0) + (int) $r->visits;
        }
    }
    arsort($items);
    return $items;
}

/**
 * Renders one ranked-bars section of the "Browsers & Search Engines" card
 * (same markup and look as the Pro dashboard). The top 6 items are listed,
 * the rest are folded into "Other (n)".
 *
 * @param string $title   Section title.
 * @param array  $items   name => visits, largest first.
 * @param string $insight sprintf() pattern with %1$s = leader name, %2$s = share.
 * @param string $empty   Text when there is no data.
 * @return void
 */
function ahcfree_render_rank_section($title, $items, $insight, $empty)
{
    $total = array_sum($items);
    $share = function ($v) use ($total) {
        $p = $total ? $v / $total * 100 : 0;
        if ($p >= 10) {
            return round($p) . '%';
        }
        if ($p >= 1) {
            return number_format($p, 1) . '%';
        }
        return $p > 0 ? '<1%' : '0%';
    };

    $rows = array_slice($items, 0, 6, true);
    $rest = array_slice($items, 6, null, true);
    if (count($rest) === 1) {
        $rows += $rest;
    } elseif (count($rest) > 1) {
        $rows['Other (' . count($rest) . ')'] = array_sum($rest);
    }
    ?>
    <section class="ahcfree-rank">
        <div class="ahcfree-rank-head">
            <h3><?php echo esc_html($title); ?></h3>
            <?php if ($total) : ?>
                <span class="ahcfree-rank-total"><?php echo esc_html(number_format_i18n($total) . ($total === 1 ? ' visit' : ' visits')); ?></span>
            <?php endif; ?>
        </div>
        <?php if (!$total) : ?>
            <p class="ahcfree-rank-empty"><?php echo esc_html($empty); ?></p>
        <?php else : ?>
            <p class="ahcfree-rank-insight"><?php
                printf(
                    esc_html($insight),
                    '<b>' . esc_html(key($items)) . '</b>',
                    esc_html($share(reset($items)))
                );
            ?></p>
            <ol class="ahcfree-rank-list">
                <?php foreach ($rows as $name => $value) :
                    $is_other = (count($rest) > 1 && strpos($name, 'Other (') === 0);
                    $width = max(0, min(100, $value / $total * 100));
                ?>
                    <li class="ahcfree-rank-row<?php echo $is_other ? ' is-other' : ''; ?>">
                        <div class="ahcfree-rank-line">
                            <span class="ahcfree-rank-name"><?php echo esc_html($name); ?></span>
                            <span class="ahcfree-rank-num"><b><?php echo esc_html($share($value)); ?></b> &middot; <?php echo esc_html(number_format_i18n($value)); ?></span>
                        </div>
                        <div class="ahcfree-rank-bar"><span style="width:<?php echo esc_attr(number_format($width, 2, '.', '')); ?>%"></span></div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
    <?php
}

function ahcfree_get_browsers_hits_counts()
{
    global $wpdb;
    $sql = "SELECT `bsr_id`, `bsr_name`, `bsr_visits` 
			FROM `ahc_browsers` 
			WHERE site_id = " . get_current_blog_id() . " and `bsr_visits` > 0";
    $results = $wpdb->get_results($sql, OBJECT);
    $response = array();
    if ($results !== false) {
        $response['success'] = true;
        $data = '';
        $c = 0;
        foreach ($results as $bsr) {
            $data .= "['" . $bsr->bsr_name . "', " . $bsr->bsr_visits . "],";
            $c++;
        }
    } else {
        $data = '';
    }
    $data = substr($data, 0, -1);
    return $data;
}

//--------------------------------------------
/**
 * Retrieves top referring sites
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @return mixed
 */
function ahcfree_get_top_refering_sites($start = '', $limit = '')
{
    global $wpdb;
    $limitCond = "";
    if ($start != '' && $limit != '') {
        $sql = "SELECT rfr_site_name, rfr_visits 
			FROM `ahc_refering_sites` 
            where site_id = " . get_current_blog_id() . " 
			ORDER BY rfr_visits DESC LIMIT %d, %d ";

        $results = $wpdb->get_results($wpdb->prepare($sql, $start, $limit), OBJECT);
    } else {
        $sql = "SELECT rfr_site_name, rfr_visits 
			FROM `ahc_refering_sites` 
            where site_id = " . get_current_blog_id() . " 
			ORDER BY rfr_visits DESC LIMIT 20 ";
        $results = $wpdb->get_results($sql, OBJECT);
    }




    if ($results !== false) {
        $arr = array();
        $c = 0;
        foreach ($results as $referer) {
            $arr[$c]['site_name'] = $referer->rfr_site_name;
            $arr[$c]['total_hits'] = $referer->rfr_visits;
            $c++;
        }
        return $arr;
    } else {
        return false;
    }
}

//--------------------------------------------
/**
 * Retrieves countries related to visits
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @return mixed
 */
function ahcfree_get_top_countries($limit = 0, $start = '', $pagelimit = '', $all = '', $cnt = true)
{
    global $wpdb;
    if ($limit == 0) {
        $limit = AHCFREE_TOP_COUNTRIES_LIMIT;
    }

    if ($cnt == true) {
        $sql = "SELECT count(*) FROM `ahc_countries` WHERE site_id = " . get_current_blog_id() . " and  ctr_visits > 0 ORDER BY ctr_visitors DESC";
        $count = $wpdb->get_var($sql);
        return $count;
    }

    $limitCond = "";
    if ($start != '' && $pagelimit != '') {

        $limitCond = " limit " . intval($start) . "," . intval($pagelimit);
    }


    if ($limit > 0 && $pagelimit == "") {
        $sql = "SELECT ctr_name, ctr_internet_code, ctr_visitors, ctr_visits 
		FROM `ahc_countries` WHERE site_id = " . get_current_blog_id() . " and  ctr_visits > 0 
		ORDER BY ctr_visitors DESC 
		LIMIT %d OFFSET 0";

        $results = $wpdb->get_results($wpdb->prepare($sql, $limit), OBJECT);
    } else {
        $sql = "SELECT ctr_name, ctr_internet_code, ctr_visitors, ctr_visits 
				FROM `ahc_countries` WHERE site_id = " . get_current_blog_id() . " and  ctr_visits > 0 
				ORDER BY ctr_visitors DESC $limitCond";
        $results = $wpdb->get_results($sql, OBJECT);
    }

    $response = array();
    if ($results !== false) {
        $new = array();
        $response['success'] = true;
        $response['data'] = array();
        $c = 0;
        if ($start == "")
            $start = 0;
        $rank = $start + 1;
        foreach ($results as $ctr) {
            $response['data'][$c]['rank'] = $rank;
            $furl = plugins_url('images/flags/' . strtolower($ctr->ctr_internet_code) . '.png', AHCFREE_PLUGIN_MAIN_FILE);
            $flag = '<img src="' . esc_url($furl) . '" border="0" alt="' . esc_attr($ctr->ctr_name) . '" width="30" height="20" onerror="imgFlagError(this)" />';
            $response['data'][$c]['flag'] = $flag;
            $response['data'][$c]['ctr_name'] = $ctr->ctr_name;
            //$response['data'][$c]['ctr_internet_code'] = $ctr->ctr_internet_code;
            $response['data'][$c]['visitors'] = $ctr->ctr_visitors;
            $response['data'][$c]['visits'] = $ctr->ctr_visits;

            if ($all == 1) {
                $new[$c]['rank'] = $rank;
                $new[$c]['ctr_name'] = $ctr->ctr_name;
                $new[$c]['visitors'] = $ctr->ctr_visitors;
                $new[$c]['visits'] = $ctr->ctr_visits;
            }
            $c++;
            $rank++;
        }
    } else {
        $response['success'] = false;
    }
    if ($all == 1) {
        return $new;
    }
    return $response;
}

//--------------------------------------------
/**
 * Retrieves countries related to visits
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @return mixed
 */
function ahcfree_get_vsitors_by_country($all, $cnt = true, $start = '', $limit = '', $fdt = '', $tdt = '')
{
    global $wpdb;
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $vtr_date = "CONVERT_TZ(concat(vtr_date,' ',vtr_time), '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')";
    $cond = "";
    if (isset($_POST['t_from_dt']) && $_POST['t_from_dt'] != '' && isset($_POST['t_to_dt']) && $_POST['t_to_dt'] != '' && isset($_POST['section']) && $_POST['section'] == "traffic_index_country") {
        $fdt = ahc_free_sanitize_text_or_array_field($_POST['t_from_dt']);
        $tdt = ahc_free_sanitize_text_or_array_field($_POST['t_to_dt']);
    } else if (isset($_POST['t_from_dt']) && $_POST['t_from_dt'] != '' && isset($_POST['section']) && $_POST['section'] == "traffic_index_country") {
        $fdt = ahc_free_sanitize_text_or_array_field($_POST['t_from_dt']);
        $fromdt = ahcfree_getFormattedDate($fdt, 'yymmdd');
        $cond = " and vtr_date ='$fromdt'";
    }

    if ($fdt != '' && $tdt != '') {
        $fromdt = ahcfree_getFormattedDate($fdt, 'yymmdd');
        $todt = ahcfree_getFormattedDate($tdt, 'yymmdd');
        $cond = "and (DATE($vtr_date) between '" . $fromdt . "' and '$todt')";
        //$cond =" and (vtr_date between '$fromdt' and '$todt')";		
    } else if ($fdt != '') {
        $fromdt = ahcfree_getFormattedDate($fdt, 'yymmdd');
        $cond = "and DATE($vtr_date) = '" . $fromdt . "'";
        //$cond =" and vtr_date ='$fromdt'";
    } else {
        $cond = "and DATE(CONVERT_TZ(concat(vtr_date,' ',vtr_time),'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "')) = '" . ahcfree_localtime('Y-m-d') . "'";
    }

    if ($cnt == true) {
        /*$sql = "select tot.ctr_name, tot.ctr_internet_code, tot.total from (SELECT c.ctr_name, c.ctr_internet_code, count(1) as total FROM ahc_recent_visitors v, ahc_countries c  where v.ctr_id = c.ctr_id  $cond group by ctr_name) as tot order by tot.total desc";	
		$results = $wpdb->get_results($sql, OBJECT);*/
        $sql = $wpdb->prepare("select count(*) as cnt from (SELECT c.ctr_name, c.ctr_internet_code, count(1) as total FROM ahc_recent_visitors v, ahc_countries c  where v.site_id = " . get_current_blog_id() . " and  v.ctr_id = c.ctr_id %s group by ctr_name ) as tot order by tot.total desc",  $cond);

        return $wpdb->get_var($sql);
    }

    $limitCond = "";
    if ($start != '' && $limit != '') {
        $limitCond = " limit " . intval($start) . "," . intval($limit);
    }
    if ($all == 1) {
        $limitCond = "";
    }

    $sql = $wpdb->prepare("select tot.ctr_name, tot.ctr_internet_code, tot.total from (SELECT c.ctr_name, c.ctr_internet_code, count(1) as total FROM ahc_recent_visitors v, ahc_countries c  where v.site_id = " . get_current_blog_id() . " and  v.ctr_id = c.ctr_id  %s group by ctr_name ) as tot order by tot.total desc %s", $cond, $limitCond);
    $results = $wpdb->get_results($sql, OBJECT);
    //echo $sql;
    if ($results !== false) {
        $arr = array();
        $new = array();
        $c = 0;
        if ($start == "")
            $start = 0;
        $no = $start + 1;
        $sum = 0;
        foreach ($results as $ctr) {

            /*if ($ctr->total > 1) {*/
            $imgurl = plugins_url('images/flags/' . strtolower($ctr->ctr_internet_code) . '.png', AHCFREE_PLUGIN_MAIN_FILE);
            $arr[$c]['no'] = $no;
            $arr[$c]['country'] = '<img src="' . $imgurl . '" border="0" alt="' . $ctr->ctr_name . '" width="30" height="20" onerror="imgFlagError(this)" />';
            $arr[$c]['ctr_name'] = $ctr->ctr_name;
            $arr[$c]['ctr_internet_code'] = $ctr->ctr_internet_code;
            $arr[$c]['total'] = $ctr->total;

            if ($all == 1) {
                $new[$c]['no'] = $no;
                $new[$c]['ctr_name'] = $ctr->ctr_name;
                $new[$c]['total'] = $ctr->total;
            }

            $c++;
            $no++;


            /*} else {
				
                $sum += 1;
            }*/
        }

        if ($sum > 0) {
            $k = count($arr);
            $arr[$k]['no'] = $no;
            $imgurl = plugins_url('images/flags/xx.png', AHCFREE_PLUGIN_MAIN_FILE);
            $arr[$k]['country'] = '<img src="' . esc_url($imgurl) . '" border="0" alt="' . esc_url($ctr->ctr_name) . '" width="30" height="20" onerror="imgFlagError(this)" />';
            $arr[$k]['ctr_name'] = 'others';
            $arr[$k]['ctr_internet_code'] = 'XX';
            $arr[$k]['total'] = $sum;

            if ($all == 1) {
                $new[$k]['no'] = $no;
                $new[$k]['ctr_name'] = 'others';
                $new[$k]['total'] = $sum;
            }
        }
        if ($all == 1) {
            return $new;
        }



        return $arr;
    } else {
        return false;
    }
}

//--------------------------------------------
/**
 * RHash IP
 *
 */

function ahcfree_haship($ip)
{
    if ($ip === '' || $ip === null) {
        return '';
    }

    // IPv6: mask the trailing groups for privacy.
    if (strpos($ip, ':') !== false) {
        $groups = explode(':', $ip);
        if (count($groups) > 3) {
            $groups = array_slice($groups, 0, 3);
            return implode(':', $groups) . ':***';
        }
        return $ip;
    }

    // IPv4: mask the last octet.
    $parts = explode('.', $ip);
    if (count($parts) === 4) {
        return $parts[0] . "." . $parts[1] . "." . $parts[2] . ".***";
    }

    return $ip;
}
//--------------------------------------------
/**
 * Retrieves recent visitors
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @return mixed
 */

function ahcfree_get_recent_visitors($all, $cnt = true, $start = '', $limit = '', $fdt = '', $tdt = '', $ip = '')
{
    global $wpdb, $_SERVER;
    $cond = "";
    $cond1 = "";
    $ahcfree_save_ips = get_option('ahcfree_save_ips_opn');

    if (isset($_POST['r_from_dt']) && $_POST['r_from_dt'] != '' && isset($_POST['r_to_dt']) && $_POST['r_to_dt'] != '' && isset($_POST['section']) && $_POST['section'] == 'recent_visitor_by_ip') {
        $fdt = ahc_free_sanitize_text_or_array_field($_POST['r_from_dt']);
        $tdt = ahc_free_sanitize_text_or_array_field($_POST['r_to_dt']);
    } else if (isset($_POST['r_from_dt']) && $_POST['r_from_dt'] != '') {
        $fdt = ahc_free_sanitize_text_or_array_field($_POST['r_from_dt']);
    }
    if (isset($_POST['ip_addr']) && $_POST['ip_addr'] != '' && isset($_POST['section']) && $_POST['section'] == 'recent_visitor_by_ip') {
        $ip = ahc_free_sanitize_text_or_array_field($_POST['ip_addr']);
    }

    if ($ip != '') {
        $ip = esc_sql(is_string($ip) ? $ip : '');
        $cond .= " and vtr_ip_address='" . $ip . "'";
        $cond1 .= " and vtr_ip_address='" . $ip . "'";
    }

    if ($fdt != '' && $tdt != '') {
        $fromdt = ahcfree_getFormattedDate($fdt, 'yymmdd');
        $todt = ahcfree_getFormattedDate($tdt, 'yymmdd');
        $cond .= " having (dt between '$fromdt' and '$todt')";
        $cond1 .= " and (vtr_date between '$fromdt' and '$todt')";
    } else if ($fdt != '' && $tdt = '') {
        $fromdt = ahcfree_getFormattedDate($fdt, 'yymmdd');
        $cond .= " and dt ='$fromdt'";
        $cond1 .= " and dt ='$fromdt'";
    }

    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    if ($cnt == true) {
        $sql_query = "SELECT count(*) from (Select DATE_FORMAT(CONVERT_TZ(CONCAT_WS(' ',v.vtr_date,v.vtr_time),'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "'), '%Y-%m-%d') as dt FROM `ahc_recent_visitors` AS v LEFT JOIN `ahc_countries` AS c ON v.ctr_id = c.ctr_id LEFT JOIN `ahc_browsers` AS b ON v.bsr_id = b.bsr_id WHERE v.site_id = " . get_current_blog_id() . "  and v.vtr_ip_address NOT LIKE 'UNKNOWN%%' $cond  ORDER BY v.vtr_id DESC) as res";
        $count = $wpdb->get_var($sql_query);
        return $count;
    }

    $limitCond = "";
    if ($start != '' && $limit != '') {
        $limitCond = " LIMIT " . intval($start) . ", " . intval($limit);
    }

    if ($all == 1) {
        $limitCond = "";
    }

    $sql_query = "SELECT v.vtr_id, v.vtr_ip_address, v.vtr_referer, DATE_FORMAT(CONVERT_TZ(CONCAT_WS(' ',v.vtr_date,v.vtr_time),'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "'), '%Y-%m-%d') as dt ,DATE_FORMAT(CONVERT_TZ(CONCAT_WS(' ',v.vtr_date,v.vtr_time),'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "'), '%Y-%m-%d') as vtr_date, DATE_FORMAT(CONVERT_TZ(CONCAT_WS(' ',v.vtr_date,v.vtr_time),'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "'), '%H:%i:%s') as vtr_time, v.ahc_city, v.ahc_region,
		c.ctr_name, c.ctr_internet_code, b.bsr_name, b.bsr_icon 
		FROM `ahc_recent_visitors` AS v 
		LEFT JOIN `ahc_countries` AS c ON v.ctr_id = c.ctr_id 
		LEFT JOIN `ahc_browsers` AS b ON v.bsr_id = b.bsr_id 
		WHERE v.site_id = " . get_current_blog_id() . " and v.vtr_ip_address NOT LIKE 'UNKNOWN%%' $cond  
		ORDER BY v.vtr_id DESC $limitCond";

    $results = $wpdb->get_results($sql_query);

    if ($results !== false) {
        $arr = array();
        $new = array();
        $c = 0;
        if (is_array($results)) {
            foreach ($results as $hit) {
                if (true) {
                    $visitDate = new DateTime($hit->vtr_date . ' ' . $hit->vtr_time);

                    $arr[$c]['hit_id'] = $hit->vtr_id;
                    $hit_referer = (parse_url($hit->vtr_referer, PHP_URL_HOST) == $_SERVER['SERVER_NAME']) ? '' : rawurldecode($hit->vtr_referer);
                    $hitip = (!empty($hit->hit_referer) ? '<a href="' . esc_url($hit_referer) . '" target="_blank"><img src="' . esc_url(plugins_url('images/openW.jpg', AHCFREE_PLUGIN_MAIN_FILE)) . '" title="' . esc_attr(ahc_view_referer) . '"></a>' : '');
                    $safe_ip = ahcfree_safe_stored_ip($hit->vtr_ip_address);
                    $raw_ip = (get_option('ahcfree_ahcfree_haships') != '1') ? $safe_ip : ahcfree_haship($safe_ip);
                    $ip_cell = '<span class="ahcfree-ip-cell" title="' . ahcfree_esc_attr_strict($raw_ip) . '" style="display:inline-block;max-width:170px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:middle;">' . ahcfree_esc_html_strict($raw_ip) . '</span>';
                    $arr[$c]['hit_ip_address'] = $ip_cell . "&nbsp;" . $hitip;
                    $img = "";
                    if ($hit->ctr_internet_code != '') {
                        $imgurl = plugins_url('images/flags/' . strtolower($hit->ctr_internet_code) . '.png', AHCFREE_PLUGIN_MAIN_FILE);
                        $img = "<img src='" . esc_url($imgurl) . "' border='0' width='22' height='18' title='" . esc_attr($hit->ctr_name) . "' onerror='imgFlagError(this)' />&nbsp;";
                    }

                    // $bimgurl = plugins_url('images/browsers/' . $hit->bsr_icon, AHCFREE_PLUGIN_MAIN_FILE);
                    // $bimg = '<img src="'.$bimgurl.'" border="0" width="20" height="20" title="'.$hit->bsr_name.'" />&nbsp;';
                    $arr[$c]['hit_date'] = $hit->vtr_date;
                    $arr[$c]['hit_time'] = $hit->vtr_time;

                    $arr[$c]['ctr_internet_code'] = $hit->ctr_internet_code;
                    $arr[$c]['bsr_name'] =  ahcfree_esc_html_strict($hit->bsr_name);
                    $arr[$c]['bsr_icon'] = ahcfree_esc_html_strict($hit->bsr_icon);

                    if (strpos($hit->ahc_region, '}')) {
                        $arr[$c]['ahc_region'] = "-";
                    } else {
                        $arr[$c]['ahc_region'] = ahcfree_esc_html_strict($hit->ahc_region);
                    }

                    if (strpos($hit->ahc_city, 'charset')) {
                        $arr[$c]['ahc_city'] = '-';
                    } else {
                        $arr[$c]['ahc_city'] =  ahcfree_esc_html_strict($hit->ahc_city);
                    }

                    $arr[$c]['ctr_name'] = $img . ahcfree_esc_html_strict($hit->ctr_name);
                    $arr[$c]['ctr_name'] .= (!empty($hit->ahc_city)) ? ', ' . ahcfree_esc_html_strict($hit->ahc_city) : '';
                    $arr[$c]['ctr_name'] .= (!empty($hit->ahc_region)) ? ', ' . ahcfree_esc_html_strict($hit->ahc_region) : '';


                    $arr[$c]['time'] = $visitDate->format('d M Y @ h:i a');

                    if ($all == 1) {
                        $new[$c]['hit_ip_address'] = ahcfree_safe_stored_ip($hit->vtr_ip_address);
                        $new[$c]['ctr_name'] = $hit->ctr_name . ", " . $hit->ahc_city . ", " . $hit->ahc_region;
                        $new[$c]['time'] = $visitDate->format('d M Y @ h:i a');
                    }

                    $c++;
                }
            }
        }
        if ($all == 1)
            return $new;
        return $arr;
    } else {
        return false;
    }
}

//--------------------------------------------
/**
 * Retrieves latest of key words used in search
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @return mixed
 */
function ahcfree_get_latest_search_key_words_used($all, $cnt = true, $start = '', $limit = '', $fdt = '', $tdt = '')
{
    global $wpdb;
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $cond = "";
    $cond1 = "";

    if (isset($_POST['from_dt']) && $_POST['from_dt'] != '' && isset($_POST['to_dt']) && $_POST['to_dt'] != '' && isset($_POST['section']) && $_POST['section'] == "lastest_search") {
        $fdt = ahc_free_sanitize_text_or_array_field($_POST['from_dt']);
        $tdt = ahc_free_sanitize_text_or_array_field($_POST['to_dt']);
    }

    if ($fdt != '' && $tdt != '') {
        $fromdt = ahcfree_getFormattedDate($fdt, 'yymmdd');
        $todt = ahcfree_getFormattedDate($tdt, 'yymmdd');
        //$cond =" and (k.kwd_date between '$fromdt' and '$todt')";	
        $cond = " having (dt between '$fromdt' and '$todt')";
        $cond1 = " and (kwd_date between '$fromdt' and '$todt')";
    }

    if ($cnt == true) {
        $sql = "SELECT count(*) FROM `ahc_keywords` AS k LEFT JOIN `ahc_countries` AS c ON k.ctr_id = c.ctr_id JOIN `ahc_browsers` AS b ON k.bsr_id = b.bsr_id JOIN `ahc_search_engines` AS s on k.srh_id = s.srh_id WHERE k.site_id = " . get_current_blog_id() . " and k.kwd_ip_address != 'UNKNOWN' and k.kwd_keywords !='amazon' and c.ctr_id IS NOT NULL $cond1 ORDER BY k.kwd_date DESC, k.kwd_time DESC ";
        $count = $wpdb->get_var($sql);
        return $count;
    }

    $limitCond = "";
    if ($start != '' && $limit != '') {
        $limitCond = " LIMIT " . intval($start) . ", " . intval($limit);
    }

    if ($all == 1) {
        $limitCond = "";
    }

    $sql = "SELECT  k.kwd_date as dt,k.kwd_ip_address, k.kwd_referer, k.kwd_keywords, CONVERT_TZ(CONCAT_WS(' ',k.kwd_date,k.kwd_time),'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "') as kwd_date, CONVERT_TZ(k.kwd_time,'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "') as kwd_time, k.ctr_id, 
		c.ctr_name, c.ctr_internet_code, b.bsr_name, b.bsr_icon, s.srh_name, s.srh_icon 
		FROM `ahc_keywords` AS k 
		LEFT JOIN `ahc_countries` AS c ON k.ctr_id = c.ctr_id 
		JOIN `ahc_browsers` AS b ON k.bsr_id = b.bsr_id 
		JOIN `ahc_search_engines` AS s on k.srh_id = s.srh_id 
		WHERE k.site_id = " . get_current_blog_id() . " and k.kwd_ip_address != 'UNKNOWN' and k.kwd_keywords !='amazon' and c.ctr_id IS NOT NULL $cond
		ORDER BY k.kwd_date DESC, k.kwd_time DESC $limitCond";
    $results = $wpdb->get_results($sql, OBJECT);

    if ($results !== false) {
        $arr = array();
        $new = array();
        $c = 0;
        $custom_timezone_offset = ahcfree_get_current_timezone_offset();
        $custom_timezone_string = ahcfree_get_timezone_string();
        $ahcfree_save_ips = get_option('ahcfree_save_ips_opn');
        if ($custom_timezone_string) {
            $custom_timezone = new DateTimeZone(ahcfree_get_timezone_string());
        }
        foreach ($results as $re) {

            $arr[$c]['hit_referer'] = rawurldecode($re->kwd_referer);
            $arr[$c]['hit_search_words'] = $re->kwd_keywords;
            $arr[$c]['hit_date'] = $re->kwd_date;
            $arr[$c]['hit_time'] = $re->kwd_time;
            $arr[$c]['hit_ip_address'] = esc_html($re->kwd_ip_address);
            $arr[$c]['ctr_name'] = $re->ctr_name;
            $arr[$c]['ctr_internet_code'] = $re->ctr_internet_code;
            $arr[$c]['bsr_name'] = $re->bsr_name;
            $arr[$c]['bsr_icon'] = $re->bsr_icon;
            $arr[$c]['srh_name'] = $re->srh_name;
            $arr[$c]['srh_icon'] = $re->srh_icon;

            $img = '<span>';
            if ($re->ctr_internet_code != '') {
                $imgurl = plugins_url('images/flags/' . strtolower($re->ctr_internet_code) . '.png', AHCFREE_PLUGIN_MAIN_FILE);
                $img .= '<img src="' . esc_url($imgurl) . '" border="0" width="22" height="18" title="' . esc_attr($re->ctr_name) . '" onerror="imgFlagError(this)" />';
            }
            //  $img .= '&nbsp;' . esc_html($re->ctr_name) . '</span>';
            /*$eurl=plugins_url('images/search_engines/' . $re->srh_icon, AHCFREE_PLUGIN_MAIN_FILE);
			$img.='<span><img src="'.$eurl.'" border="0" width="22" height="22" title="'.$re->srh_name.'" /></span>';
			
			$burl=plugins_url('images/browsers/' . $re->bsr_icon, AHCFREE_PLUGIN_MAIN_FILE);
			$img.='<span><img src="'.$burl.'" border="0" width="20" height="20" title="'.$re->bsr_name.'" /></span>';
			*/
            $arr[$c]['img'] = $img;
            $arr[$c]['csb'] = $re->ctr_name . "/" . $re->srh_name . "/" . $re->bsr_name;

            $arr[$c]['keyword'] = '<span class="searchKeyWords"><a href="' . esc_url($re->kwd_referer) . '" target="_blank">' . esc_html($re->kwd_keywords) . '</a></span>';

            $visitDate = new DateTime($re->kwd_date);
            $visitDate->setTimezone($custom_timezone);
            //$arr[$c]['dt'] = '<span class="visitDateTime">'.$visitDate->format('d/m/Y').'</span>';
            $arr[$c]['dt'] = $visitDate->format('d/m/Y');

            if ($all == 1) {
                $new[$c]['csb'] = $re->ctr_name . "/" . $re->srh_name . "/" . $re->bsr_name;
                $new[$c]['keyword'] = $re->kwd_keywords;
                $new[$c]['dt'] = $visitDate->format('d/m/Y');
            }
            $c++;
        }
        if ($all == 1)
            return $new;
        return $arr;
    } else {
        return false;
    }
}

//--------------------------------------------
/**
 * Is in login page
 *
 * @return boolean
 */
function ahcfree_is_login_page()
{
    global $GLOBALS;
    // global $GlobalsAHC;

    // return in_array($GlobalsAHC['pagenow'], array('wp-login.php', 'wp-register.php'));

    if ($GLOBALS['pagenow'] === 'wp-login.php' || $GLOBALS['pagenow'] === 'wp-register.php') {
        return true;
    } else {
        return false;
    }
}

//--------------------------------------------
/**
 * Retrieves today visitors data, for google map
 *
 * @uses wpdb::get_results()
 *
 * @return array
 */
function ahcfree_get_today_visitors_for_map($map_status = '')
{
    global $wpdb;
    $whr = '';

    $custom_timezone_offset = ahcfree_get_current_timezone_offset();

    $current_month = ahcfree_localtime("m");
    $current_year = ahcfree_localtime("Y");
    $past_year = ahcfree_localtime("Y") - 1;
    $past_month = date('m', strtotime('last month'));


    if ($map_status == 'this_month') {
        $whr = " and month(CONVERT_TZ(concat(vtr_date, ' ', vtr_time),'+00:00','+02:00')) = " . $current_month . " and year(CONVERT_TZ(concat(vtr_date, ' ', vtr_time),'+00:00','+02:00')) =  " . $current_year;
    } else if ($map_status == 'past_month') {
        $whr = " and month(CONVERT_TZ(concat(vtr_date, ' ', vtr_time),'+00:00','+02:00')) = " . $past_month . " and year(CONVERT_TZ(concat(vtr_date, ' ', vtr_time),'+00:00','+02:00')) =  " . $past_year;
    } else {
        $whr = " and DATE(CONVERT_TZ(concat(vtr_date, ' ', vtr_time),'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "')) = '" . ahcfree_localtime("Y-m-d") . "'";
    }

    $sql = "select count(vtr_id) as visitors, c.* from `ahc_recent_visitors` recent, `ahc_countries` c where recent.site_id = " . get_current_blog_id() . " and recent.ctr_id = c.ctr_id 
			and c.ctr_latitude IS NOT NULL AND c.ctr_latitude <> 0 AND c.ctr_longitude IS NOT NULL AND c.ctr_longitude <> 0 " . $whr . " GROUP by ctr_id";


    $results = $wpdb->get_results($sql, OBJECT);
    $response = array();
    if ($results !== false) {
        $response['success'] = true;
        $response['data'] = array();
        if (is_array($results) && isset($results[0]->visitors) && !empty($results[0]->visitors)) {
            foreach ($results as $r) {
                $response['data'][$r->ctr_id]['visitors'] = $r->visitors;
                $response['data'][$r->ctr_id]['ctr_name'] = $r->ctr_name;
                $response['data'][$r->ctr_id]['ctr_internet_code'] = $r->ctr_internet_code;
                $response['data'][$r->ctr_id]['ctr_latitude'] = $r->ctr_latitude;
                $response['data'][$r->ctr_id]['ctr_longitude'] = $r->ctr_longitude;
            }
        }
    } else {
        $response['success'] = false;
    }
    return $response;
}
function ahcfree_get_all_visitors_for_map()
{
    global $wpdb;
    $sql = "SELECT c.`ctr_visitors` as visitors, c.ctr_id, c.ctr_name, c.ctr_internet_code, c.ctr_latitude, c.ctr_longitude from `ahc_countries` c where c.site_id = " . get_current_blog_id() . " and  c.ctr_latitude IS NOT NULL AND c.ctr_latitude <> 0 AND c.ctr_longitude IS NOT NULL AND c.ctr_longitude <> 0 group by `ctr_name` ORDER BY ctr_visitors desc LIMIT 10";

    $results = $wpdb->get_results($sql, OBJECT);
    $response = array();
    if ($results !== false) {
        $response['success'] = true;
        $response['data'] = array();
        if (is_array($results) && isset($results[0]->visitors) && !empty($results[0]->visitors)) {
            foreach ($results as $r) {
                $response['data'][$r->ctr_id]['visitors'] = $r->visitors;
                $response['data'][$r->ctr_id]['ctr_name'] = $r->ctr_name;
                $response['data'][$r->ctr_id]['ctr_internet_code'] = $r->ctr_internet_code;
                $response['data'][$r->ctr_id]['ctr_latitude'] = $r->ctr_latitude;
                $response['data'][$r->ctr_id]['ctr_longitude'] = $r->ctr_longitude;
            }
        }
    } else {
        $response['success'] = false;
    }
    return $response;
}

/**
 * Retrieves online visitors data, for google map
 *
 * @uses wpdb::get_results()
 *
 * @return array
 */
function ahcfree_get_online_visitors_for_map()
{
    global $wpdb;
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $sql = "SELECT hits.visitors, hits.ctr_id, 
			c.ctr_name, c.ctr_internet_code, c.ctr_latitude, c.ctr_longitude FROM (
			SELECT COUNT(v.visitor) AS visitors, v.ctr_id FROM (
			SELECT ctr_id, 1 AS visitor FROM `ahc_hits`
			WHERE site_id = " . get_current_blog_id() . " and ctr_id IS NOT NULL AND hit_ip_address NOT LIKE 'UNKNOWN%' and hit_date = DATE( CONVERT_TZ( '" . ahcfree_localtime("Y-m-d H:i:s") . "' ,'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "') ) and TIME( CONVERT_TZ(hit_time,'" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "') ) between TIME(CONVERT_TZ('" . date("Y-m-d H:i:s") . "','" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "') - INTERVAL 60 SECOND) and TIME( CONVERT_TZ('" . date("Y-m-d H:i:s") . "','" . AHCFREE_SERVER_CURRENT_TIMEZONE . "','" . $custom_timezone_offset . "') )
			GROUP BY hit_ip_address 
			) AS v 
			GROUP BY ctr_id) AS hits 
			JOIN `ahc_countries` AS c ON hits.ctr_id = c.ctr_id 
			WHERE c.site_id = " . get_current_blog_id() . " and c.ctr_latitude IS NOT NULL AND c.ctr_latitude <> 0 AND c.ctr_longitude IS NOT NULL AND c.ctr_longitude <> 0 ";

    $results = $wpdb->get_results($sql, OBJECT);
    $response = array();
    if ($results !== false) {
        $response['success'] = true;
        $response['data'] = array();
        if (is_array($results) && isset($results[0]->visitors) && !empty($results[0]->visitors)) {
            foreach ($results as $r) {
                $response['data'][$r->ctr_id]['visitors'] = $r->visitors;
                $response['data'][$r->ctr_id]['ctr_name'] = $r->ctr_name;
                $response['data'][$r->ctr_id]['ctr_internet_code'] = $r->ctr_internet_code;
                $response['data'][$r->ctr_id]['ctr_latitude'] = $r->ctr_latitude;
                $response['data'][$r->ctr_id]['ctr_longitude'] = $r->ctr_longitude;
            }
        }
    } else {
        $response['success'] = false;
    }
    return $response;
}

//--------------------------------------------
/**
 * Detect if the visitor is search engine bot
 *
 * @uses wpdb::get_results()
 *
 * @return boolean
 */
function ahcfree_is_search_engine_bot()
{
    global $wpdb, $_SERVER;
    $results = $wpdb->get_results("SELECT `bot_name` FROM `ahc_search_engine_crawlers` where site_id = " . get_current_blog_id(), OBJECT);
    foreach ($results as $crawler) {
        if (stripos($_SERVER['HTTP_USER_AGENT'], $crawler->bot_name) !== false) {
            return true;
        }
    }

    if (stripos($_SERVER['REQUEST_URI'], 'robots.txt') !== false) {
        return true;
    }

    if (stripos($_SERVER['REQUEST_URI'], 'Bot') !== false) {
        return true;
    }

    if (stripos($_SERVER['REQUEST_URI'], 'bot') !== false) {
        return true;
    }
    return false;
}

//--------------------------------------------
/**
 * Detect if the visitor is WordPress bot
 *
 * @return boolean
 */
function ahcfree_is_wordpress_bot()
{
    global $_SERVER;
    if (stripos($_SERVER['HTTP_USER_AGENT'], 'WordPress') !== false) {
        return true;
    }
    return false;
}

//--------------------------------------------
/**
 * Detects post id, post title and post type of current page
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @param object $query. this object is passed to the callback function of "parse_query" hooked action
 * @return mixed
 */
function ahcfree_detect_requested_page($query)
{
    global $wpdb;
    $vars = $query->query_vars;
    if (isset($vars['p']) && !empty($vars['p'])) {
        $result = $wpdb->get_results($wpdb->prepare("SELECT post_title FROM " . $wpdb->prefix . "posts WHERE site_id = %d and ID = %d ", get_current_blog_id(), $vars['p']));
        if ($result !== false && $wpdb->num_rows > 0) {
            return array('page_id' => $vars['p'], 'page_title' => $result[0]->post_title, 'post_type' => 'post');
        }
    } else if (isset($vars['name']) && !empty($vars['name'])) {
        $result = $wpdb->get_results($wpdb->prepare("SELECT ID, post_title FROM " . $wpdb->prefix . "posts WHERE site_id = %d and post_name = %s ", get_current_blog_id(), $vars['name']));
        if ($result !== false && $wpdb->num_rows > 0) {
            return array('page_id' => $result[0]->ID, 'page_title' => $result[0]->post_title, 'post_type' => 'post');
        }
    } else if (isset($vars['pagename']) && !empty($vars['pagename'])) {
        $result = $wpdb->get_results($wpdb->prepare("SELECT ID, post_title FROM " . $wpdb->prefix . "posts WHERE site_id = %d and post_name = %s AND post_type = %s", get_current_blog_id(), ahcfree_get_subpage_name($vars['pagename']), 'page'));
        if ($result !== false && $wpdb->num_rows > 0) {
            return array('page_id' => $result[0]->ID, 'page_title' => $result[0]->post_title, 'post_type' => 'page');
        }
    } else if (isset($vars['page_id']) && !empty($vars['page_id'])) {
        $result = $wpdb->get_results($wpdb->prepare("SELECT post_title FROM " . $wpdb->prefix . "posts WHERE site_id = %d and ID = %s AND post_type = %s", get_current_blog_id(), $vars['page_id'], 'page'));
        if ($result !== false && $wpdb->num_rows > 0) {
            return array('page_id' => $page_id, 'page_title' => $result[0]->post_title, 'post_type' => 'page');
        }
    } else {
        return array('page_id' => 'HOMEPAGE', 'page_title' => NULL, 'post_type' => NULL);
    }
}


function ahcfree_get_subpage_name($page_name)
{
    $sub_name = strrchr($page_name, '/');
    if (!$sub_name) {
        return $page_name;
    }
    return substr($sub_name, 1);
}
//--------------------------------------------
/**
 * Initiates tracking process
 *
 * @param object $query. this object is passed to this callback function of "parse_request" hooked action
 * @return void
 */
/*function ahcfree_track_visitor($query) {

    $exclude_ips = AHCFREE_AHCFREE_EXCLUDE_IPS;
    if ($exclude_ips == '' or $exclude_ips == '') {
        $exclude_ips = array();
    }
    if (AHCFREE_AHCFREE_EXCLUDE_IPS != NULL && AHCFREE_AHCFREE_EXCLUDE_IPS != '') {
        $exclude_ips = explode("\n", $exclude_ips);
    }

    if (ahcfree_should_track_visitor() && !ahcfree_is_login_page() && !ahcfree_is_search_engine_bot() && !ahcfree_is_wordpress_bot()) {
        if (!in_array(ahcfree_get_client_ip_address(), $exclude_ips)) {

            $page = ahcfree_detect_requested_page($query);
            if (is_array($page)) {
                GlobalsAHC::$page_id = $page['page_id'];
                GlobalsAHC::$page_title = $page['page_title'];
                GlobalsAHC::$post_type = $page['post_type'];
            } else {
                return;
            }
            $hitsCounter = new WPHitsCounter(GlobalsAHC::$page_id, GlobalsAHC::$page_title, GlobalsAHC::$post_type);
            $hitsCounter->traceVisitorHit();
        }
    }
}*/


function ahcfree_track_visitor()
{
    $exclude_ips_arr = array();
    $exclude_ips = AHCFREE_EXCLUDE_IPS;
    if ($exclude_ips == '' or empty($exclude_ips)) {
        $exclude_ips = array();
    } else {

        $exclude_ips = str_ireplace("\n", " ", $exclude_ips);
        $exclude_ips = str_ireplace(",", " ", $exclude_ips);

        $exclude_ips = explode(" ", $exclude_ips);
    }


    $client_ip_address = trim(ahcfree_get_client_ip_address());
    foreach ($exclude_ips as $k => $v) {

        if ($v != '') {

            $exclude_ips_arr[] = trim($v);
        }
    }



    // Bot filter: check BOTH the real request User-Agent header and the one the
    // page script reported (they are the same for real browsers).
    $header_ua = isset($_SERVER['HTTP_USER_AGENT']) && is_string($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $posted_ua = isset($_POST['useragent']) && is_string($_POST['useragent']) ? wp_unslash($_POST['useragent']) : '';
    if (ahcfree_is_bot_user_agent($header_ua) || ($posted_ua !== '' && ahcfree_is_bot_user_agent($posted_ua))) {
        wp_send_json(array('ok' => 0));
    }

    if (!ahcfree_is_login_page() && !ahcfree_is_search_engine_bot() && !ahcfree_is_wordpress_bot()) {

        if (!in_array($client_ip_address, $exclude_ips_arr)) {


            $page_id = intval($_POST['page_id']);
           // $page_title = ahc_free_sanitize_text_or_array_field($_POST['page_title']);
           
            $page_title_raw = isset($_POST['page_title']) ? wp_unslash($_POST['page_title']) : '';
			$page_title_decoded = html_entity_decode($page_title_raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
			$page_title = sanitize_text_field(wp_strip_all_tags($page_title_decoded, true));
            $post_type = ahc_free_sanitize_text_or_array_field($_POST['post_type']);
            $_SERVER['HTTP_REFERER'] = ahc_free_sanitize_text_or_array_field($_POST['referer']);
            $_SERVER['HTTP_USER_AGENT'] = ahc_free_sanitize_text_or_array_field($_POST['useragent']);
            $_SERVER['SERVER_NAME'] = ahc_free_sanitize_text_or_array_field($_POST['servername']);
            $_SERVER['HTTP_HOST'] = ahc_free_sanitize_text_or_array_field($_POST['hostname']);
            $_SERVER['REQUEST_URI'] = ahc_free_sanitize_text_or_array_field($_POST['request_uri']);

            $hitsCounter = new WPHitsCounter($page_id, $page_title, $post_type);
            $hit_id = (int) $hitsCounter->traceVisitorHit();

            // Site search: counted once per visitor, term and day (a reload of
            // the same results page reuses the hit and is not counted again).
            if ($hit_id > 0 && $hitsCounter->isNewHit && !empty($_POST['search_term']) && is_string($_POST['search_term'])) {
                ahcfree_record_site_search(wp_unslash($_POST['search_term']), isset($_POST['search_results']) ? absint($_POST['search_results']) : 0);
            }

            if ($hit_id > 0) {
                // The page script uses this id + signature to report how long the
                // visitor actually looked at the page (see ahcfree_track_engagement).
                wp_send_json(array(
                    'ok'    => 1,
                    'hit'   => $hit_id,
                    'token' => ahcfree_hit_token($hit_id),
                ));
            }
        }
    }

    wp_send_json(array('ok' => 0));
}

/**
 * Signature that ties an engagement report to one specific hit row, so a
 * visitor can only ever add time to the page view they actually made.
 *
 * @param int $hit_id
 * @return string
 */
function ahcfree_hit_token($hit_id)
{
    return substr(wp_hash('ahcfree_hit|' . (int) $hit_id, 'nonce'), 0, 20);
}

/**
 * Receives "engaged time" from the page script (js/front.js).
 *
 * The script only counts time while the tab is visible AND the visitor has
 * interacted recently, and sends the seconds accumulated since its previous
 * report. This replaces the Heartbeat-based duration (8.7 - 8.17), which kept
 * counting for background / idle tabs and measured "first to last request of
 * the same IP during the whole day" - the cause of 16-24 minute averages.
 *
 * @return void
 */
function ahcfree_track_engagement()
{
    $hit_id  = isset($_POST['hit']) ? absint($_POST['hit']) : 0;
    $token   = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    $seconds = isset($_POST['s']) ? absint($_POST['s']) : 0;

    if ($hit_id < 1 || $seconds < 1 || !hash_equals(ahcfree_hit_token($hit_id), $token)) {
        wp_send_json(array('ok' => 0));
    }

    // One report can never exceed the client's own reporting interval by
    // much; the per page-view total is capped at 30 minutes.
    $seconds = min($seconds, AHCFREE_ENGAGEMENT_MAX_REPORT);

    global $wpdb;
    $wpdb->query($wpdb->prepare(
        "UPDATE `ahc_hits`
            SET `hit_duration` = LEAST(IFNULL(`hit_duration`, 0) + %d, %d)
          WHERE `hit_id` = %d AND `site_id` = %d",
        $seconds,
        AHCFREE_ENGAGEMENT_MAX_PER_HIT,
        $hit_id,
        get_current_blog_id()
    ));

    // Keep the visitor in "online now" while they are actively reading.
    $ip = $wpdb->get_var($wpdb->prepare("SELECT `hit_ip_address` FROM `ahc_hits` WHERE `hit_id` = %d", $hit_id));
    if ($ip) {
        $now_local = ahcfree_localtime('Y-m-d H:i:s');
        $wpdb->query($wpdb->prepare(
            "UPDATE `ahc_online_users` SET `date` = %s
              WHERE `hit_ip_address` = %s AND `site_id` = %d AND `date` >= DATE_SUB(%s, INTERVAL 30 MINUTE)",
            $now_local,
            $ip,
            get_current_blog_id(),
            $now_local
        ));
    }

    wp_send_json(array('ok' => 1));
}

if (!defined('AHCFREE_ENGAGEMENT_MAX_REPORT')) {
    define('AHCFREE_ENGAGEMENT_MAX_REPORT', 300);
}
if (!defined('AHCFREE_ENGAGEMENT_MAX_PER_HIT')) {
    define('AHCFREE_ENGAGEMENT_MAX_PER_HIT', 1800);
}

//--------------------------------------------
/**
 * Ceil for decimal numbers with precision
 *
 * @param float $number
 * @param integer $precision
 * @param string $separator
 * @return float
 */
function ahcfree_ceil_dec($number, $precision, $separator)
{
    if (strpos($number, '.') !== false) {
        $numberpart = explode($separator, $number);
        $numberpart[1] = substr_replace($numberpart[1], $separator, $precision, 0);
        if ($numberpart[0] >= 0) {
            $numberpart[1] = ceil($numberpart[1]);
        } else {
            $numberpart[1] = floor($numberpart[1]);
        }

        $ceil_number = array($numberpart[0], $numberpart[1]);
        return implode($separator, $ceil_number);
    }
    return $number;
}

//--------------------------------------------
/**
 * Retrieve sum visits by post title
 *
 * @uses wpdb::prepare()
 * @uses wpdb::get_results()
 *
 * @return mixed
 */
function ahcfree_get_traffic_by_title($all, $cnt = false, $start = '0', $limit = '10', $search = '')
{

    global $wpdb;
    $sql2 = '';
    $sql1 = "SELECT SUM(hits) AS sm FROM (
			SELECT SUM(til_hits) AS hits 
			FROM ahc_title_traffic 
			where site_id =" . get_current_blog_id() . "
			GROUP BY til_page_id
			) myTable";


    $cond = "";
    $search_like = '';
    if ($search != '') {
        $search_like = '%' . $wpdb->esc_like($search) . '%';
        $cond = " and til_page_title like %s";
    }

    if ($cnt == true) {
        $sql2 = "SELECT til_page_id, til_page_title, til_hits 
			FROM ahc_title_traffic where site_id =" . get_current_blog_id() . " $cond 
			GROUP BY til_page_id , til_page_title, til_hits
			ORDER BY til_hits DESC limit %d, %d";

        if ($search_like !== '') {
            $count = $wpdb->get_results($wpdb->prepare($sql2, $search_like, $start, $limit));
        } else {
            $count = $wpdb->get_results($wpdb->prepare($sql2, $start, $limit));
        }
        return   $wpdb->num_rows;
    }

    $limitCond = "";
    if ($start != '' && $limit != '') {
        $sql2 = "SELECT til_page_id, til_page_title, til_hits 
			FROM ahc_title_traffic where site_id =" . get_current_blog_id() . " $cond 
			GROUP BY til_page_id , til_page_title, til_hits
			ORDER BY til_hits DESC limit %d, %d";
    }





    $result1 = $wpdb->get_results($sql1);
    if ($result1 !== false && $sql2 != '') {
        $total = $result1[0]->sm;

        if ($search_like !== '') {
            $result2 = $wpdb->get_results($wpdb->prepare($sql2, $search_like, $start, $limit));
        } else {
            $result2 = $wpdb->get_results($wpdb->prepare($sql2, $start, $limit));
        }
        if ($result2 !== false) {
            $arr = array();
            if ($wpdb->num_rows > 0) {
                $c = 0;
                if ($start == "")
                    $start = 0;
                $no = $start;
                foreach ($result2 as $r) {
                    $ans = 0;
                    $arr[$c]['rank'] = $no + 1;
                    //$arr[$c]['til_page_id'] = $r->til_page_id;
                    if ($all == 1)
                        $arr[$c]['til_page_title'] = $r->til_page_title;
                    else
                        $arr[$c]['til_page_title'] = "<a href='" . esc_url(get_permalink($r->til_page_id)) . "' target='_blank'>" . ahcfree_esc_html_strict($r->til_page_title) . "</a>";
                    $arr[$c]['til_hits'] = $r->til_hits;
                    $ans = ($total > 0) ? ahcfree_ceil_dec((($r->til_hits / $total) * 100), 2, ".")  : 0;
                    $arr[$c]['percent'] = ahcfree_NumFormat($ans) . '%';
                    $c++;
                    $no++;
                }
            }
            return $arr;
        }
    }
    return false;
}

//--------------------------------------------
/**
 * Retrieves sum of visits order by time
 *
 * @uses wpdb::get_results()
 *
 * @return mixed
 */
function ahcfree_get_time_visits($all, $start = '', $limit = '', $fdt = '', $tdt = '')
{
    global $wpdb;
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $vst_date = "CONVERT_TZ(vst_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . $custom_timezone_offset . "')";

    $cond = "";

    if (isset($_POST['vfrom_dt']) && $_POST['vfrom_dt'] != '' && isset($_POST['vto_dt']) && $_POST['vto_dt'] != '' && isset($_POST['section']) && $_POST['section'] == "visit_time") {
        $fdt = ahc_free_sanitize_text_or_array_field($_POST['vfrom_dt']);
        $tdt = ahc_free_sanitize_text_or_array_field($_POST['vto_dt']);
    } else if (isset($_POST['vfrom_dt']) && $_POST['vfrom_dt'] != '' && isset($_POST['section']) && $_POST['section'] == "visit_time") {
        $fdt = ahc_free_sanitize_text_or_array_field($_POST['vfrom_dt']);
    }
    if ($fdt != '' && $tdt != '') {
        $fromdt = ahcfree_getFormattedDate($fdt, 'yymmdd');
        $todt = ahcfree_getFormattedDate($tdt, 'yymmdd');
        $cond = "(DATE($vst_date) between '" . $fromdt . "' and '$todt')";
        $groupby = " hour";
    } else if ($fdt != '') {
        $fromdt = ahcfree_getFormattedDate($fdt, 'yymmdd');
        $cond = "DATE($vst_date) = '" . $fromdt . "'";
        $groupby = " hour($vst_date)";
    } else {
        $cond = "DATE($vst_date) = '" . ahcfree_localtime('Y-m-d') . "'";
        $groupby = " hour($vst_date)";
    }

    $sql1 = "SELECT SUM(vtm_visitors) AS sm FROM ahc_visits_time WHERE site_id = " . get_current_blog_id() . " and DATE($vst_date) = '" . ahcfree_localtime('Y-m-d') . "'";


    $sql2 = "SELECT date(vst_date) as dt,hour($vst_date) AS hour, SUM(vst_visitors) AS vst_visitors, SUM(vst_visits) AS vst_visits FROM `ahc_visitors` 
WHERE site_id = " . get_current_blog_id() . " and $cond GROUP BY $groupby";

    //echo $sql2;
    //$result1 = $wpdb->get_results($sql1);
    //if ($result1 !== false) {
    $total = 0;
    $result2 = $wpdb->get_results($sql2);
    //asort($result2);
    $utc_data = array();

    if ($result2 !== false) {
        $arr = array();
        $new = array();
        $hourDetails = array();
        foreach ($result2 as $r) {

            if (isset($hourDetails[$r->hour])) {
                $hourDetails[$r->hour]['visitor']    += $r->vst_visitors;
                $hourDetails[$r->hour]['visits']    += $r->vst_visits;
                $hourDetails[$r->hour]['counter'] += 1;
            } else {
                $hourDetails[$r->hour] = array(
                    'visitor'     => $r->vst_visitors,
                    'visits'    => $r->vst_visits,
                    'counter' => 1
                );
            }
            //$dtArr[]= $hourDetails;
            $total += $r->vst_visitors;
        }

        if ($start == '')
            $start = 0;
        if ($limit != '' && $start == 20)
            $end = 24;
        else if ($limit == "")
            $end = 24;
        else
            $end = $limit + $start;

        if ($all == 1) {
            $start = 0;
            $end = 24;
        }
        $k = 0;
        $avgtotal = 0;
        for ($i = $start; $i < $end; $i++) {

            $vtm_visitors = 0;
            $vtm_visits = 0;
            $totalDt =  count($hourDetails);

            if (isset($hourDetails[$i])) {
                $vtm_visitors = $hourDetails[$i]['visitor'] / $hourDetails[$i]['counter'];
                $avgtotal += $vtm_visitors;
                $vtm_visits = $hourDetails[$i]['visits'] / $hourDetails[$i]['counter'];
            }
            if ($i < 10) {
                $timeTo = $timeFrom = '0' . $i;
            } else {
                $timeTo = $timeFrom = $i;
            }
            $arr[$k]['vtm_time_from'] = $timeFrom . ':00';
            $arr[$k]['vtm_time_to'] = $timeTo . ':59';
            // $arr[$k]['percent'] = ($total > 0) ? ahcfree_ceil_dec((($vtm_visitors / $total) * 100), 2, ".") : 0;

            $arr[$k]['time'] = $timeFrom . ':00 - ' . $timeTo . ':59';

            $arr[$k]['vtm_visitors'] = ceil($vtm_visitors);
            $arr[$k]['vtm_visits'] = ceil($vtm_visits);

            if ($all == 1) {
                $new[$k]['time'] = $timeFrom . ':00 - ' . $timeTo . ':59';
                $new[$k]['vtm_visitors'] = ceil($vtm_visitors);
                $new[$k]['vtm_visits'] = ceil($vtm_visits);
            }
            $k++;
        }
        $avgtotal = $total;

        $j = 0;
        for ($i = $start; $i < $end; $i++) {
            if (isset($hourDetails[$i])) {
                $vtm_visitors = $hourDetails[$i]['visitor'] / $hourDetails[$i]['counter'];
            } else {
                $vtm_visitors = 0;
            }

            $arr[$j]['percent'] = ($avgtotal > 0) ? ahcfree_ceil_dec((($vtm_visitors / $total) * 100), 2, ".") : 0;
            $per = ($avgtotal > 0) ? ahcfree_ceil_dec((($vtm_visitors / $avgtotal) * 100), 2, ".") : 0;

            if ($all == 1)
                $new[$j]['percent'] = $per;

            if (ceil($per) > 25 && ceil($per) < 50) {
                $cls = 'visitorsGraph2';
            } else if (ceil($per) > 50) {
                $cls = 'visitorsGraph3';
            } else {
                $cls = 'visitorsGraph';
            }

            $per_val = ($per > 0) ? '' . ($per) . '%' : '';

            $css = (!empty($per)) ? 'style="width: ' . ceil($per) . '%;"' : '';
            $arr[$j]['graph'] = '<div class="visitorsGraphContainer"><div class="' . esc_attr($cls) . '" ' . $css . '>&nbsp;' . $per_val . '</div><div class="cleaner"></div></div>';
            $j++;
            $cls = '';
            $per = 0;
        }
        if ($all == 1)
            return $new;
        return $arr;
    }
    //}
    return false;
}

function ahcfree_advanced_get_link($url, $followRedirects = true)
{
    $ahc_data = wp_remote_get($url);
    return json_decode(wp_remote_retrieve_body($ahc_data));
}

//--------------------------------------------
/**
 * Returns client IP address
 *
 * @return string
 */


function ahc_free_get_simple_ip($ip)
{
    $exploded_ip = explode(":", $ip);
    $size = sizeof($exploded_ip);

    if ($size == 1) // ipv4 format
        return $ip;

    if ($size == 4) // ipv4 in ipv6 format
    {
        if (empty($exploded_ip[0]) && empty($exploded_ip[1]) && strtoupper($exploded_ip[2]) == "FFFF")
            return $exploded_ip[3];
    }

    return $ip; // default ipv6
}

function ahcfree_get_client_ip_address()
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    // Security: every header below can be forged by the client. Only accept a
    // value that is a syntactically valid IP address, so nothing else
    // (HTML/JS payloads, HTML entities, garbage) can ever be stored in the DB.
    //
    // Accuracy (8.18): CDN headers come first (Cloudflare / Akamai put the real
    // visitor there, while X-Real-IP is often the CDN edge itself, which made
    // every visitor look like they came from the CDN's country). Proxy headers
    // only accept PUBLIC addresses, so an internal proxy hop (10.x, 172.16.x,
    // 192.168.x, 127.0.0.1) is skipped instead of being stored as the visitor.
    $headers = array(
        'HTTP_CF_CONNECTING_IP',
        'HTTP_TRUE_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_REAL_IP',
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
    );

    foreach ($headers as $header) {
        if (empty($_SERVER[$header]) || !is_string($_SERVER[$header])) {
            continue;
        }

        // Headers such as X-Forwarded-For may contain a comma separated list.
        $candidates = preg_split('/[,;]/', wp_unslash($_SERVER[$header]));
        foreach ($candidates as $candidate) {
            $candidate = ahcfree_normalize_ip_candidate($candidate);
            if ($candidate !== '' && ahcfree_is_public_ip($candidate)) {
                return $cached = $candidate;
            }
        }
    }

    // Direct connection: REMOTE_ADDR is set by the web server and cannot be
    // forged. A private address is still a real, stable visitor id (intranet
    // sites); only loopback means "a local proxy hid the visitor".
    if (!empty($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])) {
        $remote = ahcfree_normalize_ip_candidate($_SERVER['REMOTE_ADDR']);
        if ($remote !== '' && $remote !== '127.0.0.1' && $remote !== '::1') {
            return $cached = $remote;
        }
    }

    return $cached = 'UNKNOWN';
}

/**
 * Turns one raw header token into a bare, valid IP (or '').
 * Handles "for=1.2.3.4", quoted / bracketed IPv6, "1.2.3.4:port",
 * "[2001:db8::1]:port" and IPv4-mapped IPv6 ("::ffff:1.2.3.4").
 *
 * @param mixed $candidate
 * @return string
 */
function ahcfree_normalize_ip_candidate($candidate)
{
    if (!is_string($candidate)) {
        return '';
    }
    $candidate = trim($candidate);
    if (stripos($candidate, 'for=') === 0) {
        $candidate = substr($candidate, 4);
    }
    $candidate = trim($candidate, " \"'");

    if (preg_match('/^\[([0-9a-f:.]+)\](?::\d+)?$/i', $candidate, $m)) {
        $candidate = $m[1];
    } elseif (preg_match('/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $candidate, $m)) {
        $candidate = $m[1];
    }

    if (preg_match('/^::ffff:(\d{1,3}(?:\.\d{1,3}){3})$/i', $candidate, $m)) {
        $candidate = $m[1];
    }

    return ahcfree_validate_ip($candidate);
}

/**
 * True for a routable (non private, non reserved) IPv4/IPv6 address.
 *
 * @param string $ip
 * @return bool
 */
function ahcfree_is_public_ip($ip)
{
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

/**
 * Stable placeholder id for a visitor whose IP could not be determined.
 * Before 8.18 every such hit got a random uniqid(), so each page view of the
 * same person was counted as a brand-new visitor. Now the same browser on the
 * same day maps to the same id. Format stays "UNKNOWN<hex>" so existing
 * validation (ahcfree_safe_stored_ip) keeps accepting it.
 *
 * @return string
 */
function ahcfree_unknown_visitor_id()
{
    $ua   = isset($_SERVER['HTTP_USER_AGENT']) && is_string($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $lang = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) && is_string($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';
    return 'UNKNOWN' . substr(md5($ua . '|' . $lang . '|' . gmdate('Y-m-d')), 0, 13);
}

/**
 * Central bot / crawler / automation detection used by the tracking endpoint.
 *
 * Many crawlers that execute JavaScript (and therefore fire the tracking
 * request) do NOT contain the word "bot": GoogleOther, Google-InspectionTool,
 * Chrome-Lighthouse, HeadlessChrome, Puppeteer, uptime monitors, HTTP
 * libraries... Before 8.18 those were counted as real visitors (including
 * "search engine visits", because many of them send a google.com referer).
 *
 * @param string $user_agent
 * @return bool
 */
function ahcfree_is_bot_user_agent($user_agent)
{
    $ua = is_string($user_agent) ? trim($user_agent) : '';

    // Real browsers always send a long UA string.
    if (strlen($ua) < 20) {
        $is_bot = true;
    } else {
        $is_bot = (bool) preg_match(
            '~bot|crawl|spider|slurp|mediapartners|facebookexternalhit|facebookcatalog|meta-externalagent|embedly|quora link preview|'
                . 'outbrain|vkshare|w3c_validator|validator\.nu|whatsapp|skypeuripreview|nuzzel|'
                . 'headless|phantomjs|puppeteer|playwright|selenium|webdriver|electron/|lighthouse|pagespeed|gtmetrix|pingdom|'
                . 'uptime|monitor|statuscake|site24x7|newrelic|datadog|checkly|'
                . 'google-inspectiontool|googleother|google-read-aloud|google-extended|google-safety|storebot|feedfetcher|'
                . 'google favicon|duplexweb|bingpreview|ia_archiver|archive\.org|'
                . 'wget|curl/|python|java/|okhttp|go-http-client|libwww|httpclient|httpunit|axios|node-fetch|undici|guzzle|'
                . 'scrapy|httpx|aiohttp|postman|insomnia|wordpress|wp-rocket|preload|cache-warm|'
                . 'zgrab|masscan|nmap|nikto|sqlmap|wpscan|semrush|ahrefs|mj12|dotbot|petalbot|bytespider|'
                . 'gptbot|chatgpt|claudebot|claude-web|anthropic|perplexity|ccbot|amazonbot|cohere|diffbot|'
                . 'dataforseo|serpstat|blexbot|megaindex|screaming frog|sitebulb|oncrawl|ltx71|netcraft|censys|shodan|'
                . 'expanse|internet-measurement|scanner~i',
            // "CUBOT" is a phone brand, not a crawler.
            str_ireplace('cubot', '', $ua)
        );
    }

    /**
     * Lets site owners add/remove their own rules.
     *
     * @param bool   $is_bot
     * @param string $ua
     */
    return (bool) apply_filters('ahcfree_is_bot_user_agent', $is_bot, $ua);
}

/**
 * Returns the IP if it is a valid IPv4/IPv6 address, otherwise an empty string.
 *
 * @param mixed $ip
 * @return string
 */
function ahcfree_validate_ip($ip)
{
    if (!is_string($ip)) {
        return '';
    }
    $ip = trim($ip);
    $valid = filter_var($ip, FILTER_VALIDATE_IP);
    return ($valid === false) ? '' : $valid;
}

/**
 * Escape a value for an HTML attribute, ALWAYS re-encoding existing entities.
 * WordPress' esc_attr() uses double_encode = false, so a stored value such as
 * "&lt;img ...&gt;" would be emitted unchanged and decoded back to markup by
 * jQuery .data(). This helper prevents that.
 *
 * @param mixed $value
 * @return string
 */
function ahcfree_esc_attr_strict($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', true);
}

/**
 * Escape a value for HTML text, ALWAYS re-encoding existing entities.
 *
 * @param mixed $value
 * @return string
 */
function ahcfree_esc_html_strict($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', true);
}

/**
 * Returns a stored visitor IP that is safe to display: a valid IP, an
 * "UNKNOWN..." placeholder, or a hashed IP. Anything else becomes 'UNKNOWN'.
 *
 * @param mixed $ip
 * @return string
 */
function ahcfree_safe_stored_ip($ip)
{
    $ip = is_string($ip) ? trim($ip) : '';
    if ($ip === '') {
        return 'UNKNOWN';
    }
    if (ahcfree_validate_ip($ip) !== '') {
        return $ip;
    }
    if (preg_match('/^UNKNOWN[0-9a-f]*$/i', $ip)) {
        return $ip;
    }
    return 'UNKNOWN';
}

/**
 * One-time cleanup: remove rows whose stored IP is not a real IP address
 * (e.g. XSS payloads injected through forged IP headers before 8.16).
 *
 * @return void
 */
function ahcfree_cleanup_invalid_ips()
{
    if (get_option('ahcfree_invalid_ips_cleaned_817')) {
        return;
    }
    global $wpdb;
    $regex = '^([0-9A-Fa-f:.]+|UNKNOWN[0-9A-Fa-f]*)$';
    $tables = array(
        'ahc_recent_visitors' => 'vtr_ip_address',
        'ahc_hits'            => 'hit_ip_address',
    );
    foreach ($tables as $table => $column) {
        $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
        if ($exists !== $table) {
            continue;
        }
        $wpdb->query($wpdb->prepare("DELETE FROM `{$table}` WHERE `{$column}` NOT REGEXP %s", $regex));
    }
    update_option('ahcfree_invalid_ips_cleaned_817', 1, false);
}
add_action('admin_init', 'ahcfree_cleanup_invalid_ips');

//--------------------------------------------
/**
 * To include scripts and styles tags into the head
 *
 * @uses wp_register_style()
 * @uses wp_enqueue_style()
 * @uses wp_register_script()
 * @uses wp_enqueue_script()
 *
 * @return void
 */
function ahcfree_include_scripts()
{
    wp_register_style('ahc_custom_css', plugins_url('css/custom.css', AHCFREE_PLUGIN_MAIN_FILE), '', time());
    wp_enqueue_style('ahc_custom_css');

    wp_register_style('ahc_lang_css', plugins_url('css/vtrts_css_stylesheet.css', AHCFREE_PLUGIN_MAIN_FILE), '', '1.4');
    wp_enqueue_style('ahc_lang_css');

    // 8.18: dashboard redesign (same design language as the Pro dashboard).
    // Version = plugin version + file time, so browsers and caching plugins
    // always fetch the new file after an update (a fixed version kept serving
    // the old cached stylesheet).
    wp_register_style('ahcfree_redesign_css', plugins_url('css/ahcfree_redesign.css', AHCFREE_PLUGIN_MAIN_FILE), array('ahc_lang_css'), AHCFREE_VERSION . '.' . @filemtime(AHCFREE_PLUGIN_ROOT_DIR . '/css/ahcfree_redesign.css'));
    wp_enqueue_style('ahcfree_redesign_css');


    wp_register_script('slimselect_js', plugins_url('js/slimselect.min.js', AHCFREE_PLUGIN_MAIN_FILE), null, null, true);
    wp_enqueue_script('slimselect_js');


    wp_register_style('slimselect', plugins_url('css/slimselect.min.css', AHCFREE_PLUGIN_MAIN_FILE));
    wp_enqueue_style('slimselect');

    wp_register_style('ahc_bootstrap_css', plugins_url('lib/bootstrap/css/bootstrap.min.css', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_style('ahc_bootstrap_css');

    wp_enqueue_script('jquery');

    wp_register_script('ahc_bootstrap_js', plugins_url('lib/bootstrap/js/bootstrap.min.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_script('ahc_bootstrap_js');

    wp_register_script('ahc_lang_js', plugins_url('lang/js/' . GlobalsAHC::$lang . '_lang.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_script('ahc_lang_js');

    /* Pagination and export */
    wp_register_script('ahc_datatable_js', plugins_url('js/jquery.dataTables.min.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_script('ahc_datatable_js');
    wp_register_script('ahc_tableexport_js', plugins_url('js/dataTables.buttons.min.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_script('ahc_tableexport_js');
    wp_register_script('ahc_jzip_js', plugins_url('js/jszip.min.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_script('ahc_jzip_js');
    wp_register_script('ahc_tableexportbutton_js', plugins_url('js/buttons.html5.min.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_script('ahc_tableexportbutton_js');

    wp_register_script('ahc_xlscore_js', plugins_url('js/xlsx.core.min.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_script('ahc_xlscore_js');
    wp_register_script('ahc_filesave_js', plugins_url('js/FileSaver.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_script('ahc_filesave_js');
    wp_register_script('ahc_xls_js', plugins_url('js/jhxlsx.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_script('ahc_xls_js');

    wp_register_style('jquery_date_css', plugins_url('css/datepicker.css', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_style('jquery_date_css');



    wp_enqueue_script('jquery-ui-datepicker', array('jquery'));

    /* Leaflet map (free visitor map) */
    wp_register_style('ahc_leaflet_css', plugins_url('css/leaflet.css', AHCFREE_PLUGIN_MAIN_FILE), '', '1.4.0');
    wp_enqueue_style('ahc_leaflet_css');
    wp_register_script('ahc_leaflet_js', plugins_url('js/leaflet.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.4.0', true);
    wp_enqueue_script('ahc_leaflet_js');

    wp_register_script('ahc_main_js', plugins_url('js/ahcfree_js_scripts.js', AHCFREE_PLUGIN_MAIN_FILE), array('jquery'), AHCFREE_VERSION . '.' . @filemtime(AHCFREE_PLUGIN_ROOT_DIR . '/js/ahcfree_js_scripts.js'));
    wp_enqueue_script('ahc_main_js');

    wp_localize_script('ahc_main_js', 'ahc_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'plugin_url' => plugin_dir_url(__FILE__)  // Add this line
    ));
    wp_enqueue_script('sweetalert', plugins_url('js/sweetalert.min.js', AHCFREE_PLUGIN_MAIN_FILE));
    wp_enqueue_style('sweetalert', plugins_url('css/sweetalerts.css', AHCFREE_PLUGIN_MAIN_FILE));
}



function ahcfree_settings_scripts()
{


    wp_register_style('ahc_bootstrap_css', plugins_url('lib/bootstrap/css/bootstrap.min.css', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_style('ahc_bootstrap_css');

    wp_enqueue_script('jquery');

    wp_register_script('ahc_bootstrap_js', plugins_url('lib/bootstrap/js/bootstrap.min.js', AHCFREE_PLUGIN_MAIN_FILE), '', '1.21');
    wp_enqueue_script('ahc_bootstrap_js');

    wp_register_script('slimselect_js', plugins_url('js/slimselect.min.js', AHCFREE_PLUGIN_MAIN_FILE), null, null, true);
    wp_enqueue_script('slimselect_js');


    wp_register_style('slimselect', plugins_url('css/slimselect.min.css', AHCFREE_PLUGIN_MAIN_FILE));
    wp_enqueue_style('slimselect');
}



//--------------------------------------------
//---------------------------------------------Add button to the admin bar
function ahcfree_vtrts_add_items($admin_bar)
{
    global $pluginsurl;

    $wccpadminurl = get_admin_url();
    //The properties of the new item. Read More about the missing 'parent' parameter below
    $args = array(
        'id' => 'visitorstraffic',
        'title' => __('<img src="' . plugins_url('images/vtrtspro.png', AHCFREE_PLUGIN_MAIN_FILE) . '" style="vertical-align:middle;margin-right:5px;" alt="visitor traffic" title="visitor traffic" />'),
        'href' => $wccpadminurl . 'admin.php?page=ahc_hits_counter_menu_free',
        'meta' => array('title' => __('Visitor Traffic Real Time Statistics'),)
    );

    //This is where the magic works.
    $admin_bar->add_menu($args);
}

//---------------------------------------- Add plugin settings link to Plugins page
function ahcfree_vtrtsp_plugin_add_settings_link($links)
{
    $settings_link = '<a href="admin.php?page=ahc_hits_counter_menu_free">' . __('visitor traffic') . '</a>';
    array_push($links, $settings_link);
    return $links;
}


function ahcfree_get_traffic_sources_for_display($from_date = '', $to_date = '')
{
    global $wpdb;

    // Build date condition
    $date_condition_hits = '';
    $date_condition_keywords = '';

    if (!empty($from_date) && !empty($to_date)) {
        $date_condition_hits = $wpdb->prepare(" AND hit_date BETWEEN %s AND %s", $from_date, $to_date);
        $date_condition_keywords = $wpdb->prepare(" AND kwd_date BETWEEN %s AND %s", $from_date, $to_date);
    } else {
        // Default to last 30 days
        $date_condition_hits = " AND hit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $date_condition_keywords = " AND kwd_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    }

    $site_id = get_current_blog_id();

    // 8.18: every visit (visitor + day) is counted exactly ONCE, under the
    // source of its FIRST page view - like Google Analytics' session source.
    //
    // Before 8.18 the sources overlapped and missed most search traffic:
    //  - "Organic Search" came only from ahc_keywords, but Google (and most
    //    engines) no longer send the search words, so Google visits were not
    //    counted as search at all and showed up as a "Referral: google.com";
    //  - a visit could be counted as Direct AND Referral AND Social;
    //  - the Direct query was not limited to the current site (multisite).
    $landing_hits = $wpdb->get_results($wpdb->prepare(
        "SELECT h.hit_referer_site, h.srh_id, se.srh_name
           FROM ahc_hits h
           JOIN (
                SELECT MIN(hit_id) AS first_hit_id
                  FROM ahc_hits
                 WHERE site_id = %d {$date_condition_hits}
                 GROUP BY hit_ip_address, hit_date
           ) firsts ON firsts.first_hit_id = h.hit_id
           LEFT JOIN ahc_search_engines se ON se.srh_id = h.srh_id",
        $site_id
    ));

    $own_host = strtolower(preg_replace('/^www\./i', '', (string) parse_url(get_site_url(), PHP_URL_HOST)));
    $social_hosts = array(
        'facebook.com', 'fb.com', 'fb.me', 'messenger.com', 'instagram.com', 'threads.net', 'twitter.com', 'x.com', 't.co',
        'linkedin.com', 'lnkd.in', 'youtube.com', 'youtu.be', 'tiktok.com', 'pinterest.com', 'pin.it', 'reddit.com',
        'whatsapp.com', 'wa.me', 'telegram.org', 't.me', 'snapchat.com', 'vk.com', 'tumblr.com', 'quora.com',
    );

    $buckets = array();
    foreach ((array) $landing_hits as $hit) {
        $host = strtolower(preg_replace('/^www\./i', '', (string) $hit->hit_referer_site));

        if ((int) $hit->srh_id > 0) {
            $type = 'Organic Search';
            $name = $hit->srh_name ? $hit->srh_name : 'Search engine';
        } elseif ($host === '' || $host === $own_host) {
            $type = 'Direct';
            $name = 'Direct Traffic';
        } else {
            $type = 'Referral';
            foreach ($social_hosts as $social) {
                if ($host === $social || substr($host, -strlen('.' . $social)) === '.' . $social) {
                    $type = 'Social Media';
                    break;
                }
            }
            $name = $host;
        }

        $key = $type . '|' . $name;
        if (!isset($buckets[$key])) {
            $buckets[$key] = array('name' => $name, 'sessions' => 0, 'type' => $type);
        }
        $buckets[$key]['sessions']++;
    }

    $icons = array('Organic Search' => '🔍', 'Direct' => '🔗', 'Referral' => '🌐', 'Social Media' => '📱');
    $traffic_sources = array();
    $referrals_kept = 0;
    uasort($buckets, function ($a, $b) {
        return $b['sessions'] - $a['sessions'];
    });
    foreach ($buckets as $bucket) {
        // Same as before: only the top 10 referring websites are listed.
        if ($bucket['type'] === 'Referral' && ++$referrals_kept > 10) {
            continue;
        }
        $bucket['icon'] = $icons[$bucket['type']];
        $traffic_sources[] = $bucket;
    }

    // Sort by sessions and add rank and percentage
    usort($traffic_sources, function ($a, $b) {
        return $b['sessions'] - $a['sessions'];
    });

    $total_sessions = array_sum(array_column($traffic_sources, 'sessions'));

    foreach ($traffic_sources as $index => &$source) {
        $source['rank'] = $index + 1;
        $source['percent'] = $total_sessions > 0 ? round(($source['sessions'] / $total_sessions) * 100, 1) : 0;
    }

    return $traffic_sources;
}


function ahcfree_get_hits_by_custom_duration_callback()
{
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        die('you don\'t have permission to access this resource');
    }

    $hits_duration = ahc_free_sanitize_text_or_array_field($_POST['hits_duration']);
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $custom_timezone = new DateTimeZone(ahcfree_get_timezone_string());

    $myend_date = new DateTime();
    $myend_date->setTimezone($custom_timezone);

    $end_date = $myend_date->format('Y-m-d');
    $full_end_date = $myend_date->format('Y-m-d 23:59:59');

    $mystart_date = new DateTime();
    $mystart_date->setTimezone($custom_timezone);
    $stat = '';
    switch ($hits_duration) {

        case '7':
            $mystart_date->modify('-6 days');
            $start_date = $mystart_date->format('Y-m-d');
            $full_start_date = $mystart_date->format('Y-m-d 00:00:00');
            $interval = '1 day';

            break;

        case 'current_month':
            //$mystart_date->modify('0:00 first day of curent month');
            $start_date = $mystart_date->format('Y-m-01');
            $end_date = $mystart_date->format('Y-m-t');
            $full_start_date = $mystart_date->format('Y-m-01');
            $full_end_date = $mystart_date->format('Y-m-t');
            $interval = '1 day';
            $stat = 'current_month';
            break;

        case 'last_month':
            $mystart_date->modify('0:00 first day of previous month');
            $start_date = $mystart_date->format('Y-m-d');
            $end_date = $mystart_date->format('Y-m-t');
            $full_start_date = $mystart_date->format('Y-m-d');
            $full_end_date = $mystart_date->format('Y-m-t');
            $interval = '1 day';
            $stat = 'last_month';
            break;

        case '30':
            /*$mystart_date->modify('first day of previous month');
            $start_date = $mystart_date->format('Y-m-d');
            $full_start_date = $mystart_date->format('Y-m-d H:i:s');
            
            $myend_date->modify('last day of previous month');
            $end_date = $myend_date->format('Y-m-d');
            $full_end_date = $myend_date->format('Y-m-d H:i:s');*/

            // 30 days including today (was 31).
            $mystart_date->modify('-29 days');
            $start_date = $mystart_date->format('Y-m-d');
            $full_start_date = $mystart_date->format('Y-m-d 00:00:00');

            $interval = '1 day';
            break;



        case '0':
            $start_date = $end_date = $full_start_date = $full_end_date = '';
            $interval = '1 month';
            $stat = 'all';
            break;

        case 'range':
            $full_start_date = $start_date = ahc_free_sanitize_text_or_array_field($_POST['hits_duration_from']);
            $full_end_date = ahc_free_sanitize_text_or_array_field($_POST['hits_duration_to']);
            $interval = '1 day';
            break;

        default:
            $mystart_date->modify(' - ' . (AHCFREE_VISITORS_VISITS_LIMIT - 1) . ' days');
            $start_date = $mystart_date->format('Y-m-d');
            $full_start_date = $mystart_date->format('Y-m-d 00:00:00');
            $interval = '1 day';
            break;
    }

    $visits_visitors_data = ahcfree_get_visits_by_custom_duration_callback($full_start_date, $full_end_date, $stat);
    //print_r($visits_visitors_data);

    $response = array(
        'mystart_date' => $start_date,
        'myend_date' => $end_date,
        'full_start_date' => $full_start_date,
        'full_end_date' => $full_end_date,
        'interval' => $interval,
        'visitors_data' => json_encode($visits_visitors_data['visitors']),
        'visits_data' => json_encode($visits_visitors_data['visits'])
    );

    echo json_encode($response);
    die;
}


/**
 * UTC bounds (as stored in vst_date) of whole local days [$from_ymd 00:00:00,
 * $to_ymd 23:59:59] in the plugin time zone. Filtering on these lets MySQL use
 * the index on vst_date; wrapping the column in DATE(CONVERT_TZ(...)) forced a
 * scan of the whole table on every report.
 *
 * Uses the same fixed offset as the CONVERT_TZ() grouping, so the bounds and
 * the per-day buckets always agree.
 *
 * @param string $from_ymd
 * @param string $to_ymd
 * @return array array(utc_from, utc_to) as 'Y-m-d H:i:s'
 */
function ahcfree_utc_bounds($from_ymd, $to_ymd)
{
    try {
        $tz = new DateTimeZone(ahcfree_get_current_timezone_offset());
    } catch (Exception $e) {
        $tz = new DateTimeZone('UTC');
    }
    $utc = new DateTimeZone('UTC');
    $a = new DateTime(substr((string) $from_ymd, 0, 10) . ' 00:00:00', $tz);
    $b = new DateTime(substr((string) $to_ymd, 0, 10) . ' 23:59:59', $tz);
    $a->setTimezone($utc);
    $b->setTimezone($utc);
    return array($a->format('Y-m-d H:i:s'), $b->format('Y-m-d H:i:s'));
}

/**
 * Visitors / page views per day (or per month for "all time") for the
 * Traffic Report. Same return format as before:
 * array('visits' => [[date, n], ...], 'visitors' => [[date, n], ...]).
 *
 * 8.18: index-friendly range filter (was a full table scan per click),
 * "all time" now returns every month (it returned a single month when the
 * history spanned whole years), and the series is filled in one pass.
 *
 * @param string $start_date 'Y-m-d[ H:i:s]' (local)
 * @param string $end_date   'Y-m-d[ H:i:s]' (local)
 * @param string $stat       '' | 'current_month' | 'last_month' | 'all'
 * @return array
 */
function ahcfree_get_visits_by_custom_duration_callback($start_date, $end_date, $stat)
{
    global $wpdb;
    $offset = ahcfree_get_current_timezone_offset();
    $site_id = get_current_blog_id();
    $local = "CONVERT_TZ(vst_date, '" . AHCFREE_SERVER_CURRENT_TIMEZONE . "', '" . esc_sql($offset) . "')";

    if ($stat === 'all') {
        // Monthly buckets over the whole history. Past months never change,
        // so they are cached (12 h); only the current month is read live.
        // (One full pass over a 1M-row table took ~1.1 s on every click.)
        $month_start = ahcfree_localtime('Y-m-01');
        $cache_key = 'ahcfree_tr_months_' . $site_id . '_' . md5($offset . '|' . $month_start);
        $past = get_transient($cache_key);
        if (!is_array($past)) {
            list($utc_month_start) = ahcfree_utc_bounds($month_start, $month_start);
            $past = $wpdb->get_results($wpdb->prepare(
                "SELECT DATE_FORMAT($local, '%%Y-%%m-01') AS d, SUM(vst_visitors) AS visitors, SUM(vst_visits) AS visits
                   FROM `ahc_visitors` WHERE site_id = %d AND vst_date < %s GROUP BY d ORDER BY d ASC",
                $site_id,
                $utc_month_start
            ), ARRAY_A);
            set_transient($cache_key, (array) $past, 12 * HOUR_IN_SECONDS);
        }
        list($utc_from, $utc_to) = ahcfree_utc_bounds($month_start, ahcfree_localtime('Y-m-t'));
        $current = $wpdb->get_row($wpdb->prepare(
            "SELECT SUM(vst_visitors) AS visitors, SUM(vst_visits) AS visits
               FROM `ahc_visitors` WHERE site_id = %d AND vst_date BETWEEN %s AND %s",
            $site_id,
            $utc_from,
            $utc_to
        ), ARRAY_A);
        $rows = array();
        foreach ($past as $p) {
            $rows[] = (object) $p;
        }
        if ($current && ($current['visitors'] || $current['visits'])) {
            $rows[] = (object) array('d' => $month_start, 'visitors' => (int) $current['visitors'], 'visits' => (int) $current['visits']);
        }
        $keys = array();
        if ($rows) {
            $cur = new DateTime($rows[0]->d);
            $last = new DateTime($rows[count($rows) - 1]->d);
            if (count($rows) === 1) {
                $cur->modify('first day of previous month'); // a line needs two points
            }
            while ($cur <= $last) {
                $keys[] = $cur->format('Y-m-d');
                $cur->modify('first day of next month');
            }
        }
    } else {
        $from = substr((string) $start_date, 0, 10);
        $to = substr((string) $end_date, 0, 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) {
            return array('visits' => array(), 'visitors' => array());
        }
        list($utc_from, $utc_to) = ahcfree_utc_bounds($from, $to);
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE($local) AS d, SUM(vst_visitors) AS visitors, SUM(vst_visits) AS visits
               FROM `ahc_visitors`
              WHERE site_id = %d AND vst_date BETWEEN %s AND %s
              GROUP BY d",
            $site_id,
            $utc_from,
            $utc_to
        ));
        $keys = array();
        $cur = new DateTime($from);
        $end = new DateTime($to);
        while ($cur <= $end) {
            $keys[] = $cur->format('Y-m-d');
            $cur->modify('+1 day');
        }
    }

    $by_day = array();
    foreach ((array) $rows as $r) {
        $by_day[$r->d] = $r;
    }
    $visits_arr = array('visits' => array(), 'visitors' => array());
    foreach ($keys as $k) {
        $visits_arr['visits'][] = array($k, isset($by_day[$k]) ? (int) $by_day[$k]->visits : 0);
        $visits_arr['visitors'][] = array($k, isset($by_day[$k]) ? (int) $by_day[$k]->visitors : 0);
    }
    return $visits_arr;
}

/*function ahcfree_get_visitors_by_custom_duration_callback( $start_date,$end_date ){
    
    global $wpdb;
    $visitors_arr = array();
    $custom_timezone_offset = ahcfree_get_current_timezone_offset();
    $custom_timezone = new DateTimeZone(ahcfree_get_timezone_string());
    
    $results = false;
    
    $mystart_date = new DateTime($start_date);
    $myend_date = new DateTime($end_date);
    
    $total_days = date_diff( $mystart_date, $myend_date );
    $total_days = $total_days->format("%a");
    
    
    if($start_date == 'all'){
        
        $cond = "DATE(CONVERT_TZ(vst_date, " . AHCFREE_SERVER_CURRENT_TIMEZONE . ", '" . $custom_timezone_offset . "')) <= DATE('". $end_date ."')";
    
    }
    else{
        
        $cond = "DATE(CONVERT_TZ(vst_date, " . AHCFREE_SERVER_CURRENT_TIMEZONE . ", '" . $custom_timezone_offset . "')) <= DATE('". $end_date ."') AND DATE(CONVERT_TZ(vst_date, " . AHCFREE_SERVER_CURRENT_TIMEZONE . ", '" . $custom_timezone_offset . "')) >= DATE('". $start_date ."')";
    
    }
    
    
    $sql = "SELECT DATE(CONVERT_TZ(vst_date," . AHCFREE_SERVER_CURRENT_TIMEZONE . ",'" . $custom_timezone_offset . "')) as vst_date, vst_visitors 
            FROM ahc_visitors 
            WHERE ". $cond;
    
    $results = $wpdb->get_results($sql, OBJECT);

    if ($results !== false) {
        $mystart_date->modify( '-1 Day' );
        for ($i = count($results); $i < $total_days; $i++) {
            $visitors_arr[] = array($mystart_date->format('Y-m-d') , 0 );
            $mystart_date->modify( '+1 Day' );
        }
        foreach ($results as $r) {

            $hitDate = new DateTime($r->vst_date);
            $visitors_arr[] = array($hitDate->format('Y-m-d'), $r->vst_visitors);
        }
    }
    return $visitors_arr;
    
}*/

function ahcfree_getFormattedDate($date, $format = "")
{
    if ($date != '') {
        if ($format == "yymmdd")
            return  DateTime::createFromFormat('m-d-Y', $date)->format('Y-m-d');
        else
            return  DateTime::createFromFormat('m-d-Y', $date)->format('m/d/Y');
    }
}
add_action("wp_ajax_traffic_by_title", "ahcfree_traffic_by_title_callback");
function ahcfree_traffic_by_title_callback()
{
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        die('you don\'t have permission to access this resource');
    }

    if (isset($_REQUEST['page']) && $_REQUEST['page'] == "all") {

        $search_value = ahc_free_sanitize_text_or_array_field($_REQUEST['search']['value']);

        $search_page = ahc_free_sanitize_text_or_array_field($search_value);

        $res = ahcfree_get_traffic_by_title(1, false, "", "", $search_page);
        echo json_encode($res);
        exit;
    } else {
        $search_page = ahc_free_sanitize_text_or_array_field($_REQUEST['search']['value']);
        $search_start = ahc_free_sanitize_text_or_array_field($_REQUEST['start']);
        $search_length = ahc_free_sanitize_text_or_array_field($_REQUEST['length']);

        $cnt = ahcfree_get_traffic_by_title("", true, "", "", $search_page);

        $tTitles = ahcfree_get_traffic_by_title("", false, $search_start, $search_length, $search_page);

        $arr["draw"] = 0;
        $arr["recordsTotal"] = $cnt;
        $arr["recordsFiltered"] = $cnt;
        $arr['data'] = $tTitles;
        echo json_encode($arr);
        exit;
    }
}
//add_action("wp_ajax_traffic_by_countries","ahcfree_traffic_by_countries_callback");
function ahcfree_traffic_by_countries_callback()
{
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        die('you don\'t have permission to access this resource');
    }


    if (isset($_REQUEST['page']) && $_REQUEST['page'] == "all") {
        $res = ahcfree_get_top_countries(0, "", "", 1, false);
        echo json_encode($res);
        exit;
    } else {

        $search_start = ahc_free_sanitize_text_or_array_field($_REQUEST['start']);
        $search_length = ahc_free_sanitize_text_or_array_field($_REQUEST['length']);


        $tTitles = ahcfree_get_top_countries(0, $search_start, $search_length, "", false);
        $cnt = ahcfree_get_top_countries(0, "", "", "", true);

        $arr["draw"] = 0;
        $arr["recordsTotal"] = $cnt;
        $arr["recordsFiltered"] = $cnt;
        $arr['data'] = $tTitles['data'];
        echo json_encode($arr);
        exit;
    }
}
// Fixed callback function - handles both GET and POST parameters properly
// Enhanced callback function with original data processing
add_action("wp_ajax_recent_visitor_by_ip", "ahcfree_recent_visitor_by_ip_callback_optimized");
function ahcfree_recent_visitor_by_ip_callback_optimized()
{
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        die('you don\'t have permission to access this resource');
    }

    $all = (isset($_REQUEST['page']) && $_REQUEST['page'] == 'all') ? 1 : 0;

    // Enhanced: Handle both GET (DataTables) and POST (form) parameters
    $search_from_date = '';
    $search_to_date = '';
    $search_ip = '';

    // Check GET parameters first (DataTables AJAX)
    if (isset($_GET['from_date']) && !empty($_GET['from_date'])) {
        $search_from_date = sanitize_text_field($_GET['from_date']);
    }
    if (isset($_GET['to_date']) && !empty($_GET['to_date'])) {
        $search_to_date = sanitize_text_field($_GET['to_date']);
    }
    if (isset($_GET['ip']) && !empty($_GET['ip'])) {
        $search_ip = sanitize_text_field($_GET['ip']);
    }

    // Fallback to REQUEST parameters
    if (empty($search_from_date) && isset($_REQUEST['from_date'])) {
        $search_from_date = sanitize_text_field($_REQUEST['from_date']);
    }
    if (empty($search_to_date) && isset($_REQUEST['to_date'])) {
        $search_to_date = sanitize_text_field($_REQUEST['to_date']);
    }
    if (empty($search_ip) && isset($_REQUEST['ip'])) {
        $search_ip = sanitize_text_field($_REQUEST['ip']);
    }

    // Also check POST data for form submissions (backward compatibility)
    if (isset($_POST['ip_addr']) && !empty($_POST['ip_addr'])) {
        $search_ip = sanitize_text_field($_POST['ip_addr']);
    }
    if (isset($_POST['r_from_dt']) && !empty($_POST['r_from_dt'])) {
        $search_from_date = sanitize_text_field($_POST['r_from_dt']);
    }
    if (isset($_POST['r_to_dt']) && !empty($_POST['r_to_dt'])) {
        $search_to_date = sanitize_text_field($_POST['r_to_dt']);
    }

    // Get pagination parameters
    $start = isset($_REQUEST['start']) ? intval($_REQUEST['start']) : 0;
    $length = isset($_REQUEST['length']) ? intval($_REQUEST['length']) : 10;

    // Get count and data
    $cnt = ahcfree_get_recent_visitors_with_date_range($all, true, "", "", $search_from_date, $search_to_date, $search_ip);
    $recentVisitors = ahcfree_get_recent_visitors_with_date_range($all, false, $start, $length, $search_from_date, $search_to_date, $search_ip);

    $arr = array();
    $arr["draw"] = isset($_REQUEST['draw']) ? intval($_REQUEST['draw']) : 0;
    $arr["recordsTotal"] = $cnt;
    $arr["recordsFiltered"] = $cnt;
    $arr['data'] = $recentVisitors ? $recentVisitors : array();

    // Set proper headers
    header('Content-Type: application/json');
    echo json_encode($arr);
    wp_die();
}

// Enhanced date range function with complete original data processing
function ahcfree_get_recent_visitors_with_date_range($all, $cnt = true, $start = '', $limit = '', $from_date = '', $to_date = '', $ip = '')
{
    global $wpdb;
    $cond = "";
    $date_cond = "";

    // Enhanced: Better date parsing to handle multiple formats
    if (!empty($from_date) && !empty($to_date)) {
        // Parse dates more robustly
        $fromdt = ahcfree_parse_date($from_date);
        $todt = ahcfree_parse_date($to_date);

        if ($fromdt && $todt) {
            $date_cond = " AND DATE(vtr_date) BETWEEN '$fromdt' AND '$todt'";
        }
    } elseif (!empty($from_date) && empty($to_date)) {
        $fromdt = ahcfree_parse_date($from_date);
        if ($fromdt) {
            $date_cond = " AND DATE(vtr_date) >= '$fromdt'";
        }
    } elseif (empty($from_date) && !empty($to_date)) {
        $todt = ahcfree_parse_date($to_date);
        if ($todt) {
            $date_cond = " AND DATE(vtr_date) <= '$todt'";
        }
    } else {
        // No dates provided - show last 30 days
        $end_date = date('Y-m-d');
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $date_cond = " AND DATE(vtr_date) BETWEEN '$start_date' AND '$end_date'";
    }

    // Handle IP filtering
    if (!empty($ip)) {
        $ip = sanitize_text_field($ip);
        $cond .= " AND vtr_ip_address LIKE '" . esc_sql($ip) . "%'";
    }

    $site_id = get_current_blog_id();

    if ($cnt == true) {
        $sql_query = "SELECT COUNT(DISTINCT vtr_ip_address, DATE(vtr_date)) as cnt 
                     FROM `ahc_recent_visitors` 
                     WHERE site_id = $site_id 
                     AND vtr_ip_address NOT LIKE 'UNKNOWN%' 
                     $cond $date_cond";

        $count = $wpdb->get_row($sql_query);
        return $count ? $count->cnt : 0;
    }

    $limitCond = "";
    if ($start !== '' && $limit !== '') {
        $limitCond = " LIMIT " . intval($start) . ", " . intval($limit);
    }

    if ($all == 1) {
        $limitCond = "";
    }

    $sql_query = "SELECT 
        v.vtr_id,
        v.vtr_ip_address,
        v.vtr_referer,
        DATE(v.vtr_date) as vtr_date,
        TIME(v.vtr_time) as vtr_time,
        v.ahc_city,
        v.ahc_region,
        c.ctr_name,
        c.ctr_internet_code,
        b.bsr_name,
        b.bsr_icon,
        COALESCE(hits_data.hit_count, 1) as day_hits2
    FROM (
        SELECT DISTINCT 
            vtr_ip_address, 
            DATE(vtr_date) as visit_date,
            MIN(vtr_id) as min_id
        FROM `ahc_recent_visitors` 
        WHERE site_id = $site_id 
        AND vtr_ip_address NOT LIKE 'UNKNOWN%' 
        $cond $date_cond
        GROUP BY vtr_ip_address, DATE(vtr_date)
        ORDER BY min_id DESC
        $limitCond
    ) unique_visits
    JOIN `ahc_recent_visitors` v ON v.vtr_ip_address = unique_visits.vtr_ip_address 
        AND DATE(v.vtr_date) = unique_visits.visit_date
        AND v.vtr_id = unique_visits.min_id
    LEFT JOIN `ahc_countries` c ON v.ctr_id = c.ctr_id
    LEFT JOIN `ahc_browsers` b ON v.bsr_id = b.bsr_id
    LEFT JOIN (
        SELECT 
            hit_ip_address,
            DATE(hit_date) as hit_date,
            COUNT(*) as hit_count
        FROM `ahc_hits` 
        WHERE site_id = $site_id
        AND hit_page_title != ''
        GROUP BY hit_ip_address, DATE(hit_date)
    ) hits_data ON hits_data.hit_ip_address = v.vtr_ip_address 
        AND hits_data.hit_date = DATE(v.vtr_date)
    ORDER BY v.vtr_id DESC";

    $results = $wpdb->get_results($sql_query);

    if ($results !== false) {
        $arr = array();
        $new = array();
        $c = 0;

        if (is_array($results)) {
            foreach ($results as $hit) {

                $visitDate = new DateTime($hit->vtr_date . ' ' . $hit->vtr_time);

                // Process referer
                $hit_referer = '';
                if ($hit->vtr_referer) {
                    $parsed_host = parse_url($hit->vtr_referer, PHP_URL_HOST);
                    $server_name = isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : '';
                    if ($parsed_host != $server_name) {
                        $hit_referer = rawurldecode($hit->vtr_referer);
                    }
                }

                $hitip = '';
                if (!empty($hit_referer)) {
                    $hitip = '<a href="' . esc_url($hit_referer) . '" target="_blank">' .
                        '<img src="' . esc_url(plugins_url('images/openW.jpg', AHCFREE_PLUGIN_MAIN_FILE)) . '" ' .
                        'title="Referring url" width="16" height="16"></a>';
                }

                // Process IP address
                $safe_ip = ahcfree_safe_stored_ip($hit->vtr_ip_address);
                $display_ip = $safe_ip;
                if (get_option('ahcfree_ahcfree_haships') == '1') {
                    $display_ip = ahcfree_haship($safe_ip);
                }

                $arr[$c]['hit_id'] = $hit->vtr_id;
                $ip_cell = '<span class="ahcfree-ip-cell" title="' . ahcfree_esc_attr_strict($display_ip) . '" style="display:inline-block;max-width:170px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:middle;">' . ahcfree_esc_html_strict($display_ip) . '</span>';
                $arr[$c]['hit_ip_address'] = $ip_cell . "&nbsp;" . $hitip;

                // Process country flag
                $img = "";
                if ($hit->ctr_internet_code != '') {
                    $imgurl = plugins_url('images/flags/' . strtolower($hit->ctr_internet_code) . '.png', AHCFREE_PLUGIN_MAIN_FILE);
                    $img = "<img src='" . esc_url($imgurl) . "' border='0' width='22' height='18' " .
                        "title='" . esc_attr($hit->ctr_name) . "' onerror='imgFlagError(this)' />&nbsp;";
                }

                $arr[$c]['hit_date'] = $hit->vtr_date;
                $arr[$c]['hit_time'] = $hit->vtr_time;
                $arr[$c]['ctr_internet_code'] = $hit->ctr_internet_code;
                $arr[$c]['bsr_name'] = ahcfree_esc_html_strict($hit->bsr_name);
                $arr[$c]['bsr_icon'] = ahcfree_esc_html_strict($hit->bsr_icon);

                // Process city and region
                $city = (strpos($hit->ahc_city, 'charset') !== false) ? '-' : $hit->ahc_city;
                $region = (strpos($hit->ahc_region, '}') !== false) ? '-' : $hit->ahc_region;

                $arr[$c]['ahc_region'] = ahcfree_esc_html_strict($region);
                $arr[$c]['ahc_city'] = ahcfree_esc_html_strict($city);

                // Build location string
                $location_parts = array();
                if ($hit->ctr_name) $location_parts[] = $hit->ctr_name;
                if ($city && $city != '-') $location_parts[] = $city;
                if ($region && $region != '-') $location_parts[] = $region;

                // Country in bold, city / region lighter (8.18 display).
                $place_parts = array_slice($location_parts, 1);
                $arr[$c]['ctr_name'] = '<span class="ahcfree-rv-loc" title="' . ahcfree_esc_attr_strict(implode(', ', $location_parts)) . '">'
                    . '<span class="ahcfree-rv-flag">' . $img . '</span>'
                    . '<span class="ahcfree-rv-country">' . ahcfree_esc_html_strict($hit->ctr_name ? $hit->ctr_name : 'Unknown') . '</span>'
                    . ($place_parts ? '<span class="ahcfree-rv-place">' . ahcfree_esc_html_strict(implode(', ', $place_parts)) . '</span>' : '')
                    . '</span>';
                $arr[$c]['time'] = $visitDate->format('d M Y @ h:i a');

                // 8.18: engaged time of this visit = sum of the engaged seconds
                // the browser reported for each page this visitor viewed that day
                // (see ahcfree_track_engagement). Visits recorded before 8.18 have
                // no measurement (NULL) and show "-" instead of a made-up value.
                $engaged = $wpdb->get_var($wpdb->prepare(
                    "SELECT SUM(hit_duration)
                       FROM ahc_hits
                      WHERE hit_ip_address = %s AND hit_date = %s AND site_id = %d",
                    $hit->vtr_ip_address,
                    $hit->vtr_date,
                    $site_id
                ));

                if ($engaged === null) {
                    $duration_str = '-';
                } else {
                    $engaged = (int) $engaged;
                    $duration_str = sprintf('%02d:%02d:%02d', floor($engaged / 3600), floor(($engaged % 3600) / 60), $engaged % 60);
                }

                $arr[$c]['duration'] = $duration_str;
                // Seconds for the readable duration tag (null = not measured).
                $arr[$c]['duration_seconds'] = ($engaged === null) ? null : (int) $engaged;

                // 8.18: page views of the day as a plain number. The row expands
                // inline (js/ahcfree_js_scripts.js); the page journey is a Pro feature.
                $arr[$c]['day_hits'] = max(1, intval($hit->day_hits2));

                if ($all == 1) {
                    $new[$c]['hit_ip_address'] = ahcfree_safe_stored_ip($hit->vtr_ip_address);
                    $new[$c]['ctr_name'] = implode(', ', $location_parts);
                    $new[$c]['time'] = $visitDate->format('d M Y @ h:i a');
                    $new[$c]['day_hits'] = ($hit->day_hits2 > 0) ? $hit->day_hits2 : '1';
                    $new[$c]['duration'] = $duration_str;
                }

                $c++;
            }
        }

        if ($all == 1) {
            return $new;
        }
        return $arr;
    } else {
        return false;
    }
}

// Enhanced helper function for robust date parsing
function ahcfree_parse_date($date_string)
{
    if (empty($date_string)) {
        return false;
    }

    // Try different date formats
    $formats = array(
        'Y-m-d',     // 2025-06-01
        'm-d-Y',     // 06-01-2025
        'd-m-Y',     // 01-06-2025
        'Y/m/d',     // 2025/06/01
        'm/d/Y',     // 06/01/2025
        'd/m/Y'      // 01/06/2025
    );

    foreach ($formats as $format) {
        $date = DateTime::createFromFormat($format, $date_string);
        if ($date !== false) {
            return $date->format('Y-m-d');
        }
    }

    // Fallback to strtotime
    $timestamp = strtotime($date_string);
    if ($timestamp !== false) {
        return date('Y-m-d', $timestamp);
    }

    return false;
}

// Simplified AJAX handler for visitor info (unchanged)
add_action("wp_ajax_ahcfree_get_visitor_info", "ahcfree_get_visitor_info_callback_optimized");
function ahcfree_get_visitor_info_callback_optimized()
{
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    $ip = sanitize_text_field($_POST['hitipaddress']);
    $hitdate = sanitize_text_field($_POST['hitdate']);

    // Since we already have basic browser info, just return it
    // This is mainly for consistency with the existing modal structure
    $response = array(
        'browser' => sanitize_text_field($_POST['browser']) ?: 'Unknown Browser',
        'os' => 'Unknown OS' // You can enhance this if you have OS data
    );

    wp_send_json($response);
}
add_action("wp_ajax_latest_search_words", "ahcfree_latest_search_words_callback");
function ahcfree_latest_search_words_callback()
{
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        die('you don\'t have permission to access this resource');
    }
    if (isset($_REQUEST['page']) && $_REQUEST['page'] == "all") {

        $fdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['fdt']) ? $_REQUEST['fdt'] : '');
        $tdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['tdt']) ? $_REQUEST['tdt'] : '');


        $res = ahcfree_get_latest_search_key_words_used(1, false, "", "", $fdt, $tdt);
        echo json_encode($res);
        exit;
    } else {

        $fdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['fdt']) ? $_REQUEST['fdt'] : '');
        $tdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['tdt']) ? $_REQUEST['tdt'] : '');
        $start = ahc_free_sanitize_text_or_array_field($_REQUEST['start']);
        $length = ahc_free_sanitize_text_or_array_field($_REQUEST['length']);


        $cnt = ahcfree_get_latest_search_key_words_used("", true, "", "", $fdt, $tdt);
        $recentVisitors = ahcfree_get_latest_search_key_words_used("", false, $start, $length, $fdt, $tdt);

        $arr["draw"] = 0;
        $arr["recordsTotal"] = $cnt;
        $arr["recordsFiltered"] = $cnt;
        $arr['data'] = $recentVisitors;
        echo json_encode($arr);
        exit;
    }
}
add_action("wp_ajax_today_traffic_index", "ahcfree_today_traffic_index_callback");
function ahcfree_today_traffic_index_callback()
{

    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        die('you don\'t have permission to access this resource');
    }

    if (isset($_REQUEST['page']) && $_REQUEST['page'] == "all") {
        $fdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['fdt']) ? $_REQUEST['fdt'] : '');
        $tdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['tdt']) ? $_REQUEST['tdt'] : '');


        $res = ahcfree_get_vsitors_by_country(1, false, "", "", $fdt, $tdt);
        echo json_encode($res);
        exit;
    } else {
        $fdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['fdt']) ? $_REQUEST['fdt'] : '');
        $tdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['tdt']) ? $_REQUEST['tdt'] : '');
        $start = ahc_free_sanitize_text_or_array_field($_REQUEST['start']);
        $length = ahc_free_sanitize_text_or_array_field($_REQUEST['length']);

        $cnt = ahcfree_get_vsitors_by_country("", true, "", "", $fdt, $tdt);
        $countries = ahcfree_get_vsitors_by_country("", false, $start, $length, $fdt, $tdt);

        $arr["draw"] = 0;
        $arr["recordsTotal"] = $cnt;
        $arr["recordsFiltered"] = $cnt;
        $arr['data'] = $countries;
        echo json_encode($arr);
        exit;
    }
}
add_action("wp_ajax_visits_time_graph", "ahcfree_visits_time_graph_callback");
function ahcfree_visits_time_graph_callback()
{

    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        die('you don\'t have permission to access this resource');
    }

    if (isset($_REQUEST['page']) && $_REQUEST['page'] == "all") {
        $fdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['fdt']) ? $_REQUEST['fdt'] : '');
        $tdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['tdt']) ? $_REQUEST['tdt'] : '');


        $times = ahcfree_get_time_visits(1, "", "", $fdt, $tdt);
        echo json_encode($times);
        exit;
    } else {

        $fdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['fdt']) ? $_REQUEST['fdt'] : '');
        $tdt = ahc_free_sanitize_text_or_array_field(isset($_REQUEST['tdt']) ? $_REQUEST['tdt'] : '');
        $start = ahc_free_sanitize_text_or_array_field($_REQUEST['start']);
        $length = ahc_free_sanitize_text_or_array_field($_REQUEST['length']);


        $times = ahcfree_get_time_visits("", $start, $length, $fdt, $tdt);
        //$res = ahcfree_get_time_visits("","","",$_REQUEST['fdt'],$_REQUEST['tdt']);
        $cnt = 24;
        $arr["draw"] = 0;
        $arr["recordsTotal"] = $cnt;
        $arr["recordsFiltered"] = $cnt;
        $arr['data'] = $times;
        echo json_encode($arr);
        exit;
    }
}

//------------------------------------------------------------------------
// --------------------------------------- Create front-end widget
// Creating the widget 
class ahcfree_vtrts_widget extends WP_Widget
{

    function __construct()
    {
        parent::__construct(
            // Base ID of your widget
            'ahcfree_vtrts_widget',
            // Widget name will appear in UI
            __('Visitor Traffic', 'wpb_widget_domain'),
            // Widget description
            array('description' => __('Display your site statistics', 'wpb_widget_domain'),)
        );
    }

    // Creating widget front-end
    // This is where the action happens
    public function widget($args, $instance)
    {
        $instance = is_array($instance) ? $instance : array();
        $title = apply_filters('widget_title', isset($instance['title']) ? $instance['title'] : '');

        // 8.18: the theme's widget wrapper and title markup are used (they were
        // ignored, so the widget did not match the other widgets of the theme).
        echo isset($args['before_widget']) ? $args['before_widget'] : '';
        if (!empty($title)) {
            echo (isset($args['before_title']) ? $args['before_title'] : '') . esc_html($title) . (isset($args['after_title']) ? $args['after_title'] : '');
        }

        $ahc_sum_stats = ahcfree_get_summary_statistics();

        $font = isset($instance['fontTypeCombo']) ? ahcfree_widget_font($instance['fontTypeCombo']) : '';
        $size = isset($instance['fontSizeCombo']) ? intval($instance['fontSizeCombo']) : 0;
        $style = 'list-style:none;' . ($font !== '' ? ' ' . $font . ';' : '') . ($size >= 8 && $size <= 22 ? ' font-size:' . $size . 'px;' : '');
        echo '<ul class="ahc_stats_widget" style="' . esc_attr($style) . '">';

        if (!empty($instance['display_visitorstoday'])) {
            echo ahcfree_stats_widget_item("Today's visitors", $ahc_sum_stats['today']['visitors']);
        }
        if (!empty($instance['display_pageviewtoday'])) {
            echo ahcfree_stats_widget_item("Today's page views", $ahc_sum_stats['today']['visits']);
        }
        if (!empty($instance['display_totalvisitors'])) {
            echo ahcfree_stats_widget_item('Total visitors', $ahc_sum_stats['total']['visitors']);
        }
        if (!empty($instance['display_totalpageview'])) {
            echo ahcfree_stats_widget_item('Total page views', $ahc_sum_stats['total']['visits']);
        }

        echo '</ul>';
        echo isset($args['after_widget']) ? $args['after_widget'] : '';
    }

    // Widget Backend 
    public function form($instance)
    {
        extract($instance);

        if (isset($instance['title'])) {
            $title = $instance['title'];
        } else {
            $title = __('Site Statistics', 'wpb_widget_domain');
        }
        // Widget admin form

        $fontTypeCombo = (isset($fontTypeCombo)) ? $fontTypeCombo : '';
        $display_valuescolor = (isset($display_valuescolor)) ? $display_valuescolor : '';
        $display_titlecolor = (isset($display_titlecolor)) ? $display_titlecolor : '';


    ?>


        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php _e('Widget Title:'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>" />
        </p>





        <p>
            <label for="<?php echo esc_attr($this->get_field_id('fontTypeCombo')); ?>"><?php _e('Font Type:'); ?></label>
            <select class="widefat" id="<?php echo esc_attr($this->get_field_id('fontTypeCombo')); ?>" name="<?php echo esc_attr($this->get_field_name('fontTypeCombo')); ?>">
                <optgroup class='verdana'>
                    <option <?php selected($fontTypeCombo, 'font-family:Verdana, Geneva, sans-serif'); ?> value="font-family:Verdana, Geneva, sans-serif">Verdana</option>
                </optgroup>

                <optgroup class='TimesNew'>
                    <option <?php selected($fontTypeCombo, "font-family:'Times New Roman', Times, serif"); ?> value="font-family:'Times New Roman', Times, serif">Times New Roman</option>
                </optgroup>

                <optgroup class='Arial'>
                    <option <?php selected($fontTypeCombo, "font-family:Arial, Helvetica, sans-serif"); ?> value="font-family:Arial, Helvetica, sans-serif">Arial</option>
                </optgroup>

                <optgroup class='Tahoma'>
                    <option <?php selected($fontTypeCombo, "font-family:Tahoma, Geneva, sans-serif"); ?> value="font-family:Tahoma, Geneva, sans-serif">Tahoma</option>
                </optgroup>

                <optgroup class='Courier'>
                    <option <?php selected($fontTypeCombo, "font-family:'Courier New', Courier, monospace"); ?> value="font-family:'Courier New', Courier, monospace">Courier</option>
                </optgroup>

                <optgroup class='TrebuchetMS'>
                    <option <?php selected($fontTypeCombo, "font-family:'Trebuchet MS', Arial, Helvetica, sans-serif"); ?> value="font-family:'Trebuchet MS', Arial, Helvetica, sans-serif">Trebuchet MS</option>
                </optgroup>


            </select>

        </p>
        <label for="<?php echo esc_attr($this->get_field_id('fontSizeCombo')); ?>"><?php _e('Font Size:'); ?></label>
        <select class="widefat" id="<?php echo esc_attr($this->get_field_id('fontSizeCombo')); ?>" name="<?php echo esc_attr($this->get_field_name('fontSizeCombo')); ?>">
            <?php
            for ($fs = 8; $fs <= 22; $fs++) {
                $fontSizeCombo = (isset($fontSizeCombo)) ? $fontSizeCombo : '12';
            ?>
                <option value="<?php echo intval($fs) ?>" <?php selected($fontSizeCombo, $fs); ?>><?php echo intval($fs); ?>px</option>
            <?php } ?>
        </select>
        <p>

        </p>

        <p><em>Display:</em></p>
        <?php

        $display_visitorstoday = isset($display_visitorstoday) ? $display_visitorstoday : '0';
        $display_pageviewtoday = isset($display_pageviewtoday) ? $display_pageviewtoday : '0';
        $display_totalpageview = isset($display_totalpageview) ? $display_totalpageview : '0';
        $display_totalvisitors = isset($display_totalvisitors) ? $display_totalvisitors : '0';
        ?>


        <p>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('display_visitorstoday')); ?>" name="<?php echo esc_attr($this->get_field_name('display_visitorstoday')); ?>" type="checkbox" value="1" <?php checked($display_visitorstoday, '1'); ?> />&nbsp;<label for="<?php echo esc_attr($this->get_field_id('display_visitorstoday')); ?>">Today&#8217;s visitors</label>
        </p>
        <p>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('display_pageviewtoday')); ?>" name="<?php echo esc_attr($this->get_field_name('display_pageviewtoday')); ?>" type="checkbox" value="1" <?php checked($display_pageviewtoday, '1'); ?> />&nbsp;<label for="<?php echo esc_attr($this->get_field_id('display_pageviewtoday')); ?>">Today&#8217;s page views</label>
        </p>
        <p>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('display_totalpageview')); ?>" name="<?php echo esc_attr($this->get_field_name('display_totalpageview')); ?>" type="checkbox" value="1" <?php checked($display_totalpageview, '1'); ?> />&nbsp;<label for="<?php echo esc_attr($this->get_field_id('display_totalpageview')); ?>">Total page views</label>
        </p>
        <p>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('display_totalvisitors')); ?>" name="<?php echo esc_attr($this->get_field_name('display_totalvisitors')); ?>" type="checkbox" value="1" <?php checked($display_totalvisitors, '1'); ?> />&nbsp;<label for="<?php echo esc_attr($this->get_field_id('display_totalvisitors')); ?>">Total visitors</label>
        </p>

<?php
    }

    // Updating widget replacing old instances with new
    public function update($new_instance, $old_instance)
    {
        // 8.18: values are sanitized before they are saved.
        $out = array(
            'title'         => isset($new_instance['title']) ? sanitize_text_field($new_instance['title']) : '',
            'fontTypeCombo' => isset($new_instance['fontTypeCombo']) ? ahcfree_widget_font($new_instance['fontTypeCombo']) : '',
            'fontSizeCombo' => isset($new_instance['fontSizeCombo']) ? max(8, min(22, intval($new_instance['fontSizeCombo']))) : 12,
        );
        foreach (array('display_visitorstoday', 'display_pageviewtoday', 'display_totalvisitors', 'display_totalpageview') as $k) {
            $out[$k] = !empty($new_instance[$k]) ? '1' : '0';
        }
        return $out;
    }
}

/**
 * Font choices of the "Visitor Traffic" widget (only these values are allowed).
 *
 * @param string $value
 * @return string The CSS declaration, or '' when the value is not one of the choices.
 */
function ahcfree_widget_font($value)
{
    $allowed = array(
        'font-family:Verdana, Geneva, sans-serif',
        "font-family:'Times New Roman', Times, serif",
        'font-family:Arial, Helvetica, sans-serif',
        'font-family:Tahoma, Geneva, sans-serif',
        "font-family:'Courier New', Courier, monospace",
        "font-family:'Trebuchet MS', Arial, Helvetica, sans-serif",
    );
    $value = wp_unslash((string) $value);
    return in_array($value, $allowed, true) ? $value : '';
}

// Class ahcfree_vtrts_widget ends here
// Register and load the widget
function ahcfree_wpb_load_widget()
{
    register_widget('ahcfree_vtrts_widget');
}

add_action('widgets_init', 'ahcfree_wpb_load_widget');

// 8.18: the front-end Heartbeat receiver (ahcfree_heartbeat_received) was
// removed. Engaged time is now reported by js/front.js to
// ahcfree_track_engagement(), which also keeps "online now" up to date.

?>