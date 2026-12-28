import { Collapse } from '@tabler/core';

/**
 * Sidebar keyboard & mobile collapse enhancements for Tabler vertical layout.
 */
document.addEventListener('DOMContentLoaded', () => {
    const sidebarMenu = document.getElementById('sidebar-menu');
    const toggleBtn = document.querySelector('[data-bs-target="#sidebar-menu"]');

    if (!sidebarMenu || !toggleBtn) {
        return;
    }

    sidebarMenu.addEventListener('shown.bs.collapse', () => {
        toggleBtn.setAttribute('aria-expanded', 'true');
    });

    sidebarMenu.addEventListener('hidden.bs.collapse', () => {
        toggleBtn.setAttribute('aria-expanded', 'false');
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebarMenu.classList.contains('show')) {
            const collapseInstance = Collapse.getOrCreateInstance(sidebarMenu, {
                toggle: false,
            });
            collapseInstance.hide();
            toggleBtn.focus();
        }
    });
});
