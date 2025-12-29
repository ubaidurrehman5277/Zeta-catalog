@extends('admin.settings.layout')
@section('title', 'Edit Region')
@section('breadcrumb')
    <i class="fa-solid fa-home text-gray-400"></i>
    <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-emerald-600">Dashboard</a>
    <span class="text-gray-300">/</span>
    <a href="{{ route('admin.regions.index') }}" class="text-gray-600 hover:text-emerald-600">Regions</a>
    <span class="text-gray-300">/</span>
    <span class="text-gray-600">Edit</span>
@endsection
@section('settings-content')
    @php
        $currentUser = auth()->user();
    @endphp

    @if (!$currentUser->canUpdate('regions'))
        <div class="p-6">
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 flex items-start">
                <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3"></i>
                <div>
                    <h3 class="text-red-800 font-semibold">Access Denied</h3>
                    <p class="text-red-700 text-sm mt-1">You do not have permission to edit regions.</p>
                    <a href="{{ route('admin.regions.index') }}" class="text-red-600 hover:text-red-800 text-sm mt-2 inline-flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Regions
                    </a>
                </div>
            </div>
        </div>
    @else
        <div class="p-6">
            <h2 class="text-lg font-semibold text-gray-800">Edit Region</h2>
            <form id="region-form" action="{{ route('admin.regions.update', $region) }}" method="POST" class="ajax-form space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-2">
                    {{-- Code Field --}}
                    <div class="mb-2">
                        <label for="code" class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                            Code <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="code" name="code"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200 @error('code') border-red-500 @enderror"
                            placeholder="e.g., US" value="{{ old('code', $region->code) }}" required>
                        <div id="error-code" class="error-message"></div>
                        @error('code')
                            <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                    class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                        @enderror
                        @if(!$errors->has('code'))
                            <p class="text-xs text-gray-500 mt-1 invisible">Placeholder for error</p>
                        @endif
                    </div>
                    {{-- Name Field --}}
                    <div class="mb-2">
                        <label for="name" class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                            Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="name" name="name"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200 @error('name') border-red-500 @enderror"
                            placeholder="e.g., United States" value="{{ old('name', $region->name) }}" required>
                        <div id="error-name" class="error-message"></div>
                        @error('name')
                            <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                    class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                        @enderror
                        @if(!$errors->has('name'))
                            <p class="text-xs text-gray-500 mt-1 invisible">Placeholder for error</p>
                        @endif
                    </div>
                    {{-- Email To Field --}}
                    <div class="col-span-2 mb-2">
                        <label for="email_to" class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                            Primary Email <span class="text-gray-500">(Optional)</span>
                        </label>
                        <input type="email" id="email_to" name="email_to"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200 @error('email_to') border-red-500 @enderror"
                            placeholder="e.g., primary@example.com" value="{{ old('email_to', $region->email_to) }}">
                        <div id="error-email_to" class="error-message"></div>
                        @error('email_to')
                            <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                    class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">This email will receive primary notifications for imports in
                            this region.</p>
                    </div>
                    {{-- CC Field --}}
                    <div class="col-span-2 mb-2">
                        <label for="cc" class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                            CC Emails <span class="text-gray-500">(Optional)</span>
                        </label>
                        <textarea id="cc" name="cc" rows="3"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200 @error('cc') border-red-500 @enderror"
                            placeholder="e.g., cc1@example.com, cc2@example.com">{{ old('cc', $region->cc) }}</textarea>
                        <div id="error-cc" class="error-message"></div>
                        @error('cc')
                            <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                    class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Comma-separated email addresses for CC recipients on import
                            notifications.</p>
                    </div>
                    {{-- Measurement System Field --}}
                    <div class="">
                        <label for="measurement_system" class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                            Measurement System <span class="text-red-500">*</span>
                        </label>
                        <select id="measurement_system" name="measurement_system"
                            class="form-input @error('measurement_system') border-red-500 @enderror"
                            required>
                            <option value="kg_cm" {{ old('measurement_system', $region->measurement_system) == 'kg_cm' ? 'selected' : '' }}>KG
                                / CM</option>
                            <option value="lbs_inches"
                                {{ old('measurement_system', $region->measurement_system) == 'lbs_inches' ? 'selected' : '' }}>
                                LBS / Inches
                            </option>
                        </select>
                        <div id="error-measurement_system" class="error-message"></div>
                        @error('measurement_system')
                            <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                    class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">Select the default unit system for weights and dimensions in
                            this region.</p>
                    </div>
                    {{-- Status Field --}}
                    <div class="col-span-2 mb-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-3 uppercase">
                            Status <span class="text-red-500">*</span>
                        </label>
                        <div class="flex items-center space-x-6">
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="status" value="1"
                                    {{ old('status', $region->status) == 1 ? 'checked' : '' }} class="w-4 h-4 text-emerald-600">
                                <span
                                    class="inline-flex items-center space-x-2 bg-emerald-100 text-emerald-800 px-3 py-1 rounded-full text-sm">
                                    <span>Active</span>
                                </span>
                            </label>
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="radio" name="status" value="0" {{ old('status', $region->status) == 0 ? 'checked' : '' }}
                                    class="w-4 h-4 text-gray-300">
                                <span
                                    class="inline-flex items-center space-x-2 bg-gray-100 text-gray-800 px-3 py-1 rounded-full text-sm">
                                    <span>Inactive</span>
                                </span>
                            </label>
                        </div>
                        <div id="error-status" class="error-message"></div>
                        @error('status')
                            <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                    class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                {{-- Action Buttons --}}
                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <a href="{{ route('admin.regions.index') }}"
                        class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                        <i class="far fa-times-circle"></i>
                        <span>Close</span>
                    </a>

                    <button type="submit" class="btn-primary">
                        <i class="far fa-save mr-2"></i>
                        Update
                    </button>
                </div>
            </form>
        </div>

        {{-- Initialize form handler --}}
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                window.initRegionForm('region-form', "{{ route('admin.regions.index') }}", true);
            });
        </script>
    @endif
@endsection
