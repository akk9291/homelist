<div class="min-h-[85vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white rounded-2xl border border-mist p-8 space-y-6">
        <div>
            <h2 class="font-display text-center text-3xl font-bold text-neem">Create an account</h2>
            <p class="mt-2 text-center text-sm text-slate-500">
                Or
                <a href="{{ route('login') }}" class="font-semibold text-primary-600 hover:underline">log in to your account</a>
            </p>
        </div>

        <form wire:submit.prevent="register" class="space-y-4">
            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">Full name</label>
                <input wire:model="name" id="name" type="text" required class="field @error('name') !border-red-400 @enderror">
                @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">Email address</label>
                <input wire:model="email" id="email" type="email" required class="field @error('email') !border-red-400 @enderror">
                @error('email') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            @include('partials.phone-otp', ['name' => 'phone', 'id' => 'reg-phone', 'label' => 'Mobile number', 'value' => $phone, 'wire' => 'phone', 'error' => $errors->first('phone')])

            <div>
                <label for="role" class="block text-sm font-semibold text-slate-700 mb-1">I am a</label>
                <select wire:model="role" id="role" class="field cursor-pointer">
                    <option value="customer">Customer (Home Buyer / Tenant)</option>
                    <option value="agent">Real Estate Agent / Broker</option>
                </select>
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Password</label>
                <div class="relative" x-data="{ show: false }">
                    <input wire:model="password" id="password" type="password" :type="show ? 'text' : 'password'" required class="!pr-11 field @error('password') !border-red-400 @enderror">
                    <button type="button" @click="show = !show" class="password-toggle absolute inset-y-0 right-0 px-3 flex items-center text-slate-500 hover:text-primary-600 focus-visible:text-primary-600" :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show.toString()" tabindex="0"><svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg><svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 5.6A9.8 9.8 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.6 6.6C3.9 8.3 2.5 12 2.5 12S6 18.5 12 18.5c1.7 0 3.2-.5 4.5-1.2M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>
                </div>
                @error('password') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1">Confirm password</label>
                <div class="relative" x-data="{ show: false }">
                    <input wire:model="password_confirmation" id="password_confirmation" type="password" :type="show ? 'text' : 'password'" required class="!pr-11 field">
                    <button type="button" @click="show = !show" class="password-toggle absolute inset-y-0 right-0 px-3 flex items-center text-slate-500 hover:text-primary-600 focus-visible:text-primary-600" :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show.toString()" tabindex="0"><svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg><svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 5.6A9.8 9.8 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.6 3.4M6.6 6.6C3.9 8.3 2.5 12 2.5 12S6 18.5 12 18.5c1.7 0 3.2-.5 4.5-1.2M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-3.5 rounded-[10px] transition-colors flex items-center justify-center gap-2">
                    Create account
                </button>
            </div>
        </form>

        <div class="relative flex py-2 items-center">
            <div class="flex-grow border-t border-slate-200"></div>
            <span class="flex-shrink mx-4 text-slate-400 text-sm">or</span>
            <div class="flex-grow border-t border-slate-200"></div>
        </div>

        <div>
            <a href="{{ route('auth.google') }}" class="w-full border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold py-3 rounded-xl transition-colors flex items-center justify-center gap-3">
                <svg class="w-5 h-5" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l3.66-2.85z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.85c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                Continue with Google
            </a>
        </div>
    </div>
</div>
