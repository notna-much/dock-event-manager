<?php
/**
 * Dock Event Manager - Admin Settings Page
 */

if (!defined('ABSPATH')) {
    exit;
}

class DEM_Settings_Page {

    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_filter('pre_update_option_dem_fireworks_events', [$this, 'sanitize_fireworks_events'], 10, 2);
    }

    public function sanitize_fireworks_events($value, $old_value) {
        if (!is_array($value)) {
            return [];
        }

        $clean = [];

        foreach ($value as $event) {
            if (empty($event['date']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($event['date']))) {
                continue;
            }

            if (empty($event['start_time']) || !preg_match('/^\d{2}:\d{2}$/', trim($event['start_time']))) {
                continue;
            }

            $clean[] = [
                'date'           => sanitize_text_field(trim($event['date'])),
                'start_time'     => sanitize_text_field(trim($event['start_time'])),
                'duration_hours' => max(1, (int) ($event['duration_hours'] ?? 4)),
                'repeat_yearly' => isset($event['repeat_yearly']) ? 1 : 0,
            ];
        }

        return $clean;
    }

    public function add_menu() {
        add_menu_page(
            'Dock Events',
            'Dock Events',
            'manage_options',
            'dock-events',
            [$this, 'render_page'],
            'dashicons-admin-site-alt3',
            56
        );
    }

    public function register_settings() {
        register_setting('dem_settings_group', 'dem_fog_duration');
        register_setting('dem_settings_group', 'dem_jellybean_duration');
        register_setting('dem_settings_group', 'dem_seagull_duration');
        register_setting('dem_settings_group', 'dem_crab_duration');
        register_setting('dem_settings_group', 'dem_companion_shell_colors');
        register_setting('dem_settings_group', 'dem_companion_purchase_thresholds');
        register_setting('dem_settings_group', 'dem_invasion_duration');

        register_setting('dem_settings_group', 'dem_fog_product');
        register_setting('dem_settings_group', 'dem_jellybean_product');
        register_setting('dem_settings_group', 'dem_seagull_product');
        register_setting('dem_settings_group', 'dem_companion_product');
        register_setting('dem_settings_group', 'dem_invasion_product');

        register_setting('dem_settings_group', 'dem_multiplier_factor');
        register_setting('dem_settings_group', 'dem_multiplier_active');
        register_setting('dem_settings_group', 'dem_multiplier_manual');
        register_setting('dem_settings_group', 'dem_multiplier_timestamp');
        register_setting('dem_settings_group', 'dem_multiplier_auto_interval');
        register_setting('dem_settings_group', 'dem_multiplier_auto_duration');

        register_setting('dem_settings_group', 'dem_multiplier_duration');
        register_setting('dem_settings_group', 'dem_vintage_duration');

        // Fireworks additions
        register_setting('dem_settings_group', 'dem_fireworks_events');
        register_setting('dem_settings_group', 'dem_fireworks_manual');
        register_setting('dem_settings_group', 'dem_fireworks_intensity');
    }

    private function product_dropdown($option_name) {
        if (!class_exists('WooCommerce')) {
            echo '<p style="color:red; font-weight:bold;">WooCommerce not active!</p>';
            return;
        }

        $selected = get_option($option_name, '');

        $products = wc_get_products([
            'limit'  => -1,
            'status' => 'publish',
        ]);

        echo '<select name="' . esc_attr($option_name) . '">';
        echo '<option value="">-- Select Product --</option>';
        foreach ($products as $product) {
            echo '<option value="' . esc_attr($product->get_id()) . '"' .
                 selected($selected, $product->get_id(), false) . '>' .
                 esc_html($product->get_name()) .
                 '</option>';
        }
        echo '</select>';
    }

    public function render_page() {

        $current_user = wp_get_current_user();
        $summoner     = $current_user->display_name ?: 'Admin Duck';

        // Handle manual activation / deactivation
        if (isset($_POST['dem_trigger_event']) && current_user_can('manage_options')) {
            error_log('POST on save: ' . print_r($_POST, true));

            $redirect = admin_url('admin.php?page=dock-events');
            $msg = '';

            if ($_POST['dem_trigger_event'] === 'activate_multiplier' &&
                wp_verify_nonce($_POST['_wpnonce'], 'dem_manual_multiplier')) {

                $factor = (float) get_option('dem_multiplier_factor', 1);
                if ($factor <= 1) {
                    $msg = 'multiplier-error';
                } else {
                    update_option('dem_multiplier_active', 1);
                    update_option('dem_multiplier_manual', 1);
                    update_option('dem_multiplier_timestamp', time());
                    $msg = 'multiplier-on';
                }
            }

            if ($_POST['dem_trigger_event'] === 'deactivate_multiplier' &&
                wp_verify_nonce($_POST['_wpnonce'], 'dem_manual_multiplier')) {

                update_option('dem_multiplier_active', 0);
                update_option('dem_multiplier_manual', 0);
                $msg = 'multiplier-off';
            }

            if ($_POST['dem_trigger_event'] === 'activate_fog' &&
                wp_verify_nonce($_POST['_wpnonce'], 'dem_manual_fog')) {

                $duration = (int) get_option('dem_fog_duration', 7200);
                $ends_at  = time() + $duration;

                update_option('dd_fog_active_until', $ends_at);
                update_option('dd_fog_triggered_by', $summoner);
                $msg = 'fog-on';
            }

            if ($_POST['dem_trigger_event'] === 'deactivate_fog' &&
                wp_verify_nonce($_POST['_wpnonce'], 'dem_manual_fog')) {

                delete_option('dd_fog_active_until');
                delete_option('dd_fog_triggered_by');
                $msg = 'fog-off';
            }

            if ($_POST['dem_trigger_event'] === 'activate_jelly' &&
                wp_verify_nonce($_POST['_wpnonce'], 'dem_manual_jelly')) {

                $duration = (int) get_option('dem_jellybean_duration', 60);
                set_transient('dem_jellybean_active', 'active', $duration);
                set_transient('dem_jellybean_summoner', $summoner, $duration);
                $msg = 'rain-on';
            }

            if ($_POST['dem_trigger_event'] === 'deactivate_jelly' &&
                wp_verify_nonce($_POST['_wpnonce'], 'dem_manual_jelly')) {

                delete_transient('dem_jellybean_active');
                delete_transient('dem_jellybean_summoner');
                $msg = 'rain-off';
            }

            if ($_POST['dem_trigger_event'] === 'activate_fireworks' &&
                wp_verify_nonce($_POST['_wpnonce'], 'dem_fireworks_manual')) {

                update_option('dem_fireworks_manual', 1);
                $msg = 'fireworks-on';
            }

            if ($_POST['dem_trigger_event'] === 'deactivate_fireworks' &&
                wp_verify_nonce($_POST['_wpnonce'], 'dem_fireworks_manual')) {

                update_option('dem_fireworks_manual', -1);
                $msg = 'fireworks-off';
            }
if ($_POST['dem_trigger_event'] === 'activate_invasion' &&
    wp_verify_nonce($_POST['_wpnonce'], 'dem_manual_invasion')) {

    $type = sanitize_text_field($_POST['invasion_type']);
    $duration = (int)get_option('dem_invasion_duration',600);

    $image = DEM_URL . "events/images/invasions/" .
             strtolower(str_replace(' ','',$type)) . ".png";

    update_option('dem_invasion_active',[
        'type'=>$type,
        'image'=>$image,
        'by'=>$summoner,
        'expires'=>time()+$duration
    ]);

    $msg = 'invasion-on';
}

if ($_POST['dem_trigger_event'] === 'deactivate_invasion' &&
    wp_verify_nonce($_POST['_wpnonce'], 'dem_manual_invasion')) {

    delete_option('dem_invasion_active');
    $msg = 'invasion-off';
}

if ($_POST['dem_trigger_event'] === 'activate_vintage' &&
    wp_verify_nonce($_POST['_wpnonce'], 'dem_manual_vintage')) {

    $duration = intval(get_option('dem_vintage_duration', 300));
    update_option('dem_vintage_active', time() + $duration);
    update_option('dem_vintage_by', $summoner);

    $msg = 'vintage-on';
}

if ($_POST['dem_trigger_event'] === 'deactivate_vintage' &&
    wp_verify_nonce($_POST['_wpnonce'], 'dem_manual_vintage')) {

    delete_option('dem_vintage_active');
    delete_option('dem_vintage_by');

    $msg = 'vintage-off';
}
            wp_safe_redirect(add_query_arg('msg', $msg, $redirect));
            exit;
        }

        // Detect settings save success
        $settings_updated = isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true';

        // Status
        $fog_ends     = get_option('dd_fog_active_until');
        $fog_active   = $fog_ends && time() < $fog_ends;

        $jelly_active = get_transient('dem_jellybean_active') !== false;

        $temp = $fog_active ? rand(32, 48) : rand(68, 78);

        $msg = isset($_GET['msg']) ? sanitize_text_field($_GET['msg']) : '';


if ($msg) {
    echo "<script>
        if (window.history.replaceState) {
            const url = new URL(window.location);
            url.searchParams.delete('msg');
            window.history.replaceState({}, document.title, url);
        }
    </script>";
}
        
        ?>
        <div class="wrap dem-dock-control" style="max-width:1100px; margin:40px auto;">

            <style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=VT323&display=swap');

.dem-dock-control {
    background: radial-gradient(circle at top, #1e3a5f 0%, #0b1c2d 60%);
    border: 8px solid #243b55;
    border-radius: 18px;
    box-shadow: inset 0 0 40px #000, 0 0 40px rgba(0,0,0,.6);
    padding: 40px;
    color: #e6f7ff;
    font-family: 'Inter', sans-serif;
    position: relative;
    overflow: hidden;
}

.dem-dock-control::before {
    content: "";
    position: absolute;
    width: 600px;
    height: 600px;
    border-radius: 50%;
    border: 2px solid rgba(0,255,180,.15);
    top: -250px;
    right: -200px;
    animation: radarSpin 18s linear infinite;
}

@keyframes radarSpin {
    from { transform: rotate(0deg); }
    to   { transform: rotate(360deg); }
}

.dem-title {
    font-size: 36px;
    text-align: center;
    color: #7df9ff;
    letter-spacing: 2px;
    text-shadow: 0 0 10px #00ffff;
    font-weight:600;
}

.dem-subtitle {
    text-align: center;
    font-size: 16px;
    opacity: .85;
}

.dem-led {
    background: #000;
    padding: 14px 20px;
    margin: 30px 0;
    border-radius: 6px;
    font-family: 'VT323', monospace;
    font-size: 22px;
    letter-spacing: 2px;
    color: #00ff88;
    box-shadow: inset 0 0 15px #00ff88;
    text-align: center;
    animation: ledFlicker 2s infinite alternate;
}

@keyframes ledFlicker {
    from { opacity: .9; }
    to   { opacity: 1; text-shadow: 0 0 10px #00ff88; }
}

.dem-section {
    background: linear-gradient(145deg, #1b2e45, #162739);
    border: 3px solid #2f4f6f;
    border-radius: 14px;
    padding: 25px;
    margin-bottom: 35px;
    box-shadow: inset 0 0 20px rgba(0,0,0,.6);
}

.dem-section h2 {
    color: #ffdf6b;
    font-size: 20px;
    margin-bottom: 20px;
    letter-spacing: 1px;
}

input[type="number"],
input[type="text"],
select {
    background: #111;
    border: 2px solid #00c3ff;
    border-radius: 8px;
    padding: 6px 10px;
    color: #e8faff;
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    box-shadow: inset 0 0 8px rgba(0,255,255,.25);
}

.button-primary {
    background: linear-gradient(180deg, #ffcc00, #ff9900) !important;
    border: none !important;
    border-radius: 12px !important;
    font-size: 18px !important;
    padding: 12px 30px !important;
    box-shadow: 0 5px 0 #b36b00, 0 0 15px #ffcc00;
    transition: all .2s ease;
}

.button-primary:hover {
    transform: translateY(2px);
    box-shadow: 0 3px 0 #b36b00, 0 0 25px #ffcc00;
}

.dem-lever-area {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 30px;
}

.dem-lever-panel {
    background: #101820;
    border: 4px solid #3a556d;
    border-radius: 16px;
    padding: 25px;
    text-align: center;
    box-shadow: inset 0 0 25px rgba(0,0,0,.8);
}

.dem-status {
    margin: 15px 0;
    padding: 10px;
    font-family: 'Inter', sans-serif;
    font-size: 16px;
    border-radius: 8px;
}

.dem-status.active {
    background: #002d1f;
    color: #00ff99;
    box-shadow: 0 0 15px #00ff99;
}

.dem-status.inactive {
    background: #2a0000;
    color: #ff4444;
    box-shadow: 0 0 10px #ff4444 inset;
}

.dem-lever-btn {
    display: inline-block;
    margin: 10px 5px;
    padding: 10px 18px;
    border-radius: 10px;
    font-weight: bold;
    border: none;
    cursor: pointer;
    transition: all .2s ease;
}

.dem-lever-btn.activate {
    background: linear-gradient(#00ff99, #00aa66);
    box-shadow: 0 4px 0 #006644;
}

.dem-lever-btn.shutdown {
    background: linear-gradient(#ff5555, #aa0000);
    box-shadow: 0 4px 0 #660000;
}

.dem-lever-btn:hover {
    transform: translateY(2px);
}

.dem-message {
    font-size: 16px;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 8px;
    text-align: center;
    box-shadow: 0 0 20px rgba(0,0,0,.6);
    color: #e0e0e0;
}

.dem-rain-on { background:#003322; color:#00ff99; }
.dem-rain-off { background:#330000; color:#ff6666; }
.dem-fog-on { background:#2b2b2b; color:#ffd700; }
.dem-fog-off { background:#001f33; color:#66ccff; }

.dem-saved-notice {
    background:#002244;
    color:#00ccff;
    text-align:center;
    padding:12px;
    margin-bottom:20px;
    border-radius:6px;
    box-shadow:0 0 12px #00ccff;
}

/* FIX WORDPRESS TABLE HEADER COLOR */
.dem-dock-control .form-table th {
    color: #f1f1f1 !important;
    font-weight: 600;
    padding-right: 20px;
}

/* table cell text */
.dem-dock-control .form-table td {
    color: #e6f7ff;
}

/* table header row (fireworks table) */
.dem-dock-control table thead th {
    color: #ffffff !important;
    background: rgba(0,0,0,0.25);
}
/* Fix WordPress dark H3 color inside Dock Control panel */
.dem-dock-control h3 {
    color: #e8faff !important;
    font-weight: 600;
    letter-spacing: 0.5px;
}

/* Optional: slightly brighter inside lever panels */
.dem-lever-panel h3 {
    color: #7df9ff !important;
}
/* PANEL GLOW WHEN EVENT IS ACTIVE */
.dem-lever-panel:has(.dem-status.active) {
    border-color: #00ff99;
    box-shadow:
        0 0 18px rgba(0,255,153,.45),
        inset 0 0 25px rgba(0,0,0,.8);
    transition: all .35s ease;
}

/* subtle pulse animation */
@keyframes dockPulse {
    0%   { box-shadow: 0 0 10px rgba(0,255,153,.35), inset 0 0 25px rgba(0,0,0,.8); }
    50%  { box-shadow: 0 0 22px rgba(0,255,153,.6), inset 0 0 25px rgba(0,0,0,.8); }
    100% { box-shadow: 0 0 10px rgba(0,255,153,.35), inset 0 0 25px rgba(0,0,0,.8); }
}

.dem-lever-panel:has(.dem-status.active) {
    animation: dockPulse 3s infinite;
}
/* DOCK RADAR */

.dem-radar {
    width: 180px;
    height: 180px;
    margin: 25px auto;
    border-radius: 50%;
    background: radial-gradient(circle, #001a12 0%, #000 70%);
    border: 4px solid #00ff99;
    position: relative;
    overflow: hidden;
    box-shadow: 0 0 20px rgba(0,255,153,.5), inset 0 0 20px #000;
}

/* radar sweep arm */
.radar-sweep {
    position: absolute;
    width: 50%;
    height: 2px;
    background: linear-gradient(to right, #00ff99, transparent);
    top: 50%;
    left: 50%;
    transform-origin: left center;
    animation: radarSweep 4s linear infinite;
}

@keyframes radarSweep {
    from { transform: rotate(0deg); }
    to   { transform: rotate(360deg); }
}

/* radar blips */
.radar-blip {
    position: absolute;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #00ff99;
    box-shadow: 0 0 10px #00ff99;
    animation: radarPing 2s infinite;
}

@keyframes radarPing {
    0% { transform: scale(.8); opacity:.6; }
    50% { transform: scale(1.4); opacity:1; }
    100% { transform: scale(.8); opacity:.6; }
}

/* positions for each system */
.radar-blip.fog { top:30%; left:60%; background:#cccccc; box-shadow:0 0 10px #ccc; }
.radar-blip.rain { top:65%; left:30%; background:#00ffff; box-shadow:0 0 10px #00ffff; }
.radar-blip.multi { top:20%; left:35%; background:#ffcc00; box-shadow:0 0 10px #ffcc00; }
.radar-blip.fire { top:60%; left:70%; background:#ff4444; box-shadow:0 0 10px #ff4444; }
.radar-blip.invasion { top:45%; left:50%; background:#ff00ff; box-shadow:0 0 10px #ff00ff; }
/* RADAR GRID LAYOUT */

.dem-radar-grid{
    display:flex;
    justify-content:center;
    gap:40px;
    margin:30px 0;
}

.dem-radar-panel{
    text-align:center;
}

.radar-title{
    font-size:14px;
    color:#7df9ff;
    margin-bottom:10px;
    letter-spacing:1px;
}

/* RADAR DISPLAY */

.dem-radar{
    width:170px;
    height:170px;
    border-radius:50%;
    background:#000;
    border:4px solid #00ff99;
    position:relative;
    overflow:hidden;
    box-shadow:
        0 0 20px rgba(0,255,153,.6),
        inset 0 0 20px #000;
}

/* radar grid rings + crosshair */

.radar-grid{
    position:absolute;
    width:100%;
    height:100%;
    background:
        radial-gradient(circle at center, transparent 35%, rgba(0,255,153,.15) 36%, transparent 37%),
        radial-gradient(circle at center, transparent 60%, rgba(0,255,153,.15) 61%, transparent 62%),
        linear-gradient(#00ff9920,#00ff9920),
        linear-gradient(90deg,#00ff9920,#00ff9920);
}

/* SWEEP ARM */

.radar-sweep{
    position:absolute;
    width:50%;
    height:2px;
    background:linear-gradient(to right,#00ff99,transparent);
    top:50%;
    left:50%;
    transform-origin:left center;
    animation:radarSweep 4s linear infinite;
}

@keyframes radarSweep{
    from{transform:rotate(0deg);}
    to{transform:rotate(360deg);}
}

/* BLIPS */

.radar-blip{
    position:absolute;
    width:10px;
    height:10px;
    border-radius:50%;
    animation:radarPing 2s infinite;
}

@keyframes radarPing{
    0%{transform:scale(.8);opacity:.6;}
    50%{transform:scale(1.5);opacity:1;}
    100%{transform:scale(.8);opacity:.6;}
}

/* WEATHER BLIPS */

.radar-blip.fog{
    top:30%;
    left:60%;
    background:#cccccc;
    box-shadow:0 0 10px #ccc;
}

.radar-blip.rain{
    top:65%;
    left:35%;
    background:#00ffff;
    box-shadow:0 0 10px #00ffff;
}

/* HARBOR BLIPS */

.radar-blip.multi{
    top:25%;
    left:40%;
    background:#ffcc00;
    box-shadow:0 0 10px #ffcc00;
}

.radar-blip.fire{
    top:60%;
    left:70%;
    background:#ff4444;
    box-shadow:0 0 10px #ff4444;
}

.radar-blip.invasion{
    top:45%;
    left:50%;
    background:#ff00ff;
    box-shadow:0 0 12px #ff00ff;
}
/* DOCK CONSOLE */

.dock-console{
    width:260px;
    text-align:center;
}

.console-title{
    color:#7df9ff;
    margin-bottom:10px;
    font-size:14px;
    letter-spacing:1px;
}

.console-screen{
    background:#000;
    border:3px solid #00ff99;
    border-radius:10px;
    height:170px;
    padding:12px;
    font-family:monospace;
    font-size:13px;
    color:#00ff99;
    text-align:left;
    overflow:hidden;
    box-shadow:
        0 0 20px rgba(0,255,153,.6),
        inset 0 0 20px #001;
}

.console-screen div{
    margin-bottom:4px;
    animation:consoleFlicker .1s alternate infinite;
}

@keyframes consoleFlicker{
    from{opacity:.95}
    to{opacity:1}
}
/* RADAR SHIPS */

.radar-ship{
    position:absolute;
    width:20px;
    height:20px;
    border-radius:50%;
    animation:shipApproach 7s linear infinite;
}

/* movement path */

@keyframes shipApproach{

    0%{
        top:80%;
        left:-12%;
        transform:scale(.8);
    }

    40%{
        top:60%;
        left:25%;
    }

    70%{
        top:45%;
        left:55%;
        transform:scale(1);
    }

    100%{
        top:50%;
        left:110%;
        transform:scale(1.1);
    }

}

/* default cog */

.radar-ship.cog{
    background:#ff00ff;
    box-shadow:0 0 12px #ff00ff;
}

.radar-ship.cog::after{
    content:"⚙";
    position:absolute;
    font-size:12px;
    top:-2px;
    left:4px;
}

/* rubber duck invasion */

.radar-ship.duck{
    background:#ffe066;
    box-shadow:0 0 12px #ffe066;
}

.radar-ship.duck::after{
    content:"🐥";
    position:absolute;
    font-size:15px;
    top:0px;
    left:0px;
}

/* hollywood invasion */

.radar-ship.hollywood{
    background:#ff4444;
    box-shadow:0 0 12px #ff4444;
}

.radar-ship.hollywood::after{
    content:"☸";
    position:absolute;
    font-size:15px;
    top:0px;
    left:0px;
}

/* big cheese invasion */

.radar-ship.cheese{
    background:#ffd700;
    box-shadow:0 0 12px #ffd700;
}

.radar-ship.cheese::after{
    content:"⛵";
    position:absolute;
    font-size:15px;
    top:0px;
    left:0px;
}
</style>

            <div class="dem-header">
                <h1 class="dem-title">DONALD'S DOCK MASTER CONTROLS</h1>
                <p class="dem-subtitle">⚓ Authorized Admins Only! ⚓</p>
                            </div>

<div class="dem-radar-grid">

    <!-- WEATHER RADAR -->
    <div class="dem-radar-panel">
        <div class="radar-title">🌦 WEATHER RADAR</div>

        <div class="dem-radar">
            <div class="radar-grid"></div>
            <div class="radar-sweep"></div>

            <?php if ($fog_active): ?>
                <div class="radar-blip fog"></div>
            <?php endif; ?>

            <?php if ($jelly_active): ?>
                <div class="radar-blip rain"></div>
            <?php endif; ?>
        </div>
    </div>


    <!-- DOCK EVENT CONSOLE -->
    <div class="dock-console">
        <div class="console-title">DOCK EVENT CONSOLE</div>
        <div class="console-screen" id="dockConsole"></div>

        <script>
        document.addEventListener("DOMContentLoaded", function(){

    /* get invasion type from PHP */

    let invasionType = "<?php
        $inv = get_option('dem_invasion_active');
        echo $inv ? strtolower($inv['type']) : '';
    ?>";

    const messages = [

        "SCANNING HARBOR...",
        "CHECKING WEATHER SYSTEMS...",

        <?php if($fog_active): ?>
        "THICK FOG DETECTED",
        <?php endif; ?>

        <?php if($jelly_active): ?>
        "JELLYBEAN RAIN DETECTED",
        <?php endif; ?>

        <?php if(get_option('dem_multiplier_active',0)): ?>
        "JELLYBEAN BOOST DETECTED",
        <?php endif; ?>

        <?php if(get_option('dem_fireworks_currently_active',0)): ?>
        "FIREWORKS LAUNCH WINDOW OPEN",
        <?php endif; ?>

        /* invasion alerts */

        invasionType === "rubber duck" ? "RUBBER DUCK FLEET DETECTED - DEFEND THE DOCKS" : null,
        invasionType === "hollywood" ? "HOLLYWOOD COGS APPROACHING - DEFEND THE DOCKS" : null,
        invasionType === "big cheese" ? "BIG CHEESE SHIP SPOTTED - DEFEND THE DOCKS" : null,
        invasionType && !["rubber duck","hollywood","big cheese"].includes(invasionType)
            ? "COG FLEET APPROACHING THE DOCK"
            : null,

        "ALL SYSTEMS MONITORED",
        "HARBOR PATROL ACTIVE"

    ].filter(Boolean);


    let i = 0;
    const consoleBox = document.getElementById("dockConsole");

    function printLine(){

        const line = document.createElement("div");
        line.textContent = "> " + messages[i];

        consoleBox.appendChild(line);
        consoleBox.scrollTop = consoleBox.scrollHeight;

        i++;
        if(i >= messages.length) i = 0;

    }

    setInterval(printLine, 2000);

});
        </script>
    </div>


    <!-- HARBOR RADAR -->
    <div class="dem-radar-panel">
        <div class="radar-title">🏗️ HARBOR RADAR</div>

        <div class="dem-radar">
            <div class="radar-grid"></div>
            <div class="radar-sweep"></div>

            <?php if (get_option('dem_multiplier_active',0)): ?>
                <div class="radar-blip multi"></div>
            <?php endif; ?>

            <?php if (get_option('dem_fireworks_currently_active',0)): ?>
                <div class="radar-blip fire"></div>
            <?php endif; ?>

            <?php
$invasion = get_option('dem_invasion_active');
if ($invasion):
$type = strtolower($invasion['type']);
?>

<div class="radar-blip invasion"></div>

<?php if ($type === 'rubber duck'): ?>
    <div class="radar-ship duck"></div>
<?php elseif ($type === 'hollywood'): ?>
    <div class="radar-ship hollywood"></div>
<?php elseif ($type === 'big cheese'): ?>
    <div class="radar-ship cheese"></div>
<?php else: ?>
    <div class="radar-ship cog"></div>
<?php endif; ?>

<?php endif; ?>
        </div>
    </div>

</div>
<?php if ($msg === 'rain-on'): ?>
                <div class="dem-message dem-rain-on">🍬 Rain has started! Jellybeans incoming — take cover! 🍬</div>
            <?php elseif ($msg === 'rain-off'): ?>
                <div class="dem-message dem-rain-off">🌤️ Rain has finally let up… for now. Stay alert!</div>
            <?php elseif ($msg === 'fog-on'): ?>
                <div class="dem-message dem-fog-on">⚠️⚠️ ALERT: THICK FOG DETECTED! Visibility dropping — sensors triggered! ⚠️⚠️</div>
            <?php elseif ($msg === 'fog-off'): ?>
                <div class="dem-message dem-fog-off">✅ Fog alert cleared. Systems returning to normal… for the moment.</div>
            <?php elseif ($msg === 'multiplier-on'): ?>
    <div class="dem-message dem-rain-on">
        🍬 <?php echo (int) get_option('dem_multiplier_factor', 1); ?>× Jellybean Multiplier Activated!
    </div>
<?php elseif ($msg === 'multiplier-off'): ?>
                <div class="dem-message dem-rain-off">Multiplier deactivated — normal Jellybean earnings resumed.</div>
            <?php elseif ($msg === 'multiplier-error'): ?>
                <div class="dem-message dem-fog-off">Please set a multiplier greater than 1× first!</div>
            <?php elseif ($msg === 'fireworks-on'): ?>
                <div class="dem-message dem-rain-on">🎆 Fireworks Show has Launched! 🎆</div>
            <?php elseif ($msg === 'fireworks-off'): ?>
                <div class="dem-message dem-rain-off">Fireworks ended. Sky clear.</div>
<?php elseif ($msg === 'invasion-on'): ?>
<div class="dem-message dem-fog-on">
🚨  🚨  🚨 INVASION DETECTED! DEFEND THE DOCK! 🚨  🚨  🚨
</div>

<?php elseif ($msg === 'invasion-off'): ?>
<div class="dem-message dem-fog-off">
Harbor secured. The invasion has ended.
</div>

<?php elseif ($msg === 'vintage-on'): ?>
<div class="dem-message dem-rain-on">
🎞 Vintage Mode Activated — Welcome to the old dock reels!
</div>

<?php elseif ($msg === 'vintage-off'): ?>
<div class="dem-message dem-rain-off">
📺 Returning to full color reality...
</div>
            <?php elseif ($settings_updated): ?>
                <div class="dem-saved-notice">⚡ Settings Saved! ⚡</div>
            <?php endif; ?>

            <div class="dem-led">
                STATUS: 
                <?php 
                if ($fog_active)   echo "FOG ACTIVE  •  ";
                if ($jelly_active) echo "JELLYBEAN RAIN ACTIVE  •  ";
                if (!$fog_active && !$jelly_active) echo "ALL CLEAR  •  ";
                ?>
                TEMP: <?php echo $temp; ?>°F
            </div>

  <!-- Manual triggers - separate from save settings form -->
    

  <div class="dem-lever-area">

                <div class="dem-lever-panel">
                    <h3>🌫 FOG MACHINE</h3>
                    <div class="dem-status <?php echo $fog_active ? 'active' : 'inactive'; ?>">
                        <?php echo $fog_active ? 'FOG ROLLING IN!' : 'Standby Mode'; ?>
                    </div>
                    <div class="dem-lever-row">
                        <form method="post" action="">
                            <?php wp_nonce_field('dem_manual_fog'); ?>
                            <input type="hidden" name="dem_trigger_event" value="activate_fog">
                            <button type="submit" class="dem-lever-btn activate">ACTIVATE FOG</button>
                        </form>
                        <form method="post" action="">
                            <?php wp_nonce_field('dem_manual_fog'); ?>
                            <input type="hidden" name="dem_trigger_event" value="deactivate_fog">
                            <button type="submit" class="dem-lever-btn shutdown">SHUT OFF FOG</button>
                        </form>
                    </div>
                </div>

                <div class="dem-lever-panel">
                    <h3>🍬 JELLYBEAN RAIN</h3>
                    <div class="dem-status <?php echo $jelly_active ? 'active' : 'inactive'; ?>">
                        <?php echo $jelly_active ? 'JELLYBEAN DOWNPOUR!' : 'Standyby Mode'; ?>
                    </div>
                    <div class="dem-lever-row">
                        <form method="post" action="">
                            <?php wp_nonce_field('dem_manual_jelly'); ?>
                            <input type="hidden" name="dem_trigger_event" value="activate_jelly">
                            <button type="submit" class="dem-lever-btn activate">START RAIN</button>
                        </form>
                        <form method="post" action="">
                            <?php wp_nonce_field('dem_manual_jelly'); ?>
                            <input type="hidden" name="dem_trigger_event" value="deactivate_jelly">
                            <button type="submit" class="dem-lever-btn shutdown">STOP RAIN</button>
                        </form>
                    </div>
                </div>

                <div class="dem-lever-panel">
                    <h3>🍬 JELLYBEAN MULTIPLIER</h3>
                    <?php
                    $active = get_option('dem_multiplier_active', 0);
                    $factor_display = DEM_Multiplier::get_multiplier();
                    ?>
                    <div class="dem-status <?php echo $active ? 'active' : 'inactive'; ?>">
                        <?php echo $active ? $factor_display . '× BOOST ON!' : 'Standby Mode'; ?>
                    </div>
                    <div class="dem-lever-row">
                        <form method="post" action="">
                            <?php wp_nonce_field('dem_manual_multiplier'); ?>
                            <input type="hidden" name="dem_trigger_event" value="activate_multiplier">
                            <button type="submit" class="dem-lever-btn activate">ACTIVATE BOOST</button>
                        </form>
                        <form method="post" action="">
                            <?php wp_nonce_field('dem_manual_multiplier'); ?>
                            <input type="hidden" name="dem_trigger_event" value="deactivate_multiplier">
                            <button type="submit" class="dem-lever-btn shutdown">SHUT DOWN</button>
                        </form>
                    </div>
                </div>

                <div class="dem-lever-panel">
                    <h3>🎆 FIREWORKS SHOW</h3>
                    <?php $active = get_option('dem_fireworks_currently_active', 0); ?>
                    <div class="dem-status <?php echo $active ? 'active' : 'inactive'; ?>">
                        <?php echo $active ? 'SHOW RUNNING!' : 'Standby Mode'; ?>
                    </div>
                    <div class="dem-lever-row">
                        <form method="post" action="">
                            <?php wp_nonce_field('dem_fireworks_manual'); ?>
                            <input type="hidden" name="dem_trigger_event" value="activate_fireworks">
                            <button type="submit" class="dem-lever-btn activate">LAUNCH SHOW</button>
                        </form>
                        <form method="post" action="">
                            <?php wp_nonce_field('dem_fireworks_manual'); ?>
                            <input type="hidden" name="dem_trigger_event" value="deactivate_fireworks">
                            <button type="submit" class="dem-lever-btn shutdown">END SHOW</button>
                        </form>
                    </div>
                </div>
<div class="dem-lever-panel">
<h3>⚠ INVASION CONTROL</h3>
<?php
$invasion = get_option('dem_invasion_active');
$active   = !empty($invasion) && isset($invasion['expires']) && time() < (int)$invasion['expires'];
?>

<div class="dem-status <?php echo $active ? 'active' : 'inactive'; ?>">
<?php echo $active ? 'INVASION ACTIVE!' : 'Harbor Secure'; ?>
</div>

<div class="dem-lever-row">

<form method="post" action="">
<?php wp_nonce_field('dem_manual_invasion'); ?>
<input type="hidden" name="dem_trigger_event" value="activate_invasion">
<input type="hidden" name="invasion_type" value="Rubber Duck">
<button type="submit" class="dem-lever-btn activate">
RUBBER DUCK INVASION
</button>
</form>

<form method="post" action="">
<?php wp_nonce_field('dem_manual_invasion'); ?>
<input type="hidden" name="dem_trigger_event" value="activate_invasion">
<input type="hidden" name="invasion_type" value="Hollywood">
<button type="submit" class="dem-lever-btn activate">
HOLLYWOOD INVASION
</button>
</form>

<form method="post" action="">
<?php wp_nonce_field('dem_manual_invasion'); ?>
<input type="hidden" name="dem_trigger_event" value="activate_invasion">
<input type="hidden" name="invasion_type" value="Big Cheese">
<button type="submit" class="dem-lever-btn activate">
BIG CHEESE INVASION
</button>
</form>

<form method="post" action="">
<?php wp_nonce_field('dem_manual_invasion'); ?>
<input type="hidden" name="dem_trigger_event" value="deactivate_invasion">
<button type="submit" class="dem-lever-btn shutdown">
END INVASION
</button>
</form>

</div>
</div>

<div class="dem-lever-panel">

<h3>🎞 VINTAGE MODE</h3>

<?php
$active_until = get_option('dem_vintage_active');
$active       = $active_until && time() < $active_until;
?>

<div class="dem-status <?php echo $active ? 'active' : 'inactive'; ?>">
<?php echo $active ? 'OLD FILM REEL RUNNING!' : 'Standby Mode'; ?>
</div>

<div class="dem-lever-row">

<form method="post" action="">
<?php wp_nonce_field('dem_manual_vintage'); ?>
<input type="hidden" name="dem_trigger_event" value="activate_vintage">
<button type="submit" class="dem-lever-btn activate">
START VINTAGE MODE
</button>
</form>

<form method="post" action="">
<?php wp_nonce_field('dem_manual_vintage'); ?>
<input type="hidden" name="dem_trigger_event" value="deactivate_vintage">
<button type="submit" class="dem-lever-btn shutdown">
END VINTAGE MODE
</button>
</form>

</div>
</div>

            </div>

<hr style="border-color:#7ad03a; margin:50px 0;">

            <form method="post" action="options.php">
                <?php settings_fields('dem_settings_group'); ?>

                <div class="dem-section">
                    <h2>Product Assignments</h2>
                    <table class="form-table">
                        <tr><th>Fog Machine Product</th><td><?php $this->product_dropdown('dem_fog_product'); ?></td></tr>
                        <tr><th>Jellybean Fountain Product</th><td><?php $this->product_dropdown('dem_jellybean_product'); ?></td></tr>
                        <tr><th>Crab Companion Product</th><td><?php $this->product_dropdown('dem_companion_product'); ?></td></tr>
                        <tr><th>Seagull Companion Product</th><td><?php $this->product_dropdown('dem_seagull_product'); ?></td></tr>
<tr>
<th>Cog Invasion Product</th>
<td><?php $this->product_dropdown('dem_invasion_product'); ?></td>
</tr>
                    </table>
                </div>

                <div class="dem-section">
                    <h2>Event Durations (seconds)</h2>
                    <table class="form-table">
                        <tr>
                            <th>Fog Duration</th>
                            <td><input type="number" name="dem_fog_duration" value="<?php echo esc_attr(get_option('dem_fog_duration', 7200)); ?>">
                                <span style="color:#e0f7ff; margin-left:15px;">(thick cartoon fog across site)</span></td>
                        </tr>
                        <tr>
                            <th>Jellybean Rain Duration</th>
                            <td><input type="number" name="dem_jellybean_duration" value="<?php echo esc_attr(get_option('dem_jellybean_duration', 60)); ?>">
                                <span style="color:#e0f7ff; margin-left:15px;">(colorful jellybeans raining down)</span></td>
                        </tr>
<tr>
<th>Invasion Duration</th>
<td>
<input type="number" name="dem_invasion_duration"
value="<?php echo esc_attr(get_option('dem_invasion_duration',600)); ?>">
<span style="color:#e0f7ff;margin-left:15px;">
(how long invasions last)
</span>
</td>
</tr>
                        <tr>
                            <th>Crab Companion Duration</th>
                            <td><input type="number" name="dem_crab_duration" value="<?php echo esc_attr(get_option('dem_crab_duration', 86400)); ?>">
                                <span style="color:#e0f7ff; margin-left:15px;">(crab stays active)</span></td>
                        </tr>
                        <tr>
                            <th>Seagull Companion Duration</th>
                            <td><input type="number" name="dem_seagull_duration" value="<?php echo esc_attr(get_option('dem_seagull_duration', 86400)); ?>">
                                <span style="color:#e0f7ff; margin-left:15px;">(seagull stays active)</span></td>
                        </tr>
                        <tr>
                            <th>Multiplier Duration</th>
                            <td><input type="number" name="dem_multiplier_duration" value="<?php echo esc_attr(get_option('dem_multiplier_duration', 14400)); ?>">
                                <span style="color:#e0f7ff; margin-left:15px;">(how long manual boosts last – optional)</span></td>
                        </tr>
                        <tr>
                            <th>Vintage Mode Duration</th>
                            <td><input type="number" name="dem_vintage_duration" value="<?php echo esc_attr(get_option('dem_vintage_duration', 300)); ?>">
                                <span style="color:#e0f7ff; margin-left:15px;">(seconds – how long Vintage Mode runs, e.g. 300 = 5 min)</span></td>
                        </tr>
                    </table>
                </div>

                <div class="dem-section">
                    <h2>Companion Crab Evolution</h2>
                    <p style="color:#e0f7ff;">Set shell colors and how many purchases unlock each stage.</p>
                    <table class="form-table">
                        <tr>
                            <th>Stage 1 (1–2 purchases)</th>
                            <td><input type="text" name="dem_companion_shell_colors[]" value="<?php echo esc_attr(get_option('dem_companion_shell_colors')[0] ?? '#FF0000'); ?>" placeholder="e.g. #FF0000" style="width:120px;" /></td>
                            <td>Up to <input type="number" name="dem_companion_purchase_thresholds[]" value="<?php echo esc_attr(get_option('dem_companion_purchase_thresholds')[0] ?? 2); ?>" min="1" style="width:80px;" /></td>
                        </tr>
                        <tr>
                            <th>Stage 2 (3–5 purchases)</th>
                            <td><input type="text" name="dem_companion_shell_colors[]" value="<?php echo esc_attr(get_option('dem_companion_shell_colors')[1] ?? '#0000FF'); ?>" placeholder="e.g. #0000FF" style="width:120px;" /></td>
                            <td>Up to <input type="number" name="dem_companion_purchase_thresholds[]" value="<?php echo esc_attr(get_option('dem_companion_purchase_thresholds')[1] ?? 5); ?>" min="3" style="width:80px;" /></td>
                        </tr>
                        <tr>
                            <th>Stage 3 (6–8 purchases)</th>
                            <td><input type="text" name="dem_companion_shell_colors[]" value="<?php echo esc_attr(get_option('dem_companion_shell_colors')[2] ?? '#00FF00'); ?>" placeholder="e.g. #00FF00" style="width:120px;" /></td>
                            <td>Up to <input type="number" name="dem_companion_purchase_thresholds[]" value="<?php echo esc_attr(get_option('dem_companion_purchase_thresholds')[2] ?? 8); ?>" min="6" style="width:80px;" /></td>
                        </tr>
                        <tr>
                            <th>Stage 4 (9+ purchases)</th>
                            <td><input type="text" name="dem_companion_shell_colors[]" value="<?php echo esc_attr(get_option('dem_companion_shell_colors')[3] ?? '#FFD700'); ?>" placeholder="e.g. #FFD700" style="width:120px;" /></td>
                            <td><em>Gold forever</em></td>
                        </tr>
                    </table>
                    <p style="color:#bbb; font-size:13px;">Colors use hex format (e.g. #FF0000 = red). Thresholds are cumulative purchases.</p>
                </div>

                <div class="dem-section">
                    <h2>🍬 Jellybean Multiplier Settings</h2>
                    <table class="form-table">
                        <tr>
                            <th>Multiplier Level</th>
                            <td>
                                <select name="dem_multiplier_factor">
                                    <option value="1" <?php selected(get_option('dem_multiplier_factor', 1), 1); ?>>1× (Off)</option>
                                    <option value="2" <?php selected(get_option('dem_multiplier_factor', 1), 2); ?>>2×</option>
                                    <option value="4" <?php selected(get_option('dem_multiplier_factor', 1), 4); ?>>4×</option>
                                    <option value="5" <?php selected(get_option('dem_multiplier_factor', 1), 5); ?>>5×</option>
                                </select>
                                <span style="color:#e0f7ff; margin-left:15px;">When active, multiplies all Jellybeans earned site-wide</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Auto-Activation Interval (seconds)</th>
                            <td><input type="number" name="dem_multiplier_auto_interval" value="<?php echo esc_attr(get_option('dem_multiplier_auto_interval', 57600)); ?>" min="3600">
                                <span style="color:#e0f7ff;">(e.g. 57600 = 16 hours)</span></td>
                        </tr>
                        <tr>
                            <th>Duration per Activation (seconds)</th>
                            <td><input type="number" name="dem_multiplier_auto_duration" value="<?php echo esc_attr(get_option('dem_multiplier_auto_duration', 3600)); ?>" min="300">
                                <span style="color:#e0f7ff;">(e.g. 3600 = 1 hour)</span></td>
                        </tr>
                    </table>
                </div>

                <!-- FIREWORKS SECTION INSIDE FORM -->
                <div class="dem-section">
                    <h2>🎆 Fireworks Shows</h2>
                    <p style="color:#e0f7ff;">Schedule fireworks for holidays, events, anniversaries. They repeat yearly if checked.</p>

                    <table class="form-table" id="fireworks-events-table">
                        <thead>
                            <tr>
                                <th>Date (YYYY-MM-DD)</th>
                                <th>Start Time</th>
                                <th>Run Duration (hours)</th>
                                <th>Repeat yearly</th>
                                <th>Remove</th>
                            </tr>
                        </thead>
                        <tbody>
    <?php
    $events = (array) get_option('dem_fireworks_events', []);
    foreach ($events as $index => $event):
    ?>
    <tr>
        <td><input type="date" name="dem_fireworks_events[<?php echo esc_attr($index); ?>][date]" value="<?php echo esc_attr($event['date'] ?? ''); ?>"></td>
        <td><input type="time" name="dem_fireworks_events[<?php echo esc_attr($index); ?>][start_time]" value="<?php echo esc_attr($event['start_time'] ?? '20:00'); ?>"></td>
        <td>
            <select name="dem_fireworks_events[<?php echo esc_attr($index); ?>][duration_hours]">
                <option value="1" <?php selected($event['duration_hours'] ?? 4, 1); ?>>1 hour</option>
                <option value="2" <?php selected($event['duration_hours'] ?? 4, 2); ?>>2 hours</option>
                <option value="3" <?php selected($event['duration_hours'] ?? 4, 3); ?>>3 hours</option>
                <option value="4" <?php selected($event['duration_hours'] ?? 4, 4); ?>>4 hours</option>
                <option value="6" <?php selected($event['duration_hours'] ?? 4, 6); ?>>6 hours</option>
                <option value="8" <?php selected($event['duration_hours'] ?? 4, 8); ?>>8 hours</option>
            </select>
        </td>
        <td>
            <input type="checkbox" name="dem_fireworks_events[<?php echo esc_attr($index); ?>][repeat_yearly]" value="1" <?php checked(!empty($event['repeat_yearly'])); ?>>
        </td>
        <td><button type="button" class="button remove-event-row">Remove</button></td>
    </tr>
    <?php endforeach; ?>
</tbody>
                    </table>

                    <button type="button" id="add-fireworks-event" class="button button-secondary">+ Add New Event</button>

                    <br><br>
                    <label>Intensity Level:</label>
                    <select name="dem_fireworks_intensity">
                        <option value="light"  <?php selected(get_option('dem_fireworks_intensity', 'medium'), 'light'); ?>>Light (subtle)</option>
                        <option value="medium" <?php selected(get_option('dem_fireworks_intensity', 'medium'), 'medium'); ?>>Medium</option>
                        <option value="full"   <?php selected(get_option('dem_fireworks_intensity', 'medium'), 'full'); ?>>Full Blast</option>
                    </select>
                </div>

                <div class="dem-save-zone">
                    <?php submit_button('SAVE ALL SETTINGS', 'primary large', 'submit', true, ['class' => 'button-primary']); ?>
                </div>
            </form>

                   

            <!-- JavaScript for dynamic row adding/removing -->
            <script>
jQuery(document).ready(function($) {
    let rowIndex = <?php echo count((array) get_option('dem_fireworks_events', [])); ?>;

    $('#add-fireworks-event').on('click', function() {
        const row = `
            <tr>
                <td><input type="date" name="dem_fireworks_events[${rowIndex}][date]"></td>
                <td><input type="time" name="dem_fireworks_events[${rowIndex}][start_time]" value="20:00"></td>
                <td>
                    <select name="dem_fireworks_events[${rowIndex}][duration_hours]">
                        <option value="1">1 hour</option>
                        <option value="2">2 hours</option>
                        <option value="3">3 hours</option>
                        <option value="4" selected>4 hours</option>
                        <option value="6">6 hours</option>
                        <option value="8">8 hours</option>
                    </select>
                </td>
                <td>
                    <input type="checkbox" name="dem_fireworks_events[${rowIndex}][repeat_yearly]" value="1" checked>
                </td>
                <td><button type="button" class="button remove-event-row">Remove</button></td>
            </tr>`;
        $('#fireworks-events-table tbody').append(row);
        rowIndex++;
    });

    $(document).on('click', '.remove-event-row', function() {
        $(this).closest('tr').remove();
    });
});
</script>

        </div>
        <?php
    }
}

new DEM_Settings_Page();