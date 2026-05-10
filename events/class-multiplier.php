<?php
if (!defined('ABSPATH')) {
    exit;
}

class DEM_Multiplier {

    public function __construct() {
        add_action('init', [$this, 'handle_auto_multiplier']);
        add_action('wp_footer', [$this, 'render_banner']);
        // Switch to mycred_run_this for reliable amount modification
        add_filter('mycred_run_this', [$this, 'apply_multiplier'], 20, 2);
    }

    public function apply_multiplier($request, $mycred) {
        // Only jellybeans
        $point_type = $mycred->cred_id ?? 'mycred_default';
        if (isset($request['point_type']) && $request['point_type'] !== 'mycred_jellybean') {
            return $request;
        }

        $factor = self::get_multiplier();
        if ($factor > 1 && !empty($request['amount']) && $request['amount'] > 0) {
            $original = $request['amount'];
            $new_amount = round($original * $factor, 2); // Keep decimals if your type allows
            if ($new_amount > 0) {
                $request['amount'] = $new_amount;
                // Enhance log entry
                $request['entry'] = ($request['entry'] ?? 'Jellybeans') . sprintf(' (×%.1f Dock Multiplier)', $factor);
                // Temp debug - uncomment to check error_log
                // error_log("DEM Multiplier: user={$request['user_id'] ?? 'unknown'} orig={$original} → new={$new_amount} factor={$factor}");
            }
        }
        return $request; // Return the (possibly modified) request array
    }

    public static function get_multiplier() {
        $active = (int) get_option('dem_multiplier_active', 0);
        if (!$active) return 1;

        $start = (int) get_option('dem_multiplier_timestamp', 0);
        $duration = (int) get_option('dem_multiplier_auto_duration', 3600);

        if ($start && (time() - $start >= $duration)) {
            update_option('dem_multiplier_active', 0);
            update_option('dem_multiplier_manual', 0);
            return 1;
        }

        $factor = (float) get_option('dem_multiplier_factor', 2);
        return max(1, $factor);
    }

    public function handle_auto_multiplier() {
        $is_active = (int) get_option('dem_multiplier_active', 0);
        $is_manual = (int) get_option('dem_multiplier_manual', 0);
        $start_time = (int) get_option('dem_multiplier_timestamp', 0);
        $auto_interval = (int) get_option('dem_multiplier_auto_interval', 57600);
        $duration = (int) get_option('dem_multiplier_auto_duration', 3600);
        $last_auto = (int) get_option('dem_multiplier_last_auto_run', 0);

        if ($is_active && $start_time && (time() - $start_time >= $duration)) {
            update_option('dem_multiplier_active', 0);
            update_option('dem_multiplier_manual', 0);
        }

        if ($is_active && $is_manual) return;

        if (!$is_active && (time() - $last_auto >= $auto_interval)) {
            update_option('dem_multiplier_active', 1);
            update_option('dem_multiplier_manual', 0);
            update_option('dem_multiplier_timestamp', time());
            update_option('dem_multiplier_last_auto_run', time());
        }
    }

    public function render_banner() {
        if (!get_option('dem_multiplier_active', 0)) return;

        $factor = self::get_multiplier();
        $start = (int) get_option('dem_multiplier_timestamp', 0);
        $duration = (int) get_option('dem_multiplier_auto_duration', 3600);
        $expires = $start + $duration;
        $activated_at = get_option('dem_multiplier_activated_at', $start);

        ?>
        <div id="dem-multiplier-banner" class="dem-event-banner dem-multiplier-banner" data-activated-at="<?php echo esc_attr($activated_at); ?>">
            <button class="dem-banner-close" aria-label="Close multiplier banner">×</button>
            🍬 <?php echo esc_html($factor); ?>× JELLYBEANS MULTIPLIER ACTIVE — expires in <span id="dem-multiplier-timer"></span>
        </div>

        <script>
        document.addEventListener("DOMContentLoaded", () => {
            const expires = <?php echo $expires; ?> * 1000;
            const timerEl = document.getElementById("dem-multiplier-timer");
            const banner = document.getElementById("dem-multiplier-banner");

            if (!timerEl) return;

            const updateTimer = () => {
                const remainingMs = expires - Date.now();
                if (remainingMs <= 0) {
                    banner?.remove();
                    updatePositions?.(); // re-stack if global function exists
                    return;
                }
                const hrs = Math.floor(remainingMs / 3600000);
                const mins = Math.floor((remainingMs % 3600000) / 60000);
                timerEl.innerText = `${hrs}h ${mins}m`;
                requestAnimationFrame(updateTimer);
            };
            updateTimer();

            // Close button handling
            const closeBtn = banner.querySelector('.dem-banner-close');
            if (closeBtn) {
                const key = 'closed-' + (banner.id || 'multiplier-banner');
                if (sessionStorage.getItem(key) === '1') {
                    banner.classList.add('hidden');
                    setTimeout(updatePositions, 450);
                }
                closeBtn.addEventListener('click', () => {
                    banner.classList.add('hidden');
                    sessionStorage.setItem(key, '1');
                    setTimeout(updatePositions, 450);
                });
            }
        });
        </script>

        <style>
        .dem-multiplier-banner {
            position: relative;               /* for absolute close button */
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            background: linear-gradient(90deg, #ffd700, #ffb700, #ffd700);
            color: #000;
            text-align: center;
            font-weight: bold;
            padding: 12px 55px 12px 12px;     /* right padding for × button */
            z-index: 999999;
            box-shadow: 0 4px 15px rgba(255,215,0,0.8);
            animation: demGoldPulse 2s infinite alternate;
            box-sizing: border-box;
        }

        @keyframes demGoldPulse {
            from { box-shadow: 0 0 10px rgba(255,215,0,0.6); }
            to   { box-shadow: 0 0 25px rgba(255,215,0,1); }
        }

        .dem-banner-close {
            position: absolute;
            top: 50%;
            right: 12px;
            transform: translateY(-50%);
            background: rgba(0,0,0,0.5);
            color: white;
            border: none;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            font-size: 20px;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0.85;
            transition: opacity 0.2s, background 0.2s;
            z-index: 2;
        }

        .dem-banner-close:hover {
            opacity: 1;
            background: rgba(0,0,0,0.8);
        }

        .dem-event-banner.hidden {
            opacity: 0;
            height: 0 !important;
            min-height: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
            overflow: hidden;
            transition: all 0.4s ease-out;
            pointer-events: none;
        }

        /* Mobile adjustments */
        @media (max-width: 620px) {
            .dem-multiplier-banner {
                padding: 10px 50px 10px 10px;
                font-size: 0.95em;
            }
            .dem-banner-close {
                right: 10px;
                width: 26px;
                height: 26px;
                font-size: 18px;
            }
        }

        @media (max-width: 380px) {
            .dem-multiplier-banner {
                padding: 8px 45px 8px 8px;
                font-size: 0.9em;
            }
            .dem-banner-close {
                right: 8px;
                width: 24px;
                height: 24px;
                font-size: 16px;
            }
        }
        </style>
        <?php
    }
}