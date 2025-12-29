{{-- resources/views/admin/product-images/ftp-image-import.blade.php --}}
@extends('layouts.app')

@section('title', 'Import Product Images via FTP')

@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.import-export.index') }}" class="hover:underline text-gray-400">Import/Export</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">FTP Image Import</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">
        <h2 class="text-2xl font-semibold mb-6">Import Product Images via FTP</h2>

        @if (auth()->user()->canCreate('import-export-ftp-image'))
            <div class="mb-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
                <h3 class="text-lg font-medium mb-2">FTP Instructions</h3>
                <p class="text-sm text-gray-600">
                    Select an FTP source below. Images must be placed in the FTP root directory with filenames prefixed by SKU
                    (e.g., <code>ABC123.jpg</code>, <code>ABC123_1.png</code>). Supported formats: JPG, PNG, WEBP, GIF.
                </p>
            </div>

            <form action="{{ route('admin.import-export.ftp-image-import') }}" method="POST">
                @csrf

                <div class="mb-6 w-1/2">
                    <label class="block font-medium text-gray-700 mb-2">
                        FTP Source <span class="text-red-500">*</span>
                    </label>
                    <select name="ftp_source_id" class="form-input" required>
                        <option value="">Select FTP Source</option>
                        @foreach ($ftpSources as $source)
                            <option value="{{ $source->id }}" {{ old('ftp_source_id') == $source->id ? 'selected' : '' }}>
                                {{ $source->name }}
                                (Region: {{ $source->region->name ?? 'N/A' }}
                                | Price Region: {{ $source->priceStockRegion->name ?? 'N/A' }}
                                @if (!$source->isFullyConfigured())
                                    → Incomplete Config
                                @endif)
                            </option>
                        @endforeach
                    </select>
                    @error('ftp_source_id')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary">
                    <i class="fa-solid fa-plug mr-2"></i> Queue FTP Import
                </button>

                <a href="{{ route('admin.import-export.image-history') }}" class="btn-secondary ml-3">
                    View History
                </a>
            </form>
        @else
            <div class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md mb-4">
                <i class="fa-solid fa-circle-xmark mt-1"></i>
                <p>You don’t have permission to perform this action.</p>
            </div>
        @endif
    </div>

    @if (session('ftp_queued'))
        @php $queued = session('ftp_queued'); @endphp
        @push('scripts')
            <script>
                window.ftpImageQueued = {!! json_encode($queued) !!};
            </script>
        @endpush
    @endif
@endsection
