<?php
if (!defined('ABSPATH')) {
    exit;
}

class DEM_Jellybean_Rain {

    public function __construct() {
        add_action('wp_footer', [$this, 'render_rain']);
    }

    public function render_rain() {
        if (!get_transient('dem_jellybean_active')) {
            return;
        }

        $duration = intval(get_option('dem_jellybean_duration', 60)) * 1000; // ms
        $summoner = esc_js(get_transient('dem_jellybean_summoner', 'Someone'));
        $endTime = time() * 1000 + $duration;

        // Use activation time for stacking order (fallback to now if missing)
        $activated_at = get_transient('dem_jellybean_activated_at') ?: time();

        ?>
        <!-- Top Banner with close button -->
        <div class="dem-event-banner" id="dem-jellybean-banner" data-activated-at="<?php echo esc_attr($activated_at); ?>">
            <button class="dem-banner-close" aria-label="Close jellybean rain banner">×</button>
            Jellybean Downpour has been activated by <?php echo $summoner; ?> —
            expires in <span id="dem-jellybean-timer"></span>
        </div>

        <div id="dem-jellybean-rain-container"></div>

        <style>
        .dem-event-banner {
            position: relative; /* for absolute close button */
            position: fixed;
            left: 0;
            width: 100%;
            background: #ffdd57;
            color: #000;
            text-align: center;
            font-weight: bold;
            padding: 10px 50px 10px 10px; /* right padding for × button */
            z-index: 100000;
            font-family: sans-serif;
            box-sizing: border-box;
            transition: all 0.4s ease-out;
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
            pointer-events: none;
        }

        #dem-jellybean-rain-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
            z-index: 99999;
        }

        .dem-jellybean {
            position: absolute;
            border-radius: 50% / 60%;
            pointer-events: none;
            will-change: transform;
            z-index: 99999;
        }

        /* Mobile adjustments */
        @media (max-width: 620px) {
            .dem-event-banner {
                padding: 8px 45px 8px 8px;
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
            .dem-event-banner {
                padding: 6px 40px 6px 6px;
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

        <script>
        document.addEventListener("DOMContentLoaded", function() {
            const banner = document.getElementById("dem-jellybean-banner");
            const container = document.getElementById("dem-jellybean-rain-container");
            const timerEl = document.getElementById("dem-jellybean-timer");

            // Close button handling
            const closeBtn = banner.querySelector('.dem-banner-close');
            if (closeBtn) {
                const key = 'closed-' + (banner.id || 'jellybean-banner');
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

            // Countdown Timer
            const duration = <?php echo $duration; ?>;
            const endTime = <?php echo $endTime; ?>;
            function updateTimer() {
                const remainingMs = endTime - Date.now();
                if (remainingMs <= 0) {
                    timerEl.innerText = "0h 0m";
                    banner.classList.add('hidden');
                    setTimeout(updatePositions, 450);
                    return;
                }
                const hrs = Math.floor(remainingMs / 3600000);
                const mins = Math.floor((remainingMs % 3600000) / 60000);
                timerEl.innerText = `${hrs}h ${mins}m`;
                requestAnimationFrame(updateTimer);
            }
            updateTimer();

            // Jellybean rain logic (unchanged except final cleanup calls updatePositions)
            const colors = ["#ff3b3b","#ff9f1c","#2ec4b6","#8338ec","#ff006e","#3a86ff"];
            const beans = [];
            const beanPool = [];
            const MAX_BEANS = 250;
            const SPAWN_RATE = 6;
            const WIND_CHANGE_INTERVAL = 4000;
            let wind = 0;

            function changeWind() {
                wind = (Math.random()-0.5)*2;
                setTimeout(changeWind, Math.random()*2000 + WIND_CHANGE_INTERVAL);
            }
            changeWind();

            function createBean() {
                if(beans.length >= MAX_BEANS) return;
                let bean;
                if(beanPool.length > 0){
                    bean = beanPool.pop();
                    bean.style.display = "block";
                } else {
                    bean = document.createElement("div");
                    bean.className = "dem-jellybean";
                    container.appendChild(bean);
                }
                const width = Math.random()*6 + 10;
                const height = Math.random()*6 + 14;
                bean.style.width = width + "px";
                bean.style.height = height + "px";
                bean.style.background = colors[Math.floor(Math.random()*colors.length)];
                bean.x = Math.random() * (window.innerWidth - width);
                bean.y = -height;
                bean.vx = 0;
                bean.vy = Math.random()*3 + 4;
                bean.width = width;
                bean.height = height;
                bean.angle = Math.random()*360;
                bean.rotationSpeed = (Math.random()-0.5)*4;
                bean.wobbleOffset = Math.random()*Math.PI*2;
                bean.wobbleAmplitude = Math.random()*4 + 2;
                bean.bounceFactor = 0.6 + Math.random()*0.2;
                beans.push(bean);
            }

            function update() {
                for(let i = 0; i < SPAWN_RATE; i++){
                    createBean();
                }
                beans.forEach((bean, index) => {
                    bean.vx += wind * 0.05;
                    bean.x += bean.vx;
                    bean.y += bean.vy;
                    if(bean.y + bean.height > window.innerHeight){
                        bean.y = window.innerHeight - bean.height;
                        bean.vy *= -bean.bounceFactor;
                    }
                    const wobble = Math.sin(bean.wobbleOffset + bean.y/20) * bean.wobbleAmplitude;
                    bean.angle += bean.rotationSpeed;
                    bean.style.transform = `translate(${bean.x + wobble}px, ${bean.y}px) rotate(${bean.angle}deg)`;
                    if(bean.y < -50 || (Math.abs(bean.vy) < 0.2 && bean.y + bean.height >= window.innerHeight)){
                        bean.style.display = "none";
                        beans.splice(index, 1);
                        beanPool.push(bean);
                    }
                });
                requestAnimationFrame(update);
            }
            update();

            // Drain on expire
            setTimeout(() => {
                const drainAll = setInterval(() => {
                    if(beans.length === 0){
                        clearInterval(drainAll);
                        container.remove();
                        banner.classList.add('hidden');
                        setTimeout(updatePositions, 450); // ensure no gap after full cleanup
                    } else {
                        beans.forEach((bean) => {
                            bean.vy += 1;
                        });
                    }
                }, 50);
            }, duration);
        });

        // Global stacking (called from fireworks or here as fallback)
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

        // Initial stack with delay
        setTimeout(() => {
            requestAnimationFrame(updatePositions);
            setTimeout(updatePositions, 800);
        }, 200);
        </script>
        <?php
    }
}