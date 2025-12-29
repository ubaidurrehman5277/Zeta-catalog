@extends('admin.settings.layout')

@section('title', 'FTP Sources')

@section('settings-content')
    @php
        $currentUser = auth()->user();
    @endphp

    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">

    <!-- FTP Sources Header -->
    <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
        <h3 class="text-base leading-6 font-medium capitalize text-gray-500">FTP Sources List</h3>
        <div class="flex items-center space-x-3 flex-wrap">
            @if ($currentUser->canCreate('ftp-sources'))
                <a href="{{ route('admin.ftp-sources.create') }}"
                    class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add FTP Source</span>
                </a>
            @endif

            <!-- Columns Button -->
            <div class="relative">
                <button id="ftpColumnsBtn"
                    class="h-8 px-3 text-xs tracking-wide font-medium capitalize rounded-md shadow flex items-center justify-center gap-1 border border-[#01be5f] text-[#01be5f] bg-white hover:bg-gray-50">
                    <i class="fas fa-cog text-[#01be5f]"></i>
                    <span>Columns</span>
                    <i class="fas fa-chevron-down text-xs" id="ftpColumnsChevron"></i>
                </button>

                <!-- Columns Dropdown -->
                <div id="ftpColumnsDropdown"
                    class="hidden absolute right-0 mt-2 w-96 bg-white border border-gray-200 rounded-lg shadow-2xl z-50 max-h-[500px] overflow-hidden">
                    <!-- Header -->
                    <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between bg-gray-50">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-columns text-[#01be5f]"></i>
                            <h3 class="text-sm font-semibold text-gray-700">Columns</h3>
                        </div>
                        <button id="ftpColumnsDropdownClose" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <!-- Visible count -->
                    <div class="px-4 py-2 bg-blue-50 border-b border-blue-100">
                        <span class="text-xs text-blue-700" id="ftpVisibleCount">0 out of 0 visible</span>
                    </div>

                    <!-- Columns List - Grid Layout 2 columns -->
                    <div class="px-4 py-3 overflow-y-auto max-h-80" id="ftpColumnsListContainer">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="flex items-start">
                                <input type="checkbox"
                                    class="ftp-col-toggle mt-0.5 h-4 w-4 text-[#01be5f] border-gray-300 rounded focus:ring-[#01be5f]"
                                    id="ftp_col_name" data-column="1" data-field="name" checked>
                                <label for="ftp_col_name"
                                    class="ml-2 text-sm text-gray-700 cursor-pointer select-none">Name</label>
                            </div>
                            <div class="flex items-start">
                                <input type="checkbox"
                                    class="ftp-col-toggle mt-0.5 h-4 w-4 text-[#01be5f] border-gray-300 rounded focus:ring-[#01be5f]"
                                    id="ftp_col_region" data-column="2" data-field="region" checked>
                                <label for="ftp_col_region"
                                    class="ml-2 text-sm text-gray-700 cursor-pointer select-none">Region</label>
                            </div>
                            <div class="flex items-start">
                                <input type="checkbox"
                                    class="ftp-col-toggle mt-0.5 h-4 w-4 text-[#01be5f] border-gray-300 rounded focus:ring-[#01be5f]"
                                    id="ftp_col_protocol" data-column="3" data-field="protocol">
                                <label for="ftp_col_protocol"
                                    class="ml-2 text-sm text-gray-700 cursor-pointer select-none">Protocol</label>
                            </div>
                            <div class="flex items-start">
                                <input type="checkbox"
                                    class="ftp-col-toggle mt-0.5 h-4 w-4 text-[#01be5f] border-gray-300 rounded focus:ring-[#01be5f]"
                                    id="ftp_col_host" data-column="4" data-field="host" checked>
                                <label for="ftp_col_host"
                                    class="ml-2 text-sm text-gray-700 cursor-pointer select-none">Host</label>
                            </div>
                            <div class="flex items-start">
                                <input type="checkbox"
                                    class="ftp-col-toggle mt-0.5 h-4 w-4 text-[#01be5f] border-gray-300 rounded focus:ring-[#01be5f]"
                                    id="ftp_col_port" data-column="5" data-field="port">
                                <label for="ftp_col_port"
                                    class="ml-2 text-sm text-gray-700 cursor-pointer select-none">Port</label>
                            </div>
                            <div class="flex items-start">
                                <input type="checkbox"
                                    class="ftp-col-toggle mt-0.5 h-4 w-4 text-[#01be5f] border-gray-300 rounded focus:ring-[#01be5f]"
                                    id="ftp_col_username" data-column="6" data-field="username" checked>
                                <label for="ftp_col_username"
                                    class="ml-2 text-sm text-gray-700 cursor-pointer select-none">Username</label>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Actions -->
                    <div class="px-4 py-3 border-t border-gray-200 flex justify-between items-center bg-gray-50">
                        <button id="ftpResetColumns" class="text-xs text-gray-600 hover:text-gray-800 font-medium">
                            <i class="fas fa-undo text-[#01be5f] mr-1"></i>
                            Reset
                        </button>
                        <button id="ftpCloseColumnsBtn"
                            class="text-xs bg-[#01be5f] text-white px-4 py-2 rounded hover:bg-[#00a84c]">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FTP Sources Table with Horizontal Scroll -->
    <div class="w-full overflow-x-auto">
        <table class="w-full" id="ftpSourcesTable">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th
                        class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">
                        #</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap ftp-column"
                        data-field="name">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap ftp-column"
                        data-field="region">Region</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap ftp-column"
                        data-field="protocol" style="display: none;">Protocol</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap ftp-column"
                        data-field="host">Host</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap ftp-column"
                        data-field="port" style="display: none;">Port</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap ftp-column"
                        data-field="username">Username</th>
                    @if ($currentUser->canUpdate('ftp-sources') || $currentUser->canDelete('ftp-sources'))
                        <th
                            class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">
                            Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($ftpSources as $item)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap">
                            {{ $loop->iteration + ($ftpSources->currentPage() - 1) * $ftpSources->perPage() }}</td>
                        <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap ftp-column" data-field="name">
                            {{ $item->name }}</td>
                        <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap ftp-column" data-field="region">
                            {{ $item->region->name ?? 'N/A' }}</td>
                        <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap ftp-column" data-field="protocol"
                            style="display: none;">{{ strtoupper($item->protocol) }}</td>
                        <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap ftp-column" data-field="host">
                            {{ $item->host }}</td>
                        <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap ftp-column" data-field="port"
                            style="display: none;">{{ $item->port }}</td>
                        <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap ftp-column" data-field="username">
                            {{ Str::limit($item->username, 16) }}</td>
                        @if ($currentUser->canUpdate('ftp-sources') || $currentUser->canDelete('ftp-sources'))
                            <td class="px-6 py-3 text-center text-sm whitespace-nowrap">
                                <div class="flex justify-center gap-2">
                                    @if ($currentUser->canUpdate('ftp-sources'))
                                        <a href="{{ route('admin.ftp-sources.edit', $item->id) }}" class="action-btn-edit"
                                            title="Edit">
                                            <i class="far fa-edit text-sm"></i>
                                        </a>
                                    @endif
                                    @if ($currentUser->canDelete('ftp-sources'))
                                        @php
                                            $isSuperAdmin =
                                                $item->role && strtolower($item->role->name) === 'super-admin';
                                        @endphp
                                        @if (!$isSuperAdmin)
                                            <form action="{{ route('admin.ftp-sources.destroy', $item->id) }}"
                                                method="POST" class="delete-form w-auto"
                                                onsubmit="return confirm('Are you sure you want to delete this FTP source?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action-btn-delete" title="Delete">
                                                    <i class="fas fa-trash text-sm"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-8 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-inbox text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500 text-sm">No FTP sources found.</p>
                                @if ($currentUser->canCreate('ftp-sources'))
                                    <a href="{{ route('admin.ftp-sources.create') }}"
                                        class="text-[#10B981] hover:underline text-sm mt-2">Add your first FTP source</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    @if ($ftpSources->hasPages())
        <div class="px-6 py-4 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-500">
                    Showing {{ $ftpSources->firstItem() ?? 0 }} to {{ $ftpSources->lastItem() ?? 0 }} of
                    {{ $ftpSources->total() }} entries
                </div>
                <div class="flex items-center space-x-2">
                    {{ $ftpSources->links() }}
                </div>
            </div>
        </div>
    @endif
@endsection
