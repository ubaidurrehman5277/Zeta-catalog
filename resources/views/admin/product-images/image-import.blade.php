{{-- resources/views/admin/import-export/image-import.blade.php --}}
@extends('layouts.app')
@section('title', 'Import Product Images via CSV')
@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>

            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>

            <a href="{{ route('admin.import-export.index') }}" class="hover:underline text-gray-400">Import/Export</a>
            <span class="text-gray-400">/</span>

            <span class="text-gray-400">CSV Image Import</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">
        <h2 class="text-2xl font-semibold mb-6">Import Product Images via CSV</h2>
        @php
            $user = auth()->user();
        @endphp
        @if ($user->canCreate('import-export-csv-image'))
            <div class="mb-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
                <h3 class="text-lg font-medium mb-2">CSV Format Instructions</h3>
                <p class="text-sm text-gray-600">
                    Upload a CSV file with columns: <code>sku</code> (product SKU) and <code>image_url</code> (full URL to
                    image).
                    Multiple images per SKU: Separate URLs with commas (no spaces). Locked products will be skipped.
                </p>
                <pre class="bg-gray-100 p-4 rounded mt-2 text-sm overflow-x-auto">
sku,image_url
ABC123,"https://example.com/image1.jpg,https://example.com/image2.png,https://example.com/image3.webp"
DEF456,https://example.com/single-image.jpg
        </pre>
            </div>
            <div class="flex space-x-3 mb-6">
                <a href="{{ route('admin.import-export.images.sample') }}"
                    class="flex items-center text-xs px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition duration-200">
                    <i class="text-sm fa-solid fa-file-csv mr-2"></i>
                    Download Sample CSV
                </a>
                <a href="{{ route('admin.import-export.image-history') }}" class="btn-secondary">
                    <i class="fa-solid fa-history mr-2"></i> View History
                </a>
            </div>
            <form action="{{ route('admin.import-export.images.csv-import') }}" method="POST"
                enctype="multipart/form-data">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block font-medium text-gray-700 mb-2">Region <span
                                class="text-red-500">*</span></label>
                        <select name="region_id" class="form-input" required>
                            <option value="">Select Region</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}" {{ old('region_id') == $region->id ? 'selected' : '' }}>
                                    {{ $region->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('region_id')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block font-medium text-gray-700 mb-2">
                            CSV File <span class="text-red-500">*</span>
                        </label>

                        <div class="flex items-center">
                            <!-- Left Side: Choose File Button -->
                            <label
                                class="w-1/4 px-3 py-2 border border-gray-300 rounded-l-lg bg-white
                       text-sm text-gray-500 cursor-pointer hover:bg-gray-50">
                                <span>Choose File</span>

                                <!-- Hidden real file input -->
                                <input type="file" name="csv_file" accept=".csv,.txt" required class="csv-image-file-input hidden">
                            </label>

                            <!-- Right Side: File Name Display -->
                            <span id="csv-file-name-second"
                                class="w-3/4 px-3 py-2 border border-l-0 border-gray-300 rounded-r-lg
                     bg-gray-50 text-sm text-gray-500">
                                No file chosen
                            </span>
                        </div>

                        @error('csv_file')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <button type="submit" class="btn-primary">
                    <i class="fa-solid fa-upload mr-2"></i> Queue CSV Import
                </button>
            </form>
        @else
            <div
                class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md mb-4">
                <i class="fa-solid fa-circle-xmark mt-1"></i>
                <p>You don’t have permission to perform this action.</p>
            </div>
        @endif
        <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
            <h4 class="font-semibold text-blue-800 mb-2">Import Instructions:</h4>
            <ul class="text-sm text-blue-700 space-y-1 ml-4">
                <li>• Download the sample CSV, fill in your data, and upload.</li>
                <li>• <strong>Required:</strong> Valid SKU (must exist in the region) and at least one image URL.</li>
                <li>• Locked products skipped automatically; unlocked get images added/updated (global, region-checked).
                </li>
                <li>• Supports multiple URLs per SKU (comma-separated, quoted if needed).</li>
                <li>• Large imports queued; check history/logs for stats (processed, updated, skipped, errors).</li>
            </ul>
        </div>

    </div>

    @if (session('import_queued'))
        @php $queued = session('import_queued'); @endphp
        @push('scripts')
            <script>
                window.imageImportQueued = {!! json_encode($queued) !!};
            </script>
        @endpush
    @endif

    @if (session('import_result'))
        @php $result = session('import_result'); @endphp
        @push('scripts')
            <script>
                window.imageImportResult = {!! json_encode($result) !!};
            </script>
        @endpush
    @endif
@endsection
