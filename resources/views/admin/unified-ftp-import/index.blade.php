<!-- FILE: views/admin/unified-ftp-import/index.blade.php -->
@extends('layouts.app')
@section('title', 'Unified FTP Import - StoreKing')
@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Unified FTP Import</span>
        </h1>
    </div>
@endsection
@section('content')
    <div class="p-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-4 border-b">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Import from FTP</h2>
                        <p class="text-sm text-gray-500 mt-1">Process both product data and price/stock data in a single import</p>
                    </div>
                    <a href="{{ route('admin.unified-ftp-import.history') }}"
                       class="px-4 py-2 text-sm bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                        <i class="fas fa-history mr-2"></i>View History
                    </a>
                </div>
            </div>

            <div class="p-6">
                <form id="unifiedImportForm">
                    @csrf
                    <div class="space-y-6">
                        <!-- FTP Source -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                                FTP Source <span class="text-red-500">*</span>
                            </label>
                            <select name="ftp_source_id" id="ftp_source_id" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500">
                                <option value="">Select FTP Source</option>
                                @foreach($ftpSources as $source)
                                    <option value="{{ $source->id }}">{{ $source->name }} ({{ $source->ftp_host }})</option>
                                @endforeach
                            </select>
                            <div id="error-ftp_source_id" class="text-red-500 text-sm mt-1"></div>
                        </div>

                        <!-- Remote File Path -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                                Remote File Path <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="remote_file_path" id="remote_file_path" required
                                placeholder="/daily_feed/products_2024-12-18.csv"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500">
                            <p class="text-xs text-gray-500 mt-1">Full path to the CSV file on the FTP server</p>
                            <div id="error-remote_file_path" class="text-red-500 text-sm mt-1"></div>
                        </div>

                        <!-- Import Types -->
                        <div class="border-t pt-6">
                            <h3 class="text-base font-semibold text-gray-900 mb-4">Select Import Types</h3>
                            <p class="text-sm text-gray-500 mb-4">Choose which data to import from the file (select at least one)</p>

                            <!-- Product Data Import -->
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                                <div class="flex items-start">
                                    <input type="checkbox" id="import_product_data" name="import_product_data" value="1"
                                        class="mt-1 w-4 h-4 text-blue-600" onchange="toggleProductDataFields()">
                                    <div class="ml-3 flex-1">
                                        <label for="import_product_data" class="text-sm font-semibold text-gray-900 cursor-pointer">
                                            <i class="fas fa-box mr-2 text-blue-600"></i>Import Product Data
                                        </label>
                                        <p class="text-xs text-gray-600 mt-1">Import product attributes (name, description, specifications, etc.)</p>

                                        <div id="productDataFields" class="mt-3 space-y-3 hidden">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-700 mb-1">Product Data Region *</label>
                                                <select name="product_data_region_id" id="product_data_region_id"
                                                    class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                                                    <option value="">Select Region</option>
                                                    @foreach($dataRegions as $region)
                                                        <option value="{{ $region->id }}">{{ $region->name }}</option>
                                                    @endforeach
                                                </select>
                                                <div id="error-product_data_region_id" class="text-red-500 text-xs mt-1"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Price/Stock Import -->
                            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                <div class="flex items-start">
                                    <input type="checkbox" id="import_price_stock" name="import_price_stock" value="1"
                                        class="mt-1 w-4 h-4 text-green-600" onchange="togglePriceStockFields()">
                                    <div class="ml-3 flex-1">
                                        <label for="import_price_stock" class="text-sm font-semibold text-gray-900 cursor-pointer">
                                            <i class="fas fa-dollar-sign mr-2 text-green-600"></i>Import Price & Stock Data
                                        </label>
                                        <p class="text-xs text-gray-600 mt-1">Import pricing and inventory information</p>

                                        <div id="priceStockFields" class="mt-3 space-y-3 hidden">
                                            <div>
                                                <label class="block text-xs font-medium text-gray-700 mb-1">Price/Stock Region *</label>
                                                <select name="price_stock_region_id" id="price_stock_region_id"
                                                    class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                                                    <option value="">Select Region</option>
                                                    @foreach($priceStockRegions as $region)
                                                        <option value="{{ $region->id }}">{{ $region->name }}</option>
                                                    @endforeach
                                                </select>
                                                <div id="error-price_stock_region_id" class="text-red-500 text-xs mt-1"></div>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-gray-700 mb-1">Vendor Name *</label>
                                                <input type="text" name="vendor_name" id="vendor_name"
                                                    placeholder="e.g., Boston, STIC"
                                                    class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                                                <div id="error-vendor_name" class="text-red-500 text-xs mt-1"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="flex items-center justify-end gap-3 pt-4 border-t">
                            <button type="button" onclick="resetForm()"
                                class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                                <i class="far fa-times-circle mr-2"></i>Reset
                            </button>
                            <button type="submit" id="submitBtn"
                                class="px-5 py-2.5 text-sm font-medium text-white bg-[#01be5f] rounded-lg hover:bg-[#00a84c]">
                                <i class="fas fa-upload mr-2"></i>Start Import
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Info Box -->
        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex">
                <i class="fas fa-info-circle text-blue-600 mt-1"></i>
                <div class="ml-3">
                    <h3 class="text-sm font-semibold text-blue-900">How it works</h3>
                    <ul class="mt-2 text-sm text-blue-700 space-y-1">
                        <li>• The system will download the CSV file from your FTP server</li>
                        <li>• If product data import is enabled, it will update your product attributes in the selected region</li>
                        <li>• If price/stock import is enabled, it will update prices and inventory for the selected vendor and region</li>
                        <li>• Both imports run from the same CSV file, processing is done in background</li>
                        <li>• You'll receive a notification when the import is complete</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
function toggleProductDataFields() {
    const checkbox = document.getElementById('import_product_data');
    const fields = document.getElementById('productDataFields');
    const regionSelect = document.getElementById('product_data_region_id');

    if (checkbox.checked) {
        fields.classList.remove('hidden');
        regionSelect.required = true;
    } else {
        fields.classList.add('hidden');
        regionSelect.required = false;
        regionSelect.value = '';
    }
}

function togglePriceStockFields() {
    const checkbox = document.getElementById('import_price_stock');
    const fields = document.getElementById('priceStockFields');
    const regionSelect = document.getElementById('price_stock_region_id');
    const vendorInput = document.getElementById('vendor_name');

    if (checkbox.checked) {
        fields.classList.remove('hidden');
        regionSelect.required = true;
        vendorInput.required = true;
    } else {
        fields.classList.add('hidden');
        regionSelect.required = false;
        vendorInput.required = false;
        regionSelect.value = '';
        vendorInput.value = '';
    }
}

function resetForm() {
    document.getElementById('unifiedImportForm').reset();
    document.getElementById('productDataFields').classList.add('hidden');
    document.getElementById('priceStockFields').classList.add('hidden');

    // Clear error messages
    document.querySelectorAll('[id^="error-"]').forEach(el => el.textContent = '');
}

document.getElementById('unifiedImportForm').addEventListener('submit', function(e) {
    e.preventDefault();

    // Clear previous errors
    document.querySelectorAll('[id^="error-"]').forEach(el => el.textContent = '');

    // Validate at least one import type is selected
    const productData = document.getElementById('import_product_data').checked;
    const priceStock = document.getElementById('import_price_stock').checked;

    if (!productData && !priceStock) {
        Toastify({
            text: "Please select at least one import type",
            duration: 3000,
            gravity: "top",
            position: "right",
            backgroundColor: "#EF4444",
        }).showToast();
        return;
    }

    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';

    const formData = new FormData(this);

    fetch("{{ route('admin.unified-ftp-import.store') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Toastify({
                text: data.message,
                duration: 3000,
                gravity: "top",
                position: "right",
                backgroundColor: "#10B981",
            }).showToast();

            setTimeout(() => {
                window.location.href = "{{ route('admin.unified-ftp-import.history') }}";
            }, 1500);
        } else {
            if (data.errors) {
                Object.keys(data.errors).forEach(key => {
                    const errorEl = document.getElementById('error-' + key);
                    if (errorEl) {
                        errorEl.textContent = data.errors[key][0];
                    }
                });
            }

            Toastify({
                text: data.message || "Import failed",
                duration: 3000,
                gravity: "top",
                position: "right",
                backgroundColor: "#EF4444",
            }).showToast();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Toastify({
            text: "An error occurred",
            duration: 3000,
            gravity: "top",
            position: "right",
            backgroundColor: "#EF4444",
        }).showToast();
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-upload mr-2"></i>Start Import';
    });
});
</script>
@endpush
