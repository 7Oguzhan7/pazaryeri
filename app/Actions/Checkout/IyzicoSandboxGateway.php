<?php

namespace App\Actions\Checkout;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class IyzicoSandboxGateway
{
    /**
     * Official iyzico sandbox test card prefixes/numbers that trigger bank rejection.
     *
     * @var list<string>
     */
    public const DECLINED_CARD_NUMBERS = [
        '5526080000000004',
        '4543600000000005',
        '4000000000000002',
    ];

    public const DEFAULT_SMS_CODE = '284562';

    /**
     * Initiates a 3D Secure payment session via iyzico Sandbox API (when credentials are configured)
     * or via the built-in iyzico Sandbox 3D Secure Simulator for offline/demo environments.
     *
     * @param  array<string, mixed>  $intent
     * @param  array{card_holder_name: string, card_number: string, expire_month: string, expire_year: string, cvc: string}  $card
     * @return array{mode: string, token: string, redirectUrl?: string, htmlContent?: string}
     */
    public function initializeThreeDS(array $intent, array $card, string $callbackUrl): array
    {
        $normalizedCard = preg_replace('/\D+/', '', $card['card_number']) ?? '';
        $token = Str::random(48);

        $isDeclinedCard = in_array($normalizedCard, self::DECLINED_CARD_NUMBERS, true)
            || str_ends_with($normalizedCard, '0000');

        $mode = (string) config('services.iyzico.mode', 'sandbox_simulator');
        $apiKey = (string) config('services.iyzico.api_key', '');
        $secretKey = (string) config('services.iyzico.secret_key', '');

        if ($mode === 'sandbox_api' && $apiKey !== '' && $secretKey !== '') {
            return $this->initializeRemoteIyzicoThreeDS($token, $intent, $card, $normalizedCard, $callbackUrl, $apiKey, $secretKey);
        }

        $sessionPayload = [
            ...$intent,
            'token' => $token,
            'provider' => 'iyzico_sandbox',
            'masked_card' => substr($normalizedCard, 0, 4).' **** **** '.substr($normalizedCard, -4),
            'card_holder' => $card['card_holder_name'],
            'force_decline' => $isDeclinedCard,
            'sms_code' => self::DEFAULT_SMS_CODE,
            'callback_url' => $callbackUrl,
            'created_at' => now()->toIso8601String(),
        ];

        Cache::put($this->cacheKey($token), $sessionPayload, now()->addMinutes(20));

        return [
            'mode' => 'simulator',
            'token' => $token,
            'redirectUrl' => route('checkout.threeds.show', ['token' => $token]),
        ];
    }

    /**
     * Verifies the 3D Secure callback response from iyzico Sandbox or Simulator.
     *
     * @param  array<string, mixed>  $callbackInput
     * @return array{
     *     approved: bool,
     *     transactionId: ?string,
     *     errorMessage: ?string,
     *     rawResponse: array<string, mixed>,
     *     intent: ?array<string, mixed>
     * }
     */
    public function verifyCallback(array $callbackInput): array
    {
        $token = (string) ($callbackInput['conversationId'] ?? $callbackInput['token'] ?? '');
        if ($token === '') {
            return [
                'approved' => false,
                'transactionId' => null,
                'errorMessage' => 'Geçersiz veya eksik 3D Secure doğrulama anahtarı.',
                'rawResponse' => $callbackInput,
                'intent' => null,
            ];
        }

        /** @var array<string, mixed>|null $intent */
        $intent = Cache::get($this->cacheKey($token));
        if (! is_array($intent)) {
            return [
                'approved' => false,
                'transactionId' => null,
                'errorMessage' => '3D Secure ödeme oturumunun süresi doldu veya zaten işlendi.',
                'rawResponse' => $callbackInput,
                'intent' => null,
            ];
        }

        if (($intent['provider'] ?? '') === 'iyzico_remote_api') {
            return $this->completeRemoteIyzicoThreeDS($token, $intent, $callbackInput);
        }

        $action = (string) ($callbackInput['action'] ?? 'approve');
        $smsCode = trim((string) ($callbackInput['sms_code'] ?? ''));

        if ($action === 'cancel') {
            Cache::forget($this->cacheKey($token));

            return [
                'approved' => false,
                'transactionId' => null,
                'errorMessage' => '3D Secure doğrulaması müşteri tarafından iptal edildi.',
                'rawResponse' => [
                    'status' => 'failure',
                    'mdStatus' => 0,
                    'errorCode' => 'USER_CANCELLED',
                    'errorMessage' => '3D Secure doğrulaması müşteri tarafından iptal edildi.',
                    'conversationId' => $token,
                ],
                'intent' => $intent,
            ];
        }

        if (! empty($intent['force_decline'])) {
            Cache::forget($this->cacheKey($token));

            return [
                'approved' => false,
                'transactionId' => null,
                'errorMessage' => 'Kart bakiyesi yetersiz veya işlem banka tarafından reddedildi (iyzico Hata Kodu: 10051).',
                'rawResponse' => [
                    'status' => 'failure',
                    'mdStatus' => 1,
                    'errorCode' => '10051',
                    'errorMessage' => 'Kart bakiyesi yetersiz',
                    'conversationId' => $token,
                    'maskedCard' => $intent['masked_card'] ?? null,
                ],
                'intent' => $intent,
            ];
        }

        if ($smsCode !== (string) ($intent['sms_code'] ?? self::DEFAULT_SMS_CODE)) {
            return [
                'approved' => false,
                'transactionId' => null,
                'errorMessage' => '3D Secure SMS doğrulama şifresi hatalı girildi.',
                'rawResponse' => [
                    'status' => 'failure',
                    'mdStatus' => 7,
                    'errorCode' => 'INVALID_3DS_OTP',
                    'errorMessage' => '3D Secure SMS doğrulama şifresi hatalı girildi.',
                    'conversationId' => $token,
                ],
                'intent' => $intent,
            ];
        }

        $transactionId = 'IYZ-SBX-'.strtoupper(Str::random(12));

        return [
            'approved' => true,
            'transactionId' => $transactionId,
            'errorMessage' => null,
            'rawResponse' => [
                'status' => 'success',
                'locale' => 'tr',
                'systemTime' => now()->getTimestampMs(),
                'conversationId' => $token,
                'paymentId' => $transactionId,
                'fraudStatus' => 1,
                'mdStatus' => 1,
                'paidPrice' => $intent['grand_total'] ?? '0.00',
                'currency' => 'TRY',
                'maskedCard' => $intent['masked_card'] ?? null,
            ],
            'intent' => $intent,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPendingIntent(string $token): ?array
    {
        $intent = Cache::get($this->cacheKey($token));

        return is_array($intent) ? $intent : null;
    }

    public function forgetIntent(string $token): void
    {
        Cache::forget($this->cacheKey($token));
    }

    public function cacheKey(string $token): string
    {
        return "checkout:iyzico_3ds:{$token}";
    }

    /**
     * Real iyzico Sandbox REST API v2 (`/payment/3dsecure/initialize`) using HMAC-SHA256 IYZWSv2 signature.
     *
     * @param  array<string, mixed>  $intent
     * @param  array<string, string>  $card
     * @return array{mode: string, token: string, htmlContent: string}
     */
    private function initializeRemoteIyzicoThreeDS(
        string $token,
        array $intent,
        array $card,
        string $normalizedCard,
        string $callbackUrl,
        string $apiKey,
        string $secretKey,
    ): array {
        $uriPath = '/payment/3dsecure/initialize';
        $baseUrl = rtrim((string) config('services.iyzico.base_url', 'https://sandbox-api.iyzipay.com'), '/');

        $payload = [
            'locale' => 'tr',
            'conversationId' => $token,
            'price' => $intent['grand_total'],
            'paidPrice' => $intent['grand_total'],
            'currency' => 'TRY',
            'installment' => 1,
            'basketId' => 'CART-'.$intent['cart_id'],
            'paymentChannel' => 'WEB',
            'paymentGroup' => 'PRODUCT',
            'callbackUrl' => $callbackUrl,
            'paymentCard' => [
                'cardHolderName' => $card['card_holder_name'],
                'cardNumber' => $normalizedCard,
                'expireMonth' => $card['expire_month'],
                'expireYear' => $card['expire_year'],
                'cvc' => $card['cvc'],
                'registerCard' => 0,
            ],
            'buyer' => [
                'id' => (string) $intent['user_id'],
                'name' => $intent['buyer_first_name'] ?? 'Müşteri',
                'surname' => $intent['buyer_last_name'] ?? 'TıklaAl',
                'gsmNumber' => $intent['buyer_phone'] ?? '+905550000000',
                'email' => $intent['buyer_email'],
                'identityNumber' => '11111111110',
                'registrationAddress' => $intent['address']['full_address'],
                'ip' => $intent['buyer_ip'] ?? '127.0.0.1',
                'city' => $intent['address']['city'],
                'country' => 'Turkey',
            ],
            'shippingAddress' => [
                'contactName' => $intent['buyer_name'],
                'city' => $intent['address']['city'],
                'country' => 'Turkey',
                'address' => $intent['address']['full_address'],
            ],
            'billingAddress' => [
                'contactName' => $intent['buyer_name'],
                'city' => $intent['address']['city'],
                'country' => 'Turkey',
                'address' => $intent['address']['full_address'],
            ],
            'basketItems' => [
                [
                    'id' => 'ORDER-TOTAL',
                    'name' => 'TıklaAl Pazaryeri Siparişi',
                    'category1' => 'Pazaryeri',
                    'itemType' => 'PHYSICAL',
                    'price' => $intent['grand_total'],
                ],
            ],
        ];

        $bodyJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $headers = $this->buildIyzicoHeaders($uriPath, $bodyJson, $apiKey, $secretKey);

        $response = Http::connectTimeout(5)
            ->timeout(12)
            ->withHeaders($headers)
            ->withBody($bodyJson, 'application/json')
            ->post($baseUrl.$uriPath);

        if (! $response->successful()) {
            throw new CheckoutException('iyzico ödeme servisine şu anda ulaşılamıyor.', 'gateway_unreachable');
        }

        /** @var array<string, mixed> $json */
        $json = $response->json() ?? [];

        if (($json['status'] ?? '') !== 'success' || empty($json['threeDSHtmlContent'])) {
            $msg = (string) ($json['errorMessage'] ?? 'Kart bilgileri iyzico tarafından doğrulanamadı.');
            throw new CheckoutException($msg, 'gateway_init_failed');
        }

        Cache::put($this->cacheKey($token), [
            ...$intent,
            'token' => $token,
            'provider' => 'iyzico_remote_api',
            'callback_url' => $callbackUrl,
        ], now()->addMinutes(20));

        return [
            'mode' => 'remote_html',
            'token' => $token,
            'htmlContent' => base64_decode((string) $json['threeDSHtmlContent']) ?: '',
        ];
    }

    /**
     * @param  array<string, mixed>  $intent
     * @param  array<string, mixed>  $callbackInput
     * @return array{approved: bool, transactionId: ?string, errorMessage: ?string, rawResponse: array<string, mixed>, intent: array<string, mixed>}
     */
    private function completeRemoteIyzicoThreeDS(string $token, array $intent, array $callbackInput): array
    {
        $mdStatus = (string) ($callbackInput['mdStatus'] ?? '');
        $paymentId = (string) ($callbackInput['paymentId'] ?? '');

        if (($callbackInput['status'] ?? '') !== 'success' || $mdStatus !== '1' || $paymentId === '') {
            Cache::forget($this->cacheKey($token));

            return [
                'approved' => false,
                'transactionId' => null,
                'errorMessage' => '3D Secure banka doğrulaması başarısız oldu (mdStatus: '.$mdStatus.').',
                'rawResponse' => $callbackInput,
                'intent' => $intent,
            ];
        }

        $uriPath = '/payment/3dsecure/auth';
        $baseUrl = rtrim((string) config('services.iyzico.base_url', 'https://sandbox-api.iyzipay.com'), '/');
        $apiKey = (string) config('services.iyzico.api_key', '');
        $secretKey = (string) config('services.iyzico.secret_key', '');

        $bodyJson = json_encode([
            'locale' => 'tr',
            'conversationId' => $token,
            'paymentId' => $paymentId,
            'conversationData' => (string) ($callbackInput['conversationData'] ?? ''),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $response = Http::connectTimeout(5)
            ->timeout(12)
            ->withHeaders($this->buildIyzicoHeaders($uriPath, $bodyJson, $apiKey, $secretKey))
            ->withBody($bodyJson, 'application/json')
            ->post($baseUrl.$uriPath);

        /** @var array<string, mixed> $json */
        $json = $response->json() ?? [];
        $approved = $response->successful() && ($json['status'] ?? '') === 'success';

        return [
            'approved' => $approved,
            'transactionId' => $approved ? (string) ($json['paymentId'] ?? $paymentId) : null,
            'errorMessage' => $approved ? null : (string) ($json['errorMessage'] ?? 'Ödeme tahsilatı tamamlanamadı.'),
            'rawResponse' => $json !== [] ? $json : $callbackInput,
            'intent' => $intent,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function buildIyzicoHeaders(string $uriPath, string $bodyJson, string $apiKey, string $secretKey): array
    {
        $randomKey = (string) now()->getTimestampMs().Str::random(8);
        $signature = hash_hmac('sha256', $randomKey.$uriPath.$bodyJson, $secretKey);
        $authString = base64_encode("apiKey:{$apiKey}&randomKey:{$randomKey}&signature:{$signature}");

        return [
            'Authorization' => 'IYZWSv2 '.$authString,
            'x-iyzi-rnd' => $randomKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }
}
