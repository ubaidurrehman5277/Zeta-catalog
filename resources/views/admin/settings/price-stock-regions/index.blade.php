@extends('admin.settings.layout')

@section('title', 'Price Stock Regions')

@section('settings-content')

<div id="psr-config"
    data-store-route="{{ route('admin.price-stock-regions.store') }}"
    data-update-route="{{ route('admin.price-stock-regions.update', ':id') }}"
    data-destroy-route="{{ route('admin.price-stock-regions.destroy', ':id') }}"
    data-can-update="{{ auth()->user()->hasPermission('price-stock-regions', 'can_update') ? 'true' : 'false' }}"
    data-can-delete="{{ auth()->user()->hasPermission('price-stock-regions', 'can_delete') ? 'true' : 'false' }}"
    style="display:none;">
</div>

@php $currentUser = auth()->user(); @endphp

<div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
    <h2 class="text-base leading-6 font-medium capitalize text-gray-500">Price Stock Regions List</h2>
    <div class="flex items-center space-x-3">
        @if ($currentUser->canCreate('price-stock-regions'))
        <button onclick="openAddPsrModal()" class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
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
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Code</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Name</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Email To</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">FTP Source</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Status</th>
                <th class="px-4 py-3 text-center text-sm font-medium text-gray-600">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @forelse ($psr as $region)
            <tr class="hover:bg-gray-50 transition-colors"
                data-psr-id="{{ $region->id }}"
                data-psr-code="{{ $region->code }}"
                data-psr-name="{{ $region->name }}"
                data-psr-email-to="{{ $region->email_to }}"
                data-psr-cc="{{ $region->cc }}"
                data-psr-ftp-source-id="{{ $region->ftp_source_id }}"
            >
                <td class="px-4 py-3 text-sm text-gray-700 psr-index">{{ $loop->iteration }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 psr-code">{{ $region->code }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 psr-name">{{ $region->name }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 psr-email-to">{{ $region->email_to }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 psr-ftp-source">{{ $region->ftpSource->name ?? '' }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 psr-status">{{ $region->status ? 'Active' : 'Inactive' }}</td>
                <td class="px-4 py-3 text-center text-sm">
                    <div class="flex justify-center gap-2">
                        @if ($currentUser->canUpdate('price-stock-regions'))
                        <button class="action-btn-edit" title="Edit">
                            <i class="far fa-edit text-sm"></i>
                        </button>
                        @endif
                        @if ($currentUser->canDelete('price-stock-regions'))
                        <form action="{{ route('admin.price-stock-regions.destroy', $region->id) }}" method="POST" class="inline-block delete-form" data-psr-id="{{ $region->id }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="ajax" value="1">
                            <button type="submit" class="action-btn-delete delete-psr-btn" title="Delete">
                                <i class="fas fa-trash text-sm"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-4 py-6 text-center text-gray-500">
                    <div class="flex flex-col items-center justify-center">
                        <i class="fas fa-map-marker-alt text-5xl text-gray-300 mb-3"></i>
                        <p class="text-gray-500 text-sm">No regions found.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($psr->hasPages())
<div class="mt-4">{{ $psr->links() }}</div>
@endif

{{-- Add / Edit Modal --}}
<div id="psrModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-lg mx-4">
        <div class="p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 id="psrModalTitle" class="text-lg font-semibold text-gray-700">Price Stock Region</h3>
                <button onclick="closePsrModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form id="psrForm" method="POST" action="{{ route('admin.price-stock-regions.store') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="ajax" value="1">
                <input type="hidden" name="_method" id="psrFormMethod" value="POST">

                {{-- Code & Name in same row --}}
                <div class="flex gap-4">
                    <div class="flex-1">
                        <label for="psr_code" class="block text-sm font-medium text-gray-700 mb-2 uppercase">Code <span class="text-red-500">*</span></label>
                        <input type="text" id="psr_code" name="code" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200">
                        <div id="error-code" class="error-message"></div>
                    </div>
                    <div class="flex-1">
                        <label for="psr_name" class="block text-sm font-medium text-gray-700 mb-2 uppercase">Name <span class="text-red-500">*</span></label>
                        <input type="text" id="psr_name" name="name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200">
                        <div id="error-name" class="error-message"></div>
                    </div>
                </div>

                {{-- Status --}}
                <div>
                    <label for="psr_status" class="block text-sm font-medium text-gray-700 mb-2 uppercase">Status</label>
                    <select id="psr_status" name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                {{-- Email To --}}
                <div>
                    <label for="psr_email_to" class="block text-sm font-medium text-gray-700 mb-2 uppercase">Email To</label>
                    <input type="email" id="psr_email_to" name="email_to" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200">
                </div>

                {{-- CC --}}
                <div>
                    <label for="psr_cc" class="block text-sm font-medium text-gray-700 mb-2 uppercase">CC</label>
                    <textarea id="psr_cc" name="cc" rows="2" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200"></textarea>
                </div>

                {{-- FTP Source --}}
                <div>
                    <label for="psr_ftp_source_id" class="block text-sm font-medium text-gray-700 mb-2 uppercase">FTP Source</label>
                    <select id="psr_ftp_source_id" name="ftp_source_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200">
                        <option value="">-- Select FTP Source --</option>
                        @foreach($ftpSources as $ftp)
                            <option value="{{ $ftp->id }}">{{ $ftp->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Buttons --}}
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <button type="button" onclick="closePsrModal()" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                        <i class="far fa-times-circle"></i>
                        <span>Close</span>
                    </button>
                    <button type="submit" class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                        <i class="fa-solid fa-check"></i>
                        <span>Save Region</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
