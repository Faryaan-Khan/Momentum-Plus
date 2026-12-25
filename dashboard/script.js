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
addEventListener('click', (event) => {
    closeDropdowns(event.target.closest('.dropdown'));
    if (phone.matches && body.classList.contains('toggled') && !event.target.closest('.sidebar, .menu')) menuButton.click();
});
addEventListener('keydown', (event) => { if (event.key === 'Escape') closeDropdowns(); });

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
async function save(values) {
    const turn = ++latest;
    let saved = false;
    try {
        const answer = await fetch('save.php', { method: 'POST', headers: { 'X-Momentum': '1' }, body: values instanceof FormData ? values : new URLSearchParams(values) });
        if (answer.redirected) return location.reload();
        saved = answer.ok;
        if (!saved) say(answer.status === 400 ? await answer.text() : 'That did not save. Please try again.');
        // A refused form keeps what was typed
        if (!saved && values instanceof FormData) return false;
        const html = await (await fetch(location.href)).text();
        if (turn === latest) show(new DOMParser().parseFromString(html, 'text/html'));
    } catch {
        say('That did not save. Check your connection and try again.');
    }
    return saved;
}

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
    if (focused.id) document.getElementById(focused.id)?.focus({ preventScroll: true });
}

addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (!button) return;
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
        input.value = Math.min(Math.max(Number(input.value) + Number(button.dataset.add), 0), input.max);
        input.dispatchEvent(new Event('change', { bubbles: true }));
    } else if (button.dataset.save && (!button.dataset.confirm || confirm(button.dataset.confirm))) {
        save(JSON.parse(button.dataset.save));
    } else if ('closeDialog' in button.dataset) {
        dialog.close();
    }
});

addEventListener('change', (event) => {
    const input = event.target;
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

addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.target;
    const values = new FormData(form);
    form.querySelectorAll('input').forEach((input) => { input.defaultValue = input.value; });
    if (!await save(values)) return;
    dialog.close();
    if (form.dataset.done) say(form.dataset.done, true);
});
