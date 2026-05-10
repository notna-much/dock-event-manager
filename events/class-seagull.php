<?php
if (!defined('ABSPATH')) exit;

class DEM_Seagull {

    public function __construct() {
        add_action('wp_footer', [$this, 'render_seagull']);
    }

    public function render_seagull() {
        if (!is_user_logged_in()) return;

        $user_id = get_current_user_id();

        // Check if seagull is active
        $expires = (int) get_user_meta($user_id, 'dem_seagull_expires', true);
        if (!$expires || time() > $expires) return;

        // ── NEW: Get or assign random name ────────────────────────────────
        $seagull_name = get_user_meta($user_id, 'dem_seagull_name', true);
        if (!$seagull_name) {
            $possible_names = [
                'Olivia', 'Seb', 'Gully', 'Luna', 'Finn', 'Coral', 'Misty', 'Riptide',
                'Skipper', 'Breezy', 'Nimbus', 'Pippin', 'Soot', 'Zephyr', 'Marlin',
                'Echo', 'Drift', 'Salty', 'Whisper', 'Stormy', 'Gale', 'Squall',
                'Tide', 'Aero', 'Cirrus', 'Kelp', 'Flint', 'Ripple', 'Haze'
            ];
            $seagull_name = $possible_names[array_rand($possible_names)];
            update_user_meta($user_id, 'dem_seagull_name', $seagull_name);
        }

        // ── NEW: Get or assign random color ───────────────────────────────
        $seagull_color = get_user_meta($user_id, 'dem_seagull_color', true);
        if (!$seagull_color) {
            $possible_colors = [
                '#ff9aa2', '#ffb7b2', '#ffdac1', '#e2f0cb', '#b5ead7',
                '#c7ceea', '#9dd9d2', '#a8e6cf', '#ffd3b6', '#ffaaa5',
                '#d4a5a5', '#a3d9ff', '#d4f4dd', '#fff5ba', '#f9ccca',
                '#c3bef0', '#a2d5f2', '#f8c8dc', '#e0f7fa', '#d1f2eb'
            ];
            $seagull_color = $possible_colors[array_rand($possible_colors)];
            update_user_meta($user_id, 'dem_seagull_color', $seagull_color);
        }

        // Pale of Food — show whenever bonus is active (not only on drop)
        $bonus_expires = (int) get_user_meta($user_id, 'dem_food_bonus_expires', true);
        $bonus_hours   = (int) get_user_meta($user_id, 'dem_food_bonus_hours', true);

        $show_pale = ($bonus_expires > time() && $bonus_hours > 0);
        $remaining_seconds = $show_pale ? ($bonus_expires - time()) : 0;

        // Was this a fresh drop? (optional visual flair)
        $food_drop_active = get_transient(DEM_FOOD_DROP_TRANSIENT_PREFIX . $user_id);
        $is_fresh_drop = false;
        if ($food_drop_active && $show_pale) {
            $is_fresh_drop = true;
            delete_transient(DEM_FOOD_DROP_TRANSIENT_PREFIX . $user_id);
            delete_user_meta($user_id, 'dem_last_food_added_hours'); // cleanup
        }

        ?>
        <div id="dem-seagull-companion" 
             title="Hi, I'm <?php echo esc_attr($seagull_name); ?> 🐦"
             data-color="<?php echo esc_attr($seagull_color); ?>">
            🐦
        </div>

        <?php if ($show_pale): ?>
        <div id="dem-food-pale" 
             data-remaining="<?php echo esc_attr($remaining_seconds); ?>" 
             style="position: fixed; left: 50%; top: -100px; z-index: 9995; pointer-events: none; text-align: center; transition: opacity 2s ease-out;">
            <div style="position: relative; display: inline-block;">
                <img src="<?php echo esc_url(DEM_URL . 'events/fishbarrel.png'); ?>" alt="Pale of Food" style="width: 100px; height: auto; display: block;">
                <div id="seagull-pale-countdown" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); 
                            font-size: 28px; font-weight: bold; color: white; text-shadow: 2px 2px 4px black; min-width: 110px;">
                    <!-- Filled by JS -->
                </div>
            </div>
            </div>
        <?php endif; ?>

        <style>
        #dem-seagull-companion {
            position: fixed;
            font-size: 56px;
            z-index: 9996;
            pointer-events: auto;
            cursor: pointer;
            user-select: none;
            transition: left 1.2s ease-out, top 1.2s ease-out, transform 0.4s ease-out, filter 0.8s ease;
            will-change: left, top, transform, filter;
        }

        /* ... your existing keyframes ... */
        </style>

        <script>
        (function() {
            const gull = document.getElementById('dem-seagull-companion');
            if (!gull) return;

            // NEW: Apply random color tint
            let hex = gull.dataset.color || '#a3d9ff'; // fallback sky blue
            if (hex.charAt(0) === '#') hex = hex.substring(1);
            const r = parseInt(hex.substr(0,2), 16);
            const g = parseInt(hex.substr(2,2), 16);
            const b = parseInt(hex.substr(4,2), 16);

            let hue = 0;
            const max = Math.max(r, g, b);
            const min = Math.min(r, g, b);
            const d = max - min;

            if (d !== 0) {
                switch (max) {
                    case r: hue = (g - b) / d + (g < b ? 6 : 0); break;
                    case g: hue = (b - r) / d + 2; break;
                    case b: hue = (r - g) / d + 4; break;
                }
                hue /= 6;
            }

            hue = Math.round(hue * 360);
            if (hue < 0) hue += 360;

            gull.style.filter = `hue-rotate(${hue}deg) saturate(1.5) brightness(1.12)`;

            let posX = window.innerWidth * 0.5;
            let posY = window.innerHeight * 0.2;
            let targetX = posX;
            let targetY = posY;
            let mouseX = posX;
            let mouseY = posY;
            let lastHungry = Date.now();
            let isHungry = false;

            gull.style.left = posX + 'px';
            gull.style.top  = posY + 'px';

            document.addEventListener('mousemove', e => {
                mouseX = e.clientX;
                mouseY = e.clientY;
            });

            gull.addEventListener('mouseenter', () => {
                gull.style.animation = 'seagullFlap 1s ease-in-out';
                setTimeout(() => gull.style.animation = '', 1000);
            });
            gull.addEventListener('click', () => {
                gull.style.animation = 'seagullFlap 1s ease-in-out';
                setTimeout(() => gull.style.animation = '', 1000);
            });

            function updateSeagull() {
                const now = Date.now();

                if (now - lastHungry > 20000 + Math.random() * 30000) {
                    isHungry = true;
                    lastHungry = now;
                    targetX = mouseX + (Math.random() - 0.5) * 200;
                    targetY = mouseY + (Math.random() - 0.5) * 200;
                    gull.style.animation = 'seagullHungryFlap 1.8s infinite';
                } else if (now - lastHungry > 8000) {
                    isHungry = false;
                    gull.style.animation = '';
                }

                if (isHungry) {
                    const dx = targetX - posX;
                    const dy = targetY - posY;
                    posX += dx * 0.04;
                    posY += dy * 0.04;
                } else {
                    if (Math.hypot(posX - targetX, posY - targetY) < 40) {
                        targetX = 80 + Math.random() * (window.innerWidth - 160);
                        targetY = 80 + Math.random() * (window.innerHeight - 160);
                    }
                    const dx = targetX - posX;
                    const dy = targetY - posY;
                    posX += dx * 0.008;
                    posY += dy * 0.008;

                    if (Math.random() < 0.006) {
                        targetY = window.innerHeight - 100;
                        gull.style.animation = 'seagullSwoopDown 2.5s ease-in-out';
                        setTimeout(() => gull.style.animation = '', 2500);
                    }
                }

                posX = Math.max(40, Math.min(window.innerWidth - 80, posX));
                posY = Math.max(40, Math.min(window.innerHeight - 80, posY));

                gull.style.left = posX + 'px';
                gull.style.top = posY + 'px';

                requestAnimationFrame(updateSeagull);
            }

            updateSeagull();

            // ─────────────── Pale of Food logic ───────────────
            const foodPale = document.getElementById('dem-food-pale');
            if (foodPale) {
                const countdownEl = document.getElementById('seagull-pale-countdown');
                let remaining = parseInt(foodPale.dataset.remaining, 10) || 0;

                // Drop animation (stronger if fresh purchase)
                setTimeout(() => {
                    const targetY = window.innerHeight - 120;
                    const targetX = window.innerWidth * 0.78;
                    foodPale.style.transition = 'top 4.5s cubic-bezier(0.25, 0.1, 0.25, 1), left 4.5s ease-out, transform 4.5s ease-out';
                    foodPale.style.top = targetY + 'px';
                    foodPale.style.left = targetX + 'px';
                    foodPale.style.transform = 'translate(-50%, 0) scale(<?php echo $is_fresh_drop ? '1.15' : '1'; ?>)';
                }, <?php echo $is_fresh_drop ? '300' : '800'; ?>);

                // Live countdown
                function updateCountdown() {
                    if (remaining <= 0) {
                        foodPale.style.opacity = '0';
                        return;
                    }

                    const hrs = Math.floor(remaining / 3600);
                    const mins = Math.floor((remaining % 3600) / 60);
                    const secs = remaining % 60;

                    let display = `${hrs}h ${mins}m`;
                    if (hrs === 0) display = `${mins}m ${secs}s`;

                    if (countdownEl) countdownEl.textContent = display;

                    remaining--;
                }

                if (remaining > 0 && countdownEl) {
                    updateCountdown();
                    const timer = setInterval(updateCountdown, 1000);
                    setTimeout(() => clearInterval(timer), remaining * 1000 + 6000);
                }

                // Occasional "eating" animation only on fresh drop
                <?php if ($is_fresh_drop): ?>
                let eatAttempts = 0;
                const maxEats = 3 + Math.floor(Math.random() * 3);

                const eatInterval = setInterval(() => {
                    if (!foodPale || eatAttempts >= maxEats || remaining <= 0) {
                        clearInterval(eatInterval);
                        return;
                    }

                    const paleRect = foodPale.getBoundingClientRect();
                    targetX = paleRect.left + paleRect.width / 2 + (Math.random() - 0.5) * 60;
                    targetY = paleRect.top + paleRect.height / 2 + (Math.random() - 0.5) * 40;

                    gull.style.transform += ' scale(1.3)';
                    setTimeout(() => {
                        gull.style.transform = gull.style.transform.replace(' scale(1.3)', '');
                    }, 800);

                    eatAttempts++;
                }, 7000 + Math.random() * 12000);
                <?php endif; ?>
            }
        })();
        </script>
        <?php
    }
}