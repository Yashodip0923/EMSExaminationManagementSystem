<?php

namespace App\Services;

use App\Models\User;
use App\Models\OneTimePassword;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    /**
     * Generate and send OTP to user.
     */
    public function sendOtp(User $user, string $action = 'secure_access')
    {
        // Cancel existing OTPs for this action
        OneTimePassword::where('user_id', $user->id)
            ->where('action_name', $action)
            ->whereNull('verified_at')
            ->delete();

        $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = OneTimePassword::create([
            'user_id' => $user->id,
            'code' => $code,
            'action_name' => $action,
            'expires_at' => now()->addMinutes(10),
        ]);

        // Send the verification code via email
        try {
            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\OtpMail($code));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to send OTP email to {$user->email}: " . $e->getMessage());
        }

        return $otp;
    }

    /**
     * Verify the provided OTP.
     */
    public function verifyOtp(User $user, string $code, string $action = 'secure_access'): bool
    {
        $otp = OneTimePassword::where('user_id', $user->id)
            ->where('code', $code)
            ->where('action_name', $action)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->first();

        if ($otp) {
            $otp->update(['verified_at' => now()]);
            return true;
        }

        return false;
    }
}
