// The trees in Habits completed and the glass globe in Today's Target. --v (0 to 1) says how far they have grown, CSS moves it, and this draws them.
// Every leaf slowly turns into a blossom, so a better day is taller and more purple
const trees = (() => {
    const TALL = 206;
    const SHADES = 14;
    const SPRITE = 14;
    // Where the clusters of the crown sit and how big they are, compared to its width and height. The first three are at the back
    const CLUSTERS = [[-.3, .34, .24], [.3, .4, .24], [0, .56, .3], [-.37, .1, .2], [.38, .14, .2], [-.2, .62, .25], [.22, .68, .23], [0, .28, .26], [-.02, .86, .18]];
    const clamp = (x) => Math.min(1, Math.max(0, x));
    const soft = (x) => { x = clamp(x); return x * x * (3 - 2 * x); };
    const mix = (a, b, t) => `rgb(${a.map((x, i) => Math.round(x + (b[i] - x) * clamp(t))).join()})`;
    // The same day always gets the same tree
    const dice = (seed) => () => {
        seed = seed + 0x6D2B79F5 | 0;
        let t = Math.imul(seed ^ seed >>> 15, 1 | seed);
        t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t;
        return ((t ^ t >>> 14) >>> 0) / 4294967296;
    };

    function leaf(c, size, fill) {
        c.beginPath();
        c.moveTo(0, 0);
        c.bezierCurveTo(size * .2, size * -.42, size * .7, size * -.42, size, 0);
        c.bezierCurveTo(size * .65, size * .3, size * .2, size * .3, 0, 0);
        c.fillStyle = fill;
        c.fill();
    }

    // One leaf and one blossom in every shade, drawn once. Copying these is much faster than drawing each petal
    let sprites;
    let sharp;
    function prepare() {
        sharp = devicePixelRatio;
        // Finer than the screen, as the globe shows them larger
        const fine = sharp * 1.5;
        sprites = Object.assign(document.createElement('canvas'), { width: Math.ceil(SHADES * SPRITE * fine), height: Math.ceil(2 * SPRITE * fine) });
        const c = sprites.getContext('2d');
        c.scale(fine, fine);
        for (let i = 0; i < SHADES; i++) {
            const light = i / (SHADES - 1);
            c.save();
            c.translate((i + .5) * SPRITE, SPRITE / 2);
            c.save();
            c.translate(-6, 0);
            leaf(c, 12, mix([28, 66, 66], [140, 200, 170], light));
            c.restore();
            c.translate(0, SPRITE);
            const petal = c.createRadialGradient(0, 0, 0, 0, 0, 6.5);
            petal.addColorStop(0, mix([70, 34, 116], [196, 120, 232], light + .1));
            petal.addColorStop(1, mix([92, 58, 140], [246, 218, 255], light + .08));
            c.fillStyle = petal;
            for (let j = 0; j < 5; j++) {
                c.rotate(Math.PI * .4);
                c.beginPath();
                c.ellipse(0, -3.65, 2.35, 3, 0, 0, 7);
                c.fill();
            }
            c.fillStyle = mix([150, 100, 90], [255, 226, 150], light);
            c.beginPath();
            c.arc(0, 0, 1.3, 0, 7);
            c.fill();
            c.restore();
        }
    }

    const shapes = new Map();
    function shape(id, wide) {
        const key = `${id} ${Math.round(wide)}`;
        if (shapes.has(key)) return shapes.get(key);
        const r = dice(Number(id.replace(/\D/g, '')));
        const tree = { lean: (r() - .5) * 9, twist: r() > .5 ? 9 : -9, clusters: CLUSTERS.map(([x, y, s]) => [x + (r() - .5) * .05, y, s * (.92 + r() * .16)]), leaves: [] };
        tree.clusters.forEach(([, , s], cluster) => {
            for (let n = Math.round(190 * s * Math.min(1, .3 + wide / 110)); n > 0; n--) {
                const a = r() * 2 * Math.PI, d = Math.sqrt(r()), x = Math.cos(a) * d, y = Math.sin(a) * d, look = r();
                const light = .5 + x * .2 - y * .36 + (look - .5) * .34 - (cluster < 3 ? .28 : 0);
                tree.leaves.push({ cluster, x, y, look, light, shade: Math.round(clamp(light) * (SHADES - 1)), born: r() * .6, turn: r() * 2 * Math.PI });
            }
        });
        tree.leaves.sort((a, b) => (a.cluster > 2) - (b.cluster > 2) || a.light - b.light);
        shapes.set(key, tree);
        return tree;
    }

    // A bent branch that gets thinner
    function branch(c, x1, y1, x2, y2, w1, w2, bend) {
        const mx = (x1 + x2) / 2 + bend, my = (y1 + y2) / 2, w = (w1 + w2) / 2;
        const long = Math.hypot(x2 - x1, y2 - y1) || 1, nx = (y1 - y2) / long, ny = (x2 - x1) / long;
        c.beginPath();
        c.moveTo(x1 + nx * w1, y1 + ny * w1);
        c.quadraticCurveTo(mx + nx * w, my + ny * w, x2 + nx * w2, y2 + ny * w2);
        c.lineTo(x2 - nx * w2, y2 - ny * w2);
        c.quadraticCurveTo(mx - nx * w, my - ny * w, x1 - nx * w1, y1 - ny * w1);
        const bark = c.createLinearGradient(x1 - w1, 0, x1 + w1, 0);
        bark.addColorStop(0, '#1f1720');
        bark.addColorStop(.7, '#6e5560');
        bark.addColorStop(1, '#1f1720');
        c.fillStyle = bark;
        c.fill();
    }

    // Copies a leaf (row 0) or a blossom (row 1)
    function stamp(c, row, shade, size, turn, x, y) {
        const cos = Math.cos(turn) * size * sharp, sin = Math.sin(turn) * size * sharp, zoom = SPRITE * sharp * 1.5;
        c.setTransform(cos, sin, -sin, cos, x * sharp, y * sharp);
        c.drawImage(sprites, shade * zoom, row * zoom, zoom, zoom, SPRITE / -2, SPRITE / -2, SPRITE, SPRITE);
    }

    function resize(canvas, width, height) {
        if (canvas.width === Math.round(width * sharp) && canvas.height === Math.round(height * sharp)) return;
        Object.assign(canvas, { width: Math.round(width * sharp), height: Math.round(height * sharp) });
        Object.assign(canvas.style, { width: `${width}px`, height: `${height}px` });
    }

    // A glass globe. Blossoms drop in from above and fill it from the bottom. At rest, 28% shows exactly 28% of them
    const GLOBE = 200;
    const RADIUS = 88;
    let drops;
    const fills = new WeakMap();
    function globe(canvas, v) {
        if (!drops) {
            const r = dice(11);
            drops = [];
            for (let y = 8 - RADIUS; y < RADIUS - 3; y += 7.4) {
                const half = Math.sqrt(Math.max(0, (RADIUS - 7) ** 2 - y * y));
                for (let x = -half; x <= half; x += 9.2) {
                    const look = r(), px = x + (r() - .5) * 6, py = y + (r() - .5) * 5, edge = (px * px + py * py) / RADIUS ** 2;
                    const light = .62 - px / RADIUS * .16 - py / RADIUS * .2 - edge * .22 + (look - .5) * .42;
                    drops.push({ x: px, y: py, look, shade: Math.round(clamp(light) * (SHADES - 1)), size: .8 + r() * .47, turn: r() * 2 * Math.PI, rank: py + (look - .5) * 12 + Math.sin(px / 26 + 1) * 4 });
                }
            }
            // The lowest land first and lie in front
            drops.sort((a, b) => a.rank - b.rank).forEach((d, i) => { d.at = 1 - (i + 1) / drops.length; });
        }
        // Which part changes: from where it was to where it goes. Only those blossoms move
        const value = Number(getComputedStyle(canvas).getPropertyValue('--value')), was = fills.get(canvas);
        const from = was?.value === value ? was.from : was?.v ?? v;
        fills.set(canvas, { value, from, v });
        const low = Math.min(from, value), high = Math.max(from, value), part = high > low ? clamp((v - low) / (high - low)) : 1;
        resize(canvas, GLOBE, GLOBE);
        const c = canvas.getContext('2d'), middle = GLOBE / 2;
        const base = () => c.setTransform(sharp, 0, 0, sharp, middle * sharp, middle * sharp);
        const round = (r, fill) => { c.beginPath(); c.arc(0, 0, r, 0, 7); c.fillStyle = fill; c.fill(); };
        const shade = (x, y, r, ...stops) => { const g = c.createRadialGradient(x, y, r, 0, 0, RADIUS); stops.forEach(([at, color]) => g.addColorStop(at, color)); return g; };
        const shine = (r, from, to, width, light) => { c.beginPath(); c.arc(0, 0, r, Math.PI * from, Math.PI * to); c.lineWidth = width; c.strokeStyle = `rgba(255, 255, 255, ${light})`; c.stroke(); };
        c.setTransform(1, 0, 0, 1, 0, 0);
        c.clearRect(0, 0, canvas.width, canvas.height);
        // Its shadow on the water
        c.setTransform(sharp * .7, 0, 0, sharp * .09, middle * sharp, (middle + 91) * sharp);
        round(RADIUS, shade(0, 0, 0, [0, 'rgba(4, 36, 32, .5)'], [1, 'rgba(4, 36, 32, 0)']));
        base();
        round(RADIUS, shade(-20, -30, 10, [0, 'rgba(255, 255, 255, .1)'], [.75, 'rgba(6, 54, 48, .18)'], [1, 'rgba(255, 255, 255, .24)']));
        c.save();
        c.clip();
        for (const d of drops) {
            if (d.at >= high) continue;
            const t = d.at < low ? 1 : clamp((part * 1.3 - (d.at - low) / (high - low)) / .3);
            if (t) stamp(c, d.look > .87 ? 0 : 1, d.shade, d.size * Math.min(1, t * 2), d.turn + (1 - t) * 3, middle + d.x, middle + d.y - (1 - t) ** 2 * 60);
        }
        base();
        round(RADIUS, shade(-8, -14, RADIUS / 2, [0, 'rgba(20, 6, 40, 0)'], [.86, 'rgba(20, 6, 40, .26)'], [1, 'rgba(255, 255, 255, .2)']));
        c.restore();
        c.lineCap = 'round';
        shine(RADIUS, 0, 2, 1.6, .72);
        shine(RADIUS - 11, 1.1, 1.36, 6, .6);
        shine(RADIUS - 11, 1.42, 1.45, 5, .6);
        shine(RADIUS - 8, .1, .38, 3, .26);
    }

    function draw(canvas, v, column) {
        const wide = Math.min(78, column * .9 + 26), slim = Math.max(.55, wide / 78);
        const width = Math.ceil(wide * 1.2 + 24), height = TALL + 14;
        resize(canvas, width, height);
        const c = canvas.getContext('2d');
        const base = () => c.setTransform(sharp, 0, 0, sharp, width / 2 * sharp, (height - 4) * sharp);
        c.setTransform(1, 0, 0, 1, 0, 0);
        c.clearRect(0, 0, canvas.width, canvas.height);
        base();
        const h = v * TALL;
        // Two first leaves. They stay when nothing was done
        const seedling = 1 - soft((v - .06) * 9);
        if (seedling) {
            c.globalAlpha = seedling;
            branch(c, 0, 1, 0, -4 - h, 1.1, .8, 0);
            for (const [side, fill] of [[1, '#8fcbb0'], [-1, '#6cab95']]) {
                c.save();
                c.translate(0, -4 - h);
                c.scale(side, 1);
                c.rotate(-.35);
                leaf(c, 13 * slim, fill);
                c.restore();
            }
        }
        c.globalAlpha = soft((v - .03) * 9);
        if (!c.globalAlpha) return;
        const { lean, twist, clusters, leaves } = shape(canvas.closest('a').id, wide);
        const top = h * .4, side = wide * (.34 + .66 * v), thick = (1.3 + 3.6 * v) * slim, x0 = lean * v * slim;
        branch(c, 0, 2, x0, -top, thick, thick * .62, twist * v * slim);
        const at = clusters.map(([x, y, s]) => [x0 + x * side, -top - y * (h - top), s * side, s * (h - top) * .5]);
        for (const [x, y, , tall] of at) branch(c, x0 * .9, top * -.86, x, y + tall * .3, thick * .5, .5, (x - x0) * .25);
        const size = 7 * (.62 + .38 * v) * (.55 + .45 * slim) / 12;
        for (const l of leaves) {
            const out = soft((v - l.born) * 4);
            if (!out) continue;
            const [x, y, rx, ry] = at[l.cluster];
            const px = x + l.x * rx, py = Math.max(y + l.y * ry, 2 - h);
            // Opens bit by bit: a leaf shrinks away while its blossom grows
            const open = soft((v * v * 1.18 - l.look) * 5);
            const big = size * (.72 + l.look * .5) * out;
            const put = (row, k) => stamp(c, row, l.shade, k, l.turn, width / 2 + px, height - 4 + py);
            if (open < 1) put(0, big * (1 - open));
            if (open) put(1, big * 1.25 * open);
        }
    }

    // Draws only the trees in view that changed, and stops when all have finished growing.
    // Reads all of them before drawing, or the browser works out the page's styles again for every tree
    const drawn = new WeakMap();
    let next = 0;
    function frame() {
        next = 0;
        if (sharp !== devicePixelRatio) prepare();
        const reel = document.querySelector('.garden .reel')?.getBoundingClientRect();
        const seen = (tree) => { const { left, right } = tree.parentElement.getBoundingClientRect(); return tree.matches('.ring') || (right > reel.left - 40 && left < reel.right + 40); };
        const all = [...document.querySelectorAll('.garden .tree, .ring')].filter(seen).map((tree) => [tree.firstElementChild, Number(getComputedStyle(tree).getPropertyValue('--v')), tree.parentElement.clientWidth]);
        for (const [canvas, v, column] of all) {
            const now = `${v} ${column} ${sharp}`;
            // Nothing to draw on while the garden is closed
            if (!column || drawn.get(canvas) === now) continue;
            drawn.set(canvas, now);
            (canvas.parentElement.matches('.ring') ? globe : draw)(canvas, v, column);
        }
        if (all.some(([canvas]) => canvas.parentElement.getAnimations().some((move) => move.transitionProperty === '--v'))) wake();
        else document.body.classList.remove('growing');
    }
    const wake = () => { next ||= requestAnimationFrame(frame); };
    addEventListener('resize', wake);
    return wake;
})();
