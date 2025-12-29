@extends('admin.settings.layout')

@section('title', 'Add Store')

@section('breadcrumb')
    <i class="fa-solid fa-home text-gray-400"></i>
    <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-emerald-600">Dashboard</a>
    <span class="text-gray-300">/</span>
    <a href="{{ route('admin.stores.index') }}" class="text-gray-600 hover:text-emerald-600">Stores</a>
    <span class="text-gray-300">/</span>
    <span class="text-gray-600">Create</span>
@endsection

@section('settings-content')
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

<div class="p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-6">Add New Store</h2>

    <form action="{{ route('admin.stores.store') }}" method="POST" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Name --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">NAME <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-input w-full" required placeholder="Store Name">
                @error('name') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- URL --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">URL</label>
                <input type="url" name="url" value="{{ old('url') }}" class="form-input w-full" placeholder="https://example.com">
                @error('url') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Contact Email --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">CONTACT EMAIL</label>
                <input type="email" name="contact_email" value="{{ old('contact_email') }}" class="form-input w-full" placeholder="contact@example.com">
                @error('contact_email') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Marketing Manager Email --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">MARKETING MANAGER EMAIL</label>
                <input type="email" name="marketing_manager_email" value="{{ old('marketing_manager_email') }}" class="form-input w-full" placeholder="manager@example.com">
                @error('marketing_manager_email') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- FTP Source --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">FTP SOURCE</label>
                <select name="ftp_source_id" class="form-input w-full">
                    <option value="">-- none --</option>
                    @foreach($ftpSources as $f)
                        <option value="{{ $f->id }}" {{ old('ftp_source_id') == $f->id ? 'selected' : '' }}>{{ $f->name }}</option>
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
                        <option value="{{ $r->id }}" {{ old('region_id') == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
                @error('region_id') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Info Box --}}
        <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-blue-700">
                        <strong>Note:</strong> API credentials (API Key & Secret) will be automatically generated when you create this store.
                        Make sure to save them immediately as the secret will only be shown once.
                    </p>
                </div>
            </div>
        </div>

        {{-- Form Buttons --}}
        <div class="flex justify-end pt-4 border-t gap-2 border-gray-200">
            <a href="{{ route('admin.stores.index') }}"
               class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                <i class="far fa-times-circle"></i>
                <span>Cancel</span>
            </a>
            <button type="submit" class="btn-primary flex items-center gap-2">
                <i class="far fa-save"></i>
                <span>Save Store</span>
            </button>
        </div>
    </form>
</div>

{{-- API Credentials Modal --}}
@if(session('api_credentials'))
<div id="credentialsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-2/3 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-key text-emerald-500"></i>
                    API Credentials Generated
                </h3>
            </div>

            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-yellow-700">
                            <strong>Important:</strong> Please save these credentials immediately. The API Secret will never be shown again!
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                {{-- API Key --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">API Key</label>
                    <div class="flex gap-2">
                        <input type="text"
                               id="apiKey"
                               value="{{ session('api_credentials')['api_key'] }}"
                               readonly
                               class="form-input w-full bg-gray-50 font-mono text-sm">
                        <button onclick="copyToClipboard('apiKey')"
                                class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded text-sm">
                            <i class="far fa-copy"></i> Copy
                        </button>
                    </div>
                </div>

                {{-- API Secret --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">API Secret</label>
                    <div class="flex gap-2">
                        <input type="text"
                               id="apiSecret"
                               value="{{ session('api_credentials')['api_secret'] }}"
                               readonly
                               class="form-input w-full bg-gray-50 font-mono text-sm">
                        <button onclick="copyToClipboard('apiSecret')"
                                class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded text-sm">
                            <i class="far fa-copy"></i> Copy
                        </button>
                    </div>
                </div>

                {{-- Usage Instructions --}}
                <div class="bg-gray-50 p-4 rounded">
                    <h4 class="text-sm font-semibold text-gray-900 mb-2">Usage Instructions:</h4>
                    <p class="text-sm text-gray-600 mb-2">Add these headers to your API requests:</p>
                    <code class="block bg-gray-800 text-green-400 p-3 rounded text-xs overflow-x-auto">
X-API-Key: {{ session('api_credentials')['api_key'] }}<br>
X-API-Secret: {{ session('api_credentials')['api_secret'] }}
                    </code>
                </div>
            </div>

            <div class="flex justify-end mt-6 gap-2">
                <button onclick="downloadCredentials()"
                        class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded flex items-center gap-2">
                    <i class="fas fa-download"></i> Download
                </button>
                <button onclick="closeModal()"
                        class="px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded flex items-center gap-2">
                    <i class="fas fa-check"></i> I've Saved Them
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function copyToClipboard(elementId) {
    const element = document.getElementById(elementId);
    element.select();
    document.execCommand('copy');

    Toastify({
        text: "Copied to clipboard!",
        duration: 2000,
        gravity: "top",
        position: "right",
        backgroundColor: "#10b981",
    }).showToast();
}

function downloadCredentials() {
    const apiKey = document.getElementById('apiKey').value;
    const apiSecret = document.getElementById('apiSecret').value;

    const content = `Store API Credentials
=====================
Generated: ${new Date().toLocaleString()}

API Key: ${apiKey}
API Secret: ${apiSecret}

Usage Instructions:
==================
Add these headers to your API requests:

X-API-Key: ${apiKey}
X-API-Secret: ${apiSecret}

IMPORTANT: Keep these credentials secure!
`;

    const blob = new Blob([content], { type: 'text/plain' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'store-api-credentials.txt';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);

    Toastify({
        text: "Credentials downloaded!",
        duration: 2000,
        gravity: "top",
        position: "right",
        backgroundColor: "#10b981",
    }).showToast();
}

function closeModal() {
    document.getElementById('credentialsModal').remove();
}
</script>
@endif

<script>
    @if (session('success') && !session('api_credentials'))
        Toastify({
            text: "{{ session('success') }}",
            duration: 3000,
            close: true,
            gravity: "top",
            position: "right",
            backgroundColor: "#10b981",
            stopOnFocus: true,
        }).showToast();
    @endif

    @if (session('error'))
        Toastify({
            text: "{{ session('error') }}",
            duration: 3000,
            close: true,
            gravity: "top",
            position: "right",
            backgroundColor: "#ef4444",
            stopOnFocus: true,
        }).showToast();
    @endif
</script>
@endsection
