@extends('admin.settings.layout')

@section('title', 'Edit Attribute')

@section('breadcrumb')
    <i class="fa-solid fa-home text-gray-400"></i>
    <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-emerald-600">Dashboard</a>
    <span class="text-gray-300">/</span>
    <a href="{{ route('admin.attributes.index') }}" class="text-gray-600 hover:text-emerald-600">Attributes</a>
    <span class="text-gray-300">/</span>
    <span class="text-gray-600">Edit</span>
@endsection

@section('settings-content')
    @php
        $currentUser = auth()->user();
    @endphp

    @if (!$currentUser->canUpdate('attributes'))
        <div class="p-6">
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-red-500 text-xl"></i>
                <div>
                    <h3 class="text-red-800 font-semibold">Access Denied</h3>
                    <p class="text-red-600 text-sm">You don't have permission to edit attributes.</p>
                </div>
            </div>
            <div class="mt-4">
                <a href="{{ route('admin.attributes.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Attributes</span>
                </a>
            </div>
        </div>
    @else
        <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
        <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

        <div class="p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-6">Edit Attribute</h2>

            <form action="{{ route('admin.attributes.update', $attribute->id) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Attribute Code --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">ATTRIBUTE CODE <span class="text-red-500">*</span></label>
                        <input type="text" name="code" value="{{ old('code', $attribute->code) }}"
                            class="form-input" placeholder="e.g., product_color">
                        @error('code')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Frontend Label --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">FRONTEND LABEL <span class="text-red-500">*</span></label>
                        <input type="text" name="frontend_label" value="{{ old('frontend_label', $attribute->frontend_label) }}"
                            class="form-input" placeholder="e.g., Color">
                        @error('frontend_label')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Backend Type --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">BACKEND TYPE <span class="text-red-500">*</span></label>
                        <select name="backend_type" class="form-input">
                            @foreach (['varchar', 'text', 'int', 'decimal'] as $type)
                                <option value="{{ $type }}" {{ old('backend_type', $attribute->backend_type) == $type ? 'selected' : '' }}>
                                    {{ ucfirst($type) }}
                                </option>
                            @endforeach
                        </select>
                        @error('backend_type')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Sort Order --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 uppercase">SORT ORDER <span class="text-red-500">*</span></label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', $attribute->sort_order) }}" min="0" step="1"
                            class="form-input" placeholder="0">
                        @error('sort_order')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Attribute Options --}}
                <div class="col-span-full">
                    <label class="block text-sm font-medium text-gray-700 mb-4 uppercase">ATTRIBUTE OPTIONS</label>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @php
                            $options = [
                                'is_translatable'      => 'Translatable',
                                'is_used_in_grid'      => 'Add to Column Options',
                                'is_region_specific'   => 'Region Specific',
                                'is_used_in_product_listing'     => 'Used in Product Listing',
                                'is_required'          => 'Required',
                                'is_enabled'           => 'Enabled',
                            ];
                        @endphp

                        @foreach($options as $field => $label)

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ $label }}</label>
                            <div class="flex items-center gap-6">
                                <label class="flex items-center gap-2">
                                    {{-- Yes --}}
                                    <label class="flex items-center space-x-2">
                                        <input type="radio" name="{{ $field }}" value="1"
                                            {{ old($field, $attribute->$field) == 1 ? 'checked' : '' }}
                                            class="w-4 h-4 text-emerald-600 focus:ring-emerald-500">
                                        <span class="text-sm text-gray-700">Yes</span>
                                    </label>

                                    {{-- No --}}
                                    <label class="flex items-center space-x-2">
                                        <input type="radio" name="{{ $field }}" value="0"
                                            {{ old($field, $attribute->$field) == 0 ? 'checked' : '' }}
                                            class="w-4 h-4 text-red-500 focus:ring-red-500">
                                        <span class="text-sm text-gray-700">No</span>
                                    </label>
                                </label>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Buttons --}}
                <div class="flex justify-end pt-4 border-t border-gray-200 gap-2">
                    <a href="{{ route('admin.attributes.index') }}"
                        class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                        <i class="far fa-times-circle"></i>
                        <span>Cancel</span>
                    </a>
                    <button type="submit" class="btn-primary">
                        <i class="far fa-save mr-2"></i>
                        Update
                    </button>
                </div>
            </form>
        </div>

        <script>
            @if (session('success'))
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
    @endif
@endsection
