@extends('admin.settings.layout')

@section('title', 'Regions')

@section('settings-content')
    @php
        $currentUser = auth()->user();
    @endphp

    <div class="">
        <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
            <h2 class="text-base leading-6 font-medium capitalize text-gray-500">Regions List</h2>
            <div class="flex items-center space-x-3">
                @if ($currentUser->canCreate('regions'))
                    <a href="{{ route('admin.regions.create') }}"
                        class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add New</span>
                    </a>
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
                        <th class="px-4 py-3 text-left text-sm font-medium text-gray-600">Status</th>
                        @if ($currentUser->canUpdate('regions') || $currentUser->canDelete('regions'))
                            <th class="px-4 py-3 text-center text-sm font-medium text-gray-600">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($regions as $region)
                        <tr>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $region->code }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $region->name }}</td>
                            <td class="py-3 px-4 text-sm leading-5">
                                @if ($region->status)
                                    <span class="badge-success">Active</span>
                                @else
                                    <span class="badge-error">Inactive</span>
                                @endif
                            </td>
                            @if ($currentUser->canUpdate('regions') || $currentUser->canDelete('regions'))
                                <td class="px-4 py-3 text-center text-sm">
                                    <div class="flex justify-center gap-2">
                                        @if ($currentUser->canUpdate('regions'))
                                            <a href="{{ route('admin.regions.edit', $region) }}" class="action-btn-edit"
                                                title="Edit">
                                                <i class="far fa-edit text-sm"></i>
                                            </a>
                                        @endif
                                        @if ($currentUser->canDelete('regions'))
                                            <form action="{{ route('admin.regions.destroy', $region) }}" method="POST"
                                                class="w-auto delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action-btn-delete" title="Delete">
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
                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                No regions found.
                                @if ($currentUser->canCreate('regions'))
                                    <a href="{{ route('admin.regions.create') }}" class="text-[#10B981] hover:underline">Add your first region</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $regions->links() }}
        </div>
    </div>
@endsection
