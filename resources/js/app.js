import './bootstrap';

// Menu, drawer, dan dialog sederhana tanpa dependency tambahan.
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-toggle]');
    if (toggle) {
        const target = document.getElementById(toggle.dataset.toggle);
        if (target) {
            const open = target.classList.toggle('hidden') === false;
            toggle.setAttribute('aria-expanded', String(open));
            if (open) target.querySelector('a, button, input')?.focus();
        }
    }

    const confirmEl = event.target.closest('[data-confirm]');
    if (confirmEl && !window.confirm(confirmEl.dataset.confirm)) {
        event.preventDefault();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('[data-dismissable]:not(.hidden)').forEach((el) => {
        el.classList.add('hidden');
        document.querySelector(`[data-toggle="${el.id}"]`)?.setAttribute('aria-expanded', 'false');
    });
});

// Toast otomatis hilang.
document.querySelectorAll('[data-toast]').forEach((toast) => {
    setTimeout(() => toast.remove(), 5000);
    toast.querySelector('button')?.addEventListener('click', () => toast.remove());
});

// Reader: layar penuh.
document.querySelector('[data-fullscreen]')?.addEventListener('click', () => {
    const frame = document.getElementById('reader-frame');
    if (frame?.requestFullscreen) frame.requestFullscreen();
});
