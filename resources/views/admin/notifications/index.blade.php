@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800">Notifications</h1>

        <div class="flex gap-2">
            @if(auth()->user()->unreadNotifications()->count() > 0)
                <button
                    onclick="markAllRead()"
                    class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                    Mark All as Read
                </button>
            @endif

            <button
                onclick="clearReadNotifications()"
                class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition">
                Clear Read
            </button>
        </div>
    </div>

    <!-- Notification Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Total</div>
            <div class="text-2xl font-bold" style="color: rgb(1, 190, 95)">{{ $notifications->total() }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Unread</div>
            <div class="text-2xl font-bold text-blue-500">{{ auth()->user()->unreadNotifications()->count() }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Read</div>
            <div class="text-2xl font-bold text-gray-500">{{ auth()->user()->notifications()->whereNotNull('read_at')->count() }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <div class="text-sm text-gray-500">Today</div>
            <div class="text-2xl font-bold text-orange-500">{{ auth()->user()->notifications()->whereDate('created_at', today())->count() }}</div>
        </div>
    </div>

    <!-- Notifications List -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        @forelse($notifications as $notification)
            @php
                $data = $notification->data;
                $isUnread = is_null($notification->read_at);
            @endphp

            <div class="border-b border-gray-200 hover:bg-gray-50 transition {{ $isUnread ? 'bg-blue-50' : '' }}">
                <div class="p-4 flex items-start gap-4">
                    <!-- Icon -->
                    <div class="flex-shrink-0 mt-1">
                        @php
                            $iconClasses = [
                                'order' => 'fas fa-shopping-cart text-[rgb(1,190,95)]',
                                'stock' => 'fas fa-exclamation-triangle text-red-500',
                                'customer' => 'far fa-user text-[rgb(1,190,95)]',
                                'system' => 'fas fa-sync text-blue-500',
                                'payment' => 'fas fa-dollar-sign text-green-500',
                            ];
                            $iconClass = $iconClasses[$data['type'] ?? 'system'] ?? 'fas fa-bell text-gray-500';
                        @endphp
                        <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center">
                            <i class="{{ $iconClass }}"></i>
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <h3 class="text-sm font-semibold text-gray-900 mb-1">
                                    {{ $data['title'] ?? 'Notification' }}
                                    @if($isUnread)
                                        <span class="ml-2 inline-block w-2 h-2 bg-blue-500 rounded-full"></span>
                                    @endif
                                </h3>
                                <p class="text-sm text-gray-600">{{ $data['message'] ?? '' }}</p>
                                <div class="flex items-center gap-4 mt-2">
                                    <span class="text-xs text-gray-500">
                                        <i class="far fa-clock mr-1"></i>
                                        {{ $notification->created_at->diffForHumans() }}
                                    </span>
                                    @if($isUnread)
                                        <span class="text-xs text-blue-600 font-medium">New</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center gap-2 ml-4">
                                @if(isset($data['url']))
                                    <a href="{{ $data['url'] }}"
                                       onclick="markAsReadAndNavigate(event, '{{ $notification->id }}', '{{ $data['url'] }}')"
                                       class="px-3 py-1.5 text-xs text-white rounded-lg hover:opacity-90 transition"
                                       style="background-color: rgb(1, 190, 95)">
                                        View
                                    </a>
                                @endif

                                @if($isUnread)
                                    <button
                                        onclick="markAsRead('{{ $notification->id }}')"
                                        class="px-3 py-1.5 text-xs bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                                        Mark Read
                                    </button>
                                @endif

                                <button
                                    onclick="deleteNotification('{{ $notification->id }}')"
                                    class="px-3 py-1.5 text-xs bg-red-500 text-white rounded-lg hover:bg-red-600 transition">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-gray-500">
                <i class="fas fa-bell-slash text-4xl mb-4 text-gray-400"></i>
                <p>No notifications yet</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($notifications->hasPages())
        <div class="mt-6">
            {{ $notifications->links() }}
        </div>
    @endif
</div>

<script>
async function markAsRead(notificationId) {
    try {
        const response = await fetch(`/admin/notifications/${notificationId}/mark-read`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });

        if (response.ok) {
            location.reload();
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to mark notification as read');
    }
}

async function markAllRead() {
    if (!confirm('Mark all notifications as read?')) return;

    try {
        const response = await fetch('{{ route("admin.notifications.mark-all-read") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });

        if (response.ok) {
            location.reload();
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to mark all as read');
    }
}

async function deleteNotification(notificationId) {
    if (!confirm('Delete this notification?')) return;

    try {
        const response = await fetch(`/admin/notifications/${notificationId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });

        if (response.ok) {
            location.reload();
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to delete notification');
    }
}

async function clearReadNotifications() {
    if (!confirm('Delete all read notifications?')) return;

    try {
        const response = await fetch('{{ route("admin.notifications.clear-read") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });

        if (response.ok) {
            const data = await response.json();
            alert(data.message);
            location.reload();
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Failed to clear notifications');
    }
}

async function markAsReadAndNavigate(event, notificationId, url) {
    event.preventDefault();

    await fetch(`/admin/notifications/${notificationId}/mark-read`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    });

    window.location.href = url;
}
</script>
@endsection
