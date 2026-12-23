<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 lg:pt-14"
     x-data="razorpayCheckout()" @razorpay-open.window="open($event.detail.options)">
    <h1 class="font-display text-4xl sm:text-5xl font-bold text-neem">Choose a plan</h1>
    <p class="mt-3 text-lg text-[#667189] max-w-2xl">Publish more properties, feature your listings and see the enquiries buyers send you.</p>

    @if($testMode)
        <p class="mt-5 rounded-xl bg-amber-100 text-amber-900 text-sm font-semibold px-4 py-3">Test mode: Razorpay test keys are in use, so no real money is charged.</p>
    @endif

    @if($plans->isEmpty())
        <div class="mt-10 rounded-2xl border border-dashed border-mist bg-white p-10 text-center">
            <p class="font-display text-xl font-bold text-neem">No plans are on sale right now</p>
            <p class="mt-2 text-[#667189]">Please check back soon, or contact us for a custom plan.</p>
        </div>
    @else
    <div class="mt-10 grid lg:grid-cols-12 gap-8">
        {{-- Plans --}}
        <section class="lg:col-span-7" aria-labelledby="plans-h">
            <h2 id="plans-h" class="font-display text-xl font-bold text-neem mb-4">1. Pick a plan</h2>
            <div class="grid sm:grid-cols-2 gap-4" role="radiogroup">
                @foreach($plans as $plan)
                    @php $sel = $selectedPlanId === $plan->id; @endphp
                    <button type="button" wire:click="$set('selectedPlanId', {{ $plan->id }})" role="radio" aria-checked="{{ $sel ? 'true' : 'false' }}"
                            class="text-left rounded-2xl border-2 p-5 bg-white transition {{ $sel ? 'border-neem shadow-[0_8px_24px_-12px_rgba(19,33,60,.35)]' : 'border-mist hover:border-primary-300' }}">
                        <span class="flex items-start justify-between gap-3">
                            <span class="font-display text-xl font-bold text-neem">{{ $plan->name }}</span>
                            <span class="shrink-0 w-5 h-5 rounded-full border-2 {{ $sel ? 'border-neem bg-neem ring-4 ring-inset ring-white' : 'border-mist' }}" aria-hidden="true"></span>
                        </span>
                        <span class="block mt-3">
                            <span class="font-display text-3xl font-bold text-neem tabular">₹{{ number_format($plan->price) }}</span>
                            <span class="text-[#667189]">/ {{ $plan->billing_period === 'lifetime' ? 'one time' : str_replace(['monthly', 'quarterly', 'yearly'], ['month', '3 months', 'year'], $plan->billing_period) }}</span>
                        </span>
                        <span class="block mt-1 text-xs text-[#667189]">+ 18% GST</span>
                        <ul class="mt-4 space-y-1.5 text-sm text-[#3A4459]">
                            <li>{{ $plan->property_limit ? $plan->property_limit . ' properties' : 'Unlimited properties' }}</li>
                            @if($plan->featured_limit)<li>{{ $plan->featured_limit }} featured {{ Str::plural('listing', $plan->featured_limit) }}</li>@endif
                            @if($plan->image_limit)<li>Up to {{ $plan->image_limit }} photos per property</li>@endif
                            @if($plan->video_limit)<li>{{ $plan->video_limit }} {{ Str::plural('video', $plan->video_limit) }} per property</li>@endif
                            <li>See buyer enquiries in your dashboard</li>
                        </ul>
                    </button>
                @endforeach
            </div>
            @error('selectedPlanId')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        </section>

        {{-- Summary and payment --}}
        <section class="lg:col-span-5" aria-labelledby="pay-h">
            <div class="rounded-2xl bg-white border border-mist p-6 sm:p-7 lg:sticky lg:top-28">
                <h2 id="pay-h" class="font-display text-xl font-bold text-neem">2. Pay</h2>
                @php $selPlan = $plans->firstWhere('id', $selectedPlanId); $t = $selPlan ? \App\Services\PaymentService::totals($selPlan) : null; @endphp

                @if($t)
                    <dl class="mt-5 space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-[#667189]">{{ $selPlan->name }} plan</dt><dd class="tabular">₹{{ number_format($t['amount'], 2) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-[#667189]">GST (18%)</dt><dd class="tabular">₹{{ number_format($t['gst'], 2) }}</dd></div>
                        <div class="flex justify-between pt-3 border-t border-mist font-display text-lg font-bold text-neem"><dt>Total</dt><dd class="tabular">₹{{ number_format($t['total'], 2) }}</dd></div>
                    </dl>
                @endif

                @if(empty($available))
                    <p class="mt-6 rounded-xl bg-paper border border-mist p-4 text-sm text-[#3A4459]">Online payment is being set up. To buy a plan now, call us on <a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->contact_phone ?? '') }}" class="font-semibold text-neem underline">{{ $settings->contact_phone ?? 'our office' }}</a>.</p>
                @else
                    @if(count($available) > 1)
                        <fieldset class="mt-6">
                            <legend class="field-label">Payment method</legend>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach($available as $g)
                                    <label class="relative">
                                        <input type="radio" wire:model.live="gateway" value="{{ $g }}" class="peer sr-only">
                                        <span class="flex flex-col items-center justify-center text-center rounded-xl border border-mist px-3 py-3 text-sm font-semibold text-[#3A4459] cursor-pointer peer-checked:border-neem peer-checked:bg-neem peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-neem/40">
                                            {{ $g === 'razorpay' ? 'Pay online' : 'Bank transfer' }}
                                            <span class="text-xs font-normal opacity-80">{{ $g === 'razorpay' ? 'UPI, card, netbanking' : 'NEFT / IMPS / UPI to our account' }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    @if($gateway === 'bank_transfer' && $bankDetails)
                        <div class="mt-5 space-y-4">
                            <div class="rounded-xl bg-paper border border-mist p-4 text-sm text-[#3A4459]">
                                <p class="font-semibold text-neem mb-1">Transfer {{ $t ? '₹' . number_format($t['total'], 2) : 'the total' }} to:</p>
                                <p class="whitespace-pre-line">{{ $bankDetails }}</p>
                            </div>
                            <div>
                                <label for="co-utr" class="field-label">UTR / transaction reference <span class="text-red-600">*</span></label>
                                <input id="co-utr" type="text" wire:model="utrNumber" maxlength="40" autocomplete="off" placeholder="e.g. 412345678901" class="field tabular @error('utrNumber') !border-red-400 @enderror">
                                @error('utrNumber')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="co-notes" class="field-label">Note <span class="font-normal text-[#667189]">(optional)</span></label>
                                <textarea id="co-notes" wire:model="notes" rows="2" maxlength="500" class="field"></textarea>
                            </div>
                        </div>
                    @endif

                    @error('gateway')<p class="mt-4 text-sm text-red-600">{{ $message }}</p>@enderror
                    <p x-show="error" x-text="error" x-cloak class="mt-4 text-sm text-red-600"></p>

                    <button type="button" wire:click="processCheckout" wire:loading.attr="disabled" :disabled="busy"
                            class="btn-primary w-full mt-6 disabled:opacity-60">
                        <span wire:loading.remove wire:target="processCheckout">
                            {{ $gateway === 'bank_transfer' ? 'Submit transfer details' : 'Pay ' . ($t ? '₹' . number_format($t['total'], 2) : '') }}
                        </span>
                        <span wire:loading wire:target="processCheckout">Please wait…</span>
                    </button>
                    <p class="mt-3 text-xs text-[#667189] text-center">
                        {{ $gateway === 'bank_transfer' ? 'Your plan starts once we confirm the transfer.' : 'Payments are processed securely by Razorpay. Your plan starts as soon as the payment goes through.' }}
                    </p>
                @endif
            </div>
        </section>
    </div>
    @endif

    {{-- Razorpay Checkout posts the result here --}}
    <form x-ref="verify" method="POST" action="{{ route('payments.razorpay.verify') }}" class="hidden">
        @csrf
        <input type="hidden" name="razorpay_order_id" x-ref="oid">
        <input type="hidden" name="razorpay_payment_id" x-ref="pid">
        <input type="hidden" name="razorpay_signature" x-ref="sig">
    </form>

    <script>
        // Defined before Alpine starts, so x-data="razorpayCheckout()" can use it
        window.razorpayCheckout = () => ({
            busy: false,
            error: '',
            loadScript() {
                if (window.Razorpay) return Promise.resolve();
                return new Promise((resolve, reject) => {
                    const s = document.createElement('script');
                    s.src = 'https://checkout.razorpay.com/v1/checkout.js';
                    s.onload = resolve;
                    s.onerror = () => reject(new Error('Could not load Razorpay. Check your internet connection and try again.'));
                    document.head.appendChild(s);
                });
            },
            async open(options) {
                this.error = '';
                this.busy = true;
                try {
                    await this.loadScript();
                } catch (e) {
                    this.error = e.message; this.busy = false; return;
                }
                const rzp = new window.Razorpay({
                    ...options,
                    handler: (res) => {
                        this.$refs.oid.value = res.razorpay_order_id;
                        this.$refs.pid.value = res.razorpay_payment_id;
                        this.$refs.sig.value = res.razorpay_signature;
                        this.$refs.verify.submit();
                    },
                    modal: { ondismiss: () => { this.busy = false; }, confirm_close: true },
                });
                rzp.on('payment.failed', (res) => {
                    this.error = (res.error && res.error.description) ? res.error.description + ' You can try again.' : 'The payment failed. You can try again.';
                    fetch(@js(route('payments.razorpay.failed')), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        body: JSON.stringify({ order_id: options.order_id, reason: res.error ? res.error.description : null }),
                    }).catch(() => {});
                });
                rzp.open();
            },
        });
    </script>
</div>
