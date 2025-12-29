<!-- FILE: views/admin/price-stock/stale.blade.php -->
@extends('layouts.app')
@section('title', 'Stale Products - StoreKing')
@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.price-stock.index') }}" class="hover:underline text-gray-400">Price & Stock</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">Stale Products</span>
        </h1>
    </div>
@endsection
@section('content')
    <div class="p-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-4 border-b">
                <form method="GET" action="{{ route('admin.price-stock.stale') }}" class="flex items-end space-x-4">
                    <div><label class="block text-sm font-medium text-gray-700 mb-1">Not Updated for (Days)</label><input type="number" name="days" value="{{ $days }}" min="1" class="border rounded-lg px-3 py-2"></div>
                    <button type="submit" class="px-4 py-2 bg-[#01be5f] text-white rounded-lg hover:bg-[#00a84c]"><i class="fas fa-search mr-2"></i>Search</button>
                </form>
            </div>
            <div class="p-4"><h2 class="text-lg font-semibold">Products not updated in {{ $days }} days ({{ $staleProducts->total() }} found)</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">SKU</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Region</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Manufacturer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last Update</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Days Stale</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($staleProducts as $product)
                            @php
                                $lastUpdate = \Carbon\Carbon::parse($product->last_update);
                                $daysStale = $lastUpdate->diffInDays(now());
                                $severity = $daysStale > 60 ? 'red' : ($daysStale > 30 ? 'yellow' : 'green');
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium">{{ $product->sku }}</td>
                                <td class="px-6 py-4 text-sm">{{ $product->title ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm">{{ $product->region_name }}</td>
                                <td class="px-6 py-4 text-sm">{{ $product->manufacturer_name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm">{{ $lastUpdate->format('Y-m-d H:i') }}</td>
                                <td class="px-6 py-4"><span class="px-2 py-1 text-xs font-semibold rounded-full bg-{{ $severity }}-100 text-{{ $severity }}-800">{{ $daysStale }} days</span></td>
                                <td class="px-6 py-4 text-center"><a href="{{ route('admin.price-stock.show', $product->id) }}" class="text-[#01be5f] hover:text-[#00a84c]"><i class="fas fa-eye"></i> View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">No stale products found!</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t">{{ $staleProducts->links() }}</div>
        </div>
    </div>
@endsection
