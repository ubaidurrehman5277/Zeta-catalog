<header class="fixed top-0 left-0 right-0 bg-white border-b border-gray-200 h-16 z-40">
    <div class="flex items-center justify-between h-full px-6">
        <!-- Logo -->
        <div class="flex items-center">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center">
                <svg class="w-8 h-8" viewBox="0 0 40 40" fill="none">
                    <circle cx="20" cy="20" r="18" fill="rgb(1, 190, 95)"/>
                    <path d="M20 8L24 16H16L20 8Z" fill="#FCD34D"/>
                    <circle cx="20" cy="20" r="6" fill="#FCD34D"/>
                </svg>
                <span class="ml-2 text-xl font-semibold">
                    <span style="color: rgb(1, 190, 95)">Zeta</span><span class="text-gray-800">Catalog</span>
                </span>
            </a>
        </div>

        <!-- Right Section -->
        <div class="flex items-center space-x-4">

            <!-- Notification Bell -->
            <div class="relative notification-dropdown-wrapper">
                <button type="button" onclick="toggleNotificationDropdown(event)" class="w-9 h-9 flex items-center justify-center text-white rounded-lg hover:opacity-90" style="background-color: rgb(1, 190, 95)">
                    <i class="far fa-bell text-base"></i>
                    <span id="notificationBadge" class="absolute top-0 right-0 flex items-center justify-center min-w-[10px] h-2.5 bg-red-500 rounded-full border border-white text-[8px] font-semibold text-white px-1" style="display: none;"></span>
                </button>

                <!-- Notification Dropdown -->
                <div id="notificationPanel" class="hidden absolute right-0 top-full mt-2 w-80 bg-white rounded-lg shadow-xl border border-gray-200 z-50">
                    <div class="p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-semibold">Notifications</h3>
                            <div class="flex items-center gap-2">
                                <span id="unreadCount" class="text-xs text-gray-500">0 new</span>
                                <button type="button" id="markAllReadBtn" onclick="markAllAsRead(event)" class="text-xs text-blue-600 hover:text-blue-800 font-medium" style="display: none;">Mark all read</button>
                            </div>
                        </div>
                        <ul id="notificationList" class="divide-y divide-gray-200 max-h-96 overflow-y-auto">
                            <!-- Loading state -->
                            <li class="py-4 text-center text-gray-500">
                                <i class="fas fa-spinner fa-spin"></i>
                                <p class="text-sm mt-2">Loading notifications...</p>
                            </li>
                        </ul>
                        <div class="mt-3 pt-3 border-t border-gray-200">
                            <a href="{{ route('admin.notifications.index') }}" class="text-xs text-center block" style="color: rgb(1, 190, 95)">View all notifications</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Menu Toggle -->
            <button id="toggleSidebar" class="w-9 h-9 flex items-center justify-center hover:bg-gray-100 rounded-lg">
                <i class="fas fa-align-left text-gray-700 text-lg"></i>
            </button>

            <!-- Account Dropdown -->
            <div class="relative account-dropdown-wrapper">
                <button type="button" onclick="toggleAccountDropdown(event)" class="flex items-center gap-3 hover:opacity-80 transition-opacity">
                    <img class="flex-shrink-0 w-9 h-9 object-cover rounded-lg" src="https://ui-avatars.com/api/?name={{ auth()->user()->name ?? 'User' }}&background=01be5f&color=fff" alt="avatar">
                    <h3 class="whitespace-nowrap text-sm capitalize text-left leading-[17px]">Hello <b class="block font-semibold">{{ auth()->user()->name ?? 'User' }}</b></h3>
                </button>

                <!-- Account Panel Dropdown -->
                <div id="accountPanel" class="hidden absolute right-0 top-full mt-2 w-80 bg-white rounded-lg shadow-xl border border-gray-200 z-50">
                    <div class="p-6">
                        <div class="w-fit mx-auto text-center mb-5">
                            <figure class="relative z-10 w-[98px] h-[98px] border-2 border-dashed rounded-full inline-flex items-center justify-center border-white bg-gradient-to-t from-[#FF7A00] to-[#FF016C] before:absolute before:top-1/2 before:left-1/2 before:-translate-x-1/2 before:-translate-y-1/2 before:w-24 before:h-24 before:rounded-full before:-z-10 before:bg-white">
                                <img class="w-[90px] h-[90px] rounded-full shadow-lg" src="https://ui-avatars.com/api/?name={{ auth()->user()->name ?? 'User' }}&background=01be5f&color=fff&size=90" alt="avatar">
                            </figure>
                            <label class="block w-11 h-11 mx-auto -mt-7 mb-3 relative z-10 rounded-full border-2 cursor-pointer border-white bg-[#1F1F39] text-white hover:opacity-80">
                                <input accept="image/png, image/jpeg, image/jpg" type="file" id="imageProperty" class="w-full h-full rounded-full opacity-0 cursor-pointer">
                                <i class="fas fa-pen absolute top-1/2 left-1/2 -translate-y-1/2 -translate-x-1/2 text-sm"></i>
                            </label>
                            <h3 class="font-medium text-sm leading-6 capitalize mb-0.5">{{ auth()->user()->name ?? 'User' }}</h3>
                            <p class="text-xs text-gray-500 mb-0.5">{{ auth()->user()->email ?? 'user@example.com' }}</p>
                            <p class="text-xs text-gray-500">+92 300 0000000</p>
                            <h3 class="font-medium text-sm leading-6 capitalize mt-2" style="color: rgb(1, 190, 95)">Rs0.00</h3>
                        </div>
                    </div>
                    <div class="p-2">
                        <a href="#" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 text-sm text-gray-700 border-b border-gray-200 rounded-t-lg">
                            <i class="far fa-edit w-4 text-center"></i>
                            <span>Edit Profile</span>
                        </a>
                        <a href="#" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 text-sm text-gray-700 border-b border-gray-200">
                            <i class="fas fa-key w-4 text-center"></i>
                            <span>Change Password</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" style="display: contents;">
                            @csrf
                            <button type="submit" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 text-sm text-gray-700 rounded-b-lg w-full text-left">
                                <i class="fas fa-sign-out-alt w-4 text-center"></i>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
// Icon mapping
const iconClasses = {
    'order': 'fas fa-shopping-cart text-[rgb(1,190,95)]',
    'stock': 'fas fa-exclamation-triangle text-red-500',
    'customer': 'far fa-user text-[rgb(1,190,95)]',
    'system': 'fas fa-sync text-blue-500',
    'payment': 'fas fa-dollar-sign text-green-500',
    'import': 'fas fa-file-import text-blue-500',
    'export': 'fas fa-file-export text-green-500',
    'lock': 'fas fa-lock text-orange-500',
    'unlock': 'fas fa-unlock text-green-500',
    'image': 'fas fa-image text-purple-500'
};

// Toggle notification dropdown
function toggleNotificationDropdown(event) {
    event.stopPropagation();
    const panel = document.getElementById('notificationPanel');
    const accountPanel = document.getElementById('accountPanel');

    // Close account panel
    accountPanel.classList.add('hidden');

    // Toggle notification panel
    if (panel.classList.contains('hidden')) {
        panel.classList.remove('hidden');
        loadNotifications();
    } else {
        panel.classList.add('hidden');
    }
}

// Toggle account dropdown
function toggleAccountDropdown(event) {
    event.stopPropagation();
    const panel = document.getElementById('accountPanel');
    const notificationPanel = document.getElementById('notificationPanel');

    // Close notification panel
    notificationPanel.classList.add('hidden');

    // Toggle account panel
    panel.classList.toggle('hidden');
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    const notificationPanel = document.getElementById('notificationPanel');
    const accountPanel = document.getElementById('accountPanel');
    const notificationWrapper = document.querySelector('.notification-dropdown-wrapper');
    const accountWrapper = document.querySelector('.account-dropdown-wrapper');

    if (notificationWrapper && !notificationWrapper.contains(event.target)) {
        notificationPanel.classList.add('hidden');
    }

    if (accountWrapper && !accountWrapper.contains(event.target)) {
        accountPanel.classList.add('hidden');
    }
});

// Load notifications
async function loadNotifications() {
    const notificationList = document.getElementById('notificationList');

    try {
        const response = await fetch('/admin/notifications/fetch?limit=10', {
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        });

        if (!response.ok) throw new Error('Failed to fetch');

        const data = await response.json();

        updateNotificationBadge(data.unread_count);
        renderNotifications(data.notifications);

    } catch (error) {
        console.error('Error loading notifications:', error);
        notificationList.innerHTML = `
            <li class="py-4 text-center text-gray-500">
                <i class="fas fa-exclamation-circle text-red-500"></i>
                <p class="text-sm mt-2">Failed to load notifications</p>
            </li>
        `;
    }
}

// Update notification badge
function updateNotificationBadge(count) {
    const badge = document.getElementById('notificationBadge');
    const unreadCount = document.getElementById('unreadCount');
    const markAllReadBtn = document.getElementById('markAllReadBtn');

    if (count > 0) {
        badge.textContent = count > 99 ? '99+' : count;
        badge.style.display = 'flex';
        unreadCount.textContent = `${count} new`;
        markAllReadBtn.style.display = 'inline';
    } else {
        badge.textContent = '0';
        badge.style.display = 'none';
        unreadCount.textContent = '0 new';
        markAllReadBtn.style.display = 'none';
    }
}

// Render notifications
function renderNotifications(notifications) {
    const notificationList = document.getElementById('notificationList');

    if (notifications.length === 0) {
        notificationList.innerHTML = `
            <li class="py-4 text-center text-gray-500">
                <i class="fas fa-bell-slash text-2xl mb-2 text-gray-400"></i>
                <p class="text-sm">No notifications</p>
            </li>
        `;
        return;
    }

    notificationList.innerHTML = notifications.map(notification => {
        const data = notification.data;
        const isUnread = !notification.read_at;
        const iconClass = iconClasses[data.type] || 'fas fa-bell text-gray-500';
        const bgClass = isUnread ? 'bg-blue-50' : '';
        const hasUrl = data.url && data.url !== '';

        return `
            <li class="py-2.5 ${hasUrl ? 'hover:bg-gray-100 cursor-pointer' : ''} rounded px-2 ${bgClass}"
                ${hasUrl ? `onclick="navigateToNotification('${notification.id}', '${data.url}', event)"` : ''}>
                <div class="flex items-start gap-2">
                    <i class="${iconClass} mt-0.5"></i>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm text-gray-900 flex-1">${data.message || data.title || 'New notification'}</p>
                            ${isUnread ? '<span class="inline-block w-2 h-2 bg-blue-500 rounded-full flex-shrink-0 mt-1.5"></span>' : ''}
                        </div>

                        <div class="flex items-center gap-2 mt-1">
                            <p class="text-xs text-gray-500">${formatTime(notification.created_at)}</p>
                            ${isUnread ? `
                                <button type="button" onclick="markAsRead('${notification.id}', event)" class="text-xs text-blue-600 hover:text-blue-800">
                                    Mark as read
                                </button>
                            ` : ''}
                            ${hasUrl ? `
                                <span class="text-xs text-[rgb(1,190,95)]">
                                    <i class="fas fa-arrow-right"></i> View Details
                                </span>
                            ` : ''}
                        </div>
                    </div>
                </div>
            </li>
        `;
    }).join('');
}

// Navigate to notification URL and mark as read
async function navigateToNotification(notificationId, url, event) {
    if (event) {
        // Check if the click was on the "Mark as read" button
        if (event.target.closest('button')) {
            return; // Don't navigate if clicking the button
        }
        event.stopPropagation();
    }

    // Mark as read first
    try {
        await fetch(`/admin/notifications/${notificationId}/mark-read`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });
    } catch (error) {
        console.error('Error marking notification as read:', error);
    }

    // Navigate to URL
    window.location.href = url;
}

// Format time
function formatTime(timestamp) {
    const date = new Date(timestamp);
    const now = new Date();
    const diff = Math.floor((now - date) / 1000);

    if (diff < 60) return 'Just now';
    if (diff < 3600) return `${Math.floor(diff / 60)} minutes ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)} hours ago`;
    if (diff < 604800) return `${Math.floor(diff / 86400)} days ago`;

    return date.toLocaleDateString();
}

// Mark single notification as read
async function markAsRead(notificationId, event) {
    if (event) {
        event.stopPropagation();
    }

    try {
        const response = await fetch(`/admin/notifications/${notificationId}/mark-read`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });

        if (!response.ok) throw new Error('Failed to mark as read');

        const data = await response.json();
        updateNotificationBadge(data.unread_count);
        loadNotifications();

    } catch (error) {
        console.error('Error marking notification as read:', error);
    }
}

// Mark all as read
async function markAllAsRead(event) {
    if (event) {
        event.stopPropagation();
    }

    try {
        const response = await fetch('/admin/notifications/mark-all-read', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });

        if (!response.ok) throw new Error('Failed to mark all as read');

        const data = await response.json();
        updateNotificationBadge(data.unread_count);
        loadNotifications();

    } catch (error) {
        console.error('Error marking all as read:', error);
    }
}

// Initial load and auto-refresh
document.addEventListener('DOMContentLoaded', function() {
    loadNotifications();
    setInterval(loadNotifications, 30000);
});
</script>
