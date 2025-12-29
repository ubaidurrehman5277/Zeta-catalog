@extends('layouts.app')

@section('title', 'Price & Stock - StoreKing')

@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Price & Stock</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="p-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <!-- Header -->
            <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
                <h3 class="text-base leading-6 font-medium capitalize text-gray-500">Current Prices & Stock</h3>
                <div class="flex items-center space-x-3">
                    <!-- Items per page -->
                    <div class="relative">
                        <select id="perPage"
                            class="appearance-none h-8 px-6 text-xs tracking-wide font-medium capitalize rounded-md shadow flex items-center justify-center gap-1 border border-[#01be5f] text-[#01be5f] bg-white cursor-pointer">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50" selected>50</option>
                            <option value="100">100</option>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-[#01be5f] text-xs pointer-events-none"></i>
                    </div>

                    <!-- Filter Button -->
                    <button id="filterBtn"
                        class="h-8 px-3 text-xs tracking-wide font-medium capitalize rounded-md shadow flex items-center justify-center gap-1 border border-[#01be5f] text-[#01be5f] bg-white hover:bg-gray-50">
                        <i class="fas fa-filter text-[#01be5f]"></i>
                        <span>Filter</span>
                        <i class="fas fa-chevron-down text-xs"></i>
                    </button>

                    <!-- Export Button -->
                    <button id="exportExcel"
                        class="h-8 px-3 text-xs tracking-wide font-medium capitalize rounded-md shadow flex items-center justify-center gap-1 border border-[#01be5f] text-[#01be5f] bg-white hover:bg-gray-50">
                        <i class="fas fa-file-excel text-[#01be5f]"></i>
                        <span>Export Excel</span>
                    </button>

                    <!-- Stale Products -->
                    <a href="{{ route('admin.price-stock.stale') }}"
                        class="h-8 px-3 text-xs tracking-wide font-medium capitalize rounded-md shadow flex items-center justify-center gap-1 border border-orange-500 text-orange-500 bg-white hover:bg-orange-50">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>Stale Products</span>
                    </a>
                </div>
            </div>

            <!-- Filter Form -->
            <div id="filterFormContainer" class="hidden border-b border-gray-200 p-6 bg-gray-50">
                <form id="filterForm">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <!-- SKU -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">SKU</label>
                            <input type="text" id="filterSku" placeholder="Search SKU..."
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        </div>

                        <!-- Region -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Region</label>
                            <select id="filterRegion"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                                <option value="">All Regions</option>
                                @foreach($regions as $region)
                                    <option value="{{ $region->id }}">{{ $region->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Vendor -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Vendor</label>
                            <select id="filterVendor"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                                <option value="">All Vendors</option>
                                @foreach($vendors as $vendor)
                                    <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Manufacturer -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Manufacturer</label>
                            <select id="filterManufacturer"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                                <option value="">All Manufacturers</option>
                                @foreach($manufacturers as $manufacturer)
                                    <option value="{{ $manufacturer->id }}">{{ $manufacturer->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Condition -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Condition</label>
                            <select id="filterCondition"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                                <option value="">All Conditions</option>
                                @foreach($conditions as $condition)
                                    <option value="{{ $condition->id }}">{{ $condition->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Min Price -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Min Price</label>
                            <input type="number" id="filterMinPrice" step="0.01" placeholder="0.00"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        </div>

                        <!-- Max Price -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Max Price</label>
                            <input type="number" id="filterMaxPrice" step="0.01" placeholder="9999.99"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        </div>

                        <!-- Days Stale -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Not Updated (Days)</label>
                            <input type="number" id="filterDaysStale" placeholder="e.g., 30"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] text-sm">
                        </div>
                    </div>

                    <div class="flex items-center justify-start space-x-3 mt-6">
                        <button type="button" id="applyFilterBtn"
                            class="flex items-center space-x-2 text-white rounded-lg px-5 py-2.5 text-sm font-medium hover:opacity-90 bg-[#10B981]">
                            <i class="fas fa-search"></i>
                            <span>Search</span>
                        </button>
                        <button type="button" id="clearFilterBtn"
                            class="flex items-center space-x-2 bg-gray-800 text-white rounded-lg px-5 py-2.5 text-sm font-medium hover:bg-gray-700">
                            <i class="fas fa-times"></i>
                            <span>Clear</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table id="priceStockTable" class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">#</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">SKU</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Title</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Region</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Vendor</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Manufacturer</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Condition</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Cost</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Price</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Margin %</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Qty</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Last Updated</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <!-- DataTable will populate -->
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-6 py-4 border-t border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-gray-500" id="tableInfo"></div>
                    <div id="paginationContainer"></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let table = $('#priceStockTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('admin.price-stock.datatable') }}",
            data: function(d) {
                d.region_id = $('#filterRegion').val();
                d.vendor_id = $('#filterVendor').val();
                d.manufacturer_id = $('#filterManufacturer').val();
                d.condition_id = $('#filterCondition').val();
                d.sku = $('#filterSku').val();
                d.min_price = $('#filterMinPrice').val();
                d.max_price = $('#filterMaxPrice').val();
                d.days_stale = $('#filterDaysStale').val();
            }
        },
        columns: [
            { data: 'id', name: 'id', orderable: false, searchable: false, render: function(data, type, row, meta) {
                return meta.row + meta.settings._iDisplayStart + 1;
            }},
            { data: 'sku', name: 'sku' },
            { data: 'title', name: 'title' },
            { data: 'region', name: 'region' },
            { data: 'vendor', name: 'vendor' },
            { data: 'manufacturer', name: 'manufacturer' },
            { data: 'condition', name: 'condition', render: function(data) {
                return `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">${data}</span>`;
            }},
            { data: 'cost', name: 'cost', className: 'text-right', render: function(data) {
                return `$${data}`;
            }},
            { data: 'price', name: 'price', className: 'text-right', render: function(data) {
                return `<span class="font-semibold">$${data}</span>`;
            }},
            { data: 'margin', name: 'margin', className: 'text-right', render: function(data) {
                let color = data > 20 ? 'text-green-600' : (data > 10 ? 'text-yellow-600' : 'text-red-600');
                return `<span class="${color}">${parseFloat(data).toFixed(1)}%</span>`;
            }},
            { data: 'qty', name: 'qty', className: 'text-center' },
            { data: 'last_updated', name: 'last_updated' },
            { data: 'product_id', name: 'product_id', orderable: false, searchable: false, render: function(data) {
                return `<a href="/admin/price-stock/${data}" class="text-[#01be5f] hover:text-[#00a84c]"><i class="fas fa-eye"></i></a>`;
            }}
        ],
        pageLength: 50,
        lengthChange: false,
        dom: 'tip'
    });

    // Filter toggle
    $('#filterBtn').click(function() {
        $('#filterFormContainer').toggleClass('hidden');
    });

    // Apply filters
    $('#applyFilterBtn').click(function() {
        table.ajax.reload();
    });

    // Clear filters
    $('#clearFilterBtn').click(function() {
        $('#filterForm')[0].reset();
        table.ajax.reload();
    });

    // Per page change
    $('#perPage').change(function() {
        table.page.len($(this).val()).draw();
    });

    // Export Excel
    $('#exportExcel').click(function() {
        let params = new URLSearchParams({
            region_id: $('#filterRegion').val(),
            vendor_id: $('#filterVendor').val(),
            manufacturer_id: $('#filterManufacturer').val(),
            condition_id: $('#filterCondition').val(),
            sku: $('#filterSku').val()
        });
        window.location.href = "{{ route('admin.price-stock.export-excel') }}?" + params.toString();
    });
});
</script>
@endpush
