<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ParticipacionPermission;
use App\Enums\SolicitudEstatus;
use App\Enums\UserRole;
use App\Exceptions\ParticipacionAuthorizationException;
use App\Exceptions\ParticipacionValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateSolicitudEstatusRequest;
use App\Models\InteraccionParticipacion;
use App\Models\Jornada;
use App\Models\SeccionElectoral;
use App\Models\SolicitudLogistica;
use App\Models\TipoApoyo;
use App\Models\User;
use App\Services\SolicitudLogisticaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipacionController extends Controller
{
    public function __construct(private readonly SolicitudLogisticaService $solicitudService) {}

    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $user = $request->user();

        $solicitudes = $this->solicitudService
            ->paginateForUser($user, $filters, 20)
            ->withQueryString();

        $interacciones = $this->interactionQuery($user, $filters)
            ->with([
                'jornada:id,nombre',
                'operador:id,name,parent_id',
                'ciudadano:id,nombre,apellido_paterno,apellido_materno',
                'seccionFolio:id,seccion,municipio',
            ])
            ->withCount('solicitudesLogisticas')
            ->orderByDesc('fecha_servidor')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'interacciones_page')
            ->withQueryString();

        $solicitudes->through(function (SolicitudLogistica $solicitud): array {
            $estatus = $solicitud->estatus instanceof SolicitudEstatus
                ? $solicitud->estatus
                : SolicitudEstatus::from((string) $solicitud->estatus);

            $transiciones = array_values(array_map(
                static fn (SolicitudEstatus $destino): string => $destino->value,
                array_filter(
                    SolicitudEstatus::cases(),
                    static fn (SolicitudEstatus $destino): bool => $destino !== $estatus && $estatus->canTransitionTo($destino)
                )
            ));

            return [
                'id' => $solicitud->id,
                'folio' => $solicitud->interaccion?->folio_interno,
                'fecha_servidor' => $solicitud->interaccion?->fecha_servidor?->copy()->utc()->toIso8601String(),
                'jornada' => $solicitud->interaccion?->jornada?->nombre,
                'seccion' => $solicitud->seccionElectoral?->seccion,
                'municipio' => $solicitud->seccionElectoral?->municipio,
                'tipo_apoyo' => $solicitud->tipoApoyo?->nombre,
                'descripcion_operativa' => $solicitud->descripcion_operativa,
                'estatus' => $estatus->value,
                'transiciones' => $transiciones,
                'atendido_por' => $solicitud->atendidoPor?->name,
                'fecha_cierre' => $solicitud->fecha_cierre?->copy()->utc()->toIso8601String(),
            ];
        });

        $interacciones->through(static fn (InteraccionParticipacion $interaccion): array => [
            'id' => $interaccion->id,
            'folio' => $interaccion->folio_interno,
            'fecha_servidor' => $interaccion->fecha_servidor?->copy()->utc()->toIso8601String(),
            'jornada' => $interaccion->jornada?->nombre,
            'metodo_validacion' => $interaccion->metodo_validacion?->value ?? (string) $interaccion->metodo_validacion,
            'seccion' => $interaccion->seccionFolio?->seccion,
            'municipio' => $interaccion->seccionFolio?->municipio,
            'operador' => $interaccion->operador?->name,
            'ciudadano' => trim(implode(' ', array_filter([
                $interaccion->ciudadano?->nombre,
                $interaccion->ciudadano?->apellido_paterno,
                $interaccion->ciudadano?->apellido_materno,
            ]))),
            'solicitudes_count' => $interaccion->solicitudes_logisticas_count,
        ]);

        $reportFilters = $filters;
        unset($reportFilters['estatus']);
        $estadisticas = $this->summaryFor($user, $reportFilters);

        $seccionesQuery = SeccionElectoral::query()->orderBy('seccion');
        if (! $user->hasRole(UserRole::ADMINISTRADOR->value)) {
            $assignedIds = $user->assignedSeccionIds();
            $assignedIds === []
                ? $seccionesQuery->whereRaw('1 = 0')
                : $seccionesQuery->whereIn('id', $assignedIds);
        }

        return Inertia::render('Admin/Participacion/Index', [
            'solicitudes' => $solicitudes,
            'interacciones' => $interacciones,
            'estadisticas' => $estadisticas,
            'filtros' => $filters,
            'opciones' => [
                'estatus' => SolicitudEstatus::values(),
                'secciones' => $seccionesQuery->get(['id', 'seccion', 'municipio']),
                'tipos_apoyo' => TipoApoyo::query()->active()->orderBy('nombre')->get(['id', 'nombre']),
                'jornadas' => Jornada::query()->orderByDesc('fecha_inicio')->get(['id', 'nombre']),
            ],
            'puede_exportar' => $user->hasRole(UserRole::ADMINISTRADOR->value)
                || $user->hasPermissionTo(ParticipacionPermission::EXPORTAR->value, 'web'),
        ]);
    }

    public function updateEstatus(UpdateSolicitudEstatusRequest $request, SolicitudLogistica $solicitud)
    {
        $validated = $request->validated();

        try {
            $this->solicitudService->actualizarEstatus(
                user: $request->user(),
                solicitud: $solicitud,
                nuevoEstatus: SolicitudEstatus::from($validated['estatus']),
                descripcionOperativa: $validated['descripcion_operativa'] ?? null,
            );
        } catch (ParticipacionAuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ParticipacionValidationException $exception) {
            return back()->withErrors($exception->errors)->withInput();
        }

        return back()->with('success', 'El estatus de la solicitud se actualizó.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $user = $request->user();
        $query = $this->solicitudService->queryForUser($user, $filters);
        $filename = 'participacion-solicitudes-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Folio', 'Fecha servidor UTC', 'Jornada', 'Sección', 'Municipio',
                'Tipo de apoyo', 'Estatus', 'Descripción operativa', 'Atendido por', 'Fecha de cierre UTC',
            ]);

            $query->orderBy('id')->chunkById(500, function (Collection $solicitudes) use ($output): void {
                foreach ($solicitudes as $solicitud) {
                    $values = [
                        $solicitud->interaccion?->folio_interno,
                        $solicitud->interaccion?->fecha_servidor?->copy()->utc()->toIso8601String(),
                        $solicitud->interaccion?->jornada?->nombre,
                        $solicitud->seccionElectoral?->seccion,
                        $solicitud->seccionElectoral?->municipio,
                        $solicitud->tipoApoyo?->nombre,
                        $solicitud->estatus instanceof SolicitudEstatus ? $solicitud->estatus->value : $solicitud->estatus,
                        $solicitud->descripcion_operativa,
                        $solicitud->atendidoPor?->name,
                        $solicitud->fecha_cierre?->copy()->utc()->toIso8601String(),
                    ];

                    fputcsv($output, array_map($this->safeCsvCell(...), $values));
                }
            });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'estatus' => ['nullable', 'string', Rule::in(SolicitudEstatus::values())],
            'seccion_electoral_id' => ['nullable', 'integer', 'min:1'],
            'tipo_apoyo_id' => ['nullable', 'integer', 'min:1'],
            'jornada_id' => ['nullable', 'integer', 'min:1'],
            'buscar' => ['nullable', 'string', 'max:80'],
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date', 'after_or_equal:fecha_desde'],
        ]);
    }

    private function interactionQuery(User $user, array $filters, bool $includeStatus = true): Builder
    {
        $query = InteraccionParticipacion::query();

        if (! $user->hasRole(UserRole::ADMINISTRADOR->value)) {
            $assignedIds = $user->assignedSeccionIds();
            $assignedIds === []
                ? $query->whereRaw('1 = 0')
                : $query->whereIn('seccion_folio_id', $assignedIds);
        }

        if (! empty($filters['seccion_electoral_id'])) {
            $query->where('seccion_folio_id', (int) $filters['seccion_electoral_id']);
        }
        if (! empty($filters['jornada_id'])) {
            $query->where('jornada_id', (int) $filters['jornada_id']);
        }
        if (! empty($filters['buscar'])) {
            $query->where('folio_interno', 'like', '%' . trim($filters['buscar']) . '%');
        }
        if (! empty($filters['fecha_desde'])) {
            $query->whereDate('fecha_servidor', '>=', $filters['fecha_desde']);
        }
        if (! empty($filters['fecha_hasta'])) {
            $query->whereDate('fecha_servidor', '<=', $filters['fecha_hasta']);
        }
        if (! empty($filters['tipo_apoyo_id'])) {
            $query->whereHas('solicitudesLogisticas', fn (Builder $solicitudes) => $solicitudes
                ->where('tipo_apoyo_id', (int) $filters['tipo_apoyo_id']));
        }
        if ($includeStatus && ! empty($filters['estatus'])) {
            $query->whereHas('solicitudesLogisticas', fn (Builder $solicitudes) => $solicitudes
                ->where('estatus', $filters['estatus']));
        }

        return $query;
    }

    private function requestQuery(User $user, array $filters, bool $includeStatus = true): Builder
    {
        $query = SolicitudLogistica::query();

        if (! $user->hasRole(UserRole::ADMINISTRADOR->value)) {
            $assignedIds = $user->assignedSeccionIds();
            $assignedIds === []
                ? $query->whereRaw('1 = 0')
                : $query->whereIn('seccion_electoral_id', $assignedIds);
        }
        if (! empty($filters['seccion_electoral_id'])) {
            $query->where('seccion_electoral_id', (int) $filters['seccion_electoral_id']);
        }
        if (! empty($filters['tipo_apoyo_id'])) {
            $query->where('tipo_apoyo_id', (int) $filters['tipo_apoyo_id']);
        }
        if ($includeStatus && ! empty($filters['estatus'])) {
            $query->where('estatus', $filters['estatus']);
        }
        if (! empty($filters['jornada_id'])) {
            $query->whereHas('interaccion', fn (Builder $interacciones) => $interacciones
                ->where('jornada_id', (int) $filters['jornada_id']));
        }
        if (! empty($filters['buscar'])) {
            $query->whereHas('interaccion', fn (Builder $interacciones) => $interacciones
                ->where('folio_interno', 'like', '%' . trim($filters['buscar']) . '%'));
        }
        if (! empty($filters['fecha_desde'])) {
            $query->whereHas('interaccion', fn (Builder $interacciones) => $interacciones
                ->whereDate('fecha_servidor', '>=', $filters['fecha_desde']));
        }
        if (! empty($filters['fecha_hasta'])) {
            $query->whereHas('interaccion', fn (Builder $interacciones) => $interacciones
                ->whereDate('fecha_servidor', '<=', $filters['fecha_hasta']));
        }

        return $query;
    }

    /** @return array<string, mixed> */
    private function summaryFor(User $user, array $filters): array
    {
        $contactos = $this->interactionQuery($user, $filters, false)->count();
        $porEstatus = $this->requestQuery($user, $filters, false)
            ->selectRaw('estatus, COUNT(*) AS total')
            ->groupBy('estatus')
            ->pluck('total', 'estatus');

        $contactosPorSeccion = $this->interactionQuery($user, $filters, false)
            ->selectRaw('seccion_folio_id AS seccion_id, COUNT(*) AS total')
            ->groupBy('seccion_folio_id')
            ->pluck('total', 'seccion_id');

        $solicitudesPorSeccion = $this->requestQuery($user, $filters, false)
            ->selectRaw('seccion_electoral_id AS seccion_id, estatus, COUNT(*) AS total')
            ->groupBy('seccion_electoral_id', 'estatus')
            ->get();

        $idsSeccion = $contactosPorSeccion->keys()
            ->merge($solicitudesPorSeccion->pluck('seccion_id'))
            ->unique()
            ->values();
        $secciones = SeccionElectoral::query()
            ->whereIn('id', $idsSeccion)
            ->get(['id', 'seccion', 'municipio'])
            ->keyBy('id');

        $solicitudesIndexadas = $solicitudesPorSeccion->groupBy('seccion_id');
        $porSeccion = $idsSeccion->map(function ($id) use ($secciones, $contactosPorSeccion, $solicitudesIndexadas): array {
            $seccion = $secciones->get($id);
            $estatus = $solicitudesIndexadas->get($id, collect())->keyBy('estatus');

            return [
                'seccion_id' => (int) $id,
                'seccion' => $seccion?->seccion,
                'municipio' => $seccion?->municipio,
                'contactos' => (int) $contactosPorSeccion->get($id, 0),
                'solicitudes' => (int) $estatus->sum('total'),
                'pendientes' => (int) ($estatus->get(SolicitudEstatus::PENDIENTE->value)?->total ?? 0),
                'en_proceso' => (int) ($estatus->get(SolicitudEstatus::EN_PROCESO->value)?->total ?? 0),
                'atendidas' => (int) ($estatus->get(SolicitudEstatus::ATENDIDA->value)?->total ?? 0),
                'canceladas' => (int) ($estatus->get(SolicitudEstatus::CANCELADA->value)?->total ?? 0),
            ];
        })->sortBy('seccion')->values();

        $operadores = $this->interactionQuery($user, $filters, false)
            ->select('user_id')
            ->selectRaw('COUNT(*) AS contactos')
            ->groupBy('user_id')
            ->with([
                'operador.roles',
                'operador.parent.roles',
                'operador.parent.parent.roles',
                'operador.parent.parent.parent.roles',
                'operador.parent.parent.parent.parent.roles',
            ])
            ->get();

        $porCoordinador = [];
        foreach ($operadores as $fila) {
            $coordinador = $this->findCoordinator($fila->operador);
            $key = $coordinador?->id ?? 0;
            $porCoordinador[$key] ??= [
                'id' => $coordinador?->id,
                'coordinador' => $coordinador?->name ?? 'Sin coordinador asignado',
                'contactos' => 0,
            ];
            $porCoordinador[$key]['contactos'] += (int) $fila->contactos;
        }

        $porEstatusFinal = collect(SolicitudEstatus::values())
            ->mapWithKeys(fn (string $estatus): array => [$estatus => (int) $porEstatus->get($estatus, 0)]);

        return [
            'contactos' => $contactos,
            'solicitudes' => (int) $porEstatusFinal->sum(),
            'por_estatus' => $porEstatusFinal,
            'por_seccion' => $porSeccion,
            'por_coordinador' => collect($porCoordinador)->sortBy('coordinador')->values(),
        ];
    }

    private function findCoordinator(?User $operator): ?User
    {
        $current = $operator;
        for ($depth = 0; $current !== null && $depth < 8; $depth++) {
            if ($current->hasRole(UserRole::COORDINADOR_TERRITORIAL->value)) {
                return $current;
            }
            $current = $current->parent;
        }

        return null;
    }

    private function safeCsvCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');
        if (preg_match('/^[\x00-\x20]*[=+\-@]/u', $cell) === 1) {
            return "'" . $cell;
        }

        return $cell;
    }
}
