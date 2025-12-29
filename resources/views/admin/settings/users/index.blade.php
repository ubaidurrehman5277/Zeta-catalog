{{-- resources/views/admin/settings/users/index.blade.php --}}

@extends('admin.settings.layout')

@section('title', 'Users')

@section('settings-content')
    {{-- Config (hidden, for JS access) --}}
    <div id="users-config" data-store-route="{{ route('admin.users.store') }}"
        data-update-route="{{ route('admin.users.update', ':id') }}"
        data-destroy-route="{{ route('admin.users.destroy', ':id') }}"
        data-can-update="{{ auth()->user()->hasPermission('users', 'can_update') ? 'true' : 'false' }}"
        data-can-delete="{{ auth()->user()->hasPermission('users', 'can_delete') ? 'true' : 'false' }}"
        style="display: none;">
    </div>

    @php
        $currentUser = auth()->user();
    @endphp

    {{-- Header --}}
    <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
        <h2 class="text-base leading-6 font-medium capitalize text-gray-500">Users List</h2>
        <div class="flex items-center space-x-3">
            @if ($currentUser->canCreate('users'))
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
                    <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Name</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Email</th>
                    <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Role</th>
                    <th class="px-4 py-3 text-center text-sm font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($users as $usr)
                    <tr class="hover:bg-gray-50 transition-colors" data-user-id="{{ $usr->id }}">
                        <td class="px-4 py-3 text-sm text-gray-700 user-index">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700 user-name">{{ $usr->name }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700 user-email">{{ $usr->email }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700 user-role">{{ $usr->role?->name ?? 'No Role' }}</td>
                        <td class="px-4 py-3 text-center text-sm">
                            <div class="flex justify-center gap-2">
                                @if ($currentUser->canUpdate('users'))
                                    <button onclick="editUser({{ json_encode($usr) }})" class="action-btn-edit"
                                        title="Edit">
                                        <i class="far fa-edit text-sm"></i>
                                    </button>
                                @endif
                                @if ($currentUser->canDelete('users'))
                                    @php
                                        $isSuperAdmin = $usr->role && strtolower($usr->role->name) === 'super-admin';
                                    @endphp
                                    @if (!$isSuperAdmin)
                                        <form action="{{ route('admin.users.destroy', $usr->id) }}" method="POST"
                                            class="inline-block delete-form" data-user-id="{{ $usr->id }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="ajax" value="1">
                                            <button type="submit" class="action-btn-delete delete-user-btn" title="Delete"
                                                data-user-name="{{ $usr->name }}">
                                                <i class="fas fa-trash text-sm"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-users text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500 text-sm">No users found.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($users->hasPages())
        <div class="mt-4">
            {{ $users->links() }}
        </div>
    @endif

    {{-- Add/Edit Modal --}}
    <div id="userModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-2xl mx-4">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 id="modalTitle" class="text-lg font-semibold text-gray-700">User</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <form id="userForm" method="POST" action="{{ route('admin.users.store') }}" class="space-y-6">
                    @csrf
                    <input type="hidden" name="ajax" value="1">
                    <input type="hidden" name="_method" id="formMethod" value="POST">

                    <div class="grid grid-cols-2 gap-6">
                        {{-- Name Field --}}
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2 uppercase">
                                Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="name" name="name"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200 @error('name') border-red-500 @enderror"
                                placeholder="e.g., John Doe" required>
                            <div id="error-name" class="error-message"></div>
                            @error('name')
                                <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                        class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Email Field --}}
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2 uppercase">
                                Email <span class="text-red-500">*</span>
                            </label>
                            <input type="email" id="email" name="email"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200 @error('email') border-red-500 @enderror"
                                placeholder="e.g., john@example.com" required>
                            <div id="error-email" class="error-message"></div>
                            @error('email')
                                <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                        class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Role Field --}}
                    <div>
                        <label for="role_id" class="block text-sm font-medium text-gray-700 mb-2 uppercase">
                            Role <span class="text-red-500">*</span>
                        </label>
                        <select id="role_id" name="role_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200 @error('role_id') border-red-500 @enderror"
                            required>
                            <option value="">Select a role</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <div id="error-role_id" class="error-message"></div>
                        @error('role_id')
                            <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                    class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-6">
                        {{-- Password Field --}}
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2 uppercase">
                                Password <span class="text-red-500">*</span>
                            </label>
                            <input type="password" id="password" name="password"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200 @error('password') border-red-500 @enderror"
                                placeholder="Enter password" required>
                            <div id="error-password" class="error-message"></div>
                            @error('password')
                                <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                        class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Password Confirmation Field --}}
                        <div>
                            <label for="password_confirmation"
                                class="block text-sm font-medium text-gray-700 mb-2 uppercase">
                                Confirm Password <span class="text-red-500">*</span>
                            </label>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200 @error('password_confirmation') border-red-500 @enderror"
                                placeholder="Confirm password" required>
                            <div id="error-password_confirmation" class="error-message"></div>
                            @error('password_confirmation')
                                <p class="text-red-600 text-sm mt-2 flex items-center"><i
                                        class="fa-solid fa-circle-exclamation mr-2"></i>{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                        <button type="button" onclick="closeModal()"
                            class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                            <i class="far fa-times-circle"></i>
                            <span>Close</span>
                        </button>
                        <button type="submit"
                            class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                            <i class="fa-solid fa-check"></i>
                            <span>Save User</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
