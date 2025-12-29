@extends('admin.settings.layout')

@section('title', 'Conditions')

@section('settings-content')

<div id="conditions-config"
    data-store-route="{{ route('admin.conditions.store') }}"
    data-update-route="{{ route('admin.conditions.update', ':id') }}"
    data-destroy-route="{{ route('admin.conditions.destroy', ':id') }}"
    data-can-update="{{ auth()->user()->hasPermission('conditions', 'can_update') ? 'true' : 'false' }}"
    data-can-delete="{{ auth()->user()->hasPermission('conditions', 'can_delete') ? 'true' : 'false' }}"
    style="display:none;">
</div>

@php $currentUser = auth()->user(); @endphp

<div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
    <h2 class="text-base leading-6 font-medium capitalize text-gray-500">Conditions List</h2>
    <div class="flex items-center space-x-3">
        @if ($currentUser->canCreate('conditions'))
        <button onclick="openAddConditionModal()" class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
            <i class="fas fa-plus-circle"></i>
            <span>Add New</span>
        </button>
        @endif
    </div>
</div>

<div class="overflow-x-auto">
    <table class="min-w-full border border-gray-200 divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">#</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Condition Name</th>
                <th class="px-4 py-3 text-center text-sm font-medium text-gray-600">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @forelse ($conditions as $condition)
            <tr class="hover:bg-gray-50 transition-colors" data-condition-id="{{ $condition->id }}" data-condition-name="{{ $condition->name }}">
                <td class="px-4 py-3 text-sm text-gray-700 condition-index">{{ $loop->iteration }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 condition-name">{{ $condition->name }}</td>
                <td class="px-4 py-3 text-center text-sm">
                    <div class="flex justify-center gap-2">
                        @if ($currentUser->canUpdate('conditions'))
                        <button class="action-btn-edit" title="Edit">
                            <i class="far fa-edit text-sm"></i>
                        </button>
                        @endif
                        @if ($currentUser->canDelete('conditions'))
                        <form action="{{ route('admin.conditions.destroy', $condition->id) }}" method="POST" class="inline-block delete-form" data-condition-id="{{ $condition->id }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="ajax" value="1">
                            <button type="submit" class="action-btn-delete delete-condition-btn" data-condition-name="{{ $condition->name }}" title="Delete">
                                <i class="fas fa-trash text-sm"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="px-4 py-6 text-center text-gray-500">
                    <div class="flex flex-col items-center justify-center">
                        <i class="fas fa-check-circle text-5xl text-gray-300 mb-3"></i>
                        <p class="text-gray-500 text-sm">No conditions found.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($conditions->hasPages())
<div class="mt-4">{{ $conditions->links() }}</div>
@endif

{{-- Add / Edit Modal --}}
<div id="conditionModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-lg mx-4">
        <div class="p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 id="conditionModalTitle" class="text-lg font-semibold text-gray-700">Condition</h3>
                <button onclick="closeConditionModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form id="conditionForm" method="POST" action="{{ route('admin.conditions.store') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="ajax" value="1">
                <input type="hidden" name="_method" id="conditionFormMethod" value="POST">

                <div>
                    <label for="condition_name" class="block text-sm font-medium text-gray-700 mb-2 uppercase">
                        Condition Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="condition_name" name="name" required placeholder="e.g., New" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200">
                    <div id="error-name" class="error-message"></div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <button type="button" onclick="closeConditionModal()" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                        <i class="far fa-times-circle"></i>
                        <span>Close</span>
                    </button>
                    <button type="submit" class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                        <i class="fa-solid fa-check"></i>
                        <span>Save Condition</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
