<?php
if (!defined('ABSPATH')) {
    exit;
}

class DEM_Fireworks {

    public function __construct() {
        add_action('init', [$this, 'check_and_activate']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('wp_footer', [$this, 'render_if_active']);
    }

    public function check_and_activate() {

        $events = get_option('dem_fireworks_events', []);
        if (!is_array($events)) {
            $events = [];
            update_option('dem_fireworks_events', $events);
        }

        $now   = current_time('timestamp');
        $today = current_time('Y-m-d');
        $any_active = false;

        foreach ($events as $event) {

            if (!is_array($event) || empty($event['date'])) continue;

            $event_date = $event['date'];

            $start_time = strtotime($today . ' ' . ($event['start_time'] ?? '20:00'));
            $end_time   = strtotime($today . ' ' . ($event['end_time'] ?? '23:59'));

            if (!empty($event['repeat_yearly']) && date('m-d', $now) === date('m-d', strtotime($event_date))) {
                $start_time = strtotime(date('Y') . substr($event_date, 4) . ' ' . ($event['start_time'] ?? '20:00'));
                $end_time   = strtotime(date('Y') . substr($event_date, 4) . ' ' . ($event['end_time'] ?? '23:59'));
            }

            $should_be_active = ($now >= $start_time && $now <= $end_time);

            if (!empty($event['burst_mode']) && $should_be_active) {
                $hour = (int) date('H', $now);
                $should_be_active = ($hour % 4 === 0);
            }

            if ($should_be_active) {
                $any_active = true;
                break;
            }
        }

        $manual = (int) get_option('dem_fireworks_manual', 0);
        if ($manual === 1)  $any_active = true;
        if ($manual === -1) $any_active = false;

        $previous_active = get_option('dem_fireworks_currently_active', 0);
        update_option('dem_fireworks_currently_active', $any_active ? 1 : 0);

        // Record activation timestamp when it becomes active
        if ($any_active && !$previous_active) {
            update_option('dem_fireworks_activated_at', time());
        }
    }

    public function enqueue_scripts() {

        if (!get_option('dem_fireworks_currently_active', 0)) return;

        $plugin_url = plugin_dir_url(__FILE__);

        wp_enqueue_script(
            'dem-fireworks',
            $plugin_url . 'js/fireworks.js',
            [],
            time(),
            true
        );

        wp_enqueue_style(
            'dem-fireworks-style',
            $plugin_url . 'js/fireworks.css',
            [],
            time()
        );
    }

    public function render_if_active() {
        if (!get_option('dem_fireworks_currently_active', 0)) {
            return;
        }

        $activated_at = get_option('dem_fireworks_activated_at', time());

        // ── Banner ───────────────────────────────────────────────────────
        echo '<div id="dem-fireworks-banner" class="dem-event-banner" data-activated-at="' . esc_attr($activated_at) . '">
            <button class="dem-banner-close" aria-label="Close fireworks banner">×</button>
            🎆 <strong>FIREWORKS SHOW ACTIVE!</strong> 🎆<br>
            <span class="subtitle">Enjoy the show!</span>
        </div>';

        // ── Styles ───────────────────────────────────────────────────────
        echo '<style>
        .dem-event-banner {
            position: relative;               /* required for absolute close button */
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    background: #2b0000;
    color: #fff;
    text-align: center;
    padding: 10px 50px 10px 10px;     /* right padding for close button */
    z-index: 9999;
    font-weight: bold;
    box-sizing: border-box;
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
            line-height: 1px;
            text-align: center;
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
            height: 0;
            padding: 0 !important;
            margin: 0 !important;
            overflow: hidden;
            transition: all 0.4s ease-out;
            pointer-events: none;
        }

        #dem-fireworks-banner {
            position: fixed;
            left: 0;
            width: 100%;
            z-index: 999999;
            padding: 10px 50px 10px 10px; /* extra right padding for button */
            background: linear-gradient(90deg, #ff4500, #ff8c00, #ffd700, #ff4500);
            background-size: 300% 300%;
            color: #000;
            font-weight: bold;
            text-align: center;
            box-shadow: 0 4px 15px rgba(255,69,0,0.6);
            animation: firePulse 3s infinite;
            line-height: 1.3;
            box-sizing: border-box;
        }

        #dem-fireworks-banner .subtitle {
            font-size: 0.82em;
            opacity: 0.95;
            font-weight: normal;
        }

        @keyframes firePulse {
            0%, 100% { background-position: 0% 50%; }
            50%      { background-position: 100% 50%; }
        }

        @media (max-width: 620px) {
            #dem-fireworks-banner {
                padding: 8px 45px 8px 8px;
                font-size: 0.92em;
                line-height: 1.10;
            }
            #dem-fireworks-banner br {
                display: none;
            }
            #dem-fireworks-banner .subtitle {
                display: inline;
                margin-left: 0.4em;
                font-size: 0.78em;
            }
            .dem-banner-close {
                right: 8px;
                width: 26px;
                height: 26px;
                font-size: 18px;
                line-height: 26px;
            }
        }

        @media (max-width: 380px) {
            #dem-fireworks-banner {
                font-size: 0.88em;
                padding: 6px 40px 6px 6px;
            }
            .dem-banner-close {
                right: 6px;
                width: 24px;
                height: 24px;
                font-size: 16px;
                line-height: 24px;
            }
        }
        </style>';

        // ── Fireworks container ──────────────────────────────────────────
        echo '<div id="dock-fireworks-container" style="position:fixed;inset:0;pointer-events:none;z-index:999998;overflow:hidden;"></div>';

        // ── Stacking + close logic ───────────────────────────────────────
        ?>
        <script>
        document.addEventListener("DOMContentLoaded", function() {

            // Close handling for all banners
            document.querySelectorAll('.dem-event-banner').forEach(banner => {
                const closeBtn = banner.querySelector('.dem-banner-close');
                if (closeBtn) {
                    const key = 'closed-' + (banner.id || 'banner-' + banner.dataset.activatedAt);

                    if (sessionStorage.getItem(key) === '1') {
                        banner.classList.add('hidden');
                    }

                    closeBtn.addEventListener('click', () => {
                        banner.classList.add('hidden');
                        sessionStorage.setItem(key, '1');
                        setTimeout(updatePositions, 450);
                    });
                }
            });

            function updatePositions() {
                const visible = Array.from(document.querySelectorAll('.dem-event-banner:not(.hidden)'));

                visible.sort((a, b) => {
                    const ta = parseInt(a.dataset.activatedAt || 0, 10);
                    const tb = parseInt(b.dataset.activatedAt || 0, 10);
                    return ta - tb; // oldest → top
                });

                let top = 0;
                visible.forEach(el => {
                    el.style.top = top + 'px';
                    top += el.offsetHeight;
                });
            }

            setTimeout(() => {
                requestAnimationFrame(updatePositions);
                setTimeout(updatePositions, 600);
            }, 150);

            window.addEventListener('resize', updatePositions);
            new MutationObserver(updatePositions).observe(document.body, { childList: true, subtree: true });
        });
        </script>
        <?php
    }
}