<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyTurnstile
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('services.turnstile.enabled', false)) {
            return $next($request);
        }

        $token = $request->input('captcha_token')
            ?? $request->input('cf-turnstile-response')
            ?? $request->header('X-Captcha-Token');

        if (!is_string($token) || trim($token) === '') {
            return response()->json([
                'message' => 'Verifikasi CAPTCHA diperlukan.',
                'errors' => [
                    'captcha_token' => ['Silakan selesaikan verifikasi CAPTCHA terlebih dahulu.'],
                ],
            ], 422);
        }

        $secret = (string) config('services.turnstile.secret_key');
        if ($secret === '') {
            Log::error('Turnstile secret key is not configured.');

            return response()->json([
                'message' => 'Konfigurasi CAPTCHA belum lengkap.',
            ], 500);
        }

        try {
            $response = Http::asForm()
                ->timeout((int) config('services.turnstile.timeout', 10))
                ->post((string) config('services.turnstile.verify_url', 'https://challenges.cloudflare.com/turnstile/v0/siteverify'), [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

            $data = $response->json();
            $success = $response->successful()
                && is_array($data)
                && ($data['success'] ?? false) === true;

            if (!$success) {
                Log::warning('Turnstile verification failed', [
                    'ip' => $request->ip(),
                    'error_codes' => $data['error-codes'] ?? null,
                ]);

                return response()->json([
                    'message' => 'Verifikasi CAPTCHA gagal. Silakan coba lagi.',
                    'errors' => [
                        'captcha_token' => ['Verifikasi CAPTCHA gagal atau kedaluwarsa. Silakan coba lagi.'],
                    ],
                ], 422);
            }

            return $next($request);
        } catch (\Throwable $e) {
            Log::warning('Turnstile verification exception', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Tidak dapat memverifikasi CAPTCHA saat ini. Coba lagi.',
                'errors' => [
                    'captcha_token' => ['Tidak dapat memverifikasi CAPTCHA saat ini. Coba lagi.'],
                ],
            ], 422);
        }
    }
}
