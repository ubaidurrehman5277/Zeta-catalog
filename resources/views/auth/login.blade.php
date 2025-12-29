<!-- resources/views/auth/login.blade.php -->
<x-guest-layout>
    <div class="w-full max-w-3xl mx-auto rounded-2xl flex overflow-hidden gap-y-6 bg-white shadow-card sm:mb-20">
        <!-- Image Section -->
        <img src="{{ asset('assets/product.webp') }}" alt="auth" class="hidden sm:block w-full sm:max-w-xs md:max-w-sm" />

        <!-- Form Section -->
        <div class="w-full p-6">
            <h1 class="text-3xl font-bold mb-6 text-green-600 text-center">Sign In</h1>

            <!-- Session Status -->
            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <!-- Email Address -->
                <div class="mb-4">
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
                        {{ __('Email Address') }}
                    </label>
                    <x-text-input
                        id="email"
                        class="block mt-1 w-full h-12 px-4 rounded-lg border"
                        type="email"
                        name="email"
                        :value="old('email')"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="example@email.com"
                    />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <!-- Password -->
                <div class="mb-4">
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                        {{ __('Password') }}
                    </label>
                    <x-text-input
                        id="password"
                        class="block mt-1 w-full h-12 px-4 rounded-lg border"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                    />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <!-- Remember Me -->
                <div class="block mt-4">
                    <label for="remember_me" class="inline-flex items-center">
                        <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-green-600 shadow-sm focus:ring-green-500" name="remember">
                        <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
                    </label>
                </div>

                @if ($errors->any())
                    <div class="text-red-500 text-sm mb-4">
                        {{ __('These credentials do not match our records.') }}
                    </div>
                @endif

                <div class="flex items-center justify-between mt-4 gap-4">
                    <!-- Forgot Password - Now takes more space -->
                    @if (Route::has('password.request'))
                        <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 whitespace-nowrap flex-1" href="{{ route('password.request') }}">
                            {{ __('Forgot your password?') }}
                        </a>
                    @endif

                    <!-- Sign In Button - Now takes less space -->
                    <button type="submit" class="bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-8 rounded w-auto min-w-32">
                        {{ __('Sign In') }}
                    </button>
                </div>

                <div class="mt-4 text-center">
                    <p class="text-sm text-gray-600">
                        {{ __('Don\'t have an account?') }}
                        <a class="text-green-600 font-semibold hover:underline rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500" href="{{ route('register') }}">
                            {{ __('Sign Up') }}
                        </a>
                    </p>
                </div>
            </form>
        </div>
    </div>
</x-guest-layout>
