@extends('layouts.app')

@section('title', 'FTP Import')

@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.import-export.index') }}" class="hover:underline text-gray-400">Import Export</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">FTP Import</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="mx-6 grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Left Column: Import Products from FTP Source -->
        <div class="card p-6 bg-white shadow-sm rounded-lg">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-semibold text-gray-700">Import Products from FTP (Excel)</h2>
            </div>

            @php
                $user = auth()->user();
            @endphp

            @if ($user->canCreate('import-export-ftp'))
                <div class="bg-gray-50 rounded-lg p-6 border border-gray-200">
                    <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fa-solid fa-upload mr-2"></i>
                        Auto-Fetch Excel from Configured FTP Source
                    </h3>
                    <p class="flex items-start gap-2 text-sm text-yellow-800 bg-yellow-50 border border-yellow-200 px-3 py-2 rounded-md mb-4">
                        Select an FTP source that has been configured for product imports. The system will connect using the stored credentials and download the Excel file from the specified product file path.
                    </p>

                    <form action="{{ route('admin.import-export.ftp-import') }}" method="POST" class="space-y-4" id="ftpImportForm">
                        @csrf
                        <input type="hidden" name="import_type" value="products">

                        <div class="w-full">
                            <label class="block text-sm font-medium text-gray-700 mb-1">FTP Source (Products) *</label>
                            <select id="ftp_source_id" name="ftp_source_id" required class="form-input">
                                <option value="">Select FTP Source</option>
                                @foreach ($productFtpSources as $ftpSource)
                                    <option value="{{ $ftpSource->id }}" {{ old('ftp_source_id') == $ftpSource->id ? 'selected' : '' }}>
                                        {{ $ftpSource->name }}
                                        @if($ftpSource->region)
                                            (Region: {{ $ftpSource->region->name }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('ftp_source_id')
                                <p class="w-full px-4 py-3 font-medium rounded-t-lg bg-amber-100 text-amber-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex space-x-3">
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-sync-alt mr-2"></i>
                                Update Products
                            </button>
                            <a href="{{ route('admin.import-export.index') }}" class="btn-secondary">
                                <i class="fa-solid fa-arrow-left mr-2"></i>
                                Back
                            </a>
                        </div>
                    </form>
                </div>
            @else
                <div class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md mb-4">
                    <i class="fa-solid fa-circle-xmark mt-1"></i>
                    <p>You don't have permission to perform this action.</p>
                </div>
            @endif
        </div>

        <!-- Right Column: Import Prices & Stock -->
        <div class="card p-6 bg-white shadow-sm rounded-lg">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-semibold text-gray-700">Import Prices & Stock from FTP (Excel)</h2>
            </div>

            @if ($user->canCreate('import-export-ftp'))
                <div class="bg-gray-50 rounded-lg p-6 border border-gray-200">
                    <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fa-solid fa-upload mr-2"></i>
                        Auto-Fetch Latest Excel from FTP
                    </h3>
                    <p class="flex items-start gap-2 text-sm text-yellow-800 bg-yellow-50 border border-yellow-200 px-3 py-2 rounded-md mb-4">
                        <strong>Select Price Stock Region</strong> to auto-download and import prices/stock. System uses FTP credentials from the selected region's FTP source.
                    </p>

                    <form action="{{ route('admin.import-export.ftp-price-stock-import') }}" method="POST" class="space-y-4" id="ftpPriceStockForm">
                        @csrf

                        <div class="w-full">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Price Stock Region *</label>
                            <select id="price_stock_region_id" name="price_stock_region_id" required class="form-input">
                                <option value="">Select a Price Stock Region</option>
                                @foreach ($priceStockRegions as $priceRegion)
                                    <option value="{{ $priceRegion->id }}" {{ old('price_stock_region_id') == $priceRegion->id ? 'selected' : '' }}>
                                        {{ $priceRegion->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('price_stock_region_id')
                                <p class="w-full px-4 py-3 font-medium rounded-t-lg bg-amber-100 text-amber-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex space-x-3">
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-sync-alt mr-2"></i>
                                Update Prices & Stock
                            </button>
                            <a href="{{ route('admin.import-export.index') }}" class="btn-secondary">
                                <i class="fa-solid fa-arrow-left mr-2"></i>
                                Back
                            </a>
                        </div>
                    </form>
                </div>
            @else
                <div class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md mb-4">
                    <i class="fa-solid fa-circle-xmark mt-1"></i>
                    <p>You don't have permission to perform this action.</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Shared Instructions --}}
    <div class="mx-6 mt-8 p-4 bg-blue-50 rounded-lg border border-blue-200">
        <h4 class="font-semibold text-blue-800 mb-2">FTP Upload Instructions (for your team):</h4>
        <ul class="text-sm text-blue-700 space-y-1 ml-4">
            <li>• <strong>Products:</strong> Upload Excel to the FTP server configured in the selected FTP Source. Use the exact path defined in "Product File URL".</li>
            <li>• <strong>Prices & Stock:</strong> Upload Excel to Price Stock Region FTP. System auto-detects latest file by modified date.</li>
            <li>• Follow same format rules as CSV template (SKU required in first column, headers normalized).</li>
            <li>• Supports 50K-100K rows; queued in background.</li>
        </ul>
    </div>

    @if (session('ftp_queued'))
        @php $queued = session('ftp_queued'); @endphp
        @push('scripts')
            <script>
                window.ftpQueued = {!! json_encode($queued) !!};
            </script>
        @endpush
    @endif
@endsection

@push('scripts')
<script>
function initializeFtpImportInteractions() {
    // Toast notification for successful queueing
    if (window.ftpQueued) {
        let message = `Import Queued Successfully!\n\n`;
        message += `• ${window.ftpQueued.message || 'Queued successfully.'}\n`;
        if (window.ftpQueued.region) {
            message += `• Region: ${window.ftpQueued.region}\n`;
        }
        if (window.ftpQueued.file_used) {
            message += `• File Used: ${window.ftpQueued.file_used}\n`;
        }
        if (window.ftpQueued.history_id) {
            message += `• History ID: ${window.ftpQueued.history_id}\n`;
        }
        message += `\nMonitor progress in Import History or logs (storage/logs/laravel.log).`;

        if (typeof window.showToast === 'function') {
            window.showToast(message, 'success');
        }
        delete window.ftpQueued;
    }
}

// Initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeFtpImportInteractions);
} else {
    initializeFtpImportInteractions();
}
</script>
@endpush
