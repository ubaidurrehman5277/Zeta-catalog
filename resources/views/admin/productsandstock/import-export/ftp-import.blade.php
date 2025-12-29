@extends('layouts.app')

@section('title', 'FTP Import')

@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.products.index') }}" class="hover:underline text-gray-400">Products</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.import-export.index') }}" class="hover:underline text-gray-400">Import Export</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">FTP Import</span>
        </h1>
    </div>
@endsection

@section('content')
    <div class="mx-6">
        <div class="card p-6 bg-white shadow-sm rounded-lg max-w-2xl">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-semibold text-gray-700">Unified FTP Import</h2>
            </div>

            @php $user = auth()->user(); @endphp

            @if ($user->canCreate('import-export-ftp'))
                <div class="bg-gray-50 rounded-lg p-6 border border-gray-200">
                    <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fa-solid fa-upload mr-2"></i>
                        Auto-Fetch Files from Configured FTP Source
                    </h3>

                    <p class="text-sm text-gray-700 mb-4">
                        Select an FTP source. The system will automatically download and import:
                    </p>
                    <ul class="text-sm text-gray-600 mb-6 list-disc list-inside space-y-1">
                        <li><strong>Products</strong> – if "Product File URL" is configured</li>
                        <li><strong>Prices & Stock</strong> – if "Prices File URL" is configured</li>
                        <li><strong>Both</strong> – if both fields are filled</li>
                    </ul>

                    <form action="{{ route('admin.import-export.ftp-import') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="import_type" value="unified">

                        <div class="w-full">
                            <label class="block text-sm font-medium text-gray-700 mb-1">FTP Source *</label>
                            <select name="ftp_source_id" required class="form-input">
                                <option value="">Select FTP Source</option>
                                @foreach ($productFtpSources as $ftpSource)
                                    <option value="{{ $ftpSource->id }}" {{ old('ftp_source_id') == $ftpSource->id ? 'selected' : '' }}>
                                        {{ $ftpSource->name }}
                                        @if($ftpSource->region)
                                            (Region: {{ $ftpSource->region->name }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('ftp_source_id')
                                <p class="w-full px-4 py-3 font-medium rounded-t-lg bg-amber-100 text-amber-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex space-x-3">
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-sync-alt mr-2"></i>
                                Start Import
                            </button>
                            <a href="{{ route('admin.import-export.index') }}" class="btn-secondary">
                                <i class="fa-solid fa-arrow-left mr-2"></i>
                                Back
                            </a>
                        </div>
                    </form>
                </div>
            @else
                <div class="flex items-start gap-2 text-sm text-red-800 bg-red-50 border border-red-200 px-3 py-2 rounded-md">
                    <i class="fa-solid fa-circle-xmark mt-1"></i>
                    <p>You don't have permission to perform this action.</p>
                </div>
            @endif
        </div>

        <div class="my-8 p-4 bg-blue-50 rounded-lg border border-blue-200">
            <h4 class="font-semibold text-blue-800 mb-2">FTP Upload Instructions (for your team):</h4>
            <ul class="text-sm text-blue-700 space-y-1 ml-4 list-disc">
                <li>Upload the <strong>product Excel</strong> to the path defined in “Product File URL”.</li>
                <li>Upload the <strong>prices & stock Excel</strong> to the path defined in “Prices File URL”.</li>
                <li>Both files can be uploaded to the same FTP source – the system will process whichever files exist.</li>
                <li>Follow the same column format as the CSV template.</li>
            </ul>
        </div>
    </div>

    @if (session('ftp_queued'))
        @push('scripts')
            <script>
                window.ftpQueued = {!! json_encode(session('ftp_queued')) !!};
            </script>
        @endpush
    @endif
@endsection

@push('scripts')
<script>
    if (window.ftpQueued) {
        let message = `Import Queued Successfully!\n\n${window.ftpQueued.message || 'Queued successfully.'}`;
        if (window.ftpQueued.history_ids) {
            message += `\nHistory IDs: ${window.ftpQueued.history_ids.join(', ')}`;
        }
        if (typeof window.showToast === 'function') {
            window.showToast(message, 'success');
        }
    }
</script>
@endpush
