<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * One-time passwords for mobile numbers. A verified number is remembered in the
 * visitor's session for 30 minutes, which the forms check on submit.
 */
class PhoneOtp
{
    public const CODE_TTL_MIN = 10;
    public const RESEND_AFTER_SEC = 30;
    public const MAX_PER_PHONE_HOUR = 3;
    public const MAX_PER_IP_HOUR = 10;
    public const MAX_ATTEMPTS = 5;
    public const VERIFIED_FOR_MIN = 30;

    public static function enabled(): bool
    {
        $s = Setting::current();
        return (bool) ($s?->sms_enabled) && SmsGateway::configured($s);
    }

    /** Indian 10-digit mobile number, or null. Accepts +91, 91, 0 prefixes and spaces. */
    public static function normalize(?string $phone): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($d) === 12 && str_starts_with($d, '91')) {
            $d = substr($d, 2);
        } elseif (strlen($d) === 11 && str_starts_with($d, '0')) {
            $d = substr($d, 1);
        }
        return preg_match('/^[6-9]\d{9}$/', $d) ? $d : null;
    }

    /**
     * @return array{ok: bool, message: string, retry_after?: int}
     */
    public function send(string $rawPhone, ?string $ip): array
    {
        $phone = self::normalize($rawPhone);
        if (!$phone) {
            return ['ok' => false, 'message' => 'Enter a valid 10-digit Indian mobile number.'];
        }

        $last = DB::table('phone_otps')->where('phone', $phone)->latest('id')->first();
        $since = $last ? (int) floor(now()->diffInSeconds(\Illuminate\Support\Carbon::parse($last->created_at), true)) : null;
        if ($since !== null && $since < self::RESEND_AFTER_SEC) {
            $wait = self::RESEND_AFTER_SEC - $since;
            return ['ok' => false, 'message' => "Please wait {$wait} seconds before asking for a new code.", 'retry_after' => (int) $wait];
        }

        $hourAgo = now()->subHour();
        if (DB::table('phone_otps')->where('phone', $phone)->where('created_at', '>=', $hourAgo)->count() >= self::MAX_PER_PHONE_HOUR) {
            return ['ok' => false, 'message' => 'Too many codes sent to this number. Please try again in an hour.'];
        }
        if ($ip && DB::table('phone_otps')->where('ip', $ip)->where('created_at', '>=', $hourAgo)->count() >= self::MAX_PER_IP_HOUR) {
            return ['ok' => false, 'message' => 'Too many verification requests. Please try again later.'];
        }

        $code = (string) random_int(100000, 999999);
        $id = DB::table('phone_otps')->insertGetId([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_TTL_MIN),
            'ip' => $ip,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = app(SmsGateway::class)->send($phone, SmsGateway::otpMessage($code));
        DB::table('phone_otps')->where('id', $id)->update(['sent' => $result['ok'], 'gateway_response' => $result['response']]);

        if (!$result['ok']) {
            Log::warning('OTP SMS not sent', ['phone' => substr($phone, 0, 2) . '******' . substr($phone, -2), 'response' => $result['response']]);
            return ['ok' => false, 'message' => "We couldn't send the code right now. Please try again in a minute."];
        }

        return ['ok' => true, 'message' => 'Code sent to +91 ' . substr($phone, 0, 5) . ' ' . substr($phone, 5) . '.', 'retry_after' => self::RESEND_AFTER_SEC];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function verify(string $rawPhone, string $code): array
    {
        $phone = self::normalize($rawPhone);
        $code = preg_replace('/\D+/', '', $code);
        if (!$phone || strlen($code) !== 6) {
            return ['ok' => false, 'message' => 'Enter the 6-digit code from the SMS.'];
        }

        $otp = DB::table('phone_otps')->where('phone', $phone)->where('sent', true)->whereNull('verified_at')->latest('id')->first();
        if (!$otp || now()->greaterThan($otp->expires_at)) {
            return ['ok' => false, 'message' => 'This code has expired. Ask for a new one.'];
        }
        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            return ['ok' => false, 'message' => 'Too many wrong attempts. Ask for a new code.'];
        }
        if (!Hash::check($code, $otp->code_hash)) {
            DB::table('phone_otps')->where('id', $otp->id)->increment('attempts');
            $left = self::MAX_ATTEMPTS - $otp->attempts - 1;
            return ['ok' => false, 'message' => $left > 0 ? "That code is wrong. {$left} " . ($left === 1 ? 'try' : 'tries') . ' left.' : 'Too many wrong attempts. Ask for a new code.'];
        }

        DB::table('phone_otps')->where('id', $otp->id)->update(['verified_at' => now(), 'updated_at' => now()]);
        $verified = session('otp_verified', []);
        $verified[$phone] = now()->timestamp;
        session(['otp_verified' => $verified]);

        return ['ok' => true, 'message' => 'Mobile number verified.'];
    }

    /** Was this number verified in this session within the last 30 minutes? */
    public static function isVerified(?string $rawPhone): bool
    {
        $phone = self::normalize($rawPhone);
        $at = $phone ? (session('otp_verified', [])[$phone] ?? null) : null;
        return $at && (now()->timestamp - $at) <= self::VERIFIED_FOR_MIN * 60;
    }

    public static function forget(?string $rawPhone): void
    {
        $phone = self::normalize($rawPhone);
        $verified = session('otp_verified', []);
        unset($verified[$phone]);
        session(['otp_verified' => $verified]);
    }
}
