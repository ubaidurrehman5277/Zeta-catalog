@extends('admin.settings.layout')

@section('title', 'Manufacturers')

@section('settings-content')

<div id="manufacturers-config"
    data-store-route="{{ route('admin.manufacturers.store') }}"
    data-update-route="{{ route('admin.manufacturers.update', ':id') }}"
    data-destroy-route="{{ route('admin.manufacturers.destroy', ':id') }}"
    data-can-update="{{ auth()->user()->hasPermission('manufacturers', 'can_update') ? 'true' : 'false' }}"
    data-can-delete="{{ auth()->user()->hasPermission('manufacturers', 'can_delete') ? 'true' : 'false' }}"
    style="display:none;">
</div>

@php $currentUser = auth()->user(); @endphp

<div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
    <h2 class="text-base leading-6 font-medium capitalize text-gray-500">Manufacturers List</h2>
    <div class="flex items-center space-x-3">
        @if ($currentUser->canCreate('manufacturers'))
        <button onclick="openAddManufacturerModal()" class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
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
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Manufacturer Name</th>
                <th class="px-4 py-3 text-center text-sm font-medium text-gray-600">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @forelse ($manufacturers as $manufacturer)
            <tr class="hover:bg-gray-50 transition-colors" data-manufacturer-id="{{ $manufacturer->id }}" data-manufacturer-name="{{ $manufacturer->name }}">
                <td class="px-4 py-3 text-sm text-gray-700 manufacturer-index">{{ $loop->iteration }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 manufacturer-name">{{ $manufacturer->name }}</td>
                <td class="px-4 py-3 text-center text-sm">
                    <div class="flex justify-center gap-2">
                        @if ($currentUser->canUpdate('manufacturers'))
                        <button class="action-btn-edit" title="Edit">
                            <i class="far fa-edit text-sm"></i>
                        </button>
                        @endif
                        @if ($currentUser->canDelete('manufacturers'))
                        <form action="{{ route('admin.manufacturers.destroy', $manufacturer->id) }}" method="POST" class="inline-block delete-form" data-manufacturer-id="{{ $manufacturer->id }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="ajax" value="1">
                            <button type="submit" class="action-btn-delete delete-manufacturer-btn" data-manufacturer-name="{{ $manufacturer->name }}" title="Delete">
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
                        <i class="fas fa-industry text-5xl text-gray-300 mb-3"></i>
                        <p class="text-gray-500 text-sm">No manufacturers found.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($manufacturers->hasPages())
<div class="mt-4">{{ $manufacturers->links() }}</div>
@endif

{{-- Add / Edit Modal --}}
<div id="manufacturerModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-lg mx-4">
        <div class="p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 id="manufacturerModalTitle" class="text-lg font-semibold text-gray-700">Manufacturer</h3>
                <button onclick="closeManufacturerModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form id="manufacturerForm" method="POST" action="{{ route('admin.manufacturers.store') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="ajax" value="1">
                <input type="hidden" name="_method" id="manufacturerFormMethod" value="POST">

                <div>
                    <label for="manufacturer_name" class="block text-sm font-medium text-gray-700 mb-2 uppercase">
                        Manufacturer Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="manufacturer_name" name="name" required placeholder="e.g., Samsung" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200">
                    <div id="error-name" class="error-message"></div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <button type="button" onclick="closeManufacturerModal()" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                        <i class="far fa-times-circle"></i>
                        <span>Close</span>
                    </button>
                    <button type="submit" class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                        <i class="fa-solid fa-check"></i>
                        <span>Save Manufacturer</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
