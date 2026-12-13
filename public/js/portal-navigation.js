(() => {
    const sidebar = document.getElementById('portalSidebar');
    const toggle = document.getElementById('portalSidebarToggle');
    const desktop = window.matchMedia('(min-width: 992px)');
    let opening = false;

    function closeDrawerOnDesktop() {
        if (desktop.matches && !opening) {
            bootstrap.Offcanvas.getInstance(sidebar)?.hide();
        }
    }

    sidebar.addEventListener('show.bs.offcanvas', (event) => {
        if (desktop.matches) {
            event.preventDefault();
            return;
        }

        opening = true;
        toggle.setAttribute('aria-expanded', 'true');
    });

    sidebar.addEventListener('shown.bs.offcanvas', () => {
        opening = false;
        closeDrawerOnDesktop();
    });

    sidebar.addEventListener('hidden.bs.offcanvas', () => {
        sidebar.removeAttribute('aria-hidden');
        toggle.setAttribute('aria-expanded', 'false');
    });

    desktop.addEventListener('change', closeDrawerOnDesktop);
})();
