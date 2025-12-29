@extends('admin.settings.layout')

@section('title', 'Edit Store')

@section('breadcrumb')
    <i class="fa-solid fa-home text-gray-400"></i>
    <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-emerald-600">Dashboard</a>
    <span class="text-gray-300">/</span>
    <a href="{{ route('admin.stores.index') }}" class="text-gray-600 hover:text-emerald-600">Stores</a>
    <span class="text-gray-300">/</span>
    <span class="text-gray-600">Edit</span>
@endsection

@section('settings-content')
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

<div class="p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-6">Edit Store: {{ $store->name }}</h2>

    {{-- API Status Card --}}
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-md font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-key text-blue-500"></i>
                API Credentials
            </h3>
            <div class="flex gap-2">
                <button onclick="toggleApiStatus()"
                        class="px-3 py-1.5 text-sm {{ $store->api_active ? 'bg-red-500 hover:bg-red-600' : 'bg-green-500 hover:bg-green-600' }} text-white rounded flex items-center gap-2">
                    <i class="fas fa-{{ $store->api_active ? 'ban' : 'check' }}"></i>
                    {{ $store->api_active ? 'Disable API' : 'Enable API' }}
                </button>
                <button onclick="regenerateCredentials()"
                        class="px-3 py-1.5 text-sm bg-orange-500 hover:bg-orange-600 text-white rounded flex items-center gap-2">
                    <i class="fas fa-sync"></i>
                    Regenerate
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">API Key</label>
                <div class="flex gap-2">
                    <input type="text"
                           id="apiKey"
                           value="{{ $store->api_key }}"
                           readonly
                           class="form-input w-full bg-gray-50 font-mono text-sm">
                    <button onclick="copyText('apiKey')"
                            class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded text-sm">
                        <i class="far fa-copy"></i>
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">API Status</label>
                <div class="flex items-center gap-4">
                    @if($store->api_active)
                        <span class="px-3 py-2 text-sm font-semibold rounded bg-green-100 text-green-800 flex items-center gap-2">
                            <i class="fas fa-check-circle"></i> Active
                        </span>
                    @else
                        <span class="px-3 py-2 text-sm font-semibold rounded bg-red-100 text-red-800 flex items-center gap-2">
                            <i class="fas fa-times-circle"></i> Disabled
                        </span>
                    @endif
                    <span class="text-sm text-gray-500">
                        Last used: {{ $store->api_key_last_used ? $store->api_key_last_used->diffForHumans() : 'Never' }}
                    </span>
                </div>
            </div>
        </div>

        <div class="mt-4 bg-yellow-50 border-l-4 border-yellow-400 p-4">
            <p class="text-sm text-yellow-700">
                <strong>Note:</strong> The API Secret cannot be viewed. If you've lost it, you must regenerate the credentials.
            </p>
        </div>
    </div>

    {{-- Edit Form --}}
    <form action="{{ route('admin.stores.update', $store) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-md font-semibold text-gray-900 mb-4">Store Information</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Name --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">NAME <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $store->name) }}" class="form-input w-full" required>
                    @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- URL --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">URL</label>
                    <input type="url" name="url" value="{{ old('url', $store->url) }}" class="form-input w-full">
                    @error('url') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Contact Email --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">CONTACT EMAIL</label>
                    <input type="email" name="contact_email" value="{{ old('contact_email', $store->contact_email) }}" class="form-input w-full">
                    @error('contact_email') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Marketing Manager Email --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">MARKETING MANAGER EMAIL</label>
                    <input type="email" name="marketing_manager_email" value="{{ old('marketing_manager_email', $store->marketing_manager_email) }}" class="form-input w-full">
                    @error('marketing_manager_email') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- FTP Source --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">FTP SOURCE</label>
                    <select name="ftp_source_id" class="form-input w-full">
                        <option value="">-- none --</option>
                        @foreach($ftpSources as $f)
                            <option value="{{ $f->id }}" {{ old('ftp_source_id', $store->ftp_source_id) == $f->id ? 'selected' : '' }}>
                                {{ $f->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('ftp_source_id') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Region --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">REGION</label>
                    <select name="region_id" class="form-input w-full">
                        <option value="">-- none --</option>
                        @foreach($regions as $r)
                            <option value="{{ $r->id }}" {{ old('region_id', $store->region_id) == $r->id ? 'selected' : '' }}>
                                {{ $r->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('region_id') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Form Buttons --}}
        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.stores.index') }}"
               class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                <i class="far fa-times-circle"></i>
                <span>Cancel</span>
            </a>
            <button type="submit" class="btn-primary flex items-center gap-2">
                <i class="far fa-save"></i>
                <span>Update Store</span>
            </button>
        </div>
    </form>
</div>

{{-- Regenerate Modal --}}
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
                    <strong>Important:</strong> Save these credentials immediately. The old credentials will stop working and the secret will never be shown again!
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
function copyText(elementId) {
    const element = document.getElementById(elementId);
    element.select();
    document.execCommand('copy');
    showToast('Copied to clipboard!', 'success');
}

async function regenerateCredentials() {
    if (!confirm('Are you sure you want to regenerate API credentials? The old credentials will stop working immediately.')) {
        return;
    }

    try {
        const response = await fetch(`/admin/stores/{{ $store->id }}/regenerate-credentials`, {
            method: 'POST',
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
                    <div class="flex gap-2">
                        <input type="text" id="newApiKey" value="${data.api_credentials.api_key}" readonly class="form-input w-full bg-gray-50 font-mono text-sm">
                        <button onclick="copyText('newApiKey')" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded text-sm">
                            <i class="far fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">API Secret</label>
                    <div class="flex gap-2">
                        <input type="text" id="newApiSecret" value="${data.api_credentials.api_secret}" readonly class="form-input w-full bg-gray-50 font-mono text-sm">
                        <button onclick="copyText('newApiSecret')" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded text-sm">
                            <i class="far fa-copy"></i>
                        </button>
                    </div>
                </div>
                <button onclick="downloadCredentials('${data.api_credentials.api_key}', '${data.api_credentials.api_secret}')"
                        class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded flex items-center gap-2">
                    <i class="fas fa-download"></i> Download
                </button>
            `;

            document.getElementById('regenerateContent').innerHTML = content;
            document.getElementById('regenerateModal').classList.remove('hidden');
            showToast('Credentials regenerated successfully', 'success');
        }
    } catch (error) {
        showToast('Error regenerating credentials', 'error');
    }
}

async function toggleApiStatus() {
    const currentStatus = {{ $store->api_active ? 'true' : 'false' }};
    const action = currentStatus ? 'disable' : 'enable';

    if (!confirm(`Are you sure you want to ${action} API access?`)) {
        return;
    }

    try {
        const response = await fetch(`/admin/stores/{{ $store->id }}/toggle-api-status`, {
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
        showToast('Error toggling API status', 'error');
    }
}

function downloadCredentials(apiKey, apiSecret) {
    const content = `Store API Credentials - {{ $store->name }}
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
