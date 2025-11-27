let selectedYear;
window.tomSelectInstances = [];

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();

    selectedYear = typeof SELECTED_YEAR !== 'undefined' ? SELECTED_YEAR : new Date().getFullYear();

    if (window.tomSelectInstances) {
        window.tomSelectInstances.forEach(ts => {
            if (ts.wrapper) {
                ts.destroy();
            }
        });
    }
    window.tomSelectInstances = [];
});

function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebarToggleIcon = document.getElementById('sidebar-toggle-icon');
    const sidebarOverlay = document.getElementById('sidebar-overlay');

    const updateSidebarState = (isHidden) => {
        if (!sidebar || !mainContent || !sidebarToggleIcon) return;

        sidebar.classList.toggle('sidebar-hidden', isHidden);
        mainContent.classList.toggle('main-content-full', isHidden);

        if (window.innerWidth >= 1024) {
            sidebarToggleIcon.className = isHidden ? 'fas fa-arrow-right fa-lg' : 'fas fa-arrow-left fa-lg';
        } else {
            sidebarToggleIcon.className = 'fas fa-bars fa-lg';
        }
        localStorage.setItem('sidebarHidden', isHidden);
    };

    const closeMobileSidebar = () => {
        if (!sidebar || !sidebarOverlay) return;
        sidebar.classList.remove('sidebar-mobile-open');
        sidebarOverlay.classList.add('hidden');
    };

    if (!window.sidebarToggleHandler) {
        window.sidebarToggleHandler = () => {
            if (window.innerWidth < 1024) {
                if (sidebar) sidebar.classList.add('sidebar-mobile-open');
                if (sidebarOverlay) sidebarOverlay.classList.remove('hidden');
            } else {
                const isHidden = !sidebar.classList.contains('sidebar-hidden');
                updateSidebarState(isHidden);
            }
        };
        if (sidebarToggle) sidebarToggle.addEventListener('click', window.sidebarToggleHandler);
    }

    if (!window.sidebarOverlayHandler) {
        window.sidebarOverlayHandler = closeMobileSidebar;
        if (sidebarOverlay) sidebarOverlay.addEventListener('click', window.sidebarOverlayHandler);
    }

    if (window.innerWidth >= 1024) {
        updateSidebarState(localStorage.getItem('sidebarHidden') === 'true');
    }
}