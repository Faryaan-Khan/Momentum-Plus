const body = document.body;
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
const list = document.getElementById('habits');
const dialog = document.getElementById('new-habit');
const form = dialog.querySelector('form');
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

function updateTarget() {
    const total = list.children.length;
    const done = list.querySelectorAll(':checked').length;
    document.getElementById('ring').style.setProperty('--value', done / total);
    document.getElementById('percent').textContent = `${Math.round(100 * done / total)}%`;
    document.getElementById('summary').textContent = `${done} of ${total} habits done`;
}
list.addEventListener('change', updateTarget);

document.getElementById('search').addEventListener('input', (event) => {
    const query = event.target.value.trim().toLowerCase();
    for (const item of list.children) item.hidden = !item.textContent.toLowerCase().includes(query);
});

document.querySelectorAll('[data-open-dialog]').forEach((b) => b.addEventListener('click', () => { form.reset(); dialog.showModal(); }));
dialog.querySelector('[data-close-dialog]').addEventListener('click', () => dialog.close());
form.addEventListener('submit', () => {
    const item = list.firstElementChild.cloneNode(true);
    const label = item.querySelector('span');
    item.className = 'habit purple';
    item.hidden = false;
    item.querySelector('input').checked = false;
    label.firstElementChild.textContent = form.category.value;
    label.lastChild.textContent = form.title.value;
    list.append(item);
    updateTarget();
});
