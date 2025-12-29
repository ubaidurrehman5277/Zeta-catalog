{{-- resources/views/admin/csv-converter/history.blade.php --}}
@extends('layouts.app')
@section('title', 'CSV Conversion History')
@section('breadcrumb')
    <i class="fa-solid fa-home text-gray-400"></i>
    <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-emerald-600">Dashboard</a>
    <span class="text-gray-300">/</span>
    <a href="{{ route('admin.csv-converter.index') }}" class="text-gray-600 hover:text-emerald-600">CSV Converter</a>
    <span class="text-gray-300">/</span>
    <span class="text-gray-600">History</span>
@endsection
@section('content')
    <div class="bg-white shadow-md rounded-xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-semibold text-gray-700">Conversion History</h2>
            <a href="{{ route('admin.csv-converter.index') }}" class="text-emerald-600 hover:text-emerald-700">
                <i class="fa-solid fa-arrow-left mr-1"></i> Back to Converter
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Input File</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rows</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($conversions as $conversion)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $conversion->id }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $conversion->input_filename }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $conversion->status == 'completed' ? 'bg-green-100 text-green-800' : ($conversion->status == 'failed' ? 'bg-red-100 text-red-800' : ($conversion->status == 'processing' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800')) }}">
                                    {{ ucfirst($conversion->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $conversion->valid_rows }} / {{ $conversion->total_rows }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $conversion->created_at->format('M d, Y H:i') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                @if ($conversion->status == 'completed')
                                    <a href="{{ route('admin.csv-converter.download', $conversion->id) }}" class="text-emerald-600 hover:text-emerald-900">
                                        Download
                                    </a>
                                @elseif ($conversion->status == 'failed')
                                    <span class="text-red-600 cursor-help" title="{{ $conversion->error_message }}">View Error</span>
                                @else
                                    <span class="text-gray-500">Pending...</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No history found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $conversions->links() }}
        </div>
    </div>
@endsection
