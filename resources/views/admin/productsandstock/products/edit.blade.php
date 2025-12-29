@extends('layouts.app')

@section('title', 'Edit Product')
@section('breadcrumb')
    <div class="">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Edit Product</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">
        <h2 class="text-2xl font-semibold mb-6">Edit Product: {{ $product->sku }}</h2>

        <form action="{{ route('admin.products.update', $product->id) }}" method="POST" id="productForm">
            @csrf
            @method('PUT')

            {{-- Regions & SKU in same row --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

                {{-- Regions --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">Regions <span
                            class="text-red-500">*</span></label>
                    <input type="hidden" name="regions" value="{{ old('regions', $regionData->region_id ?? null) }}">
                    <select id="region-select" class="form-input " disabled>
                        <option value="">Select a region</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region->id }}" data-system="{{ $region->measurement_system }}"
                                {{ (old('regions', $regionData->region_id ?? null) == $region->id ? 'selected' : '') }}>
                                {{ $region->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('regions')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- SKU --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">SKU <span
                            class="text-red-500">*</span></label>
                    <input type="hidden" name="sku" value="{{ old('sku', $product->sku) }}">
                    <p class="form-input bg-gray-50 text-gray-700 cursor-not-allowed px-3 py-2 rounded-md border">{{ old('sku', $product->sku) }}</p>
                    @error('sku')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- Measurement System --}}
            <div class="mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Measurement System</label>
                    <p class="text-sm text-yellow-800 bg-yellow-50 border border-yellow-200 px-3 py-2 rounded-md mb-4">
                        Default measurement system is KG/CM. If you want to change it, select an option below.
                    </p>

                    <select name="measurement_system" id="measurement-system-select" class="form-input ">
                        <option value="kg_cm" {{ old('measurement_system', $regionData->measurement_system ?? 'kg_cm') == 'kg_cm' ? 'selected' : '' }}>KG/CM
                        </option>
                        <option value="lbs_inches" {{ old('measurement_system', $regionData->measurement_system ?? 'kg_cm') == 'lbs_inches' ? 'selected' : '' }}>
                            LBS/Inches</option>
                    </select>
                </div>
            </div>

            {{-- Attributes Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                @php $sortedAttributes = collect($attributes)->sortBy('sort_order'); @endphp
                @foreach ($sortedAttributes as $attribute)
                    @php
                        $fieldName = 'attribute_' . $attribute->id;
                        $isLockedField = 'is_locked_' . $attribute->id;
                        $isRequired = $attribute->is_required ? 'required' : '';
                        $attributeValue = $attributeValues[$attribute->id] ?? ['value' => null, 'is_locked' => 0];
                    @endphp
                    @if ($attribute->backend_type === 'text')
                        <div class="md:col-span-2 mb-4">
                            <label class="block font-medium text-gray-700 mb-2">
                                {{ $attribute->frontend_label }}
                                @if ($isRequired)
                                    <span class="text-red-500">*</span>
                                @endif
                            </label>

                            {{-- Hidden textarea for form submission --}}
                            <textarea name="{{ $fieldName }}" id="textarea-{{ $attribute->id }}" class="quill-textarea form-input "
                                style="display: none !important;" {{ $isRequired }} rows="10">{{ old($fieldName, $attributeValue['value']) }}</textarea>

                            {{-- Quill Editor Container --}}
                            <div id="editor-wrapper-{{ $attribute->id }}" class="editor-wrapper form-input border-0 m-0 p-0">
                                <div id="quill-editor-{{ $attribute->id }}" class="quill-editor-content">
                                    {!! old($fieldName, $attributeValue['value']) !!}
                                </div>
                            </div>

                            {{-- Hidden lock field --}}
                            <input type="hidden" name="{{ $isLockedField }}" value="{{ old($isLockedField, $attributeValue['is_locked'] ?? 0) }}">

                            @error($fieldName)
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @else
                        <div class="mb-4">
                            <label class="block font-medium text-gray-700 mb-2">
                                {{ $attribute->frontend_label }}
                                @if ($isRequired)
                                    <span class="text-red-500">*</span>
                                @endif
                            </label>

                            @if ($attribute->backend_type === 'varchar')
                                <input type="text" id="attr-input-{{ $attribute->id }}" name="{{ $fieldName }}"
                                    value="{{ old($fieldName, $attributeValue['value']) }}" class="form-input" {{ $isRequired }}>
                            @elseif ($attribute->backend_type === 'int')
                                <input type="number" id="attr-input-{{ $attribute->id }}" name="{{ $fieldName }}"
                                    value="{{ old($fieldName, $attributeValue['value']) }}" class="form-input" {{ $isRequired }}>
                            @elseif ($attribute->backend_type === 'decimal')
                                <input type="number" step="0.01" id="attr-input-{{ $attribute->id }}"
                                    name="{{ $fieldName }}" value="{{ old($fieldName, $attributeValue['value']) }}" class="form-input"
                                    {{ $isRequired }}>
                            @endif

                            {{-- Hidden lock field --}}
                            <input type="hidden" name="{{ $isLockedField }}" value="{{ old($isLockedField, $attributeValue['is_locked'] ?? 0) }}">

                            @error($fieldName)
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- Save & Cancel Buttons --}}
            <div class="mt-6">
                <button type="submit" id="saveBtn"
                    class="btn-primary">
                    Update Product
                </button>
                <a href="{{ route('admin.products.index') }}"
                    class="btn-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    @include('components.toast-notifications')
@endsection
