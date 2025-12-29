{{-- resources/views/admin/field-locks/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Field Level Lock')
@section('breadcrumb')
    <div class="">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Field Level Lock</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">
        <h2 class="text-lg font-semibold text-gray-700 mb-4">Field Level Lock</h2>
        @php
            $user = auth()->user();
        @endphp
        @if ($user->canCreate('field-locks'))
            <form action="{{ route('admin.field-locks.lock') }}" method="POST" id="lockForm">
                @csrf

                <!-- First Row: Region and Action -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Region Selection -->
                    <div>
                        <label class="block font-medium text-gray-700 mb-2">Select Region <span
                                class="text-red-500">*</span></label>
                        <select name="region_id" id="regionSelect" class="form-input" required>
                            <option value="">Choose a region...</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}">{{ $region->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Action Selection (Lock/Unlock) -->
                    <div id="actionContainer" style="display: none;">
                        <label class="block font-medium text-gray-700 mb-2">Action <span
                                class="text-red-500">*</span></label>
                        <select name="action" id="actionSelect" class="form-input" required>
                            <option value="">Choose action...</option>
                            <option value="lock">Lock Fields</option>
                            <option value="unlock">Unlock Fields</option>
                        </select>
                    </div>
                </div>

                <!-- Product Selection with DataTable -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Product DataTable -->
                    <div>
                        <label class="block font-medium text-gray-700 mb-2">Select Product <span
                                class="text-red-500">*</span></label>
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
                                            <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600">SKU</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="px-4 py-8 text-center text-sm text-gray-500 italic">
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

                    <!-- Attributes Checkboxes -->
                    <div id="attributesContainer" style="display: none;">
                        <label class="block font-medium text-gray-700 mb-2">Select Fields (Attributes) <span
                                class="text-red-500">*</span></label>
                        <div id="attributesCheckboxes"
                            class="space-y-2 border border-gray-300 rounded-lg p-3 bg-gray-50"
                            style="height: 480px; overflow-y: auto;">
                            <!-- Checkboxes will be populated here -->
                        </div>
                    </div>
                </div>

                <!-- On Behalf Of Section (Full width) -->
                <div class="mb-6 p-4 border rounded-lg bg-gray-50">
                    <label class="flex items-center mb-3">
                        <input type="checkbox" id="onBehalf" name="on_behalf" value="1" class="mr-2">
                        <span class="font-medium text-gray-700">On behalf of another user?</span>
                    </label>
                    <div id="onBehalfFields" class="hidden space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-medium text-gray-700 mb-1">Select User</label>
                                <select name="on_behalf_user_id" id="userSelect" class="form-input">
                                    <option value="">Choose a user...</option>
                                    @foreach (\App\Models\User::where('id', '!=', auth()->id())->get() as $user)
                                        <option value="{{ $user->id }}" data-email="{{ $user->email }}">
                                            {{ $user->name }}
                                            ({{ $user->email }})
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

                <!-- Hidden input for selected product -->
                <input type="hidden" name="product_id" id="selectedProductId">

                <button type="submit" id="submitBtn" class="btn-primary opacity-50 cursor-not-allowed" disabled>Apply Action</button>
            </form>
        @else
            <div
                class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md mb-4">
                <i class="fa-solid fa-circle-xmark mt-1"></i>
                <p>You don't have permission to perform this action.</p>
            </div>
        @endif
    </div>

    @push('scripts')
        <script>
            window.FieldLockConfig = {
                datatableUrl: '{{ route("admin.field-locks.products-datatable") }}',
                attributesRoute: '{{ route("admin.field-locks.product-attributes", [":productId", ":regionId", ":action"]) }}'
            };
        </script>
    @endpush
@endsection
