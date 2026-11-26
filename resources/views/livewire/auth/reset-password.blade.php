<div class="min-h-[75vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white rounded-2xl border border-mist p-8 space-y-6">
        <div>
            <h2 class="font-display text-center text-3xl font-bold text-neem">Reset Password</h2>
            <p class="mt-2 text-center text-sm text-slate-500">
                Create a new secure password for your account.
            </p>
        </div>

        <form wire:submit.prevent="resetPassword" class="space-y-4">
            <input type="hidden" wire:model="token">

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">Email address</label>
                <input wire:model="email" id="email" type="email" required class="field @error('email') !border-red-400 @enderror">
                @error('email') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">New Password</label>
                <div class="relative" x-data="{ show: false }">
                    <input wire:model="password" id="password" type="password" :type="show ? 'text' : 'password'" required class="!pr-11 field @error('password') !border-red-400 @enderror">
                    <button type="button" @click="show = !show" class="password-toggle absolute inset-y-0 right-0 px-3 flex items-center text-slate-500 hover:text-primary-600 focus-visible:text-primary-600" :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show.toString()" tabindex="0"><svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg><svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 5.6A9.8 9.8 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.6 6.6C3.9 8.3 2.5 12 2.5 12S6 18.5 12 18.5c1.7 0 3.2-.5 4.5-1.2M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>
                </div>
                @error('password') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1">Confirm New Password</label>
                <div class="relative" x-data="{ show: false }">
                    <input wire:model="password_confirmation" id="password_confirmation" type="password" :type="show ? 'text' : 'password'" required class="!pr-11 field">
                    <button type="button" @click="show = !show" class="password-toggle absolute inset-y-0 right-0 px-3 flex items-center text-slate-500 hover:text-primary-600 focus-visible:text-primary-600" :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show.toString()" tabindex="0"><svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg><svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 5.6A9.8 9.8 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.6 6.6C3.9 8.3 2.5 12 2.5 12S6 18.5 12 18.5c1.7 0 3.2-.5 4.5-1.2M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>
                </div>
            </div>

            <div>
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-3.5 rounded-[10px] transition-colors flex items-center justify-center gap-2">
                    Reset Password
                </button>
            </div>
        </form>
    </div>
</div>
