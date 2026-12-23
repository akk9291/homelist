<?php

namespace App\Livewire\Subscription;

use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Services\PaymentService;
use App\Services\Razorpay;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

/** Buy a subscription plan: Razorpay (cards, UPI, netbanking, wallets) or bank transfer checked by admin. */
class Checkout extends Component
{
    public $plans = [];
    public ?int $selectedPlanId = null;
    public string $gateway = 'razorpay'; // razorpay, bank_transfer
    public string $utrNumber = '';
    public string $notes = '';

    public function mount()
    {
        $this->plans = SubscriptionPlan::where('is_active', true)->where('price', '>', 0)->orderBy('price')->get();
        $this->selectedPlanId = $this->plans->first()?->id;
        $this->gateway = $this->gateways()[0] ?? 'razorpay';
    }

    /** Payment methods that are set up in Site Settings. */
    public function gateways(): array
    {
        return array_values(array_filter([
            Razorpay::enabled() ? 'razorpay' : null,
            PaymentService::bankTransferEnabled() ? 'bank_transfer' : null,
        ]));
    }

    public function processCheckout(PaymentService $payments)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Please log in to buy a plan.');
        }

        $plan = SubscriptionPlan::where('is_active', true)->find($this->selectedPlanId);
        if (!$plan || (float) $plan->price <= 0) {
            $this->addError('selectedPlanId', 'Choose a plan.');
            return;
        }
        if (!in_array($this->gateway, $this->gateways(), true)) {
            $this->addError('gateway', 'This payment method is not available right now.');
            return;
        }

        if ($this->gateway === 'bank_transfer') {
            $this->validate([
                'utrNumber' => ['required', 'string', 'min:6', 'max:40', 'regex:/^[A-Za-z0-9\-]+$/', 'unique:payments,utr_number'],
                'notes' => 'nullable|string|max:500',
            ], [
                'utrNumber.required' => 'Enter the UTR / transaction reference of your transfer.',
                'utrNumber.unique' => 'This UTR has already been submitted.',
                'utrNumber.regex' => 'Use only letters and numbers.',
            ]);

            $payments->processBankTransfer($user->id, $plan->id, strtoupper(trim($this->utrNumber)), $this->notes ?: null);
            session()->flash('success', 'Thanks! We\'ll check your transfer and activate your plan, usually within one working day.');
            return redirect()->route('dashboard');
        }

        try {
            $options = $payments->startRazorpay($user, $plan);
        } catch (\Throwable $e) {
            Log::error('Razorpay order failed: ' . $e->getMessage());
            $this->addError('gateway', 'Online payment is not available right now. Please try again in a few minutes.');
            return;
        }

        // The browser opens Razorpay Checkout with these options (see the view)
        $this->dispatch('razorpay-open', options: $options);
    }

    public function render()
    {
        $settings = Setting::current();
        return view('livewire.subscription.checkout', [
            'available' => $this->gateways(),
            'bankDetails' => PaymentService::bankTransferEnabled() ? $settings->bank_details : null,
            'testMode' => Razorpay::enabled() && (new Razorpay())->isTestMode(),
        ])->layout('layouts.app')->title('Choose a plan');
    }
}
