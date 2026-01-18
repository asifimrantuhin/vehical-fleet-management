<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public function sendResetLink(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email|exists:users,email',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user) {
                // Don't reveal if user exists for security
                return response()->json([
                    'success' => true,
                    'message' => 'If the email exists, a password reset link has been sent.',
                ]);
            }

            // Generate reset token
            $token = Str::random(64);
            
            // Store token in database (you'll need to create a password_resets table)
            // For now, we'll use a simple approach with cache
            cache()->put("password_reset_{$token}", $user->id, now()->addHours(1));

            // In production, send email with reset link
            // For now, we'll just log it
            $resetLink = url("/reset-password?token={$token}&email={$user->email}");
            
            Log::info('Password reset link generated', [
                'user_id' => $user->id,
                'email' => $user->email,
                'reset_link' => $resetLink,
            ]);

            // TODO: Send email with reset link
            // Mail::to($user->email)->send(new PasswordResetMail($resetLink));

            return response()->json([
                'success' => true,
                'message' => 'If the email exists, a password reset link has been sent.',
                // Remove this in production - only for development
                'reset_link' => config('app.debug') ? $resetLink : null,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error sending password reset link', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to send password reset link',
            ], 500);
        }
    }

    public function reset(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'token' => 'required',
                'email' => 'required|email|exists:users,email',
                'password' => 'required|string|min:8|confirmed',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid email address',
                ], 422);
            }

            // Verify token
            $cacheKey = "password_reset_{$request->token}";
            $userId = cache()->get($cacheKey);

            if (!$userId || $userId != $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired reset token',
                ], 422);
            }

            // Update password
            $user->update([
                'password' => Hash::make($request->password),
            ]);

            // Delete token
            cache()->forget($cacheKey);

            Log::info('Password reset successful', ['user_id' => $user->id]);

            return response()->json([
                'success' => true,
                'message' => 'Password has been reset successfully',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error resetting password', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to reset password',
            ], 500);
        }
    }
}

