{{--
    Mobile number field with SMS OTP verification.
    Params: name, id, label, value, wire (Livewire model name, optional), error (message, optional), required (bool)
    When OTP is off in Site Settings this is a plain mobile number field.
--}}
@php
    $otpOn = \App\Services\PhoneOtp::enabled();
    $name = $name ?? 'phone';
    $id = $id ?? 'phone';
    $value = $value ?? '';
    $required = $required ?? true;
    $wire = $wire ?? null;
    $error = $error ?? null;
    $alreadyVerified = $otpOn && $value && \App\Services\PhoneOtp::isVerified($value);
@endphp
<div x-data="phoneOtp({ enabled: {{ $otpOn ? 'true' : 'false' }}, verifiedPhone: @js($alreadyVerified ? \App\Services\PhoneOtp::normalize($value) : '') })"
     x-init="init()">
    <label for="{{ $id }}" class="field-label">{{ $label ?? 'Mobile number' }} @if($required)<span class="text-red-600">*</span>@endif</label>
    <div class="flex gap-2">
        <div class="relative flex-1 min-w-0">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-[#667189] tabular pointer-events-none">+91</span>
            <input id="{{ $id }}" x-ref="phone" type="tel" name="{{ $name }}" value="{{ $value }}" @if($wire) wire:model="{{ $wire }}" @endif
                   @input="onPhoneInput()" @if($required) required @endif inputmode="numeric" autocomplete="tel-national" maxlength="14" placeholder="98XXX XXXXX"
                   class="field !pl-12 tabular {{ !empty($error) ? '!border-red-400' : '' }}" :class="enabled && verified && '!border-emerald-500 !pr-10'">
            <svg x-show="enabled && verified" x-cloak class="absolute right-3 inset-y-0 my-auto w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        </div>
        @if($otpOn)
            <button type="button" x-show="!verified" @click="send()" :disabled="busy || wait > 0"
                    class="shrink-0 px-4 rounded-[10px] font-semibold text-sm bg-neem text-white hover:bg-[#1D2F52] disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap"
                    x-text="busy && !sent ? 'Sending…' : (sent ? (wait > 0 ? 'Resend in ' + wait + 's' : 'Resend OTP') : 'Send OTP')">Send OTP</button>
        @endif
    </div>

    @if($otpOn)
        <div x-show="sent && !verified" x-cloak class="mt-3 flex gap-2">
            <label for="{{ $id }}-code" class="sr-only">6-digit code</label>
            <input id="{{ $id }}-code" x-ref="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="Enter 6-digit OTP"
                   x-model="code" @input="code = code.replace(/\D/g, '').slice(0, 6); if (code.length === 6) verify()" @keydown.enter.prevent="verify()"
                   class="field flex-1 min-w-0 tabular tracking-[.3em] text-center font-semibold">
            <button type="button" @click="verify()" :disabled="busy || code.length !== 6"
                    class="shrink-0 px-4 rounded-[10px] font-semibold text-sm bg-amber-500 text-neem hover:bg-amber-400 disabled:opacity-50 disabled:cursor-not-allowed">Verify</button>
        </div>
        <p x-show="msg" x-cloak x-text="msg" class="text-sm mt-1.5" :class="ok ? 'text-emerald-700' : 'text-red-600'" role="status" aria-live="polite"></p>
        <p x-show="!sent && !verified && !msg" class="text-xs text-[#667189] mt-1">We'll send a one-time code to verify this number.</p>
    @endif
    @if(!empty($error))<p class="text-sm text-red-600 mt-1">{{ $error }}</p>@endif
</div>
