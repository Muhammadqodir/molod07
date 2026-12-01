<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class MaxAccountLinkController extends Controller
{
    public function link(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:200'],
        ]);

        $user = $request->user()->load(['youthProfile', 'partnersProfile', 'adminsProfile']);
        $profile = $user->getProfile();

        $body = json_encode([
            'token' => $validated['token'],
            'portal_user_id' => $user->id,
            'phone' => $profile?->phone,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $secret = (string) config('services.minmol.link_secret');
        $callbackUrl = (string) config('services.minmol.link_callback_url');
        if ($secret === '' || $callbackUrl === '') {
            return $this->result(false, 'Привязка временно недоступна: сервис не настроен.');
        }

        try {
            $response = Http::withBody($body, 'application/json')
                ->withHeaders([
                    'X-Portal-Link-Signature' => hash_hmac('sha256', $body, $secret),
                ])
                ->timeout(10)
                ->post($callbackUrl);
        } catch (Throwable $error) {
            report($error);
            return $this->result(false, 'Не удалось связаться с ботом. Попробуйте ещё раз позже.', true);
        }

        if ($response->successful()) {
            return $this->result(true, 'Аккаунт портала успешно привязан к боту.');
        }

        $error = $response->json('error');
        return match ($error) {
            'invalid_token', 'expired_token' => $this->result(
                false,
                'Ссылка устарела или уже использована. Получите новую ссылку в боте.',
                true
            ),
            'portal_user_already_linked' => $this->result(
                false,
                'Этот аккаунт портала уже привязан к другому аккаунту MAX.'
            ),
            default => $this->result(false, 'Не удалось привязать аккаунт. Попробуйте ещё раз позже.', true),
        };
    }

    private function result(bool $success, string $message, bool $retry = false)
    {
        $botUrl = (string) config('services.minmol.bot_url');
        if ($retry && $botUrl !== '') {
            $separator = str_contains($botUrl, '?') ? '&' : '?';
            $botUrl .= $separator.'start=portal_link';
        }

        return view('max.link-result', [
            'success' => $success,
            'message' => $message,
            'botUrl' => $botUrl,
            'retry' => $retry,
        ]);
    }
}
