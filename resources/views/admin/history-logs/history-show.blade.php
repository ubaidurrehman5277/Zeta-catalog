{{-- resources/views/admin/import-export/history-show.blade.php --}}
{{-- Displays detailed logs for a specific import. --}}
@extends('layouts.app')

@section('title', 'Import History Details')

@section('breadcrumb')
    <i class="fa-solid fa-home text-gray-400"></i>
    <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-emerald-600">Dashboard</a>
    <span class="text-gray-300">/</span>
    <a href="{{ route('admin.products.index') }}" class="text-gray-600 hover:text-emerald-600">Products</a>
    <span class="text-gray-300">/</span>
    <a href="{{ route('admin.import-export.index') }}" class="text-gray-600 hover:text-emerald-600">Import Export</a>
    <span class="text-gray-300">/</span>
    <a href="{{ route('admin.import-export.history') }}" class="text-gray-600 hover:text-emerald-600">Import History</a>
    <span class="text-gray-300">/</span>
    <span class="text-gray-600">Details #{{ $history->id }}</span>
@endsection

@section('content')
    <div class="card mx-6 p-4 bg-white shadow-sm rounded-lg">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-semibold text-gray-700">Import History Details #{{ $history->id }}</h2>
            <a href="{{ route('admin.import-export.history') }}" class="text-xs px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition duration-200 flex items-center">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to History
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                <h4 class="font-semibold text-gray-800 mb-2">Basic Info</h4>
                <ul class="text-sm space-y-1 text-gray-600">
                    <li><strong>Date:</strong> {{ $history->created_at->format('Y-m-d H:i:s') }}</li>
                    <li><strong>Region:</strong> {{ $history->region->name ?? 'N/A' }}</li>
                    <li><strong>User:</strong> {{ $history->user->name ?? 'N/A' }}</li>
                    <li><strong>Filename:</strong> {{ $history->filename }}</li>
                    <li><strong>Status:</strong>
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $history->status_class }}">
                            {{ $history->status_label }}
                        </span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Success Log --}}
        @if ($history->status === 1 && $history->success_log)
            <div class="mb-6">
                <h4 class="font-semibold text-emerald-800 mb-3 flex items-center">
                    <i class="fa-solid fa-circle-check mr-2 text-emerald-600"></i>
                    Success Log
                </h4>
                <div class="bg-emerald-50 rounded-lg p-4 border border-emerald-200">
                    @if (isset($history->success_log['created']))
                        <div class="mb-2">
                            <strong>Created:</strong> {{ $history->success_log['created'] ?? 0 }}
                        </div>
                    @endif
                    @if (isset($history->success_log['updated']))
                        <div class="mb-2">
                            <strong>Updated:</strong> {{ $history->success_log['updated'] ?? 0 }}
                        </div>
                    @endif
                    @if (isset($history->success_log['skipped']))
                        <div class="mb-2">
                            <strong>Skipped:</strong> {{ $history->success_log['skipped'] ?? 0 }}
                        </div>
                    @endif
                    @if (isset($history->success_log['total']) || count($history->success_log) > 0)
                        <ul class="text-sm space-y-1 mt-3">
                            @foreach ($history->success_log as $key => $value)
                                @if (!in_array($key, ['created', 'updated', 'skipped']))
                                    <li class="text-emerald-700">• {{ ucfirst($key) }}: {{ is_array($value) ? implode(', ', $value) : $value }}</li>
                                @endif
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endif

        {{-- Error Log --}}
        @if (($history->status === 2 || $history->status === 0) && $history->error_log)
            <div class="mb-6">
                <h4 class="font-semibold text-red-800 mb-3 flex items-center">
                    <i class="fa-solid fa-circle-exclamation mr-2 text-red-600"></i>
                    Error Log
                </h4>
                <div class="bg-red-50 rounded-lg p-4 border border-red-200">
                    <ul class="text-sm space-y-1">
                        @foreach ($history->error_log as $error)
                            <li class="text-red-700 flex items-start">
                                <i class="fa-solid fa-triangle-exclamation mr-2 mt-0.5 text-red-500"></i>
                                {{ is_array($error) ? implode(' - ', $error) : $error }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @if ($history->status === 3)
            <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                <h4 class="font-semibold text-blue-800 mb-2 flex items-center">
                    <i class="fa-solid fa-clock mr-2 text-blue-600"></i>
                    In Progress
                </h4>
                <p class="text-sm text-blue-700">This import is currently processing. Refresh the page or check back later for updates.</p>
            </div>
        @endif

        @if (!$history->success_log && !$history->error_log)
            <div class="text-center py-8 text-gray-500">
                <i class="fa-solid fa-info-circle text-2xl mb-2"></i>
                <p>No detailed logs available yet.</p>
            </div>
        @endif
    </div>
@endsection
