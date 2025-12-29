<!-- resources/views/auth/register.blade.php -->
<x-guest-layout>
    <div class="w-full max-w-3xl mx-auto rounded-2xl flex overflow-hidden gap-y-6 bg-white shadow-card sm:mb-20">
        <!-- Image Section -->
        <img src="{{ asset('assets/props-product.webp') }}" alt="auth" class="hidden sm:block w-full sm:max-w-xs md:max-w-sm" />

        <!-- Form Section -->
        <div class="w-full p-6">
            <h1 class="text-3xl font-bold mb-6 text-green-600 text-center">Sign Up</h1>

            <!-- Session Status -->
            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form method="POST" action="{{ route('register') }}">
                @csrf

                <!-- Name -->
                <div class="mb-4">
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">
                        {{ __('Full Name') }}
                    </label>
                    <x-text-input
                        id="name"
                        class="block mt-1 w-full h-12 px-4 rounded-lg border"
                        type="text"
                        name="name"
                        :value="old('name')"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="Enter your full name"
                    />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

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
                        autocomplete="email"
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
                        autocomplete="new-password"
                        placeholder="••••••••"
                    />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <!-- Confirm Password -->
                <div class="mb-4">
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">
                        {{ __('Confirm Password') }}
                    </label>
                    <x-text-input
                        id="password_confirmation"
                        class="block mt-1 w-full h-12 px-4 rounded-lg border"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="••••••••"
                    />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                </div>

                @if ($errors->any())
                    <div class="text-red-500 text-sm mb-4">
                        {{ __('Whoops! Something went wrong.') }}
                    </div>
                @endif

                <!-- Sign Up Button -->
                <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white font-semibold py-2 rounded mb-4">
                    {{ __('Sign Up') }}
                </button>

                <!-- Already have an account? Sign In in one line -->
                <div class="text-center">
                    <p class="text-sm text-gray-600">
                        {{ __('Already have an account?') }}
                        <a class="text-green-600 font-semibold hover:underline rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500" href="{{ route('login') }}">
                            {{ __('Sign In') }}
                        </a>
                    </p>
                </div>
            </form>
        </div>
    </div>
</x-guest-layout>
