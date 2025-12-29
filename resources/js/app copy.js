// resources/js/app.js (updated: added product create initialization)

import './bootstrap';
import axios from 'axios';
import Alpine from 'alpinejs';
import './utils/toast.js';  // Import toast utilities to expose window.showToast and handlers globally
window.Alpine = Alpine;
Alpine.start();

// Composables (from your snippet) - expose utility functions if needed
window.composables = {
    handlePaper: (event) => {
        const group = event.currentTarget.parentElement;
        if (group) group.classList.toggle('active');
    },
    handleSlide: (id) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.style.height = el.style.height === '0px' ? el.scrollHeight + 'px' : '0px';
    },
    textShortener: (text, len = 30) => text && text.length > len ? text.substring(0, len) + '...' : text,
};

// Global Interactions (sidebar, dropdowns - always loaded)
function initializeAllInteractions() {
    initNotificationDropdown();
    initAccountDropdown();
    initSidebarToggle();
}

// Notification Dropdown Handler
function initNotificationDropdown() {
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationPanel = document.getElementById('notificationPanel');

    if (!notificationBtn || !notificationPanel) {
        console.warn('Notification elements not found');
        return;
    }

    notificationBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        toggleDropdown(notificationPanel);
    });

    document.addEventListener('click', function (e) {
        if (!notificationBtn.contains(e.target) && !notificationPanel.contains(e.target)) {
            closeDropdown(notificationPanel);
        }
    });
}

// Account Dropdown Handler
function initAccountDropdown() {
    const accountBtn = document.getElementById('accountBtn');
    const accountPanel = document.getElementById('accountPanel');

    if (!accountBtn || !accountPanel) {
        console.warn('Account elements not found');
        return;
    }

    accountBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        toggleDropdown(accountPanel);
    });

    document.addEventListener('click', function (e) {
        if (!accountBtn.contains(e.target) && !accountPanel.contains(e.target)) {
            closeDropdown(accountPanel);
        }
    });
}

// Sidebar Toggle Handler
function initSidebarToggle() {
    const toggleBtn = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebarInner');
    const mainContent = document.getElementById('main-content');
    const toggleIcon = toggleBtn?.querySelector('i');

    if (!toggleBtn || !sidebar || !mainContent) {
        console.warn('Sidebar toggle elements not found');
        return;
    }

    let isSidebarOpen = true;

    toggleBtn.addEventListener('click', function () {
        isSidebarOpen = !isSidebarOpen;

        if (isSidebarOpen) {
            // Show sidebar
            sidebar.classList.remove("-translate-x-full");
            sidebar.classList.add("translate-x-0");
            mainContent.classList.add("ml-[255px]");
            mainContent.classList.remove("ml-0");

            if (toggleIcon) {
                toggleIcon.classList.remove("fa-bars");
                toggleIcon.classList.add("fa-align-left");
            }
        } else {
            // Hide sidebar
            sidebar.classList.remove("translate-x-0");
            sidebar.classList.add("-translate-x-full");
            mainContent.classList.remove("ml-[255px]");
            mainContent.classList.add("ml-0");

            if (toggleIcon) {
                toggleIcon.classList.remove("fa-align-left");
                toggleIcon.classList.add("fa-bars");
            }
        }
    });
}

// Toggle dropdown helper
function toggleDropdown(panel) {
    if (panel.classList.contains('scale-95') || panel.classList.contains('opacity-0')) {
        openDropdown(panel);
    } else {
        closeDropdown(panel);
    }
}

// Open dropdown helper
function openDropdown(panel) {
    panel.classList.remove('scale-95', 'opacity-0', 'pointer-events-none');
    panel.classList.add('scale-100', 'opacity-100', 'pointer-events-auto');
}

// Close dropdown helper
function closeDropdown(panel) {
    panel.classList.remove('scale-100', 'opacity-100', 'pointer-events-auto');
    panel.classList.add('scale-95', 'opacity-0', 'pointer-events-none');
}

// Language Management (Conditional: Only if modal/form elements exist and routes available)
function initializeLanguageInteractions() {
    if (typeof window.LangRoutes === 'undefined') {
        console.warn('Language routes not loaded; skipping init.');
        return;
    }

    const languageForm = document.getElementById('languageForm');
    if (languageForm) {
        console.log('Initializing language form handler');  // Debug
        languageForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            console.log('Form submitted to:', this.action);  // Debug
            clearLanguageErrors();

            const formData = new FormData(this);
            try {
                const response = await fetch(this.action, {
                    method: this.method,
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                console.log('Response:', data);  // Debug

                if (response.ok && data.success) {
                    window.showToast(data.message || 'Language saved successfully!', 'success');  // Use global showToast
                    closeLanguageModal();
                    setTimeout(() => {
                        location.reload();
                    }, 4500);
                } else if (data.errors) {
                    Object.keys(data.errors).forEach(key => {
                        const messages = data.errors[key];
                        if (messages && messages.length > 0) {
                            showLanguageError(key, messages[0]);
                        }
                    });
                    console.error('Validation errors:', data.errors);  // Debug
                } else {
                    window.showToast(data.message || 'An error occurred.', 'error');  // Use global showToast
                }
            } catch (err) {
                console.error('Fetch error:', err);  // Debug
                window.showToast('An error occurred. Please try again.', 'error');  // Use global showToast
            }
        });
    } else {
        console.warn('Language form not found');  // Debug
    }
}

// Permissions Management (Conditional: Only if modal/form elements exist and routes available)
function initializePermissionsInteractions() {
    if (typeof window.PermRoutes === 'undefined') {
        console.warn('Permissions routes not loaded; skipping init.');
        return;
    }

    const permissionForm = document.getElementById('permissionForm');
    if (permissionForm) {
        console.log('Initializing permissions form handler');  // Debug
        permissionForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            console.log('Form submitted to:', this.action);  // Debug
            clearPermissionsErrors();

            const formData = new FormData(this);
            try {
                const response = await fetch(this.action, {
                    method: this.method,
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                console.log('Response:', data);  // Debug

                if (response.ok && data.success) {
                    window.showToast(data.message || 'Permission saved successfully!', 'success');  // Use global showToast
                    closePermissionsModal();
                    setTimeout(() => {
                        location.reload();
                    }, 4500);
                } else if (data.errors) {
                    Object.keys(data.errors).forEach(key => {
                        const messages = data.errors[key];
                        if (messages && messages.length > 0) {
                            showPermissionsError(key, messages[0]);
                        }
                    });
                    console.error('Validation errors:', data.errors);  // Debug
                } else {
                    window.showToast(data.message || 'An error occurred.', 'error');  // Use global showToast
                }
            } catch (err) {
                console.error('Fetch error:', err);  // Debug
                window.showToast('An error occurred. Please try again.', 'error');  // Use global showToast
            }
        });
    } else {
        console.warn('Permissions form not found');  // Debug
    }
}

// Roles Management (Conditional: Only if modal/form elements exist and routes available)
function initializeRolesInteractions() {
    if (typeof window.RolesRoutes === 'undefined') {
        console.warn('Roles routes not loaded; skipping init.');
        return;
    }

    const roleForm = document.getElementById('roleForm');
    if (roleForm) {
        console.log('Initializing roles form handler');  // Debug
        roleForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            console.log('Form submitted to:', this.action);  // Debug

            const formData = new FormData(this);
            try {
                const response = await fetch(this.action, {
                    method: this.method,
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                console.log('Response:', data);  // Debug

                if (response.ok && data.success) {
                    window.showToast(data.message || 'Role saved successfully!', 'success');  // Use global showToast
                    closeRoleModal();
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else if (data.errors) {
                    // Handle validation errors (show first for simplicity)
                    const firstErrorKey = Object.keys(data.errors)[0];
                    const firstError = data.errors[firstErrorKey][0];
                    window.showToast(firstError, 'error');
                    console.error('Validation errors:', data.errors);  // Debug
                } else {
                    window.showToast(data.message || 'An error occurred.', 'error');  // Use global showToast
                }
            } catch (err) {
                console.error('Fetch error:', err);  // Debug
                window.showToast('An error occurred. Please try again.', 'error');  // Use global showToast
            }
        });
    } else {
        console.warn('Roles form not found');  // Debug
    }
}

// Stores Management (Conditional: Only if modal/form elements exist and routes available)
function initializeStoresInteractions() {
    if (typeof window.StoresRoutes === 'undefined') {
        console.warn('Stores routes not loaded; skipping init.');
        return;
    }

    const storeForm = document.getElementById('storeForm');
    if (storeForm) {
        console.log('Initializing stores form handler');  // Debug
        // Custom onError for showing errors in modal
        const onError = (errors) => {
            Object.keys(errors).forEach(key => {
                const messages = errors[key];
                if (messages && messages.length > 0) {
                    showStoreError(key, messages[0]);
                }
            });
        };
        // Use handleAjaxForm with custom onError
        window.handleAjaxForm('#storeForm', null, onError);
    } else {
        console.warn('Stores form not found');  // Debug
    }
}

// Role Permissions Interactions (Conditional: Checkboxes and Form)
function initializeRolePermissionsInteractions() {
    // Checkboxes logic
    const selectAll = document.getElementById('selectAll');
    if (selectAll) {
        console.log('Initializing role permissions checkboxes');  // Debug
        const actionCheckboxes = document.querySelectorAll('.action-checkbox');
        const rowCheckalls = document.querySelectorAll('.checkAllRow');

        function updateRowCheckall(rowId) {
            const rowCheckboxes = document.querySelectorAll(`.action-checkbox[data-permission-id="${rowId}"]`);
            const rowCb = document.querySelector(`.checkAllRow[data-row="${rowId}"]`);
            if (!rowCb) return;
            const allChecked = Array.from(rowCheckboxes).every(cb => cb.checked);
            rowCb.checked = allChecked;
        }

        // Initial update for row checkalls
        rowCheckalls.forEach(function (rowCb) {
            const rowId = rowCb.dataset.row;
            updateRowCheckall(rowId);
        });

        // Select All functionality
        selectAll.addEventListener('change', function () {
            const checked = this.checked;
            actionCheckboxes.forEach(function (cb) {
                cb.checked = checked;
            });
            rowCheckalls.forEach(function (rowCb) {
                rowCb.checked = checked;
            });
        });

        // Row Check All functionality
        rowCheckalls.forEach(function (rowCb) {
            rowCb.addEventListener('change', function () {
                const rowId = this.dataset.row;
                const checked = this.checked;
                const rowCheckboxes = document.querySelectorAll(`.action-checkbox[data-permission-id="${rowId}"]`);
                rowCheckboxes.forEach(function (cb) {
                    cb.checked = checked;
                });
                // No need to call updateRowCheckall here as all are now uniform
            });
        });

        // Individual action checkbox changes update row checkall
        actionCheckboxes.forEach(function (cb) {
            cb.addEventListener('change', function () {
                const rowId = this.dataset.permissionId;
                updateRowCheckall(rowId);
            });
        });
    }

    // Form AJAX handler
    const permissionsForm = document.getElementById('rolePermissionsForm');
    if (permissionsForm) {
        console.log('Initializing role permissions form handler');  // Debug
        window.handleAjaxForm('#rolePermissionsForm');
    } else {
        console.warn('Role permissions form not found');  // Debug
    }
}

// Users Management (Conditional: Only if modal elements exist)
function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
}

function initializeUsersInteractions() {
    const userModal = document.getElementById('userModal');
    if (!userModal) return;

    const userConfig = document.getElementById('users-config');
    if (!userConfig) return;

    const storeRoute = userConfig.dataset.storeRoute;
    const updateRoute = userConfig.dataset.updateRoute;
    const destroyRoute = userConfig.dataset.destroyRoute;
    const canUpdate = userConfig.dataset.canUpdate === 'true';
    const canDelete = userConfig.dataset.canDelete === 'true';

    // clearErrors
    function clearErrors() {
        const errorDivs = document.querySelectorAll('#userModal .error-message');
        errorDivs.forEach(div => {
            div.innerHTML = '';
            div.classList.remove('text-red-600', 'text-sm', 'mt-2', 'flex', 'items-center');
        });
        const inputs = document.querySelectorAll('#userModal input, #userModal select');
        inputs.forEach(input => {
            input.classList.remove('border-red-500');
        });
    }

    // showError
    function showError(field, message) {
        const errorDiv = document.getElementById(`error-${field}`);
        if (errorDiv) {
            errorDiv.innerHTML = `<p class="text-red-600 text-sm mt-2 flex items-center"><i class="fa-solid fa-circle-exclamation mr-2"></i>${message}</p>`;
            errorDiv.classList.add('text-red-600', 'text-sm', 'mt-2', 'flex', 'items-center');
        }
        const input = document.getElementById(field);
        if (input) {
            input.classList.add('border-red-500');
        }
    }

    // updateTableRow
    function updateTableRow(user) {
        const row = document.querySelector(`tr[data-user-id="${user.id}"]`);
        if (row) {
            row.querySelector('.user-name').textContent = user.name;
            row.querySelector('.user-email').textContent = user.email;
            row.querySelector('.user-role').textContent = user.role ? user.role.name : 'No Role';
        }
    }

    // appendNewRow
    function appendNewRow(user, currentPageItems) {
        const tbody = document.querySelector('tbody');
        const emptyRow = tbody.querySelector('td[colspan="5"]');
        if (emptyRow) {
            emptyRow.parentElement.remove();
        }
        const newRow = document.createElement('tr');
        newRow.className = 'hover:bg-gray-50 transition-colors';
        newRow.setAttribute('data-user-id', user.id);

        let actionsHtml = '<div class="flex justify-center gap-2">';
        if (canUpdate) {
            actionsHtml += `<button onclick="editUser(${JSON.stringify(user)})" class="action-btn-edit" title="Edit"><i class="far fa-edit text-sm"></i></button>`;
        }
        if (canDelete) {
            const isSuperAdmin = user.role && user.role.name.toLowerCase() === 'super admin';
            if (!isSuperAdmin) {
                const escapedName = user.name.replace(/'/g, "\\'");
                actionsHtml += `<form action="${destroyRoute.replace(':id', user.id)}" method="POST" class="inline-block delete-form" data-user-id="${user.id}"><input type="hidden" name="_token" value="${getCsrfToken()}"><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="ajax" value="1"><button type="submit" class="action-btn-delete" title="Delete" onclick="return confirmDelete(event, '${escapedName}')"><i class="fas fa-trash text-sm"></i></button></form>`;
            } else {
                actionsHtml += `<span class="text-gray-400 cursor-not-allowed" title="Super admin cannot be deleted"><i class="fas fa-ban text-sm"></i></span>`;
            }
        }
        actionsHtml += '</div>';

        newRow.innerHTML = `
            <td class="px-4 py-3 text-sm text-gray-700 user-index">${currentPageItems + 1}</td>
            <td class="px-4 py-3 text-sm text-gray-700 user-name">${user.name}</td>
            <td class="px-4 py-3 text-sm text-gray-700 user-email">${user.email}</td>
            <td class="px-4 py-3 text-sm text-gray-700 user-role">${user.role ? user.role.name : 'No Role'}</td>
            <td class="px-4 py-3 text-center text-sm">${actionsHtml}</td>
        `;
        tbody.appendChild(newRow);
    }

    // removeRow
    function removeRow(userId) {
        const row = document.querySelector(`tr[data-user-id="${userId}"]`);
        if (row) {
            row.remove();
            const tbody = document.querySelector('tbody');
            if (tbody.children.length === 0) {
                const emptyRow = document.createElement('tr');
                emptyRow.innerHTML = `
                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                        <div class="flex flex-col items-center justify-center">
                            <i class="fas fa-users text-5xl text-gray-300 mb-3"></i>
                            <p class="text-gray-500 text-sm">No users found.</p>
                        </div>
                    </td>
                `;
                tbody.appendChild(emptyRow);
            }
        }
    }

    // openAddModal
    function openAddModal() {
        clearErrors();
        document.getElementById('modalTitle').innerText = 'Add New User';
        document.getElementById('userForm').action = storeRoute;
        document.getElementById('formMethod').value = 'POST';
        document.getElementById('name').value = '';
        document.getElementById('email').value = '';
        document.getElementById('role_id').value = '';
        document.getElementById('password').value = '';
        document.getElementById('password_confirmation').value = '';
        document.getElementById('userModal').classList.remove('hidden');
    }

    // editUser (exposed globally for onclick)
    window.editUser = function (user) {
        clearErrors();
        document.getElementById('modalTitle').innerText = 'Edit User';
        document.getElementById('userForm').action = updateRoute.replace(':id', user.id);
        document.getElementById('formMethod').value = 'PUT';
        document.getElementById('name').value = user.name;
        document.getElementById('email').value = user.email;
        document.getElementById('role_id').value = user.role_id || '';
        document.getElementById('password').value = '';
        document.getElementById('password_confirmation').value = '';
        document.getElementById('userModal').classList.remove('hidden');
    };

    // closeModal
    function closeModal() {
        document.getElementById('userModal').classList.add('hidden');
    }

    // confirmDelete (exposed globally for onclick)
    window.confirmDelete = function (event, userName) {
        event.preventDefault();
        event.stopPropagation();
        if (confirm(`Are you sure you want to delete the user "${userName}"? This action cannot be undone.`)) {
            const form = event.target.closest('form');
            const userId = form.dataset.userId;
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalIcon = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin text-sm"></i>';
            submitBtn.disabled = true;
            const formData = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.showToast(data.message, 'success');
                        removeRow(userId);
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    } else {
                        window.showToast(data.message || 'Error deleting user.', 'error');
                    }
                })
                .catch(err => {
                    window.showToast('Error deleting user.', 'error');
                })
                .finally(() => {
                    submitBtn.innerHTML = originalIcon;
                    submitBtn.disabled = false;
                });
        }
        return false;
    };

    // Form submission handler
    const userForm = document.getElementById('userForm');
    if (userForm) {
        userForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearErrors();

            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i><span>Saving...</span>';
            submitBtn.disabled = true;

            const formData = new FormData(this);
            const isUpdate = document.getElementById('formMethod').value === 'PUT';
            try {
                const response = await fetch(this.action, {
                    method: this.method,
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    window.showToast(data.message, 'success');
                    closeModal();
                    if (data.user) {
                        const currentPageItems = document.querySelectorAll('tbody tr[data-user-id]').length;
                        if (isUpdate) {
                            updateTableRow(data.user);
                        } else {
                            appendNewRow(data.user, currentPageItems);
                        }
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    } else {
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    }
                } else if (data.errors) {
                    Object.keys(data.errors).forEach(key => {
                        const messages = data.errors[key];
                        if (messages && messages.length > 0) {
                            showError(key, messages[0]);
                        }
                    });
                } else {
                    window.showToast(data.message || 'An error occurred.', 'error');
                }
            } catch (err) {
                console.error('User form submission error:', err);
                window.showToast('An error occurred. Please try again.', 'error');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    }

    // Expose functions to window for onclick handlers
    window.openAddModal = openAddModal;
    window.closeModal = closeModal;
}

// Products Page Interactions (Conditional: Only if #productsTable exists)
function initializeProductsInteractions() {
    const tableEl = document.getElementById('productsTable');
    if (!tableEl) return;

    // Check if jQuery is loaded
    if (typeof $ === 'undefined') {
        console.error('jQuery is not loaded. DataTable cannot initialize.');
        // Optionally, dynamically load jQuery
        const script = document.createElement('script');
        script.src = 'https://code.jquery.com/jquery-3.6.0.min.js';
        script.onload = () => {
            console.log('jQuery loaded dynamically');
            loadDataTables();
        };
        script.onerror = () => console.error('Failed to load jQuery dynamically');
        document.head.appendChild(script);
        return;
    }

    const configEl = document.getElementById('productsConfig');
    if (!configEl) {
        console.warn('Products config not found');
        return;
    }

    const attributes = JSON.parse(configEl.dataset.attributes);
    const datatableUrl = configEl.dataset.datatableUrl;

    console.log('Products page detected. Attributes:', attributes);
    console.log('DataTable URL:', datatableUrl);

    // Build columns dynamically
    let columns = [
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
        }
    ];

    attributes.forEach(attr => {
        columns.push({
            data: 'attribute_' + attr.id,
            name: attr.code,
            orderable: false,
            title: attr.frontend_label
        });
    });

    columns.push({
        data: 'actions',
        orderable: false,
        searchable: false,
        className: 'text-center',
        width: '120px',
        title: 'Action'
    });

    let table;
    let currentRegionFilter = '';
    let searchTimeout;

    // Function to load DataTables if not loaded
    function loadDataTables() {
        if (typeof $.fn.DataTable === 'undefined') {
            console.error('DataTables is not loaded.');
            const dtScript = document.createElement('script');
            dtScript.src = 'https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js';
            dtScript.onload = initializeDataTable;
            dtScript.onerror = () => console.error('Failed to load DataTables dynamically');
            document.head.appendChild(dtScript);
        } else {
            initializeDataTable();
        }
    }

    // Initialize DataTable
    function initializeDataTable() {
        console.log('Initializing DataTable...');
        table = $(tableEl).DataTable({
            processing: true,
            serverSide: true,
            searching: true,
            dom: 'rt',
            deferRender: true,
            ajax: {
                url: datatableUrl,
                type: 'GET',
                data: function (d) {
                    d.region_id = currentRegionFilter;
                    d.search_by = $('#filterSku').val() || '';
                },
                error: function (xhr, error, code) {
                    console.error('DataTable AJAX error:', { xhr, error, code });
                    console.error('Response:', xhr.responseText);
                    alert('Failed to load products. Please check console for details.');
                }
            },
            columns: columns,
            columnDefs: [
                {
                    targets: 0,
                    visible: true,
                    orderable: false
                }, // #
                {
                    targets: 1,
                    visible: true
                }, // SKU
                {
                    targets: -1,
                    visible: true,
                    orderable: false
                } // Actions
            ],
            pageLength: 100,
            order: [
                [1, 'asc']
            ],
            language: {
                processing: '<i class="fas fa-spinner fa-spin text-[#01be5f] text-2xl"></i><br/>Loading...',
                emptyTable: 'No products found',
                zeroRecords: 'No matching products found'
            },
            drawCallback: function (settings) {
                console.log('DataTable draw callback:', settings.json);
                updatePagination();
                updateTableInfo();
            }
        });

        console.log('DataTable initialized successfully');

        // Rest of the event handlers...
        initializeColumnsDropdown();

        $('#perPage').on('change', function () {
            table.page.len(parseInt(this.value)).draw();
        });

        $('#filterSku').on('keyup', function () {
            clearTimeout(searchTimeout);
            const searchValue = this.value;
            searchTimeout = setTimeout(() => {
                table.draw();
            }, 500);
        });

        $('#filterBtn').on('click', function () {
            $('#filterFormContainer').toggleClass('hidden');
        });

        $('#applyFilterBtn').on('click', function () {
            currentRegionFilter = $('#filterRegion').val();
            table.draw();
        });

        $('#clearFilterBtn').on('click', function () {
            $('#filterForm')[0].reset();
            currentRegionFilter = '';
            $('#filterFormContainer').addClass('hidden');
            table.draw();
        });

        $('#exportBtn').on('click', function (e) {
            e.stopPropagation();
            $('#exportDropdown').toggleClass('hidden');
        });

        $('#exportPrint').on('click', function () {
            printTable();
        });

        $('#exportExcel').on('click', function () {
            exportTable('excel');
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('#exportBtn, #exportDropdown').length) {
                $('#exportDropdown').addClass('hidden');
            }
        });

        $('#columnsBtn').on('click', function (e) {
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

        $('#closeColumnsBtn, #columnsDropdownClose').on('click', function (e) {
            e.stopPropagation();
            $('#columnsDropdown').addClass('hidden');
            $('#columnsChevron').removeClass('fa-chevron-up').addClass('fa-chevron-down');
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('#columnsBtn, #columnsDropdown').length) {
                $('#columnsDropdown').addClass('hidden');
                $('#columnsChevron').removeClass('fa-chevron-up').addClass('fa-chevron-down');
            }
        });

        $('#resetColumns').on('click', function () {
            table.columns().visible(true);
            $('#columnsListContainer .col-toggle').prop('checked', true);
            updateVisibleCount();
        });
    }

    // Export function
    // function exportTable(type) {
    //     if (type === 'print') {
    //         // Get current table data (visible columns only)
    //         const tableData = table.rows({ page: 'current' }).data().toArray();
    //         const columnsInfo = table.settings()[0].aoColumns;

    //         // Build clean table HTML
    //         let tableHtml = '<table style="width:100%; border-collapse:collapse;">';

    //         // Header row (only visible columns)
    //         tableHtml += '<thead><tr>';
    //         columnsInfo.forEach((col, index) => {
    //             if (table.column(index).visible() && index !== columnsInfo.length - 1) { // Skip Actions column
    //                 const title = col.sTitle || '';
    //                 tableHtml += `<th style="border:1px solid #ddd; padding:8px; background:#f5f5f5; font-weight:bold;">${title}</th>`;
    //             }
    //         });
    //         tableHtml += '</tr></thead><tbody>';

    //         // Data rows
    //         tableData.forEach(rowData => {
    //             tableHtml += '<tr>';
    //             columnsInfo.forEach((col, index) => {
    //                 if (table.column(index).visible() && index !== columnsInfo.length - 1) { // Skip Actions
    //                     const colName = col.mData || '';
    //                     let value = '';

    //                     if (typeof rowData === 'object' && rowData !== null) {
    //                         if (colName === 'DT_RowIndex') {
    //                             value = rowData.DT_RowIndex || '';
    //                         } else if (colName === 'sku') {
    //                             value = rowData.sku || '';
    //                         } else if (colName.startsWith('attribute_')) {
    //                             value = rowData[colName] || '';
    //                         } else {
    //                             value = rowData[colName] || '';
    //                         }
    //                     }

    //                     // Remove HTML tags for printing
    //                     const plainText = value.toString().replace(/<[^>]*>/g, '');
    //                     tableHtml += `<td style="border:1px solid #ddd; padding:8px;">${plainText}</td>`;
    //                 }
    //             });
    //             tableHtml += '</tr>';
    //         });

    //         tableHtml += '</tbody></table>';

    //         // Create a clean print container
    //         const printContainer = document.createElement('div');
    //         printContainer.id = 'printContainer';
    //         printContainer.innerHTML = `
    //         <div style="margin-bottom: 20px; text-align: center;">
    //             <h2 style="margin: 0;">Products Report</h2>
    //             <p style="margin: 5px 0; color: #666;">Generated on ${new Date().toLocaleDateString()}</p>
    //         </div>
    //         ${tableHtml}
    //         <div style="margin-top: 20px; text-align: center; color: #666; font-size: 0.9em;">
    //             Page 1 of 1
    //         </div>
    //     `;

    //         // Clear previous print clone
    //         const printCloneEl = document.getElementById('printTableClone');
    //         if (printCloneEl) {
    //             printCloneEl.innerHTML = '';
    //             printCloneEl.appendChild(printContainer);
    //         } else {
    //             // Create if doesn't exist
    //             const newPrintClone = document.createElement('div');
    //             newPrintClone.id = 'printTableClone';
    //             newPrintClone.style.cssText = 'position: absolute; left: -9999px; top: 0; width: 100%;';
    //             newPrintClone.appendChild(printContainer);
    //             document.body.appendChild(newPrintClone);
    //         }

    //         // Add a small delay to ensure DOM is updated
    //         setTimeout(() => {
    //             window.print();

    //             // Clean up after printing
    //             setTimeout(() => {
    //                 const clone = document.getElementById('printTableClone');
    //                 if (clone) {
    //                     clone.innerHTML = '';
    //                 }
    //             }, 1000);
    //         }, 500);

    //     } else if (type === 'excel') {
    //         // Existing Excel export code...
    //         const exportUrl = $('#productsConfig').data('export-url');
    //         if (!exportUrl) {
    //             alert('Export URL not found. Please refresh the page.');
    //             return;
    //         }

    //         const regionId = $('#filterRegion').val() || '';
    //         const skuSearch = $('#filterSku').val() || '';

    //         let url = exportUrl;
    //         const params = new URLSearchParams();
    //         if (regionId) params.append('region_id', regionId);
    //         if (skuSearch) params.append('search_by', skuSearch);
    //         if (params.toString()) {
    //             url += (url.includes('?') ? '&' : '?') + params.toString();
    //         }

    //         window.open(url, '_blank');
    //     }

    //     $('#exportDropdown').addClass('hidden');
    // }

    function printTable() {
        // Get the table data from DataTables
        const tableData = table.rows({ page: 'all' }).data().toArray(); // Use 'current' for current page only
        const columnsInfo = table.settings()[0].aoColumns;

        // Build clean HTML
        let html = `
    <!DOCTYPE html>
    <html>
    <head>
        <title>Products Report - ${new Date().toLocaleDateString()}</title>
        <style>
            @page {
                size: landscape;
                margin: 15mm;
            }
            body {
                font-family: 'Arial', sans-serif;
                margin: 0;
                padding: 0;
            }
            .print-header {
                text-align: center;
                margin-bottom: 20px;
                padding-bottom: 15px;
                border-bottom: 2px solid #333;
            }
            .print-header h1 {
                margin: 0;
                font-size: 24px;
                color: #333;
            }
            .print-header .subtitle {
                margin: 5px 0;
                color: #666;
                font-size: 14px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                font-size: 10pt;
                table-layout: fixed;
                page-break-inside: auto;
            }
            th {
                background-color: #f8f9fa !important;
                color: #333 !important;
                font-weight: bold;
                border: 1px solid #dee2e6;
                padding: 8px;
                text-align: left;
                vertical-align: middle;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            td {
                border: 1px solid #dee2e6;
                padding: 8px;
                text-align: left;
                vertical-align: top;
                word-wrap: break-word;
            }
            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
            .page-break {
                page-break-before: always;
            }
            .footer {
                margin-top: 20px;
                text-align: center;
                font-size: 11px;
                color: #666;
                padding-top: 10px;
                border-top: 1px solid #ddd;
            }
            @media print {
                body {
                    margin: 0;
                    padding: 0;
                }
                .no-print {
                    display: none !important;
                }
                table {
                    page-break-inside: auto;
                }
                tr {
                    page-break-inside: avoid;
                    page-break-after: auto;
                }
                thead {
                    display: table-header-group;
                }
                tfoot {
                    display: table-footer-group;
                }
            }
        </style>
    </head>
    <body>
        <div class="print-header">
            <h1>Products Report</h1>
            <div class="subtitle">
                Generated on ${new Date().toLocaleDateString()} ${new Date().toLocaleTimeString()}
                ${$('#filterRegion option:selected').text() ? ' | Region: ' + $('#filterRegion option:selected').text() : ''}
                ${$('#filterSku').val() ? ' | SKU Search: ' + $('#filterSku').val() : ''}
            </div>
        </div>
        <table>
            <thead>
                <tr>
    `;

        // Add headers (skip # and Actions columns)
        columnsInfo.forEach((col, index) => {
            if (table.column(index).visible() &&
                index !== 0 && // Skip # column
                index !== columnsInfo.length - 1) { // Skip Actions column
                const title = col.sTitle || '';
                html += `<th>${title}</th>`;
            }
        });

        html += `
                </tr>
            </thead>
            <tbody>
    `;

        // Add data rows
        tableData.forEach((rowData, rowIndex) => {
            html += '<tr>';
            columnsInfo.forEach((col, index) => {
                if (table.column(index).visible() &&
                    index !== 0 && // Skip # column
                    index !== columnsInfo.length - 1) { // Skip Actions column

                    let value = '';
                    const colName = col.mData || '';

                    if (colName === 'DT_RowIndex') {
                        value = rowIndex + 1;
                    } else if (colName === 'sku') {
                        value = rowData.sku || '';
                    } else if (colName.startsWith('attribute_')) {
                        value = rowData[colName] || '';
                    } else {
                        value = rowData[colName] || '';
                    }

                    // Remove HTML tags and decode HTML entities
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = value;
                    const plainText = tempDiv.textContent || tempDiv.innerText || '';

                    html += `<td>${plainText}</td>`;
                }
            });
            html += '</tr>';
        });

        html += `
            </tbody>
        </table>
        <div class="footer">
            Page 1 of 1 | Total Records: ${tableData.length}
        </div>
    </body>
    </html>
    `;

        // Create a temporary iframe for printing
        const iframe = document.createElement('iframe');
        iframe.style.position = 'absolute';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = 'none';
        iframe.style.left = '-9999px';
        iframe.name = 'printFrame';
        document.body.appendChild(iframe);

        // Write content to iframe
        const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
        iframeDoc.open();
        iframeDoc.write(html);
        iframeDoc.close();

        // Wait for content to load
        iframe.onload = function () {
            const iframeWindow = iframe.contentWindow || iframe.contentDocument.defaultView;

            // Trigger print
            iframeWindow.focus();
            iframeWindow.print();

            // Clean up after print dialog closes
            if (iframeWindow.matchMedia) {
                const mediaQueryList = iframeWindow.matchMedia('print');

                // For modern browsers
                mediaQueryList.addListener(function (mql) {
                    if (!mql.matches) {
                        // Print dialog closed
                        setTimeout(() => {
                            document.body.removeChild(iframe);
                        }, 1000);
                    }
                });
            }

            // Fallback for older browsers
            setTimeout(() => {
                document.body.removeChild(iframe);
            }, 5000); // Remove after 5 seconds regardless
        };

        $('#exportDropdown').addClass('hidden');
    }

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
                <div class="column-checkbox py-2">
                    <input
                        type="checkbox"
                        class="col-toggle"
                        data-index="${index}"
                        ${isVisible ? 'checked' : ''}
                    >
                    <label class="ml-2 text-sm text-gray-700">${title}</label>
                </div>
            `;
        });

        html += '</div>';
        columnsListContainer.html(html);

        // Bind change events
        $('#columnsListContainer .col-toggle').off('change.colToggle').on('change.colToggle', function () {
            const index = $(this).data('index');
            toggleColumn(index);
        });

        updateVisibleCount();
    }

    // Toggle column visibility
    function toggleColumn(columnIndex) {
        const column = table.column(columnIndex);
        column.visible(!column.visible());
        updateVisibleCount();
    }

    // Update visible count
    function updateVisibleCount() {
        const columnDefs = table.settings()[0].aoColumns;
        let visibleCount = 0;
        let totalCount = 0;

        columnDefs.forEach((col, index) => {
            // Skip first (#), second (SKU), and last (Actions) columns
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

    // Update custom pagination
    function updatePagination() {
        const info = table.page.info();
        const container = $('#paginationContainer');
        container.empty();

        if (info.pages <= 1) return;

        const nav = $('<nav>').addClass('inline-flex -space-x-px rounded-md shadow-sm');

        const prevBtn = $('<button>')
            .addClass('relative inline-flex items-center px-2 py-2 text-sm font-medium border rounded-l-md')
            .prop('disabled', info.page === 0)
            .html(
                '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>'
            )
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
                btn.addClass('z-10 bg-[#01be5f] text-white border-[#01be5f]');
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
            .html(
                '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>'
            )
            .on('click', () => info.page < info.pages - 1 && table.page(info.page + 1).draw('page'));
        nav.append(nextBtn);

        container.append(nav);
    }

    // Update table info
    function updateTableInfo() {
        const info = table.page.info();
        $('#tableInfo').text(`Showing ${info.start + 1} to ${Math.min(info.end, info.recordsTotal)} of ${info.recordsTotal} entries`);
    }

    // Start the initialization
    loadDataTables();
}

// Product Create Interactions (Conditional: Only if #productForm exists)
function initializeProductCreate() {
    const productForm = document.getElementById('productForm');
    if (!productForm) return;

    const hasQuill = document.querySelector('.quill-textarea');
    if (!hasQuill) {
        // No Quill needed, just init form handlers
        initializeProductFormHandlers();
        return;
    }

    // Dynamically load Quill CSS if not present
    if (!document.querySelector('#quill-css')) {
        const link = document.createElement('link');
        link.id = 'quill-css';
        link.rel = 'stylesheet';
        link.href = 'https://cdn.quilljs.com/1.3.6/quill.snow.css';
        document.head.appendChild(link);
    }

    // Dynamically load Quill JS if not present
    if (typeof Quill === 'undefined') {
        const script = document.createElement('script');
        script.id = 'quill-js';
        script.src = 'https://cdn.quilljs.com/1.3.6/quill.js';
        script.onload = () => {
            console.log('Quill loaded successfully:', Quill.version);
            initializeQuillEditors();
            initializeProductFormHandlers();
        };
        script.onerror = () => console.error('Failed to load Quill JS');
        document.head.appendChild(script);
    } else {
        console.log('Quill already loaded:', Quill.version);
        initializeQuillEditors();
        initializeProductFormHandlers();
    }

    // Dynamically add styles if not present
    if (!document.querySelector('#product-create-styles')) {
        const style = document.createElement('style');
        style.id = 'product-create-styles';
        style.textContent = `
            /* Editor wrapper styling - FULLY ROUNDED BORDERS */
            .editor-wrapper {
                border: 1px solid #d1d5db;
                border-radius: 0.5rem !important;
                background-color: white;
                overflow: hidden;
            }

            /* Quill container */
            .editor-wrapper .ql-toolbar.ql-snow {
                border: none;
                border-bottom: 1px solid #d1d5db;
                background-color: #f9fafb;
                padding: 8px;
                border-top-left-radius: 0.5rem !important;
                border-top-right-radius: 0.5rem !important;
            }

            .editor-wrapper .ql-container.ql-snow {
                border: none;
                font-family: 'Inter', sans-serif;
                font-size: 14px;
                min-height: 200px !important;
                height: 200px !important;
                border-bottom-left-radius: 0.5rem !important;
                border-bottom-right-radius: 0.5rem !important;
            }

            .editor-wrapper .ql-editor {
                min-height: 200px !important;
                height: 200px !important;
                max-height: 200px !important;
                overflow-y: auto !important;
                padding: 12px 15px;
                line-height: 1.6;
            }

            .editor-wrapper .ql-editor.ql-blank::before {
                color: #9ca3af;
                font-style: normal;
                font-family: 'Inter', sans-serif;
                left: 15px;
            }

            /* Make sure the editor container itself has height */
            .ql-container {
                min-height: 200px !important;
                height: 200px !important;
            }

            /* Hide textarea completely */
            textarea.quill-textarea {
                display: none !important;
                visibility: hidden !important;
                position: absolute !important;
                left: -9999px !important;
                width: 1px !important;
                height: 1px !important;
                opacity: 0 !important;
                pointer-events: none !important;
            }

            /* Readonly input styling */
            input[readonly] {
                background-color: #f9fafb;
                color: #6b7280;
                cursor: not-allowed;
            }

            /* Disabled Quill editor */
            .editor-wrapper.disabled {
                opacity: 0.6;
                pointer-events: none;
                background-color: #f9fafb;
            }

            .editor-wrapper.disabled .ql-toolbar {
                background-color: #e5e7eb;
            }

            .editor-wrapper.disabled .ql-editor {
                background-color: #f9fafb;
                cursor: not-allowed;
            }

            /* Fix Quill toolbar button sizing */
            .ql-toolbar.ql-snow .ql-formats {
                margin-right: 15px;
            }

            .ql-toolbar.ql-snow button {
                width: 28px;
                height: 24px;
                padding: 3px 5px;
            }

            .ql-toolbar.ql-snow button svg {
                width: 18px;
                height: 18px;
            }

            /* Ensure Quill icons display properly */
            .ql-snow .ql-stroke {
                stroke: #444;
                stroke-width: 2;
                stroke-linecap: round;
                stroke-linejoin: round;
                fill: none;
            }

            .ql-snow .ql-fill {
                fill: #444;
            }

            .ql-snow .ql-picker-label {
                color: #444;
            }

            /* Important: Ensure Quill container has proper dimensions */
            .quill-editor-content {
                height: 100% !important;
            }

            /* Override any inline styles from Quill */
            .ql-container,
            .ql-editor {
                height: 200px !important;
                min-height: 200px !important;
            }

            .ql-editor p,
            .ql-editor div,
            .ql-editor ul,
            .ql-editor ol {
                margin-bottom: 0.5em;
            }
        `;
        document.head.appendChild(style);
    }
}

function initializeQuillEditors() {
    console.log('Initializing Quill editors...');

    const textareas = document.querySelectorAll('textarea.quill-textarea');
    console.log(`Found ${textareas.length} text attributes`);

    window.quillEditors = []; // Store editors globally

    textareas.forEach((textarea) => {
        const attrId = textarea.id.replace('textarea-', '');
        const editorContainer = document.getElementById(`quill-editor-${attrId}`);
        const wrapper = document.getElementById(`editor-wrapper-${attrId}`);

        if (!editorContainer) {
            console.error(`Editor container not found for attribute ${attrId}`);
            return;
        }

        console.log(`Initializing Quill for attribute ${attrId}`);

        try {
            const quill = new Quill(editorContainer, {
                theme: 'snow',
                placeholder: 'Insert content here ...',
                modules: {
                    toolbar: [
                        ['bold', 'italic', 'underline', 'strike'],
                        [{
                            'size': ['small', false, 'large', 'huge']
                        }],
                        [{
                            'header': [1, 2, 3, 4, 5, 6, false]
                        }],
                        [{
                            'color': []
                        }, {
                            'background': []
                        }],
                        [{
                            'font': []
                        }],
                        [{
                            'align': []
                        }],
                        ['blockquote', 'code-block', 'link', 'image', 'video'],
                        [{
                            'list': 'ordered'
                        }, {
                            'list': 'bullet'
                        }, {
                            'indent': '-1'
                        }, {
                            'indent': '+1'
                        }],
                        [{
                            'direction': 'rtl'
                        }],
                        [{
                            'script': 'sub'
                        }, {
                            'script': 'super'
                        }],
                        ['clean']
                    ]
                }
            });

            // Set initial content
            if (textarea.value && textarea.value.trim() !== '') {
                quill.root.innerHTML = textarea.value;
            }

            // Sync content to textarea
            quill.on('text-change', function () {
                textarea.value = quill.root.innerHTML;
            });

            // Store editor reference
            window.quillEditors.push({
                quill: quill,
                textarea: textarea,
                attrId: attrId,
                wrapper: wrapper
            });

            // Force the editor height after initialization
            setTimeout(() => {
                const container = quill.container;
                if (container) {
                    container.style.height = '200px';
                    container.style.minHeight = '200px';
                    const editor = container.querySelector('.ql-editor');
                    if (editor) {
                        editor.style.minHeight = '200px';
                        editor.style.height = '200px';
                    }
                }
            }, 100);

            console.log(`✓ Quill initialized successfully for attribute ${attrId}`);
        } catch (error) {
            console.error(`Failed to initialize Quill for attribute ${attrId}:`, error);
        }
    });

    console.log(`Total Quill editors initialized: ${window.quillEditors.length}`);
}

function initializeProductFormHandlers() {
    // Form submission handler
    const form = document.getElementById('productForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            console.log('Form submitting...');
            if (window.quillEditors) {
                window.quillEditors.forEach(({
                    quill,
                    textarea,
                    attrId
                }) => {
                    const content = quill.root.innerHTML;
                    textarea.value = content;
                    console.log(`Synced attribute ${attrId}`);
                });
            }
        });
    }

    // Region select handler
    const regionSelect = document.getElementById('region-select');
    const saveBtn = document.getElementById('saveBtn');

    if (regionSelect && saveBtn) {
        regionSelect.addEventListener('change', function () {
            saveBtn.disabled = !this.value;
            updateMeasurementSystem();
        });
        saveBtn.disabled = !regionSelect.value;
    }

    // Measurement system handler
    const regionSystems = {};
    document.querySelectorAll('#region-select option').forEach(opt => {
        if (opt.value) {
            regionSystems[opt.value] = opt.dataset.system;
        }
    });

    function updateMeasurementSystem() {
        const rid = regionSelect.value;
        const msSelect = document.getElementById('measurement-system-select');
        if (msSelect && rid) {
            msSelect.value = regionSystems[rid] || 'kg_cm';
        }
    }

    if (regionSelect && regionSelect.value) {
        updateMeasurementSystem();
    }

    // Lock functionality
    initializeProductLockHandlers();
}

function updateFieldState(attrId, isLocked) {
    const editor = window.quillEditors ? window.quillEditors.find(e => e.attrId === attrId) : null;

    if (editor) {
        if (isLocked) {
            editor.quill.disable();
            if (editor.wrapper) {
                editor.wrapper.classList.add('disabled');
            }
        } else {
            editor.quill.enable();
            if (editor.wrapper) {
                editor.wrapper.classList.remove('disabled');
            }
        }
    } else {
        const input = document.getElementById(`attr-input-${attrId}`);
        if (input) {
            input.readOnly = isLocked;
        }
    }
}

function updateAllToggle() {
    const lockAllToggle = document.getElementById('lockAllToggle');
    if (!lockAllToggle) return;

    const groupNames = [...new Set(Array.from(document.querySelectorAll('input[name^="is_locked_"]')).map(r => r.name))];
    const numGroups = groupNames.length;
    if (numGroups === 0) return;

    let numLocked = 0;
    groupNames.forEach(name => {
        const checked = document.querySelector(`input[name="${name}"]:checked`);
        if (checked && checked.value === '1') {
            numLocked++;
        }
    });

    const allLocked = numLocked === numGroups;
    const noneLocked = numLocked === 0;
    lockAllToggle.indeterminate = !allLocked && !noneLocked;
    lockAllToggle.checked = allLocked;
}

function initializeProductLockHandlers() {
    const lockAllToggle = document.getElementById('lockAllToggle');
    const lockRadios = document.querySelectorAll('input[name^="is_locked_"]');

    // Initialize states
    lockRadios.forEach(radio => {
        if (radio.checked) {
            const attrId = radio.name.replace('is_locked_', '');
            updateFieldState(attrId, radio.value === '1');
        }
    });

    // Update global state initially
    updateAllToggle();

    // Global toggle
    if (lockAllToggle) {
        lockAllToggle.addEventListener('change', function () {
            const isLocked = this.checked;
            const groupNames = [...new Set(Array.from(document.querySelectorAll('input[name^="is_locked_"]')).map(r => r.name))];
            groupNames.forEach(name => {
                const targetValue = isLocked ? '1' : '0';
                const targetRadio = document.querySelector(`input[name="${name}"][value="${targetValue}"]`);
                if (targetRadio) {
                    targetRadio.checked = true;
                    targetRadio.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });
    }

    // Individual radio changes
    lockRadios.forEach(radio => {
        radio.addEventListener('change', function () {
            const attrId = this.name.replace('is_locked_', '');
            const isLocked = this.value === '1';
            updateFieldState(attrId, isLocked);
            updateAllToggle();
        });
    });
}

// Language Functions (Global: Called from HTML onclick)
function clearLanguageErrors() {
    try {
        const errorDivs = document.querySelectorAll('#languageModal .error-message');
        errorDivs.forEach(div => {
            div.innerHTML = '';
            div.classList.remove('text-red-600', 'text-sm', 'mt-2', 'flex', 'items-center');
        });
        const inputs = document.querySelectorAll('#languageModal input, #languageModal select');
        inputs.forEach(input => {
            input.classList.remove('border-red-500');
        });
        console.log('Language errors cleared');  // Debug
    } catch (e) {
        console.error('Error in clearLanguageErrors:', e);
    }
}

function showLanguageError(field, message) {
    try {
        const errorDiv = document.getElementById(`error-${field}`);
        if (errorDiv) {
            errorDiv.innerHTML = `<p class="text-red-600 text-sm mt-2 flex items-center"><i class="fa-solid fa-circle-exclamation mr-2"></i>${message}</p>`;
            errorDiv.classList.add('text-red-600', 'text-sm', 'mt-2', 'flex', 'items-center');
        }
        const input = document.getElementById(field);
        if (input) {
            input.classList.add('border-red-500');
        }
        console.log(`Language error shown for ${field}: ${message}`);  // Debug
    } catch (e) {
        console.error('Error in showLanguageError:', e);
    }
}

function openLanguageAddModal() {
    try {
        if (typeof window.LangRoutes === 'undefined') {
            alert('Page not loaded correctly. Refresh and try again.');  // Fallback
            return;
        }
        clearLanguageErrors();
        document.getElementById('modalTitle').innerText = 'Add New Language';
        document.getElementById('languageForm').action = window.LangRoutes.store;
        document.getElementById('formMethod').value = 'POST';
        document.getElementById('code').value = '';
        document.getElementById('name').value = '';
        document.getElementById('is_default').value = '0';
        document.getElementById('status-1').checked = true;
        document.getElementById('status-0').checked = false;
        document.getElementById('languageModal').classList.remove('hidden');
        console.log('Add language modal opened');  // Debug
    } catch (e) {
        console.error('Error in openLanguageAddModal:', e);
        alert('Error opening modal. Check console.');
    }
}

function editLanguage(btn) {
    try {
        // Read from data attributes
        const language = {
            id: parseInt(btn.dataset.languageId),
            code: btn.dataset.languageCode || '',
            name: btn.dataset.languageName || '',
            is_default: parseInt(btn.dataset.languageIsDefault) === 1,
            status: parseInt(btn.dataset.languageStatus)
        };
        console.log('Edit language called with:', language);  // Debug: Log the extracted data

        if (typeof window.LangRoutes === 'undefined') {
            alert('Page not loaded correctly. Refresh and try again.');  // Fallback
            return;
        }
        if (!language.id) {
            console.error('Invalid language data:', language);
            alert('Invalid language data. Refresh and try again.');
            return;
        }
        clearLanguageErrors();
        document.getElementById('modalTitle').innerText = 'Edit Language';
        const updateUrl = window.LangRoutes.update.replace(':id', language.id);
        document.getElementById('languageForm').action = updateUrl;
        document.getElementById('formMethod').value = 'PUT';
        document.getElementById('code').value = language.code;
        document.getElementById('name').value = language.name;
        document.getElementById('is_default').value = language.is_default ? '1' : '0';
        if (language.status === 1) {
            document.getElementById('status-1').checked = true;
            document.getElementById('status-0').checked = false;
        } else {
            document.getElementById('status-0').checked = true;
            document.getElementById('status-1').checked = false;
        }
        document.getElementById('languageModal').classList.remove('hidden');
        console.log('Edit language modal opened for ID:', language.id);  // Debug
    } catch (e) {
        console.error('Error in editLanguage:', e);
        alert('Error opening edit modal. Check console.');
    }
}

function closeLanguageModal() {
    try {
        document.getElementById('languageModal').classList.add('hidden');
        console.log('Language modal closed');  // Debug
    } catch (e) {
        console.error('Error in closeLanguageModal:', e);
    }
}

function confirmLanguageDelete(event, languageName) {
    try {
        event.preventDefault();
        event.stopPropagation();
        console.log('Language delete confirm triggered for:', languageName);  // Debug

        if (confirm(`Are you sure you want to delete the language "${languageName}"? This action cannot be undone.`)) {
            console.log('User confirmed language delete');  // Debug
            const button = event.target;
            const form = button.closest('form');
            if (!form) {
                console.error('Language delete form not found');  // Debug
                return false;
            }
            const formData = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(response => response.json())
                .then(data => {
                    console.log('Language delete response:', data);  // Debug
                    if (data.success) {
                        window.showToast(data.message || 'Language deleted successfully!', 'success');  // Use global showToast
                        setTimeout(() => {
                            location.reload();
                        }, 4500);
                    } else {
                        window.showToast(data.message || 'Error deleting language.', 'error');  // Use global showToast
                    }
                })
                .catch(err => {
                    console.error('Language delete fetch error:', err);  // Debug
                    window.showToast('Error deleting language.', 'error');  // Use global showToast
                });
        } else {
            console.log('User cancelled language delete');  // Debug
        }
    } catch (e) {
        console.error('Error in confirmLanguageDelete:', e);
    }
    return false;
}

// Permissions Functions (Global: Called from HTML onclick)
function clearPermissionsErrors() {
    try {
        const errorDivs = document.querySelectorAll('#permissionModal .error-message');
        errorDivs.forEach(div => {
            div.innerHTML = '';
            div.classList.remove('text-red-600', 'text-sm', 'mt-2', 'flex', 'items-center');
        });
        const inputs = document.querySelectorAll('#permissionModal input');
        inputs.forEach(input => {
            input.classList.remove('border-red-500');
        });
        console.log('Permissions errors cleared');  // Debug
    } catch (e) {
        console.error('Error in clearPermissionsErrors:', e);
    }
}

function showPermissionsError(field, message) {
    try {
        const errorDiv = document.getElementById(`error-${field}`);
        if (errorDiv) {
            errorDiv.innerHTML = `<p class="text-red-600 text-sm mt-2 flex items-center"><i class="fa-solid fa-circle-exclamation mr-2"></i>${message}</p>`;
            errorDiv.classList.add('text-red-600', 'text-sm', 'mt-2', 'flex', 'items-center');
        }
        const input = document.getElementById(field);
        if (input) {
            input.classList.add('border-red-500');
        }
        console.log(`Permissions error shown for ${field}: ${message}`);  // Debug
    } catch (e) {
        console.error('Error in showPermissionsError:', e);
    }
}

function openPermissionsAddModal() {
    try {
        if (typeof window.PermRoutes === 'undefined') {
            alert('Page not loaded correctly. Refresh and try again.');  // Fallback
            return;
        }
        clearPermissionsErrors();
        document.getElementById('modalTitle').innerText = 'Add New Permission';
        document.getElementById('permissionForm').action = window.PermRoutes.store;
        document.getElementById('formMethod').value = 'POST';
        document.getElementById('permissionId').value = '';
        document.getElementById('name').value = '';
        document.getElementById('permissionModal').classList.remove('hidden');
        console.log('Add permissions modal opened');  // Debug
    } catch (e) {
        console.error('Error in openPermissionsAddModal:', e);
        alert('Error opening modal. Check console.');
    }
}

function editPermission(btn) {
    try {
        // Read from data attributes
        const permission = {
            id: parseInt(btn.dataset.permissionId),
            name: btn.dataset.permissionName || ''
        };
        console.log('Edit permission called with:', permission);  // Debug: Log the extracted data

        if (typeof window.PermRoutes === 'undefined') {
            alert('Page not loaded correctly. Refresh and try again.');  // Fallback
            return;
        }
        if (!permission.id) {
            console.error('Invalid permission data:', permission);
            alert('Invalid permission data. Refresh and try again.');
            return;
        }
        clearPermissionsErrors();
        document.getElementById('modalTitle').innerText = 'Edit Permission';
        const updateUrl = window.PermRoutes.update.replace(':id', permission.id);
        document.getElementById('permissionForm').action = updateUrl;
        document.getElementById('formMethod').value = 'PUT';
        document.getElementById('permissionId').value = permission.id;
        document.getElementById('name').value = permission.name;
        document.getElementById('permissionModal').classList.remove('hidden');
        console.log('Edit permissions modal opened for ID:', permission.id);  // Debug
    } catch (e) {
        console.error('Error in editPermission:', e);
        alert('Error opening edit modal. Check console.');
    }
}

function closePermissionsModal() {
    try {
        document.getElementById('permissionModal').classList.add('hidden');
        console.log('Permissions modal closed');  // Debug
    } catch (e) {
        console.error('Error in closePermissionsModal:', e);
    }
}

function confirmPermissionsDelete(event, permissionName) {
    try {
        event.preventDefault();
        event.stopPropagation();
        console.log('Permissions delete confirm triggered for:', permissionName);  // Debug

        if (confirm(`Are you sure you want to delete the permission "${permissionName}"? This action cannot be undone.`)) {
            console.log('User confirmed permissions delete');  // Debug
            const button = event.target;
            const form = button.closest('form');
            if (!form) {
                console.error('Permissions delete form not found');  // Debug
                return false;
            }
            const formData = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(response => response.json())
                .then(data => {
                    console.log('Permissions delete response:', data);  // Debug
                    if (data.success) {
                        window.showToast(data.message || 'Permission deleted successfully!', 'success');  // Use global showToast
                        setTimeout(() => {
                            location.reload();
                        }, 4500);
                    } else {
                        window.showToast(data.message || 'Error deleting permission.', 'error');  // Use global showToast
                    }
                })
                .catch(err => {
                    console.error('Permissions delete fetch error:', err);  // Debug
                    window.showToast('Error deleting permission.', 'error');  // Use global showToast
                });
        } else {
            console.log('User cancelled permissions delete');  // Debug
        }
    } catch (e) {
        console.error('Error in confirmPermissionsDelete:', e);
    }
    return false;
}

// Roles Functions (Global: Called from HTML onclick)
function openRoleAddModal() {
    try {
        if (typeof window.RolesRoutes === 'undefined') {
            alert('Page not loaded correctly. Refresh and try again.');  // Fallback
            return;
        }
        const modalTitle = document.getElementById('modalTitle');
        const roleForm = document.getElementById('roleForm');
        const formMethod = document.getElementById('formMethod');
        const roleName = document.getElementById('roleName');
        const roleModal = document.getElementById('roleModal');

        if (modalTitle) modalTitle.innerText = 'Add New Role';
        if (roleForm) roleForm.action = window.RolesRoutes.store;
        if (formMethod) formMethod.value = 'POST';
        if (roleName) roleName.value = '';
        if (roleModal) roleModal.classList.remove('hidden');
        console.log('Add role modal opened');  // Debug
    } catch (e) {
        console.error('Error in openRoleAddModal:', e);
        alert('Error opening modal. Check console.');
    }
}

function editRole(btn) {
    try {
        const roleId = btn.dataset.roleId;
        const roleName = btn.dataset.roleName;
        console.log('Edit role called with:', { id: roleId, name: roleName });  // Debug

        if (typeof window.RolesRoutes === 'undefined') {
            alert('Page not loaded correctly. Refresh and try again.');  // Fallback
            return;
        }
        if (!roleId) {
            console.error('Invalid role data');
            alert('Invalid role data. Refresh and try again.');
            return;
        }

        const modalTitle = document.getElementById('modalTitle');
        const roleForm = document.getElementById('roleForm');
        const formMethod = document.getElementById('formMethod');
        const roleNameInput = document.getElementById('roleName');
        const roleModal = document.getElementById('roleModal');

        if (modalTitle) modalTitle.innerText = 'Edit Role';
        const updateUrl = window.RolesRoutes.update.replace(':id', roleId);
        if (roleForm) roleForm.action = updateUrl;
        if (formMethod) formMethod.value = 'PUT';
        if (roleNameInput) roleNameInput.value = roleName;
        if (roleModal) roleModal.classList.remove('hidden');
        console.log('Edit role modal opened for ID:', roleId);  // Debug
    } catch (e) {
        console.error('Error in editRole:', e);
        alert('Error opening edit modal. Check console.');
    }
}

function closeRoleModal() {
    try {
        const roleModal = document.getElementById('roleModal');
        if (roleModal) roleModal.classList.add('hidden');
        console.log('Role modal closed');  // Debug
    } catch (e) {
        console.error('Error in closeRoleModal:', e);
    }
}

// Stores Functions (Global: Called from HTML onclick)
function clearStoreErrors() {
    try {
        const errorDivs = document.querySelectorAll('#storeModal .error-message');
        errorDivs.forEach(div => {
            div.innerHTML = '';
            div.classList.remove('text-red-600', 'text-sm', 'mt-2', 'flex', 'items-center');
        });
        const inputs = document.querySelectorAll('#storeModal input, #storeModal select');
        inputs.forEach(input => {
            input.classList.remove('border-red-500');
        });
        console.log('Store errors cleared');  // Debug
    } catch (e) {
        console.error('Error in clearStoreErrors:', e);
    }
}

function showStoreError(field, message) {
    try {
        const errorDiv = document.getElementById(`error-${field}`);
        if (errorDiv) {
            errorDiv.innerHTML = `<p class="text-red-600 text-sm mt-2 flex items-center"><i class="fa-solid fa-circle-exclamation mr-2"></i>${message}</p>`;
            errorDiv.classList.add('text-red-600', 'text-sm', 'mt-2', 'flex', 'items-center');
        }
        const input = document.getElementById(field);
        if (input) {
            input.classList.add('border-red-500');
        }
        console.log(`Store error shown for ${field}: ${message}`);  // Debug
    } catch (e) {
        console.error('Error in showStoreError:', e);
    }
}

function openStoreAddModal() {
    try {
        if (typeof window.StoresRoutes === 'undefined') {
            alert('Page not loaded correctly. Refresh and try again.');  // Fallback
            return;
        }
        clearStoreErrors();
        document.getElementById('modalTitle').innerText = 'Add New Store';
        document.getElementById('storeForm').action = window.StoresRoutes.store;
        document.getElementById('formMethod').value = 'POST';
        document.getElementById('name').value = '';
        document.getElementById('region_id').value = '';
        document.getElementById('ftp_host').value = '';
        document.getElementById('ftp_username').value = '';
        document.getElementById('ftp_password').value = '';
        document.getElementById('ftp_port').value = '21';
        document.getElementById('storeModal').classList.remove('hidden');
        console.log('Add store modal opened');  // Debug
    } catch (e) {
        console.error('Error in openStoreAddModal:', e);
        alert('Error opening modal. Check console.');
    }
}

function editStore(btn) {
    try {
        // Read from data attributes
        const store = {
            id: parseInt(btn.dataset.storeId),
            name: btn.dataset.storeName || '',
            region_id: parseInt(btn.dataset.storeRegionId) || '',
            ftp_host: btn.dataset.storeFtpHost || '',
            ftp_username: btn.dataset.storeFtpUsername || '',
            ftp_port: parseInt(btn.dataset.storeFtpPort) || 21
        };
        console.log('Edit store called with:', store);  // Debug: Log the extracted data

        if (typeof window.StoresRoutes === 'undefined') {
            alert('Page not loaded correctly. Refresh and try again.');  // Fallback
            return;
        }
        if (!store.id) {
            console.error('Invalid store data:', store);
            alert('Invalid store data. Refresh and try again.');
            return;
        }
        clearStoreErrors();
        document.getElementById('modalTitle').innerText = 'Edit Store';
        const updateUrl = window.StoresRoutes.update.replace(':id', store.id);
        document.getElementById('storeForm').action = updateUrl;
        document.getElementById('formMethod').value = 'PUT';
        document.getElementById('name').value = store.name;
        document.getElementById('region_id').value = store.region_id;
        document.getElementById('ftp_host').value = store.ftp_host;
        document.getElementById('ftp_username').value = store.ftp_username;
        document.getElementById('ftp_password').value = '';
        document.getElementById('ftp_port').value = store.ftp_port;
        document.getElementById('storeModal').classList.remove('hidden');
        console.log('Edit store modal opened for ID:', store.id);  // Debug
    } catch (e) {
        console.error('Error in editStore:', e);
        alert('Error opening edit modal. Check console.');
    }
}

function closeStoreModal() {
    try {
        document.getElementById('storeModal').classList.add('hidden');
        console.log('Store modal closed');  // Debug
    } catch (e) {
        console.error('Error in closeStoreModal:', e);
    }
}

// Expose functions to global window for onclick handlers
window.openAddModal = typeof window.LangRoutes !== 'undefined' ? openLanguageAddModal : (typeof window.PermRoutes !== 'undefined' ? openPermissionsAddModal : (typeof window.RolesRoutes !== 'undefined' ? openRoleAddModal : (typeof window.StoresRoutes !== 'undefined' ? openStoreAddModal : null)));
window.editLanguage = typeof window.LangRoutes !== 'undefined' ? editLanguage : null;
window.closeLanguageModal = typeof window.LangRoutes !== 'undefined' ? closeLanguageModal : null;
window.confirmLanguageDelete = typeof window.LangRoutes !== 'undefined' ? confirmLanguageDelete : null;
window.editPermission = typeof window.PermRoutes !== 'undefined' ? editPermission : null;
window.closePermissionsModal = typeof window.PermRoutes !== 'undefined' ? closePermissionsModal : null;
window.confirmPermissionsDelete = typeof window.PermRoutes !== 'undefined' ? confirmPermissionsDelete : null;
window.clearErrors = typeof window.LangRoutes !== 'undefined' ? clearLanguageErrors : (typeof window.PermRoutes !== 'undefined' ? clearPermissionsErrors : null);
window.showError = typeof window.LangRoutes !== 'undefined' ? showLanguageError : (typeof window.PermRoutes !== 'undefined' ? showPermissionsError : null);

// Expose roles functions if on roles page
if (typeof window.RolesRoutes !== 'undefined') {
    window.editRole = editRole;
    window.closeModal = closeRoleModal;
}

// Expose stores functions if on stores page
if (typeof window.StoresRoutes !== 'undefined') {
    window.editStore = editStore;
    window.closeModal = closeStoreModal;
}

// Import/Export Page Interactions (Conditional: Only if forms exist)
function initializeImportExportInteractions() {
    // Export type toggle (replaces inline onchange)
    const exportTypeSelect = document.getElementById('export-type-select');
    if (exportTypeSelect) {
        function toggleExportOptions() {
            const full = document.getElementById('full_options');
            const filter = document.getElementById('filter_options');
            if (full) full.style.display = 'none';
            if (filter) filter.style.display = 'none';
            const value = exportTypeSelect.value;
            if (value === 'full_product') {
                if (full) full.style.display = 'block';
            } else if (value === 'filter_base') {
                if (filter) filter.style.display = 'block';
            }
        }
        exportTypeSelect.addEventListener('change', toggleExportOptions);
        // Trigger initial toggle if pre-selected
        if (exportTypeSelect.value) {
            toggleExportOptions();
        }
    }

    // File input display update (replaces inline onchange)
    const fileInputs = document.querySelectorAll('.csv-file-input');
    fileInputs.forEach(input => {
        input.addEventListener('change', function () {
            const fileNameSpan = document.getElementById('csv-file-name');
            if (fileNameSpan) {
                fileNameSpan.textContent = this.files.length ? this.files[0].name : 'No file chosen';
            }
        });
    });

    // Measurement system update for import
    const importRegion = document.getElementById('import-region-select');
    const importMs = document.getElementById('import-ms-select');
    if (importRegion && importMs) {
        function updateMs() {
            const rid = importRegion.value;
            if (rid) {
                const selectedOption = importRegion.options[importRegion.selectedIndex];
                const system = selectedOption.dataset.system || 'kg_cm';
                importMs.value = system;
            }
        }
        importRegion.addEventListener('change', updateMs);
        updateMs(); // Initial set
    }

    // Custom toasts for import sessions (using global window vars set by Blade)
    if (window.importQueued) {
        let msg = window.importQueued.message;
        if (window.importQueued.historyId) {
            msg += `\nHistory ID: ${window.importQueued.historyId}`;
        }
        window.showToast(msg, 'success');  // Changed to 'success' for green background
        delete window.importQueued; // Cleanup
    }

    if (window.importResult) {
        const result = window.importResult;
        const type = result.success ? 'success' : 'error';
        let message = result.message;
        if (result.stats && typeof result.stats === 'object') {
            message += '\n\nImport Stats:\n';
            message += `• Created: ${result.stats.created || 0}\n`;
            message += `• Updated: ${result.stats.updated || 0}\n`;
            message += `• Skipped: ${result.stats.skipped || 0}\n`;
            if (result.stats.errors && result.stats.errors.length > 0) {
                message += '\nErrors:\n';
                result.stats.errors.forEach(error => {
                    message += `• ${error}\n`;
                });
            }
        }
        window.showToast(message, type);
        delete window.importResult; // Cleanup
    }
}

// FTP Import Page Interactions (Conditional: Only if #ftpImportForm exists)
function initializeFtpImportInteractions() {
    const form = document.getElementById('ftpImportForm');
    if (!form) return;

    // Region change handler (AJAX fetch stores, replaces inline script)
    const regionSelect = document.getElementById('region_id');
    if (regionSelect) {
        regionSelect.addEventListener('change', function () {
            const regionId = this.value;
            const storeSelectDiv = document.getElementById('storeSelectDiv');
            const storeSelect = document.getElementById('store_id');
            if (storeSelect) {
                storeSelect.innerHTML = '<option value="">Select a Store</option>';
                storeSelect.disabled = true;
            }
            if (storeSelectDiv) {
                storeSelectDiv.style.display = 'none';
            }
            if (!regionId) return;

            fetch(`/admin/import-export/stores/${regionId}`)
                .then(response => response.json())
                .then(stores => {
                    if (stores.length > 0) {
                        stores.forEach(store => {
                            const option = document.createElement('option');
                            option.value = store.id;
                            option.textContent = store.name;
                            if (storeSelect) storeSelect.appendChild(option);
                        });
                        if (storeSelect) storeSelect.disabled = false;
                        if (storeSelectDiv) storeSelectDiv.style.display = 'block';
                    } else {
                        window.showToast('No stores found for the selected region.', 'warning');
                    }
                })
                .catch(error => {
                    console.error('Error fetching stores:', error);
                    window.showToast('Failed to load stores. Please try again.', 'error');
                });
        });
    }

    // Custom toast for ftp_queued session (using global window var set by Blade)
    if (window.ftpQueued) {
        let message = `Import Queued Successfully!\n\n`;
        message += `• ${window.ftpQueued.message || 'Queued successfully.'}\n`;
        if (window.ftpQueued.store) {
            message += `• Store: ${window.ftpQueued.store}\n`;
        }
        if (window.ftpQueued.file_used) {
            message += `• File Used: ${window.ftpQueued.file_used}\n`;
        }
        if (window.ftpQueued.history_id) {
            message += `• History ID: ${window.ftpQueued.history_id} (for reference)\n`;
        }
        message += `\nMonitor via php artisan queue:work or logs (storage/logs/laravel.log).`;
        window.showToast(message, 'success');
        delete window.ftpQueued; // Cleanup
    }
}

// Product Image Upload Page Interactions (Conditional: Only if #imageUploadForm exists)
function initializeProductImageUploadInteractions() {
    const form = document.getElementById('imageUploadForm');
    if (!form) return;

    const regionSelect = document.getElementById('region-select');
    const skuSelect = document.getElementById('sku-select');
    const fileSection = document.getElementById('file-input-section');
    const existingSection = document.getElementById('existing-images-section');
    const imagesInput = document.getElementById('images-input');
    const uploadBtn = document.getElementById('upload-btn');
    const fileList = document.getElementById('file-list');
    const existingGrid = document.getElementById('existing-images-grid');
    const removedIdsInput = document.getElementById('removed-ids');
    const primaryIdInput = document.getElementById('primary-id');
    const primaryNewIndexInput = document.getElementById('primary-new-index');
    const fileChosenSpan = document.getElementById('file-chosen-span');

    if (!window.ProductImageConfig) {
        console.warn('ProductImageConfig not loaded');
        return;
    }

    const { oldSku, skusUrl, existingUrl, storageUrl } = window.ProductImageConfig;

    let removedIds = [];
    let existingImagesData = [];
    let selectedFiles = [];
    let selectedNewIndex = -1;
    let dbPrimaryId = null;

    function updateFileChosenText() {
        if (!fileChosenSpan) return;
        if (selectedFiles.length === 0) {
            fileChosenSpan.textContent = 'No file chosen';
            fileChosenSpan.className =
                'w-3/4 px-3 py-2 border border-l-0 border-gray-300 rounded-r-lg bg-gray-50 text-sm text-gray-500';
        } else {
            fileChosenSpan.textContent = `${selectedFiles.length} file(s) chosen`;
            fileChosenSpan.className =
                'w-3/4 px-3 py-2 border border-l-0 border-gray-300 rounded-r-lg bg-green-50 text-sm text-green-700';
        }
    }

    function updateUI() {
        const hasRegion = regionSelect ? regionSelect.value : false;
        const hasSku = skuSelect ? skuSelect.value : false;
        const selectedPrimaryId = primaryIdInput ? primaryIdInput.value : '';
        const hasPrimaryChange = selectedPrimaryId && selectedPrimaryId != dbPrimaryId;
        const hasChanges = (imagesInput ? imagesInput.files.length > 0 : false) || removedIds.length > 0 || hasPrimaryChange;
        if (hasSku) {
            if (fileSection) fileSection.style.display = 'block';
            if (existingSection) existingSection.style.display = 'block';
        } else {
            if (fileSection) fileSection.style.display = 'none';
            if (existingSection) existingSection.style.display = 'none';
            if (imagesInput) imagesInput.value = '';
            if (fileList) fileList.innerHTML = '';
            if (existingGrid) existingGrid.innerHTML = '';
            removedIds = [];
            existingImagesData = [];
            selectedFiles = [];
            selectedNewIndex = -1;
            if (primaryNewIndexInput) primaryNewIndexInput.value = '-1';
            if (primaryIdInput) primaryIdInput.value = '';
            dbPrimaryId = null;
            updateFileChosenText();
            updateRemovedInput();
        }
        if (uploadBtn) {
            uploadBtn.disabled = !(hasRegion && hasSku && hasChanges);
            uploadBtn.innerHTML = hasChanges ? '<i class="fa-solid fa-save mr-2"></i> Update Changes' :
                '<i class="fa-solid fa-upload mr-2"></i> Upload Images';
        }
    }

    function updateRemovedInput() {
        if (removedIdsInput) {
            removedIdsInput.value = JSON.stringify(removedIds);
        }
    }

    // New files change
    if (imagesInput) {
        imagesInput.addEventListener('change', function () {
            selectedFiles = Array.from(this.files);
            // Clear existing primary selection when new files are added
            if (primaryIdInput) primaryIdInput.value = '';
            selectedNewIndex = -1;
            if (primaryNewIndexInput) primaryNewIndexInput.value = '-1';
            updateFileChosenText();
            renderNewFiles();
            updateUI();
        });
    }

    function renderNewFiles() {
        if (!fileList) return;
        fileList.innerHTML = '';
        if (selectedFiles.length === 0) return;
        const grid = document.createElement('div');
        grid.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 mt-2';
        selectedFiles.forEach((file, index) => {
            const div = document.createElement('div');
            const isSelected = index === selectedNewIndex;
            div.className =
                `relative border rounded-lg p-3 bg-gray-50 overflow-hidden ${isSelected ? 'ring-2 ring-yellow-500' : ''}`;
            div.dataset.newIndex = index;
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.className = 'w-full h-48 object-cover rounded mb-2';
            img.onerror = () => {
                img.src = 'https://via.placeholder.com/200x150?text=No+Image';
            };
            div.appendChild(img);
            const p = document.createElement('p');
            p.className = 'text-sm text-gray-600 truncate';
            p.textContent = file.name;
            div.appendChild(p);
            const span = document.createElement('span');
            span.className = 'text-xs text-gray-500 block mt-1';
            span.textContent = ((file.size / 1024).toFixed(1)) + ' KB';
            div.appendChild(span);
            if (isSelected) {
                const badge = document.createElement('span');
                badge.className =
                    'primary-badge bg-yellow-500 text-white px-2 py-1 rounded text-xs absolute top-2 left-2 z-10';
                badge.textContent = 'Primary';
                div.appendChild(badge);
            }
            const primaryBtn = document.createElement('button');
            primaryBtn.type = 'button';
            primaryBtn.className =
                `text-xs mt-1 w-full ${isSelected ? 'text-gray-400 cursor-not-allowed' : 'text-blue-500 hover:text-blue-700'}`;
            primaryBtn.textContent = isSelected ? 'Primary' : 'Set as Primary';
            if (!isSelected) {
                primaryBtn.onclick = () => setNewPrimary(index);
            }
            div.appendChild(primaryBtn);
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className =
                'absolute top-2 right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs hover:bg-red-600 transition-colors shadow-md';
            removeBtn.innerHTML = '<i class="fa-solid fa-times"></i>';
            removeBtn.title = 'Remove';
            removeBtn.onclick = () => removeNewFile(index);
            div.appendChild(removeBtn);
            grid.appendChild(div);
        });
        fileList.appendChild(grid);
    }

    function removeNewFile(index) {
        if (selectedNewIndex === index) {
            selectedNewIndex = -1;
            if (primaryNewIndexInput) primaryNewIndexInput.value = '-1';
        } else if (selectedNewIndex > index) {
            selectedNewIndex--;
            if (primaryNewIndexInput) primaryNewIndexInput.value = selectedNewIndex;
        }
        selectedFiles.splice(index, 1);
        const dt = new DataTransfer();
        selectedFiles.forEach(f => dt.items.add(f));
        imagesInput.files = dt.files;
        imagesInput.dispatchEvent(new Event('change'));
    }

    function setNewPrimary(index) {
        selectedNewIndex = index;
        if (primaryNewIndexInput) primaryNewIndexInput.value = index;
        renderNewFiles();
        updateUI();
    }

    // SKU change: Load existing
    if (skuSelect) {
        skuSelect.addEventListener('change', function () {
            const sku = this.value;
            const regionId = regionSelect ? regionSelect.value : '';
            removedIds = [];
            updateRemovedInput();
            existingImagesData = [];
            if (primaryIdInput) primaryIdInput.value = '';
            if (imagesInput) imagesInput.value = '';
            selectedFiles = [];
            updateFileChosenText();
            if (fileList) fileList.innerHTML = '';
            if (sku && regionId) {
                const url = `${existingUrl}/${encodeURIComponent(sku)}/${regionId}`;
                fetch(url)
                    .then(res => {
                        if (!res.ok) throw new Error(res.statusText);
                        return res.json();
                    })
                    .then(data => {
                        if (data.error) throw new Error(data.error);
                        existingImagesData = data;
                        dbPrimaryId = data.find(d => d.is_canonical)?.id || null;
                        renderExisting();
                    })
                    .catch(err => {
                        console.error(err);
                        if (existingGrid) {
                            existingGrid.innerHTML =
                                '<p class="col-span-full text-red-500 text-sm">Load error</p>';
                        }
                        window.showToast('Failed to load existing images.', 'error');
                    });
            }
            updateUI();
        });
    }

    function renderExisting() {
        if (!existingGrid) return;
        if (existingImagesData.length) {
            existingGrid.innerHTML = '';
        } else {
            existingGrid.innerHTML = '<p class="col-span-full text-gray-500 italic text-sm">No images</p>';
        }
        const selectedPrimaryId = primaryIdInput ? primaryIdInput.value : '';
        existingImagesData.forEach((img, idx) => {
            const div = document.createElement('div');
            const isSelected = img.id == selectedPrimaryId;
            const isDbPrimary = img.id == dbPrimaryId;
            const showBadge = isSelected || (!selectedPrimaryId && isDbPrimary);
            div.className =
                `relative border rounded-lg p-3 bg-gray-50 overflow-hidden ${isSelected ? 'ring-2 ring-yellow-500' : ''}`;
            div.dataset.imageId = img.id;
            const imgEl = document.createElement('img');
            imgEl.src = `${storageUrl}${img.path}`;
            imgEl.className = 'w-full h-48 object-cover rounded mb-2';
            imgEl.onerror = () => {
                imgEl.src = 'https://via.placeholder.com/200x150?text=No Image';
            };
            div.appendChild(imgEl);
            const p = document.createElement('p');
            p.className = 'text-sm text-gray-600 truncate';
            p.textContent = img.filename;
            div.appendChild(p);
            const flexDiv = document.createElement('div');
            flexDiv.className = 'flex justify-between items-center mt-2';
            const span = document.createElement('span');
            span.className = 'text-xs text-gray-500';
            span.textContent =
                `${img.filesize ? Math.round(img.filesize / 1024) + ' KB' : 'N/A'} | ${img.width}x${img.height}`;
            flexDiv.appendChild(span);
            div.appendChild(flexDiv);
            if (showBadge) {
                const badge = document.createElement('span');
                badge.className =
                    'primary-badge bg-yellow-500 text-white px-2 py-1 rounded text-xs absolute top-2 left-2 z-10';
                badge.textContent = 'Primary';
                div.appendChild(badge);
            }
            // Primary button only if no new files selected
            if (selectedFiles.length === 0) {
                const primaryBtn = document.createElement('button');
                primaryBtn.type = 'button';
                primaryBtn.className =
                    `text-xs mt-1 w-full ${isSelected ? 'text-gray-400 cursor-not-allowed' : 'text-blue-500 hover:text-blue-700'}`;
                primaryBtn.textContent = isSelected ? 'Primary' : 'Set as Primary';
                if (!isSelected) {
                    primaryBtn.onclick = () => setPrimary(img.id);
                }
                div.appendChild(primaryBtn);
            }
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className =
                'absolute top-2 right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs hover:bg-red-600 transition-colors shadow-md';
            removeBtn.innerHTML = '<i class="fa-solid fa-times"></i>';
            removeBtn.title = 'Remove';
            removeBtn.onclick = () => removeExisting(idx);
            div.appendChild(removeBtn);
            existingGrid.appendChild(div);
        });
    }

    function removeExisting(idx) {
        const removedImg = existingImagesData[idx];
        if (removedImg.id == primaryIdInput.value) {
            if (primaryIdInput) primaryIdInput.value = '';
        }
        if (removedImg.id == dbPrimaryId) {
            dbPrimaryId = null;
        }
        removedIds.push(removedImg.id);
        existingImagesData.splice(idx, 1);
        renderExisting();
        updateRemovedInput();
        updateUI();
    }

    function setPrimary(id) {
        if (primaryIdInput) primaryIdInput.value = id;
        renderExisting();
        updateUI();
    }

    // Region change
    if (regionSelect) {
        regionSelect.addEventListener('change', function () {
            const regionId = this.value;
            if (skuSelect) {
                skuSelect.innerHTML = '<option value="">Loading...</option>';
                skuSelect.disabled = true;
            }
            if (imagesInput) imagesInput.value = '';
            selectedFiles = [];
            updateFileChosenText();
            if (fileList) fileList.innerHTML = '';
            if (existingGrid) existingGrid.innerHTML = '';
            removedIds = [];
            updateRemovedInput();
            if (fileSection) fileSection.style.display = 'none';
            if (existingSection) existingSection.style.display = 'none';
            if (uploadBtn) uploadBtn.disabled = true;
            if (!regionId) {
                if (skuSelect) {
                    skuSelect.innerHTML = '<option value="">Select Region First</option>';
                }
                updateUI();
                return;
            }
            const url = `${skusUrl}/${regionId}`;
            fetch(url)
                .then(res => {
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    return res.json();
                })
                .then(data => {
                    if (data.error) throw new Error(data.error);
                    if (skuSelect) {
                        skuSelect.innerHTML = '<option value="">Select SKU</option>';
                        if (data.length === 0) {
                            skuSelect.innerHTML += '<option disabled>No SKUs</option>';
                        } else {
                            data.forEach(d => {
                                const opt = new Option(d.sku, d.sku);
                                skuSelect.add(opt);
                            });
                        }
                        if (oldSku) {
                            skuSelect.value = oldSku;
                            skuSelect.dispatchEvent(new Event('change'));
                        }
                        skuSelect.disabled = false;
                    }
                    updateUI();
                })
                .catch(err => {
                    console.error(err);
                    if (skuSelect) {
                        skuSelect.innerHTML = '<option value="">Error Loading</option>';
                    }
                    window.showToast(`SKUs load failed: ${err.message}`, 'error');
                    updateUI();
                });
        });
    }

    // Submit check
    form.addEventListener('submit', function (e) {
        const selectedPrimaryId = primaryIdInput ? primaryIdInput.value : '';
        const hasPrimaryChange = selectedPrimaryId && selectedPrimaryId != dbPrimaryId;
        if ((imagesInput ? imagesInput.files.length : 0) === 0 && removedIds.length === 0 && !hasPrimaryChange) {
            e.preventDefault();
            window.showToast('Add images, remove existing, or set a primary image to proceed.', 'warning');
            return false;
        }
    });

    // Initial load
    if (regionSelect && regionSelect.value) {
        regionSelect.dispatchEvent(new Event('change'));
    } else {
        updateUI();
    }

    // Cleanup config after use
    delete window.ProductImageConfig;
}

// CSV Image Import Page Interactions (Conditional: Only if form exists)
function initializeImageImportInteractions() {
    // File input display update (replaces inline onchange)
    const fileInputs = document.querySelectorAll('.csv-image-file-input');
    fileInputs.forEach(input => {
        input.addEventListener('change', function () {
            const fileNameSpan = document.getElementById('csv-file-name-second');
            if (fileNameSpan) {
                fileNameSpan.textContent = this.files.length ? this.files[0].name : 'No file chosen';
            }
        });
    });

    // Custom toasts for import sessions (using global window vars set by Blade)
    if (window.imageImportQueued) {
        let msg = window.imageImportQueued.message;
        if (window.imageImportQueued.history_id) {
            msg += `\nHistory ID: ${window.imageImportQueued.history_id}`;
        }
        window.showToast(msg, 'success');  // Green for queued success
        delete window.imageImportQueued; // Cleanup
    }

    if (window.imageImportResult) {
        const result = window.imageImportResult;
        const type = result.success ? 'success' : 'error';
        let message = result.message;
        if (result.stats && typeof result.stats === 'object') {
            message += '\n\nImport Stats:\n';
            message += `• Processed: ${result.stats.processed || 0}\n`;
            message += `• Updated: ${result.stats.updated || 0}\n`;
            message += `• Skipped (Locked): ${result.stats.skipped_locked || 0}\n`;
            if (result.stats.errors && result.stats.errors.length > 0) {
                message += '\nErrors:\n';
                result.stats.errors.forEach(error => {
                    message += `• ${error}\n`;
                });
            }
        }
        window.showToast(message, type);
        delete window.imageImportResult; // Cleanup
    }
}

// FTP Image Import Page Interactions (Conditional: Only if form exists)
function initializeFtpImageImportInteractions() {
    // No form interactions needed (simple select/submit)

    // Custom toast for ftp_queued session (using global window var set by Blade)
    if (window.ftpImageQueued) {
        let message = `Import Queued Successfully!\n\n`;
        message += `• ${window.ftpImageQueued.message}\n`;
        if (window.ftpImageQueued.history_id) {
            message += `• History ID: ${window.ftpImageQueued.history_id} (for reference)\n`;
        }
        message += `\nMonitor via php artisan queue:work or logs (storage/logs/laravel.log).`;
        window.showToast(message, 'success');  // Green for queued success
        delete window.ftpImageQueued; // Cleanup
    }
}

// Product Lock Page Interactions (Conditional: Only if #lockForm exists)
function initializeProductLockInteractions() {
    const form = document.getElementById('lockForm');
    if (!form) return;

    if (!window.ProductLockConfig) {
        console.warn('ProductLockConfig not loaded');
        return;
    }

    const { productsRoute } = window.ProductLockConfig;

    const regionSelect = document.getElementById('regionSelect');
    const actionSelect = document.getElementById('actionSelect');
    const actionContainer = document.getElementById('actionContainer');
    const productList = document.getElementById('productList');
    const selectedProducts = document.getElementById('selectedProducts');
    const onBehalf = document.getElementById('onBehalf');
    const onBehalfFields = document.getElementById('onBehalfFields');
    const userSelect = document.getElementById('userSelect');
    const userEmail = document.getElementById('userEmail');
    const submitBtn = document.getElementById('submitBtn');

    // Event delegation for checkbox changes in productList
    if (productList) {
        productList.addEventListener('change', function (e) {
            if (e.target.name === 'product_ids[]') {
                updateSelectedProducts();
                updateSubmitButton();
            }
        });
    }

    // Load action select on region change
    if (regionSelect) {
        regionSelect.addEventListener('change', function () {
            const regionId = this.value;
            if (actionContainer) {
                if (regionId) {
                    actionContainer.style.display = 'block';
                    if (actionSelect) actionSelect.value = ''; // Reset action
                    loadProductList(regionId, ''); // Clear products
                } else {
                    actionContainer.style.display = 'none';
                    loadProductList('', ''); // Clear
                }
            }
            updateSubmitButton();
        });
    }

    // Load products on action change
    if (actionSelect) {
        actionSelect.addEventListener('change', function () {
            const regionId = regionSelect ? regionSelect.value : '';
            const action = this.value;
            if (regionId && action) {
                loadProductList(regionId, action);
            } else {
                loadProductList(regionId, ''); // Clear
            }
            updateSubmitButton();
        });
    }

    // Function to load/populate product list
    function loadProductList(regionId, action) {
        if (!productList) return;
        if (!regionId || !action) {
            productList.innerHTML =
                '<div class="text-sm text-gray-500 italic py-2">Select region and action first...</div>';
            productList.classList.add('disabled');
            clearSelectedProducts();
            return;
        }

        const url = productsRoute.replace(':regionId', regionId).replace(':action', action);
        fetch(url)
            .then(response => response.json())
            .then(products => {
                if (products.length === 0) {
                    const message = (action === 'lock') ? 'No unlocked products available' :
                        'No locked products available';
                    productList.innerHTML =
                        `<div class="text-sm text-gray-500 italic py-2">${message}</div>`;
                    productList.classList.add('disabled');
                } else {
                    productList.innerHTML = '';
                    products.forEach(product => {
                        const div = document.createElement('div');
                        div.className =
                            'flex items-center p-2 border-b border-gray-100 last:border-b-0 hover:bg-gray-50';
                        div.innerHTML = `
                    <input type="checkbox" name="product_ids[]" value="${product.id}" id="prod_${product.id}" class="mr-3 h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded">
                    <label for="prod_${product.id}" class="text-sm text-gray-700 cursor-pointer flex-1 select-none">${product.sku}</label>
                `;
                        productList.appendChild(div);
                    });
                    productList.classList.remove('disabled');
                }
                clearSelectedProducts();
            })
            .catch(error => {
                console.error('Error loading products:', error);
                productList.innerHTML =
                    '<div class="text-sm text-red-500 italic py-2">Error loading products</div>';
                productList.classList.add('disabled');
                clearSelectedProducts();
                window.showToast('Failed to load products.', 'error');
            });
    }

    // Update selected products display
    function updateSelectedProducts() {
        if (!selectedProducts) return;
        const checkedBoxes = Array.from(document.querySelectorAll('input[name="product_ids[]"]:checked'));
        if (checkedBoxes.length === 0) {
            selectedProducts.innerHTML =
                '<div class="text-sm text-gray-500 italic">No products selected</div>';
            return;
        }
        let html = '';
        checkedBoxes.forEach(cb => {
            const label = cb.nextElementSibling;
            const sku = label ? label.textContent.trim() : '';
            const id = cb.value;
            html += `
        <div class="flex items-center justify-between text-sm text-gray-700 p-2 mb-1 bg-white border border-gray-200 rounded hover:bg-gray-50 transition">
            <span class="flex-1">${sku}</span>
            <button type="button" class="text-red-500 hover:text-red-700 ml-2 p-1 rounded hover:bg-red-50 transition" onclick="removeProduct(${id})" title="Remove">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>
    `;
        });
        selectedProducts.innerHTML = html;
    }

    // Global function to remove a product (exposed for onclick)
    window.removeProduct = function (productId) {
        const cb = document.getElementById(`prod_${productId}`);
        if (cb) {
            cb.checked = false;
            updateSelectedProducts();
            updateSubmitButton();
        }
    };

    function clearSelectedProducts() {
        document.querySelectorAll('input[name="product_ids[]"]').forEach(cb => cb.checked = false);
        if (selectedProducts) {
            selectedProducts.innerHTML = '<div class="text-sm text-gray-500 italic">No products selected</div>';
        }
    }

    // On behalf toggle
    if (onBehalf) {
        onBehalf.addEventListener('change', function () {
            if (onBehalfFields) {
                onBehalfFields.classList.toggle('hidden', !this.checked);
            }
        });
    }

    // Update email on user select
    if (userSelect) {
        userSelect.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            if (userEmail) {
                userEmail.value = selectedOption ? selectedOption.dataset.email || '' : '';
            }
        });
    }

    // Enable submit button
    function updateSubmitButton() {
        if (!submitBtn || !regionSelect || !actionSelect) return;
        const hasRegion = regionSelect.value.trim() !== '';
        const hasAction = actionSelect.value.trim() !== '';
        const hasProducts = document.querySelectorAll('input[name="product_ids[]"]:checked').length > 0;
        submitBtn.disabled = !(hasRegion && hasAction && hasProducts);
        if (submitBtn.disabled) {
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        } else {
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    }

    // Initial call
    updateSubmitButton();

    // Cleanup config after use
    delete window.ProductLockConfig;
}

// Field Lock Page Interactions (Conditional: Only if #lockForm exists)
function initializeFieldLockInteractions() {
    const form = document.getElementById('lockForm');
    if (!form) return;

    if (!window.FieldLockConfig) {
        console.warn('FieldLockConfig not loaded');
        return;
    }

    const { productsRoute, attributesRoute } = window.FieldLockConfig;

    const regionSelect = document.getElementById('regionSelect');
    const actionSelect = document.getElementById('actionSelect');
    const actionContainer = document.getElementById('actionContainer');
    const productSelect = document.getElementById('productSelect');
    const attributesContainer = document.getElementById('attributesContainer');
    const attributesCheckboxes = document.getElementById('attributesCheckboxes');
    const onBehalf = document.getElementById('onBehalf');
    const onBehalfFields = document.getElementById('onBehalfFields');
    const userSelect = document.getElementById('userSelect');
    const userEmail = document.getElementById('userEmail');
    const submitBtn = document.getElementById('submitBtn');

    // Load action select on region change
    if (regionSelect) {
        regionSelect.addEventListener('change', function () {
            const regionId = this.value;
            if (actionContainer) {
                if (regionId) {
                    actionContainer.style.display = 'block';
                    if (actionSelect) actionSelect.value = ''; // Reset action
                    if (productSelect) {
                        productSelect.innerHTML = '<option value="">Select action first...</option>';
                        productSelect.disabled = true;
                    }
                    if (attributesContainer) attributesContainer.style.display = 'none';
                    clearSelectedAttributes();
                } else {
                    actionContainer.style.display = 'none';
                    if (productSelect) {
                        productSelect.innerHTML = '<option value="">Select region first...</option>';
                        productSelect.disabled = true;
                    }
                    if (attributesContainer) attributesContainer.style.display = 'none';
                    clearSelectedAttributes();
                }
            }
            updateSubmitButton();
        });
    }

    // Load products on action change
    if (actionSelect) {
        actionSelect.addEventListener('change', function () {
            const regionId = regionSelect ? regionSelect.value : '';
            const action = this.value;
            if (productSelect) {
                if (regionId && action) {
                    const url = productsRoute.replace(':regionId', regionId).replace(':action', action);
                    fetch(url)
                        .then(response => response.json())
                        .then(products => {
                            productSelect.innerHTML = '';
                            if (products.length === 0) {
                                const message = (action === 'lock') ?
                                    'No products with unlocked fields available' :
                                    'No products with locked fields available';
                                productSelect.innerHTML =
                                    `<option value="" disabled>${message}</option>`;
                                productSelect.disabled = true;
                            } else {
                                products.forEach(product => {
                                    const option = document.createElement('option');
                                    option.value = product.id;
                                    option.textContent = product.sku;
                                    productSelect.appendChild(option);
                                });
                                productSelect.disabled = false;
                            }
                            if (attributesContainer) attributesContainer.style.display = 'none';
                            clearSelectedAttributes();
                        })
                        .catch(error => {
                            console.error('Error loading products:', error);
                            window.showToast('Failed to load products.', 'error');
                        });
                } else {
                    productSelect.innerHTML = '<option value="">Select action first...</option>';
                    productSelect.disabled = true;
                    if (attributesContainer) attributesContainer.style.display = 'none';
                    clearSelectedAttributes();
                }
            }
            updateSubmitButton();
        });
    }

    // Load relevant attributes checkboxes on product change
    if (productSelect) {
        productSelect.addEventListener('change', function () {
            const productId = this.value;
            const regionId = regionSelect ? regionSelect.value : '';
            const action = actionSelect ? actionSelect.value : '';
            if (attributesContainer && attributesCheckboxes) {
                if (productId && regionId && action) {
                    const url = attributesRoute
                        .replace(':productId', productId)
                        .replace(':regionId', regionId)
                        .replace(':action', action);
                    fetch(url)
                        .then(response => response.json())
                        .then(relevantAttributes => {
                            let html = '';
                            relevantAttributes.forEach(attr => {
                                html += `
                        <label class="flex items-center p-2 border-b border-gray-200 last:border-b-0 hover:bg-gray-100 rounded cursor-pointer">
                            <input type="checkbox" name="selected_attribute_ids[]" value="${attr.id}" class="mr-2 rounded">
                            <span class="text-sm text-gray-700">${attr.frontend_label}</span>
                        </label>
                    `;
                            });
                            attributesCheckboxes.innerHTML = html;
                            attributesContainer.style.display = 'block';
                        })
                        .catch(error => {
                            console.error('Error loading attributes:', error);
                            window.showToast('Failed to load attributes.', 'error');
                            attributesContainer.style.display = 'none';
                        });
                } else {
                    attributesContainer.style.display = 'none';
                    clearSelectedAttributes();
                }
            }
            updateSubmitButton();
        });
    }

    // Listen to attribute selection changes
    if (attributesCheckboxes) {
        attributesCheckboxes.addEventListener('change', function () {
            updateSubmitButton();
        });
    }

    function clearSelectedAttributes() {
        if (attributesCheckboxes) {
            attributesCheckboxes.innerHTML = '';
        }
    }

    // On behalf toggle
    if (onBehalf) {
        onBehalf.addEventListener('change', function () {
            if (onBehalfFields) {
                onBehalfFields.classList.toggle('hidden', !this.checked);
            }
        });
    }

    // Update email on user select
    if (userSelect) {
        userSelect.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            if (userEmail) {
                userEmail.value = selectedOption ? selectedOption.dataset.email || '' : '';
            }
        });
    }

    // Enable submit button
    function updateSubmitButton() {
        if (!submitBtn || !regionSelect || !actionSelect || !productSelect) return;
        const hasRegion = regionSelect.value.trim() !== '';
        const hasAction = actionSelect.value.trim() !== '';
        const hasProduct = productSelect.value !== '';
        const hasAttributes = document.querySelectorAll('input[name="selected_attribute_ids[]"]:checked').length > 0;
        submitBtn.disabled = !(hasRegion && hasAction && hasProduct && hasAttributes);
        if (submitBtn.disabled) {
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        } else {
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    }

    // Initial call
    updateSubmitButton();

    // Cleanup config after use
    delete window.FieldLockConfig;
}

// Import Export Lock Page Interactions (Conditional: Only if #lockForm exists)
function initializeImportExportLockInteractions() {
    const form = document.getElementById('lockForm');
    if (!form) return;

    const regionSelect = document.getElementById('regionSelect');
    const actionContainer = document.getElementById('actionContainer');
    const actionSelect = document.getElementById('actionSelect');
    const fileInput = document.getElementById('fileInput');
    const onBehalf = document.getElementById('onBehalf');
    const onBehalfFields = document.getElementById('onBehalfFields');
    const userSelect = document.getElementById('userSelect');
    const userEmail = document.getElementById('userEmail');
    const submitBtn = document.getElementById('submitBtn');

    // File name display update (new: fixes the issue)
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            const fileNameSpan = document.getElementById('upload-file-name');
            if (fileNameSpan) {
                fileNameSpan.textContent = this.files.length ? this.files[0].name : 'No file chosen';
            }
            updateSubmitButton();
        });
    }

    // Show action container on region selection
    if (regionSelect) {
        regionSelect.addEventListener('change', function () {
            const regionId = this.value;
            if (actionContainer) {
                if (regionId) {
                    actionContainer.style.display = 'block';
                    if (actionSelect) actionSelect.value = '';
                    if (fileInput) fileInput.value = '';
                } else {
                    actionContainer.style.display = 'none';
                    if (fileInput) fileInput.value = '';
                }
            }
            updateSubmitButton();
        });
    }

    // Show file input on action selection
    if (actionSelect) {
        actionSelect.addEventListener('change', function () {
            const action = this.value;
            if (fileInput) {
                if (action) {
                    fileInput.disabled = false;
                } else {
                    fileInput.value = '';
                    fileInput.disabled = true;
                }
            }
            updateSubmitButton();
        });
    }

    // On behalf toggle
    if (onBehalf) {
        onBehalf.addEventListener('change', function () {
            if (onBehalfFields) {
                onBehalfFields.classList.toggle('hidden', !this.checked);
            }
        });
    }

    // Update email on user select
    if (userSelect) {
        userSelect.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            if (userEmail) {
                userEmail.value = selectedOption ? selectedOption.dataset.email || '' : '';
            }
        });
    }

    // Enable submit button if all required fields are filled
    function updateSubmitButton() {
        if (!submitBtn || !regionSelect || !actionSelect || !fileInput) return;
        const hasRegion = regionSelect.value.trim() !== '';
        const hasAction = actionSelect.value.trim() !== '';
        const hasFile = fileInput.files.length > 0;
        submitBtn.disabled = !(hasRegion && hasAction && hasFile);
        if (submitBtn.disabled) {
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        } else {
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    }

    // Initial state
    updateSubmitButton();
}

// Field Level Import Lock Page Interactions (Conditional: Only if #fieldLockForm exists)
function initializeFieldLevelImportLockInteractions() {
    const form = document.getElementById('fieldLockForm');
    if (!form) return;

    const regionSelect = document.getElementById('regionSelect');
    const actionContainer = document.getElementById('actionContainer');
    const actionSelect = document.getElementById('actionSelect');
    const fileInput = document.getElementById('fileInput');
    const onBehalf = document.getElementById('onBehalf');
    const onBehalfFields = document.getElementById('onBehalfFields');
    const userSelect = document.getElementById('userSelect');
    const userEmail = document.getElementById('userEmail');
    const submitBtn = document.getElementById('submitBtn');

    // File name display update (fixes the issue)
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            const fileNameSpan = document.getElementById('upload-file-name-2');
            if (fileNameSpan) {
                fileNameSpan.textContent = this.files.length ? this.files[0].name : 'No file chosen';
            }
            updateSubmitButton();
        });
    }

    // Show action container on region selection
    if (regionSelect) {
        regionSelect.addEventListener('change', function () {
            const regionId = this.value;
            if (actionContainer) {
                if (regionId) {
                    actionContainer.style.display = 'block';
                    if (actionSelect) actionSelect.value = '';
                    if (fileInput) fileInput.value = '';
                } else {
                    actionContainer.style.display = 'none';
                    if (fileInput) fileInput.value = '';
                }
            }
            updateSubmitButton();
        });
    }

    // Show file input on action selection
    if (actionSelect) {
        actionSelect.addEventListener('change', function () {
            const action = this.value;
            if (fileInput) {
                if (action) {
                    fileInput.disabled = false;
                } else {
                    fileInput.value = '';
                    fileInput.disabled = true;
                }
            }
            updateSubmitButton();
        });
    }

    // On behalf toggle
    if (onBehalf) {
        onBehalf.addEventListener('change', function () {
            if (onBehalfFields) {
                onBehalfFields.classList.toggle('hidden', !this.checked);
            }
        });
    }

    // Update email on user select
    if (userSelect) {
        userSelect.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            if (userEmail) {
                userEmail.value = selectedOption ? selectedOption.dataset.email || '' : '';
            }
        });
    }

    // Enable submit button if all required fields are filled
    function updateSubmitButton() {
        if (!submitBtn || !regionSelect || !actionSelect || !fileInput) return;
        const hasRegion = regionSelect.value.trim() !== '';
        const hasAction = actionSelect.value.trim() !== '';
        const hasFile = fileInput.files.length > 0;
        submitBtn.disabled = !(hasRegion && hasAction && hasFile);
        if (submitBtn.disabled) {
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        } else {
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    }

    // Initial state
    updateSubmitButton();
}

// Dashboard Page Interactions (Conditional: Always run if on dashboard, or check for #regionSelector)
function initializeDashboardInteractions() {
    const regionSelector = document.getElementById('regionSelector');
    const loadingIndicator = document.getElementById('loading-indicator');
    if (!regionSelector || !window.DashboardConfig) return;

    const { dataRoute } = window.DashboardConfig;

    // Load dashboard data
    function loadDashboardData(regionId = 'all') {
        // Show loading
        if (loadingIndicator) loadingIndicator.classList.remove('hidden');

        fetch(`${dataRoute}?region_id=${regionId}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
            .then(response => response.json())
            .then(data => {
                updateOverviewStats(data.overview);
                updateSecondaryStats(data.secondary_stats);
                updateDataCompletion(data.data_completion);
                updateLockingStatus(data.locking_status);
                updateRecentActivities(data.recent_activities);
                updateRecentImports(data.recent_imports);

                // Hide loading
                if (loadingIndicator) loadingIndicator.classList.add('hidden');

                // Refresh icons
                if (typeof lucide !== 'undefined') lucide.createIcons();
            })
            .catch(error => {
                console.error('Error loading dashboard data:', error);
                if (loadingIndicator) loadingIndicator.classList.add('hidden');
                window.showToast('Error loading dashboard data. Please refresh the page.', 'error');
            });
    }

    // Update overview stats
    function updateOverviewStats(overview) {
        const totalRegionsEl = document.getElementById('stat-total-regions');
        const totalProductsEl = document.getElementById('stat-total-products');
        const completeProductsEl = document.getElementById('stat-complete-products');
        const completionPercentageEl = document.getElementById('stat-completion-percentage');
        const totalUsersEl = document.getElementById('stat-total-users');
        if (totalRegionsEl) totalRegionsEl.textContent = overview.total_regions;
        if (totalProductsEl) totalProductsEl.textContent = overview.total_products;
        if (completeProductsEl) completeProductsEl.textContent = overview.complete_products;
        if (completionPercentageEl) completionPercentageEl.textContent = overview.completion_percentage + '% Completion';
        if (totalUsersEl) totalUsersEl.textContent = overview.total_users;
    }

    // Update secondary stats
    function updateSecondaryStats(stats) {
        const ftpStoresEl = document.getElementById('stat-ftp-stores');
        const newProductsEl = document.getElementById('stat-new-products');
        const lockedProductsEl = document.getElementById('stat-locked-products');
        if (ftpStoresEl) ftpStoresEl.textContent = stats.ftp_stores;
        if (newProductsEl) newProductsEl.textContent = stats.new_products_today;
        if (lockedProductsEl) lockedProductsEl.textContent = stats.locked_products_today;
    }

    // Update data completion
    function updateDataCompletion(completion) {
        const container = document.getElementById('data-completion-container');
        if (!container) return;
        if (!completion || completion.length === 0) {
            container.innerHTML = '<div class="text-center py-8 text-gray-400">No data available</div>';
            return;
        }

        let html = '<div class="space-y-4">';
        completion.forEach(item => {
            const colorClass = item.percentage >= 90 ? 'bg-primary' :
                item.percentage >= 70 ? 'bg-yellow-500' :
                    'bg-red-500';

            html += `
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-gray-700">${item.label}</span>
                        <span class="text-sm font-semibold text-gray-900">${item.filled}/${item.total} (${item.percentage}%)</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="${colorClass} h-2 rounded-full" style="width: ${item.percentage}%"></div>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    }

    // Update locking status
    function updateLockingStatus(locking) {
        const container = document.getElementById('locking-status-container');
        if (!container) return;

        let html = `
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium text-gray-700">Full Product Locks</span>
                    <span class="text-sm font-semibold text-gray-900">${locking.full_locks} (${locking.full_locks_percentage}%)</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-red-500 h-2 rounded-full" style="width: ${locking.full_locks_percentage}%"></div>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium text-gray-700">Region-wise Locks</span>
                    <span class="text-sm font-semibold text-gray-900">${locking.regionwise_locks} (${locking.regionwise_locks_percentage}%)</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-orange-500 h-2 rounded-full" style="width: ${locking.regionwise_locks_percentage}%"></div>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium text-gray-700">Attribute-level Locks</span>
                    <span class="text-sm font-semibold text-gray-900">${locking.attribute_locks} (${locking.attribute_locks_percentage}%)</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-yellow-500 h-2 rounded-full" style="width: ${locking.attribute_locks_percentage}%"></div>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium text-gray-700">Unlocked Products</span>
                    <span class="text-sm font-semibold text-gray-900">${locking.unlocked_products} (${locking.unlocked_percentage}%)</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-primary h-2 rounded-full" style="width: ${locking.unlocked_percentage}%"></div>
                </div>
            </div>
        `;

        container.innerHTML = html;
        const totalLockedEl = document.getElementById('stat-total-locked');
        const totalUnlockedEl = document.getElementById('stat-total-unlocked');
        if (totalLockedEl) totalLockedEl.textContent = locking.total_locked;
        if (totalUnlockedEl) totalUnlockedEl.textContent = locking.unlocked_products;
    }

    // Update recent activities
    function updateRecentActivities(activities) {
        const container = document.getElementById('recent-activities-container');
        if (!container) return;
        if (!activities || activities.length === 0) {
            container.innerHTML = '<div class="text-center py-8 text-gray-400">No recent activities</div>';
            return;
        }

        let html = '<div class="space-y-4">';
        activities.forEach(activity => {
            const iconMap = {
                'import': { icon: 'upload', color: 'green' },
                'lock': { icon: 'lock', color: 'red' },
                'update': { icon: 'edit', color: 'blue' }
            };
            const config = iconMap[activity.activity_type] || { icon: 'activity', color: 'gray' };

            html += `
                <div class="flex items-start gap-3">
                    <div class="bg-${config.color}-100 rounded-full p-2 mt-1">
                        <i data-lucide="${config.icon}" class="w-4 h-4 text-${config.color}-600"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm text-gray-900 font-medium">${activity.description}</p>
                        <p class="text-xs text-gray-400 mt-1">${formatDate(activity.created_at)}</p>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    }

    // Update recent imports
    function updateRecentImports(imports) {
        const container = document.getElementById('recent-imports-container');
        if (!container) return;
        if (!imports || imports.length === 0) {
            container.innerHTML = '<div class="text-center py-8 text-gray-400">No recent imports</div>';
            return;
        }

        let html = '<div class="space-y-4">';
        imports.forEach(imp => {
            const statusMap = {
                0: { label: 'Pending', class: 'bg-yellow-100 text-yellow-700' },
                1: { label: 'Completed', class: 'bg-green-100 text-green-700' },
                2: { label: 'Failed', class: 'bg-red-100 text-red-700' },
                3: { label: 'In Progress', class: 'bg-blue-100 text-blue-700' }
            };
            const status = statusMap[imp.status] || statusMap[0];

            html += `
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-medium text-gray-900 truncate max-w-[80%]">${imp.filename}</span>
                        <span class="px-2 py-1 ${status.class} text-xs font-medium rounded">${status.label}</span>
                    </div>
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>Region: ${imp.region_name}</span>
                        <span>${imp.success_count} items</span>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    }

    // Helper: Format date
    function formatDate(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);

        if (diffMins < 1) return 'Just now';
        if (diffMins < 60) return `${diffMins} minute${diffMins > 1 ? 's' : ''} ago`;

        const diffHours = Math.floor(diffMins / 60);
        if (diffHours < 24) return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;

        const diffDays = Math.floor(diffHours / 24);
        if (diffDays < 7) return `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;

        return date.toLocaleDateString();
    }

    // Region selector change event
    if (regionSelector) {
        regionSelector.addEventListener('change', function () {
            loadDashboardData(this.value);
        });
    }

    // Initial load
    loadDashboardData('all');

    // Auto-refresh every 5 minutes (optional)
    setInterval(() => {
        loadDashboardData(regionSelector ? regionSelector.value : 'all');
    }, 300000);
}



// FCM/Notifications (stub; expand with your Firebase config)
document.addEventListener('DOMContentLoaded', () => {
    // Global interactions init
    initializeAllInteractions();

    // Language-specific init (conditional)
    initializeLanguageInteractions();

    // Permissions-specific init (conditional)
    initializePermissionsInteractions();

    // Roles-specific init (conditional)
    initializeRolesInteractions();

    // Stores-specific init (conditional)
    initializeStoresInteractions();

    // Role permissions-specific init (conditional)
    initializeRolePermissionsInteractions();

    // Users-specific init (conditional)
    initializeUsersInteractions();

    // Products-specific init (conditional)
    initializeProductsInteractions();

    // Product Create-specific init (conditional)
    initializeProductCreate();

    initializeImportExportInteractions();

    initializeFtpImportInteractions();

    initializeProductImageUploadInteractions();

    initializeImageImportInteractions();

    initializeFtpImageImportInteractions();

    initializeProductLockInteractions();

    initializeFieldLockInteractions();

    initializeImportExportLockInteractions();

    initializeFieldLevelImportLockInteractions();

    initializeDashboardInteractions();

    // Initialize global delete handlers for AJAX toasts
    window.initDeleteHandlers();

    // Responsive load (from appService)
    if (window.innerWidth < 768) {
        // Mobile adjustments
    }
    // FCM init (if you need)
    // if ('serviceWorker' in navigator && 'Notification' in window) { ... }
});




// Global axios setup
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
