@extends('layouts.app')

@php $siteName = $settings->site_name ?? 'Homelist'; @endphp

@section('title', 'Home loan EMI calculator - monthly EMI, interest and schedule | ' . $siteName)
@section('meta_description', 'Calculate your home loan EMI in rupees. Enter the property price, down payment, interest rate and tenure to see the monthly EMI, total interest and a year-by-year repayment schedule.')

@push('head')
    <script type="application/ld+json">{!! json_encode([
        '@@context' => 'https://schema.org',
        '@@type' => 'WebApplication',
        'name' => 'Home loan EMI calculator',
        'url' => route('pages.emi'),
        'applicationCategory' => 'FinanceApplication',
        'operatingSystem' => 'Any',
        'offers' => ['@@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'INR'],
        'publisher' => ['@@type' => 'Organization', 'name' => $siteName, 'url' => url('/')],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12"
     x-data="emiCalc({{ (int) request('price', 5000000) }})">
    <div class="max-w-3xl">
        <h1 class="font-display text-4xl sm:text-5xl font-bold text-neem leading-tight">Home loan EMI calculator</h1>
        <p class="mt-4 text-lg text-[#667189]">See your monthly EMI, the total interest you'll pay, and how the loan reduces year by year.</p>
    </div>

    <div class="mt-10 grid lg:grid-cols-12 gap-8">
        {{-- Inputs --}}
        <div class="lg:col-span-7 bg-white border border-mist rounded-2xl p-6 sm:p-8 space-y-8">
            <div>
                <div class="flex items-baseline justify-between gap-4">
                    <label for="emi-price" class="font-semibold text-neem">Property price</label>
                    <span class="font-display text-xl font-bold text-neem tabular" x-text="short(price)"></span>
                </div>
                <input id="emi-price-range" type="range" min="500000" max="100000000" step="100000" x-model.number="price" class="w-full mt-3 accent-[#2A4470]" aria-label="Property price slider">
                <div class="mt-3 flex items-center gap-2">
                    <span class="text-[#667189]">₹</span>
                    <input id="emi-price" type="number" min="100000" step="10000" x-model.number="price" class="field !py-2 tabular">
                </div>
            </div>

            <div>
                <div class="flex items-baseline justify-between gap-4">
                    <label for="emi-down" class="font-semibold text-neem">Down payment</label>
                    <span class="font-display text-xl font-bold text-neem tabular"><span x-text="short(down)"></span> <span class="text-sm font-sans font-normal text-[#667189]" x-text="'(' + downPct() + '%)'"></span></span>
                </div>
                <input type="range" min="0" :max="price" step="50000" x-model.number="down" class="w-full mt-3 accent-[#2A4470]" aria-label="Down payment slider">
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <span class="text-[#667189]">₹</span>
                    <input id="emi-down" type="number" min="0" step="10000" x-model.number="down" class="field !py-2 !w-48 tabular">
                    <template x-for="p in [10, 20, 30]" :key="p">
                        <button type="button" @click="down = Math.round(price * p / 100)" class="px-3 py-2 rounded-lg border border-mist text-sm text-neem hover:border-primary-300" x-text="p + '%'"></button>
                    </template>
                </div>
                <p class="mt-2 text-sm text-[#667189]">Banks usually lend up to 75–90% of the property value, so plan for at least 10–25% down.</p>
            </div>

            <div class="grid sm:grid-cols-2 gap-8">
                <div>
                    <div class="flex items-baseline justify-between gap-4">
                        <label for="emi-rate" class="font-semibold text-neem">Interest rate</label>
                        <span class="font-display text-xl font-bold text-neem tabular" x-text="rate + '%'"></span>
                    </div>
                    <input type="range" min="6" max="15" step="0.05" x-model.number="rate" class="w-full mt-3 accent-[#2A4470]" aria-label="Interest rate slider">
                    <input id="emi-rate" type="number" min="1" max="20" step="0.05" x-model.number="rate" class="field !py-2 mt-3 tabular">
                </div>
                <div>
                    <div class="flex items-baseline justify-between gap-4">
                        <label for="emi-years" class="font-semibold text-neem">Loan tenure</label>
                        <span class="font-display text-xl font-bold text-neem tabular" x-text="years + ' years'"></span>
                    </div>
                    <input type="range" min="1" max="30" step="1" x-model.number="years" class="w-full mt-3 accent-[#2A4470]" aria-label="Loan tenure slider">
                    <input id="emi-years" type="number" min="1" max="30" step="1" x-model.number="years" class="field !py-2 mt-3 tabular">
                </div>
            </div>
        </div>

        {{-- Result --}}
        <div class="lg:col-span-5">
            <div class="bg-neem text-white rounded-2xl p-6 sm:p-8 lg:sticky lg:top-24" aria-live="polite">
                <p class="text-[#B8C3D6]">Monthly EMI</p>
                <p class="font-display text-5xl font-bold tabular mt-1" x-text="'₹' + inr(emi())"></p>
                <p class="mt-1 text-sm text-[#B8C3D6]">for a loan of <span class="text-white font-semibold tabular" x-text="short(loan())"></span> over <span x-text="years"></span> years</p>

                <div class="mt-8 flex items-center gap-6">
                    <div class="w-28 h-28 rounded-full shrink-0" :style="`background: conic-gradient(#F2A900 0 ${interestPct()}%, #ffffff ${interestPct()}% 100%)`" role="img" :aria-label="'Interest is ' + interestPct() + ' percent of total payments'">
                        <div class="w-full h-full rounded-full scale-[0.62] bg-neem flex items-center justify-center">
                            <span class="font-display font-bold tabular" x-text="interestPct() + '%'"></span>
                        </div>
                    </div>
                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="flex items-center gap-2 text-[#B8C3D6]"><span class="w-3 h-3 rounded-sm bg-white"></span>Principal</dt>
                            <dd class="font-semibold text-base tabular" x-text="'₹' + inr(loan())"></dd>
                        </div>
                        <div>
                            <dt class="flex items-center gap-2 text-[#B8C3D6]"><span class="w-3 h-3 rounded-sm bg-amber-500"></span>Total interest</dt>
                            <dd class="font-semibold text-base tabular" x-text="'₹' + inr(totalInterest())"></dd>
                        </div>
                        <div>
                            <dt class="text-[#B8C3D6]">Total you pay the bank</dt>
                            <dd class="font-semibold text-base tabular" x-text="'₹' + inr(totalPayment())"></dd>
                        </div>
                    </dl>
                </div>

                <a :href="'{{ route('properties.index') }}?price_max=' + price" class="mt-8 btn-accent w-full">See properties up to <span x-text="short(price)"></span></a>
            </div>
        </div>
    </div>

    {{-- Year-by-year schedule --}}
    <section class="mt-14">
        <h2 class="font-display text-2xl sm:text-3xl font-bold text-neem mb-5">Year-by-year repayment</h2>
        <div class="bg-white border border-mist rounded-[14px] overflow-x-auto">
            <table class="w-full text-sm min-w-[560px]">
                <thead class="bg-paper text-[#667189]">
                    <tr>
                        <th scope="col" class="text-left font-semibold px-5 py-3">Year</th>
                        <th scope="col" class="text-right font-semibold px-5 py-3">Principal paid</th>
                        <th scope="col" class="text-right font-semibold px-5 py-3">Interest paid</th>
                        <th scope="col" class="text-right font-semibold px-5 py-3">Loan left</th>
                        <th scope="col" class="text-left font-semibold px-5 py-3 w-1/4"><span class="sr-only">Progress</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-mist">
                    <template x-for="row in schedule()" :key="row.year">
                        <tr>
                            <td class="px-5 py-3 font-semibold text-neem tabular" x-text="row.year"></td>
                            <td class="px-5 py-3 text-right tabular" x-text="'₹' + inr(row.principal)"></td>
                            <td class="px-5 py-3 text-right tabular" x-text="'₹' + inr(row.interest)"></td>
                            <td class="px-5 py-3 text-right tabular font-semibold text-neem" x-text="'₹' + inr(row.balance)"></td>
                            <td class="px-5 py-3"><div class="h-2 rounded-full bg-mist overflow-hidden"><div class="h-full bg-primary-600" :style="`width: ${row.paidPct}%`"></div></div></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>

    <section class="mt-14 grid lg:grid-cols-2 gap-10 max-w-6xl">
        <div>
            <h2 class="font-display text-2xl font-bold text-neem mb-3">How EMI is calculated</h2>
            <p class="text-[#3A4459] leading-relaxed">EMI = P × r × (1 + r)<sup>n</sup> ÷ ((1 + r)<sup>n</sup> − 1), where P is the loan amount, r is the monthly interest rate (annual rate ÷ 12 ÷ 100) and n is the number of monthly instalments. Early EMIs are mostly interest; the principal share grows every year.</p>
        </div>
        <div>
            <h2 class="font-display text-2xl font-bold text-neem mb-3">Ways to pay less interest</h2>
            <ul class="list-disc pl-5 space-y-1.5 text-[#3A4459] leading-relaxed">
                <li>Make a larger down payment to borrow less.</li>
                <li>Choose a shorter tenure if the EMI fits your budget.</li>
                <li>Prepay part of the loan when you can; most floating-rate home loans have no prepayment charge.</li>
                <li>Compare offers from several banks and housing finance companies before you sign.</li>
            </ul>
            <p class="mt-4 text-sm text-[#667189]">Figures are estimates. Your bank's final rate, fees and EMI may differ.</p>
        </div>
    </section>
</div>
@endsection

@push('head')
<script>
    function emiCalc(initialPrice) {
        const price = Math.max(500000, initialPrice || 5000000);
        return {
            price: price,
            down: Math.round(price * 0.2),
            rate: 8.5,
            years: 20,
            loan() { return Math.max(0, (this.price || 0) - (this.down || 0)); },
            emi() {
                const P = this.loan(), n = Math.max(1, Math.round(this.years || 1) * 12), r = (this.rate || 0) / 1200;
                if (P <= 0) return 0;
                if (r === 0) return Math.round(P / n);
                const f = Math.pow(1 + r, n);
                return Math.round(P * r * f / (f - 1));
            },
            totalPayment() { return this.emi() * Math.max(1, Math.round(this.years || 1)) * 12; },
            totalInterest() { return Math.max(0, this.totalPayment() - this.loan()); },
            interestPct() { const t = this.totalPayment(); return t ? Math.round(this.totalInterest() / t * 100) : 0; },
            downPct() { return this.price ? Math.round((this.down || 0) / this.price * 100) : 0; },
            schedule() {
                const rows = []; let bal = this.loan(); const r = (this.rate || 0) / 1200, emi = this.emi(), loan = this.loan();
                for (let y = 1; y <= Math.round(this.years || 1) && bal > 0; y++) {
                    let pp = 0, ip = 0;
                    for (let m = 0; m < 12 && bal > 0; m++) {
                        const i = bal * r; const p = Math.min(bal, emi - i);
                        ip += i; pp += p; bal -= p;
                    }
                    rows.push({ year: y, principal: Math.round(pp), interest: Math.round(ip), balance: Math.max(0, Math.round(bal)), paidPct: loan ? Math.round((loan - Math.max(0, bal)) / loan * 100) : 100 });
                }
                return rows;
            },
            inr(n) { return Math.round(n || 0).toLocaleString('en-IN'); },
            short(n) {
                n = n || 0;
                if (n >= 1e7) return '₹' + (n / 1e7).toFixed(2).replace(/\.?0+$/, '') + ' Cr';
                if (n >= 1e5) return '₹' + (n / 1e5).toFixed(2).replace(/\.?0+$/, '') + ' L';
                return '₹' + this.inr(n);
            },
        };
    }
</script>
@endpush
