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
    <div class="p-6 min-w-0">
        <!-- Price & Stock Card -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 min-w-0">
            <!-- Header -->
            <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
                <h3 class="text-base leading-6 font-medium capitalize text-gray-500">Current Prices & Stock</h3>
                <div class="flex items-center space-x-3 flex-wrap">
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

                    <!-- Columns Button -->
                    <div class="relative">
                        <button id="columnsBtn"
                            class="h-8 px-3 text-xs tracking-wide font-medium capitalize rounded-md shadow flex items-center justify-center gap-1 border border-[#01be5f] text-[#01be5f] bg-white hover:bg-gray-50">
                            <i class="fas fa-cog text-[#01be5f]"></i>
                            <span>Columns</span>
                            <i class="fas fa-chevron-down text-xs" id="columnsChevron"></i>
                        </button>

                        <!-- Columns Dropdown -->
                        <div id="columnsDropdown"
                            class="hidden absolute right-0 mt-2 w-96 bg-white border border-gray-200 rounded-lg shadow-2xl z-50 max-h-[500px] overflow-hidden">
                            <!-- Header -->
                            <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between bg-gray-50">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-columns text-[#01be5f]"></i>
                                    <h3 class="text-sm font-semibold text-gray-700">Columns</h3>
                                </div>
                                <button id="columnsDropdownClose" class="text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>

                            <!-- Visible count -->
                            <div class="px-4 py-2 bg-blue-50 border-b border-blue-100">
                                <span class="text-xs text-blue-700" id="visibleCount">0 out of 0 visible</span>
                            </div>

                            <!-- Columns List -->
                            <div class="px-4 py-2 overflow-y-auto max-h-80" id="columnsListContainer">
                                <!-- Will be populated dynamically -->
                            </div>

                            <!-- Footer Actions -->
                            <div class="px-4 py-3 border-t border-gray-200 flex justify-between items-center bg-gray-50">
                                <button id="resetColumns" class="text-xs text-gray-600 hover:text-gray-800 font-medium">
                                    <i class="fas fa-undo text-[#01be5f] mr-1"></i>
                                    Reset
                                </button>
                                <button id="closeColumnsBtn"
                                    class="text-xs bg-[#01be5f] text-white px-4 py-2 rounded hover:bg-[#00a84c]">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </div>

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

            <!-- Table with Horizontal Scroll -->
            <div class="w-full overflow-x-auto">
                <table id="priceStockTable" class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">#</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">SKU</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Title</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Region</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Vendor</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Manufacturer</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Condition</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Cost</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Price</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Margin %</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Qty</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Last Updated</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <!-- DataTable will populate -->
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-6 py-4 border-t border-gray-200">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div class="text-sm text-gray-500" id="tableInfo">Showing 0 to 0 of 0 entries</div>
                    <div id="paginationContainer"></div>
                </div>
            </div>
        </div>

        <!-- Config (Hidden data for JS) -->
        <div id="priceStockConfig" class="hidden"
            data-datatable-url="{{ route('admin.price-stock.datatable') }}"
            data-export-url="{{ route('admin.price-stock.export-excel') }}">
        </div>
    </div>
@endsection
