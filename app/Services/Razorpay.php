<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * Razorpay over its REST API (https://razorpay.com/docs/api/). Keys come from Site Settings.
 * Test keys start with rzp_test_, live keys with rzp_live_.
 */
class Razorpay
{
    public const API = 'https://api.razorpay.com/v1/';

    public function __construct(private ?string $keyId = null, private ?string $keySecret = null, private ?string $webhookSecret = null)
    {
        if ($keyId === null) {
            $s = Setting::current();
            $this->keyId = trim((string) $s?->razorpay_key_id);
            $this->keySecret = trim((string) $s?->razorpay_key_secret);
            $this->webhookSecret = trim((string) $s?->razorpay_webhook_secret);
        }
    }

    /** Switched on in Site Settings and both keys entered. */
    public static function enabled(): bool
    {
        $s = Setting::current();
        return (bool) $s?->razorpay_enabled && filled($s?->razorpay_key_id) && filled($s?->razorpay_key_secret);
    }

    public function keyId(): string
    {
        return (string) $this->keyId;
    }

    public function isTestMode(): bool
    {
        return str_starts_with((string) $this->keyId, 'rzp_test_');
    }

    /** Create an order. Amount in paise. */
    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        return $this->request('post', 'orders', [
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => substr($receipt, 0, 40),
            'payment_capture' => 1,
            'notes' => (object) array_map(fn ($v) => substr((string) $v, 0, 250), array_slice($notes, 0, 15, true)),
        ]);
    }

    public function fetchPayment(string $paymentId): array
    {
        return $this->request('get', 'payments/' . rawurlencode($paymentId));
    }

    /** All payment attempts for an order. */
    public function orderPayments(string $orderId): array
    {
        return $this->request('get', 'orders/' . rawurlencode($orderId) . '/payments')['items'] ?? [];
    }

    /** Capture an authorized payment (only needed when auto-capture is off in the Razorpay dashboard). */
    public function capture(string $paymentId, int $amountPaise): array
    {
        return $this->request('post', 'payments/' . rawurlencode($paymentId) . '/capture', ['amount' => $amountPaise, 'currency' => 'INR']);
    }

    /** Signature Checkout returns after a successful payment. */
    public function validPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        if (!$this->keySecret || $orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }
        return hash_equals(hash_hmac('sha256', $orderId . '|' . $paymentId, $this->keySecret), $signature);
    }

    /** X-Razorpay-Signature header of a webhook, checked against the raw request body. */
    public function validWebhookSignature(string $rawBody, string $signature): bool
    {
        if (!$this->webhookSecret || $signature === '') {
            return false;
        }
        return hash_equals(hash_hmac('sha256', $rawBody, $this->webhookSecret), $signature);
    }

    /** For the "Test connection" button: true, or the error message from Razorpay. */
    public function testConnection(): true|string
    {
        try {
            $this->request('get', 'orders', ['count' => 1]);
            return true;
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }

    private function request(string $method, string $path, array $data = []): array
    {
        if (!$this->keyId || !$this->keySecret) {
            throw new \RuntimeException('Razorpay keys are not set in Site Settings.');
        }
        $http = Http::withBasicAuth($this->keyId, $this->keySecret)->acceptJson()->timeout(20)->retry(2, 300, throw: false);
        $res = $method === 'get' ? $http->get(self::API . $path, $data) : $http->asJson()->post(self::API . $path, $data);

        if (!$res->successful()) {
            $msg = $res->json('error.description') ?: ('HTTP ' . $res->status());
            throw new \RuntimeException('Razorpay: ' . $msg);
        }
        return $res->json() ?? [];
    }
}
