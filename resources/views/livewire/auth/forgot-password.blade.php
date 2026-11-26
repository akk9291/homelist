<div class="min-h-[70vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white rounded-2xl border border-mist p-8 space-y-6">
        <div>
            <h2 class="font-display text-center text-3xl font-bold text-neem">Forgot Password</h2>
            <p class="mt-2 text-center text-sm text-slate-500">
                Enter your email address and we'll send you a link to reset your password.
            </p>
        </div>

        @if (session()->has('success'))
            <div class="bg-green-50 text-green-700 p-4 rounded-xl text-sm border border-green-100">
                {{ session('success') }}
            </div>
        @endif

        <form wire:submit.prevent="sendResetLink" class="space-y-4">
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">Email address</label>
                <input wire:model="email" id="email" type="email" required class="field @error('email') !border-red-400 @enderror">
                @error('email') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-3.5 rounded-[10px] transition-colors flex items-center justify-center gap-2">
                    Send Reset Link
                </button>
            </div>
        </form>

        <div class="text-center text-sm">
            <a href="{{ route('login') }}" class="font-semibold text-primary-600 hover:underline">Back to login</a>
        </div>
    </div>
</div>
