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

// Sidebar: open by default on desktop, closed on phones
const menuState = () => menuButton.setAttribute('aria-expanded', phone.matches === body.classList.contains('toggled'));
menuButton.addEventListener('click', () => { body.classList.toggle('toggled'); menuState(); });
phone.addEventListener('change', () => { body.classList.remove('toggled'); menuState(); });
menuState();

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
addEventListener('keydown', (event) => { if (event.key === 'Escape') { closeDropdowns(); closePopups(); document.activeElement.closest('.achievement button')?.blur(); } });

// The four boxes play their animation first, then open their page
addEventListener('click', (event) => {
    const box = event.target.closest('a.award');
    if (!box || calm || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    if (box.classList.contains('go')) return;
    const wait = Number(box.dataset.wait ?? 750);
    box.classList.add('go');
    if (box.dataset.wait) setTimeout(() => leave(box.querySelector('.sheet')), wait - 800);
    setTimeout(() => { location.href = box.href; }, wait);
});
// Also when the browser's back button brings the page back as it was
addEventListener('pageshow', () => {
    document.querySelector('.go')?.classList.remove('go');
    document.querySelector('.veil')?.remove();
});

// The dashboard fades away. With the open book, the whole book flies towards you
function leave(page) {
    const veil = document.body.appendChild(Object.assign(document.createElement('div'), { className: 'veil' }));
    veil.animate({ backgroundColor: ['transparent', getComputedStyle(body).getPropertyValue('--bg')] }, { duration: 400, delay: page ? 300 : 350, fill: 'forwards' });
    if (!page) return;
    const { left, top, width, height } = page.getBoundingClientRect();
    const zoom = 1.2 * Math.max(innerWidth / width, innerHeight / height);
    const sheet = veil.appendChild(page.cloneNode());
    // Drawn at its final size and shrunk onto the book, so it stays sharp
    Object.assign(sheet.style, { width: `${width * zoom}px`, height: `${height * zoom}px` });
    sheet.animate({ transform: [`translate(${left}px, ${top}px) scale(${1 / zoom})`, `translate(${(innerWidth - width * zoom) / 2}px, ${(innerHeight - height * zoom) / 2}px)`] }, { duration: 800, easing: 'cubic-bezier(.6, 0, .7, .5)', fill: 'forwards' });
    sheet.animate({ opacity: [1, 0] }, { duration: 300, delay: 480, fill: 'forwards' });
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

function filter() {
    const query = search.value.trim().toLowerCase();
    for (const item of document.querySelectorAll('[data-search]')) item.hidden = !item.textContent.toLowerCase().includes(query);
}
search.addEventListener('input', filter);

// Saves, then swaps in the page the server now shows, so every number stays correct
async function save(values, form) {
    const turn = ++latest;
    let saved = false;
    try {
        const answer = await fetch('save.php', { method: 'POST', headers: { 'X-Momentum': '1' }, body: values instanceof FormData ? values : new URLSearchParams(values) });
        if (answer.redirected) return location.reload();
        saved = answer.ok;
        const field = form?.elements[answer.headers.get('X-Field')];
        if (field) mark(field, await answer.text());
        else if (!saved) say(answer.status === 400 ? await answer.text() : 'That did not save. Please try again.');
        // A refused form keeps what was typed
        if (!saved && values instanceof FormData) return false;
        await refresh(turn);
    } catch {
        say(saved ? 'Saved, but the page could not update. Refresh it to see the change.' : 'That did not save. Check your connection and try again.');
    }
    return saved;
}

async function refresh(turn) {
    const html = await (await fetch(location.href)).text();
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

function show(page) {
    const focused = document.activeElement;
    // Someone is still typing: their own save refreshes the page next
    if (focused.matches('main input:not([type=checkbox])') && focused.value !== focused.defaultValue) return;
    const rings = [...document.querySelectorAll('.ring')].map((ring) => ring.style.getPropertyValue('--value'));
    for (const part of document.querySelectorAll('[data-live]')) {
        const next = page.getElementById(part.id);
        next.open = part.open;
        part.replaceWith(next);
    }
    // Rings move from the old value to the new one
    document.querySelectorAll('.ring').forEach((ring, i) => {
        const value = ring.style.getPropertyValue('--value');
        ring.style.setProperty('--value', rings[i] ?? 0);
        ring.getBoundingClientRect();
        ring.style.setProperty('--value', value);
    });
    filter();
    if (wheel !== null) turn(wheel);
    if (focused.id) document.getElementById(focused.id)?.focus({ preventScroll: true });
}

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
        form.id.value = habit.id ?? '';
        form.name.value = habit.name ?? '';
        if (habit.category) form.category.value = habit.category;
        document.getElementById('habit-title').textContent = habit.id ? 'Edit Habit' : 'New Habit';
        dialog.showModal();
        form.name.focus();
    } else if (button.dataset.add) {
        const input = button.parentElement.querySelector('input');
        const old = Number(input.value.replace(',', '.'));
        const next = Number(Math.min(Math.max(old + Number(button.dataset.add), 0), input.dataset.max).toFixed(input.dataset.decimals));
        if (next === old) return shake(input);
        input.value = next;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    } else if (button.dataset.save && (!button.dataset.confirm || confirm(button.dataset.confirm))) {
        save(JSON.parse(button.dataset.save));
    } else if ('closeDialog' in button.dataset) {
        dialog.close();
    }
});

// Sleep, water and steps: a number that is too high turns red
const wrong = (input) => !(Number(input.value.replace(',', '.')) <= input.dataset.max);
function shake(input) {
    input.setAttribute('aria-invalid', true);
    input.animate(calm ? [] : { transform: [0, -7, 7, -5, 5, -2, 0].map((x) => `translateX(${x}px)`) }, 450)
        .onfinish = () => input.setAttribute('aria-invalid', wrong(input));
}
// A key or paste that would not leave a number is undone
addEventListener('beforeinput', ({ target }) => { if (target.dataset.max) target.before = target.value; });
addEventListener('input', ({ target }) => {
    if (!target.dataset.max) return;
    const decimals = Number(target.dataset.decimals);
    const undo = !(decimals ? new RegExp(`^\\d{0,2}([.,]\\d{0,${decimals}})?$`) : /^\d{0,6}$/).test(target.value);
    if (undo) target.value = target.before;
    if (undo || (wrong(target) && /\d/.test(target.value))) shake(target);
    else target.setAttribute('aria-invalid', false);
});

addEventListener('change', (event) => {
    const input = event.target;
    if (input.dataset.max && input.value !== '') {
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
    if (!event.target.matches('.even input, .even select')) return;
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
    const values = new FormData(form);
    form.querySelectorAll('input').forEach((input) => { input.defaultValue = input.value; });
    if (!await save(values, form)) return;
    dialog.close();
    if (form.dataset.done) say(form.dataset.done, true);
});
