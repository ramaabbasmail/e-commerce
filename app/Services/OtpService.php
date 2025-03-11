<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Mail;

class OtpService
{

    public function generateOtp($userId)
    {
        // $otp = rand(1000, 9999);
        $otp = 1111;
        OtpCode::where('user_id', $userId)->update(['is_used' => true]);
        OtpCode::create([
            'user_id' => $userId,
            'otp' => $otp,
            'is_used' => false,
            'expires_at' => now()->addHour(),
        ]);

        return $otp;
    }


    public function sendOtpEmail($user, $otp)
    {
        Mail::to($user->email)->send(new \App\Mail\OtpMail($otp, $user->name));
    }


    public function verifyOtp($userId, $otp)
    {

        $otpCode = OtpCode::where('user_id', $userId)
            ->where('otp', $otp)
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->first();

        if ($otpCode) {
            //  $otpCode->update(['is_used' => true]);
            return true;
        }

        return false;
    }
}