// The pages around emails: forgot.html sends a link, reset.html and confirm.html are what the links open
const form = document.getElementById('form');
const page = location.pathname.split('/').pop().replace('.html', '');
const token = location.hash.slice(1);
const button = form.querySelector('.login-btn');

// Takes the token out of the address bar and the history
if (token) history.replaceState(null, '', location.pathname);
// The email can be opened in a tab that already shows this page
addEventListener('hashchange', () => location.reload());

function tell(title, text) {
    document.getElementById('title').textContent = title;
    document.getElementById('text').textContent = text;
}

function showError(input, message) {
    const group = input.closest('.form-group');
    group.classList.toggle('error', Boolean(message));
    const line = group.querySelector('.error-message');
    line.classList.toggle('show', Boolean(message));
    if (message) line.textContent = message;
}

async function send(values) {
    button.classList.add('loading');
    button.disabled = true;
    try {
        return await (await fetch(`../php/${page}.php`, { method: 'POST', body: new URLSearchParams(values) })).json();
    } catch {
        return { error: 'That did not work. Please try again.' };
    } finally {
        button.classList.remove('loading');
        button.disabled = false;
    }
}

function show(result) {
    if (result.success) {
        if (page === 'forgot') {
            form.hidden = true;
            return tell('Check your email', 'If this email has an account, a link is on its way. It works for 30 minutes and can be in your spam folder.');
        }
        form.hidden = true;
        tell('Done!', page === 'reset' ? 'Your new password is saved. Sign in with it now.' : 'Your email is confirmed.');
        return setTimeout(() => location.replace(result.redirect), 1500);
    }
    if (result.password) {
        form.hidden = false;
        tell('Almost there', 'Enter the password you signed up with');
        return form.querySelector('input').focus();
    }
    if (form.hidden || result.old || result.login) {
        form.hidden = true;
        return tell(result.login ? 'Sign in first' : 'That did not work', result.error);
    }
    showError(form.querySelector('input'), result.error);
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (button.disabled) return;
    const values = Object.fromEntries(new FormData(form));
    const [first, second] = form.querySelectorAll('input');
    if (page === 'forgot' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email.trim())) return showError(first, 'Please enter a valid email');
    if (page === 'reset' && (values.pwd.length < 6 || /\s/.test(values.pwd))) return showError(first, 'Use at least 6 characters and no spaces');
    if (page === 'reset' && values.pwd !== values.repeat) return showError(second, 'Passwords do not match');
    if (page === 'confirm' && !values.pwd) return showError(first, 'Password is required');
    show(await send({ ...values, token }));
});

form.addEventListener('input', (event) => showError(event.target, ''));
for (const toggle of form.querySelectorAll('.password-toggle')) {
    toggle.addEventListener('click', () => {
        const input = toggle.closest('.input-group').querySelector('input');
        input.type = input.type === 'password' ? 'text' : 'password';
        toggle.classList.toggle('show-password', input.type === 'text');
    });
}

if (page === 'reset' && !token) show({ old: true, error: 'Open the link in your email to choose a new password.' });
if (page === 'confirm' && token) {
    tell('One moment...', 'Your email is being confirmed');
    send({ token }).then(show);
}
