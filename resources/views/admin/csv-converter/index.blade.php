{{-- resources/views/admin/csv-converter/index.blade.php --}}
@extends('layouts.app')
@section('title', 'CSV Converter')
@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">CSV Converter</span>
        </h1>
    </div>
@endsection

@php
    $user = auth()->user();
@endphp

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">

        <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-semibold text-gray-700">CSV Converter</h2>
            @if ($user->canView('export-csv'))
                <a href="{{ route('admin.csv-converter.history') }}" class="btn-primary">
                    <i class="fa-solid fa-history mr-1"></i> View History
                </a>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            {{-- Upload Section --}}
            @if ($user->canCreate('csv-converter'))

                <div class="bg-gray-50 rounded-lg p-6 border border-gray-200">
                    <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fa-solid fa-file-csv mr-2 text-primary-600"></i>
                        Start New Conversion
                    </h3>
                    <div
                        class="flex items-start gap-2 text-sm text-yellow-800 bg-yellow-50 border border-yellow-200 px-3 py-2 rounded-md mb-4">
                        <i class="fa-solid fa-circle-info mt-1"></i>
                        <p>Upload your input CSV (up to 500MB, 120k+ rows supported via background processing).</p>
                    </div>

                    <form action="{{ route('admin.csv-converter.convert') }}" method="POST" enctype="multipart/form-data"
                        id="convert-form" class="space-y-4">
                        @csrf
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">CSV File *</label>

                            <div class="flex items-center">
                                <!-- Choose File Button -->
                                <label
                                    class="w-1/4 px-3 py-2 border border-gray-300 rounded-l-lg bg-white text-sm text-gray-500 cursor-pointer hover:bg-gray-50">
                                    <span>Choose File</span>

                                    <!-- Important: Real input (hidden) -->
                                    <input type="file" name="csv_file" accept=".csv" required class="hidden"
                                        onchange="document.getElementById('csv-file-name-main').textContent = this.files.length ? this.files[0].name : 'No file chosen';">
                                </label>

                                <!-- File Name Display -->
                                <span id="csv-file-name-main"
                                    class="w-3/4 px-3 py-2 border border-l-0 border-gray-300 rounded-r-lg bg-gray-50 text-sm text-gray-500">
                                    No file chosen
                                </span>
                            </div>

                            @error('csv_file')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        {{-- @if ($user->canCreate('csv-converter')) --}}
                        <button type="submit" class="btn-primary">
                            <i class="fa-solid fa-play mr-2"></i>
                            Queue Conversion
                        </button>
                        {{-- @endif --}}
                    </form>
                </div>


                {{-- Recent Conversions --}}
                <div class="bg-gray-50 rounded-lg p-6 border border-gray-200">
                    <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fa-solid fa-clock mr-2 text-blue-600"></i>
                        Recent Conversions
                    </h3>
                    <div class="space-y-3 max-h-96 overflow-y-auto">
                        @forelse ($conversions as $conversion)
                            <div
                                class="flex justify-between items-center p-3 bg-white rounded border-l-4 {{ $conversion->status == 'completed' ? 'border-emerald-500' : ($conversion->status == 'failed' ? 'border-red-500' : 'border-yellow-500') }}">
                                <div>
                                    <p class="font-medium text-sm">{{ $conversion->input_filename }}</p>
                                    <p class="text-xs text-gray-500">ID: {{ $conversion->id }} | Rows:
                                        {{ $conversion->valid_rows }}/{{ $conversion->total_rows }}</p>
                                    <span
                                        class="inline-flex px-2 py-1 text-xs font-semibold rounded-full {{ $conversion->status == 'completed' ? 'bg-emerald-100 text-emerald-800' : ($conversion->status == 'failed' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                        {{ ucfirst($conversion->status) }}
                                    </span>
                                </div>
                                @if ($conversion->status == 'completed')
                                    <a href="{{ route('admin.csv-converter.download', $conversion->id) }}"
                                        class="text-emerald-600 hover:text-emerald-700 text-sm">
                                        <i class="fa-solid fa-download mr-1"></i> Download
                                    </a>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 text-center py-4">No recent conversions.</p>
                        @endforelse
                    </div>
                </div>
            @else
                <div
                    class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md mb-4 w-full">
                    <i class="fa-solid fa-circle-xmark mt-1"></i>
                    <p>You don’t have permission to perform this action.</p>
                </div>
            @endif
        </div>

        {{-- Instructions --}}
        <div class="mt-8 p-4 bg-blue-50 rounded-lg border border-blue-200">
            <h4 class="font-semibold text-blue-800 mb-2">How It Works:</h4>
            <ul class="text-sm text-blue-700 space-y-1 ml-4">
                <li>• Upload CSV → Queued immediately (no wait).</li>
                <li>• Background processing for large files (120k+ rows).</li>
                <li>• Get notification when done (check bell icon).</li>
                <li>• Download from Recent list or history page anytime.</li>
                <li>• Files auto-cleaned after download; history kept 30 days.</li>
                <li>• Ensure columns: sku, name, description, meta_title, meta_description, url_key, weight,
                    additional_attributes.</li>
            </ul>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
   {{-- Form-specific JS (kept inline for simplicity, as it's tightly coupled to this view) --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('convert-form');
            if (form) {
                form.addEventListener('submit', function() {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Queuing...';
                    submitBtn.disabled = true;
                });
            }
        });
    </script>
@endsection
