<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends SMS through the webtextsolution SMS panel HTTP API (DLT template route).
 * All credentials come from Site Settings > SMS / OTP.
 */
class SmsGateway
{
    public const DEFAULT_URL = 'https://sms.webtextsolution.com/sms-panel/api/http/index.php';

    public static function configured(?Setting $s = null): bool
    {
        $s ??= Setting::current();
        return (bool) ($s && $s->sms_username && $s->sms_api_key && $s->sms_sender_id && $s->sms_route && $s->sms_template_id && $s->sms_otp_template);
    }

    /**
     * @return array{ok: bool, response: string}
     */
    public function send(string $mobile, string $message, ?Setting $s = null): array
    {
        $s ??= Setting::current();

        try {
            $res = Http::asForm()->timeout(20)->connectTimeout(10)->post($s->sms_api_url ?: self::DEFAULT_URL, [
                'username' => $s->sms_username,
                'apikey' => $s->sms_api_key,
                'apirequest' => 'Text',
                'sender' => $s->sms_sender_id,
                'route' => $s->sms_route,
                'format' => 'JSON',
                'message' => $message,
                'mobile' => $mobile,
                'TemplateID' => $s->sms_template_id,
            ]);
        } catch (\Throwable $e) {
            Log::warning('SMS gateway request failed: ' . $e->getMessage());
            return ['ok' => false, 'response' => 'Request failed: ' . $e->getMessage()];
        }

        $body = trim($res->body());

        return ['ok' => $res->successful() && self::looksSuccessful($body), 'response' => mb_substr($body, 0, 1000)];
    }

    /**
     * The panel answers HTTP 200 for most errors too, so read the JSON body.
     * Accepts the common success shapes; anything with an error word is a failure.
     */
    public static function looksSuccessful(string $body): bool
    {
        if ($body === '') {
            return false;
        }
        $json = json_decode($body, true);
        if (is_array($json)) {
            $status = strtolower((string) ($json['status'] ?? $json['Status'] ?? $json['type'] ?? $json['result'] ?? ''));
            if ($status !== '') {
                return in_array($status, ['success', 'ok', 'true', '1', 'sent', 'submitted', 'accepted'], true);
            }
            if (isset($json['error']) || isset($json['errors']) || isset($json['Error'])) {
                return false;
            }
        }
        return !preg_match('/\b(error|invalid|fail(ed|ure)?|insufficient|denied|blocked|not\s+allowed|wrong)\b/i', $body);
    }

    public static function otpMessage(string $code, ?Setting $s = null): string
    {
        $s ??= Setting::current();
        // DLT templates mark the variable as {#var#}; the text must match the approved template exactly.
        return preg_replace('/\{#var#\}/i', $code, (string) $s->sms_otp_template, 1);
    }
}
