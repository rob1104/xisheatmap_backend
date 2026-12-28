<?php

namespace App\Services;

use App\Exceptions\TwilioMessagingException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use JsonException;

class TwilioMessagingClient
{
    /**
     * @param  array<string, string>  $contentVariables
     */
    public function send(
        string $channel,
        string $to,
        string $body,
        array $contentVariables = [],
        ?string $whatsappContentSid = null,
    ): string
    {
        $channel = strtoupper($channel);
        if (! in_array($channel, ['SMS', 'WHATSAPP'], true)) {
            throw new TwilioMessagingException('Canal de mensajería no soportado.', null, 'CHANNEL_UNSUPPORTED');
        }

        $accountSid = trim((string) config('participacion.twilio.account_sid', ''));
        $authToken = trim((string) config('participacion.twilio.auth_token', ''));
        $from = trim((string) config(
            $channel === 'SMS'
                ? 'participacion.twilio.sms_from'
                : 'participacion.twilio.whatsapp_from',
            '',
        ));

        if ($accountSid === '' || $authToken === '' || $from === '') {
            throw new TwilioMessagingException(
                "Falta configurar Twilio para el canal {$channel}.",
                null,
                'TWILIO_CONFIGURATION_MISSING',
            );
        }

        $payload = [
            'To' => $this->providerAddress($channel, $to),
            'From' => $this->providerAddress($channel, $from),
        ];

        if ($channel === 'WHATSAPP') {
            $contentSid = trim((string) ($whatsappContentSid
                ?? config('participacion.twilio.whatsapp_content_sid', '')));
            if ($contentSid === '') {
                throw new TwilioMessagingException(
                    'Configura una plantilla aprobada de WhatsApp en Twilio.',
                    null,
                    'TWILIO_WHATSAPP_TEMPLATE_MISSING',
                );
            }

            try {
                $payload['ContentSid'] = $contentSid;
                $payload['ContentVariables'] = json_encode(
                    $contentVariables,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                );
            } catch (JsonException $exception) {
                throw new TwilioMessagingException(
                    'No se pudieron preparar las variables de la plantilla de WhatsApp.',
                    null,
                    'TWILIO_CONTENT_VARIABLES_INVALID',
                    false,
                    $exception,
                );
            }
        } else {
            $payload['Body'] = $body;
        }

        $timeout = max(1, min(60, (int) config('participacion.twilio.timeout', 10)));

        try {
            $response = Http::asForm()
                ->withBasicAuth($accountSid, $authToken)
                ->acceptJson()
                ->timeout($timeout)
                ->post(
                    'https://api.twilio.com/2010-04-01/Accounts/'
                        . rawurlencode($accountSid)
                        . '/Messages.json',
                    $payload,
                );
        } catch (ConnectionException $exception) {
            throw new TwilioMessagingException(
                'No se pudo conectar con Twilio.',
                null,
                'TWILIO_NETWORK_ERROR',
                true,
                $exception,
            );
        }

        if (! $response->successful()) {
            $providerCode = $response->json('code');
            $providerCode = is_scalar($providerCode) ? (string) $providerCode : null;

            throw new TwilioMessagingException(
                sprintf(
                    'Twilio respondió HTTP %d%s.',
                    $response->status(),
                    $providerCode ? " (código {$providerCode})" : '',
                ),
                $response->status(),
                $providerCode,
                $response->status() === 429 || $response->status() >= 500,
            );
        }

        $messageSid = $response->json('sid');
        if (! is_string($messageSid) || $messageSid === '') {
            throw new TwilioMessagingException(
                'Twilio no devolvió el identificador del mensaje.',
                $response->status(),
                'TWILIO_MESSAGE_ID_MISSING',
            );
        }

        return $messageSid;
    }

    private function providerAddress(string $channel, string $address): string
    {
        $address = trim($address);

        if ($channel === 'WHATSAPP' && ! str_starts_with($address, 'whatsapp:')) {
            return 'whatsapp:' . $address;
        }

        return $address;
    }
}
