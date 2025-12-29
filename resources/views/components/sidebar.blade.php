<div id="sidebarInner"
    class="fixed left-0 top-16 bottom-0 w-[255px] bg-white border-r border-gray-200 overflow-y-auto
                    transform transition-transform duration-300 ease-in-out translate-x-0">
    <nav class="py-4 px-3">
        @php
            $user = auth()->user();
        @endphp

        <!-- Dashboard -->
        @if (auth()->check() && auth()->user()->hasPermission('dashboard'))
            {{-- <div class="sidebar-section-header mt-0">Dashboard</div> --}}
            <a href="{{ route('admin.dashboard') }}"
                class="sidebar-menu-item {{ Route::is('admin.dashboard') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    data-lucide="layout-dashboard" class="lucide lucide-layout-dashboard lucide-icon w-5 h-5">
                    <rect width="7" height="9" x="3" y="3" rx="1"></rect>
                    <rect width="7" height="5" x="14" y="3" rx="1"></rect>
                    <rect width="7" height="9" x="14" y="12" rx="1"></rect>
                    <rect width="7" height="5" x="3" y="16" rx="1"></rect>
                </svg>
                <span class="flex-1 text-sm">Dashboard</span>
            </a>
        @endif

        @if (
            $user &&
                ($user->hasPermission('products') ||
                    $user->hasPermission('import-export') ||
                    $user->hasPermission('import-export-ftp')))
            <!-- PRODUCT & STOCK -->
            <div class="sidebar-section-header">PRODUCTS</div>
            @if ($user->hasPermission('products'))
                <a href="{{ route('admin.products.index') }}"
                    class="sidebar-menu-item {{ Route::is('admin.products.*') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="package" class="lucide lucide-package lucide-icon w-5 h-5">
                        <path
                            d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z">
                        </path>
                        <path d="M12 22V12"></path>
                        <polyline points="3.29 7 12 12 20.71 7"></polyline>
                        <path d="m7.5 4.27 9 5.15"></path>
                    </svg>
                    <span class="flex-1 text-sm">Products</span>
                </a>
            @endif
            @if ($user->hasPermission('import-export'))
                <a href="{{ route('admin.import-export.index') }}"
                    class="sidebar-menu-item {{ Route::is('admin.import-export.index') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="file-down"
                        class="lucide lucide-file-down lucide-icon w-5 h-5">
                        <path
                            d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z">
                        </path>
                        <path d="M14 2v5a1 1 0 0 0 1 1h5"></path>
                        <path d="M12 18v-6"></path>
                        <path d="m9 15 3 3 3-3"></path>
                    </svg>
                    <span class="flex-1 text-sm">Import Export</span>
                </a>
            @endif
            @if ($user->hasPermission('import-export-ftp'))
                <a href="{{ route('admin.import-export.ftp-import') }}"
                    class="sidebar-menu-item {{ in_array(Route::currentRouteName(), ['admin.import-export.ftp-import', 'admin.import-export.ftp-import.index']) ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="upload" class="lucide lucide-upload lucide-icon w-5 h-5">
                        <path d="M12 3v12"></path>
                        <path d="m17 8-5-5-5 5"></path>
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    </svg>
                    <span class="flex-1 text-sm">FTP Import Export</span>
                </a>
                {{-- <a href="{{ route('admin.unified-ftp-import.index') }}"
                    class="sidebar-menu-item {{ Route::is('admin.unified-ftp-import.*') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" class="w-5 h-5">
                        <path d="M12 3v12"></path>
                        <path d="m17 8-5-5-5 5"></path>
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    </svg>
                    <span class="flex-1 text-sm">Unified FTP Import</span>
                </a> --}}
            @endif
        @endif
        @if ($user && $user->hasPermission('price-stock'))
            <!-- PRICE & STOCK -->
            <div class="sidebar-section-header">PRICE & STOCK</div>
            <a href="{{ route('admin.price-stock.index') }}"
                class="sidebar-menu-item {{ Route::is('admin.price-stock.*') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    data-lucide="dollar-sign" class="lucide lucide-dollar-sign lucide-icon w-5 h-5">
                    <line x1="12" x2="12" y1="2" y2="22"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
                <span class="flex-1 text-sm">Price & Stock</span>
            </a>
        @endif

        @if ($user && $user->hasPermission('csv-converter'))
            <!-- Converter -->
            <div class="sidebar-section-header">Converter</div>
            <a href="{{ route('admin.csv-converter.index') }}"
                class="sidebar-menu-item {{ Route::is('admin.csv-converter.*') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    data-lucide="repeat" class="lucide lucide-repeat lucide-icon w-5 h-5">
                    <path d="m17 2 4 4-4 4"></path>
                    <path d="M3 11v-1a4 4 0 0 1 4-4h14"></path>
                    <path d="m7 22-4-4 4-4"></path>
                    <path d="M21 13v1a4 4 0 0 1-4 4H3"></path>
                </svg>
                <span class="flex-1 text-sm">Magento to Simple</span>
            </a>
        @endif

        @if (
            $user &&
                ($user->hasPermission('product-images') ||
                    $user->hasPermission('import-export-csv-image') ||
                    $user->hasPermission('import-export-ftp-image')))
            <!-- PRODUCT IMAGES -->
            <div class="sidebar-section-header">PRODUCT IMAGES</div>
            @if ($user->hasPermission('product-images'))
                <a href="{{ route('admin.product-images.manage') }}"
                    class="sidebar-menu-item {{ Route::is('admin.product-images.manage') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="image" class="lucide lucide-image lucide-icon w-5 h-5">
                        <rect width="18" height="18" x="3" y="3" rx="2" ry="2"></rect>
                        <circle cx="9" cy="9" r="2"></circle>
                        <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"></path>
                    </svg>
                    <span class="flex-1 text-sm">Manual Image Upload</span>
                </a>
            @endif
            @if ($user->hasPermission('import-export-csv-image'))
                <a href="{{ route('admin.import-export.images.index') }}"
                    class="sidebar-menu-item {{ Route::is('admin.import-export.images*') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="file-spreadsheet"
                        class="lucide lucide-file-spreadsheet lucide-icon w-5 h-5">
                        <path
                            d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z">
                        </path>
                        <path d="M14 2v5a1 1 0 0 0 1 1h5"></path>
                        <path d="M8 13h2"></path>
                        <path d="M14 13h2"></path>
                        <path d="M8 17h2"></path>
                        <path d="M14 17h2"></path>
                    </svg>
                    <span class="flex-1 text-sm">CSV Image Import</span>
                </a>
            @endif
            @if ($user->hasPermission('import-export-ftp-image'))
                <a href="{{ route('admin.import-export.ftp-image-import.index') }}"
                    class="sidebar-menu-item {{ Route::is('admin.import-export.ftp-image-import*') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="upload"
                        class="lucide lucide-upload lucide-icon w-5 h-5">
                        <path d="M12 3v12"></path>
                        <path d="m17 8-5-5-5 5"></path>
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    </svg>
                    <span class="flex-1 text-sm">FTP Image Import</span>
                </a>
            @endif
        @endif

        @if ($user && ($user->hasPermission('product-locks') || $user->hasPermission('field-locks')))
            <!-- LOCKING PRODUCTS -->
            <div class="sidebar-section-header">LOCKING PRODUCTS</div>
            @if ($user->hasPermission('product-locks'))
                <a href="{{ route('admin.product-locks.full') }}"
                    class="sidebar-menu-item {{ Route::is('admin.product-locks.full') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="lock" class="lucide lucide-lock lucide-icon w-5 h-5">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span class="flex-1 text-sm">Full Product Locking</span>
                </a>
            @endif
            @if ($user->hasPermission('field-locks'))
                <a href="{{ route('admin.field-locks.index') }}"
                    class="sidebar-menu-item {{ Route::is('admin.field-locks.*') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="key" class="lucide lucide-key lucide-icon w-5 h-5">
                        <path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"></path>
                        <path d="m21 2-9.6 9.6"></path>
                        <circle cx="7.5" cy="15.5" r="5.5"></circle>
                    </svg>
                    <span class="flex-1 text-sm">Field Level Lock</span>
                </a>
            @endif
        @endif

        @if ($user && ($user->hasPermission('import-export-lock') || $user->hasPermission('import-export-lock-field-level')))
            <!-- IMPORT EXPORT LOCKING -->
            <div class="sidebar-section-header">IMPORT EXPORT LOCKING</div>
            @if ($user->hasPermission('import-export-lock'))
                <a href="{{ route('admin.import-export-lock.full') }}"
                    class="sidebar-menu-item {{ Route::is('admin.import-export-lock.full') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="lock" class="lucide lucide-lock lucide-icon w-5 h-5">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span class="flex-1 text-sm">Full Product Import Lock</span>
                </a>
            @endif
            @if ($user->hasPermission('import-export-lock-field-level'))
                <a href="{{ route('admin.import-export-lock.field') }}"
                    class="sidebar-menu-item {{ Route::is('admin.import-export-lock.field') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="key" class="lucide lucide-key lucide-icon w-5 h-5">
                        <path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"></path>
                        <path d="m21 2-9.6 9.6"></path>
                        <circle cx="7.5" cy="15.5" r="5.5"></circle>
                    </svg>
                    <span class="flex-1 text-sm">Field Level Import Lock</span>
                </a>
            @endif
        @endif

        @if (
            $user &&
                ($user->hasPermission('import-history') ||
                    $user->hasPermission('image-history') ||
                    $user->hasPermission('locking-history') ||
                    $user->hasPermission('unlock-history')))
            <!-- History & Logs -->
            <div class="sidebar-section-header">History & Logs</div>
            @if ($user->hasPermission('import-history'))
                <a href="{{ route('admin.import-export.history') }}"
                    class="sidebar-menu-item {{ Route::is('admin.import-export.history*') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="file-text"
                        class="lucide lucide-file-text lucide-icon w-5 h-5">
                        <path
                            d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z">
                        </path>
                        <path d="M14 2v5a1 1 0 0 0 1 1h5"></path>
                        <path d="M10 9H8"></path>
                        <path d="M16 13H8"></path>
                        <path d="M16 17H8"></path>
                    </svg>
                    <span class="flex-1 text-sm">Import History</span>
                </a>
            @endif
            @if ($user->hasPermission('image-history'))
                <a href="{{ route('admin.import-export.image-history') }}"
                    class="sidebar-menu-item {{ Route::is('admin.import-export.image-history*') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="image" class="lucide lucide-image lucide-icon w-5 h-5">
                        <rect width="18" height="18" x="3" y="3" rx="2" ry="2"></rect>
                        <circle cx="9" cy="9" r="2"></circle>
                        <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"></path>
                    </svg>
                    <span class="flex-1 text-sm">Upload Image History</span>
                </a>
            @endif
            @if ($user->hasPermission('locking-history'))
                <a href="{{ route('admin.product-locks.history') }}"
                    class="sidebar-menu-item {{ Route::is('admin.product-locks.history*') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="lock" class="lucide lucide-lock lucide-icon w-5 h-5">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span class="flex-1 text-sm">Locking History</span>
                </a>
            @endif
            @if ($user->hasPermission('unlock-history'))
                <a href="{{ route('admin.product-locks.unlock-history') }}"
                    class="sidebar-menu-item {{ Route::is('admin.product-locks.unlock-history') ? 'active' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" data-lucide="lock-open"
                        class="lucide lucide-lock-open lucide-icon w-5 h-5">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 9.9-1"></path>
                    </svg>
                    <span class="flex-1 text-sm">Unlock History</span>
                </a>
            @endif
        @endif

        @php
            $user = auth()->user();

            // List of all settings with corresponding permissions and routes
            $settingsPages = [
                ['name' => 'Languages', 'route' => 'admin.languages.index', 'permission' => 'languages'],
                ['name' => 'Regions', 'route' => 'admin.regions.index', 'permission' => 'regions'],
                ['name' => 'Role & Permissions', 'route' => 'admin.roles.index', 'permission' => 'roles'],
                ['name' => 'Permissions', 'route' => 'admin.permissions.index', 'permission' => 'permissions'],
                ['name' => 'Stores', 'route' => 'admin.stores.index', 'permission' => 'stores'],
                ['name' => 'Attributes', 'route' => 'admin.attributes.index', 'permission' => 'attribute'],
            ];

            // Get the first page user has permission to access
            $firstSettingsPage = collect($settingsPages)->first(
                fn($item) => $user && $user->hasPermission($item['permission']),
            );
        @endphp

        @if ($firstSettingsPage)
            <!-- SETUP -->
            <div class="sidebar-section-header">SETUP</div>
            <a href="{{ route($firstSettingsPage['route']) }}"
                class="sidebar-menu-item {{ request()->is('admin/settings/*') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round" data-lucide="settings"
                    class="lucide lucide-settings lucide-icon w-5 h-5">
                    <path
                        d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915">
                    </path>
                    <circle cx="12" cy="12" r="3"></circle>
                </svg>
                <span class="flex-1 text-sm">Settings</span>
            </a>
        @endif

    </nav>
</div>
<script>
    // Initialize Sidebar Toggle
    function initSidebarToggle() {
        let isSidebarOpen = true;

        const toggleBtn = document.getElementById('toggleSidebar');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                const sidebar = document.getElementById('sidebarInner');
                const mainContent = document.getElementById('main-content');
                const toggleIcon = toggleBtn.querySelector('i');

                isSidebarOpen = !isSidebarOpen;

                if (isSidebarOpen) {
                    // Show sidebar
                    sidebar.classList.remove("-translate-x-full");
                    sidebar.classList.add("translate-x-0");

                    // Move main content
                    mainContent.classList.add("ml-[255px]");
                    mainContent.classList.remove("ml-0");

                    toggleIcon.classList.remove("fa-bars");
                    toggleIcon.classList.add("fa-align-left");
                } else {
                    // Hide sidebar
                    sidebar.classList.remove("translate-x-0");
                    sidebar.classList.add("-translate-x-full");

                    // Reset main content
                    mainContent.classList.remove("ml-[255px]");
                    mainContent.classList.add("ml-0");

                    toggleIcon.classList.remove("fa-align-left");
                    toggleIcon.classList.add("fa-bars");
                }
            });
        }
    }
</script>
