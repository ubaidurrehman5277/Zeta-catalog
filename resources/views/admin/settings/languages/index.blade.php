@extends('admin.settings.layout')

@section('title', 'Languages')

@push('scripts')
<script>
    // Expose routes/config for JS (only on this page)
    window.LangRoutes = {
        store: "{{ route('admin.languages.store') }}",
        update: "{{ route('admin.languages.update', ':id') }}",  // Placeholder for replace
    };
</script>
@endpush

@section('settings-content')
    @php
        $currentUser = auth()->user();
    @endphp

    {{-- Header --}}
    <div>
        <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
            <h2 class="text-base leading-6 font-medium capitalize text-gray-500">Languages</h2>
            @if ($currentUser->canCreate('languages'))
                <button onclick="openAddModal()"
                    class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add New</span>
                </button>
            @endif
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr class="border-b border-gray-200">
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Default</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        @if ($currentUser->canUpdate('languages') || $currentUser->canDelete('languages'))
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($languages as $language)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $loop->iteration }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $language->code }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $language->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if ($language->is_default)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-check mr-1.5"></i> Yes
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                        No
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-sm leading-5">
                                @if ($language->status)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-check mr-1.5"></i> Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                        <i class="fas fa-times mr-1.5"></i> Inactive
                                    </span>
                                @endif
                            </td>
                            @if ($currentUser->canUpdate('languages') || $currentUser->canDelete('languages'))
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                    <div class="flex justify-center items-center gap-3">
                                        @if ($currentUser->canUpdate('languages'))
                                            <button
                                                data-language-id="{{ $language->id }}"
                                                data-language-code="{{ $language->code }}"
                                                data-language-name="{{ $language->name }}"
                                                data-language-is-default="{{ $language->is_default ? 1 : 0 }}"
                                                data-language-status="{{ $language->status }}"
                                                onclick="editLanguage(this)"
                                                class="action-btn-edit" title="Edit">
                                                <i class="far fa-edit text-sm"></i>
                                            </button>
                                        @endif
                                        @if ($currentUser->canDelete('languages'))
                                            <form action="{{ route('admin.languages.destroy', $language) }}" method="POST" class="inline-block">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action-btn-delete" title="Delete"
                                                    onclick="return confirmDelete(event, '{{ addslashes($language->name) }}')">
                                                    <i class="fas fa-trash text-sm"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <i class="fas fa-inbox text-5xl text-gray-300 mb-3"></i>
                                    <p class="text-gray-500 text-sm">No languages found.</p>
                                    @if ($currentUser->canCreate('languages'))
                                        <a href="javascript:void(0)" onclick="openAddModal()" class="text-[#10B981] hover:underline text-sm mt-2">Add your first language</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if ($languages->hasPages())
        <div class="mt-6 pt-4 border-t border-gray-200">
            {{ $languages->links() }}
        </div>
    @endif

    {{-- Add/Edit Modal --}}
    @if ($currentUser->canCreate('languages') || $currentUser->canUpdate('languages'))
        <div id="languageModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 id="modalTitle" class="text-lg font-semibold text-gray-900">Language</h3>
                        <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>

                    <form id="languageForm" method="POST" action="{{ route('admin.languages.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_method" id="formMethod" value="POST">

                        {{-- Code Field --}}
                        <div>
                            <label for="code" class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                                Code <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="code" name="code"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200"
                                placeholder="e.g., en_US" required>
                            <div id="error-code" class="error-message"></div>
                        </div>

                        {{-- Name Field --}}
                        <div>
                            <label for="name" class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                                Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="name" name="name"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200"
                                placeholder="e.g., English" required>
                            <div id="error-name" class="error-message"></div>
                        </div>

                        {{-- Default Field --}}
                        <div>
                            <label for="is_default" class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                                Set as Default
                            </label>
                            <select id="is_default" name="is_default"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200">
                                <option value="0">No</option>
                                <option value="1">Yes</option>
                            </select>
                            <div id="error-is_default" class="error-message"></div>
                        </div>

                        {{-- Status Field --}}
                        <div class="mb-4">
                            <label class="block text-sm font-semibold text-gray-700 mb-3 uppercase">
                                Status <span class="text-red-500">*</span>
                            </label>
                            <div class="flex items-center space-x-6">
                                <label class="flex items-center space-x-2 cursor-pointer">
                                    <input type="radio" name="status" value="1" id="status-1"
                                        class="w-4 h-4 text-emerald-600" checked>
                                    <span class="inline-flex items-center space-x-2 bg-emerald-100 text-emerald-800 px-3 py-1 rounded-full text-sm">
                                        <span>Active</span>
                                    </span>
                                </label>
                                <label class="flex items-center space-x-2 cursor-pointer">
                                    <input type="radio" name="status" value="0" id="status-0"
                                        class="w-4 h-4 text-gray-300">
                                    <span class="inline-flex items-center space-x-2 bg-gray-100 text-gray-800 px-3 py-1 rounded-full text-sm">
                                        <span>Inactive</span>
                                    </span>
                                </label>
                            </div>
                            <div id="error-status" class="error-message"></div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                            <button type="button" onclick="closeModal()"
                                class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                                <i class="far fa-times-circle"></i>
                                <span>Close</span>
                            </button>
                            <button type="submit" class="btn-primary">
                                <i class="far fa-save mr-2"></i>
                                Save
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
