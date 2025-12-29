@extends('layouts.app')
@section('title', 'Import History - StoreKing')
@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.unified-ftp-import.index') }}" class="hover:underline text-gray-400">Unified FTP Import</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">History</span>
        </h1>
    </div>
@endsection
@section('content')
    <div class="p-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="flex justify-between items-center border-b border-gray-200 p-4">
                <h3 class="text-base font-medium text-gray-500">Import History</h3>
                <a href="{{ route('admin.unified-ftp-import.index') }}"
                   class="px-4 py-2 text-sm bg-[#01be5f] text-white rounded-lg hover:bg-[#00a84c]">
                    <i class="fas fa-plus mr-2"></i>New Import
                </a>
            </div>

            <div class="overflow-x-auto">
                <table id="historyTable" class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">#</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">FTP Source</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">User</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Product Region</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Price Region</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Vendor</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Products</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Prices</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Duration</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Created</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200"></tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-gray-500" id="tableInfo"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    const table = $('#historyTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('admin.unified-ftp-import.datatable') }}",
        },
        columns: [
            {
                data: 'id',
                name: 'id',
                className: 'text-center',
                render: function(data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            { data: 'ftp_source', name: 'ftp_source' },
            { data: 'user', name: 'user' },
            {
                data: 'trigger_type',
                name: 'trigger_type',
                render: function(data) {
                    const color = data === 'Manual' ? 'blue' : 'purple';
                    return `<span class="px-2 py-1 text-xs rounded-full bg-${color}-100 text-${color}-800">${data}</span>`;
                }
            },
            { data: 'product_region', name: 'product_region' },
            { data: 'price_region', name: 'price_region' },
            { data: 'vendor', name: 'vendor' },
            {
                data: 'status',
                name: 'status',
                className: 'text-center',
                render: function(data) {
                    const colors = {
                        'pending': 'yellow',
                        'processing': 'blue',
                        'completed': 'green',
                        'failed': 'red',
                        'partial': 'orange'
                    };
                    const color = colors[data] || 'gray';
                    return `<span class="px-2 py-1 text-xs font-semibold rounded-full bg-${color}-100 text-${color}-800">${data.toUpperCase()}</span>`;
                }
            },
            {
                data: 'products_processed',
                name: 'products_processed',
                className: 'text-center',
                render: function(data, type, row) {
                    const statusColors = {
                        'completed': 'green',
                        'processing': 'blue',
                        'failed': 'red',
                        'skipped': 'gray',
                        'pending': 'yellow'
                    };
                    const color = statusColors[row.product_status] || 'gray';
                    return `<span class="text-${color}-600 font-semibold">${data}</span>`;
                }
            },
            {
                data: 'prices_processed',
                name: 'prices_processed',
                className: 'text-center',
                render: function(data, type, row) {
                    const statusColors = {
                        'completed': 'green',
                        'processing': 'blue',
                        'failed': 'red',
                        'skipped': 'gray',
                        'pending': 'yellow'
                    };
                    const color = statusColors[row.price_status] || 'gray';
                    return `<span class="text-${color}-600 font-semibold">${data}</span>`;
                }
            },
            {
                data: 'duration',
                name: 'duration',
                className: 'text-center'
            },
            {
                data: 'created_at',
                name: 'created_at',
                render: function(data) {
                    return new Date(data).toLocaleString();
                }
            },
            {
                data: 'id',
                name: 'action',
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function(data) {
                    return `<a href="/admin/unified-ftp-import/${data}" class="text-[#01be5f] hover:text-[#00a84c]">
                        <i class="fas fa-eye"></i> View
                    </a>`;
                }
            }
        ],
        pageLength: 50,
        order: [[11, 'desc']], // Sort by created_at descending
        dom: 'tip'
    });

    // Auto-refresh every 30 seconds for pending/processing imports
    setInterval(function() {
        table.ajax.reload(null, false);
    }, 30000);
});
</script>
@endpush
