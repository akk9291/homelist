<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\Razorpay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RazorpayController extends Controller
{
    public function __construct(private PaymentService $payments)
    {
    }

    /** Razorpay Checkout posts here after a successful payment. */
    public function verify(Request $request)
    {
        $data = $request->validate([
            'razorpay_order_id' => 'required|string|max:64',
            'razorpay_payment_id' => 'required|string|max:64',
            'razorpay_signature' => 'required|string|max:128',
        ]);

        $payment = Payment::where('gateway_order_id', $data['razorpay_order_id'])->where('user_id', $request->user()->id)->first();
        if (!$payment) {
            return redirect()->route('subscription.checkout')->with('error', 'We could not find this payment. If money was deducted, contact us with your payment ID ' . $data['razorpay_payment_id'] . '.');
        }

        try {
            $payment = $this->payments->confirmRazorpay($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature']);
        } catch (\Throwable $e) {
            Log::warning("Razorpay verify failed for payment {$payment->id}: " . $e->getMessage());
            return redirect()->route('subscription.checkout')->with('error', $e->getMessage() . ' If money was deducted, it will be confirmed automatically within a few minutes, or refunded by Razorpay. Payment ID: ' . $data['razorpay_payment_id']);
        }

        return redirect()->route('dashboard')->with('success', 'Payment received. Your ' . ($payment->subscriptionPlan?->name ?? '') . ' plan is active. Invoice ' . $payment->invoice_number . '.');
    }

    /** Checkout reports a failed attempt (the visitor can still retry with another method). */
    public function failed(Request $request)
    {
        $data = $request->validate(['order_id' => 'required|string|max:64', 'reason' => 'nullable|string|max:500']);
        $payment = Payment::where('gateway_order_id', $data['order_id'])->where('user_id', $request->user()->id)->first();
        if ($payment) {
            $this->payments->log($payment, 'razorpay', 'checkout.failed', $data);
        }
        return response()->json(['ok' => true]);
    }

    /** Razorpay webhook: payment.captured, order.paid and payment.failed. */
    public function webhook(Request $request)
    {
        $raw = $request->getContent();
        if (!(new Razorpay())->validWebhookSignature($raw, (string) $request->header('X-Razorpay-Signature'))) {
            Log::warning('Razorpay webhook with a bad signature from ' . $request->ip());
            return response()->json(['error' => 'invalid signature'], 400);
        }

        $event = (string) $request->input('event');
        $entity = $request->input('payload.payment.entity', []);
        $orderId = $entity['order_id'] ?? $request->input('payload.order.entity.id');
        $payment = $orderId ? Payment::where('gateway_order_id', $orderId)->first() : null;
        $this->payments->log($payment, 'razorpay', 'webhook.' . $event, $request->input('payload', []));

        if (!$payment) {
            return response()->json(['status' => 'ignored']);
        }

        try {
            if (in_array($event, ['payment.captured', 'order.paid', 'payment.authorized'], true) && !empty($entity['id'])) {
                $this->payments->confirmRazorpay($orderId, $entity['id']);
            } elseif ($event === 'payment.failed') {
                $this->payments->markFailed($payment, $entity['error_description'] ?? 'Payment failed');
            }
        } catch (\Throwable $e) {
            // Answer 200 so Razorpay doesn't retry forever; the log has the reason
            Log::warning("Razorpay webhook {$event} for payment {$payment->id}: " . $e->getMessage());
        }

        return response()->json(['status' => 'ok']);
    }
}
