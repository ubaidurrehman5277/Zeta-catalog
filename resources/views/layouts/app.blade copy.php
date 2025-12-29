<!-- FILE 1: resources/views/layouts/app.blade.php (updated: moved jQuery and DataTables to head for early loading) -->
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'StoreKing')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/styles.css') }}">

    <!-- DataTables CSS (global for products page) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">

    <!-- ADD: Toastify CSS (global, for styling toasts) -->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">

    <!-- jQuery and DataTables JS (moved to head for early loading to ensure $ is defined) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <!-- OPTIONAL: Remove if SweetAlert2 not used elsewhere -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Lucide Icons (global for dashboard and elsewhere) -->
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: 'rgb(1, 190, 95)',
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-gray-50">
    @include('components.topbar')

    <div class="flex">
        @include('components.sidebar')

        <div class="flex-1 ml-[255px] mt-[64px] transition-all duration-300" id="main-content">
            <!-- Add this new breadcrumb section -->
            @hasSection('breadcrumb')
                <div class="p-6 ">
                    @yield('breadcrumb')
                </div>
            @endif
            @yield('content')
        </div>
    </div>

    @stack('modals')
    @stack('scripts')

    <!-- ADD: Toastify JS (global, load before toasts for availability) -->
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

    <!-- ADD: Global Toast Notifications (triggers on session('success')/'error' – works everywhere) -->
    @include('components.toast-notifications')

    <!-- Vite: Load the single main JS file (global + page-specific) -->
    @vite('resources/js/app.js')
</body>

</html>
