// The trees in Habits completed and the wreath in Today's Target. --v (0 to 1) says how far they have grown, CSS moves it, and this draws them.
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
        // Finer than the screen, as the wreath shows them larger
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

    // A ring of thin twigs. Leaves come out clockwise from the top, and blossoms open behind them
    const WREATH = 200;
    const RADIUS = 74;
    let sprigs;
    function wreath(canvas, v) {
        if (!sprigs) {
            const r = dice(7);
            sprigs = Array.from({ length: 380 }, (_, i) => {
                const away = (r() + r() + r() - 1.5) * 21, at = (i + r()) / 380, look = r();
                return { at, away, look, size: .62 + r() * .5, turn: r() * 2 * Math.PI, light: .5 - Math.cos(at * 2 * Math.PI) * -.2 + away * .012 + (look - .5) * .4 };
            }).sort((a, b) => a.light - b.light);
        }
        resize(canvas, WREATH, WREATH);
        const c = canvas.getContext('2d'), middle = WREATH / 2;
        c.setTransform(1, 0, 0, 1, 0, 0);
        c.clearRect(0, 0, canvas.width, canvas.height);
        c.setTransform(sharp, 0, 0, sharp, middle * sharp, middle * sharp);
        for (const [color, wave, phase, thick] of [['#3b2c38', 3, 0, 3.4], ['#6e5560', 3.4, 2.1, 2.4], ['#957a86', 3, 4.2, 1.3]]) {
            c.beginPath();
            for (let i = 0; i <= 120; i++) {
                const a = i / 60 * Math.PI, d = RADIUS + Math.sin(a * 7 + phase) * wave;
                c.lineTo(Math.sin(a) * d, -Math.cos(a) * d);
            }
            c.strokeStyle = color;
            c.lineWidth = thick;
            c.stroke();
        }
        for (const l of sprigs) {
            // The start and the end meet at the top once everything is done
            const past = v * 1.12 - l.at, out = soft(past * 14);
            if (!out || !v) continue;
            const a = l.at * 2 * Math.PI, d = RADIUS + l.away * out;
            const open = l.look > .8 ? 0 : soft((past - .035 - l.look * .05) * 16);
            const put = (row, k) => stamp(c, row, Math.round(clamp(l.light) * (SHADES - 1)), k, l.turn, middle + Math.sin(a) * d, middle - Math.cos(a) * d);
            if (open < 1) put(0, l.size * out * (1 - open));
            if (open) put(1, l.size * 1.2 * open);
        }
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
        const reel = document.querySelector('.reel')?.getBoundingClientRect();
        const seen = (tree) => { const { left, right } = tree.parentElement.getBoundingClientRect(); return tree.matches('.ring') || (right > reel.left - 40 && left < reel.right + 40); };
        const all = [...document.querySelectorAll('.garden .tree, .ring')].filter(seen).map((tree) => [tree.firstElementChild, Number(getComputedStyle(tree).getPropertyValue('--v')), tree.parentElement.clientWidth]);
        for (const [canvas, v, column] of all) {
            const now = `${v} ${column} ${sharp}`;
            // Nothing to draw on while the garden is closed
            if (!column || drawn.get(canvas) === now) continue;
            drawn.set(canvas, now);
            (canvas.parentElement.matches('.ring') ? wreath : draw)(canvas, v, column);
        }
        if (all.some(([canvas]) => canvas.parentElement.getAnimations().some((move) => move.transitionProperty === '--v'))) wake();
        else document.body.classList.remove('growing');
    }
    const wake = () => { next ||= requestAnimationFrame(frame); };
    addEventListener('resize', wake);
    return wake;
})();
