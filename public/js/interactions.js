// public/js/interactions.js

// Initialize all interactions when DOM is ready
function initializeAll() {
    initNotificationDropdown();
    initAccountDropdown();
    initSidebarToggle();
}

// Notification Dropdown Handler
function initNotificationDropdown() {
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationPanel = document.getElementById('notificationPanel');

    if (!notificationBtn || !notificationPanel) return;

    notificationBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        toggleDropdown(notificationPanel);
    });

    document.addEventListener('click', (e) => {
        if (!notificationBtn.contains(e.target) && !notificationPanel.contains(e.target)) {
            closeDropdown(notificationPanel);
        }
    });
}

// Account Dropdown Handler
function initAccountDropdown() {
    const accountBtn = document.getElementById('accountBtn');
    const accountPanel = document.getElementById('accountPanel');

    if (!accountBtn || !accountPanel) return;

    accountBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        toggleDropdown(accountPanel);
    });

    document.addEventListener('click', (e) => {
        if (!accountBtn.contains(e.target) && !accountPanel.contains(e.target)) {
            closeDropdown(accountPanel);
        }
    });
}

// Sidebar Toggle Handler
function initSidebarToggle() {
    const toggleBtn = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebarInner');
    const mainContent = document.getElementById('main-content');
    const toggleIcon = toggleBtn?.querySelector('i');

    if (!toggleBtn || !sidebar || !mainContent) return;

    let isSidebarOpen = true;

    toggleBtn.addEventListener('click', () => {
        isSidebarOpen = !isSidebarOpen;

        if (isSidebarOpen) {
            // Show sidebar
            sidebar.classList.remove("-translate-x-full");
            sidebar.classList.add("translate-x-0");
            mainContent.classList.add("ml-[255px]");
            mainContent.classList.remove("ml-0");

            if (toggleIcon) {
                toggleIcon.classList.remove("fa-bars");
                toggleIcon.classList.add("fa-align-left");
            }
        } else {
            // Hide sidebar
            sidebar.classList.remove("translate-x-0");
            sidebar.classList.add("-translate-x-full");
            mainContent.classList.remove("ml-[255px]");
            mainContent.classList.add("ml-0");

            if (toggleIcon) {
                toggleIcon.classList.remove("fa-align-left");
                toggleIcon.classList.add("fa-bars");
            }
        }
    });
}

// Toggle dropdown helper
function toggleDropdown(panel) {
    if (panel.classList.contains('scale-95')) {
        openDropdown(panel);
    } else {
        closeDropdown(panel);
    }
}

// Open dropdown helper
function openDropdown(panel) {
    panel.classList.remove('scale-95', 'opacity-0', 'pointer-events-none');
    panel.classList.add('scale-100', 'opacity-100', 'pointer-events-auto');
}

// Close dropdown helper
function closeDropdown(panel) {
    panel.classList.remove('scale-100', 'opacity-100', 'pointer-events-auto');
    panel.classList.add('scale-95', 'opacity-0', 'pointer-events-none');
}

// Run initialization when DOM is fully loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeAll);
} else {
    initializeAll();
}
