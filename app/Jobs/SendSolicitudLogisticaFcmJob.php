<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Exceptions\FcmHttpV1Exception;
use App\Models\NotificacionLog;
use App\Models\PlantillaMensaje;
use App\Models\SolicitudLogistica;
use App\Models\User;
use App\Services\FcmHttpV1Client;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Despacha alertas FCM de solicitudes logísticas en la cola dedicada notifications.
 * Mantiene una bitácora por destinatario y actualiza el mismo registro al reintentar.
 */
class SendSolicitudLogisticaFcmJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const PLANTILLA_CODIGO = 'SOLICITUD_LOGISTICA_NUEVA';

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [5, 15, 45, 120];

    public function __construct(
        public readonly int $solicitudLogisticaId
    ) {
        $this->onQueue((string) config('participacion.notifications_queue', 'notifications'));
    }

    public function handle(FcmHttpV1Client $fcm): void
    {
        $solicitud = SolicitudLogistica::with([
            'interaccion',
            'seccionElectoral',
            'tipoApoyo',
        ])->find($this->solicitudLogisticaId);

        if (! $solicitud) {
            return;
        }

        $plantilla = PlantillaMensaje::query()
            ->active()
            ->where('codigo', self::PLANTILLA_CODIGO)
            ->where('canal', 'FCM')
            ->first();

        if (! $plantilla) {
            Log::warning('No existe plantilla FCM activa para solicitudes logísticas.', [
                'codigo' => self::PLANTILLA_CODIGO,
                'solicitud_id' => $solicitud->id,
            ]);

            return;
        }

        $destinatarios = User::query()
            ->whereHas('seccionesElectorales', fn ($query) => $query
                ->where('secciones_electorales.id', $solicitud->seccion_electoral_id))
            ->whereHas('roles', fn ($query) => $query
                ->where('guard_name', 'web')
                ->whereIn('name', [
                    UserRole::GESTOR_SECCIONAL->value,
                    UserRole::COORDINADOR_TERRITORIAL->value,
                ]))
            ->with(['devices' => fn ($query) => $query->active()])
            ->get();

        $body = $plantilla->render([
            'folio' => $solicitud->interaccion?->folio_interno,
            'seccion' => $solicitud->seccionElectoral?->seccion,
            'tipo_apoyo' => $solicitud->tipoApoyo?->nombre,
        ]);

        foreach ($destinatarios as $destinatario) {
            $log = NotificacionLog::query()->firstOrNew([
                'referencia_type' => SolicitudLogistica::class,
                'referencia_id' => $solicitud->id,
                'destinatario_user_id' => $destinatario->id,
                'canal' => 'FCM',
                'mensaje_plantilla_id' => $plantilla->id,
            ]);

            if ($log->exists && $log->estado_envio === 'ENVIADO') {
                continue;
            }

            $log->fill([
                'tipo_destinatario' => 'OPERADOR',
                'estado_envio' => 'PENDIENTE',
                'intentos' => min(255, max((int) $log->intentos, $this->attempts())),
                'error_detalle' => null,
                'fecha_envio' => null,
            ]);
            $log->save();

            $devices = $destinatario->devices;
            if ($devices->isEmpty()) {
                $log->update([
                    'estado_envio' => 'FALLIDO',
                    'error_detalle' => 'El destinatario no cuenta con dispositivos FCM activos registrados.',
                ]);

                continue;
            }

            $providerMessageIds = [];
            $failures = [];
            $retryableFailures = [];

            foreach ($devices as $device) {
                $token = trim((string) $device->fcm_token);
                if ($token === '') {
                    continue;
                }

                try {
                    $providerMessageIds[] = $fcm->sendToToken(
                        $token,
                        'Nueva solicitud logística',
                        $body,
                        [
                            'tipo' => self::PLANTILLA_CODIGO,
                            'solicitud_id' => (string) $solicitud->id,
                        ],
                    );
                } catch (FcmHttpV1Exception $exception) {
                    if ($exception->providerCode === 'UNREGISTERED') {
                        $device->forceFill([
                            'activo' => false,
                            'revoked_at' => now(),
                        ])->save();
                    }

                    $failures[] = $exception->getMessage();
                    if ($exception->retryable) {
                        $retryableFailures[] = $exception;
                    }
                }
            }

            if ($providerMessageIds === [] && $failures === []) {
                $failures[] = 'El destinatario no cuenta con tokens FCM válidos en sus dispositivos activos.';
            }

            $log->update([
                'estado_envio' => count($providerMessageIds) > 0
                    ? 'ENVIADO'
                    : (count($retryableFailures) > 0 ? 'PENDIENTE' : 'FALLIDO'),
                // La tabla guarda un solo ID; se conserva el primer ID como referencia del proveedor.
                'provider_message_id' => $providerMessageIds[0] ?? null,
                'error_detalle' => $failures === []
                    ? null
                    : substr(implode(' | ', array_unique($failures)), 0, 65535),
                'fecha_envio' => count($providerMessageIds) > 0 ? now() : null,
            ]);

            if ($providerMessageIds === [] && $retryableFailures !== []) {
                throw $retryableFailures[0];
            }

            Log::info('Despacho FCM de solicitud logística procesado.', [
                'solicitud_id' => $solicitud->id,
                'destinatario_user_id' => $destinatario->id,
                'dispositivos_enviados' => count($providerMessageIds),
                'dispositivos_fallidos' => count($failures),
            ]);
        }
    }

    public function failed(Throwable $exception): void
    {
        $plantillaId = PlantillaMensaje::query()
            ->where('codigo', self::PLANTILLA_CODIGO)
            ->where('canal', 'FCM')
            ->value('id');

        if (! $plantillaId) {
            return;
        }

        NotificacionLog::query()
            ->where('referencia_type', SolicitudLogistica::class)
            ->where('referencia_id', $this->solicitudLogisticaId)
            ->where('mensaje_plantilla_id', $plantillaId)
            ->where('estado_envio', 'PENDIENTE')
            ->update([
                'estado_envio' => 'FALLIDO',
                'error_detalle' => substr(
                    'Se agotaron los reintentos de FCM: ' . $exception->getMessage(),
                    0,
                    65535,
                ),
                'intentos' => min(255, $this->tries),
            ]);
    }
}
