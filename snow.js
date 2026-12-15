document.addEventListener("DOMContentLoaded", function () {

    // If settings missing, stop
    if (typeof chrisnSettings === "undefined") return;

    let shortcodeSettings = {};
    let shortcodeMarker = document.querySelector(".chrisn-shortcode-marker");

    // Only check shortcode if shortcode-only mode is ON
    if (chrisnSettings.shortcodeOnly === 1) {
        if (!shortcodeMarker) {
            // shortcode-only mode requires shortcode
            return;
        }

        // Read shortcode attributes safely
        let json = shortcodeMarker.getAttribute("data-chrisn-atts");
        try {
            shortcodeSettings = JSON.parse(json);
        } catch (e) {
            shortcodeSettings = {};
        }
    }

    // December-only client check
    if (chrisnSettings.decemberOnly === 1) {
        let now = new Date();
        let month = now.getMonth() + 1; // JS months = 1-12
        let day = now.getDate();

        if (!(month === 12 && day >= 1 && day <= 31)) {
            return; // ❌ outside December → stop snowfall
        }
    }

    // Read final values (shortcode overrides global)
    const flakesPerSecond = parseInt(shortcodeSettings.flakes || chrisnSettings.flakesPerSecond, 10);
    const speedMin       = parseInt(shortcodeSettings.speed_min || chrisnSettings.speedMin, 10);
    const speedMax       = parseInt(shortcodeSettings.speed_max || chrisnSettings.speedMax, 10);
    const color          = shortcodeSettings.color || chrisnSettings.color;

    if (!flakesPerSecond || flakesPerSecond <= 0) return;

    // Create container
    const snowContainer = document.createElement("div");
    snowContainer.classList.add("snow-container");
    document.body.appendChild(snowContainer);

    function randomBetween(min, max) {
        return Math.random() * (max - min) + min;
    }

    function createSnowflake() {
        const flake = document.createElement("div");
        flake.classList.add("snowflake");

        // Simple SVG flake
        flake.innerHTML = '<svg width="20" height="20" fill="' + color + '" viewBox="0 0 24 24"><path d="M12 2l2 5 5 2-5 2-2 5-2-5-5-2 5-2z"/></svg>';

        flake.style.left = Math.random() * 100 + "vw";
        const duration = randomBetween(speedMin, speedMax);
        flake.style.animationDuration = duration + "s";

        snowContainer.appendChild(flake);

        setTimeout(() => flake.remove(), duration * 1000 + 500);
    }

    const interval = Math.max(40, 1000 / flakesPerSecond);
    setInterval(createSnowflake, interval);
});
