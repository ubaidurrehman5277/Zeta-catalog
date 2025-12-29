{{-- resources/views/admin/product-locks/full.blade.php --}}
@extends('layouts.app')

@section('title', 'Full Product Locking')

@section('breadcrumb')
    <div class="">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Full Product Locking</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">
        <h2 class="text-lg font-semibold text-gray-700 mb-4">Full Product Locking</h2>

        @php
            $user = auth()->user();
        @endphp

        @if ($user->canCreate('product-locks'))
            <form action="{{ route('admin.product-locks.full-lock') }}" method="POST" id="lockForm">
                @csrf

                <!-- Region and Action Selection -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block font-medium text-gray-700 mb-2">Select Region <span class="text-red-500">*</span></label>
                        <select name="region_id" id="regionSelect" class="form-input" required>
                            <option value="">Choose a region...</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}">{{ $region->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="actionContainer" style="display: none;">
                        <label class="block font-medium text-gray-700 mb-2">Action <span class="text-red-500">*</span></label>
                        <select name="action" id="actionSelect" class="form-input" required>
                            <option value="">Choose action...</option>
                            <option value="lock">Lock Products</option>
                            <option value="unlock">Unlock Products</option>
                        </select>
                    </div>
                </div>

                <!-- Statistics Row -->
                <div id="statsRow" class="hidden mb-6 grid grid-cols-3 gap-4">
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="text-sm text-blue-600 font-medium">Total Products</div>
                        <div class="text-2xl font-bold text-blue-700" id="totalProducts">0</div>
                    </div>
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <div class="text-sm text-green-600 font-medium">Unlocked</div>
                        <div class="text-2xl font-bold text-green-700" id="unlockedProducts">0</div>
                    </div>
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                        <div class="text-sm text-red-600 font-medium">Locked</div>
                        <div class="text-2xl font-bold text-red-700" id="lockedProducts">0</div>
                    </div>
                </div>

                <!-- Products DataTable Section -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Available Products (DataTable) -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block font-medium text-gray-700">Select Products <span class="text-red-500">*</span></label>
                            <div class="flex items-center gap-2">
                                <button type="button" id="selectAllBtn" class="text-xs text-emerald-600 hover:text-emerald-700 font-medium" style="display: none;">
                                    Select All
                                </button>
                                <button type="button" id="deselectAllBtn" class="text-xs text-red-600 hover:text-red-700 font-medium" style="display: none;">
                                    Deselect All
                                </button>
                            </div>
                        </div>
                        <div class="border rounded-lg overflow-hidden">
                            <!-- Search Box -->
                            <div class="p-3 bg-gray-50 border-b">
                                <input type="text" id="productSearch" placeholder="Search SKU..."
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm">
                            </div>

                            <!-- DataTable Container -->
                            <div style="height: 400px; overflow-y: auto;" id="productTableContainer">
                                <table id="productsTable" class="w-full">
                                    <thead class="bg-gray-100 sticky top-0">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600 w-12"></th>
                                            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600">SKU</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="2" class="px-4 py-8 text-center text-sm text-gray-500 italic">
                                                Select region and action first...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <div class="px-4 py-2 bg-gray-50 border-t flex items-center justify-between">
                                <div class="text-xs text-gray-600" id="tableInfo">Showing 0 to 0 of 0 entries</div>
                                <div id="paginationContainer"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Selected Products -->
                    <div>
                        <label class="block font-medium text-gray-700 mb-2">
                            Selected Products <span id="selectedCount" class="text-emerald-600">(0)</span>
                        </label>
                        <div id="selectedProducts" class="form-input" style="height: 480px; overflow-y: auto;">
                            <div class="text-sm text-gray-500 italic">No products selected</div>
                        </div>
                    </div>
                </div>

                <!-- Locked on Behalf Of Section -->
                <div class="mb-6 p-4 border rounded-lg bg-gray-50">
                    <label class="flex items-center mb-3">
                        <input type="checkbox" id="onBehalf" name="on_behalf" value="1" class="mr-2">
                        <span class="font-medium text-gray-700">Locked on behalf of another user?</span>
                    </label>
                    <div id="onBehalfFields" class="hidden space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-medium text-gray-700 mb-1">Select User</label>
                                <select name="on_behalf_user_id" id="userSelect" class="form-input">
                                    <option value="">Choose a user...</option>
                                    @foreach (\App\Models\User::where('id', '!=', auth()->id())->get() as $user)
                                        <option value="{{ $user->id }}" data-email="{{ $user->email }}">
                                            {{ $user->name }} ({{ $user->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-medium text-gray-700 mb-1">Email</label>
                                <input type="email" id="userEmail" name="on_behalf_email" class="form-input" readonly>
                            </div>
                            <div>
                                <label class="block font-medium text-gray-700 mb-1">Date</label>
                                <input type="date" id="lockDate" name="locked_at" class="form-input"
                                    value="{{ now()->format('Y-m-d') }}" readonly>
                            </div>
                        </div>
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">Subject</label>
                            <input type="text" name="subject" class="form-input" placeholder="Enter subject...">
                        </div>
                        <div>
                            <label class="block font-medium text-gray-700 mb-1">Message</label>
                            <textarea name="message" rows="3" class="form-input" placeholder="Enter message..."></textarea>
                        </div>
                    </div>
                </div>

                <button type="submit" id="submitBtn" class="btn-primary opacity-50 cursor-not-allowed" disabled>
                    Apply Action
                </button>
            </form>
        @else
            <div class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md mb-4">
                <i class="fa-solid fa-circle-xmark mt-1"></i>
                <p>You don't have permission to perform this action.</p>
            </div>
        @endif
    </div>

    @push('scripts')
        <script>
            window.ProductLockConfig = {
                datatableUrl: '{{ route("admin.product-locks.products-datatable") }}',
                statsUrl: '{{ route("admin.product-locks.lock-stats", ":regionId") }}'
            };
        </script>
    @endpush
@endsection
