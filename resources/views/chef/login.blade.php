<x-layouts.chef title="Chef Login">
    <div class="mx-auto flex min-h-screen max-w-sm flex-col justify-center p-6">
        <form method="POST" action="{{ route('chef.login.store') }}" class="space-y-4 rounded-2xl bg-white p-6 shadow">
            @csrf

            <h1 class="text-2xl font-bold text-gray-900">Chef Login</h1>

            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                       class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-gray-700">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       class="w-full rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-indigo-600 py-3 font-semibold text-white hover:bg-indigo-500">
                Sign in
            </button>
        </form>
    </div>
</x-layouts.chef>
