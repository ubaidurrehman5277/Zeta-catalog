@extends('layouts.app')
@section('title', 'Import Export')
@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Import Export</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-semibold text-gray-700">Import / Export Products</h2>
        </div>
        @php
            $user = auth()->user();
        @endphp
        @if ($user->canCreate('import-export'))
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

                {{-- Export Section --}}
                <div class="bg-gray-50 rounded-lg p-6 border border-gray-200">
                    <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fa-solid fa-download mr-2 text-emerald-600"></i>
                        Export Products
                    </h3>

                    <p class="text-sm text-yellow-800 bg-yellow-50 border border-yellow-200 px-3 py-2 rounded-md mb-4">
                        Download
                        filtered products data as CSV file (English only).</p>
                    <form action="{{ route('admin.import-export.export-products') }}" method="GET" id="export-form"
                        class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Region *</label>
                            <select name="region_id" id="export-region-select" required class="form-input ">
                                <option value="">Select a Region</option>
                                @foreach ($regions as $region)
                                    <option value="{{ $region->id }}"
                                        {{ old('region_id') == $region->id ? 'selected' : '' }}>
                                        {{ $region->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('region_id')
                                <p class="w-full px-4 py-3 font-medium rounded-t-lg bg-amber-100 text-amber-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Export Type *</label>
                            <select name="export_type" id="export-type-select" required class="form-input ">
                                <option value="">Select Type</option>
                                <option value="full_product" {{ old('export_type') == 'full_product' ? 'selected' : '' }}>
                                    Full
                                    Product</option>
                                <option value="filter_base" {{ old('export_type') == 'filter_base' ? 'selected' : '' }}>
                                    Filter
                                    Base</option>
                            </select>
                            @error('export_type')
                                <p class="w-full px-4 py-3 font-medium rounded-t-lg bg-amber-100 text-amber-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                        {{-- Full Product Options --}}
                        <div id="full_options" style="display: none;" class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Product Lock Status</label>
                            <select name="lock_status"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="all" {{ old('lock_status', 'all') == 'all' ? 'selected' : '' }}>All
                                </option>
                                <option value="locked" {{ old('lock_status') == 'locked' ? 'selected' : '' }}>Locked
                                </option>
                                <option value="unlocked" {{ old('lock_status') == 'unlocked' ? 'selected' : '' }}>Unlocked
                                </option>
                            </select>
                            @error('lock_status')
                                <p class="w-full px-4 py-3 font-medium rounded-t-lg bg-amber-100 text-amber-600">
                                    {{ $message }}</p>
                            @enderror
                        </div>
                        {{-- Filter Base Options --}}
                        <div id="filter_options" style="display: none;" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Select Attributes to Filter/Export (Check to include)
                                </label>
                                @foreach ($attributes as $attribute)
                                    <div
                                        class="flex items-center space-x-3 p-2 border border-gray-200 rounded-md bg-white mb-1">
                                        <input type="checkbox" name="attributes[]" value="{{ $attribute->id }}"
                                            id="attr_{{ $attribute->id }}"
                                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                        <label for="attr_{{ $attribute->id }}"
                                            class="text-sm font-medium text-gray-700 flex-1 min-w-0 truncate">
                                            {{ $attribute->frontend_label }}
                                        </label>
                                        <select name="field_lock_status[{{ $attribute->id }}]"
                                            class="border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm w-28 h-9 flex-shrink-0">
                                            <option value="all"
                                                {{ old("field_lock_status.{$attribute->id}", 'all') == 'all' ? 'selected' : '' }}>
                                                All</option>
                                            <option value="locked"
                                                {{ old("field_lock_status.{$attribute->id}") == 'locked' ? 'selected' : '' }}>
                                                Locked</option>
                                            <option value="unlocked"
                                                {{ old("field_lock_status.{$attribute->id}") == 'unlocked' ? 'selected' : '' }}>
                                                Unlocked</option>
                                        </select>
                                    </div>
                                @endforeach
                                @error('attributes')
                                    <p class="w-full px-4 py-3 font-medium rounded-t-lg bg-amber-100 text-amber-600">
                                        {{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        @if ($user->canCreate('export-csv'))
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-download mr-2"></i>
                                Export CSV
                            </button>
                        @endif
                    </form>

                </div>

                {{-- Import Section --}}
                <div class="bg-gray-50 rounded-lg p-6 border border-gray-200">
                    <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fa-solid fa-upload mr-2 text-blue-600"></i>
                        Import Products
                    </h3>
                    <p class="text-sm text-yellow-800 bg-yellow-50 border border-yellow-200 px-3 py-2 rounded-md mb-4">
                        Select a region and upload a CSV file to import or update products (English only).
                        Use the template below.
                    </p>
                    <form action="{{ route('admin.import-export.import') }}" method="POST" enctype="multipart/form-data"
                        id="import-form" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Region *</label>
                            <select name="region_id" id="import-region-select" required class="form-input ">
                                <option value="">Select a Region</option>
                                @foreach ($regions as $region)
                                    <option value="{{ $region->id }}" data-system="{{ $region->measurement_system }}"
                                        {{ old('region_id') == $region->id ? 'selected' : '' }}>
                                        {{ $region->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('region_id')
                                <p class="w-full px-4 py-3 font-medium rounded-t-lg bg-amber-100 text-amber-600">
                                    {{ $message }}</p>
                            @enderror
                        </div>
                        {{-- NEW: Measurement System for Import --}}
                        <div>
                            <p
                                class="text-sm text-yellow-800 bg-yellow-50 border border-yellow-200 px-3 py-2 rounded-md mb-4">
                                Default measurement system is KG/CM. If you want to change it,
                                select an option below.</p>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Measurement System</label>
                            <select name="measurement_system" id="import-ms-select" class="form-input ">
                                <option value="kg_cm">KG/CM</option>
                                <option value="lbs_inches">LBS/Inches</option>
                            </select>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">CSV File *</label>

                            <div class="flex items-center">
                                <!-- Custom Choose File Button -->
                                <label
                                    class="w-1/4 px-3 py-2 border border-gray-300 rounded-l-lg bg-white text-sm text-gray-500 cursor-pointer hover:bg-gray-50">
                                    <span id="csv-file-label">Choose File</span>

                                    <!-- IMPORTANT: real input (hidden) with original name + backend compatibility -->
                                    <input type="file" name="csv_file" accept=".csv" required class="csv-file-input hidden">
                                </label>

                                <!-- File name display -->
                                <span id="csv-file-name"
                                    class="px-3 py-2 border border-l-0 border-gray-300 rounded-r-lg bg-gray-50 text-sm text-gray-500 w-3/4">
                                    No file chosen
                                </span>
                            </div>

                            @error('csv_file')
                                <p class="w-full px-4 py-3 font-medium rounded-t-lg bg-amber-100 text-amber-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="flex space-x-3">
                            @if ($user->canCreate('import-export'))
                                <button type="submit" class="btn-primary">
                                    <i class="fa-solid fa-upload mr-2"></i>
                                    Import CSV
                                </button>

                                <a href="{{ route('admin.import-export.export-template') }}"
                                    class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition duration-200 text-sm">
                                    <i class="fa-solid fa-file-csv mr-2"></i>
                                    Download Template
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        @else
            <div
                class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md mb-4">
                <i class="fa-solid fa-circle-xmark mt-1"></i>
                <p>You don’t have permission to perform this action.</p>
            </div>
        @endif
        {{-- Instructions --}}
        <div class="mt-8 p-4 bg-blue-50 rounded-lg border border-blue-200">
            <h4 class="font-semibold text-blue-800 mb-2">Import Instructions:</h4>
            <ul class="text-sm text-blue-700 space-y-1 ml-4">
                <li>• Select the region (applies to all rows).</li>
                <li>• Download the template and fill in your product data (English language only).</li>
                <li>• <strong>Required fields: SKU.</strong> Remove sample row before uploading.</li>
                <li>• Existing locked products/fields skipped; unlocked updated, new created (unlocked).</li>
                <li>• Column headers must match attribute labels exactly.</li>
                <li>• Supports 50K-100K rows; process may take time.</li>
                <li>• <strong>New:</strong> Large imports are queued in background; check logs for results.</li>
            </ul>
        </div>
    </div>

    @if (session('import_queued'))
        @push('scripts')
            <script>
                window.importQueued = {
                    message: "{{ session('import_queued.message') }}",
                    historyId: "{{ session('import_queued.history_id') ?? '' }}"
                };
            </script>
        @endpush
    @endif

    @if (session('import_result'))
        @php $result = session('import_result'); @endphp
        @push('scripts')
            <script>
                window.importResult = {!! json_encode($result) !!};
            </script>
        @endpush
    @endif
@endsection
