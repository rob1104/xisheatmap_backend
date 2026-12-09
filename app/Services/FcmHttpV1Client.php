<?php

namespace App\Services;

use App\Exceptions\FcmHttpV1Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use JsonException;

class FcmHttpV1Client
{
    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const DEFAULT_TOKEN_URI = 'https://oauth2.googleapis.com/token';

    /**
     * Envía un mensaje FCM HTTP v1 a un token registrado.
     *
     * @param  array<string, scalar|null>  $data
     */
    public function sendToToken(string $token, string $title, string $body, array $data = []): string
    {
        $credentials = $this->readCredentials();
        $projectId = trim((string) (config('participacion.fcm_project_id') ?: $credentials['project_id']));

        if ($projectId === '') {
            throw new FcmHttpV1Exception(
                'No está configurado el project_id de Firebase.',
                null,
                'FCM_PROJECT_ID_MISSING',
            );
        }

        $messageData = [];
        foreach ($data as $key => $value) {
            if ($value !== null) {
                $messageData[(string) $key] = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
            }
        }

        try {
            $response = Http::withToken($this->accessToken($credentials))
                ->acceptJson()
                ->timeout($this->timeout())
                ->post(
                    'https://fcm.googleapis.com/v1/projects/' . rawurlencode($projectId) . '/messages:send',
                    [
                        'message' => [
                            'token' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => $messageData,
                            'android' => [
                                'priority' => 'HIGH',
                                'notification' => [
                                    'channel_id' => (string) config(
                                        'participacion.fcm_android_channel_id',
                                        'participacion-solicitudes',
                                    ),
                                ],
                            ],
                        ],
                    ],
                );
        } catch (ConnectionException $exception) {
            throw new FcmHttpV1Exception(
                'No se pudo conectar con FCM HTTP v1.',
                null,
                'NETWORK_ERROR',
                true,
                $exception,
            );
        }

        if (! $response->successful()) {
            $providerCode = $this->providerErrorCode($response->json('error.details', []))
                ?: $response->json('error.status');

            throw new FcmHttpV1Exception(
                sprintf('FCM HTTP v1 respondió HTTP %d%s.', $response->status(), $providerCode ? " ({$providerCode})" : ''),
                $response->status(),
                is_string($providerCode) ? $providerCode : null,
                $response->status() === 429 || $response->status() >= 500,
            );
        }

        $messageId = $response->json('name');
        if (! is_string($messageId) || $messageId === '') {
            throw new FcmHttpV1Exception(
                'FCM HTTP v1 no devolvió el identificador del mensaje.',
                $response->status(),
                'MESSAGE_ID_MISSING',
            );
        }

        return $messageId;
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string, token_uri: string, fingerprint: string}
     */
    private function readCredentials(): array
    {
        $path = trim((string) config('participacion.fcm_credentials', ''));

        if ($path === '') {
            throw new FcmHttpV1Exception(
                'Configura PARTICIPACION_FCM_CREDENTIALS con la ruta del JSON de cuenta de servicio de Firebase.',
                null,
                'FCM_CREDENTIALS_MISSING',
            );
        }

        if (! is_file($path) || ! is_readable($path)) {
            throw new FcmHttpV1Exception(
                'No se puede leer el JSON de cuenta de servicio configurado para Firebase.',
                null,
                'FCM_CREDENTIALS_UNREADABLE',
            );
        }

        $contents = file_get_contents($path);
        if (! is_string($contents)) {
            throw new FcmHttpV1Exception(
                'No se pudo leer el JSON de cuenta de servicio configurado para Firebase.',
                null,
                'FCM_CREDENTIALS_UNREADABLE',
            );
        }

        try {
            $credentials = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new FcmHttpV1Exception(
                'El JSON de cuenta de servicio de Firebase no es válido.',
                null,
                'FCM_CREDENTIALS_INVALID',
                false,
                $exception,
            );
        }

        if (
            ! is_array($credentials)
            || ($credentials['type'] ?? null) !== 'service_account'
            || ! is_string($credentials['project_id'] ?? null)
            || ! is_string($credentials['client_email'] ?? null)
            || ! is_string($credentials['private_key'] ?? null)
        ) {
            throw new FcmHttpV1Exception(
                'El archivo configurado no contiene una cuenta de servicio válida de Firebase.',
                null,
                'FCM_CREDENTIALS_INVALID',
            );
        }

        $tokenUri = $credentials['token_uri'] ?? self::DEFAULT_TOKEN_URI;
        if (! is_string($tokenUri) || parse_url($tokenUri, PHP_URL_SCHEME) !== 'https') {
            throw new FcmHttpV1Exception(
                'La URL OAuth de la cuenta de servicio de Firebase no es válida.',
                null,
                'FCM_TOKEN_URI_INVALID',
            );
        }

        return [
            'project_id' => $credentials['project_id'],
            'client_email' => $credentials['client_email'],
            'private_key' => $credentials['private_key'],
            'token_uri' => $tokenUri,
            'fingerprint' => hash('sha256', $path . '|' . (string) filemtime($path)),
        ];
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string, token_uri: string, fingerprint: string}  $credentials
     */
    private function accessToken(array $credentials): string
    {
        $cacheKey = 'participacion_fcm_access_token_' . hash(
            'sha256',
            $credentials['client_email'] . '|' . $credentials['fingerprint'],
        );

        $cachedToken = Cache::get($cacheKey);
        if (is_string($cachedToken) && $cachedToken !== '') {
            return $cachedToken;
        }

        $assertion = $this->createJwtAssertion($credentials);
        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout($this->timeout())
                ->post($credentials['token_uri'], [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $assertion,
                ]);
        } catch (ConnectionException $exception) {
            throw new FcmHttpV1Exception(
                'No se pudo conectar con el endpoint OAuth de Google.',
                null,
                'OAUTH_NETWORK_ERROR',
                true,
                $exception,
            );
        }

        if (! $response->successful()) {
            $providerCode = $response->json('error');

            throw new FcmHttpV1Exception(
                sprintf('Google OAuth respondió HTTP %d%s.', $response->status(), is_string($providerCode) ? " ({$providerCode})" : ''),
                $response->status(),
                is_string($providerCode) ? $providerCode : null,
                $response->status() === 429 || $response->status() >= 500,
            );
        }

        $token = $response->json('access_token');
        if (! is_string($token) || $token === '') {
            throw new FcmHttpV1Exception(
                'Google OAuth no devolvió un access token.',
                $response->status(),
                'ACCESS_TOKEN_MISSING',
            );
        }

        $expiresIn = max(1, (int) $response->json('expires_in', 3600) - 60);
        Cache::put($cacheKey, $token, now()->addSeconds($expiresIn));

        return $token;
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string, token_uri: string, fingerprint: string}  $credentials
     */
    private function createJwtAssertion(array $credentials): string
    {
        $issuedAt = time();

        try {
            $header = $this->base64UrlEncode(json_encode(
                ['alg' => 'RS256', 'typ' => 'JWT'],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
            ));
            $claims = $this->base64UrlEncode(json_encode(
                [
                    'iss' => $credentials['client_email'],
                    'scope' => self::FCM_SCOPE,
                    'aud' => $credentials['token_uri'],
                    'iat' => $issuedAt,
                    'exp' => $issuedAt + 3600,
                ],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
            ));
        } catch (JsonException $exception) {
            throw new FcmHttpV1Exception(
                'No se pudo crear la solicitud de autenticación para Firebase.',
                null,
                'JWT_ENCODING_FAILED',
                false,
                $exception,
            );
        }

        $unsignedJwt = $header . '.' . $claims;
        if (! function_exists('openssl_pkey_get_private') || ! function_exists('openssl_sign')) {
            throw new FcmHttpV1Exception(
                'La extensión OpenSSL de PHP es necesaria para autenticar con Firebase.',
                null,
                'FCM_OPENSSL_UNAVAILABLE',
            );
        }

        $privateKey = openssl_pkey_get_private($credentials['private_key']);

        if ($privateKey === false) {
            throw new FcmHttpV1Exception(
                'La llave privada de la cuenta de servicio de Firebase no es válida.',
                null,
                'FCM_PRIVATE_KEY_INVALID',
            );
        }

        $signature = '';
        if (! openssl_sign($unsignedJwt, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new FcmHttpV1Exception(
                'No se pudo firmar la solicitud OAuth de Firebase.',
                null,
                'JWT_SIGNING_FAILED',
            );
        }

        return $unsignedJwt . '.' . $this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /**
     * @param  mixed  $details
     */
    private function providerErrorCode(mixed $details): ?string
    {
        if (! is_array($details)) {
            return null;
        }

        foreach ($details as $detail) {
            if (is_array($detail) && is_string($detail['errorCode'] ?? null)) {
                return $detail['errorCode'];
            }
        }

        return null;
    }

    private function timeout(): int
    {
        return max(1, min(60, (int) config('participacion.fcm_timeout', 10)));
    }
}
