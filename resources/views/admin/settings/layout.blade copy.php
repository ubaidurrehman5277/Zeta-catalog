@extends('layouts.app')

@section('content')
    <div class="p-6">
        {{-- Breadcrumb --}}
        <div class="mb-6">
            <h1 class="text-2xl font-normal text-gray-900">
                Dashboard <span class="text-gray-400">/</span>
                <span class="text-gray-400">Settings</span>
                <span class="text-gray-400">/</span>
                <span class="text-gray-400">@yield('title')</span>
            </h1>
        </div>

        {{-- Settings Container --}}
        <div class="flex gap-6">
            {{-- Settings Sidebar --}}
            {{-- <div class="w-80 bg-white rounded-lg shadow-sm border border-gray-200 h-fit">
                <div class="p-4">
                    @php
                        $settingsMenu = [
                            ['name' => 'Languages', 'path' => 'languages', 'icon' => 'fas fa-language'],
                            ['name' => 'Regions', 'path' => 'regions', 'icon' => 'fas fa-map-marked-alt'],
                            ['name' => 'Role & Permissions', 'path' => 'roles', 'icon' => 'fas fa-user-shield'],
                            ['name' => 'Permissions', 'path' => 'permissions', 'icon' => 'fas fa-lock'],
                            ['name' => 'Stores', 'path' => 'stores', 'icon' => 'fas fa-store'],
                            ['name' => 'Attributes', 'path' => 'attributes', 'icon' => 'far fa-list-alt'],
                            ['name' => 'Ftp Sources', 'path' => 'ftp-sources', 'icon' => 'far fa-solid fa-file'],
                        ];
                        $currentPage = request()->segment(3);
                    @endphp

                    @foreach ($settingsMenu as $item)
                        <a href="{{ url('admin/settings/' . $item['path']) }}"
                           class="settings-tab w-full {{ $currentPage === $item['path'] ? 'active' : '' }}">
                            <i class="{{ $item['icon'] }}"></i>
                            <span>{{ $item['name'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div> --}}
            <div class="w-80 bg-white rounded-lg shadow-sm border border-gray-200 h-fit">
                <div class="p-4">
                    @php
                        // Menu items with correct permission names
                        $settingsMenu = [
                            [
                                'name' => 'Languages',
                                'path' => 'languages',
                                'icon' => 'fas fa-language',
                                'permission' => 'languages',
                            ],
                            [
                                'name' => 'Regions',
                                'path' => 'regions',
                                'icon' => 'fas fa-map-marked-alt',
                                'permission' => 'regions',
                            ],
                            [
                                'name' => 'Role & Permissions',
                                'path' => 'roles',
                                'icon' => 'fas fa-user-shield',
                                'permission' => 'roles',
                            ],
                            [
                                'name' => 'Permissions',
                                'path' => 'permissions',
                                'icon' => 'fas fa-lock',
                                'permission' => 'permissions',
                            ],
                            [
                                'name' => 'Stores',
                                'path' => 'stores',
                                'icon' => 'fas fa-store',
                                'permission' => 'stores',
                            ],
                            [
                                'name' => 'Attributes',
                                'path' => 'attributes',
                                'icon' => 'far fa-list-alt',
                                'permission' => 'attribute',
                            ],
                            [
                                'name' => 'Users',
                                'path' => 'users',
                                'icon' => 'fas fa-users',
                                'permission' => 'users',
                            ],
                            [
                                'name' => 'Ftp Sources',
                                'path' => 'ftp-sources',
                                'icon' => 'far fa-solid fa-file',
                                'permission' => 'ftp-sources',
                            ],
                            [
                                'name' => 'Vendors',
                                'path' => 'vendors',
                                'icon' => 'fas fa-industry',
                                'permission' => 'vendors',
                            ],
                            [
                                'name' => 'Manufacturers',
                                'path' => 'manufacturers',
                                'icon' => 'fas fa-industry',
                                'permission' => 'manufacturers',
                            ],
                            [
                                'name' => 'Conditions',
                                'path' => 'conditions',
                                'icon' => 'fas fa-check-circle',
                                'permission' => 'conditions',
                            ],
                            [
                                'name' => 'Price Stock Regions',
                                'path' => 'price-stock-regions',
                                'icon' => 'fas fa-map-marker-alt',
                                'permission' => 'price-stock-regions',
                            ],
                        ];

                        $user = auth()->user();

                        // Filter menu items by permission
                        $settingsMenu = collect($settingsMenu)
                            ->filter(fn($item) => $user && $user->hasPermission($item['permission']))
                            ->sortByDesc('path'); // Latest first (optional)
                    @endphp

                    @foreach ($settingsMenu as $item)
                        <a href="{{ url('admin/settings/' . $item['path']) }}"
                            class="settings-tab w-full {{ request()->segment(3) === $item['path'] ? 'active' : '' }}">
                            <i class="{{ $item['icon'] }}"></i>
                            <span>{{ $item['name'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>


            {{-- Settings Content --}}
            <div class="flex-1">
                <div id="settingsContent" class="bg-white rounded-lg shadow-sm border border-gray-200 ">
                    @yield('settings-content')
                </div>
            </div>
        </div>
    </div>
@endsection
