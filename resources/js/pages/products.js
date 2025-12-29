// resources/js/pages/products.js
import $ from 'jquery';
import 'datatables.net';

export function initializeProductsPage() {
    // Check if we're on the products page
    if (!document.getElementById('productsTable')) {
        return;
    }

    console.log('Initializing products page');

    let table;
    let currentRegionFilter = '';
    let searchTimeout;

    // Define columns configuration
    const columnsConfig = window.ProductsConfig?.columns || [];

    const columns = [
        {
            data: 'DT_RowIndex',
            orderable: false,
            searchable: false,
            className: 'text-center',
            width: '50px',
            title: '#'
        },
        {
            data: 'sku',
            name: 'sku',
            width: '150px',
            title: 'SKU'
        },
        ...columnsConfig,
        {
            data: 'actions',
            orderable: false,
            searchable: false,
            className: 'text-center',
            width: '120px',
            title: 'Action'
        }
    ];

    // Initialize DataTable
    table = $('#productsTable').DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        dom: 'rt',
        deferRender: true,
        ajax: {
            url: window.ProductsConfig?.datatableUrl || '',
            type: 'GET',
            data: function(d) {
                d.region_id = currentRegionFilter;
                d.search_by = $('#filterSku').val();
            },
            error: function(xhr, error, code) {
                console.error('DataTable error:', error);
                window.showToast('Failed to load products. Please try again.', 'error');
            }
        },
        columns: columns,
        columnDefs: [
            { targets: 0, visible: true, orderable: false }, // #
            { targets: 1, visible: true }, // SKU
            { targets: -1, visible: true, orderable: false } // Actions
        ],
        pageLength: 100,
        order: [[1, 'asc']],
        language: {
            processing: '<i class="fas fa-spinner fa-spin text-[#01be5f] text-2xl"></i><br/>Loading...',
            emptyTable: 'No products found',
            zeroRecords: 'No matching products found'
        },
        drawCallback: function() {
            updatePagination();
            updateTableInfo();
        }
    });

    // Initialize columns dropdown
    initializeColumnsDropdown();

    // Per page change handler
    $('#perPage').on('change', function() {
        table.page.len(parseInt(this.value)).draw();
    });

    // SKU filter with debounce
    $('#filterSku').on('keyup', function() {
        clearTimeout(searchTimeout);
        const searchValue = this.value;
        searchTimeout = setTimeout(() => {
            table.draw();
        }, 500);
    });

    // Filter button toggle
    $('#filterBtn').on('click', function() {
        $('#filterFormContainer').toggleClass('hidden');
    });

    // Apply filters
    window.applyFilters = function() {
        currentRegionFilter = $('#filterRegion').val();
        table.draw();
    };

    // Clear filters
    window.clearFilters = function() {
        $('#filterForm')[0].reset();
        currentRegionFilter = '';
        $('#filterFormContainer').addClass('hidden');
        table.draw();
    };

    // Export dropdown toggle
    $('#exportBtn').on('click', function(e) {
        e.stopPropagation();
        $('#exportDropdown').toggleClass('hidden');
    });

    // Close export dropdown on outside click
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#exportBtn, #exportDropdown').length) {
            $('#exportDropdown').addClass('hidden');
        }
    });

    // Export table function
    window.exportTable = function(type) {
        if (type === 'print') {
            window.print();
        } else if (type === 'excel') {
            window.showToast('Excel export functionality to be implemented', 'info');
        }
        $('#exportDropdown').addClass('hidden');
    };

    // Initialize Columns Dropdown
    function initializeColumnsDropdown() {
        const columnsListContainer = $('#columnsListContainer');
        const columnDefs = table.settings()[0].aoColumns;

        let html = '<div class="column-item">';
        let columnCount = 0;

        columnDefs.forEach((col, index) => {
            // Skip first (#), second (SKU), and last (Actions) columns
            if (index === 0 || index === 1 || index === columnDefs.length - 1) {
                return;
            }

            columnCount++;
            const isVisible = table.column(index).visible();
            const title = col.sTitle || `Column ${index}`;

            html += `
                <div class="column-checkbox">
                    <input
                        type="checkbox"
                        id="col_${index}"
                        ${isVisible ? 'checked' : ''}
                        onchange="window.toggleColumn(${index})"
                    >
                    <label for="col_${index}">${title}</label>
                </div>
            `;
        });

        html += '</div>';
        columnsListContainer.html(html);
        updateVisibleCount();
    }

    // Toggle column visibility
    window.toggleColumn = function(columnIndex) {
        const column = table.column(columnIndex);
        column.visible(!column.visible());
        updateVisibleCount();
    };

    // Update visible count
    function updateVisibleCount() {
        const columnDefs = table.settings()[0].aoColumns;
        let visibleCount = 0;
        let totalCount = 0;

        columnDefs.forEach((col, index) => {
            if (index === 0 || index === 1 || index === columnDefs.length - 1) {
                return;
            }
            totalCount++;
            if (table.column(index).visible()) {
                visibleCount++;
            }
        });

        $('#visibleCount').text(`${visibleCount} out of ${totalCount} visible`);
    }

    // Reset columns to default
    $('#resetColumns').on('click', function() {
        table.columns().visible(true);
        $('#columnsListContainer input[type="checkbox"]').prop('checked', true);
        updateVisibleCount();
    });

    // Toggle columns dropdown
    $('#columnsBtn').on('click', function(e) {
        e.stopPropagation();
        const dropdown = $('#columnsDropdown');
        const chevron = $('#columnsChevron');

        dropdown.toggleClass('hidden');

        if (dropdown.hasClass('hidden')) {
            chevron.removeClass('fa-chevron-up').addClass('fa-chevron-down');
        } else {
            chevron.removeClass('fa-chevron-down').addClass('fa-chevron-up');
        }
    });

    // Close columns dropdown
    $('#closeColumnsBtn, #columnsDropdownClose').on('click', function(e) {
        e.stopPropagation();
        $('#columnsDropdown').addClass('hidden');
        $('#columnsChevron').removeClass('fa-chevron-up').addClass('fa-chevron-down');
    });

    // Close dropdown when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#columnsBtn, #columnsDropdown').length) {
            $('#columnsDropdown').addClass('hidden');
            $('#columnsChevron').removeClass('fa-chevron-up').addClass('fa-chevron-down');
        }
    });

    // Update pagination
    function updatePagination() {
        const info = table.page.info();
        const container = $('#paginationContainer');
        container.empty();

        if (info.pages <= 1) return;

        const nav = $('<nav>').addClass('inline-flex -space-x-px rounded-md shadow-sm');

        const prevBtn = $('<button>')
            .addClass('relative inline-flex items-center px-2 py-2 text-sm font-medium border rounded-l-md')
            .prop('disabled', info.page === 0)
            .html('<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>')
            .on('click', () => info.page > 0 && table.page(info.page - 1).draw('page'));
        nav.append(prevBtn);

        const maxVisiblePages = 5;
        let startPage = Math.max(0, info.page - Math.floor(maxVisiblePages / 2));
        let endPage = Math.min(info.pages - 1, startPage + maxVisiblePages - 1);

        if (endPage - startPage < maxVisiblePages - 1) {
            startPage = Math.max(0, endPage - maxVisiblePages + 1);
        }

        if (startPage > 0) {
            const firstBtn = $('<button>')
                .addClass('relative inline-flex items-center px-4 py-2 text-sm font-medium border')
                .text('1')
                .on('click', () => table.page(0).draw('page'));
            nav.append(firstBtn);

            if (startPage > 1) {
                const ellipsis = $('<span>').addClass('px-4 py-2 text-gray-500 border').text('...');
                nav.append(ellipsis);
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            const btn = $('<button>')
                .addClass('relative inline-flex items-center px-4 py-2 text-sm font-medium border')
                .text(i + 1);

            if (i === info.page) {
                btn.addClass('active');
            } else {
                btn.on('click', () => table.page(i).draw('page'));
            }
            nav.append(btn);
        }

        if (endPage < info.pages - 1) {
            if (endPage < info.pages - 2) {
                const ellipsis = $('<span>').addClass('px-4 py-2 text-gray-500 border').text('...');
                nav.append(ellipsis);
            }
            const lastBtn = $('<button>')
                .addClass('relative inline-flex items-center px-4 py-2 text-sm font-medium border')
                .text(info.pages)
                .on('click', () => table.page(info.pages - 1).draw('page'));
            nav.append(lastBtn);
        }

        const nextBtn = $('<button>')
            .addClass('relative inline-flex items-center px-2 py-2 text-sm font-medium border rounded-r-md')
            .prop('disabled', info.page === info.pages - 1)
            .html('<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>')
            .on('click', () => info.page < info.pages - 1 && table.page(info.page + 1).draw('page'));
        nav.append(nextBtn);

        container.append(nav);
    }

    // Update table info
    function updateTableInfo() {
        const info = table.page.info();
        $('#tableInfo').text(`Showing ${info.start + 1} to ${info.end} of ${info.recordsTotal} entries`);
    }
}
