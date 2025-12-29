@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
    <div class="flex gap-6 flex-1 overflow-hidden">  {{-- Exact flex from SettingsLayout: gap-6, overflow-hidden --}}
        {{-- Inner Sidebar: w-64 white rounded card --}}
        <div class="w-64 flex-shrink-0 overflow-y-auto">
            <div class="bg-white rounded-lg shadow-sm p-4 mb-6">  {{-- Matches JSX: bg-white rounded-lg shadow-sm p-4 --}}
                <ul class="space-y-2">
                    @php
                        $currentSubPage = request()->segment(3) ?? 'company';  // e.g., 'company' from /admin/settings/company; default to company
                        $settingsMenu = [
                            ['name' => 'Company', 'path' => 'company'],
                            ['name' => 'Site', 'path' => 'site'],
                            ['name' => 'Delivery Zones', 'path' => 'delivery-zones'],
                            ['name' => 'Mail', 'path' => 'mail'],
                            ['name' => 'OTP', 'path' => 'otp'],
                            ['name' => 'Notification', 'path' => 'notification'],
                            ['name' => 'Notification Alert', 'path' => 'notification-alert'],
                            ['name' => 'Social Media', 'path' => 'social-media'],
                            ['name' => 'Cookies', 'path' => 'cookies'],
                            ['name' => 'Theme', 'path' => 'theme-settings'],
                            ['name' => 'Sliders', 'path' => 'sliders'],
                            ['name' => 'Currencies', 'path' => 'currencies'],
                            ['name' => 'Product Categories', 'path' => 'categories'],
                            ['name' => 'Product Brands', 'path' => 'brands'],
                            ['name' => 'Product Units', 'path' => 'units'],
                            ['name' => 'Roles and Permissions', 'path' => 'roles'],
                            ['name' => 'Taxes', 'path' => 'taxes'],
                            ['name' => 'Product Attributes', 'path' => 'product-attributes'],
                            ['name' => 'Suppiers', 'path' => 'suppliers'],  // Typo from JSX: "Suppiers" → "Suppliers" if fix
                            ['name' => 'Outlets', 'path' => 'outlets'],
                            ['name' => 'Benefits', 'path' => 'benefits'],
                            ['name' => 'Pages', 'path' => 'pages'],
                            ['name' => 'Languages', 'path' => 'languages'],
                        ];
                    @endphp
                    @foreach($settingsMenu as $item)
                        <li>
                            <a href="{{ route('admin.settings') }}/{{ $item['path'] }}"  {{-- Link like React to={`/admin/settings/${item.path}`} --}}
                               class="block px-3 py-2 rounded {{ $currentSubPage === $item['path'] ? 'bg-blue-50 text-blue-600' : 'hover:bg-gray-100 text-gray-700' }}">  {{-- Exact active/hover classes --}}
                                {{ $item['name'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Sub-Content Area --}}
        <div class="flex-1 overflow-y-auto">
            @yield('sub-content')  {{-- Company form yields here --}}
        </div>
    </div>
@endsection
