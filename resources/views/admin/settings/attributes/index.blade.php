@extends('admin.settings.layout')

@section('title', 'Attributes')

@section('settings-content')
    @php
        $currentUser = auth()->user();
    @endphp

<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">

@php
    $options = [
        'is_translatable'    => 'Translatable',
        'is_used_in_grid'      => 'Add to Column Options',
        'is_region_specific' => 'Region Specific',
        'is_used_in_product_listing'   => 'Used in Product Listing',
        'is_required'        => 'Required',
        'is_enabled'         => 'Enabled',
    ];
@endphp

<!-- Attributes Header -->
<div class="">
    <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
        <h3 class="text-base leading-6 font-medium capitalize text-gray-500">Attributes List</h3>
        <div class="flex items-center space-x-3 flex-wrap">
            @if ($currentUser->canCreate('attributes'))
                <!-- Add New Button -->
                <a href="{{ route('admin.attributes.create') }}"
                    class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add New</span>
                </a>
            @endif

            <!-- Columns Button -->
            <div class="relative">
                <button id="attributesColumnsBtn"
                    class="h-8 px-3 text-xs tracking-wide font-medium capitalize rounded-md shadow flex items-center justify-center gap-1 border border-[#01be5f] text-[#01be5f] bg-white hover:bg-gray-50">
                    <i class="fas fa-cog text-[#01be5f]"></i>
                    <span>Columns</span>
                    <i class="fas fa-chevron-down text-xs" id="attributesColumnsChevron"></i>
                </button>

                <!-- Columns Dropdown -->
                <div id="attributesColumnsDropdown"
                    class="hidden absolute right-0 mt-2 w-96 bg-white border border-gray-200 rounded-lg shadow-2xl z-50 max-h-[500px] overflow-hidden">
                    <!-- Header -->
                    <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between bg-gray-50">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-columns text-[#01be5f]"></i>
                            <h3 class="text-sm font-semibold text-gray-700">Columns</h3>
                        </div>
                        <button id="attributesColumnsDropdownClose" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <!-- Visible count -->
                    <div class="px-4 py-2 bg-blue-50 border-b border-blue-100">
                        <span class="text-xs text-blue-700" id="attributesVisibleCount">0 out of 0 visible</span>
                    </div>

                    <!-- Columns List - Grid Layout 2 columns -->
                    <div class="px-4 py-3 overflow-y-auto max-h-80" id="attributesColumnsListContainer">
                        <div class="grid grid-cols-2 gap-3">
                            @php
                                $columnIndex = 3; // Start after #, Frontend Label, Backend Type
                            @endphp
                            @foreach ($options as $field => $label)
                                <div class="flex items-start">
                                    <input
                                        type="checkbox"
                                        class="attributes-col-toggle mt-0.5 h-4 w-4 text-[#01be5f] border-gray-300 rounded focus:ring-[#01be5f]"
                                        id="attr_col_{{ $field }}"
                                        data-column="{{ $columnIndex }}"
                                        data-field="{{ $field }}"
                                        {{ in_array($field, ['is_translatable', 'is_used_in_grid', 'is_enabled']) ? 'checked' : '' }}
                                    >
                                    <label for="attr_col_{{ $field }}" class="ml-2 text-sm text-gray-700 cursor-pointer select-none">{{ $label }}</label>
                                </div>
                                @php $columnIndex++; @endphp
                            @endforeach
                        </div>
                    </div>

                    <!-- Footer Actions -->
                    <div class="px-4 py-3 border-t border-gray-200 flex justify-between items-center bg-gray-50">
                        <button id="attributesResetColumns" class="text-xs text-gray-600 hover:text-gray-800 font-medium">
                            <i class="fas fa-undo text-[#01be5f] mr-1"></i>
                            Reset
                        </button>
                        <button id="attributesCloseColumnsBtn"
                            class="text-xs bg-[#01be5f] text-white px-4 py-2 rounded hover:bg-[#00a84c]">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attributes Table -->
    <div class="overflow-x-auto">
        <table class="w-full" id="attributesTable">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">#</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Frontend Label</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Backend Type</th>
                    @foreach ($options as $field => $label)
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider attribute-column" data-field="{{ $field }}" style="{{ in_array($field, ['is_translatable', 'is_used_in_grid', 'is_enabled']) ? '' : 'display: none;' }}">
                            {{ $label }}
                        </th>
                    @endforeach
                    @if ($currentUser->canUpdate('attributes') || $currentUser->canDelete('attributes'))
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($attributes as $attribute)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-3 text-sm leading-5 text-gray-900">{{ $loop->iteration }}</td>
                        <td class="px-6 py-3 text-sm leading-5 text-gray-900">{{ $attribute->frontend_label }}</td>
                        <td class="px-6 py-3 text-sm leading-5 text-gray-900">{{ ucfirst($attribute->backend_type) }}</td>

                        @foreach ($options as $field => $label)
                            <td class="px-6 py-3 text-center text-sm attribute-column" data-field="{{ $field }}" style="{{ in_array($field, ['is_translatable', 'is_used_in_grid', 'is_enabled']) ? '' : 'display: none;' }}">
                                @if ($attribute->$field)
                                    <span class="px-2 py-1 bg-emerald-100 text-emerald-700 rounded-lg text-xs">Yes</span>
                                @else
                                    <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded-lg text-xs">No</span>
                                @endif
                            </td>
                        @endforeach

                        @if ($currentUser->canUpdate('attributes') || $currentUser->canDelete('attributes'))
                            <td class="px-6 py-4 text-center text-sm">
                                <div class="flex justify-center gap-2">
                                    @if ($currentUser->canUpdate('attributes'))
                                        <a href="{{ route('admin.attributes.edit', $attribute->id) }}" class="action-btn-edit" title="Edit">
                                            <i class="far fa-edit text-sm"></i>
                                        </a>
                                    @endif
                                    @if ($currentUser->canDelete('attributes'))
                                        @php
                                            $isSuperAdmin = $attribute->role && strtolower($attribute->role->name) === 'super-admin';
                                        @endphp
                                        @if (!$isSuperAdmin)
                                            <form action="{{ route('admin.attributes.destroy', $attribute->id) }}" method="POST"
                                                  class="delete-form w-auto"
                                                  data-confirm="Are you sure you want to delete this attribute?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action-btn-delete" title="Delete">
                                                    <i class="fas fa-trash text-sm"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 3 + count($options) + 1 }}" class="px-6 py-8 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-inbox text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500 text-sm">No attributes found.</p>
                                @if ($currentUser->canCreate('attributes'))
                                    <a href="{{ route('admin.attributes.create') }}" class="text-[#10B981] hover:underline text-sm mt-2">Add your first attribute</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    @if ($attributes->hasPages())
        <div class="px-6 py-4 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-500">
                    Showing {{ $attributes->firstItem() ?? 0 }} to {{ $attributes->lastItem() ?? 0 }} of {{ $attributes->total() }} entries
                </div>
                <div class="flex items-center space-x-2">
                    <div>
                        <nav class="inline-flex -space-x-px rounded-md shadow-sm isolate ltr:flex-row rtl:flex-row-reverse" aria-label="Pagination">
                            <!-- Previous Button -->
                            <button onclick="window.location='{{ $attributes->previousPageUrl() }}'"
                                class="relative inline-flex items-center px-2 py-2 text-sm font-medium border rounded-l-md focus:z-20 disabled:opacity-50 bg-white text-gray-500 border-gray-300 hover:bg-gray-50"
                                {{ $attributes->onFirstPage() ? 'disabled' : '' }}>
                                <span class="sr-only">Previous</span>
                                <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                     fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"></path>
                                </svg>
                            </button>

                            @php
                                $currentPage = $attributes->currentPage();
                                $lastPage = $attributes->lastPage();
                                $start = max(1, $currentPage - 2);
                                $end = min($lastPage, $currentPage + 2);
                            @endphp

                            <!-- First Page -->
                            @if ($start > 1)
                                <button onclick="window.location='{{ $attributes->url(1) }}'"
                                        class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-white text-gray-500 border-gray-300 hover:bg-gray-50">1</button>
                                @if ($start > 2)
                                    <button class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-white text-gray-500 border-gray-300" disabled>...</button>
                                @endif
                            @endif

                            <!-- Page Numbers -->
                            @for ($page = $start; $page <= $end; $page++)
                                @if ($page == $currentPage)
                                    <button class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-blue-50 border-blue-500 text-primary z-30" aria-current="page" disabled>{{ $page }}</button>
                                @else
                                    <button onclick="window.location='{{ $attributes->url($page) }}'"
                                            class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-white text-gray-500 border-gray-300 hover:bg-gray-50">{{ $page }}</button>
                                @endif
                            @endfor

                            <!-- Last Page -->
                            @if ($end < $lastPage)
                                @if ($end < $lastPage - 1)
                                    <button class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-white text-gray-500 border-gray-300" disabled>...</button>
                                @endif
                                <button onclick="window.location='{{ $attributes->url($lastPage) }}'"
                                        class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-white text-gray-500 border-gray-300 hover:bg-gray-50">{{ $lastPage }}</button>
                            @endif

                            <!-- Next Button -->
                            <button onclick="window.location='{{ $attributes->nextPageUrl() }}'"
                                class="relative inline-flex items-center px-2 py-2 text-sm font-medium border rounded-r-md focus:z-20 disabled:opacity-50 bg-white text-gray-500 border-gray-300 hover:bg-gray-50"
                                {{ !$attributes->hasMorePages() ? 'disabled' : '' }}>
                                <span class="sr-only">Next</span>
                                <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                     fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"></path>
                                </svg>
                            </button>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
