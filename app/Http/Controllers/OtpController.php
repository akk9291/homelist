<?php

namespace App\Http\Controllers;

use App\Services\PhoneOtp;
use Illuminate\Http\Request;

/** JSON endpoints behind the "Send OTP" / "Verify" buttons on the public forms. */
class OtpController extends Controller
{
    public function send(Request $request, PhoneOtp $otp)
    {
        if (!PhoneOtp::enabled()) {
            return response()->json(['ok' => true, 'disabled' => true, 'message' => 'Verification is not required.']);
        }
        $request->validate(['phone' => 'required|string|max:20']);
        $res = $otp->send($request->input('phone'), $request->ip());
        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function verify(Request $request, PhoneOtp $otp)
    {
        $request->validate(['phone' => 'required|string|max:20', 'code' => 'required|string|max:10']);
        $res = $otp->verify($request->input('phone'), $request->input('code'));
        return response()->json($res, $res['ok'] ? 200 : 422);
    }
}
