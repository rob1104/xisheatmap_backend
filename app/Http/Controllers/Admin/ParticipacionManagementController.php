<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Ciudadano;
use App\Models\Jornada;
use App\Models\SeccionElectoral;
use App\Models\TipoApoyo;
use App\Models\User;
use App\Services\QrSignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ParticipacionManagementController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'ciudadanos_buscar' => ['nullable', 'string', 'max:80'],
        ]);

        $roleNames = array_values(array_filter(
            UserRole::values(),
            static fn (string $role): bool => $role !== UserRole::ADMINISTRADOR->value
        ));

        $usuarios = User::query()
            ->with(['roles', 'seccionesElectorales:id,seccion,municipio'])
            ->whereHas('roles', fn ($query) => $query
                ->where('guard_name', 'web')
                ->whereIn('name', $roleNames))
            ->orderBy('name')
            ->paginate(20, ['*'], 'usuarios_page')
            ->withQueryString();

        $usuarios->through(static fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->roles->pluck('name')->implode(', '),
            'secciones_ids' => $user->seccionesElectorales->pluck('id')->map(fn ($id) => (int) $id)->values(),
            'secciones' => $user->seccionesElectorales->map(static fn (SeccionElectoral $section): array => [
                'id' => $section->id,
                'seccion' => $section->seccion,
            ])->values(),
        ]);

        $ciudadanosQuery = Ciudadano::query()
            ->with('seccionElectoral:id,seccion,municipio')
            ->where('activo', true);

        if (! empty($filters['ciudadanos_buscar'])) {
            $term = trim($filters['ciudadanos_buscar']);
            $ciudadanosQuery->where(fn ($query) => $query
                ->where('nombre', 'like', "%{$term}%")
                ->orWhere('apellido_paterno', 'like', "%{$term}%")
                ->orWhere('apellido_materno', 'like', "%{$term}%")
                ->orWhere('clave_unica', 'like', "%{$term}%"));
        }

        $ciudadanos = $ciudadanosQuery
            ->orderBy('apellido_paterno')
            ->orderBy('nombre')
            ->paginate(20, ['*'], 'ciudadanos_page')
            ->withQueryString();

        $ciudadanos->through(static fn (Ciudadano $citizen): array => [
            'id' => $citizen->id,
            'nombre' => trim(implode(' ', array_filter([
                $citizen->nombre,
                $citizen->apellido_paterno,
                $citizen->apellido_materno,
            ]))),
            'clave_unica' => $citizen->clave_unica,
            'seccion' => $citizen->seccionElectoral?->seccion,
            'municipio' => $citizen->seccionElectoral?->municipio,
            'qr_version' => $citizen->qr_version,
        ]);

        return Inertia::render('Admin/Participacion/Gestion', [
            'jornadas' => Jornada::query()->orderByDesc('fecha_inicio')->paginate(10, ['*'], 'jornadas_page')->withQueryString(),
            'tipos_apoyo' => TipoApoyo::query()->orderBy('nombre')->paginate(10, ['*'], 'tipos_page')->withQueryString(),
            'usuarios' => $usuarios,
            'ciudadanos' => $ciudadanos,
            'secciones' => SeccionElectoral::query()->orderBy('seccion')->get(['id', 'seccion', 'municipio']),
            'filtros' => $filters,
        ]);
    }

    public function storeJornada(Request $request)
    {
        $data = $request->validate($this->jornadaRules());

        DB::transaction(function () use ($data): void {
            if ($data['activo']) {
                Jornada::query()->update(['activo' => false]);
            }
            Jornada::create($data);
        });

        return back()->with('success', 'Jornada creada correctamente.');
    }

    public function updateJornada(Request $request, Jornada $jornada)
    {
        $data = $request->validate($this->jornadaRules());

        DB::transaction(function () use ($data, $jornada): void {
            if ($data['activo']) {
                Jornada::query()->where('id', '<>', $jornada->id)->update(['activo' => false]);
            }
            $jornada->update($data);
        });

        return back()->with('success', 'Jornada actualizada correctamente.');
    }

    public function destroyJornada(Jornada $jornada)
    {
        if ($jornada->interacciones()->exists()) {
            $jornada->update(['activo' => false]);
            return back()->with('success', 'La jornada tiene historial y se desactivó para conservarlo.');
            throw ValidationException::withMessages([
                'jornada' => 'La jornada ya tiene interacciones; desactívala para conservar el historial.',
            ]);
        }

        $jornada->delete();

        return back()->with('success', 'Jornada eliminada.');
    }

    public function storeTipoApoyo(Request $request)
    {
        TipoApoyo::create($request->validate($this->tipoApoyoRules()));

        return back()->with('success', 'Tipo de apoyo creado correctamente.');
    }

    public function updateTipoApoyo(Request $request, TipoApoyo $tipoApoyo)
    {
        $tipoApoyo->update($request->validate($this->tipoApoyoRules($tipoApoyo)));

        return back()->with('success', 'Tipo de apoyo actualizado correctamente.');
    }

    public function destroyTipoApoyo(TipoApoyo $tipoApoyo)
    {
        if ($tipoApoyo->solicitudesLogisticas()->exists()) {
            $tipoApoyo->update(['activo' => false]);
            return back()->with('success', 'El tipo tiene solicitudes y se desactivó para conservarlas.');
            throw ValidationException::withMessages([
                'tipo_apoyo' => 'El tipo ya está vinculado a solicitudes; desactívalo para conservar el historial.',
            ]);
        }

        $tipoApoyo->delete();

        return back()->with('success', 'Tipo de apoyo eliminado.');
    }

    public function updateSecciones(Request $request, User $user)
    {
        $fieldRoles = array_values(array_filter(
            UserRole::values(),
            static fn (string $role): bool => $role !== UserRole::ADMINISTRADOR->value
        ));

        abort_unless($user->roles()->whereIn('name', $fieldRoles)->exists(), 404);

        $data = $request->validate([
            'secciones_ids' => ['present', 'array'],
            'secciones_ids.*' => ['integer', 'distinct', 'exists:secciones_electorales,id'],
        ]);

        $user->seccionesElectorales()->sync($data['secciones_ids']);

        return back()->with('success', 'Asignación territorial actualizada.');
    }

    public function qr(Ciudadano $ciudadano, QrSignatureService $qrSignatureService)
    {
        abort_unless($ciudadano->activo, 404);

        try {
            $payload = $qrSignatureService->buildPayload($ciudadano);
            $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $svg = (string) QrCode::format('svg')->size(360)->margin(2)->generate($json);
        } catch (RuntimeException $exception) {
            report($exception);
            throw ValidationException::withMessages([
                'qr' => 'No se pudo generar el QR. Verifica que la llave privada de participación esté configurada en el servidor.',
            ]);
        }

        $ciudadano->loadMissing('seccionElectoral:id,seccion,municipio');

        return Inertia::render('Admin/Participacion/Qr', [
            'ciudadano' => [
                'nombre' => trim(implode(' ', array_filter([
                    $ciudadano->nombre,
                    $ciudadano->apellido_paterno,
                    $ciudadano->apellido_materno,
                ]))),
                'seccion' => $ciudadano->seccionElectoral?->seccion,
                'municipio' => $ciudadano->seccionElectoral?->municipio,
                'qr_version' => $ciudadano->qr_version,
            ],
            'qr_svg_base64' => base64_encode($svg),
            'filename' => 'participacion-qr-' . Str::slug($ciudadano->clave_unica) . '.svg',
        ]);
    }

    /** @return array<string, mixed> */
    private function jornadaRules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'tipo_jornada' => ['required', 'string', 'max:50'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
            'aviso_privacidad_version' => ['required', 'string', 'max:20'],
            'activo' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    private function tipoApoyoRules(?TipoApoyo $tipoApoyo = null): array
    {
        return [
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tipos_apoyo', 'nombre')->ignore($tipoApoyo?->id),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activo' => ['required', 'boolean'],
        ];
    }
}
