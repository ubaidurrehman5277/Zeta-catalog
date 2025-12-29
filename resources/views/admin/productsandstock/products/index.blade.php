@extends('layouts.app')
@section('title', 'Products - StoreKing')
@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Products</span>
        </h1>
    </div>
@endsection
@section('content')
    <div class="p-6 print:hidden min-w-0"> {{-- Added min-w-0 --}}
        @php
            $user = auth()->user();
        @endphp

        <!-- Products Header -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 min-w-0"> {{-- Added min-w-0 --}}
            <div class="flex flex-row flex-wrap items-center justify-between gap-5 border-b border-gray-200 p-4">
                <h3 class="text-base leading-6 font-medium capitalize text-gray-500">Products</h3>
                <div class="flex items-center space-x-3 flex-wrap">
                    <!-- Items per page -->
                    <div class="relative">
                        <select id="perPage"
                            class="appearance-none h-8 px-6 text-xs tracking-wide font-medium capitalize rounded-md shadow flex items-center justify-center gap-1 border border-[#01be5f] text-[#01be5f] bg-white cursor-pointer">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <i
                            class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-[#01be5f] text-xs pointer-events-none"></i>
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
                    <div class="relative">
                        <button id="exportBtn"
                            class="h-8 px-3 text-xs tracking-wide font-medium capitalize rounded-md shadow flex items-center justify-center gap-1 border border-[#01be5f] text-[#01be5f] bg-white hover:bg-gray-50">
                            <i class="fas fa-download text-[#01be5f]"></i>
                            <span>Export</span>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </button>
                        <div id="exportDropdown"
                            class="hidden absolute right-0 mt-2 w-32 bg-white border border-gray-200 rounded-md shadow-lg z-10">
                            <button id="exportPrint"
                                class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                                <i class="fas fa-print text-[#01be5f]"></i>
                                <span>Print</span>
                            </button>
                            <button id="exportExcel"
                                class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                                <i class="fas fa-file-excel text-[#01be5f]"></i>
                                <span>Excel</span>
                            </button>
                        </div>
                    </div>

                    <!-- Add Product Button -->
                    @if ($user->canCreate('products'))
                        <a href="{{ route('admin.products.create') }}"
                            class="h-8 px-3 flex items-center gap-2 text-xs tracking-wide capitalize rounded-md shadow text-white bg-[#01be5f] hover:bg-[#00a84c]">
                            <i class="fas fa-plus-circle"></i>
                            <span>Add Product</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Filter Form (Hidden by default) -->
            <div id="filterFormContainer" class="hidden border-b border-gray-200 p-6 bg-gray-50">
                <form id="filterForm">
                    <div class="grid grid-cols-2 gap-6">
                        <!-- SKU Search -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">SKU</label>
                            <input type="text" id="filterSku" placeholder="Search by SKU..."
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] focus:border-transparent text-sm">
                        </div>

                        <!-- Region Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">REGION</label>
                            <div class="relative">
                                <select id="filterRegion"
                                    class="w-full appearance-none px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#10B981] focus:border-transparent text-sm text-gray-500">
                                    <option value="">All Regions</option>
                                    @foreach ($regions as $region)
                                        <option value="{{ $region->id }}">{{ $region->name }}</option>
                                    @endforeach
                                </select>
                                <i
                                    class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Buttons -->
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

            <!-- Products Table with Horizontal Scroll -->
            <div class="w-full overflow-x-auto">
                <table id="productsTable" class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">#</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">SKU</th>
                            @foreach ($attributes as $attr)
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">
                                    {{ $attr->frontend_label }}</th>
                            @endforeach
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">
                                Action</th>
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

        <!-- Products Config (Hidden data for JS) -->
        <div id="productsConfig" class="hidden" data-attributes="{{ $attributes->toJson() }}"
            data-datatable-url="{{ route('admin.products.datatable') }}"
            data-export-url="{{ route('admin.products.export.excel') }}">
        </div>
    </div>

    <!-- Print-only clone container - positioned at start of body for print -->
    <div id="printTableClone" class="print:block hidden absolute top-0 left-0 w-full bg-white z-9999 p-4"
        style="display: none;"></div>

    <style media="print">
        /* Reset everything first */
        * {
            visibility: hidden !important;
            -webkit-print-color-adjust: exact !important;
        }

        /* Show only the print table */
        #printTableClone,
        #printTableClone * {
            visibility: visible !important;
        }

        /* Position the print table properly */
        #printTableClone {
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            display: block !important;
        }

        /* Hide everything else */
        body>*:not(#printTableClone) {
            display: none !important;
        }

        /* Table styling for print */
        #printTableClone table {
            border-collapse: collapse !important;
            width: 100% !important;
            font-size: 10pt !important;
            table-layout: fixed !important;
        }

        #printTableClone th,
        #printTableClone td {
            border: 1px solid #ccc !important;
            padding: 6px !important;
            text-align: left !important;
            vertical-align: top !important;
            word-wrap: break-word !important;
            page-break-inside: avoid !important;
        }

        #printTableClone th {
            background: #f8f9fa !important;
            font-weight: bold !important;
            color: #000 !important;
        }

        #printTableClone tr {
            page-break-inside: avoid !important;
            page-break-after: auto !important;
        }

        /* Ensure proper page setup */
        @page {
            size: A4 landscape;
            margin: 0.5cm;
        }

        body {
            margin: 0 !important;
            padding: 0 !important;
        }
    </style>
@endsection
