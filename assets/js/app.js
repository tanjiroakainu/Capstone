(function () {
    const toggle = document.querySelector('.menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    const mobileMenu = window.matchMedia('(max-width: 900px)');

    if (toggle && sidebar) {
        const setMenuOpen = (open, restoreFocus) => {
            const shouldOpen = open && mobileMenu.matches;
            sidebar.classList.toggle('open', shouldOpen);
            if (overlay) {
                overlay.hidden = !shouldOpen;
            }
            document.body.classList.toggle('nav-open', shouldOpen);
            toggle.setAttribute('aria-expanded', String(shouldOpen));
            toggle.setAttribute('aria-label', shouldOpen ? 'Close navigation' : 'Open navigation');

            if (shouldOpen) {
                sidebar.querySelector('a[href]')?.focus();
            } else if (restoreFocus) {
                toggle.focus();
            }
        };

        toggle.addEventListener('click', () => {
            setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true', false);
        });

        overlay?.addEventListener('click', () => setMenuOpen(false, true));

        sidebar.querySelectorAll('a[href]').forEach((link) => {
            link.addEventListener('click', () => setMenuOpen(false, false));
        });

        document.addEventListener('keydown', (event) => {
            if (toggle.getAttribute('aria-expanded') !== 'true') {
                return;
            }

            if (event.key === 'Escape') {
                setMenuOpen(false, true);
                return;
            }

            if (event.key === 'Tab') {
                const links = [...sidebar.querySelectorAll('a[href]')];
                const firstLink = links[0];
                const lastLink = links[links.length - 1];
                if (event.shiftKey && (document.activeElement === toggle || document.activeElement === firstLink)) {
                    event.preventDefault();
                    lastLink.focus();
                } else if (!event.shiftKey && document.activeElement === toggle) {
                    event.preventDefault();
                    firstLink.focus();
                } else if (!event.shiftKey && document.activeElement === lastLink) {
                    event.preventDefault();
                    toggle.focus();
                }
            }
        });

        const syncMenuToViewport = () => {
            if (!mobileMenu.matches) {
                setMenuOpen(false, false);
            }
        };
        if (typeof mobileMenu.addEventListener === 'function') {
            mobileMenu.addEventListener('change', syncMenuToViewport);
        } else {
            mobileMenu.addListener(syncMenuToViewport);
        }
    }

    document.querySelectorAll('[data-confirm]').forEach((element) => {
        element.addEventListener('click', (event) => {
            if (!window.confirm(element.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-filter-table]').forEach((input) => {
        input.addEventListener('input', () => {
            const value = input.value.toLowerCase();
            const table = document.querySelector(input.dataset.filterTable);
            table?.querySelectorAll('tbody tr').forEach((row) => {
                row.hidden = !row.textContent.toLowerCase().includes(value);
            });
        });
    });
})();
