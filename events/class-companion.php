<?php
if (!defined('ABSPATH')) exit;

class DEM_Companion {

    public function __construct() {
        add_action('wp_footer', [$this, 'render_companions']);
    }

    public function render_companions() {
        if (!is_user_logged_in()) return;

        $user_id = get_current_user_id();

        $expires = get_user_meta($user_id, 'dem_crab_expires', true);
        if (!$expires || time() > $expires) return;

        // Crab name
        $crab_name = get_user_meta($user_id, 'dem_crab_name', true) ?: 'Emily';

        // Color stage based on total fed pales
        $total_fed = (int) get_user_meta($user_id, 'dem_crab_total_fed_pales', true);
        $shell_colors = get_option('dem_companion_shell_colors', ['#FF0000', '#0000FF', '#00FF00', '#FFD700']);
        $thresholds   = get_option('dem_companion_purchase_thresholds', [2, 5, 8]);

        $stage = 0;
        foreach ($thresholds as $i => $thresh) {
            if ($total_fed > $thresh) {
                $stage = $i + 1;
            } else {
                break;
            }
        }
        $shell_color = $shell_colors[$stage] ?? '#FF0000';

        // Debug comment (visible in page source)
        echo "<!-- DEBUG: total_fed = $total_fed | stage = $stage | shell_color = $shell_color -->";

        ?>
        <div id="dem-crab-companion" title="Hi, I'm <?php echo esc_attr($crab_name); ?>! 🦀"
             class="crab-tinted" data-color="<?php echo esc_attr($shell_color); ?>">
            🦀
        </div>

        <div id="crab-name-label" style="position: fixed; z-index: 9996; pointer-events: none; 
             color: #fff; text-shadow: 1px 1px 3px #000; font-family: 'Comic Sans MS', cursive, sans-serif; 
             font-size: 14px; white-space: nowrap; transition: left 0.4s ease-out, top 0.4s ease-out;">
            <?php echo esc_html($crab_name); ?>
        </div>

        <?php
        // Pale of Food — show whenever bonus is active
        $bonus_expires = (int) get_user_meta($user_id, 'dem_food_bonus_expires', true);
        $bonus_hours   = (int) get_user_meta($user_id, 'dem_food_bonus_hours', true);

        if ($bonus_expires > time() && $bonus_hours > 0) {
            $remaining_seconds = $bonus_expires - time();
            ?>
            <div id="dem-food-pale" 
                 data-remaining="<?php echo esc_attr($remaining_seconds); ?>" 
                 style="position: fixed; left: 50%; top: -120px; z-index: 9995; pointer-events: none; transition: opacity 1.5s ease-out;">
                <div style="position: relative; display: inline-block;">
                    <img src="<?php echo esc_url(DEM_URL . 'events/fishbarrel.png'); ?>" 
                         alt="Pale of Food" 
                         style="width: 70px; height: auto; display: block;">
                    <div id="crab-pale-countdown" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); 
                                font-size: 18px; font-weight: bold; color: #fff; text-shadow: 2px 2px 4px #000; 
                                text-align: center; min-width: 90px; padding: 4px 8px; white-space: nowrap; opacity: 0.9;">
                        <!-- Filled by JS -->
                    </div>
                </div>
            </div>
            <?php
        }
        ?>

        <style>
        #dem-crab-companion {
            position: fixed;
            width: 50px;
            height: 50px;
            font-size: 64px;
            z-index: 9997;
            pointer-events: auto;
            cursor: pointer;
            user-select: none;
            transition: transform 0.6s ease-out, left 0.6s ease-out, top 0.6s ease-out;
            will-change: transform, left, top;
            animation: crabIdleBounce 7s infinite;
            line-height: 1;
        }

        @keyframes crabIdleBounce {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-10px) scale(1.06); }
        }

        /* ... your other keyframes ... */
        </style>

        <script>
(function() {
    const crab = document.getElementById('dem-crab-companion');
    if (!crab) return;

    // Start position — start near bottom-right
    let posX = window.innerWidth - 120;
    let posY = window.innerHeight - 120;
    let prevX = posX;
    let prevY = posY;
    let mouseX = posX;
    let mouseY = posY;
    let attached = false;
    let lastHungryTime = Date.now() - 15000;
    let currentRotation = 0;
    let targetRotation = 0;

    crab.style.left = posX + 'px';
    crab.style.top  = posY + 'px';

    document.addEventListener('mousemove', e => {
        mouseX = e.clientX;
        mouseY = e.clientY;
    });

    // Wave on hover / tap
    const waveAnim = () => {
        crab.style.animation = 'crabWave 1.4s ease-in-out';
        setTimeout(() => crab.style.animation = '', 1400);
    };
    crab.addEventListener('mouseenter', waveAnim);
    crab.addEventListener('click', waveAnim);

    function updateCrab() {
        const now = Date.now();
        const timeSinceHungry = now - lastHungryTime;

        // Hungry trigger
        if (timeSinceHungry > 18000 + Math.random() * 22000) {
            lastHungryTime = now;
            targetX = mouseX;
            targetY = mouseY;
        }

        let dx = 0;
        let dy = 0;

        if (attached) {
            dx = mouseX - posX;
            dy = mouseY - posY;
            posX = mouseX - 35;
            posY = mouseY - 35;

            // Shake-off
            if (Math.abs(event?.movementX || 0) + Math.abs(event?.movementY || 0) > 60) {
                attached = false;
                crab.style.animation = 'crabFlung 1.2s forwards';
                setTimeout(() => crab.style.animation = '', 1200);
            }
        } else {
            // Idle roaming or hungry snap
            let targetX = posX;
            let targetY = posY;

            if (timeSinceHungry < 8000) { // recently hungry → snap to mouse
                targetX = mouseX;
                targetY = mouseY;
            } else {
                // Random destination if idle too long
                if (Math.hypot(posX - prevX, posY - prevY) < 20) {
                    // Strong bottom-right bias: 60–100% of width/height
                    targetX = window.innerWidth * (0.58 + Math.random() * 0.42);
                    targetY = window.innerHeight * (0.58 + Math.random() * 0.42);
                }
            }

            dx = targetX - posX;
            dy = targetY - posY;

            posX += dx * 0.045;
            posY += dy * 0.045;
        }

        // Keep on screen
        posX = Math.max(40, Math.min(window.innerWidth - 80, posX));
        posY = Math.max(40, Math.min(window.innerHeight - 80, posY));

        // Calculate direction from previous position to current
        const moveDX = posX - prevX;
        const moveDY = posY - prevY;
        prevX = posX;
        prevY = posY;

        if (Math.hypot(moveDX, moveDY) > 0.5) {
            targetRotation = Math.atan2(moveDY, moveDX) * 180 / Math.PI + 90;
        }

        let angleDiff = targetRotation - currentRotation;
        angleDiff = ((angleDiff + 180) % 360) - 180;
        currentRotation += angleDiff * 0.18;

        crab.style.left = posX + 'px';
        crab.style.top = posY + 'px';
        crab.style.transform = `translate(-50%, -50%) rotate(${currentRotation}deg)`;

        requestAnimationFrame(updateCrab);
    }

    updateCrab();

    // ─────────────── Pale of Food countdown ───────────────
    const pale = document.getElementById('dem-food-pale');
    if (pale) {
        const countdownEl = document.getElementById('crab-pale-countdown');
        let remaining = parseInt(pale.dataset.remaining, 10) || 0;

        // Drop animation
        setTimeout(() => {
            const bottomMargin = 100;
            const rightMargin  = 100;
            const targetY = window.innerHeight - bottomMargin;
            const targetX = window.innerWidth - rightMargin - 35;

            pale.style.transition = 'top 4.8s cubic-bezier(0.22, 0.61, 0.36, 1), left 4.8s ease-out';
            pale.style.top  = targetY + 'px';
            pale.style.left = targetX + 'px';
        }, 600);

        // Live countdown
        function updatePaleCountdown() {
            if (remaining <= 0) {
                pale.style.opacity = '0';
                pale.style.transition += ', opacity 2s ease-out';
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
            updatePaleCountdown();
            const timer = setInterval(updatePaleCountdown, 1000);
            setTimeout(() => clearInterval(timer), remaining * 1000 + 5000);
        }

        // Gentle sway
        setInterval(() => {
            if (pale.style.opacity !== '0') {
                const sway = Math.sin(Date.now() / 3000) * 2;
                pale.style.transform = `translateY(${sway}px)`;
            }
        }, 100);
    }

    // Apply hue-rotate tint to match admin color
    if (crab) {
        let hex = crab.dataset.color || '#FF0000';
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

        crab.style.filter = `hue-rotate(${hue}deg) saturate(1.7) brightness(1.2)`;
    }
})();
</script>
        <?php
    }
}