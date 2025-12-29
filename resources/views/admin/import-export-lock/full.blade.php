{{-- resources/views/admin/import-export-lock/full.blade.php --}}
@extends('layouts.app')

@section('title', 'Full Product Import Lock')

@section('breadcrumb')
    <div class="">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Import Export Lock</span>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Full Product</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">
        <h2 class="text-lg font-semibold text-gray-700 mb-4">Full Product Import Lock</h2>
        @php
            $user = auth()->user();
        @endphp

        @if ($user->canCreate('import-export-lock'))

            <div class="mb-6 p-4 border rounded-lg bg-yellow-50">
                <h3 class="text-md font-semibold text-gray-700 mb-2">Instructions</h3>
                <ul class="text-sm text-gray-600 space-y-1 mb-4">
                    <li>• Download the sample file to see the required format.</li>
                    <li>• CSV/XLSX file with columns: <strong>sku</strong> (product SKU) and <strong>is_locked</strong> (0
                        for
                        unlock, 1 for lock).</li>
                    <li>• Maximum file size: 10MB. For large files (e.g., 200k records), processing is queued in background.
                    </li>
                    <li>• Only enabled attributes will be affected for the selected region.</li>
                </ul>
                <a href="{{ route('admin.import-export-lock.full.sample') }}"
                    class="text-sm px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition duration-200">Download
                    Sample CSV</a>
            </div>

            <form action="{{ route('admin.import-export-lock.full.import') }}" method="POST" enctype="multipart/form-data"
                id="lockForm">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-1 gap-6 mb-6">
                    <div class="w-1/3">
                        <label class="block font-medium text-gray-700 mb-2">Select Region <span
                                class="text-red-500">*</span></label>
                        <select name="region_id" id="regionSelect" class="form-input" required>
                            <option value="">Choose a region...</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->id }}">{{ $region->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="actionContainer" style="display: none;" class="w-1/3">
                        <label class="block font-medium text-gray-700 mb-2">Action <span
                                class="text-red-500">*</span></label>
                        <select name="action" id="actionSelect" class="form-input" required>
                            <option value="">Choose action...</option>
                            <option value="lock">Lock Products</option>
                            <option value="unlock">Unlock Products</option>
                        </select>
                    </div>
                    <div class="w-1/3">
                        <label class="block font-medium text-gray-700 mb-2">
                            Upload File <span class="text-red-500">*</span>
                        </label>

                        <div class="flex items-center">
                            <!-- Left: Choose Button -->
                            <label
                                class="w-1/2 px-3 py-2 border border-gray-300 rounded-l-lg bg-white
                       text-sm text-gray-500 cursor-pointer hover:bg-gray-50">
                                <span>Choose File</span>

                                <!-- Hidden real file input -->
                                <input type="file" name="file" id="fileInput" accept=".csv,.xlsx" required
                                    class="import-lock-file-input hidden">
                            </label>

                            <!-- Right: File name display -->
                            <span id="upload-file-name"
                                class="w-1/2 px-3 py-2 border border-l-0 border-gray-300 rounded-r-lg bg-gray-50
                     text-sm text-gray-500">
                                No file chosen
                            </span>
                        </div>

                        @error('file')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                <!-- On Behalf Of Section -->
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
                                            {{ $user->name }} ({{ $user->email }})</option>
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

                <button type="submit" class="btn-primary" disabled id="submitBtn">Import and Apply</button>
            </form>
        @else
            <div
                class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md mb-4">
                <i class="fa-solid fa-circle-xmark mt-1"></i>
                <p>You don’t have permission to perform this action.</p>
            </div>
        @endif
    </div>
@endsection
