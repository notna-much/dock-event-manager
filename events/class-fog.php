<?php
if (!defined('ABSPATH')) exit;

class DEM_Fog {

    public function __construct() {
        add_action('wp_footer', [$this, 'render_fog']);
    }

    public function render_fog() {
        $ends_at = get_option('dd_fog_active_until');
        $triggered_by = get_option('dd_fog_triggered_by');
        if (!$ends_at || time() > $ends_at) return;

        $activated_at = get_option('dd_fog_activated_at', time());
        ?>
        <!-- Fog Layers -->
        <div id="dd-fog-container">
            <div class="dd-fog-layer layer1"></div>
            <div class="dd-fog-layer layer2"></div>
            <div class="dd-fog-layer layer3"></div>
        </div>

        <!-- Fog Banner with close button -->
        <div id="dd-fog-banner" class="dem-event-banner" data-activated-at="<?php echo esc_attr($activated_at); ?>">
            <button class="dem-banner-close" aria-label="Close fog alert">×</button>
            ⚓ The Dock's Has Grown Foggy...<br>
            <?php echo esc_html($triggered_by); ?> has summoned the Fog
            <span id="dd-fog-timer"></span>
        </div>

        <!-- Foghorn -->
        <audio id="dd-foghorn" preload="auto">
            <source src="<?php echo plugin_dir_url(__FILE__); ?>foghorn.mp3" type="audio/mpeg">
        </audio>

        <script>
        document.addEventListener("DOMContentLoaded", function() {
            const expiration = <?php echo (int)$ends_at; ?> * 1000;
            const timer = document.getElementById("dd-fog-timer");
            const container = document.getElementById("dd-fog-container");
            const horn = document.getElementById("dd-foghorn");
            const banner = document.getElementById("dd-fog-banner");

            // Countdown Timer
            function updateTimer() {
                const diff = expiration - Date.now();
                if (diff <= 0) { clearFog(); return; }
                const hrs = Math.floor(diff / 1000 / 3600);
                const mins = Math.floor((diff / 1000 % 3600) / 60);
                timer.innerText = ` (${hrs}h ${mins}m remaining)`;
            }
            updateTimer();
            setInterval(updateTimer, 60000);

            // Play horn once (Chrome-safe)
            function playHornOnce() {
                if (!sessionStorage.getItem("dd_fog_played")) {
                    horn.volume = 0.4;
                    horn.play().catch(()=>{});
                    sessionStorage.setItem("dd_fog_played", "1");
                }
                document.removeEventListener("click", playHornOnce);
            }
            document.addEventListener("click", playHornOnce);

            // Clear Fog (when timer expires)
            function clearFog() {
                container.classList.add("dd-fog-clearing");
                banner.classList.add("dd-fog-clearing");
                setTimeout(() => {
                    container.remove();
                    banner.remove();
                    updatePositions(); // re-stack remaining banners
                }, 4000);
            }

            // Close button handling (already global from fireworks, but we can reinforce)
            const closeBtn = banner.querySelector('.dem-banner-close');
            if (closeBtn) {
                const key = 'closed-' + (banner.id || 'banner-' + banner.dataset.activatedAt);
                if (sessionStorage.getItem(key) === '1') {
                    banner.classList.add('hidden');
                    updatePositions();
                }
                closeBtn.addEventListener('click', () => {
                    banner.classList.add('hidden');
                    sessionStorage.setItem(key, '1');
                    setTimeout(updatePositions, 450);
                });
            }
        });

        // Global stacking function (call this whenever banners change)
        function updatePositions() {
            const visible = Array.from(document.querySelectorAll('.dem-event-banner:not(.hidden)'));

            visible.sort((a, b) => {
                const ta = parseInt(a.dataset.activatedAt || 0, 10);
                const tb = parseInt(b.dataset.activatedAt || 0, 10);
                return ta - tb; // oldest at top
            });

            let top = 0;
            visible.forEach(el => {
                el.style.top = top + 'px';
                top += el.offsetHeight;
            });
        }

        // Run stacking with delay (let other scripts settle)
        setTimeout(() => {
            requestAnimationFrame(updatePositions);
            setTimeout(updatePositions, 800);
        }, 200);
        </script>

        <style>
        #dd-fog-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 9998;
            overflow: hidden;
        }

        .dd-fog-layer {
            position: absolute;
            width: 130%;
            height: 130%;
            top: -15%;
            left: -15%;
            background: url('<?php echo plugin_dir_url(__FILE__); ?>fog.png') no-repeat center center;
            background-size: cover;
            filter: blur(6px);
            will-change: transform;
        }

        .layer1 { opacity: 0.18; animation: drift1 60s linear infinite alternate; }
        .layer2 { opacity: 0.25; animation: drift2 90s linear infinite alternate; }
        .layer3 { opacity: 0.32; animation: drift3 120s linear infinite alternate; }

        @keyframes drift1 { from {transform: translateX(-5%) translateY(0);} to {transform: translateX(5%) translateY(-2%);} }
        @keyframes drift2 { from {transform: translateX(3%) translateY(0);} to {transform: translateX(-8%) translateY(2%);} }
        @keyframes drift3 { from {transform: translateX(-10%) translateY(1%);} to {transform: translateX(10%) translateY(-3%);} }

        .dd-fog-clearing { animation: fogClear 4s forwards; }
        @keyframes fogClear { from {opacity: 1;} to {opacity: 0;} }

        #dd-fog-banner {
            position: relative; /* for absolute close button */
            position: fixed;
            left: 0;
            width: 100%;
            background: rgba(15,15,15,0.9);
            color: #fff;
            text-align: center;
            padding: 12px 50px 12px 12px; /* right padding for close button */
            z-index: 9999;
            font-size: 18px;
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
            #dd-fog-banner {
                padding: 10px 45px 10px 10px;
                font-size: 16px;
            }
            .dem-banner-close {
                right: 10px;
                width: 26px;
                height: 26px;
                font-size: 18px;
            }
        }

        @media (max-width: 380px) {
            #dd-fog-banner {
                padding: 8px 40px 8px 8px;
                font-size: 14px;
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