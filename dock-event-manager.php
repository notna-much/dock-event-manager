<?php
/*
Plugin Name: Dock Event Manager
Description: Sitewide event engine for purchasable dock effects, companions, and bonuses.
Version: 1.2
Author: Sir Spiffy & DockCrew
*/

if (!defined('ABSPATH')) exit;

define('DEM_VERSION', '1.2');
define('DEM_PATH', plugin_dir_path(__FILE__));
define('DEM_URL', plugin_dir_url(__FILE__));
define('DEM_FOOD_PALE_PRODUCT_ID', 1533);   
define('DEM_FOOD_HOURS_PER_PALE', 4);
define('DEM_FOOD_DROP_TRANSIENT_PREFIX', 'dem_food_drop_trigger_');

if (is_admin()) {
    require_once DEM_PATH . 'admin/settings-page.php';
}

/* Load Events */
require_once DEM_PATH . 'events/class-fog.php';
require_once DEM_PATH . 'events/class-jellybean-rain.php';
require_once DEM_PATH . 'events/class-companion.php';
require_once DEM_PATH . 'events/class-seagull.php';
require_once DEM_PATH . 'events/class-multiplier.php';
require_once DEM_PATH . 'events/class-fireworks.php';
require_once DEM_PATH . 'events/class-invasion.php';

/* Initialize */
function dem_init() {
    if (class_exists('DEM_Fog')) new DEM_Fog();
    if (class_exists('DEM_Jellybean_Rain')) new DEM_Jellybean_Rain();
    if (class_exists('DEM_Companion')) new DEM_Companion();
    if (class_exists('DEM_Seagull')) new DEM_Seagull();
    if (class_exists('DEM_Multiplier')) new DEM_Multiplier();
    if (class_exists('DEM_Fireworks')) new DEM_Fireworks();
    if (class_exists('DEM_Invasion')) new DEM_Invasion();
}
add_action('plugins_loaded', 'dem_init');

// Crab names pool
function dem_get_crab_names() {
    return [
        'Pinchy', 'Clawdia', 'Scuttlebug', 'Hermie', 'Emily', 'Snapper', 'Bubbles', 'Rocky', 'Sandy', 'Crustina',
        'Mr. Krabsy', 'Sebastian', 'Larry', 'Chomper', 'Waves', 'Tide', 'Coral', 'Barnacle Bill', 'Shelly',
        'Clawrence', 'Pinchito', 'Kraken Jr.', 'Shellshock', 'Clawzilla', 'Bubblegum', 'Riptide'
    ];
}

/* WooCommerce purchase handler */
add_filter('woocommerce_checkout_fields', 'conditionally_remove_address_fields');

function conditionally_remove_address_fields($fields) {

    if (!WC()->cart) {
        return $fields;
    }

    $only_virtual = true;

    foreach (WC()->cart->get_cart() as $cart_item) {
        if (!$cart_item['data']->is_virtual()) {
            $only_virtual = false;
            break;
        }
    }

    if ($only_virtual) {

        // Remove billing address fields
        unset($fields['billing']['billing_address_1']);
        unset($fields['billing']['billing_address_2']);
        unset($fields['billing']['billing_city']);
        unset($fields['billing']['billing_postcode']);
        unset($fields['billing']['billing_country']);
        unset($fields['billing']['billing_state']);

        // Remove shipping section completely
        add_filter('woocommerce_cart_needs_shipping', '__return_false');
        add_filter('woocommerce_cart_needs_shipping_address', '__return_false');
    }

    return $fields;
}

add_action('woocommerce_order_status_completed', 'dem_handle_completed_order');

function dem_handle_completed_order($order_id) {
    if (!$order_id) return;

    $order = wc_get_order($order_id);
    if (!$order) return;

    $user_id = $order->get_user_id();
    if (!$user_id) return; // skip guests

    $food_pales = 0;

    $fog_product        = get_option('dem_fog_product');
    $jellybean_product  = get_option('dem_jellybean_product');
    $companion_product  = get_option('dem_companion_product');
    $seagull_product    = get_option('dem_seagull_product');
    
    foreach ($order->get_items() as $item) {
        $product_id = $item->get_product_id();

        // Fog
        if ($product_id == $fog_product && $fog_product) {
            $duration = intval(get_option('dem_fog_duration', 7200));
            update_option('dd_fog_active_until', time() + $duration);
            $username = get_userdata($user_id)->display_name ?? 'Anonymous Toon';
            update_option('dd_fog_triggered_by', $username);
        }

        // Jellybean Rain
        if ($product_id == $jellybean_product && $jellybean_product) {
            $duration = intval(get_option('dem_jellybean_duration', 60));
            $username = get_userdata($user_id)->display_name ?? 'Anonymous Toon';

            set_transient('dem_jellybean_active', true, $duration);
            set_transient('dem_jellybean_summoner', $username, $duration);
        }

        // Crab Companion – assign random name if first time
        if ($product_id == $companion_product && $companion_product) {
            $duration = intval(get_option('dem_crab_duration', 86400));
            $expires = time() + $duration;
            update_user_meta($user_id, 'dem_crab_expires', $expires);

            // Assign random name only if none exists yet
            if (!get_user_meta($user_id, 'dem_crab_name', true)) {
                $names = dem_get_crab_names();
                $random_name = $names[array_rand($names)];
                update_user_meta($user_id, 'dem_crab_name', $random_name);
            }
        }

        // Seagull Companion
        if ($product_id == $seagull_product && $seagull_product) {
            $duration = intval(get_option('dem_seagull_duration', 86400));
            $expires = time() + $duration;
            update_user_meta($user_id, 'dem_seagull_expires', $expires);
        }

        // ──────────────────────────────
        // INVASION (Rubber Duck / Hollywood / Big Cheese) Add new ones here also. This is only Duck right now
        // ──────────────────────────────
        $invasion_product = get_option('dem_invasion_product');

        if ($product_id == $invasion_product && $invasion_product) {

            $duration = intval(get_option('dem_invasion_duration', 600));   // default 10 minutes
            $username = get_userdata($user_id)->display_name ?? 'Mystery Toon';

            // ←←← CHANGE THIS LINE if you want a different default invasion type
            $type = 'Rubber Duck';

            $image = DEM_URL . "events/images/invasions/" .
                     strtolower(str_replace(' ', '', $type)) . ".png";

            update_option('dem_invasion_active', [
                'type'    => $type,
                'image'   => $image,
                'by'      => $username,
                'expires' => time() + $duration
            ]);
        }

        // Multiplier
        if ($product_id == $multiplier_product && $multiplier_product) {
            $duration = intval(get_option('dem_multiplier_duration', 14400));
            update_user_meta($user_id, 'dem_multiplier_expires', time() + $duration);
        }

        // Pale of Food
        if ($product_id == DEM_FOOD_PALE_PRODUCT_ID) {
            $food_pales += (int) $item->get_quantity();
        }
    }

    // Handle food pales after loop
    if ($food_pales > 0) {
        $hours_to_add = $food_pales * DEM_FOOD_HOURS_PER_PALE;
        $add_seconds  = $hours_to_add * 3600;

        // Extend crab if exists
        $crab_expires = (int) get_user_meta($user_id, 'dem_crab_expires', true);
        if ($crab_expires > 0) {
            $new_crab = max($crab_expires, time()) + $add_seconds;
            update_user_meta($user_id, 'dem_crab_expires', $new_crab);
        }

        // Extend seagull if exists
        $seagull_expires = (int) get_user_meta($user_id, 'dem_seagull_expires', true);
        if ($seagull_expires > 0) {
            $new_seagull = max($seagull_expires, time()) + $add_seconds;
            update_user_meta($user_id, 'dem_seagull_expires', $new_seagull);
        }

        // ────────────────────────────────────────────────
        // FIXED: additive food bonus time (does not reset)
        // ────────────────────────────────────────────────
        $current_expires = (int) get_user_meta($user_id, 'dem_food_bonus_expires', true);
        $now = time();

        if ($current_expires > $now) {
            $new_expires = $current_expires + $add_seconds;
        } else {
            $new_expires = $now + $add_seconds;
        }

        update_user_meta($user_id, 'dem_food_bonus_expires', $new_expires);
        update_user_meta($user_id, 'dem_food_bonus_hours', $hours_to_add); // last purchase amount (kept as-is)

        update_user_meta($user_id, 'dem_last_food_added_hours', $hours_to_add);

        // Track total fed pales (for color stage) — unchanged
        $current_fed = (int) get_user_meta($user_id, 'dem_crab_total_fed_pales', true);
        update_user_meta($user_id, 'dem_crab_total_fed_pales', $current_fed + $food_pales);

        // Trigger drop animation (visible in companions)
       set_transient(DEM_FOOD_DROP_TRANSIENT_PREFIX . $user_id, time(), 300);
    }
}


/* =========================
   🎞 VINTAGE MODE FRONTEND
   ========================= */

add_action('wp_footer', 'dem_vintage_mode_effect');

function dem_vintage_mode_effect() {
    $active_until = (int) get_option('dem_vintage_active', 0);
    if ($active_until <= time()) {
        return;
    }

    $host         = esc_html(get_option('dem_vintage_by', 'Anonymous Toon'));
    $activated_at = time();  // for stacking order

    $time_left_sec = $active_until - time();
    $minutes       = max(0, floor($time_left_sec / 60));

    ?>
    <div id="dem-vintage-banner" 
         class="dem-event-banner dem-vintage-banner"
         data-activated-at="<?php echo esc_attr($activated_at); ?>">
        
        <button class="dem-banner-close" aria-label="Close vintage banner">×</button>
        
        🎞 NOW PLAYING: Saltwater Shorts & Jellybean Jitters! — Hosted by <?php echo $host; ?> — 
        Time left: <span id="dem-vintage-timer"><?php echo $minutes; ?></span>
    </div>

    <style>
    /* Restore original body-wide vintage effects */
    body.dem-vintage-mode {
        filter: grayscale(100%) contrast(110%) brightness(95%);
        animation: filmFlicker 3s infinite;
    }

    @keyframes filmFlicker {
        0%   { opacity: 1; }
        95%  { opacity: 1; }
        96%  { opacity: 0.96; }
        97%  { opacity: 1; }
        98%  { opacity: 0.97; }
        100% { opacity: 1; }
    }

    @keyframes filmGrainMove {
        0%   { transform: translate(0, 0); }
        25%  { transform: translate(-5%, 5%); }
        50%  { transform: translate(5%, -5%); }
        75%  { transform: translate(-3%, 3%); }
        100% { transform: translate(0, 0); }
    }

    body.dem-vintage-mode::after {
        content: "";
        position: fixed;
        inset: 0;
        pointer-events: none;
        background: url('<?php echo esc_url(DEM_URL . "assets/film-grain.png"); ?>');
        background-repeat: repeat;
        opacity: 0.12;
        mix-blend-mode: overlay;
        animation: filmGrainMove 0.6s infinite;
        z-index: 9999;
    }

    body.dem-vintage-mode::before {
        content: "";
        position: fixed;
        inset: 0;
        pointer-events: none;
        box-shadow: inset 0 0 120px rgba(0,0,0,0.6);
        z-index: 9998;
    }

    /* Banner styling – dark vintage feel + stacking compatibility */
    .dem-vintage-banner {
        position: fixed;
        top: 0; left: 0; right: 0;
        background: #111111;
        color: #e0d4a6;               /* aged parchment yellow */
        font-family: monospace;
        font-size: 15px;
        font-weight: bold;
        text-align: center;
        padding: 10px 60px 10px 15px;
        border-bottom: 2px solid #444;
        box-shadow: 0 4px 18px rgba(0,0,0,0.85);
        z-index: 99997;                /* just below other banners initially */
        letter-spacing: 0.8px;
        animation: vintageBannerSlide 0.7s ease-out;
        box-sizing: border-box;
    }

    @keyframes vintageBannerSlide {
        from { transform: translateY(-100%); opacity: 0; }
        to   { transform: translateY(0);     opacity: 1; }
    }

    /* Close button – same as other banners */
    .dem-banner-close {
        position: absolute;
        top: 50%;
        right: 12px;
        transform: translateY(-50%);
        background: rgba(0,0,0,0.6);
        color: #ccc;
        border: none;
        border-radius: 50%;
        width: 26px;
        height: 26px;
        font-size: 18px;
        cursor: pointer;
        opacity: 0.8;
        transition: all 0.2s;
    }

    .dem-banner-close:hover {
        opacity: 1;
        background: rgba(0,0,0,0.9);
    }

    .dem-event-banner.hidden {
        opacity: 0;
        height: 0;
        padding: 0;
        margin: 0;
        overflow: hidden;
        transition: all 0.4s ease-out;
    }
    </style>

    <audio id="dem-vintage-audio" loop>
        <source src="<?php echo esc_url(DEM_URL . 'assets/vintage-music.mp3'); ?>" type="audio/mpeg">
    </audio>

    <script>
    (function(){
        // Apply body class for effects
        document.body.classList.add("dem-vintage-mode");

        // Audio start
        const audio = document.getElementById("dem-vintage-audio");
        if (audio) {
            audio.volume = 0.35;
            const tryPlay = () => audio.play().catch(() => {});
            tryPlay();
            ["click", "touchstart", "keydown"].forEach(evt => 
                document.addEventListener(evt, tryPlay, {once: true})
            );
        }

        // Countdown + auto-remove
        const expiresMs = <?php echo $active_until * 1000; ?>;
        const timerEl   = document.getElementById("dem-vintage-timer");
        const banner    = document.getElementById("dem-vintage-banner");

        if (timerEl) {
            const tick = () => {
                const leftMs = expiresMs - Date.now();
                if (leftMs <= 0) {
                    banner?.remove();
                    if (typeof updatePositions === 'function') updatePositions();
                    return;
                }
                const mins = Math.floor(leftMs / 60000);
                timerEl.textContent = mins + ' min';
                requestAnimationFrame(tick);
            };
            tick();
        }

        // Close + stacking
        const closeBtn = banner?.querySelector('.dem-banner-close');
        if (closeBtn) {
            const storageKey = 'closed-dem-vintage-banner';
            if (sessionStorage.getItem(storageKey) === '1') {
                banner.classList.add('hidden');
                if (typeof updatePositions === 'function') updatePositions();
            }
            closeBtn.addEventListener('click', () => {
                banner.classList.add('hidden');
                sessionStorage.setItem(storageKey, '1');
                if (typeof updatePositions === 'function') updatePositions();
            });
        }
    })();
    </script>
    <?php
}