@extends('admin.settings.layout')

@section('title', 'Stores')


@section('settings-content')
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-lg font-semibold text-gray-900">Stores</h2>
        <a href="{{ route('admin.stores.create') }}" class="btn-primary flex items-center gap-2">
            <i class="fas fa-plus"></i>
            <span>Add Store</span>
        </a>
    </div>

    {{-- Stores Table --}}
    <div class="w-full overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Region</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">URL</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">API Status</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Last Used</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($stores as $store)
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ $store->name }}</div>
                        <div class="text-xs text-gray-500">{{ $store->contact_email }}</div>
                    </td>
                    <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800">
                            {{ $store->region?->name ?? 'N/A' }}
                        </span>
                    </td>
                    <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap">
                        @if($store->url)
                            <a href="{{ $store->url }}" target="_blank" class="text-sm text-blue-600 hover:text-blue-800">
                                <i class="fas fa-external-link-alt text-xs"></i> Visit
                            </a>
                        @else
                            <span class="text-sm text-gray-400">N/A</span>
                        @endif
                    </td>
                    <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap">
                        @if($store->api_active)
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800 flex items-center gap-1 w-fit">
                                <i class="fas fa-check-circle"></i> Active
                            </span>
                        @else
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800 flex items-center gap-1 w-fit">
                                <i class="fas fa-times-circle"></i> Disabled
                            </span>
                        @endif
                    </td>
                    <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap text-sm text-gray-500">
                        {{ $store->api_key_last_used ? $store->api_key_last_used->diffForHumans() : 'Never' }}
                    </td>
                    <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap text-right text-sm font-medium">
                        <div class="flex justify-end gap-2">
                            {{-- View API Credentials (Key + Secret in dev) --}}
                            <button onclick="showApiKey({{ $store->id }})"
                                    class="text-blue-600 hover:text-blue-900"
                                    title="View API Credentials">
                                <i class="fas fa-key"></i>
                            </button>
                            {{-- Regenerate Credentials --}}
                            <button onclick="regenerateCredentials({{ $store->id }})"
                                    class="text-orange-600 hover:text-orange-900"
                                    title="Regenerate API Credentials">
                                <i class="fas fa-sync"></i>
                            </button>
                            {{-- Toggle API Status --}}
                            <button onclick="toggleApiStatus({{ $store->id }}, {{ $store->api_active ? 'true' : 'false' }})"
                                    class="text-{{ $store->api_active ? 'red' : 'green' }}-600 hover:text-{{ $store->api_active ? 'red' : 'green' }}-900"
                                    title="{{ $store->api_active ? 'Disable' : 'Enable' }} API">
                                <i class="fas fa-{{ $store->api_active ? 'ban' : 'check' }}"></i>
                            </button>
                            {{-- Edit --}}
                            <a href="{{ route('admin.stores.edit', $store) }}"
                               class="text-indigo-600 hover:text-indigo-900"
                               title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            {{-- Delete --}}
                            <button onclick="deleteStore({{ $store->id }})"
                                    class="text-red-600 hover:text-red-900"
                                    title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                        No stores found. <a href="{{ route('admin.stores.create') }}" class="text-blue-600 hover:text-blue-800">Create one now</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $stores->links() }}
    </div>
</div>

{{-- API Credentials Modal (Updated to show Secret in dev) --}}
<div id="apiKeyModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-1/2 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-key text-blue-500"></i>
                    API Credentials
                </h3>
                <button onclick="closeApiKeyModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="apiKeyContent" class="space-y-4">
                <!-- Content loaded dynamically -->
            </div>
        </div>
    </div>
</div>

{{-- Regenerate Credentials Modal --}}
<div id="regenerateModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-2/3 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-sync text-orange-500"></i>
                    New API Credentials
                </h3>
            </div>
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-4">
                <p class="text-sm text-yellow-700">
                    <strong>Important:</strong> Save these credentials immediately. The API Secret will never be shown again!
                </p>
            </div>
            <div id="regenerateContent" class="space-y-4">
                <!-- Content loaded dynamically -->
            </div>
            <div class="flex justify-end mt-6">
                <button onclick="closeRegenerateModal()"
                        class="px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded">
                    <i class="fas fa-check"></i> I've Saved Them
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Show API Credentials (Now includes Secret in development)
async function showApiKey(storeId) {
    try {
        const response = await fetch(`/admin/settings/stores/${storeId}/credentials`, {
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        });
        const data = await response.json();
        if (data.success) {
            const content = `
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">API Key</label>
                    <div class="flex gap-2 mb-4">
                        <input type="text"
                               id="viewApiKey"
                               value="${data.data.api_key}"
                               readonly
                               class="form-input w-full bg-gray-50 font-mono text-sm">
                        <button onclick="copyText('viewApiKey')"
                                class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded text-sm">
                            <i class="far fa-copy"></i>
                        </button>
                    </div>
                </div>

                ${data.data.api_secret ? `
                <div class="mb-4">
                    <label class="block text-sm font-medium text-red-700 mb-2">API Secret (DEVELOPMENT ONLY)</label>
                    <div class="flex gap-2">
                        <input type="text"
                               id="viewApiSecret"
                               value="${data.data.api_secret}"
                               readonly
                               class="form-input w-full bg-red-50 border-red-200 font-mono text-sm">
                        <button onclick="copyText('viewApiSecret')"
                                class="px-4 py-2 bg-red-200 hover:bg-red-300 rounded text-sm text-red-800">
                            <i class="far fa-copy"></i>
                        </button>
                    </div>
                    <p class="text-xs text-red-600 mt-2 font-medium">
                        ${data.data.warning || 'WARNING: API Secret is visible only during development. Never expose in production!'}
                    </p>
                </div>
                ` : ''}

                <div class="bg-gray-50 p-4 rounded">
                    <p class="text-sm text-gray-600"><strong>Status:</strong> ${data.data.api_active ? '<span class="text-green-600">Active</span>' : '<span class="text-red-600">Disabled</span>'}</p>
                    <p class="text-sm text-gray-600"><strong>Last Used:</strong> ${data.data.api_key_last_used || 'Never'}</p>
                    ${!data.data.api_secret ? `<p class="text-sm text-red-600 mt-2"><strong>Note:</strong> ${data.data.note || 'API secret cannot be retrieved. Regenerate if lost.'}</p>` : ''}
                </div>
            `;
            document.getElementById('apiKeyContent').innerHTML = content;
            document.getElementById('apiKeyModal').classList.remove('hidden');
        } else {
            showToast('Failed to load credentials', 'error');
        }
    } catch (error) {
        console.error(error);
        showToast('Error loading API credentials', 'error');
    }
}

// Regenerate Credentials
async function regenerateCredentials(storeId) {
    if (!confirm('Are you sure you want to regenerate API credentials? The old credentials will stop working immediately.')) {
        return;
    }
    try {
        const response = await fetch(`/admin/settings/stores/${storeId}/regenerate-credentials`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        });
        const data = await response.json();
        if (data.success) {
            const content = `
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">API Key</label>
                    <div class="flex gap-2">
                        <input type="text" id="newApiKey" value="${data.api_credentials.api_key}" readonly class="form-input w-full bg-gray-50 font-mono text-sm">
                        <button onclick="copyText('newApiKey')" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded text-sm"><i class="far fa-copy"></i></button>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">API Secret</label>
                    <div class="flex gap-2">
                        <input type="text" id="newApiSecret" value="${data.api_credentials.api_secret}" readonly class="form-input w-full bg-gray-50 font-mono text-sm">
                        <button onclick="copyText('newApiSecret')" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded text-sm"><i class="far fa-copy"></i></button>
                    </div>
                </div>
                <div class="flex gap-2 mt-4">
                    <button onclick="downloadNewCredentials('${data.api_credentials.api_key}', '${data.api_credentials.api_secret}')"
                            class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded flex items-center gap-2">
                        <i class="fas fa-download"></i> Download
                    </button>
                </div>
            `;
            document.getElementById('regenerateContent').innerHTML = content;
            document.getElementById('regenerateModal').classList.remove('hidden');
            showToast('Credentials regenerated successfully', 'success');
        }
    } catch (error) {
        console.error(error);
        showToast('Error regenerating credentials', 'error');
    }
}

// Toggle API Status
async function toggleApiStatus(storeId, currentStatus) {
    const action = currentStatus ? 'disable' : 'enable';
    if (!confirm(`Are you sure you want to ${action} API access for this store?`)) {
        return;
    }
    try {
        const response = await fetch(`/admin/settings/stores/${storeId}/toggle-api-status`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        });
        const data = await response.json();
        if (data.success) {
            showToast(data.message, 'success');
            location.reload();
        }
    } catch (error) {
        console.error(error);
        showToast('Error toggling API status', 'error');
    }
}

// Delete Store
async function deleteStore(storeId) {
    if (!confirm('Are you sure you want to delete this store? This action cannot be undone.')) {
        return;
    }
    try {
        const response = await fetch(`/admin/settings/stores/${storeId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        });
        const data = await response.json();
        if (data.success) {
            showToast('Store deleted successfully', 'success');
            location.reload();
        }
    } catch (error) {
        showToast('Error deleting store', 'error');
    }
}

// Helper functions
function copyText(elementId) {
    const element = document.getElementById(elementId);
    element.select();
    document.execCommand('copy');
    showToast('Copied to clipboard!', 'success');
}

function downloadNewCredentials(apiKey, apiSecret) {
    const content = `Store API Credentials
=====================
Generated: ${new Date().toLocaleString()}
API Key: ${apiKey}
API Secret: ${apiSecret}
IMPORTANT: Keep these credentials secure!`;
    const blob = new Blob([content], { type: 'text/plain' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'store-api-credentials.txt';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
    showToast('Credentials downloaded!', 'success');
}

function closeApiKeyModal() {
    document.getElementById('apiKeyModal').classList.add('hidden');
}

function closeRegenerateModal() {
    document.getElementById('regenerateModal').classList.add('hidden');
    location.reload();
}

function showToast(message, type = 'success') {
    Toastify({
        text: message,
        duration: 3000,
        close: true,
        gravity: "top",
        position: "right",
        backgroundColor: type === 'success' ? "#10b981" : "#ef4444",
        stopOnFocus: true,
    }).showToast();
}

@if (session('success'))
    showToast("{{ session('success') }}", 'success');
@endif

@if (session('error'))
    showToast("{{ session('error') }}", 'error');
@endif
</script>
@endsection
