{{-- EMI calculator for one property. Starts from the listing's own price; runs in the browser. --}}
@php $price = (int) round($price); @endphp
<div class="bg-white rounded-[14px] border border-mist p-6"
     x-data="{
        listPrice: {{ $price }},
        price: {{ $price }},
        downPct: 20,
        rate: 8.5,
        years: 20,
        get down() { return Math.round(this.price * this.downPct / 100); },
        set down(v) { v = Math.max(0, Math.min(+v || 0, this.price)); this.downPct = this.price ? Math.round(v / this.price * 1000) / 10 : 0; },
        loan() { return Math.max(0, this.price - this.down); },
        emi() {
            const P = this.loan(), n = Math.max(1, Math.round(this.years || 1)) * 12, r = (+this.rate || 0) / 1200;
            if (P <= 0) return 0;
            if (r === 0) return P / n;
            const f = Math.pow(1 + r, n); return P * r * f / (f - 1);
        },
        total() { return this.emi() * Math.max(1, Math.round(this.years || 1)) * 12; },
        interest() { return Math.max(0, this.total() - this.loan()); },
        inr(n) { return '₹' + Math.round(n || 0).toLocaleString('en-IN'); },
        short(n) {
            n = n || 0;
            if (n >= 1e7) return '₹' + (n / 1e7).toFixed(2).replace(/\.?0+$/, '') + ' Cr';
            if (n >= 1e5) return '₹' + (n / 1e5).toFixed(2).replace(/\.?0+$/, '') + ' L';
            return this.inr(n);
        },
     }">
    <div class="flex flex-wrap items-baseline justify-between gap-3 mb-6">
        <h2 class="font-display text-2xl font-bold text-neem">Home loan EMI for this property</h2>
        <a :href="'{{ route('pages.emi') }}?price=' + price" class="text-sm font-semibold text-primary-600 hover:underline">Full calculator with yearly schedule</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <div class="space-y-6">
            <div>
                <div class="flex justify-between items-baseline gap-3">
                    <label for="emiw-price" class="text-sm font-semibold text-[#3A4459]">Property price</label>
                    <span class="text-sm font-bold text-neem tabular" x-text="short(price)"></span>
                </div>
                <input id="emiw-price" type="number" min="100000" step="10000" x-model.number="price" class="field !py-2 mt-2 tabular">
                <p class="mt-1.5 text-xs text-[#667189]">
                    <span x-show="price === listPrice">Listed price of this property.</span>
                    <button type="button" x-show="price !== listPrice" x-cloak @click="price = listPrice" class="font-semibold text-primary-600 hover:underline">Reset to listed price (<span x-text="short(listPrice)"></span>)</button>
                </p>
            </div>

            <div>
                <div class="flex justify-between items-baseline gap-3">
                    <label for="emiw-down" class="text-sm font-semibold text-[#3A4459]">Down payment</label>
                    <span class="text-sm font-bold text-neem tabular"><span x-text="short(down)"></span> (<span x-text="downPct"></span>%)</span>
                </div>
                <input type="range" min="0" max="90" step="5" x-model.number="downPct" class="w-full mt-2 accent-[#2A4470]" aria-label="Down payment percentage">
                <input id="emiw-down" type="number" min="0" step="10000" :value="down" @change="down = $event.target.value" class="field !py-2 mt-2 tabular">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="emiw-rate" class="text-sm font-semibold text-[#3A4459]">Interest rate (%)</label>
                    <input id="emiw-rate" type="number" min="1" max="20" step="0.05" x-model.number="rate" class="field !py-2 mt-2 tabular">
                </div>
                <div>
                    <label for="emiw-years" class="text-sm font-semibold text-[#3A4459]">Tenure (years)</label>
                    <input id="emiw-years" type="number" min="1" max="30" step="1" x-model.number="years" class="field !py-2 mt-2 tabular">
                </div>
            </div>
            <input type="range" min="1" max="30" step="1" x-model.number="years" class="w-full accent-[#2A4470]" aria-label="Tenure in years">
        </div>

        <div class="bg-paper rounded-2xl p-6 border border-mist flex flex-col" aria-live="polite">
            <p class="text-sm font-medium text-[#667189]">Monthly EMI</p>
            <p class="font-display text-4xl font-bold text-neem tabular mt-1" x-text="inr(emi())"></p>
            <p class="text-sm text-[#667189] mt-1">for <span x-text="years"></span> years at <span x-text="rate"></span>%</p>

            <div class="mt-5 h-3 rounded-full overflow-hidden flex bg-mist" role="img" :aria-label="'Interest is ' + Math.round(interest() / (total() || 1) * 100) + ' percent of what you repay'">
                <div class="bg-primary-600" :style="`width: ${loan() / (total() || 1) * 100}%`"></div>
                <div class="bg-amber-500 flex-1"></div>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="flex items-center gap-1.5 text-[#667189]"><span class="w-2.5 h-2.5 rounded-sm bg-primary-600"></span>Loan amount</dt>
                    <dd class="font-bold text-neem tabular mt-0.5" x-text="inr(loan())"></dd>
                </div>
                <div>
                    <dt class="flex items-center gap-1.5 text-[#667189]"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span>Total interest</dt>
                    <dd class="font-bold text-neem tabular mt-0.5" x-text="inr(interest())"></dd>
                </div>
            </dl>

            <div class="border-t border-mist pt-4 mt-auto flex justify-between items-baseline gap-3">
                <span class="text-sm font-semibold text-[#3A4459]">Total you repay</span>
                <span class="text-lg font-bold text-neem tabular" x-text="inr(total())"></span>
            </div>
            <p class="mt-3 text-xs text-[#667189]">Estimate only. Your bank's rate and fees decide the final EMI.</p>
        </div>
    </div>
</div>
