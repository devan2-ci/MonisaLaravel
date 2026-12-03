<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    /**
     * Ubah password saat login
     */
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'
            ],
        ], [
            'password.required' => 'New password is required',
            'password.min' => 'Password must be at least 8 characters',
            'password.confirmed' => 'Password confirmation does not match',
            'password.regex' => 'Password must contain letters and numbers',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();

        // Pastikan password baru berbeda
        if (Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'New password must be different from current password',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully',
        ], 200);
    }

    /**
     * Request otp lupa password
     */
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = $request->email;

        $user = User::where('email', $email)->first();

        // Jangan memberitahukan apakah email terdaftar atau tidak
        if (!$user) {
            return response()->json([
                'success' => true,
                'message' => 'If your email is registered, an OTP will be sent.',
            ], 200);
        }

        // Generate OTP 6 digit
        $otp = (string) random_int(100000, 999999);

        // Simpan OTP dalam bentuk hash
        PasswordResetOtp::updateOrCreate(
            ['email' => $email],
            [
                'otp_hash' => Hash::make($otp),
                'expires_at' => Carbon::now()->addMinutes(5),
                'attempts' => 0,
                'verified_at' => null,
                'reset_token_hash' => null,
                'reset_token_expires_at' => null,
                'used_at' => null,
            ]
        );

        // Kirim email (MAIL_MAILER=log akan mencatatnya ke laravel.log)
        Mail::raw(
            "Your password reset OTP is: {$otp}\n\n"
            . "This OTP expires in 5 minutes.\n"
            . "If you did not request a password reset, please ignore this email.",
            function ($message) use ($email) {
                $message
                    ->to($email)
                    ->subject('Monisa Password Reset OTP');
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'OTP has been sent to your email.',
        ], 200);
    }

    /**
     * Reset password setelah otp valid
     */
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required|string|digits:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        $otpData = PasswordResetOtp::where('email', $email)->first();

        if (!$otpData || $otpData->used_at) {
            return response()->json([
                'success' => false,
                'message' => 'OTP is invalid or expired',
            ], 422);
        }

        // Cek expired
        if ($otpData->expires_at->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'OTP has expired. Please request a new OTP.',
            ], 422);
        }

        // Maksimal percobaan
        if ($otpData->attempts >= 5) {
            return response()->json([
                'success' => false,
                'message' => 'Too many OTP attempts. Please request a new OTP.',
            ], 429);
        }

        // Tambahkan jumlah percobaan
        $otpData->increment('attempts');

        // Validasi OTP
        if (!Hash::check($request->otp, $otpData->otp_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect OTP',
            ], 422);
        }

        // Token sementara untuk reset password
        $resetToken = Str::random(64);

        $otpData->update([
            'verified_at' => now(),
            'reset_token_hash' => Hash::make($resetToken),
            'reset_token_expires_at' => now()->addMinutes(10),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'OTP verified successfully',
            'reset_token' => $resetToken,
        ], 200);
    }

    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'reset_token' => 'required|string',
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'
            ],
        ], [
            'password.min' => 'Password must be at least 8 characters',
            'password.confirmed' => 'Password confirmation does not match',
            'password.regex' => 'Password must contain letters and numbers',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        $otpData = PasswordResetOtp::where('email', $email)->first();

        if (
            !$otpData ||
            !$otpData->verified_at ||
            !$otpData->reset_token_hash ||
            $otpData->used_at ||
            !$otpData->reset_token_expires_at ||
            $otpData->reset_token_expires_at->isPast()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Reset session is invalid or expired. Please verify OTP again.',
            ], 422);
        }

        // Validasi reset token
        if (!Hash::check($request->reset_token, $otpData->reset_token_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid reset token',
            ], 422);
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        DB::transaction(function () use ($user, $otpData, $request) {
            $user->update([
                'password' => Hash::make($request->password),
            ]);

            $otpData->update([
                'used_at' => now(),
                'reset_token_hash' => null,
            ]);

            // Reset password: revoke seluruh token login lama
            $user->tokens()->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully. Please sign in again.',
        ], 200);
    }
}
