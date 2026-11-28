import './bootstrap';

const sidebar = document.querySelector('#sidebar');
const menuToggle = document.querySelector('[data-menu-toggle]');
const menuOverlay = document.querySelector('[data-menu-close]');

function setMenuOpen(isOpen) {
    sidebar?.classList.toggle('is-open', isOpen);
    menuOverlay?.classList.toggle('is-visible', isOpen);
    menuToggle?.setAttribute('aria-expanded', String(isOpen));
}

menuToggle?.addEventListener('click', () => {
    setMenuOpen(!sidebar?.classList.contains('is-open'));
});

menuOverlay?.addEventListener('click', () => setMenuOpen(false));

document.querySelector('[data-password-toggle]')?.addEventListener('click', (event) => {
    const button = event.currentTarget;
    const password = document.querySelector('#password');
    if (!password) return;

    const shouldShow = password.type === 'password';
    password.type = shouldShow ? 'text' : 'password';
    button.setAttribute('aria-label', shouldShow ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
});
