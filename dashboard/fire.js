// The fire along the edge of the streak box: one body of flames made from moving noise, bigger at every level
(() => {
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    // How high it climbs the sides and how high it burns along the bottom, in pixels, and its sparks
    const LEVELS = [[46, 0, 0], [80, 10, 3], [112, 13, 6], [144, 15, 10], [176, 16, 14], [206, 17, 18], [236, 18, 24]];
    const CORES = ['ffffff', 'fff0a8', 'ffd84a', 'ffb938', 'ffc65c', 'e6fdff', 'fff3c4'];
    // Flames stay below this and close to the sides, so they never reach the progress bar or the text
    const BOTTOM = 33;
    const FINE = 1.5;
    const cells = Float32Array.from({ length: 65536 }, Math.random);
    const noise = (x, y) => {
        const i = Math.floor(x), j = Math.floor(y);
        let u = x - i, v = y - j;
        u *= u * (3 - 2 * u);
        v *= v * (3 - 2 * v);
        const a = cells[(j & 255) << 8 | i & 255], b = cells[(j & 255) << 8 | i + 1 & 255];
        const c = cells[(j + 1 & 255) << 8 | i & 255], d = cells[(j + 1 & 255) << 8 | i + 1 & 255];
        return a + (b - a) * u + (c - a + (a - b - c + d) * u) * v;
    };
    // Rises to a sharp point, like the tip of a flame
    const tongue = (x, y) => (1 - Math.abs(noise(x, y) * 2 - 1)) ** 1.4;
    const mix = (a, b, t) => a.map((c, i) => c + (b[i] - c) * t);

    // From the thin tips to the hot core, in the colours of the level
    function palette(canvas) {
        const css = getComputedStyle(canvas);
        const rgb = (hex) => hex.match(/\w\w/g).map((c) => parseInt(c, 16));
        const [light, mid, low] = ['light', 'mid', 'low'].map((name) => rgb(css.getPropertyValue(`--${name}`)));
        const core = rgb(CORES[canvas.dataset.level]);
        const stops = [[0, [...mix(low, mid, .7), 0]], [.1, [...mix(low, mid, .75), 110]], [.26, [...mix(low, mid, .9), 225]], [.46, [...mid, 250]], [.66, [...mix(mid, light, .6), 255]], [.84, [...mix(light, core, .5), 255]], [1, [...core, 255]]];
        const colours = new Uint8ClampedArray(1024);
        for (let i = 0; i < 256; i++) {
            const next = Math.max(1, stops.findIndex(([at]) => at >= i / 255));
            const [from, a] = stops[next - 1], [to, b] = stops[next];
            colours.set(mix(a, b, (i / 255 - from) / (to - from)), i * 4);
        }
        return { colours, spark: `rgb(${mid})` };
    }

    function draw(canvas, time) {
        const wide = canvas.clientWidth, high = canvas.clientHeight;
        if (!wide) return;
        // Smaller than the box: plenty for something this soft, and half the work
        const w = Math.ceil(wide / FINE), h = Math.ceil(high / FINE);
        if (canvas.width !== w || canvas.height !== h) Object.assign(canvas, { width: w, height: h });
        canvas.fire ??= palette(canvas);
        const { colours, spark } = canvas.fire;
        const [side, low, sparks] = LEVELS[canvas.dataset.level];
        const pen = canvas.getContext('2d');
        const strip = Math.min(36, wide * .13);
        const picture = pen.createImageData(w, h);
        for (let row = 0; row < h; row++) {
            const y = (h - row) * FINE;
            for (let col = 0; col < w; col++) {
                const x = col * FINE;
                const edge = Math.min(x, wide - x);
                if (edge > strip && y > BOTTOM) continue;
                const near = Math.max(0, 1 - edge / (strip + 3));
                const top = low * (.5 + .8 * noise(x / 42 + 90, time * .7)) * (1 + Math.max(0, 1 - edge / 110) * .35) + (side - low) * near ** 1.55;
                if (top < 1) continue;
                // The higher, the more the air bends it
                const sway = (noise(x / 40 + 7, y / 52 - time * 1.2) - .5) * Math.min(34, y * 1.1) + (noise(x / 13, y / 20 - time * 2.4) - .5) * Math.min(9, y * .3);
                // Two rows of pointed tongues, a tall one behind and a low bright one in front
                const back = y / (top * (.42 + .95 * tongue((x + sway) / 18, time * .9)));
                const front = y / (top * (.34 + .7 * tongue((x + sway * .8) / 12 + 50, time * 1.3)));
                const streak = (noise((x + sway) / 4.5, y / 34 - time * 2.6) - .5) * (.3 + .7 * Math.min(1, y / 45));
                let heat = Math.max(.62 * (1 - back), 1.05 * (1 - front)) * (1 + streak * .9) + streak * .12 * Math.min(1, back);
                // Fades out before the progress bar and the text
                if (edge > strip - 12 && y > BOTTOM - 12) heat -= Math.min((edge - strip + 12) / 12, (y - BOTTOM + 12) / 12);
                if (heat <= 0) continue;
                const from = Math.min(255, heat * 255 | 0) * 4, to = (row * w + col) * 4;
                for (let i = 0; i < 4; i++) picture.data[to + i] = colours[from + i];
            }
        }
        pen.putImageData(picture, 0, 0);
        pen.fillStyle = spark;
        for (let k = 0; k < sparks; k++) {
            const life = (time * (.16 + cells[k] * .14) + cells[k + 99]) % 1;
            const away = 5 + cells[k + 199] * 24 + Math.sin(time * 2 + k) * 4;
            pen.globalAlpha = Math.min(1, life * 6) * (1 - life);
            pen.beginPath();
            pen.arc((k % 2 ? away : wide - away) / FINE, h - (30 + life * (side + 40)) / FINE, .6 + cells[k + 299] * .8, 0, 7);
            pen.fill();
        }
        pen.globalAlpha = 1;
    }

    // About 30 pictures a second. The box is looked up each time, because saving replaces it
    let last = -99;
    function burn(now) {
        if (now - last > (calm ? 500 : 30) && !document.body.matches('.leaving, .growing')) {
            last = now;
            for (const canvas of document.querySelectorAll('canvas.flames')) {
                const { top, bottom } = canvas.getBoundingClientRect();
                if (bottom > 0 && top < innerHeight) draw(canvas, calm ? 9 : now / 1000 + 9);
            }
        }
        requestAnimationFrame(burn);
    }
    requestAnimationFrame(burn);
})();
