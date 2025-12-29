{{-- resources/views/admin/import-export/image-history.blade.php --}}
@extends('layouts.app')

@section('title', 'Image Import History')
@section('breadcrumb')
    <div class="">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.import-export.index') }}" class="hover:underline text-gray-400">Import Export</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Image History</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="p-6">
        <!-- Image History Header -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
                <h3 class="text-base leading-6 font-medium capitalize text-gray-500">Image Import History</h3>
                <div class="flex items-center space-x-3">
                    <!-- Records per page selector -->
                    <form method="GET" class="flex items-center space-x-2">
                        <div class="relative">
                            <select name="per_page" id="per_page"
                                class="appearance-none h-8 px-6 text-xs tracking-wide font-medium capitalize rounded-md shadow flex items-center justify-center gap-1 border border-[#01be5f] text-[#01be5f] bg-white cursor-pointer"
                                onchange="window.location.href='{{ route('admin.import-export.image-history') }}?per_page='+this.value">
                                @foreach ([10, 25, 50, 100, 500] as $size)
                                    <option value="{{ $size }}" {{ $perPage == $size ? 'selected' : '' }}>
                                        {{ $size }}</option>
                                @endforeach
                            </select>
                            <i
                                class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-[#01be5f] text-xs pointer-events-none"></i>
                        </div>
                    </form>

                    <!-- New CSV Import Button -->
                    <a href="{{ route('admin.import-export.images.index') }}"
                        class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                        <i class="fas fa-plus-circle"></i>
                        <span>New CSV Import</span>
                    </a>
                </div>
            </div>

            @if ($histories->isEmpty())
                <!-- Empty State -->
                <div class="px-6 py-12 text-center">
                    <i class="fa-solid fa-images text-6xl text-gray-300 mb-4"></i>
                    <p class="text-sm text-gray-500">No image import history found. Start an import to see logs here.</p>
                </div>
            @else
                <!-- Image History Table -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                    Date & Time</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                    User</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                    Region</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                    Type</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                    Status</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                    File</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                    Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($histories as $history)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-3 text-sm leading-5 text-gray-900">
                                        {{ $history->created_at->format('Y-m-d H:i:s') }}
                                    </td>
                                    <td class="px-6 py-3 text-sm leading-5 text-gray-900">
                                        {{ $history->user->name ?? 'Unknown' }}
                                    </td>
                                    <td class="px-6 py-3 text-sm leading-5 text-gray-900">
                                        {{ $history->region->name ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-3 text-sm leading-5">
                                        <span
                                            class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $history->type === 'image_csv' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' }}">
                                            {{ $history->type === 'image_csv' ? 'CSV' : 'FTP' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3 text-sm leading-5">
                                        <span
                                            class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $history->status == 0 ? 'bg-yellow-100 text-yellow-800' : ($history->status == 1 ? 'bg-blue-100 text-blue-800' : ($history->status == 2 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800')) }}">
                                            {{ $history->status == 0 ? 'Pending' : ($history->status == 1 ? 'Processing' : ($history->status == 2 ? 'Completed' : 'Failed')) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3 text-sm leading-5 text-gray-900">
                                        <div class="flex items-center space-x-2">
                                            <span
                                                class="truncate max-w-xs flex-1">{{ basename($history->filename) }}</span>
                                            @if ($history->archived_path)
                                                <a href="{{ route('admin.import-export.image-history.download', $history->id) }}"
                                                    class="text-blue-600 hover:text-blue-800 p-1 rounded hover:bg-blue-50 transition-colors flex-shrink-0"
                                                    title="Download {{ basename($history->filename) }}" download>
                                                    <i class="fa-solid fa-arrow-down text-xs"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-3 text-sm leading-5">
                                        <a href="{{ route('admin.import-export.image-history.show', $history->id) }}"
                                            class="text-blue-600 hover:text-blue-800 underline">Details</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">
                                        No image import history found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if ($histories->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">
                        <div class="flex items-center justify-between">
                            <div class="text-sm text-gray-500">
                                Showing {{ $histories->firstItem() ?? 0 }} to {{ $histories->lastItem() ?? 0 }} of
                                {{ $histories->total() }} entries
                            </div>
                            <div class="flex items-center space-x-2">
                                <div data-v-280fa1dc="">
                                    <nav class="inline-flex -space-x-px rounded-md shadow-sm isolate ltr:flex-row rtl:flex-row-reverse"
                                        aria-label="Pagination">

                                        <!-- Previous Button -->
                                        <button
                                            onclick="window.location='{{ $histories->appends(request()->query())->previousPageUrl() }}'"
                                            class="relative inline-flex items-center px-2 py-2 text-sm font-medium border rounded-l-md focus:z-20 disabled:opacity-50 bg-white text-gray-500 border-gray-300 hover:bg-gray-50"
                                            {{ $histories->onFirstPage() ? 'disabled' : '' }}>
                                            <span class="sr-only">Previous</span>
                                            <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                                fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M15.75 19.5L8.25 12l7.5-7.5"></path>
                                            </svg>
                                        </button>

                                        @php
                                            $currentPage = $histories->currentPage();
                                            $lastPage = $histories->lastPage();
                                            $start = max(1, $currentPage - 2);
                                            $end = min($lastPage, $currentPage + 2);
                                        @endphp

                                        <!-- First Page -->
                                        @if ($start > 1)
                                            <button
                                                onclick="window.location='{{ $histories->appends(request()->query())->url(1) }}'"
                                                class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-white text-gray-500 border-gray-300 hover:bg-gray-50">
                                                1
                                            </button>
                                            @if ($start > 2)
                                                <button
                                                    class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-white text-gray-500 border-gray-300"
                                                    disabled>
                                                    ...
                                                </button>
                                            @endif
                                        @endif

                                        <!-- Page Numbers -->
                                        @for ($page = $start; $page <= $end; $page++)
                                            @if ($page == $currentPage)
                                                <button
                                                    class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-blue-50 border-blue-500 text-primary z-30"
                                                    aria-current="page" disabled>
                                                    {{ $page }}
                                                </button>
                                            @else
                                                <button
                                                    onclick="window.location='{{ $histories->appends(request()->query())->url($page) }}'"
                                                    class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-white text-gray-500 border-gray-300 hover:bg-gray-50">
                                                    {{ $page }}
                                                </button>
                                            @endif
                                        @endfor

                                        <!-- Last Page -->
                                        @if ($end < $lastPage)
                                            @if ($end < $lastPage - 1)
                                                <button
                                                    class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-white text-gray-500 border-gray-300"
                                                    disabled>
                                                    ...
                                                </button>
                                            @endif
                                            <button
                                                onclick="window.location='{{ $histories->appends(request()->query())->url($lastPage) }}'"
                                                class="relative inline-flex items-center px-4 py-2 text-sm font-medium border focus:z-20 bg-white text-gray-500 border-gray-300 hover:bg-gray-50">
                                                {{ $lastPage }}
                                            </button>
                                        @endif

                                        <!-- Next Button -->
                                        <button
                                            onclick="window.location='{{ $histories->appends(request()->query())->nextPageUrl() }}'"
                                            class="relative inline-flex items-center px-2 py-2 text-sm font-medium border rounded-r-md focus:z-20 disabled:opacity-50 bg-white text-gray-500 border-gray-300 hover:bg-gray-50"
                                            {{ !$histories->hasMorePages() ? 'disabled' : '' }}>
                                            <span class="sr-only">Next</span>
                                            <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                                fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M8.25 4.5l7.5 7.5-7.5 7.5"></path>
                                            </svg>
                                        </button>

                                    </nav>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
