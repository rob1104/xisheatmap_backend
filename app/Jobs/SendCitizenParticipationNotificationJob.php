<?php

namespace App\Jobs;

use App\Exceptions\TwilioMessagingException;
use App\Models\InteraccionParticipacion;
use App\Models\NotificacionLog;
use App\Models\PlantillaMensaje;
use App\Services\TwilioMessagingClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendCitizenParticipationNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const SMS_TEMPLATE_CODE = 'PARTICIPACION_CONFIRMADA_SMS';

    public const WHATSAPP_TEMPLATE_CODE = 'PARTICIPACION_CONFIRMADA_WHATSAPP';

    public const EMAIL_TEMPLATE_CODE = 'PARTICIPACION_CONFIRMADA_EMAIL';

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [5, 15, 45, 120];

    public function __construct(
        public readonly int $interaccionId,
    ) {
        $this->onQueue((string) config('participacion.notifications_queue', 'notifications'));
    }

    public function handle(TwilioMessagingClient $twilio): void
    {
        $configuredChannels = array_values(array_unique(array_filter(array_map(
            static fn (mixed $channel): string => strtoupper(trim((string) $channel)),
            (array) config('participacion.citizen_notification_channels', []),
        ))));
        $channels = array_values(array_intersect($configuredChannels, ['SMS', 'WHATSAPP']));

        if ($channels === [] && ! in_array('EMAIL', $configuredChannels, true)) {
            return;
        }

        $interaccion = InteraccionParticipacion::query()
            ->with('ciudadano')
            ->find($this->interaccionId);

        if (! $interaccion || ! $interaccion->ciudadano) {
            return;
        }

        $ciudadano = $interaccion->ciudadano;
        $nombre = trim(implode(' ', array_filter([
            $ciudadano->nombre,
            $ciudadano->apellido_paterno,
            $ciudadano->apellido_materno,
        ], static fn ($value): bool => is_string($value) && trim($value) !== '')));
        $folio = (string) $interaccion->folio_interno;
        $variables = ['nombre' => $nombre, 'folio' => $folio];
        $retryableFailures = [];

        foreach ($channels as $channel) {
            $templateCode = $channel === 'SMS'
                ? self::SMS_TEMPLATE_CODE
                : self::WHATSAPP_TEMPLATE_CODE;
            $template = PlantillaMensaje::query()
                ->active()
                ->where('codigo', $templateCode)
                ->where('canal', $channel)
                ->first();

            if (! $template) {
                Log::warning('No existe plantilla activa para confirmar participación.', [
                    'canal' => $channel,
                    'codigo' => $templateCode,
                    'interaccion_id' => $interaccion->id,
                ]);

                continue;
            }

            $log = NotificacionLog::query()->firstOrNew([
                'referencia_type' => InteraccionParticipacion::class,
                'referencia_id' => $interaccion->id,
                'destinatario_user_id' => null,
                'tipo_destinatario' => 'CIUDADANO',
                'canal' => $channel,
                'mensaje_plantilla_id' => $template->id,
            ]);

            if ($log->exists && $log->estado_envio === 'ENVIADO') {
                continue;
            }

            $log->fill([
                'estado_envio' => 'PENDIENTE',
                'intentos' => min(255, max((int) $log->intentos, $this->attempts())),
                'error_detalle' => null,
                'fecha_envio' => null,
            ])->save();

            $to = $this->normalizePhone((string) $ciudadano->telefono);
            if ($to === null) {
                $log->update([
                    'estado_envio' => 'FALLIDO',
                    'error_detalle' => 'El ciudadano no tiene un teléfono válido en formato nacional de 10 dígitos o E.164.',
                ]);

                continue;
            }

            try {
                $providerMessageId = $twilio->send(
                    $channel,
                    $to,
                    $template->render($variables),
                    $channel === 'WHATSAPP'
                        ? ['1' => $nombre, '2' => $folio]
                        : [],
                );

                $log->update([
                    'estado_envio' => 'ENVIADO',
                    'provider_message_id' => $providerMessageId,
                    'error_detalle' => null,
                    'fecha_envio' => now(),
                ]);
            } catch (TwilioMessagingException $exception) {
                $log->update([
                    'estado_envio' => $exception->retryable ? 'PENDIENTE' : 'FALLIDO',
                    'error_detalle' => substr($exception->getMessage(), 0, 65535),
                    'fecha_envio' => null,
                ]);

                if ($exception->retryable) {
                    $retryableFailures[] = $exception;
                }
            }

            Log::info('Despacho de confirmación de participación procesado.', [
                'interaccion_id' => $interaccion->id,
                'canal' => $channel,
                'estado_envio' => $log->fresh()?->estado_envio,
            ]);
        }

        if (in_array('EMAIL', $configuredChannels, true)) {
            $this->sendEmailNotification($interaccion, $variables);
        }

        if ($retryableFailures !== []) {
            throw $retryableFailures[0];
        }
    }

    public function failed(Throwable $exception): void
    {
        NotificacionLog::query()
            ->where('referencia_type', InteraccionParticipacion::class)
            ->where('referencia_id', $this->interaccionId)
            ->whereIn('canal', ['SMS', 'WHATSAPP', 'EMAIL'])
            ->where('estado_envio', 'PENDIENTE')
            ->update([
                'estado_envio' => 'FALLIDO',
                'error_detalle' => substr(
                    'Se agotaron los reintentos de mensajería: ' . $exception->getMessage(),
                    0,
                    65535,
                ),
                'intentos' => min(255, $this->tries),
            ]);
    }

    private function normalizePhone(string $phone): ?string
    {
        $phone = trim($phone);
        $digits = preg_replace('/\D+/', '', $phone);

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        if (str_starts_with($phone, '+')) {
            return strlen($digits) >= 8 && strlen($digits) <= 15 ? '+' . $digits : null;
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '52')) {
            return '+' . $digits;
        }

        if (strlen($digits) !== 10) {
            return null;
        }

        $countryCode = trim((string) config('participacion.twilio.default_country_code', '+52'));
        if (! preg_match('/^\+\d{1,3}$/', $countryCode)) {
            return null;
        }

        return $countryCode . $digits;
    }

    /** @param array<string, scalar|null> $variables */
    private function sendEmailNotification(InteraccionParticipacion $interaccion, array $variables): void
    {
        $template = PlantillaMensaje::query()
            ->active()
            ->where('codigo', self::EMAIL_TEMPLATE_CODE)
            ->where('canal', 'EMAIL')
            ->first();

        if (! $template) {
            Log::warning('No existe plantilla activa para confirmar participaciÃ³n por correo.', [
                'interaccion_id' => $interaccion->id,
            ]);
            return;
        }

        $log = NotificacionLog::query()->firstOrNew([
            'referencia_type' => InteraccionParticipacion::class,
            'referencia_id' => $interaccion->id,
            'destinatario_user_id' => null,
            'tipo_destinatario' => 'CIUDADANO',
            'canal' => 'EMAIL',
            'mensaje_plantilla_id' => $template->id,
        ]);
        if ($log->exists && $log->estado_envio === 'ENVIADO') {
            return;
        }

        $log->fill([
            'estado_envio' => 'PENDIENTE',
            'intentos' => min(255, max((int) $log->intentos, $this->attempts())),
            'error_detalle' => null,
            'fecha_envio' => null,
        ])->save();

        $email = trim((string) $interaccion->ciudadano?->ineRecord()->value('correo'));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $log->update(['estado_envio' => 'FALLIDO', 'error_detalle' => 'No hay un correo vÃ¡lido en el registro asociado.']);
            return;
        }

        try {
            Mail::raw($template->render($variables), fn ($message) => $message
                ->to($email)
                ->subject('ActualizaciÃ³n de tu registro'));
            $log->update(['estado_envio' => 'ENVIADO', 'fecha_envio' => now(), 'error_detalle' => null]);
        } catch (Throwable $exception) {
            $log->update([
                'estado_envio' => 'PENDIENTE',
                'error_detalle' => substr($exception->getMessage(), 0, 65535),
                'fecha_envio' => null,
            ]);
            throw $exception;
        }
    }
}
