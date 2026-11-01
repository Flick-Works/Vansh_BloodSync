document.querySelectorAll('.mobile-nav-toggle').forEach(button => {
    button.addEventListener('click', () => {
        const navbar = button.closest('.navbar');
        const isOpen = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!isOpen));
        button.setAttribute('aria-label', isOpen ? 'Open navigation menu' : 'Close navigation menu');
        button.querySelector('.mobile-nav-toggle-icon').textContent = isOpen ? '☰' : '×';
        navbar.classList.toggle('is-menu-open', !isOpen);
    });
});

document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;

    document.querySelectorAll('.mobile-nav-toggle[aria-expanded="true"]').forEach(button => {
        button.setAttribute('aria-expanded', 'false');
        button.setAttribute('aria-label', 'Open navigation menu');
        button.querySelector('.mobile-nav-toggle-icon').textContent = '☰';
        button.closest('.navbar').classList.remove('is-menu-open');
        button.focus();
    });
});
