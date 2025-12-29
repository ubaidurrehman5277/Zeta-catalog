{{-- resources/views/admin/product-images/manage.blade.php --}}
@extends('layouts.app')
@section('title', 'Manual Product Image Upload')
@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Manual Image Upload</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">
        <h2 class="text-md font-semibold mb-6">Manual Product Image Upload (Single Product)</h2>
        @php
            $user = auth()->user();
        @endphp
        @if ($user->canCreate('product-images'))
            <form action="{{ route('admin.product-images.store-from-sku') }}" method="POST" enctype="multipart/form-data"
                id="imageUploadForm">
                @csrf
                <input type="hidden" name="removed_ids" id="removed-ids" value="[]">
                <input type="hidden" name="primary_id" id="primary-id" value="">
                <input type="hidden" name="primary_new_index" id="primary-new-index" value="-1">
                <div class="rounded-lg p-6 border border-gray-200 mb-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6 items-center">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Region <span
                                    class="text-red-500">*</span></label>
                            <select name="region_id" id="region-select" class="form-input" required>
                                <option value="">Select Region</option>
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
                            <p class="text-xs text-gray-500 mt-1">Select a region to load available SKUs.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">SKU <span
                                    class="text-red-500">*</span></label>
                            <select name="sku" id="sku-select" class="form-input" disabled required>
                                <option value="">Select Region First</option>
                                @if (old('sku'))
                                    <option value="{{ old('sku') }}" selected>{{ old('sku') }}</option>
                                @endif
                            </select>
                            @error('sku')
                                <p class="w-full px-4 py-3 font-medium rounded-t-lg bg-amber-100 text-amber-600">
                                    {{ $message }}
                                </p>
                            @enderror
                            <p class="text-xs text-gray-500 mt-1">SKUs for the selected region will appear here.</p>
                        </div>
                        <div class="md:col-span-1 flex justify-center md:justify-end">
                            <button type="submit" id="upload-btn"
                                class="btn-primary disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fa-solid fa-upload mr-2"></i> Upload Images
                            </button>
                        </div>
                    </div>
                    {{-- New Files Section --}}
                    <div class="mb-6" id="file-input-section" style="display: none;">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select New Images (Single or Multiple,
                            JPG/PNG/WEBP, Max 5MB each)</label>
                        <div class="flex items-center w-1/2">
                            <label for="images-input"
                                class="w-1/4 px-3 py-2 border border-gray-300 rounded-l-lg bg-white text-sm text-gray-500 cursor-pointer hover:bg-gray-50 flex items-center">
                                <span>Choose File</span>
                                <input type="file" name="images[]" id="images-input" multiple
                                    accept="image/jpeg,image/png,image/webp" class="hidden">
                            </label>
                            <span id="file-chosen-span"
                                class="w-3/4 px-3 py-2 border border-l-0 border-gray-300 rounded-r-lg bg-gray-50 text-sm text-gray-500">
                                No file chosen
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Hold Ctrl (or Cmd on Mac) to select multiple files.</p>
                        <div id="file-list" class="mt-2 text-sm text-gray-600"></div>
                        @error('images')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    {{-- Existing Images Section --}}
                    <div class="mb-6" id="existing-images-section" style="display: none;">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Current Images (Click × to Remove, or
                            "Set
                            as Primary" to make cover image)</label>
                        <p class="text-xs text-gray-500 mb-2">Removed images will be deleted on save.</p>
                        <div id="existing-images-grid"
                            class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-3 gap-4"></div>
                        @error('removed_ids')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                {{-- Instructions --}}
                <div class="bg-blue-50 border border-blue-200 rounded p-4 mb-6">
                    <h3 class="text-sm font-medium text-blue-800 mb-2">How to Use:</h3>
                    <ol class="text-sm text-blue-700 list-decimal list-inside space-y-1">
                        <li>Select a <strong>Region</strong> to load SKUs.</li>
                        <li>Select a <strong>SKU</strong>.</li>
                        <li>Review/remove existing images (optional).</li>
                        <li>Add new images (optional).</li>
                        <li>Set a primary image if desired (yellow badge indicates primary).</li>
                        <li>Click <strong>Upload Images</strong> to apply changes.</li>
                    </ol>
                </div>
            </form>
        @else
            <div
                class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md mb-4">
                <i class="fa-solid fa-circle-xmark mt-1"></i>
                <p>You don’t have permission to perform this action.</p>
            </div>
        @endif
        @if (old('region_id') && old('sku') && session('updated_images'))
            {{-- Preview all updated images --}}
            <div class="mt-8 pt-8 border-t border-gray-200">
                <h3 class="text-lg font-semibold mb-4">Updated Images for SKU: {{ old('sku') }} (Region:
                    {{ $regions->find(old('region_id'))?->name ?? 'Unknown' }})</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    @foreach (session('updated_images') as $image)
                        <div
                            class="relative border rounded-lg p-3 bg-gray-50 {{ $image['is_canonical'] ? 'ring-2 ring-yellow-500' : '' }}">
                            @if ($image['is_canonical'])
                                <span
                                    class="primary-badge bg-yellow-500 text-white px-2 py-1 rounded text-xs absolute top-2 left-2 z-10">Primary</span>
                            @endif
                            <img src="{{ Storage::url($image['path']) }}" alt="Image"
                                class="w-full h-48 object-cover rounded mb-2"
                                onerror="this.src='https://via.placeholder.com/200x150?text=No+Image'">
                            <p class="text-sm text-gray-600 truncate">
                                {{ $image['filename'] ?? basename($image['path']) }}
                            </p>
                            <div class="flex justify-between items-center mt-2">
                                <span class="text-xs text-gray-500">{{ number_format(($image['filesize'] ?? 0) / 1024) }}
                                    KB | {{ $image['width'] }}x{{ $image['height'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @push('scripts')
            <script>
                window.ProductImageConfig = {
                    oldSku: @json(old('sku') ?: ''),
                    skusUrl: '{{ url('admin/product-images/skus') }}',
                    existingUrl: '{{ url('admin/product-images/existing') }}',
                    storageUrl: '{{ Storage::url('') }}',
                };
            </script>
        @endpush
    </div>
@endsection
