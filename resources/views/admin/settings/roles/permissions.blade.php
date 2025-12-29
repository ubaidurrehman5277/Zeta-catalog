@extends('admin.settings.layout')

@section('title', 'Role Permissions')

@section('settings-content')
@php
    $currentUser = auth()->user();
    $isSuperAdmin = strtolower($role->name) === 'super-admin';
    $canUpdate = $currentUser->canUpdate('roles');
@endphp

<div class="bg-white rounded-lg shadow-sm border border-gray-200">
    <div class="p-6 border-b border-gray-200 flex justify-between items-center">
        <h2 class="text-lg font-medium text-gray-900">
            Role & Permissions <span class="text-emerald-600">({{ $role->name }})</span>
        </h2>
        @if($canUpdate && !$isSuperAdmin)
            <label class="cursor-pointer flex items-center">
                <span class="text-xs">Select All</span>
                <input type="checkbox" id="selectAll" class="ml-1 w-5 h-5 text-emerald-600">
            </label>
        @endif
    </div>

    <form id="rolePermissionsForm" action="{{ route('admin.roles.permissions.update', $role) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    @if($canUpdate && !$isSuperAdmin)
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-16">#</th>
                    @endif
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">PAGE</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-32">CREATE</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-32">UPDATE</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-32">DELETE</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider w-32">VIEW</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                @foreach($permissions as $permission)
                    @php
                        $rowPermissions = $rolePermissions[$permission->id] ?? ['can_create' => false, 'can_view' => false, 'can_update' => false, 'can_delete' => false];
                        $isViewOnly = str_contains(strtolower($permission->name), 'dashboard');
                        $allChecked = $isViewOnly
                            ? $rowPermissions['can_view']
                            : ($rowPermissions['can_create'] && $rowPermissions['can_view'] && $rowPermissions['can_update'] && $rowPermissions['can_delete']);
                    @endphp
                    <tr>
                        @if($canUpdate && !$isSuperAdmin)
                            <td class="px-6 py-4 text-left">
                                <div class="flex items-center">
                                    <input type="checkbox" class="checkAllRow w-5 h-5 text-emerald-600 mr-2" data-row="{{ $permission->id }}" title="Check All" @checked($allChecked)>
                                </div>
                            </td>
                        @endif
                        <td class="px-6 py-4 text-sm text-gray-900">{{ $permission->name }}</td>

                        <td class="px-6 py-4 text-center">
                            @if(!$isViewOnly)
                                @if($canUpdate && !$isSuperAdmin)
                                    <input type="checkbox" name="permissions[{{ $permission->id }}][can_create]"
                                           @checked($rowPermissions['can_create'])
                                           class="action-checkbox w-5 h-5 text-emerald-600"
                                           data-permission-id="{{ $permission->id }}">
                                @else
                                    @if($rowPermissions['can_create'])
                                        <i class="fas fa-check text-emerald-600"></i>
                                    @else
                                        <i class="fas fa-times text-gray-300"></i>
                                    @endif
                                @endif
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if(!$isViewOnly)
                                @if($canUpdate && !$isSuperAdmin)
                                    <input type="checkbox" name="permissions[{{ $permission->id }}][can_update]"
                                           @checked($rowPermissions['can_update'])
                                           class="action-checkbox w-5 h-5 text-emerald-600"
                                           data-permission-id="{{ $permission->id }}">
                                @else
                                    @if($rowPermissions['can_update'])
                                        <i class="fas fa-check text-emerald-600"></i>
                                    @else
                                        <i class="fas fa-times text-gray-300"></i>
                                    @endif
                                @endif
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if(!$isViewOnly)
                                @if($canUpdate && !$isSuperAdmin)
                                    <input type="checkbox" name="permissions[{{ $permission->id }}][can_delete]"
                                           @checked($rowPermissions['can_delete'])
                                           class="action-checkbox w-5 h-5 text-emerald-600"
                                           data-permission-id="{{ $permission->id }}">
                                @else
                                    @if($rowPermissions['can_delete'])
                                        <i class="fas fa-check text-emerald-600"></i>
                                    @else
                                        <i class="fas fa-times text-gray-300"></i>
                                    @endif
                                @endif
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($canUpdate && !$isSuperAdmin)
                                <input type="checkbox" name="permissions[{{ $permission->id }}][can_view]"
                                       @checked($rowPermissions['can_view'])
                                       class="action-checkbox w-5 h-5 text-emerald-600"
                                       data-permission-id="{{ $permission->id }}">
                            @else
                                @if($rowPermissions['can_view'])
                                    <i class="fas fa-check text-emerald-600"></i>
                                @else
                                    <i class="fas fa-times text-gray-300"></i>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @if($canUpdate && !$isSuperAdmin)
            <div class="p-6 border-t border-gray-200 flex justify-end">
                <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded-lg hover:bg-emerald-700 flex items-center">
                    <i class="far fa-save mr-2"></i>
                    Save Changes
                </button>
            </div>
        @endif
    </form>
</div>
@endsection
