@extends('layouts.app')

@section('title', 'Locking History Details')

@section('breadcrumb')
    <i class="fa-solid fa-home text-gray-400"></i>
    <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-emerald-600">Dashboard</a>
    <span class="text-gray-300">/</span>
    <a href="{{ route('admin.product-locks.history') }}" class="text-gray-600 hover:text-emerald-600">History</a>
    <span class="text-gray-300">/</span>
    <span class="text-gray-600">Details</span>
@endsection

@section('content')
<div class="bg-white shadow-md rounded-xl p-6">
    <h2 class="text-lg font-semibold text-gray-700 mb-4">Locking History Details</h2>

    <div class="space-y-4">
        <p><strong>Date:</strong> {{ $history->locked_at->format('Y-m-d H:i') }}</p>
        <p><strong>Locker:</strong> {{ $history->locker->name }} ({{ $history->locker->email }})</p>
        @if($history->on_behalf_of_id)
            <p><strong>On Behalf Of:</strong> {{ $history->onBehalfUser->name }} ({{ $history->on_behalf_email }})</p>
        @endif
        <p><strong>Region:</strong> {{ $history->region?->name ?? 'Global' }}</p>
        @if($history->subject)
            <p><strong>Subject:</strong> {{ $history->subject }}</p>
        @endif
        @if($history->message)
            <p><strong>Message:</strong> {{ $history->message }}</p>
        @endif
        <p><strong>Locked Products:</strong> {{ implode(', ', array_map(fn($id) => "#$id", $history->locked_products)) }}</p>
        <p><strong>Locked Attributes:</strong> {{ count($history->locked_attributes) }} attributes locked</p>
    </div>

    <a href="{{ route('admin.product-locks.history') }}" class="mt-4 text-xs inline-block bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">Back to History</a>
</div>
@endsection
