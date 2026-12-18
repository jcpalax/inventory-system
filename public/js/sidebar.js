const sidebar = document.querySelector('[data-sidebar]');
const toggle = document.querySelector('[data-sidebar-toggle]');
const closeButton = document.querySelector('[data-sidebar-close]');

if (sidebar && toggle && closeButton) {
    const closeSidebar = () => {
        document.body.classList.remove('sidebar-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open navigation menu');
        closeButton.hidden = true;
    };

    toggle.addEventListener('click', () => {
        const isOpen = document.body.classList.toggle('sidebar-open');
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
        closeButton.hidden = !isOpen;
    });

    closeButton.addEventListener('click', closeSidebar);
    sidebar.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            closeSidebar();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });
    window.matchMedia('(min-width: 801px)').addEventListener('change', (event) => {
        if (event.matches) {
            closeSidebar();
        }
    });
}
