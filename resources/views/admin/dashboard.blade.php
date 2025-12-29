{{-- resources/views/admin/dashboard.blade.php --}}
@extends('layouts.app')
@section('title', 'Admin Dashboard')

@section('content')
<div class="p-6">
    <!-- Greeting & Alert -->
    <div class="mb-6">
        {{-- <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
            <p class="text-sm font-medium text-red-800">Reminder!</p>
            <p class="text-sm text-red-700">Dummy data will be reset in every 60 minutes.</p>
        </div> --}}

        <h1 class="text-2xl font-semibold text-primary mb-1">Good Evening!</h1>
        <p class="text-gray-600">{{ auth()->user()->name }}</p>
    </div>

    <!-- Region Selector -->
    <div class="mb-6">
        <div class="inline-flex items-center gap-2 bg-white border border-gray-300 rounded-lg px-4 py-2">
            <i data-lucide="globe" class="w-4 h-4 text-gray-500"></i>
            <select id="regionSelector" class="text-sm font-medium text-gray-700 border-none focus:outline-none cursor-pointer">
                <option value="all">All Regions</option>
                @foreach(\App\Models\Region::where('status', 1)->get() as $region)
                    <option value="{{ $region->id }}">{{ $region->name }}</option>
                @endforeach
            </select>
        </div>

        <!-- Loading indicator -->
        <div id="loading-indicator" class="hidden ml-4 inline-flex items-center">
            <svg class="animate-spin h-5 w-5 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="ml-2 text-sm text-gray-600">Loading...</span>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
        <!-- Total Regions -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium mb-1">Total Regions</p>
                    <h3 class="text-3xl font-bold" id="stat-total-regions">--</h3>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-3">
                    <i data-lucide="globe" class="w-8 h-8"></i>
                </div>
            </div>
        </div>

        <!-- Total Products -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm font-medium mb-1">Total Products</p>
                    <h3 class="text-3xl font-bold" id="stat-total-products">--</h3>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-3">
                    <i data-lucide="package" class="w-8 h-8"></i>
                </div>
            </div>
        </div>

        <!-- Complete Products -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium mb-1">Complete Products</p>
                    <h3 class="text-3xl font-bold" id="stat-complete-products">--</h3>
                    <p class="text-xs text-green-100 mt-1" id="stat-completion-percentage">--% Completion</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-3">
                    <i data-lucide="check-circle" class="w-8 h-8"></i>
                </div>
            </div>
        </div>

        <!-- Total Users -->
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-orange-100 text-sm font-medium mb-1">Total Users</p>
                    <h3 class="text-3xl font-bold" id="stat-total-users">--</h3>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-3">
                    <i data-lucide="users" class="w-8 h-8"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <!-- Total FTP Stores -->
        <div class="bg-white rounded-lg p-6 border border-gray-200 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="bg-cyan-100 rounded-full p-3">
                    <i data-lucide="server" class="w-6 h-6 text-cyan-600"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 font-medium">FTP Stores</p>
                    <h4 class="text-2xl font-bold text-gray-900" id="stat-ftp-stores">--</h4>
                </div>
            </div>
        </div>

        <!-- Today's New Products -->
        <div class="bg-white rounded-lg p-6 border border-gray-200 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="bg-green-100 rounded-full p-3">
                    <i data-lucide="plus-circle" class="w-6 h-6 text-green-600"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 font-medium">New Products Today</p>
                    <h4 class="text-2xl font-bold text-gray-900" id="stat-new-products">--</h4>
                </div>
            </div>
        </div>

        <!-- Today's Locked Products -->
        <div class="bg-white rounded-lg p-6 border border-gray-200 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="bg-red-100 rounded-full p-3">
                    <i data-lucide="lock" class="w-6 h-6 text-red-600"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 font-medium">Locked Products Today</p>
                    <h4 class="text-2xl font-bold text-gray-900" id="stat-locked-products">--</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Completion & Locking Status -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Data Completion Status -->
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Data Completion Status</h3>
                <p class="text-sm text-gray-500 mt-1">Attribute completion across products</p>
            </div>
            <div class="p-6" id="data-completion-container">
                <!-- Dynamic content loaded here -->
                <div class="text-center py-8 text-gray-400">Loading...</div>
            </div>
        </div>

        <!-- Locking Status -->
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Locking Status</h3>
                <p class="text-sm text-gray-500 mt-1">Product and attribute lock distribution</p>
            </div>
            <div class="p-6">
                <div class="space-y-4" id="locking-status-container">
                    <!-- Dynamic content loaded here -->
                    <div class="text-center py-8 text-gray-400">Loading...</div>
                </div>

                <!-- Lock Stats Summary -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="text-center">
                            <p class="text-2xl font-bold text-red-600" id="stat-total-locked">--</p>
                            <p class="text-xs text-gray-500 mt-1">Total Locked</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-primary" id="stat-total-unlocked">--</p>
                            <p class="text-xs text-gray-500 mt-1">Total Unlocked</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities & Import Status -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Recent Activities -->
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Recent Activities</h3>
            </div>
            <div class="p-6">
                <div class="space-y-4" id="recent-activities-container">
                    <!-- Dynamic content loaded here -->
                    <div class="text-center py-8 text-gray-400">Loading...</div>
                </div>
            </div>
        </div>

        <!-- Import Status -->
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Recent Imports</h3>
            </div>
            <div class="p-6">
                <div class="space-y-4" id="recent-imports-container">
                    <!-- Dynamic content loaded here -->
                    <div class="text-center py-8 text-gray-400">Loading...</div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        window.DashboardConfig = {
            dataRoute: '{{ route('admin.dashboard.data') }}'
        };
    </script>
@endpush
@endsection
