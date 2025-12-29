@extends('admin.settings.layout')
@section('title', 'Roles & Permissions')

@section('settings-content')
    @php
        $currentUser = auth()->user();
    @endphp

    <div class="">
        <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
            <h2 class="text-lg font-semibold text-gray-700">Roles & Permissions</h2>
            <div class="flex items-center space-x-3">
                @if ($currentUser->canCreate('roles'))
                    <button onclick="openAddModal()"
                        class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add New</span>
                    </button>
                @endif
            </div>
        </div>

        <table class="w-full border border-gray-200 text-sm">
            <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="text-left px-4 py-3 font-medium">Role Name</th>
                    @if ($currentUser->canUpdate('roles') || $currentUser->canDelete('roles'))
                        <th class="text-right px-4 py-3 font-medium">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach ($roles as $role)
                    @php
                        $isSuperAdmin = strtolower($role->name) === 'super-admin';
                    @endphp
                    <tr>
                        <td class="px-4 py-3 text-gray-800 font-medium">
                            {{ $role->name }}
                        </td>
                        @if ($currentUser->canUpdate('roles') || $currentUser->canDelete('roles'))
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end space-x-2">

                                    {{-- Permissions --}}
                                    @if ($currentUser->canUpdate('roles'))
                                        <a href="{{ route('admin.roles.permissions', $role->id) }}"
                                            class="px-4 py-2 text-xs font-medium border border-primary text-primary rounded-md hover:bg-primary hover:text-white transition-all flex items-center gap-1"
                                            title="Permissions">
                                            <i class="fa-solid fa-key mr-1"></i>
                                            <span>Permissions</span>
                                        </a>
                                    @endif

                                    {{-- Edit --}}
                                    @if ($currentUser->canUpdate('roles'))
                                        <button onclick="editRole(this)"
                                            data-role-id="{{ $role->id }}"
                                            data-role-name="{{ $role->name }}"
                                            class="px-4 py-2 text-xs font-medium border border-primary text-primary rounded-md hover:bg-primary hover:text-white transition-all flex items-center gap-1"
                                            title="Edit">
                                            <i class="fa-solid fa-pen-to-square mr-1"></i>
                                            <span>Edit</span>
                                        </button>
                                    @endif

                                    {{-- Delete (Hidden for Super Admin) --}}
                                    @if ($currentUser->canDelete('roles') && !$isSuperAdmin)
                                        <form action="{{ route('admin.roles.destroy', $role->id) }}" method="POST"
                                            class="delete-form inline w-auto"
                                            data-confirm="Are you sure you want to delete the role &quot;{{ $role->name }}&quot;? This action cannot be undone.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-4 py-2 text-xs font-medium border border-red-500 text-red-500 rounded-md hover:bg-red-500 hover:text-white transition-all flex items-center gap-1"
                                                title="Delete">
                                                <i class="fas fa-trash text-xs"></i>
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Add/Edit Modal --}}
    <div id="roleModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 id="modalTitle" class="text-lg font-semibold text-gray-900">Role</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <form id="roleForm" method="POST" action="{{ route('admin.roles.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="formMethod" value="POST">

                    <div>
                        <label for="roleName" class="block text-sm font-medium text-gray-700 mb-2 ">
                            NAME <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="roleName" class="form-input" placeholder="Enter role name"
                            required>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4">
                        <button type="button" onclick="closeModal()"
                            class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                            <i class="far fa-times-circle"></i>
                            <span>Close</span>
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-all flex items-center gap-2">
                            <i class="far fa-save"></i>
                            <span>Save</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            window.RolesRoutes = {
                store: "{{ route('admin.roles.store') }}",
                update: "{{ route('admin.roles.update', ':id') }}"
            };
        </script>
    @endpush
@endsection
