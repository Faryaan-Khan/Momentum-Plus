const body = document.body;
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
const dialog = document.getElementById('habit-form');
const toast = document.getElementById('toast');
const search = document.getElementById('search');
const menuButton = document.querySelector('.menu');
const phone = matchMedia('(max-width: 900px)');

// Preloader, then the charts and numbers animate in
requestAnimationFrame(() => {
    body.classList.add('ready');
    trees();
    if (calm) return;
    document.querySelectorAll('[data-count]').forEach((el) => {
        const end = Number(el.textContent);
        const start = performance.now();
        const step = (now) => {
            const t = Math.min(Math.max(now - start, 0) / 1000, 1);
            el.textContent = Math.round(end * t);
            if (t < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });
});

// Sidebar: top.php decides if it starts open
const menuState = () => menuButton.setAttribute('aria-expanded', phone.matches === body.classList.contains('toggled'));
menuButton.addEventListener('click', ({ detail }) => {
    body.classList.toggle('toggled');
    menuState();
    // Opened with a key: on to its links
    if (!detail && menuButton.ariaExpanded === 'true') document.querySelector('.sidebar nav a').focus();
});
phone.addEventListener('change', () => { body.classList.remove('toggled'); menuState(); });
menuState();

// Night mode, remembered on this device
const root = document.documentElement;
const themeState = () => document.querySelectorAll('[data-theme-switch]').forEach((button) => { button.ariaPressed = root.dataset.theme === 'dark'; });
addEventListener('click', (event) => {
    if (!event.target.closest('[data-theme-switch]')) return;
    if (root.dataset.theme) delete root.dataset.theme;
    else root.dataset.theme = 'dark';
    localStorage.setItem('theme', root.dataset.theme ?? 'light');
    themeState();
});
addEventListener('storage', (event) => {
    if (event.key !== 'theme') return;
    if (event.newValue === 'dark') root.dataset.theme = 'dark';
    else delete root.dataset.theme;
    themeState();
});
themeState();

// Dropdowns close on an outside click or Escape
const closeDropdowns = (keep) => document.querySelectorAll('.dropdown[open]').forEach((d) => { if (d !== keep) d.open = false; });
// The streak and achievement pop-ups stay open after a click, until the next click or Escape
const closePopups = (keep) => document.querySelectorAll('.achievement [aria-expanded=true]').forEach((b) => { if (b.parentElement !== keep) b.setAttribute('aria-expanded', false); });
addEventListener('click', (event) => {
    closeDropdowns(event.target.closest('.dropdown'));
    closePopups(event.target.closest('.achievement'));
    const opener = event.target.closest('.achievement button');
    if (opener) opener.setAttribute('aria-expanded', opener.getAttribute('aria-expanded') === 'false');
    if (phone.matches && body.classList.contains('toggled') && !event.target.closest('.sidebar, .menu')) menuButton.click();
});
addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || document.querySelector('dialog[open]')) return;
    const at = document.activeElement;
    // What was open closes, and the keyboard is back on the button that opened it
    at.closest('.dropdown[open]')?.querySelector('summary').focus();
    if (at.closest('.sidebar') || (phone.matches && body.classList.contains('toggled'))) {
        body.classList.toggle('toggled', !phone.matches);
        menuState();
        menuButton.focus();
    }
    closeDropdowns();
    closePopups();
    at.closest('.achievement button')?.blur();
});
addEventListener('focusin', ({ target }) => closeDropdowns(target.closest('.dropdown')));

// One key each, but not while someone types: / searches, N adds a habit, M opens or closes the menu
addEventListener('keydown', (event) => {
    if (event.ctrlKey || event.metaKey || event.altKey || event.repeat || document.querySelector('dialog[open]') || event.target.closest('input:not([type=checkbox], [type=radio]), select, textarea')) return;
    const press = { '/': () => search.focus(), n: () => document.querySelector('.sidebar [data-habit]').click(), m: () => menuButton.click() }[event.key.toLowerCase()];
    if (!press) return;
    event.preventDefault();
    press();
});
// The arrow keys move between the people, the days of the Daily Log and the days of a graph
addEventListener('keydown', (event) => {
    const { key, target } = event;
    const [side, up] = [{ ArrowLeft: -1, ArrowRight: 1 }[key], { ArrowUp: -1, ArrowDown: 1 }[key]];
    let next;
    if (side && target.closest('.strip')) {
        const people = [...document.querySelectorAll('.strip button')];
        const to = Math.round(wheel) + side;
        spin(to);
        next = people[(to % people.length + people.length) % people.length];
        next.inert = false;
    } else if (up && target.closest('tbody tr')) {
        next = target.closest('tr')[up > 0 ? 'nextElementSibling' : 'previousElementSibling']?.querySelector('a');
    } else if (target.matches('.plot a') && (side || key === 'Home' || key === 'End')) {
        const days = [...target.parentElement.querySelectorAll('a')];
        next = side ? days[days.indexOf(target) + side] : days.at(key === 'Home' ? 0 : -1);
        if (next) days.forEach((day) => { day.tabIndex = day === next ? 0 : -1; });
    } else return;
    event.preventDefault();
    next?.focus();
});

// The highlight in the Daily Log follows the mouse, also when the page scrolls under it.
// When the rows rush past it lets go, and it comes back on the right row once they slow down
let mouse;
let seen = { y: 0, time: 0, speed: 0, fast: false };
let settle;
function follow() {
    if (!document.querySelector('.glide')) return;
    clearTimeout(settle);
    const [y, time] = [mouse ? mouse[1] + scrollY : seen.y, performance.now()];
    // In pixels per millisecond, evened out over a few events. A row is about 53 pixels high
    const speed = seen.speed * .4 + Math.abs(y - seen.y) / Math.max(time - seen.time, 8) * .6;
    seen = { y, time, speed, fast: speed > (seen.fast ? .25 : .5) };
    glide();
    settle = setTimeout(() => { seen.speed = 0; seen.fast = false; glide(); }, 140);
}
function glide() {
    const bar = document.querySelector('.glide');
    if (!bar) return;
    const row = mouse && !seen.fast && document.elementFromPoint(...mouse)?.closest('tbody tr');
    const old = document.querySelector('tr.over');
    if (row === old) return;
    old?.classList.remove('over');
    bar.classList.toggle('on', Boolean(row));
    if (!row) return;
    row.classList.add('over');
    // Coming from outside the table it appears in place, without flying in
    if (!old) bar.style.transition = 'opacity .2s ease';
    Object.assign(bar.style, { width: `${row.offsetWidth}px`, height: `${row.offsetHeight}px`, transform: `translateY(${row.offsetTop}px)` });
    if (!old) { bar.getBoundingClientRect(); bar.style.transition = ''; }
}
addEventListener('pointermove', (event) => { mouse = event.pointerType === 'mouse' && [event.clientX, event.clientY]; follow(); });
addEventListener('scroll', follow, { passive: true });
document.documentElement.addEventListener('pointerleave', () => { mouse = null; glide(); });

// A clicked day stays pressed in until the next click, wherever that is
addEventListener('click', (event) => {
    const row = event.target.closest('tbody tr');
    const old = document.querySelector('tr.picked');
    old?.classList.remove('picked');
    if (row !== old && !event.target.closest('a')) row?.classList.add('picked');
});

// The four boxes play their animation first, then open their page
addEventListener('click', (event) => {
    const box = event.target.closest('a.award');
    if (!box || calm || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    if (box.classList.contains('go')) return;
    const wait = Number(box.dataset.wait ?? 750);
    box.classList.add('go');
    const page = box.querySelector('.sheet');
    if (box.dataset.wait) setTimeout(prepare(page), wait - (page ? 1000 : 800));
    setTimeout(() => { location.href = box.href; }, wait);
});
// Also when the browser's back button brings the page back as it was
addEventListener('pageshow', () => {
    document.querySelector('.go')?.classList.remove('go');
    document.querySelector('.veil')?.remove();
    body.classList.remove('leaving', 'gone');
});

// The dashboard fades away. With the open book, the whole book flies towards you.
// Everything heavy happens at the click, so the flight itself only moves and fades finished pictures
function prepare(page) {
    const veil = document.body.appendChild(Object.assign(document.createElement('div'), { className: 'veil' }));
    const cover = veil.appendChild(document.createElement('i'));
    if (!page) return () => cover.animate({ opacity: [0, 1] }, { duration: 400, delay: 350, fill: 'forwards' });
    // Still pictures of the book: a large one, and a small one on top that looks sharp at the start.
    // The drawing itself would be redrawn at every size, which stutters
    const book = veil.appendChild(document.createElement('div'));
    const wide = Math.min(1600, 1.2 * innerWidth);
    const high = wide * page.naturalHeight / page.naturalWidth;
    Object.assign(book.style, { width: `${wide}px`, height: `${high}px` });
    const [, first] = [1, 4].map((part) => {
        const still = book.appendChild(document.createElement('canvas'));
        Object.assign(still, { width: wide / part, height: high / part });
        still.getContext('2d').drawImage(page, 0, 0, still.width, still.height);
        return still;
    });
    return () => {
        body.classList.add('leaving');
        const { left, top, width, height } = page.getBoundingClientRect();
        const small = width / wide;
        const big = 1.2 * Math.max(innerWidth / wide, innerHeight / high);
        const [x, y] = [left + width / 2, top + height / 2];
        // Grows by the same share in every step, like a camera that moves closer
        const steps = Array.from({ length: 31 }, (_, i) => {
            const t = i / 30;
            const scale = small * (big / small) ** (t * t * (3 - 2 * t));
            const way = (scale - small) / (big - small);
            return `translate(${x + (innerWidth / 2 - x) * way}px, ${y + (innerHeight / 2 - y) * way}px) translate(-50%, -50%) scale(${scale})`;
        });
        book.animate({ transform: steps }, { duration: 1000, fill: 'forwards' });
        book.animate({ opacity: [1, 1] }, { duration: 650, fill: 'forwards' });
        book.animate({ opacity: [1, 0] }, { duration: 300, delay: 650, fill: 'forwards' });
        first.animate({ opacity: [1, 0] }, { duration: 150, delay: 430, fill: 'forwards' });
        cover.animate({ opacity: [0, 1] }, { duration: 350, delay: 120, fill: 'forwards' }).onfinish = () => body.classList.add('gone');
    };
}

// A road opens where the user is now, also after a reload
const here = document.getElementById('here');
if (here) {
    history.scrollRestoration = 'manual';
    const show = () => here.scrollIntoView({ block: 'center' });
    show();
    addEventListener('load', show);
}

let latest = 0;
let hideToast;

function say(message, good) {
    toast.textContent = message;
    toast.className = good ? 'show good' : 'show';
    clearTimeout(hideToast);
    hideToast = setTimeout(() => { toast.className = ''; }, 4000);
}

// Saves, then swaps in the page the server now shows, so every number stays correct
async function save(values, form) {
    const turn = ++latest;
    let saved = false;
    try {
        // keepalive: still saved when the page is left right after. Browsers allow it up to 64 KB, so not for photos
        const answer = await fetch('save.php', { method: 'POST', keepalive: !(values instanceof FormData), headers: { 'X-Momentum': '1' }, body: values instanceof FormData ? values : new URLSearchParams(values) });
        if (answer.redirected) return location.assign(answer.url);
        saved = answer.ok;
        const field = form?.elements[answer.headers.get('X-Field')];
        if (field) {
            mark(field, await answer.text());
            if (!form.matches('.even')) shake(field);
        }
        else if (!saved) say(answer.status === 400 ? await answer.text() : 'That did not save. Please try again.');
        // A refused form keeps what was typed
        if (!saved && values instanceof FormData) return false;
        await refresh(turn);
    } catch {
        say(saved ? 'Saved, but the page could not update. Refresh it to see the change.' : 'That did not save. Check your connection and try again.');
    }
    return saved;
}

// A button that gets replaced while a finger is on it loses its click, so the new page waits until the finger is up
let released, release;
addEventListener('pointerdown', () => { release?.(); released = new Promise((done) => { release = done; }); }, true);
for (const end of ['pointerup', 'pointercancel']) addEventListener(end, () => setTimeout(release, 50), true);

async function refresh(turn) {
    const html = await (await fetch(location.href)).text();
    await released;
    if (turn === latest) show(new DOMParser().parseFromString(html, 'text/html'));
}

// A link that only changes part of the page keeps you where you are
addEventListener('click', (event) => {
    const link = event.target.closest('a[data-swap]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    history.replaceState(null, '', link.href);
    refresh(++latest).catch(() => location.reload());
});

// The garden and the mountains show a month: some days at once, and the rest by dragging, swiping or scrolling sideways
const placed = new WeakSet();
let rolling;
let pull;
// Opens on the chosen day, or on today at the end. After a save they stay where they were: lefts, by id
function place(lefts = {}) {
    for (const reel of document.querySelectorAll('.reel')) {
        // Closed: the next time it opens on the chosen day again
        if (!reel.clientWidth) placed.delete(reel);
        if (!reel.clientWidth || placed.has(reel)) continue;
        placed.add(reel);
        const day = reel.querySelector('[aria-current]');
        reel.scrollLeft = lefts[reel.id] ?? (day ? day.offsetLeft - (reel.clientWidth - day.offsetWidth) / 2 : reel.scrollWidth);
        fade(reel);
    }
}
// Where today rests at the right edge. The crowns reach a little further, so scrollWidth is too much
const end = (reel) => Math.max(reel.firstElementChild.offsetLeft + reel.firstElementChild.offsetWidth + parseFloat(getComputedStyle(reel).paddingRight) - reel.clientWidth, 0);
// The edges fade out where there is more to see
function fade(reel) {
    // The sand moves along with the footprints
    reel.closest('.steps-vista')?.querySelector('.sand').style.setProperty('--slide', reel.scrollLeft % 1600);
    reel.style.setProperty('--left', `${Math.min(reel.scrollLeft, 40)}px`);
    reel.style.setProperty('--right', `${Math.min(Math.max(end(reel) - reel.scrollLeft - 1, 0), 40)}px`);
}
addEventListener('scroll', ({ target }) => {
    if (!placed.has(target)) return;
    fade(target);
    if (target.closest('.garden')) trees();
    if (calm && target.closest('.water-vista')) swim();
}, true);
// Fingers and trackpads scroll by themselves. A mouse drags, and a flick keeps rolling and stops on a day
addEventListener('pointerdown', (event) => {
    const reel = event.target.closest('.reel');
    if (!reel || event.pointerType !== 'mouse' || event.button) return;
    cancelAnimationFrame(rolling);
    pull = { reel, x: event.clientX, left: reel.scrollLeft, at: reel.scrollLeft, time: event.timeStamp, speed: 0, moved: false };
});
addEventListener('pointermove', (event) => {
    if (!pull) return;
    const far = event.clientX - pull.x;
    // The same small wobble as for the profile pictures
    if (!pull.moved && Math.abs(far) < 6) return;
    if (!pull.moved) pull.reel.setPointerCapture(event.pointerId);
    pull.moved = true;
    pull.reel.classList.add('held');
    pull.reel.scrollLeft = pull.left - far;
    const time = Math.max(event.timeStamp - pull.time, 1);
    pull.speed = pull.speed * .6 + (pull.reel.scrollLeft - pull.at) / time * .4;
    pull.at = pull.reel.scrollLeft;
    pull.time = event.timeStamp;
});
for (const release of ['pointerup', 'pointercancel']) addEventListener(release, (event) => {
    if (!pull) return;
    const { reel, moved, time } = pull;
    // Held still before letting go: no flick
    const speed = event.timeStamp - time > 80 ? 0 : pull.speed;
    pull = null;
    if (!moved) return reel.classList.remove('held');
    const day = reel.querySelector('a').offsetWidth;
    const last = end(reel);
    const from = reel.scrollLeft;
    const near = Math.min(last - Math.round((last - from - speed * 320) / day) * day, last);
    // The first day shows completely
    const to = near < day * .75 ? 0 : near;
    const start = performance.now();
    const length = calm ? 1 : 350 + Math.min(Math.abs(to - from), 700);
    const step = (now) => {
        const t = Math.min(Math.max(now - start, 0) / length, 1);
        reel.scrollLeft = from + (to - from) * (1 - (1 - t) ** 4);
        if (t < 1) rolling = requestAnimationFrame(step);
        else reel.classList.remove('held');
    };
    rolling = requestAnimationFrame(step);
});
// The box over a day stays inside when the day is at the edge
for (const visit of ['pointerover', 'focusin']) addEventListener(visit, ({ target }) => {
    const day = target.closest('.reel a');
    if (!day) return;
    const reel = day.closest('.reel');
    const tip = day.querySelector('span');
    const middle = day.offsetLeft + day.offsetWidth / 2 - reel.scrollLeft;
    const half = tip.offsetWidth / 2;
    tip.style.left = `calc(50% + ${Math.max(half + 14 - middle, 0) - Math.max(middle + half - reel.clientWidth + 8, 0)}px)`;
});

// Runs the sky and the garden on the page's own clock, so they do not jump back when a save swaps the page
// The steps graph: one person walking from day to day over the dune, seen from low at the side. The step on a day is a bigger one.
// The pictures lie next to this script, also for the demo page in another folder
const folder = document.currentScript.src.replace(/[^/]*$/, '');
// prints.webp has a left and a right foot from above, then the same two lit up for the chosen day
// The pictures of the steps and water graphs load once someone goes to their box, so other pages do not wait for them
const prints = Object.assign(new Image(), { onload: () => walk() });
// relief.png tells for every 8 pixels of the sand: red its slope to the side, green how flat it looks from here, blue how high it lies
let relief;
const land = Object.assign(new Image(), { onload: () => {
    const canvas = Object.assign(document.createElement('canvas'), { width: land.width, height: land.height });
    const pen = canvas.getContext('2d');
    pen.drawImage(land, 0, 0);
    relief = pen.getImageData(0, 0, land.width, land.height).data;
    walk();
} });
const load = (picture, file) => { if (!picture.src) picture.src = folder + file; };
const fetchSteps = () => { load(prints, 'prints.webp'); load(land, 'relief.png'); };
for (const visit of ['pointerover', 'focusin']) addEventListener(visit, ({ target }) => {
    if (target.closest?.('.steps-glass')) fetchSteps();
    if (target.closest?.('.water-glass')) load(jelly, 'jelly.webp');
}, { passive: true });
let walked = 0;
let wandering;
// from: when a new walk starts, so the prints appear one after the other
function walk(from) {
    // The tracks of others lie below the walk
    const [below, canvas] = document.querySelectorAll('.steps-vista .plot canvas');
    if (!canvas?.parentElement.clientWidth) return;
    fetchSteps();
    if (!prints.complete || !prints.naturalWidth || !relief) return;
    if (from) walked = from;
    const plot = canvas.parentElement;
    const edge = 30;
    const [wide, high] = [plot.clientWidth, plot.clientHeight];
    const size = Math.min(Math.max(wide / plot.querySelectorAll('a').length / 110, .5), 1);
    const days = [...plot.querySelectorAll('a.logged')].map((day) => ({ x: day.offsetLeft + day.offsetWidth / 2, y: Number(day.style.getPropertyValue('--y')) * high, lit: day.matches('[aria-current]') }));
    const steps = [];
    // Where the graph lies on the sand
    const panel = plot.closest('section');
    let [left, low] = [0, panel.offsetHeight - high];
    for (let part = plot; part !== panel; part = part.offsetParent) { left += part.offsetLeft; low -= part.offsetTop; }
    const ground = (x, y) => {
        const [across, up] = [(left + x) / 8, Math.min(Math.max(land.height - (low + y) / 8, 0), land.height - 1.01)];
        const [i, j] = [Math.floor(across), Math.floor(up)];
        const at = (column, row, part) => relief[(row * land.width + (column % land.width + land.width) % land.width) * 4 + part] / 255;
        const mix = (part) => [0, 1].reduce((sum, a) => sum + [0, 1].reduce((some, b) => some + at(i + a, j + b, part) * (a ? across - i : 1 - across + i) * (b ? up - j : 1 - up + j), 0), 0);
        return { tilt: (mix(0) - .5) * 1.5, flat: Math.min(Math.max(mix(1) * 1.5, .5), .85), rise: (mix(2) - .5) * 80 };
    };
    // Looks random, but is the same every time the page is drawn
    const chance = (i) => { const n = Math.sin(i * 127.1 + 311.7) * 43758.5453; return (n - Math.floor(n)) * 2 - 1; };
    // to: where the walk goes on the screen, across and up. The foot lies on the slope it stands on
    const print = (x, y, to, big, lit, worn) => {
        const n = steps.length;
        const { tilt, flat } = ground(x, y);
        const angle = Math.atan2((tilt * to[0] - to[1]) / flat, to[0]);
        // Further up is further away, so smaller
        const far = Math.min(Math.max(y / high, 0), 1);
        // Nobody steps exactly the same twice, and toes point out a little
        const side = n % 2 ? -1 : 1;
        steps.push({ x, y, side, lit, worn, tilt, flat, angle: angle + side * .09 + chance(n) * .09, apart: big ? 5 : 8.5 + chance(n + 50) + (chance(n + 90) > .8 ? 5 : 0), scale: size * (big ? 1.5 : 1) * (1 - .3 * far) });
    };
    // How steep the walk is when it passes a day: on the way from the day before to the day after
    const slope = (i) => { const [a, b] = [days[Math.max(i - 1, 0)], days[Math.min(i + 1, days.length - 1)]]; return a === b ? 0 : .8 * (b.y - a.y) / (b.x - a.x); };
    days.forEach((day, i) => {
        const next = days[i + 1];
        const [here, there] = [slope(i), slope(i + 1)];
        if (!next) return print(day.x, day.y, [1, here], true, day.lit);
        // The way to the next day: a soft curve that goes over the hills and wanders a little, but never off the sand
        const gap = next.x - day.x;
        const stray = Math.min(gap * .1, 14) * (chance(i + 9) < 0 ? -1 : 1);
        const way = Array.from({ length: 201 }, (_, k) => {
            const t = k / 200;
            const y = day.y * (1 + 2 * t) * (1 - t) ** 2 + next.y * t * t * (3 - 2 * t) + gap * (here * t * (1 - t) ** 2 - there * t * t * (1 - t));
            const bend = Math.sin(Math.PI * t) ** 2 * Math.sin(Math.PI * (2 + .5 * chance(i + 20)) * t + chance(i));
            const hill = Math.sin(Math.PI * t) ** 2 * ground(day.x + gap * t, y).rise * Math.min(gap / 110, 1) * .8;
            const up = Math.max(y + stray * bend + hill, -4);
            // At the top of the graph it wanders down instead
            return [day.x + gap * t + stray * .5 * bend, up > high + 4 ? Math.max(2 * high + 8 - up, 0) : up];
        });
        const long = [0];
        for (let k = 1; k <= 200; k++) long[k] = long[k - 1] + Math.hypot(way[k][0] - way[k - 1][0], (way[k][1] - way[k - 1][1]) / .66);
        // A whole number of strides, so that a foot comes down on every day
        const strides = Math.max(Math.round(long[200] / (27 * size)), 1);
        for (let n = 0; n < strides; n++) {
            const goal = (n + (n ? chance(i * 40 + n) * .1 : 0)) / strides * long[200];
            const k = Math.max(long.findIndex((far) => far >= goal), 0);
            const [a, b] = [way[Math.max(k - 6, 0)], way[Math.min(k + 6, 200)]];
            print(...way[k], [b[0] - a[0], b[1] - a[1]], !n, !n && day.lit);
        }
    });
    // Others walk here too: faint tracks across the dune that appear foot by foot and blow away in the same order.
    // Never on top of the walk or of each other
    const main = [...steps];
    const old = [];
    const tracks = Math.max(Math.round(wide / 95 / size ** 2), 5);
    for (let track = 0; track < tracks; track++) {
        let [x, y, way] = [(track + .5 + chance(track + 300) * .4) / tracks * wide, high * (.5 + chance(track + 340) * .5), chance(track + 380) * 3];
        for (let n = 0; n < 14; n++) {
            way += chance(track * 20 + n + 400) * .3;
            // Turns back before it leaves the graph
            if (Math.sin(way) > 0 ? y > high - 20 : y < 14) way = -way;
            const to = [Math.cos(way), Math.sin(way) * .66];
            x += to[0] * 27 * size;
            y += to[1] * 27 * size;
            if (x > 0 && x < wide && y > -14 && y < high + 8 && main.every((step) => Math.hypot(step.x - x, (step.y - y) / .66) > 36 * size) && old.every(([a, b, , , other]) => other === track || Math.hypot(a - x, (b - y) / .66) > 34 * size)) old.push([x, y, to, .5 + chance(track + 420) * .08, track, n]);
        }
    }
    old.forEach(([x, y, to, worn, track, n]) => print(x, y, to, false, false, { worn, track, n }));
    const others = steps.splice(main.length);
    const dots = Math.min(devicePixelRatio, 2);
    const sheet = (paper) => {
        Object.assign(paper, { width: (wide + 2 * edge) * dots, height: (high + 2 * edge) * dots });
        Object.assign(paper.style, { width: `${wide + 2 * edge}px`, height: `${high + 2 * edge}px` });
        const pen = paper.getContext('2d');
        pen.imageSmoothingQuality = 'high';
        pen.scale(dots, dots);
        return pen;
    };
    const press = (pen, { x, y, angle, side, apart, lit, tilt, scale, flat }, seen) => {
        if (seen <= 0) return;
        pen.save();
        pen.globalAlpha = Math.min(seen, 1);
        pen.translate(x + edge, high - y + edge);
        pen.transform(scale, -tilt * scale, 0, scale * flat, 0, 0);
        if (lit) {
            const glow = pen.createRadialGradient(0, 0, 0, 0, 0, 56);
            glow.addColorStop(0, 'rgba(255, 196, 96, .6)');
            glow.addColorStop(1, 'rgba(255, 170, 80, 0)');
            pen.fillStyle = glow;
            pen.fillRect(-56, -56, 112, 112);
        }
        pen.rotate(angle);
        pen.drawImage(prints, (side > 0 ? 0 : 200) + (lit ? 400 : 0), 0, 200, 100, -21, side * apart - 10.5, 42, 21);
        pen.restore();
    };
    const pen = sheet(canvas);
    const draw = (now) => {
        if (!canvas.isConnected) return;
        pen.clearRect(0, 0, wide + 2 * edge, high + 2 * edge);
        const time = calm ? 1 : (now - walked) / 1500;
        steps.forEach((step, i) => press(pen, step, (time * (steps.length + 6) - i) / 6));
        if (time < 1.01) requestAnimationFrame(draw);
    };
    draw(performance.now());

    // A step every 0.7 seconds. Each one stays for a while and then fades. Then the track rests, and starts again
    const faint = sheet(below);
    const [pace, stay, fade, round] = [700, 13000, 3000, 29000];
    const reel = plot.closest('.reel');
    let last = 0;
    const wander = (now) => {
        if (!below.isConnected || !plot.clientWidth) return;
        wandering = requestAnimationFrame(wander);
        // Twenty pictures a second are enough for a slow fade, and only the days in sight
        if (now - last < 50 || moving) return;
        last = now;
        const [from, to] = reel ? [reel.scrollLeft - 40, reel.scrollLeft + reel.clientWidth + 40] : [0, wide];
        faint.clearRect(from, 0, to - from + 2 * edge, high + 2 * edge);
        for (const step of others) {
            if (step.x < from || step.x > to) continue;
            const { worn, track, n } = step.worn;
            const age = (now + (chance(track + 460) + 1) / 2 * round) % round - n * pace;
            press(faint, step, worn * Math.min(age / 500, 1, (stay + fade - age) / fade));
        }
    };
    cancelAnimationFrame(wandering);
    if (calm) others.forEach((step) => press(faint, step, step.worn.worn));
    else wander(performance.now());
}
addEventListener('resize', () => walk());

// The water graph: a jellyfish for every day, in a lagoon. The more you drank, the higher it swims; the chosen day glows gold.
// jelly.webp has one beat in 32 pictures of 200 x 330, 8 in a row. lagoon.mp4 is the water around it, and lagoon.webp its first picture
const jelly = Object.assign(new Image(), { onload: () => {
    const gold = Object.assign(document.createElement('canvas'), { width: jelly.width, height: jelly.height });
    const pen = gold.getContext('2d');
    pen.drawImage(jelly, 0, 0);
    pen.globalCompositeOperation = 'multiply';
    pen.fillStyle = '#ffd982';
    pen.fillRect(0, 0, gold.width, gold.height);
    pen.globalCompositeOperation = 'destination-in';
    pen.drawImage(jelly, 0, 0);
    jelly.gold = gold;
    swim();
} });
const bubble = document.createElement('canvas');
bubble.width = bubble.height = 32;
{
    const pen = bubble.getContext('2d');
    const rim = pen.createRadialGradient(16, 16, 6, 16, 16, 15);
    [[0, 'rgba(200, 250, 255, .05)'], [.75, 'rgba(200, 250, 255, .28)'], [.93, 'rgba(235, 255, 255, .85)'], [1, 'rgba(235, 255, 255, 0)']].forEach(([at, color]) => rim.addColorStop(at, color));
    pen.fillStyle = rim;
    pen.fillRect(0, 0, 32, 32);
    pen.fillStyle = 'rgba(255, 255, 255, .9)';
    pen.beginPath();
    pen.ellipse(11, 10, 3.2, 2, -.7, 0, 7);
    pen.fill();
}
const layer = document.createElement('canvas');
const water = Object.assign(document.createElement('canvas'), { width: 1600, height: 460 });
const heights = new Map();
let lagoon;
let swimming = 0;
let risen = 0;
let tick = 0;
// from: when they start to swim up from the sand, one after the other
function swim(from) {
    if (from) { risen = from; heights.clear(); }
    cancelAnimationFrame(swimming);
    const panel = document.querySelector('.water-vista');
    const canvas = panel?.querySelector('canvas');
    const plot = panel?.querySelector('.plot');
    if (canvas?.clientWidth) load(jelly, 'jelly.webp');
    if (!canvas?.clientWidth || !plot || !jelly.gold) return void lagoon?.pause();
    if (!calm) {
        if (!lagoon) {
            lagoon = Object.assign(document.createElement('video'), { muted: true, loop: true, playsInline: true });
            // As a whole, so it never has to wait when it starts over
            fetch(folder + 'lagoon.mp4').then((film) => film.ok ? film.blob() : Promise.reject()).then((film) => { lagoon.src = URL.createObjectURL(film); }).catch(() => {});
        }
        if (lagoon.src && lagoon.paused) lagoon.play().catch(() => {});
        swimming = requestAnimationFrame(() => swim());
        const spot = canvas.getBoundingClientRect();
        if (spot.bottom < 0 || spot.top > innerHeight) return;
    }
    const now = performance.now();
    const pause = Math.min(now - tick, 100) / 1000;
    tick = now;
    const [wide, high] = [canvas.clientWidth, canvas.clientHeight];
    const dots = Math.min(devicePixelRatio, 2);
    for (const sheet of [canvas, layer]) if (sheet.width !== Math.round(wide * dots) || sheet.height !== Math.round(high * dots)) Object.assign(sheet, { width: Math.round(wide * dots), height: Math.round(high * dots) });
    const [pen, ink] = [canvas.getContext('2d'), layer.getContext('2d')];
    for (const tool of [pen, ink]) { tool.setTransform(dots, 0, 0, dots, 0, 0); tool.clearRect(0, 0, wide, high); }
    // Lies exactly on the still picture. For a moment there can be no picture, when it starts over: then the last one stays
    if (!calm && lagoon.readyState > 1) water.getContext('2d').drawImage(lagoon, 0, 0);
    if (!calm && lagoon.src) {
        const size = Math.max(wide / 1600, high / 460);
        pen.drawImage(water, (wide - 1600 * size) / 2, high - 460 * size, 1600 * size, 460 * size);
    }
    const time = calm ? 0 : now / 1000;
    // Air from between the stones
    for (let i = 0; i < 15 && !calm; i++) {
        const gone = (time / (7 + i % 4) + i * .377) % 1;
        const size = (2.5 + i * 7 % 5) * (.7 + .5 * gone);
        pen.globalAlpha = Math.min(gone * 8, (1 - gone) * 3, .75);
        pen.drawImage(bubble, wide * [.17, .62, .85][i % 3] + (i * 13 % 17) + 5 * Math.sin(time * 2.1 + i * 2) - size, high * (.86 - .56 * gone) - size, size * 2, size * 2);
    }
    pen.globalAlpha = 1;
    // Where the days are, also when they have been dragged sideways
    const reel = plot.closest('.reel');
    let [left, top] = [-(reel?.scrollLeft ?? 0), 0];
    for (let part = plot; part && part !== panel; part = part.offsetParent) { left += part.offsetLeft; top += part.offsetTop; }
    const days = [...plot.querySelectorAll('a')];
    const size = Math.min(Math.max(days[0].offsetWidth / 190, .27), .6);
    const floor = top + plot.clientHeight;
    days.forEach((day, i) => {
        if (!day.classList.contains('logged')) return;
        const goal = Number(day.style.getPropertyValue('--y'));
        const start = risen + 700 * i / days.length;
        const be = heights.get(day.id) ?? { up: now - risen < 2500 ? 0 : goal, seen: 0 };
        heights.set(day.id, be);
        if (calm) Object.assign(be, { up: goal, seen: 1 });
        else if (now > start) { be.up += (goal - be.up) * (1 - Math.exp(-pause * 2.6)); be.seen = Math.min(be.seen + pause * 2, 1); }
        const x = left + day.offsetLeft + day.offsetWidth / 2;
        if (!be.seen || x < -80 || x > wide + 80) return;
        const lit = day.matches('[aria-current]');
        // Everyone has their own pace, and gets a little push from each beat
        const beat = (time / (3.4 + i * 7 % 5 * .22) + i * .37) % 1;
        const big = size * (.86 + .2 * be.up) * (lit ? 1.14 : 1);
        const y = floor - Math.max(be.up * plot.clientHeight, 12) - 3 * Math.sin((beat - .2) * 2 * Math.PI) * size * 1.6;
        const sway = x + 4 * size * Math.sin(time * .5 + i * 1.9);
        if (lit || day.matches(':hover, :focus-visible')) {
            const glow = pen.createRadialGradient(sway, y + 8 * big, 0, sway, y + 8 * big, 120 * big);
            glow.addColorStop(0, lit ? 'rgba(255, 226, 150, .55)' : 'rgba(170, 240, 255, .5)');
            glow.addColorStop(1, lit ? 'rgba(255, 190, 90, 0)' : 'rgba(120, 220, 255, 0)');
            pen.globalAlpha = be.seen;
            pen.fillStyle = glow;
            pen.fillRect(sway - 165 * big, y - 165 * big, 330 * big, 345 * big);
            pen.globalAlpha = 1;
        }
        // Near the sand the threads are pulled in
        const tail = Math.min(Math.max((floor + 12 - y - 49 * big) / (190 * big), .2), 1);
        const at = beat * 32;
        for (const [frame, part] of [[Math.floor(at), 1 - at % 1], [Math.floor(at) + 1, at % 1]]) {
            ink.globalAlpha = part * be.seen;
            const [fx, fy] = [frame % 8 * 200, (frame % 32 >> 3) * 330];
            ink.drawImage(lit ? jelly.gold : jelly, fx, fy, 200, 130, sway - 100 * big, y - 81 * big, 200 * big, 130 * big);
            ink.drawImage(lit ? jelly.gold : jelly, fx, fy + 130, 200, 200, sway - 100 * big, y + 49 * big, 200 * big, 200 * big * tail);
            ink.globalCompositeOperation = 'lighter';
        }
    });
    ink.globalAlpha = 1;
    // Days that go on beyond the edge fade out there, like their dates
    if (reel) {
        const edge = left + reel.scrollLeft - plot.offsetLeft;
        const [more, after] = [Math.min(reel.scrollLeft, 40), Math.min(Math.max(end(reel) - reel.scrollLeft - 1, 0), 40)];
        const mask = ink.createLinearGradient(edge, 0, edge + reel.clientWidth, 0);
        mask.addColorStop(0, more ? 'transparent' : '#000');
        mask.addColorStop(more / reel.clientWidth, '#000');
        mask.addColorStop(1 - after / reel.clientWidth, '#000');
        mask.addColorStop(1, after ? 'transparent' : '#000');
        ink.globalCompositeOperation = 'destination-in';
        ink.fillStyle = mask;
        ink.fillRect(0, 0, wide, high);
    }
    ink.globalCompositeOperation = 'source-over';
    pen.setTransform(1, 0, 0, 1, 0, 0);
    pen.drawImage(layer, 0, 0);
}
if (calm) addEventListener('resize', () => swim());

let typing = false;
let moving = false;
function sky() {
    document.querySelectorAll('.night, .garden, .alps, .vista').forEach((scene) => scene.getAnimations({ subtree: true }).forEach((move) => { if (move.animationName) move.startTime = 0; }));
    place();
    trees();
    walk();
    swim();
    document.querySelectorAll('section:has(> .sideways)').forEach((panel) => { panel.onwheel = wheeling; });
    // The trees grow once the garden is open and you see them
    const plot = document.querySelector('.garden .reel');
    if (plot && !moving && !body.classList.contains('grown')) new IntersectionObserver(([seen], eye) => {
        if (!seen.isIntersecting) return;
        eye.disconnect();
        // Still opening: a new one starts right after
        if (moving) return;
        body.classList.add('grown', 'growing');
        trees();
    }, { threshold: .4 }).observe(plot);
}
sky();

// The graphs you can swipe between, in the order of their boxes
const rows = [['feels', 'nights', 'sips', 'strides'], ['blooms', 'trail']];
const beside = (panel, forward) => {
    const row = rows.find((ids) => ids.includes(panel.id));
    return row[row.indexOf(panel.id) + (forward ? 1 : -1)];
};
// How the marks of a graph appear, one after the other
const entrance = {
    hill: { transform: ['scaleY(0)', 'none'] },
    lantern: { translate: ['-50% 120px', '-50% 0'], opacity: [0, 1] },
};
function appear(panel) {
    if (panel.matches('.steps-vista')) walk(performance.now() + 350);
    if (panel.matches('.water-vista')) swim(performance.now() + 350);
    for (const [kind, selector] of [['hill', '.hill'], ['lantern', '.mood-vista .mark']]) {
        const marks = panel.querySelectorAll(selector);
        marks.forEach((mark, i) => mark.animate(entrance[kind], { duration: 1100, delay: 350 + 500 * i / marks.length, easing: 'cubic-bezier(.2, .7, .2, 1)', fill: 'backwards' }));
    }
}
// The hours slept graph grows out of the sleep box, the garden out of Today's Target and the mountains out of Activity Minutes.
// They shrink back into it too, while everything below makes room
const arrows = () => document.querySelectorAll('.peek').forEach((peek) => peek.setAttribute('aria-expanded', body.classList.contains(peek.getAttribute('aria-controls'))));
// Two could be left open in an older version
for (const ids of rows) ids.filter((id) => body.classList.contains(id)).slice(1).forEach((id) => { body.classList.remove(id); sessionStorage.setItem(id, ''); });
arrows();
// Tab stops once at a graph, on the chosen day. The arrow keys do the rest
function stops() {
    for (const plot of document.querySelectorAll('.plot')) {
        const days = [...plot.querySelectorAll('a')];
        const stop = days.find((day) => day.ariaCurrent) ?? days.at(-1);
        days.forEach((day) => { day.tabIndex = day === stop ? 0 : -1; });
    }
}
stops();
async function toggleGraph(box) {
    if (moving) return;
    const peek = box.querySelector('.peek');
    const name = peek.getAttribute('aria-controls');
    const panel = document.getElementById(name);
    const open = !body.classList.contains(name);
    // One graph of a row at a time: another one that is open makes way
    const other = rows.find((ids) => ids.includes(name)).find((id) => id !== name && body.classList.contains(id));
    if (open && other) return swapGraph(document.getElementById(other), name);
    sessionStorage.setItem(name, open ? 'open' : '');
    let others = [];
    for (let part = panel; !part.matches('main'); part = part.parentElement) others.push(...[...part.parentElement.children].filter((other) => other !== part));
    const tops = (shown) => { body.classList.toggle(name, shown); return others.map((part) => part.getBoundingClientRect().top); };
    const [shut, wide] = [tops(false), tops(true)];
    peek.setAttribute('aria-expanded', open);
    moving = !calm;
    sky();
    if (!calm) {
        // Everything else holds still for a moment, so this stays smooth
        body.classList.add('leaving');
        const from = box.getBoundingClientRect();
        const to = panel.getBoundingClientRect();
        const play = (part, small, big) => part.animate(open ? [small, big] : [big, small], { duration: open ? 750 : 550, easing: 'cubic-bezier(.45, .05, .2, 1)', fill: 'both' });
        const moves = others.flatMap((part, i) => shut[i] === wide[i] ? [] : play(part, { transform: `translateY(${shut[i] - wide[i]}px)` }, { transform: 'translateY(0)' }));
        moves.push(play(panel, { transform: `translate(${from.left - to.left}px, ${from.top - to.top}px) scale(${from.width / to.width}, ${from.height / to.height})`, opacity: 0 }, { transform: 'none', opacity: 1 }));
        // The line draws itself, like the bars grow
        if (open) panel.querySelector('.plot > svg')?.animate({ clipPath: ['inset(-10px 100% -10px -10px)', 'inset(-10px)'] }, { duration: 1000, delay: 300, easing: 'ease', fill: 'backwards' });
        if (open) appear(panel);
        // A save in between swaps the page and ends this early
        await Promise.allSettled(moves.map((move) => move.finished));
        body.classList.toggle(name, open);
        moves.forEach((move) => move.cancel());
        body.classList.remove('leaving');
        moving = false;
    }
    body.classList.toggle(name, open);
    arrows();
    // The next time the garden opens, it grows again
    if (!body.classList.contains('blooms')) body.classList.remove('grown', 'growing');
    sky();
    if (open) document.getElementById(name).scrollIntoView({ block: 'nearest', behavior: calm ? 'auto' : 'smooth' });
}
// Two graphs change places: one leaves to the side while the other comes in from the other side
async function swapGraph(panel, name) {
    if (moving || !name) return;
    const next = document.getElementById(name);
    const row = rows.find((ids) => ids.includes(name));
    const way = row.indexOf(name) > row.indexOf(panel.id) ? 1 : -1;
    const inside = panel.contains(document.activeElement);
    sessionStorage.setItem(panel.id, '');
    sessionStorage.setItem(name, 'open');
    const others = [];
    for (let part = next; !part.matches('main'); part = part.parentElement) others.push(...[...part.parentElement.children].filter((other) => other !== part && other !== panel));
    const tops = others.map((part) => part.getBoundingClientRect().top);
    const from = panel.getBoundingClientRect();
    // Out of the way, but still where it was on the screen
    if (!calm) panel.style.cssText = `display: block; position: absolute; left: 0; top: 0; margin: 0; width: ${from.width}px; height: ${from.height}px`;
    body.classList.remove(panel.id, ...(name === 'blooms' ? ['grown', 'growing'] : []));
    body.classList.add(name);
    // On a phone the boxes are below each other. The new graph still comes in where the old one was
    scrollBy({ top: next.getBoundingClientRect().top - from.top, behavior: 'instant' });
    arrows();
    if (inside) (next.querySelector(way > 0 ? '.sideways:not(.back)' : '.sideways.back') ?? next.querySelector('.sideways')).focus({ preventScroll: true });
    moving = !calm;
    sky();
    if (!calm) {
        body.classList.add('leaving', 'swapping');
        const off = panel.getBoundingClientRect();
        panel.style.left = `${from.left - off.left}px`;
        panel.style.top = `${from.top - off.top}px`;
        const far = way * (from.width + 40);
        const play = (part, frames) => part.animate(frames, { duration: 600, easing: 'cubic-bezier(.35, .05, .2, 1)', fill: 'both' });
        const moves = others.flatMap((part, i) => {
            const gone = tops[i] - part.getBoundingClientRect().top;
            return Math.abs(gone) < 1 ? [] : play(part, { transform: [`translateY(${gone}px)`, 'translateY(0)'] });
        });
        moves.push(play(panel, { transform: ['none', `translateX(${-far}px)`], opacity: [1, 0] }), play(next, { transform: [`translateX(${far}px)`, 'none'], opacity: [0, 1] }));
        if (next.matches('.vista')) appear(next);
        await Promise.allSettled(moves.map((move) => move.finished));
        panel.style.cssText = '';
        moves.forEach((move) => move.cancel());
        body.classList.remove('leaving', 'swapping');
        moving = false;
    }
    if (panel.id === 'blooms') body.classList.remove('grown', 'growing');
    sky();
    document.getElementById(name).scrollIntoView({ block: 'nearest', behavior: calm ? 'auto' : 'smooth' });
}
// Today's Habits comes to rest on a whole line. CSS scroll snapping does that too, but then the page
// does not scroll on at the end of the list
addEventListener('scrollend', ({ target: list }) => {
    if (!list.matches?.('.todos') || list.scrollTop < 1 || list.scrollTop > list.scrollHeight - list.clientHeight - 2) return;
    const tops = [...list.children].map((habit) => habit.offsetTop - list.children[0].offsetTop);
    const top = tops.reduce((best, line) => Math.abs(line - list.scrollTop) < Math.abs(best - list.scrollTop) ? line : best);
    if (Math.abs(top - list.scrollTop) > 1) list.scrollTo({ top, behavior: calm ? 'auto' : 'smooth' });
}, true);
// Swiping forward goes to the graph of the next box, and back again. Over the days it scrolls them first: only a swipe that starts at the last one goes on
function swipe(target, forward) {
    const panel = target.closest?.('section:has(> .sideways)');
    if (!panel || !beside(panel, forward)) return null;
    const reel = target.closest('.reel');
    if (reel && (forward ? reel.scrollLeft < end(reel) - 2 : reel.scrollLeft > 2)) return null;
    return panel;
}
let touch = null;
addEventListener('touchstart', ({ touches, target, timeStamp }) => {
    touch = touches.length > 1 ? null : { time: timeStamp, x: touches[0].clientX, y: touches[0].clientY, on: swipe(target, true), back: swipe(target, false) };
}, { passive: true });
addEventListener('touchmove', ({ touches, timeStamp }) => {
    // Chrome sometimes sends the end of the swipe before this one late
    if (!touch || timeStamp < touch.time) return;
    const x = touches[0].clientX - touch.x;
    if (Math.abs(touches[0].clientY - touch.y) > Math.max(Math.abs(x), 12)) touch = null;
    else if (Math.abs(x) > 50) {
        const panel = x < 0 ? touch.on : touch.back;
        touch = null;
        if (panel) swapGraph(panel, beside(panel, x < 0));
    }
}, { passive: true });
// Two fingers on a trackpad. One swipe is many small steps, and it keeps rolling for a while
let roll = { time: 0 };
function wheeling(event) {
    if (Math.abs(event.deltaX) <= Math.abs(event.deltaY) || event.shiftKey) return;
    if (event.timeStamp - roll.time > 180) roll = { far: 0, panel: swipe(event.target, event.deltaX > 0) };
    roll.time = event.timeStamp;
    // Over the days they scroll by themselves. Elsewhere the browser would go back a page
    if (roll.panel || !event.target.closest('.reel')) event.preventDefault();
    roll.far += Math.abs(event.deltaX);
    if (!roll.panel || roll.far < 60) return;
    swapGraph(roll.panel, beside(roll.panel, event.deltaX > 0));
    roll.panel = null;
}
// A click that only leaves a number box does not open it
addEventListener('pointerdown', () => { typing = Boolean(document.activeElement.dataset.max); });
addEventListener('click', (event) => {
    if (event.target.matches('.sideways')) return swapGraph(event.target.parentElement, beside(event.target.parentElement, !event.target.matches('.back')));
    const box = event.target.closest('.metric, .target, .run');
    if (box && !event.target.closest('.stepper :is(button, input), .moods, .run a') && !typing) toggleGraph(box);
});

function show(page) {
    const focused = document.activeElement;
    // Someone is still typing: their own save refreshes the page next
    if (focused.matches('main input:not([type=checkbox])') && focused.value !== focused.defaultValue) return;
    const rings = [...document.querySelectorAll('.ring, .tree, .lap')].map((ring) => getComputedStyle(ring).getPropertyValue('--v'));
    const lefts = {};
    document.querySelectorAll('.reel').forEach((reel) => { if (placed.has(reel)) lefts[reel.id] = reel.scrollLeft; });
    // Ticking a habit further down does not throw its list back to the top
    const tops = [...document.querySelectorAll('.todos, .goals, .timeline, #note-list')].map((list) => [list.id, list.scrollTop]);
    const order = [...document.querySelectorAll('.manage')].map((card) => card.id);
    // A habit someone was still writing. Once it is saved, its value is the default one
    const draft = document.getElementById('new');
    for (const part of document.querySelectorAll('[data-live]')) {
        const next = page.getElementById(part.id);
        next.open = part.open;
        part.replaceWith(next);
    }
    if (draft && draft.elements.name.value !== draft.elements.name.defaultValue) document.getElementById('new').replaceWith(draft);
    wind();
    tell();
    // My Habits: ticking an earlier day does not move its card away. It gets its new place on the next visit. A new habit comes first
    const rank = (card) => order.indexOf(card.id);
    [...document.querySelectorAll('.manage')].sort((a, b) => rank(a) - rank(b)).forEach((card) => card.parentElement.append(card));
    // Before anything looks at the new page, so the arrow does not turn again
    arrows();
    stops();
    // Rings and trees move from the old value to the new one
    const news = [...document.querySelectorAll('.ring, .tree, .lap')].map((ring, i) => {
        const value = ring.style.getPropertyValue('--value');
        ring.style.setProperty('--value', rings[i] ?? 0);
        ring.style.transitionDelay = '0s';
        return [ring, value];
    });
    body.getBoundingClientRect();
    news.forEach(([ring, value]) => ring.style.setProperty('--value', value));
    // Only now: measuring earlier would make them jump
    place(lefts);
    for (const [id, top] of tops) if (document.getElementById(id)) document.getElementById(id).scrollTop = top;
    sky();
    if (search.closest('.open')) find();
    if (wheel !== null) turn(wheel);
    // The same button on the new page, or the start of the page when it is gone
    if (focused !== body && !focused.isConnected) (document.getElementById(focused.id) ?? document.getElementById('main')).focus({ preventScroll: true });
}

// The watch on Fitness: its crown shows 7 to 30 days
let shown = Number(sessionStorage.getItem('shown')) || 7;
let ridges = 0;
function wind(to = shown) {
    const watch = document.querySelector('.watch');
    if (!watch) return;
    const box = watch.parentElement;
    if (to !== shown) box.classList.add('wound');
    shown = Math.min(30, Math.max(7, to));
    sessionStorage.setItem('shown', shown);
    // Sizes in em. On a phone there is no room to the side, so the watch gets taller instead
    const more = (shown - 7) / 23;
    const small = box.clientWidth < 620;
    const wide = 33.6 + more * (small ? -7.6 : 7);
    const tall = 23.3 + more * (small ? 19.4 : 4.8);
    const [width, height] = [wide - 3.4, tall - 5.2];
    const size = (columns) => Math.min(6.1, width / columns * .86, height / Math.ceil(shown / columns) / 1.5);
    const columns = [3, 4, 5, 6, 7, 8, 9, 10].reduce((best, count) => size(count) > size(best) ? count : best);
    const pitch = height / Math.ceil(shown / columns);
    box.style.setProperty('--w', wide);
    box.style.setProperty('--h', tall);
    const list = [...watch.querySelectorAll('li')];
    const first = list.length - shown;
    list.forEach((day, i) => {
        const place = Math.max(0, i - first);
        const row = Math.floor(place / columns);
        const inRow = Math.min(columns, shown - row * columns);
        const fresh = i >= first && day.classList.contains('off');
        day.style.setProperty('--x', (place % columns - (inRow - 1) / 2) * width / columns);
        day.style.setProperty('--y', row * pitch + (pitch - size(columns) * 1.32) / 2);
        day.style.setProperty('--s', size(columns));
        // The newest of the added days comes first
        day.style.setProperty('--wait', `${fresh ? (list.length - 8 - i) * .02 : body.classList.contains('ready') ? 0 : place * .1}s`);
        day.classList.toggle('new', fresh);
        day.classList.toggle('off', i < first);
    });
    const days = list.slice(first).map((day) => [Number(day.querySelector('b').textContent), day.querySelector('small').textContent]);
    const total = String(days.reduce((sum, [minutes]) => sum + minutes, 0));
    const [most, name] = days.reduce((best, day) => day[0] > best[0] ? day : best);
    watch.querySelector('p b').textContent = `Last ${shown} days`;
    watch.querySelector('.crown').setAttribute('aria-label', shown < 30 ? 'Show 30 days' : 'Show 7 days');
    const [left, right] = box.querySelectorAll('.tally');
    left.querySelector('p').textContent = shown === 7 ? 'This week' : `Last ${shown} days`;
    const digits = left.querySelector('.digits');
    digits.setAttribute('aria-label', total);
    while (digits.children.length > total.length) digits.lastChild.remove();
    while (digits.children.length < total.length) digits.append(digits.lastChild.cloneNode(true));
    [...total].forEach((digit, i) => { digits.children[i].firstChild.style.cssText = `--d:${digit};--i:${i}`; });
    right.children[0].hidden = !most;
    right.children[1].hidden = Boolean(most);
    if (!most) return;
    right.querySelector('b').textContent = `${most} min`;
    right.querySelectorAll('span').forEach((tile, i) => {
        const text = name.split(' ')[i];
        if (tile.textContent === text) return;
        tile.textContent = text;
        if (!calm) tile.animate([{ rotate: 'x -95deg' }, { rotate: 'x 0deg' }], { duration: 500, delay: i * 90, fill: 'backwards', easing: 'cubic-bezier(.3, 1.5, .5, 1)' });
    });
}
// Its ridges move along: distance is in pixels
function twist(crown, distance) {
    ridges += distance;
    crown.style.setProperty('--turn', `${ridges}px`);
}
let grip = null;
addEventListener('pointerdown', (event) => {
    if (!event.target.matches('.crown') || event.button) return;
    grip = { y: event.clientY, from: shown, moved: false };
    event.target.setPointerCapture(event.pointerId);
});
addEventListener('pointermove', (event) => {
    if (!grip || !event.target.matches('.crown')) return;
    const distance = event.clientY - grip.y;
    if (!grip.moved && Math.abs(distance) < 5) return;
    grip.moved = true;
    event.target.classList.add('held');
    twist(event.target, event.movementY);
    wind(grip.from + Math.round(distance / 7));
});
for (const end of ['pointerup', 'pointercancel']) addEventListener(end, () => {
    document.querySelector('.crown.held')?.classList.remove('held');
    // The click comes right after, and still has to know that this was a drag
    setTimeout(() => { grip = null; });
});
addEventListener('click', (event) => {
    if (!event.target.matches('.crown') || grip?.moved) return;
    const more = shown < 30;
    twist(event.target, more ? 180 : -180);
    wind(more ? 30 : 7);
});
let notches = 0;
addEventListener('wheel', (event) => {
    if (!event.target.matches?.('.crown')) return;
    event.preventDefault();
    const pixels = event.deltaY * (event.deltaMode ? 33 : 1);
    twist(event.target, pixels / 4);
    if (Math.sign(pixels) !== Math.sign(notches)) notches = 0;
    notches += pixels;
    const steps = Math.trunc(notches / 33);
    notches -= steps * 33;
    if (steps) wind(shown + steps);
}, { passive: false });
addEventListener('keydown', (event) => {
    const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
    if (!step || !event.target.matches('.crown')) return;
    event.preventDefault();
    twist(event.target, step * 8);
    wind(shown + step);
});
addEventListener('resize', () => wind());
function tell() {
    const time = document.querySelector('.watch time');
    // The clock of the device, written the way its browser writes times
    if (time) time.textContent = new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
}
wind();
tell();
if (document.querySelector('.watch')) setInterval(tell, 1000);
// Left open over midnight, the page would still show and save yesterday as today
const opened = new Date().toDateString();
addEventListener('visibilitychange', () => { if (!document.hidden && new Date().toDateString() !== opened) location.reload(); });

// Profile pictures: an endless wheel that shows three people
let wheel = null;
let spinning;
let drag;
function turn(to) {
    const people = [...document.querySelectorAll('.strip button')];
    const size = people.length;
    if (!size) return;
    wheel = to ?? Math.max(0, people.findIndex((person) => person.getAttribute('aria-pressed') === 'true'));
    people.forEach((person, i) => {
        person.away = ((i - wheel) % size + size * 1.5) % size - size / 2;
        person.style.setProperty('--away', person.away);
        person.inert = Math.abs(person.away) > 1.4;
    });
}
// Starts fast and slows down, like a roulette
function spin(to) {
    cancelAnimationFrame(spinning);
    if (calm) return turn(to);
    const from = wheel;
    const start = performance.now();
    const time = 500 + 120 * Math.min(Math.abs(to - from), 8);
    const step = (now) => {
        const t = Math.min(Math.max(now - start, 0) / time, 1);
        turn(from + (to - from) * (1 - (1 - t) ** 4));
        if (t < 1) spinning = requestAnimationFrame(step);
    };
    spinning = requestAnimationFrame(step);
}
turn();
addEventListener('pointerdown', (event) => {
    const strip = event.target.closest('.strip');
    if (!strip) return;
    cancelAnimationFrame(spinning);
    drag = { strip, x: event.clientX, wheel, speed: 0, at: wheel, moved: false };
});
addEventListener('pointermove', (event) => {
    if (!drag) return;
    const far = event.clientX - drag.x;
    // A small wobble is still a click. Capturing the pointer keeps a drag from picking someone
    if (!drag.moved && Math.abs(far) < 6) return;
    if (!drag.moved) drag.strip.setPointerCapture(event.pointerId);
    drag.moved = true;
    drag.strip.classList.add('held');
    turn(drag.wheel - far / 88);
    drag.speed = drag.speed * .6 + (wheel - drag.at) * .4;
    drag.at = wheel;
});
for (const end of ['pointerup', 'pointercancel']) addEventListener(end, () => {
    if (!drag) return;
    drag.strip.classList.remove('held');
    // A flick keeps rolling. It always stops with someone in the middle
    spin(Math.round(wheel + drag.speed * 14));
    drag = null;
});

// Rewards: the badges show one habit, or all of them when none is selected
function pick(button) {
    const rows = [...document.querySelectorAll('[data-best]')];
    const one = button.getAttribute('aria-pressed') === 'false' ? button : null;
    const shown = one ? [one] : rows;
    for (const row of rows) row.setAttribute('aria-pressed', row === one);
    const streak = shown.reduce((most, row) => Math.max(most, row.dataset.streak), 0);
    for (const card of document.querySelectorAll('[data-days]')) {
        const days = Number(card.dataset.days);
        const earned = shown.filter((row) => row.dataset.best >= days).length;
        card.classList.toggle('locked', !earned);
        card.querySelector('.bar').style.setProperty('--value', Math.min(1, streak / days));
        card.querySelector('.left').textContent = `${Math.min(streak, days)} of ${days} days`;
        card.querySelector('.earned b').textContent = one ? 'Earned with this habit' : `Earned with ${earned} ${earned === 1 ? 'habit' : 'habits'}`;
    }
    const picked = document.querySelector('.picked');
    picked.querySelector('b').textContent = one ? one.querySelector('b').textContent : 'all your habits';
    picked.querySelector('button').hidden = !one;
    picked.scrollIntoView({ block: 'nearest', behavior: calm ? 'auto' : 'smooth' });
}

addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (!button) return;
    if (button.away !== undefined) spin(Math.round(wheel + button.away));
    if (button.dataset.best || 'streakAll' in button.dataset) return pick(button);
    if (button.dataset.habit) {
        const habit = JSON.parse(button.dataset.habit);
        const form = dialog.querySelector('form');
        form.reset();
        form.name.removeAttribute('aria-invalid');
        form.id.value = habit.id ?? '';
        form.name.value = habit.name ?? '';
        if (habit.category) form.category.value = habit.category;
        document.getElementById('habit-title').textContent = habit.id ? 'Change this habit' : 'What do you want to work on?';
        form.querySelector('.send').textContent = habit.id ? 'Save' : 'Add habit';
        form.querySelector('.ideas').hidden = Boolean(habit.id);
        const remove = form.querySelector('[data-confirm]');
        remove.hidden = !habit.id;
        remove.dataset.about = `"${habit.name}" and all of its history will be gone.`;
        remove.dataset.save = JSON.stringify({ action: 'delete_habit', id: habit.id });
        dress(form);
        popUp(dialog);
        if (habit.id) form.name.focus();
    } else if (button.dataset.idea) {
        button.form.elements.name.value = button.textContent.trim();
        button.form.elements.name.removeAttribute('aria-invalid');
        dress(button.form);
        button.form.elements.name.focus();
    } else if (button.dataset.add) {
        const input = button.parentElement.querySelector('input');
        const old = Number(input.value.replace(',', '.'));
        const least = Number(input.dataset.min ?? 0);
        // From the least it counts as from 0: 1 minute goes to 5, not 6
        const next = Number(Math.min(Math.max((old === least ? 0 : old) + Number(button.dataset.add), least), input.dataset.max).toFixed(input.dataset.decimals));
        if (next === old) return shake(input);
        input.value = next;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    } else if (button.dataset.opens) {
        const box = document.getElementById(button.dataset.opens);
        const input = box.querySelector('input:not([type=hidden])');
        input.value = '';
        mark(input, '');
        popUp(box);
        input.focus();
    } else if (button.dataset.confirm) {
        // Asks first. The Delete button in there does what this one would have done
        button.closest('dialog')?.close();
        document.getElementById('sure-title').textContent = button.dataset.confirm;
        document.getElementById('sure-about').textContent = button.dataset.about;
        document.getElementById('yes').dataset.save = button.dataset.save;
        popUp(document.getElementById('sure'));
    } else if (button.dataset.save) {
        button.closest('dialog')?.close();
        save(JSON.parse(button.dataset.save));
    } else if ('closeDialog' in button.dataset) {
        button.closest('dialog').close();
    }
});

// The page behind a pop-up stays still. Without its scroll bar it would jump, so the bar's place is kept
function popUp(dialog) {
    const page = document.documentElement;
    page.style.setProperty('--bar', `${innerWidth - page.clientWidth}px`);
    const opener = document.activeElement;
    const clicked = !opener.matches(':focus-visible');
    dialog.addEventListener('close', () => {
        if (document.querySelector('dialog[open]')) return;
        // Closed with Escape, the button that was clicked would get the ring meant for the keyboard
        if (clicked) document.activeElement.blur();
        // Saving put a new page in place, with a new button
        else if (!opener.isConnected) (document.getElementById(opener.id) ?? document.getElementById('main')).focus({ preventScroll: true });
    }, { once: true });
    dialog.showModal();
}

// A new or changed habit: the category sets the colour and the ideas, the name sets the icon
function dress(form) {
    const tile = form.querySelector('.cats :checked')?.parentElement;
    form.querySelector('.fold').className = tile ? `fold open ${tile.className}` : 'fold';
    if (!tile) return;
    const name = form.elements.name.value;
    const line = form.querySelector('.line');
    const words = JSON.parse(line.dataset.words);
    const icon = Object.keys(words).find((icon) => new RegExp(words[icon], 'i').test(name)) ?? tile.dataset.icon;
    line.querySelector('use').setAttribute('href', `#icon-${icon}`);
    form.querySelectorAll('.ideas button').forEach((idea) => {
        idea.hidden = idea.dataset.idea !== form.elements.category.value;
        idea.setAttribute('aria-pressed', idea.textContent.trim() === name);
    });
}
addEventListener('input', ({ target }) => { if (target.form?.querySelector('.cats')) dress(target.form); });

// A number that is too high turns red, and in a form also a box that is empty or not right
const wrong = (input) => Boolean((input === search && lost) || (input.form && !input.validity.valid) || (input.dataset.max && !(Number(input.value.replace(',', '.')) <= input.dataset.max)));
function shake(input) {
    input.setAttribute('aria-invalid', true);
    (input.closest('.search') ?? input).animate(calm ? [] : { transform: [0, -7, 7, -5, 5, -2, 0].map((x) => `translateX(${x}px)`) }, 450)
        .onfinish = () => input.setAttribute('aria-invalid', wrong(input));
}
// The whole number is picked on every visit, so typing starts a new one and the cursor never lands in the middle.
// The click comes after the focus and would put the cursor back
for (const visit of ['focusin', 'click']) addEventListener(visit, ({ target }) => { if (target.dataset?.max) target.select(); });
// Enter is the same as clicking somewhere else
addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' || !event.target.dataset.max || event.target.form) return;
    event.preventDefault();
    event.target.blur();
});
// A key or paste that would not leave a number is undone
addEventListener('beforeinput', ({ target }) => {
    if (!target.dataset.max) return;
    target.before = target.value;
    target.fresh = target.selectionEnd - target.selectionStart === target.value.length;
});
addEventListener('input', ({ target }) => {
    if (!target.dataset.max) {
        if (target.form?.noValidate && !target.closest('.even')) target.setAttribute('aria-invalid', target.getAttribute('aria-invalid') === 'true' && wrong(target));
        return;
    }
    const decimals = Number(target.dataset.decimals);
    const undo = !(decimals ? new RegExp(`^\\d{0,2}([.,]\\d{0,${decimals}})?$`) : /^\d{0,6}$/).test(target.value);
    if (undo) target.value = target.before;
    if (undo && target.fresh) target.select();
    if (undo || (wrong(target) && /\d/.test(target.value))) shake(target);
    else target.setAttribute('aria-invalid', false);
});

addEventListener('change', (event) => {
    const input = event.target;
    // In a form, Add says what is wrong. Going back to the old number there would save that one
    if (input.dataset.max && !input.form) {
        // Left empty: back to the last saved number
        if (input.value === '') return void (input.value = input.defaultValue);
        if (wrong(input)) {
            input.value = input.defaultValue;
            return shake(input);
        }
        input.value = Number(input.value.replace(',', '.'));
    }
    if (input.dataset.photo) return savePhoto(input);
    if (!input.dataset.save) return;
    const value = input.type === 'checkbox' ? (input.checked ? 'done' : '') : input.value;
    // The typed value is on its way, so the refresh may replace this field
    input.defaultValue = input.value;
    save({ ...JSON.parse(input.dataset.save), value });
});

// Fitness: the list of activities and the calendar open below their box
const iso = (date) => date.toISOString().slice(0, 10);
const shiftDay = (day, days) => iso(new Date(Date.parse(day) + days * 864e5));
function closePicks(keep) {
    for (const pick of document.querySelectorAll('.pick.open')) {
        if (pick === keep) continue;
        pick.classList.remove('open');
        pick.querySelector('input').setAttribute('aria-expanded', false);
    }
}
function openPick(pick) {
    closePicks(pick);
    if (pick.classList.contains('open')) return;
    const input = pick.querySelector('input');
    if (input.type === 'date') month(pick, input.value);
    else if (input === search) find();
    else if (!narrow(pick, '')) return;
    pick.classList.add('open');
    input.setAttribute('aria-expanded', true);
    pick.querySelector('.pop').scrollIntoView({ block: 'nearest', behavior: calm ? 'auto' : 'smooth' });
}
// Shows the activities with these letters in them, and says how many
function narrow(pick, text) {
    const input = pick.querySelector('input');
    choose(pick, input.readOnly ? [...pick.querySelectorAll('li')].find((li) => li.textContent.trim() === input.value) : null);
    pick.querySelector('ul').scrollTop = 0;
    return [...pick.querySelectorAll('li')].filter((li) => !(li.hidden = !li.textContent.toLowerCase().includes(text.trim().toLowerCase()))).length;
}
function choose(pick, li) {
    pick.querySelectorAll('[role=option]').forEach((other) => other.setAttribute('aria-selected', other === li));
    pick.querySelector('input').setAttribute('aria-activedescendant', li?.id ?? '');
    li?.scrollIntoView({ block: 'nearest' });
}
// Fills in the minutes this activity usually takes, unless they typed their own
function fillMinutes(pick, name) {
    const minutes = pick.closest('form').elements.minutes;
    if (!minutes || minutes.value !== (minutes.dataset.filled ?? minutes.defaultValue)) return;
    const li = [...pick.querySelectorAll('li')].find((li) => li.textContent.trim().toLowerCase() === name.trim().toLowerCase());
    minutes.value = minutes.dataset.filled = li?.dataset.minutes ?? minutes.defaultValue;
}
function take(pick, value) {
    const input = pick.querySelector('input');
    input.value = value;
    if (input.type !== 'date') fillMinutes(pick, value);
    input.removeAttribute('aria-invalid');
    input.focus();
    closePicks();
}
// Six weeks from Sunday, with the month around this day
function month(pick, day) {
    const { value, min, max } = pick.querySelector('input');
    const first = `${day.slice(0, 7)}-01`;
    const start = shiftDay(first, -new Date(first).getUTCDay());
    const name = (date, options) => new Date(date).toLocaleDateString('en-GB', { timeZone: 'UTC', ...options });
    const turnTo = (sign, date, label, off) => `<button type="button" data-month="${date}" aria-label="${label}" ${off ? 'disabled' : ''}>${sign}</button>`;
    const before = shiftDay(first, -1);
    const after = `${shiftDay(first, 31).slice(0, 7)}-01`;
    const days = Array.from({ length: 42 }, (_, i) => shiftDay(start, i));
    pick.querySelector('.pop').innerHTML = `<div>${turnTo('&laquo;', before, 'Month before', before < min)}<b class="title" aria-live="polite">${name(first, { month: 'long', year: 'numeric' })}</b>${turnTo('&raquo;', after, 'Next month', after > max)}`
        + ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'].map((week) => `<b aria-hidden="true">${week}</b>`).join('')
        + days.map((date) => `<button type="button" data-date="${date}" class="${date.slice(0, 7) === first.slice(0, 7) ? '' : 'other'}" aria-pressed="${date === value}" aria-label="${name(date, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}" ${date < min || date > max ? 'disabled' : ''}>${Number(date.slice(8))}</button>`).join('') + '</div>';
}
addEventListener('focusin', ({ target }) => {
    if (target.matches('.pick:has(.pop) input')) openPick(target.closest('.pick'));
    else closePicks(target.closest('.pick'));
});
addEventListener('pointerdown', (event) => {
    closePicks(event.target.closest('.pick'));
    // Picking does not take the cursor out of the box
    if (event.target.closest('.pick li')) event.preventDefault();
});
addEventListener('mousedown', (event) => { if (event.target.closest('.pick ul')) event.preventDefault(); });
addEventListener('click', ({ target }) => {
    const pick = target.closest('.pick');
    if (!pick) return;
    const li = target.closest('[role=option]');
    const { date, month: to } = target.dataset;
    if (target.matches('input[type=file]')) return;
    if (target.matches('input')) openPick(pick);
    else if (li?.dataset.link) go(li);
    else if (li) take(pick, li.textContent.trim());
    else if (date) take(pick, date);
    else if (to) {
        const back = target.nextElementSibling?.matches('.title');
        month(pick, to);
        // The button was drawn again, or there is no further month
        const buttons = [...pick.querySelectorAll('[data-month]')];
        (buttons[back ? 0 : 1].disabled ? buttons[back ? 1 : 0] : buttons[back ? 0 : 1]).focus();
    }
});
addEventListener('input', ({ target }) => {
    const pick = target.closest('.pick');
    if (!pick || target.matches('[type=date], [type=file]')) return;
    openPick(pick);
    if (target === search) return find();
    fillMinutes(pick, target.value);
    if (!narrow(pick, target.value)) closePicks();
});
addEventListener('keydown', (event) => {
    const { key, target } = event;
    const pick = target.closest('.pick');
    if (!pick || target.type === 'file') return;
    const open = pick.classList.contains('open');
    if (key === 'Escape' && open) {
        // Closes the list, not the form around it
        event.preventDefault();
        if (target === search) return closePicks();
        return take(pick, pick.querySelector('input').value);
    }
    if (target.type === 'date') {
        if (!['Enter', ' ', 'ArrowDown'].includes(key)) return;
        event.preventDefault();
        openPick(pick);
        return pick.querySelector('[aria-pressed=true]').focus();
    }
    if (target.dataset.date) {
        const step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[key];
        if (!step) return;
        event.preventDefault();
        const { min, max } = pick.querySelector('input');
        const day = shiftDay(target.dataset.date, step);
        if (day < min || day > max) return;
        month(pick, day);
        return pick.querySelector(`[data-date="${day}"]`).focus();
    }
    if (!target.matches('input')) return;
    const shown = [...pick.querySelectorAll('[role=option]:not([hidden])')];
    const now = shown.findIndex((li) => li.getAttribute('aria-selected') === 'true');
    if (key === 'ArrowDown' || key === 'ArrowUp') {
        event.preventDefault();
        openPick(pick);
        if (shown.length) choose(pick, shown[(now + (key === 'ArrowDown' ? 1 : now < 0 ? 0 : -1) + shown.length) % shown.length]);
    } else if (key === ' ' && target.readOnly && !open) {
        event.preventDefault();
        openPick(pick);
    } else if (key === 'Enter' && target === search) {
        if (open && now >= 0) go(shown[now]);
        else if (lost) shake(search);
    } else if ((key === 'Enter' || (key === ' ' && target.readOnly)) && open && now >= 0) {
        event.preventDefault();
        take(pick, shown[now].textContent.trim());
    }
});

// The search looks through every page. find.php writes the list, and it opens below the box like the others
let lost = false;
const recentKey = `recent${document.getElementById('finds')?.dataset.user}`;
const recent = () => JSON.parse(localStorage.getItem(recentKey) ?? '[]');
const plain = (text) => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f'’]/g, '');
// How many letters differ between what was typed and the start of a word
function slips(typed, word) {
    let row = Array.from({ length: word.length + 1 }, (_, i) => i);
    for (let i = 1; i <= typed.length; i++) {
        const next = [i];
        for (let j = 1; j <= word.length; j++) next[j] = Math.min(row[j] + 1, next[j - 1] + 1, row[j - 1] + (typed[i - 1] !== word[j - 1]));
        row = next;
    }
    return Math.min(...row);
}
function find() {
    const pick = search.closest('.pick');
    const list = pick.querySelector('ul');
    list.querySelectorAll('.about, .forget').forEach((old) => old.remove());
    const all = [...list.children].sort((a, b) => a.id.slice(4) - b.id.slice(4));
    const typed = plain(search.value).split(/\s+/).filter(Boolean);
    const groups = [];
    if (!typed.length) {
        const last = recent().map((link) => all.find((li) => li.dataset.link === link)).filter(Boolean);
        groups.push(['Recent', last], ['Suggested', all.slice(0, 10).filter((li) => !last.includes(li))]);
    } else {
        // The title counts most, then where it is, then the other words
        const scores = new Map(all.map((li) => {
            const [title, where, more] = [li.querySelector('b').textContent, li.querySelector('small').textContent, li.dataset.words].map(plain);
            const query = typed.join(' ');
            const has = typed.every((word) => `${title} ${where} ${more}`.includes(word));
            return [li, !has ? 0 : title === query ? 6 : title.startsWith(query) ? 5 : typed.every((word) => ` ${title}`.includes(` ${word}`)) ? 4 : typed.every((word) => title.includes(word)) ? 3 : typed.every((word) => ` ${title} ${where}`.includes(` ${word}`)) ? 2 : 1];
        }));
        const found = all.filter((li) => scores.get(li)).sort((a, b) => scores.get(b) - scores.get(a));
        // A small typing mistake: one wrong letter, or two in a long word
        const close = found.length ? [] : all.filter((li) => {
            const words = plain(`${li.querySelector('b').textContent} ${li.dataset.words}`).split(/\s+/);
            return typed.every((one) => words.some((word) => slips(one, word) <= (one.length > 6 ? 2 : one.length > 3 ? 1 : 0)));
        });
        groups.push(['', found], ['Did you mean', close]);
    }
    const shown = groups.flatMap(([, part]) => part);
    lost = !shown.length;
    search.setAttribute('aria-invalid', lost);
    all.forEach((li) => { li.hidden = !shown.includes(li); });
    list.append(...groups.flatMap(([name, part]) => {
        const about = Object.assign(document.createElement('li'), { className: 'about', textContent: name, role: 'presentation' });
        const button = (textContent, className, label, keep) => {
            const made = Object.assign(document.createElement('button'), { type: 'button', textContent, className, ariaLabel: label });
            // Stops here, or the click would also open the search it sits on
            made.onclick = (event) => { event.stopPropagation(); localStorage.setItem(recentKey, JSON.stringify(recent().filter(keep))); search.focus(); find(); };
            return made;
        };
        if (name === 'Recent') {
            about.append(button('Clear', '', 'Clear all recent searches', () => false));
            part.forEach((li) => li.append(button('×', 'forget', `Remove ${li.querySelector('b').textContent} from recent`, (link) => link !== li.dataset.link)));
        }
        return name && part.length ? [about, ...part] : part;
    }), ...all.filter((li) => li.hidden));
    if (lost) list.prepend(Object.assign(document.createElement('li'), { className: 'about', role: 'status', textContent: 'Nothing found. Try another word.' }));
    list.scrollTop = 0;
    choose(pick, typed.length ? shown[0] : null);
}
function go(li) {
    const { link } = li.dataset;
    localStorage.setItem(recentKey, JSON.stringify([link, ...recent().filter((other) => other !== link)].slice(0, 5)));
    search.value = '';
    closePicks();
    search.blur();
    const to = new URL(link, location.href);
    const page = (path) => path.replace(/index\.php$/, '');
    if (link[0] !== '#' && (page(to.pathname) !== page(location.pathname) || to.search)) location.href = to;
    else if (to.hash) reveal(to.hash.slice(1));
    else scrollTo({ top: 0, behavior: calm ? 'auto' : 'smooth' });
}
// Scrolls to a part of the page and draws a soft grey ring around it for a moment
async function reveal(id) {
    if (id === 'habit-form') return document.querySelector('.sidebar [data-habit]').click();
    // A graph has to open first
    if (rows.flat().includes(id) && !body.classList.contains(id)) await toggleGraph(document.querySelector(`[aria-controls=${id}]`).closest('section'));
    const part = document.getElementById(id) ?? document.querySelector(`#main [name="${CSS.escape(id)}"]`);
    const spot = part?.closest('.metric, .achievement, li, .fields label, .card');
    if (!spot) return;
    const ring = spot.matches('label') && part.offsetHeight ? part : spot;
    // The pop-up of a fire or medal opens too
    spot.querySelector(':scope > [aria-expanded=false]:not(.peek)')?.setAttribute('aria-expanded', true);
    const tall = spot.offsetHeight > innerHeight * .8;
    (tall ? part : spot).scrollIntoView({ block: tall && part === spot ? 'start' : 'center', behavior: calm ? 'auto' : 'smooth' });
    const borderRadius = parseFloat(getComputedStyle(ring).borderTopLeftRadius) ? getComputedStyle(ring).borderRadius : '18px';
    ring.animate({ outline: ['transparent', '#a9b2c6', '#a9b2c6', 'transparent'].map((color) => `3px solid ${color}`), outlineOffset: ring.matches('li') ? '-3px' : '3px', borderRadius, offset: [0, .2, .6, 1], easing: 'ease-in-out' }, 2200);
}
// Links from another page end in # and the part. It is taken off, so a refresh does not jump there again
if (location.hash.length > 1) addEventListener('load', () => {
    const id = decodeURIComponent(location.hash.slice(1));
    history.replaceState(null, '', location.pathname + location.search);
    reveal(id);
});

// Crops to a small square here, so a big photo never has to be uploaded or stored
async function savePhoto(input) {
    const size = Number(input.dataset.photo);
    const canvas = Object.assign(document.createElement('canvas'), { width: size, height: size });
    try {
        const picture = await createImageBitmap(input.files[0]);
        const side = Math.min(picture.width, picture.height);
        const pen = canvas.getContext('2d');
        pen.fillStyle = '#fff';
        pen.fillRect(0, 0, size, size);
        pen.drawImage(picture, (picture.width - side) / 2, (picture.height - side) / 2, side, side, 0, 0, size, size);
    } catch {
        return say('That picture did not open. Try a JPG or PNG.');
    }
    const values = new FormData();
    values.set('action', 'photo');
    values.set('photo', await new Promise((done) => canvas.toBlob(done, 'image/jpeg', .85)));
    if (await save(values)) say('Your picture is saved.', true);
}

// Profile boxes turn green or red like the login page
function mark(input, problem) {
    const label = input.closest('label');
    label.classList.toggle('bad', Boolean(problem));
    // Only the server knows if the current password is right, so it never turns green
    label.classList.toggle('good', !problem && input.value !== '' && input.name !== 'password');
    input.setAttribute('aria-invalid', Boolean(problem));
    const text = label.querySelector('.problem') ?? label.appendChild(Object.assign(document.createElement('span'), { className: 'problem' }));
    text.textContent = problem;
    return !problem;
}

function problemWith(input) {
    if (input.validity.valueMissing) return 'This is required';
    if (input.name === 'new' && (input.value.length < 6 || input.value.includes(' '))) return 'Use at least 6 characters and no spaces';
    if (input.name === 'repeat' && input.value !== input.form.elements.new.value) return 'The new passwords do not match';
    if (input.type === 'date' && !input.validity.valid) return 'That date does not look right';
    return input.validity.valid ? '' : 'Please enter a valid email';
}

addEventListener('focusout', async (event) => {
    const input = event.target;
    if (!input.matches('.even input, .even select')) return;
    // Tabbing through an empty box is not a mistake yet
    if (input.value === '' && input.defaultValue === '' && !input.validity.badInput) return;
    const problem = problemWith(input);
    if (problem || input.name !== 'email' || input.value === input.dataset.own) return mark(input, problem);
    const email = input.value;
    const answer = await fetch('../php/valmail.php', { method: 'POST', body: JSON.stringify({ email }) }).then((r) => r.json()).catch(() => null);
    if (answer && input.value === email) mark(input, answer.exists ? 'Another account already uses that email' : '');
});
addEventListener('input', (event) => {
    if (!event.target.matches('.even input, .even select, .bad input')) return;
    event.target.closest('label').classList.remove('good', 'bad');
    event.target.removeAttribute('aria-invalid');
});

addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.target;
    if (form.matches('.even')) {
        const wrong = [...form.querySelectorAll('input:not([type=hidden]), select')].filter((input) => !mark(input, problemWith(input)));
        if (wrong.length) return wrong[0].focus();
    }
    else {
        const wrongs = [...form.querySelectorAll('input')].filter(wrong);
        wrongs.forEach(shake);
        if (wrongs.length) return wrongs[0].focus();
    }
    const values = new FormData(form);
    form.querySelectorAll('input').forEach((input) => { input.defaultValue = input.value; });
    if (!await save(values, form)) return;
    dialog.close();
    if (form.dataset.done) say(form.dataset.done, true);
});

// The claw of the logo has torn the New Habit button open. The light inside drifts, and the tears widen under the cursor.
// A browser without WebGL shows the plain button
const CLAWS = `#version 300 es
precision highp float;
uniform vec2 size;
uniform float t, open;
out vec4 color;
// Everything repeats every 64 steps, so the light can start again after 160 seconds without a jump
float hash(vec2 p) { p = fract(mod(p, 64.) * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); }
float noise(vec2 p) {
    vec2 i = floor(p), f = fract(p);
    f = f * f * (3. - 2. * f);
    return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + 1.), f.x), f.y);
}
float clouds(vec2 p) { float sum = 0., part = .5; for (int i = 0; i < 5; i++) { sum += part * noise(p); p *= 2.; part *= .5; } return sum; }
void main() {
    vec2 p = (gl_FragCoord.xy / size.y - vec2(size.x / size.y, 1) / 2.) * 64.;
    color = vec4(0);
    for (int i = 0; i < 3; i++) {
        float n = float(i), reach = (i == 1 ? 24. : 18.5) + open * 2.;
        vec2 a = p - vec2(n * 15. - 15., i == 1 ? 0. : 1.);
        a.x -= a.y * .42 + a.y * a.y * .004;
        float s = a.y / reach, inside = step(abs(s), 1.);
        float taper = pow(max(1. - s * s, 0.), .75) * (1. + .45 * s);
        float wide = taper * (1.9 + open * 2.5 + (noise(vec2(a.y * .45, n * 9.)) - .5) * (.7 + open * .8) + (noise(vec2(a.y * 1.6, n * 5.)) - .5) * (.5 + open * .3) + .2 * sin(t * 1.9635 + n));
        float d = abs(a.x + (noise(vec2(a.y * .22, n * 3.)) - .5) * 1.8) - wide;
        float light = clouds(vec2(p.x * .09 + n, p.y * .07 - t * .4));
        vec3 glow = mix(vec3(.1, .01, .24), vec3(.62, .1, .98), smoothstep(.25, .7, light));
        glow = mix(glow, vec3(1, .72, 1), smoothstep(.58, .85, light + open * .1)) * (1. + open * .2) * mix(.35, 1., smoothstep(0., 2.2, (a.x > 0. ? 1.6 : 0.) - d));
        // The torn edge: a shadow on the left, light on the right
        float edge = smoothstep(2., .3, d) * inside * .8 * smoothstep(0., .3, taper);
        vec4 rim = vec4(a.x > 0. ? vec3(1) : vec3(.66, .66, .76), 1) * edge;
        color = rim + color * (1. - edge);
        float tear = smoothstep(.5, -.5, d) * inside;
        color = vec4(glow, 1) * tear + color * (1. - tear);
    }
}`;
function claw(button) {
    const canvas = document.createElement('canvas');
    const gl = canvas.getContext('webgl2');
    if (!gl) return;
    const program = gl.createProgram();
    for (const [type, code] of [[gl.VERTEX_SHADER, '#version 300 es\nvoid main() { gl_Position = vec4(gl_VertexID % 2 * 4 - 1, gl_VertexID / 2 * 4 - 1, 0, 1); }'], [gl.FRAGMENT_SHADER, CLAWS]]) {
        const shader = gl.createShader(type);
        gl.shaderSource(shader, code);
        gl.compileShader(shader);
        gl.attachShader(program, shader);
    }
    gl.linkProgram(program);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) return;
    gl.useProgram(program);
    const at = (name) => gl.getUniformLocation(program, name);
    const [size, time, opening] = [at('size'), at('t'), at('open')];
    canvas.ariaHidden = 'true';
    button.append(canvas);
    canvas.width = canvas.clientWidth * 2;
    canvas.height = canvas.clientHeight * 2;
    gl.viewport(0, 0, canvas.width, canvas.height);
    gl.uniform2f(size, canvas.width, canvas.height);
    let open = 0, last = 0;
    // Thirty pictures a second are plenty for this light, and none while the menu is closed
    let seen = true;
    new IntersectionObserver(([spot]) => { if (spot.isIntersecting && !seen) requestAnimationFrame(draw); seen = spot.isIntersecting; }).observe(canvas);
    const draw = (now) => {
        if (!seen) return;
        open += (button.matches(':hover, :focus-visible') - open) * (1 - Math.exp((last - now) / 180));
        last = now;
        gl.uniform1f(time, now / 1000 % 160);
        gl.uniform1f(opening, calm ? 0 : open);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
        if (!calm) setTimeout(requestAnimationFrame, 25, draw);
    };
    requestAnimationFrame(draw);
}
document.querySelectorAll('.sidebar .btn, .torn').forEach(claw);

// The frames of the boxes have hundreds of small moving leaves. Left alone, they are drawn 60 times a second, which makes the whole
// page lag. So their clocks are moved on from here, 20 times a second, and only for the boxes in sight
const clocks = new WeakMap();
function decorate() {
    setTimeout(requestAnimationFrame, 45, decorate);
    if (body.matches('.leaving, .growing')) return;
    const now = performance.now();
    for (const box of document.querySelectorAll('.frame, .emblem')) {
        const { top, bottom, width } = box.getBoundingClientRect();
        if (!width || bottom < 0 || top > innerHeight) continue;
        if (!clocks.has(box)) clocks.set(box, box.getAnimations({ subtree: true }).filter((move) => move.effect.getTiming().iterations === Infinity).map((move) => {
            move.pause();
            return [move, (move.currentTime ?? 0) - now];
        }));
        for (const [move, start] of clocks.get(box)) move.currentTime = now + start;
    }
}
if (!calm) requestAnimationFrame(decorate);
