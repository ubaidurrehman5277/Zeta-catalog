<!-- FILE: views/admin/price-stock/show.blade.php -->
@extends('layouts.app')
@section('title', 'Product Price History - StoreKing')
@section('breadcrumb')
    <div class="mb-6">
        <h1 class="text-2xl font-normal text-gray-900">
            <a href="{{ route('admin.dashboard') }}" class="hover:underline">Dashboard</a>
            <span class="text-gray-400">/</span>
            <a href="{{ route('admin.price-stock.index') }}" class="hover:underline text-gray-400">Price & Stock</a>
            <span class="text-gray-400">/</span>
            <span class="text-gray-400">{{ $product->sku }}</span>
        </h1>
    </div>
@endsection
@section('content')
    <div class="p-6 space-y-6">
        <!-- Product Info Card -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Product Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div><p class="text-sm font-medium text-gray-500">SKU</p><p class="mt-1 text-sm text-gray-900">{{ $product->sku }}</p></div>
            </div>
        </div>

        <!-- Current Prices from All Vendors -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-4 border-b"><h2 class="text-lg font-semibold">Current Prices (All Vendors)</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vendor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Region</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Manufacturer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Condition</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Cost</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Price</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Margin</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Qty</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last Updated</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($currentPrices as $current)
                            @php $margin = $current->margin_percentage; @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium">{{ $current->vendor->name }}</td>
                                <td class="px-6 py-4 text-sm">{{ $current->priceStockRegion->name }}</td>
                                <td class="px-6 py-4 text-sm">{{ $current->manufacturer->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4"><span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">{{ $current->condition->name }}</span></td>
                                <td class="px-6 py-4 text-sm text-right">${{ number_format($current->cost, 2) }}</td>
                                <td class="px-6 py-4 text-sm font-semibold text-right">${{ number_format($current->price, 2) }}</td>
                                <td class="px-6 py-4 text-sm text-right"><span class="{{ $margin > 20 ? 'text-green-600' : ($margin > 10 ? 'text-yellow-600' : 'text-red-600') }}">{{ number_format($margin, 1) }}%</span></td>
                                <td class="px-6 py-4 text-sm text-center">{{ $current->qty }}</td>
                                <td class="px-6 py-4 text-sm">{{ $current->last_updated->format('Y-m-d H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-6 py-4 text-center text-sm text-gray-500">No current pricing data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- History Filters -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold mb-4">Filter History</h2>
            <form method="GET" action="{{ route('admin.price-stock.show', $product->id) }}">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div><label class="block text-sm font-medium text-gray-700 mb-2">Vendor</label><select name="vendor_id" class="w-full px-3 py-2 border rounded-lg"><option value="">All Vendors</option>@foreach($vendors as $vendor)<option value="{{ $vendor->id }}" {{ request('vendor_id') == $vendor->id ? 'selected' : '' }}>{{ $vendor->name }}</option>@endforeach</select></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-2">Region</label><select name="region_id" class="w-full px-3 py-2 border rounded-lg"><option value="">All Regions</option>@foreach($regions as $region)<option value="{{ $region->id }}" {{ request('region_id') == $region->id ? 'selected' : '' }}>{{ $region->name }}</option>@endforeach</select></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-2">From Date</label><input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-3 py-2 border rounded-lg"></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-2">To Date</label><input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full px-3 py-2 border rounded-lg"></div>
                </div>
                <div class="flex space-x-3 mt-4">
                    <button type="submit" class="px-5 py-2.5 text-sm bg-[#10B981] text-white rounded-lg"><i class="fas fa-filter mr-2"></i>Apply</button>
                    <a href="{{ route('admin.price-stock.show', $product->id) }}" class="px-5 py-2.5 text-sm bg-gray-800 text-white rounded-lg">Clear</a>
                </div>
            </form>
        </div>

        <!-- Price Trend Chart -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold mb-4">Price Trend (Last 3 Months)</h2>
            <canvas id="priceChart" height="80"></canvas>
        </div>

        <!-- Historical Data -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-4 border-b"><h2 class="text-lg font-semibold">Price History ({{ $history->total() }} records)</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vendor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Region</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Condition</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Cost</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Price</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($history as $record)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm">{{ $record->recorded_date->format('Y-m-d') }}</td>
                                <td class="px-6 py-4 text-sm">{{ $record->vendor->name }}</td>
                                <td class="px-6 py-4 text-sm">{{ $record->priceStockRegion->name }}</td>
                                <td class="px-6 py-4"><span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">{{ $record->condition->name }}</span></td>
                                <td class="px-6 py-4 text-sm text-right">${{ number_format($record->cost, 2) }}</td>
                                <td class="px-6 py-4 text-sm font-semibold text-right">${{ number_format($record->price, 2) }}</td>
                                <td class="px-6 py-4 text-sm text-center">{{ $record->qty }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">No historical data found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t">{{ $history->links() }}</div>
        </div>
    </div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const chartData = @json($chartData);
const colors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];
const datasets = Object.keys(chartData).map((vendorName, index) => ({
    label: vendorName,
    data: chartData[vendorName].prices,
    borderColor: colors[index % colors.length],
    backgroundColor: colors[index % colors.length] + '20',
    tension: 0.1
}));
const allDates = Object.values(chartData).flatMap(v => v.dates);
const uniqueDates = [...new Set(allDates)].sort();
new Chart(document.getElementById('priceChart'), {
    type: 'line',
    data: {labels: uniqueDates, datasets: datasets},
    options: {
        responsive: true,
        plugins: {legend: {position: 'top'}},
        scales: {y: {beginAtZero: false, ticks: {callback: v => '$' + v.toFixed(2)}}}
    }
});
</script>
@endpush
