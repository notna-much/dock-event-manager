document.addEventListener("DOMContentLoaded", function () {
    const container = document.getElementById("dock-fireworks-container");
    if (!container) return;

    /* ----------------------------------------------------
       CONFIG
    ---------------------------------------------------- */
    const SHOW_MIN_DURATION = 45000; // 45s
    const SHOW_MAX_DURATION = 60000; // 60s
    const FINALE_DURATION   = 11000; // ~11s
    const MAX_ACTIVE_NORMAL = 5;     // 4–6 during main show
    const MAX_ACTIVE_FINALE = 10;    // finale spike
    const LINGER_SPARKLES_MS = 2000; // lingering sparkles after finale

    let activeFireworks = 0;
    let showEnded = false;
    let inFinale = false;

    const colors = [
        "#ff4d4d", "#ff6b6b", "#ff9f1c", "#ffb347",
        "#ffe066", "#f9f871", "#70e000", "#38b000",
        "#38bdf8", "#0ea5e9", "#5a4ff3", "#7c3aed",
        "#ff66c4", "#ff914d", "#ff4b9f", "#f97316",
        "#22c55e", "#a855f7", "#eab308", "#facc15"
    ];

    function rand(min, max) {
        return Math.random() * (max - min) + min;
    }

    function choice(arr) {
        return arr[Math.floor(Math.random() * arr.length)];
    }

    function randomColor() {
        return choice(colors);
    }

    /* ----------------------------------------------------
       SPARKLES
    ---------------------------------------------------- */
    function createSparkle(x, y, baseColor, life = 900, size = 1) {
        const s = document.createElement("div");
        s.className = "toon-sparkle";
        s.style.left = x + "%";
        s.style.top = y + "%";
        s.style.setProperty("--sparkle-color", baseColor);
        s.style.setProperty("--sparkle-size", size.toString());
        s.style.transform = `translate(-50%, -50%) scale(${size}) rotate(${rand(0, 360)}deg)`;

        const driftX = rand(-8, 8);
        const driftY = rand(-10, -2);

        s.style.setProperty("--sparkle-dx", driftX + "px");
        s.style.setProperty("--sparkle-dy", driftY + "px");
        s.style.setProperty("--sparkle-life", life + "ms");

        container.appendChild(s);

        setTimeout(() => {
            s.remove();
        }, life + 200);
    }

    /* ----------------------------------------------------
       BURSTS
    ---------------------------------------------------- */
    function createBurst(x, y, size, isFinale) {
        const burst = document.createElement("div");
        burst.className = "toon-burst";
        const color = randomColor();

        burst.style.left = x + "%";
        burst.style.top = y + "%";
        burst.style.setProperty("--burst-color", color);
        burst.style.setProperty("--burst-size", size.toString());

        // random shape type
        const shapeType = choice(["star", "flower", "circle"]);
        burst.classList.add("burst-" + shapeType);

        // multi-ring
        const outer = document.createElement("div");
        outer.className = "burst-ring outer-ring";

        const inner = document.createElement("div");
        inner.className = "burst-ring inner-ring";

        const core = document.createElement("div");
        core.className = "burst-core";

        burst.appendChild(outer);
        burst.appendChild(inner);
        burst.appendChild(core);

        // optional shockwave for finale
        if (isFinale) {
            const shock = document.createElement("div");
            shock.className = "burst-shockwave";
            burst.appendChild(shock);
        }

        container.appendChild(burst);

        // spawn sparkles
        const sparkleCount = isFinale ? rand(18, 28) : rand(10, 18);
        for (let i = 0; i < sparkleCount; i++) {
            const angle = rand(0, Math.PI * 2);
            const radius = rand(4, 14) * size;
            const sx = x + Math.cos(angle) * (radius / 2);
            const sy = y + Math.sin(angle) * (radius / 2);
            const sparkleSize = rand(0.6, 1.4) * size;
            const life = rand(700, 1300);
            createSparkle(sx, sy, color, life, sparkleSize);
        }

        const lifeTime = isFinale ? 1600 : 1300;
        setTimeout(() => {
            burst.remove();
        }, lifeTime);
    }

    /* ----------------------------------------------------
       LAUNCHES
    ---------------------------------------------------- */
    function launchFirework(isFinale = false) {
        if (showEnded) return;

        const maxActive = isFinale ? MAX_ACTIVE_FINALE : MAX_ACTIVE_NORMAL;
        if (activeFireworks >= maxActive) return;

        activeFireworks++;

        const launch = document.createElement("div");
        launch.className = "toon-launch";
        const color = randomColor();

        const startX = rand(10, 90);
        const endX = startX + rand(-8, 8);
        const endY = rand(12, 35); // upper sky

        launch.style.setProperty("--launch-color", color);
        launch.style.setProperty("--launch-start-x", startX + "%");
        launch.style.setProperty("--launch-end-x", endX + "%");
        launch.style.setProperty("--launch-end-y", endY + "%");

        container.appendChild(launch);

        // occasional trail sparkles
        const trailSparkles = isFinale ? 6 : 3;
        for (let i = 0; i < trailSparkles; i++) {
            const t = i / trailSparkles;
            const sx = startX + (endX - startX) * t + rand(-1.5, 1.5);
            const sy = 100 - (100 - endY) * t + rand(-2, 2);
            const life = rand(500, 900);
            const size = rand(0.5, 1.0);
            setTimeout(() => {
                createSparkle(sx, sy, color, life, size);
            }, t * 600);
        }

        const travelTime = isFinale ? 650 : rand(700, 900);

        setTimeout(() => {
            launch.remove();
            const burstSize = isFinale ? rand(1.2, 1.8) : rand(0.8, 1.4);
            createBurst(endX, endY, burstSize, isFinale);
            activeFireworks--;
        }, travelTime);
    }

    /* ----------------------------------------------------
       SHOW TIMING
    ---------------------------------------------------- */
    const showDuration = rand(SHOW_MIN_DURATION, SHOW_MAX_DURATION);
    const finaleStartTime = showDuration - FINALE_DURATION;
    const startTime = performance.now();

    function scheduleNormalShow() {
        if (showEnded || inFinale) return;

        const now = performance.now();
        const elapsed = now - startTime;

        if (elapsed >= finaleStartTime) {
            inFinale = true;
            scheduleFinale();
            return;
        }

        launchFirework(false);

        const delay = rand(450, 900);
        setTimeout(scheduleNormalShow, delay);
    }

    function scheduleFinale() {
        if (showEnded) return;

        const now = performance.now();
        const elapsed = now - startTime;

        if (elapsed >= showDuration) {
            endShow();
            return;
        }

        // finale: rapid launches
        const burstsThisTick = Math.floor(rand(2, 4));
        for (let i = 0; i < burstsThisTick; i++) {
            setTimeout(() => launchFirework(true), i * rand(60, 120));
        }

        const delay = rand(200, 320);
        setTimeout(scheduleFinale, delay);
    }

    function endShow() {
        showEnded = true;

        // allow lingering sparkles
        setTimeout(() => {
            // optional: clean up container if you ever want to
            // container.innerHTML = "";
        }, LINGER_SPARKLES_MS);
    }

    // start the show
    scheduleNormalShow();
});