@extends('admin.settings.layout')

@section('title', 'Permissions')

@push('scripts')
<script>
    // Expose routes/config for JS (only on this page)
    window.PermRoutes = {
        store: "{{ route('admin.permissions.store') }}",
        update: "{{ route('admin.permissions.update', ':id') }}",  // Placeholder for replace
        destroy: "{{ route('admin.permissions.destroy', ':id') }}",  // For dynamic form action if needed
    };
</script>
@endpush

@section('settings-content')
    @php
        $currentUser = auth()->user();
    @endphp

    {{-- Header --}}
    <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
        <h2 class="text-base leading-6 font-medium capitalize text-gray-500">Permissions List</h2>
        <div class="flex items-center space-x-3">
            @if ($currentUser->canCreate('permissions'))
                <button onclick="openAddModal()"
                    class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add New</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Table --}}
    <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">#</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Permission Name</th>
                    @if ($currentUser->canUpdate('permissions') || $currentUser->canDelete('permissions'))
                        <th class="px-4 py-3 text-center text-sm font-medium text-gray-600">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($permissions as $permission)
                    <tr class="hover:bg-gray-50 transition-colors" data-permission-id="{{ $permission->id }}">
                        <td class="px-4 py-3 text-sm text-gray-700 permission-index">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700 permission-name">{{ $permission->name }}</td>
                        @if ($currentUser->canUpdate('permissions') || $currentUser->canDelete('permissions'))
                            <td class="px-4 py-3 text-center text-sm">
                                <div class="flex justify-center gap-2">
                                    @if ($currentUser->canUpdate('permissions'))
                                        <button
                                            data-permission-id="{{ $permission->id }}"
                                            data-permission-name="{{ $permission->name }}"
                                            onclick="editPermission(this)"
                                            class="action-btn-edit" title="Edit">
                                            <i class="far fa-edit text-sm"></i>
                                        </button>
                                    @endif
                                    @if ($currentUser->canDelete('permissions'))
                                        <form action="{{ route('admin.permissions.destroy', $permission->id) }}" method="POST"
                                            class="inline-block delete-form" data-permission-id="{{ $permission->id }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn-delete" title="Delete"
                                                onclick="return confirmPermissionsDelete(event, '{{ addslashes($permission->name) }}')">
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
                        <td colspan="3" class="px-4 py-6 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-inbox text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500 text-sm">No permissions found.</p>
                                @if ($currentUser->canCreate('permissions'))
                                    <a href="javascript:void(0)" onclick="openAddModal()" class="text-[#10B981] hover:underline text-sm mt-2">Add your first permission</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($permissions->hasPages())
        <div class="mt-4">
            {{ $permissions->links() }}
        </div>
    @endif

    {{-- Add/Edit Modal --}}
    @if ($currentUser->canCreate('permissions') || $currentUser->canUpdate('permissions'))
        <div id="permissionModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 id="modalTitle" class="text-lg font-semibold text-gray-700">Permission</h3>
                        <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    <form id="permissionForm" method="POST" action="{{ route('admin.permissions.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_method" id="formMethod" value="POST">
                        <input type="hidden" id="permissionId" name="permission_id" value="">

                        {{-- Name Field --}}
                        <div>
                            <label for="name" class="block text-sm font-semibold text-gray-700 mb-2 uppercase">
                                Permission Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="name" name="name"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200"
                                placeholder="e.g., create-users" required>
                            <div id="error-name" class="error-message"></div>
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
