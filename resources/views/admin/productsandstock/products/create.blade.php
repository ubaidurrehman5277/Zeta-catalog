@extends('layouts.app')

@section('title', 'Create Product')
@section('breadcrumb')
    <div class="">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Add Product</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">
        <h2 class="text-2xl font-semibold mb-6">Add New Product</h2>

        <form action="{{ route('admin.products.store') }}" method="POST" id="productForm">
            @csrf

            {{-- Regions & SKU in same row --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

                {{-- Regions --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">Regions <span
                            class="text-red-500">*</span></label>
                    <select name="regions" id="region-select" class="form-input" required>
                        <option value="">Select a region</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region->id }}" data-system="{{ $region->measurement_system }}"
                                {{ old('regions') == $region->id ? 'selected' : '' }}>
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
                    <input type="text" name="sku" value="{{ old('sku') }}" class="form-input" required
                        maxlength="100">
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

                    <select name="measurement_system" id="measurement-system-select" class="form-input">
                        <option value="kg_cm" {{ old('measurement_system') == 'kg_cm' ? 'selected' : '' }}>KG/CM
                        </option>
                        <option value="lbs_inches" {{ old('measurement_system') == 'lbs_inches' ? 'selected' : '' }}>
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
                        $isRequired = $attribute->is_required ? 'required' : '';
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
                                style="display: none !important;" {{ $isRequired }} rows="10">{{ old($fieldName) }}</textarea>

                            {{-- Quill Editor Container --}}
                            <div id="editor-wrapper-{{ $attribute->id }}" class="editor-wrapper form-input border-0 m-0 p-0">
                                <div id="quill-editor-{{ $attribute->id }}" class="quill-editor-content">
                                    {!! old($fieldName) !!}
                                </div>
                            </div>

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
                                    value="{{ old($fieldName) }}" class="form-input" {{ $isRequired }}>
                            @elseif ($attribute->backend_type === 'int')
                                <input type="number" id="attr-input-{{ $attribute->id }}" name="{{ $fieldName }}"
                                    value="{{ old($fieldName) }}" class="form-input" {{ $isRequired }}>
                            @elseif ($attribute->backend_type === 'decimal')
                                <input type="number" step="0.01" id="attr-input-{{ $attribute->id }}"
                                    name="{{ $fieldName }}" value="{{ old($fieldName) }}" class="form-input"
                                    {{ $isRequired }}>
                            @endif

                            @error($fieldName)
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- Attribute Locks --}}
            <div class="mb-6 p-4">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Lock Attributes</h3>
                    <label class="relative inline-flex items-center cursor-pointer select-none">
                        <input type="checkbox" id="lockAllToggle" class="sr-only peer">
                        <div
                            class="relative w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-emerald-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600">
                        </div>
                        <span class="ml-3 text-sm font-medium text-gray-900">Lock All Attributes</span>
                    </label>
                </div>
                @foreach ($attributes as $attribute)
                    <div class="w-1/3 mb-4">
                        <label class="db-field-title" for="unlocked_{{ $attribute->id }}">{{ $attribute->frontend_label }}</label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input id="unlocked_{{ $attribute->id }}"
                                           type="radio"
                                           class="custom-radio-field"
                                           name="is_locked_{{ $attribute->id }}"
                                           value="0"
                                           {{ old('is_locked_' . $attribute->id, 0) != 1 ? 'checked' : '' }}>
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="unlocked_{{ $attribute->id }}" class="db-field-label">Unlocked</label>
                            </div>
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input id="locked_{{ $attribute->id }}"
                                           type="radio"
                                           class="custom-radio-field"
                                           name="is_locked_{{ $attribute->id }}"
                                           value="1"
                                           {{ old('is_locked_' . $attribute->id) == 1 ? 'checked' : '' }}>
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="locked_{{ $attribute->id }}" class="db-field-label">Locked</label>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Save & Cancel Buttons --}}
            <div class="mt-6">
                <button type="submit" id="saveBtn" disabled
                    class="btn-primary">
                    Save Product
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
