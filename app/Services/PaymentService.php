<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\TransactionLog;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Subscription payments: Razorpay and bank transfer. A plan is only activated after the money is confirmed. */
class PaymentService extends BaseService
{
    public const GST_RATE = 0.18;

    /** Price, GST and total for a plan, in rupees. */
    public static function totals(SubscriptionPlan $plan): array
    {
        $amount = round((float) $plan->price, 2);
        $gst = round($amount * self::GST_RATE, 2);
        return ['amount' => $amount, 'gst' => $gst, 'total' => round($amount + $gst, 2)];
    }

    public static function bankTransferEnabled(): bool
    {
        $s = Setting::current();
        return (bool) $s?->bank_transfer_enabled && filled($s?->bank_details);
    }

    /** Create a pending payment and its Razorpay order. Returns the options for Razorpay Checkout. */
    public function startRazorpay(User $user, SubscriptionPlan $plan): array
    {
        $rzp = new Razorpay();
        $t = self::totals($plan);

        $payment = Payment::create([
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'amount' => $t['amount'],
            'gst_amount' => $t['gst'],
            'total_amount' => $t['total'],
            'payment_gateway' => 'razorpay',
            'payment_status' => 'pending',
            'invoice_number' => $this->invoiceNumber(),
        ]);

        $order = $rzp->createOrder((int) round($t['total'] * 100), $payment->invoice_number, [
            'payment_id' => $payment->id,
            'user_id' => $user->id,
            'plan' => $plan->name,
        ]);
        $payment->update(['gateway_order_id' => $order['id']]);
        $this->log($payment, 'razorpay', 'order.created', $order);

        $settings = Setting::current();
        return [
            'key' => $rzp->keyId(),
            'amount' => $order['amount'],
            'currency' => 'INR',
            'order_id' => $order['id'],
            'name' => $settings?->site_name ?: 'Homelist',
            'description' => $plan->name . ' plan (' . $plan->billing_period . ')',
            'image' => asset('images/logo.png'),
            'prefill' => array_filter(['name' => $user->name, 'email' => $user->email, 'contact' => $user->phone]),
            'notes' => ['payment_id' => (string) $payment->id],
            'theme' => ['color' => '#13213C'],
        ];
    }

    /**
     * Confirm a Razorpay payment with Razorpay itself (signature, status, order and amount)
     * and activate the plan. Safe to call twice (browser return and webhook).
     */
    public function confirmRazorpay(string $orderId, string $paymentId, ?string $signature = null): Payment
    {
        $rzp = new Razorpay();
        $payment = Payment::where('gateway_order_id', $orderId)->where('payment_gateway', 'razorpay')->firstOrFail();

        if ($signature !== null && !$rzp->validPaymentSignature($orderId, $paymentId, $signature)) {
            $this->log($payment, 'razorpay', 'signature.invalid', compact('orderId', 'paymentId'));
            throw new \RuntimeException('The payment could not be verified.');
        }

        $remote = $rzp->fetchPayment($paymentId);
        $this->log($payment, 'razorpay', 'payment.fetched', $remote);
        $expected = (int) round((float) $payment->total_amount * 100);

        if (($remote['order_id'] ?? null) !== $orderId || (int) ($remote['amount'] ?? 0) !== $expected || ($remote['currency'] ?? '') !== 'INR') {
            throw new \RuntimeException('The payment does not match this order.');
        }
        if (($remote['status'] ?? '') === 'authorized') {
            $remote = $rzp->capture($paymentId, $expected);
            $this->log($payment, 'razorpay', 'payment.captured_by_site', $remote);
        }
        if (($remote['status'] ?? '') !== 'captured') {
            throw new \RuntimeException('The payment is not complete yet (status: ' . ($remote['status'] ?? 'unknown') . ').');
        }

        $this->markPaid($payment, $paymentId);
        return $payment->fresh();
    }

    /** Mark a pending payment failed (Razorpay told us). */
    public function markFailed(Payment $payment, ?string $reason): void
    {
        if ($payment->payment_status === 'pending') {
            $payment->update(['payment_status' => 'failed', 'failure_reason' => $reason ? substr($reason, 0, 500) : null]);
        }
    }

    /** Mark paid and activate the plan, once, even if two requests arrive together. */
    public function markPaid(Payment $payment, ?string $transactionId = null, ?int $approvedBy = null): bool
    {
        return DB::transaction(function () use ($payment, $transactionId, $approvedBy) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if (!$locked || $locked->payment_status === 'completed') {
                return false;
            }
            $update = ['payment_status' => 'completed', 'paid_at' => now(), 'failure_reason' => null];
            if ($transactionId) {
                $update['transaction_id'] = $transactionId;
            }
            if ($approvedBy) {
                $update['manual_approved_by'] = $approvedBy;
                $update['manual_approved_at'] = now();
            }
            $locked->update($update);

            $this->activateSubscription($locked);
            Log::info("Payment {$locked->id} completed; subscription activated.");
            DB::afterCommit(fn () => $this->notifyAdmin($locked->fresh(), 'Payment received'));
            return true;
        });
    }

    public function activateSubscription(Payment $payment): ?UserSubscription
    {
        $plan = $payment->subscriptionPlan;
        if (!$plan) {
            return null;
        }
        UserSubscription::where('user_id', $payment->user_id)->where('status', 'active')->update(['status' => 'expired']);

        return UserSubscription::create([
            'user_id' => $payment->user_id,
            'subscription_plan_id' => $plan->id,
            'starts_at' => now(),
            'ends_at' => match ($plan->billing_period) {
                'lifetime' => null,
                'yearly' => now()->addYear(),
                'quarterly' => now()->addMonths(3),
                default => now()->addMonth(),
            },
            'status' => 'active',
        ]);
    }

    /** Bank transfer: saved as pending until an admin checks the UTR and approves it. */
    public function processBankTransfer(int $userId, int $planId, string $utrNumber, ?string $notes): Payment
    {
        $plan = SubscriptionPlan::findOrFail($planId);
        $t = self::totals($plan);

        $payment = Payment::create([
            'user_id' => $userId,
            'subscription_plan_id' => $planId,
            'amount' => $t['amount'],
            'gst_amount' => $t['gst'],
            'total_amount' => $t['total'],
            'payment_gateway' => 'bank_transfer',
            'payment_status' => 'pending',
            'utr_number' => $utrNumber,
            'invoice_number' => $this->invoiceNumber(),
            'notes' => $notes,
        ]);
        Log::info("Bank transfer submitted with UTR {$utrNumber} for payment {$payment->id}");
        $this->notifyAdmin($payment, 'Bank transfer to check');

        return $payment;
    }

    public function log(?Payment $payment, string $gateway, string $event, array $payload): void
    {
        try {
            TransactionLog::create(['payment_id' => $payment?->id, 'gateway' => $gateway, 'event' => $event, 'payload' => $payload]);
        } catch (\Throwable $e) {
            Log::warning('Transaction log failed: ' . $e->getMessage());
        }
    }

    private function notifyAdmin(Payment $payment, string $title): void
    {
        app(\App\Http\Controllers\LeadFormController::class)->notify($title . ': ₹' . number_format((float) $payment->total_amount, 2), [
            'Buyer' => ($payment->user?->name ?? '-') . ' (' . ($payment->user?->email ?? '-') . ')',
            'Plan' => $payment->subscriptionPlan?->name ?? '-',
            'Amount' => '₹' . number_format((float) $payment->total_amount, 2) . ' incl. GST',
            'Method' => $payment->payment_gateway === 'razorpay' ? 'Razorpay' : 'Bank transfer',
            'Reference' => $payment->transaction_id ?: ($payment->utr_number ?: '-'),
            'Invoice' => $payment->invoice_number,
        ], url('/admin/payments'));
    }

    private function invoiceNumber(): string
    {
        do {
            $n = 'HL-' . now()->format('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while (Payment::where('invoice_number', $n)->exists());
        return $n;
    }
}
