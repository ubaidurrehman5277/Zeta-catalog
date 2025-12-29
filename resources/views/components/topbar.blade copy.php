<!-- FILE 2: resources/views/components/topbar.blade.php -->
<header class="fixed top-0 left-0 right-0 bg-white border-b border-gray-200 h-16 z-40">
    <div class="flex items-center justify-between h-full px-6">
        <!-- Logo -->
        <div class="flex items-center">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center">
                <svg class="w-8 h-8" viewBox="0 0 40 40" fill="none">
                    <circle cx="20" cy="20" r="18" fill="rgb(1, 190, 95)"/>
                    <path d="M20 8L24 16H16L20 8Z" fill="#FCD34D"/>
                    <circle cx="20" cy="20" r="6" fill="#FCD34D"/>
                </svg>
                <span class="ml-2 text-xl font-semibold">
                    <span style="color: rgb(1, 190, 95)">Store</span><span class="text-gray-800">King</span>
                </span>
            </a>
        </div>

        <!-- Right Section -->
        <div class="flex items-center space-x-4">

            <!-- Notification Bell -->
            <div class="relative">
                <button id="notificationBtn" class="w-9 h-9 flex items-center justify-center text-white rounded-lg hover:opacity-90" style="background-color: rgb(1, 190, 95)">
                    <i class="far fa-bell text-base"></i>
                    <span class="absolute top-0 right-0 block w-2.5 h-2.5 bg-red-500 rounded-full border border-white"></span>
                </button>

                <!-- Notification Dropdown -->
                <div id="notificationPanel" class="absolute right-0 top-full mt-2 w-80 bg-white rounded-lg shadow-xl border border-gray-200 z-50 opacity-0 scale-95 transform transition-all duration-200 origin-top-right pointer-events-none">
                    <div class="p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-semibold">Notifications</h3>
                            <span class="text-xs text-gray-500">4 new</span>
                        </div>
                        <ul class="divide-y divide-gray-200">
                            <li class="py-2.5 hover:bg-gray-50 cursor-pointer rounded px-2">
                                <div class="flex items-start gap-2">
                                    <i class="fas fa-shopping-cart text-[rgb(1, 190, 95)] mt-0.5"></i>
                                    <div>
                                        <p class="text-sm text-gray-900">New order received</p>
                                        <p class="text-xs text-gray-500">2 minutes ago</p>
                                    </div>
                                </div>
                            </li>
                            <li class="py-2.5 hover:bg-gray-50 cursor-pointer rounded px-2">
                                <div class="flex items-start gap-2">
                                    <i class="fas fa-exclamation-triangle text-red-500 mt-0.5"></i>
                                    <div>
                                        <p class="text-sm text-gray-900">Product out of stock</p>
                                        <p class="text-xs text-gray-500">15 minutes ago</p>
                                    </div>
                                </div>
                            </li>
                            <li class="py-2.5 hover:bg-gray-50 cursor-pointer rounded px-2">
                                <div class="flex items-start gap-2">
                                    <i class="far fa-user text-[rgb(1, 190, 95)] mt-0.5"></i>
                                    <div>
                                        <p class="text-sm text-gray-900">New customer registered</p>
                                        <p class="text-xs text-gray-500">1 hour ago</p>
                                    </div>
                                </div>
                            </li>
                            <li class="py-2.5 hover:bg-gray-50 cursor-pointer rounded px-2">
                                <div class="flex items-start gap-2">
                                    <i class="fas fa-sync text-blue-500 mt-0.5"></i>
                                    <div>
                                        <p class="text-sm text-gray-900">System update available</p>
                                        <p class="text-xs text-gray-500">2 hours ago</p>
                                    </div>
                                </div>
                            </li>
                        </ul>
                        <div class="mt-3 pt-3 border-t border-gray-200">
                            <a href="#" class="text-xs text-center block" style="color: rgb(1, 190, 95)">View all notifications</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Menu Toggle -->
            <button id="toggleSidebar" class="w-9 h-9 flex items-center justify-center hover:bg-gray-100 rounded-lg">
                <i class="fas fa-align-left text-gray-700 text-lg"></i>
            </button>

            <!-- Account Dropdown -->
            <div class="relative">
                <button id="accountBtn" class="flex items-center gap-3 hover:opacity-80 transition-opacity">
                    <img class="flex-shrink-0 w-9 h-9 object-cover rounded-lg" src="https://ui-avatars.com/api/?name={{ auth()->user()->name ?? 'User' }}&background=01be5f&color=fff" alt="avatar">
                    <h3 class="whitespace-nowrap text-sm capitalize text-left leading-[17px]">Hello <b class="block font-semibold">{{ auth()->user()->name ?? 'User' }}</b></h3>
                </button>

                <!-- Account Panel Dropdown -->
                <div id="accountPanel" class="absolute right-0 top-full mt-2 w-80 bg-white rounded-lg shadow-xl border border-gray-200 z-50 opacity-0 scale-95 transform transition-all duration-200 origin-top-right pointer-events-none">
                    <div class="p-6">
                        <div class="w-fit mx-auto text-center mb-5">
                            <figure class="relative z-10 w-[98px] h-[98px] border-2 border-dashed rounded-full inline-flex items-center justify-center border-white bg-gradient-to-t from-[#FF7A00] to-[#FF016C] before:absolute before:top-1/2 before:left-1/2 before:-translate-x-1/2 before:-translate-y-1/2 before:w-24 before:h-24 before:rounded-full before:-z-10 before:bg-white">
                                <img class="w-[90px] h-[90px] rounded-full shadow-lg" src="https://ui-avatars.com/api/?name={{ auth()->user()->name ?? 'User' }}&background=01be5f&color=fff&size=90" alt="avatar">
                            </figure>
                            <label class="block w-11 h-11 mx-auto -mt-7 mb-3 relative z-10 rounded-full border-2 cursor-pointer border-white bg-[#1F1F39] text-white hover:opacity-80">
                                <input accept="image/png, image/jpeg, image/jpg" type="file" id="imageProperty" class="w-full h-full rounded-full opacity-0 cursor-pointer">
                                <i class="fas fa-pen absolute top-1/2 left-1/2 -translate-y-1/2 -translate-x-1/2 text-sm"></i>
                            </label>
                            <h3 class="font-medium text-sm leading-6 capitalize mb-0.5">{{ auth()->user()->name ?? 'User' }}</h3>
                            <p class="text-xs text-gray-500 mb-0.5">{{ auth()->user()->email ?? 'user@example.com' }}</p>
                            <p class="text-xs text-gray-500">+92 300 0000000</p>
                            <h3 class="font-medium text-sm leading-6 capitalize mt-2" style="color: rgb(1, 190, 95)">Rs0.00</h3>
                        </div>
                    </div>
                    <div class="p-2">
                        <a href="#" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 text-sm text-gray-700 border-b border-gray-200 rounded-t-lg">
                            <i class="far fa-edit w-4 text-center"></i>
                            <span>Edit Profile</span>
                        </a>
                        <a href="#" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 text-sm text-gray-700 border-b border-gray-200">
                            <i class="fas fa-key w-4 text-center"></i>
                            <span>Change Password</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" style="display: contents;">
                            @csrf
                            <button type="submit" class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 text-sm text-gray-700 rounded-b-lg w-full text-left">
                                <i class="fas fa-sign-out-alt w-4 text-center"></i>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
