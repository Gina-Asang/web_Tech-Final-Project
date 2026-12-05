document.addEventListener('DOMContentLoaded', function () {
    const workspace = document.querySelector('.customer-workspace');
    const sidebar = document.getElementById('customerSidebar');
    const toggle = document.getElementById('workspaceSidebarToggle');
    const desktopLayout = window.matchMedia('(min-width: 992px)');

    if (!workspace || !sidebar || !toggle) {
        return;
    }

    function updateToggle(isExpanded) {
        toggle.setAttribute('aria-expanded', String(isExpanded));
        const label = isExpanded ? 'Collapse navigation' : 'Expand navigation';
        toggle.setAttribute('aria-label', label);
        toggle.setAttribute('title', label);
    }

    toggle.addEventListener('click', function () {
        if (desktopLayout.matches) {
            const isCollapsed = workspace.classList.toggle('is-sidebar-collapsed');
            updateToggle(!isCollapsed);
            return;
        }

        const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(sidebar);
        offcanvas.toggle();
    });

    sidebar.addEventListener('shown.bs.offcanvas', function () {
        updateToggle(true);
    });
    sidebar.addEventListener('hidden.bs.offcanvas', function () {
        updateToggle(false);
    });

    // A desktop icon-only preference must not leave the mobile drawer icon-only.
    desktopLayout.addEventListener('change', function (event) {
        if (!event.matches) {
            workspace.classList.remove('is-sidebar-collapsed');
            updateToggle(false);
        } else {
            updateToggle(!workspace.classList.contains('is-sidebar-collapsed'));
        }
    });

    updateToggle(desktopLayout.matches);
});
