<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Cliente;
use App\Rules\CorreoConDominio;
use App\Rules\RutChileno;
use App\Services\ResumenInternoVentaPdf;
use App\Support\Rut;
use App\Support\TelefonoChileno;
use App\Support\TextoPersona;
use App\Support\ZonasAtencion;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $buscar = $request->string('buscar')->trim()->toString();
        $clientes = Cliente::query()
            ->when($buscar !== '', fn (Builder $query) => $this->filtrarClientes($query, $buscar))
            ->orderBy('nombre')
            ->paginate(20)
            ->withQueryString();

        return view('clientes.index', compact('clientes'));
    }

    public function store(Request $request)
    {
        $this->normalizarRutDeSolicitud($request);
        $request->merge([
            'tipo_cliente' => $request->input('tipo_cliente', 'Persona'),
            'nombre' => TextoPersona::normalizar($request->input('nombre')),
            'apellido' => TextoPersona::normalizar($request->input('apellido')),
            'contacto' => TextoPersona::normalizar($request->input('contacto')),
        ]);
        if (is_string($request->input('telefono'))) {
            $request->merge(['telefono' => TelefonoChileno::normalizar($request->input('telefono'))]);
        }

        $maximoNombre = $request->input('tipo_cliente') === 'Empresa' ? 50 : 25;
        $datos = $request->validate([
            'tipo_cliente' => ['required', 'in:Persona,Empresa'],
            'rut' => [
                Rule::requiredIf($request->input('tipo_cliente') === 'Empresa'),
                'nullable',
                'string',
                'max:20',
                new RutChileno,
                Rule::unique('clientes', 'rut'),
            ],
            'nombre' => ['required', ...TextoPersona::reglas($maximoNombre)],
            'apellido' => [Rule::requiredIf($request->input('tipo_cliente') === 'Persona'), 'nullable', ...TextoPersona::reglas(25)],
            'contacto' => [Rule::requiredIf($request->input('tipo_cliente') === 'Empresa'), 'nullable', ...TextoPersona::reglas(25)],
            'giro' => [Rule::requiredIf($request->input('tipo_cliente') === 'Empresa'), 'nullable', ...TextoPersona::reglas(100)],
            'cargo' => ['nullable', ...TextoPersona::reglas(25)],
            'correo' => ['required', 'email', new CorreoConDominio, 'max:255'],
            'telefono' => ['required', 'string', 'regex:/^\+56[2-9][0-9]{8}$/'],
            'direccion' => [Rule::requiredIf($request->input('tipo_cliente') === 'Empresa'), 'nullable', 'string', 'max:255'],
            'region' => ['required', 'string', 'max:100'],
            'comuna' => ['required', 'string', 'max:100'],
            'ciudad' => ['required', 'string', 'max:100'],
        ]);
        $datos['rut'] = $datos['tipo_cliente'] === 'Empresa' ? $datos['rut'] : null;
        $datos['apellido'] = $datos['tipo_cliente'] === 'Persona' ? $datos['apellido'] : null;
        $datos['contacto'] = $datos['tipo_cliente'] === 'Empresa' ? $datos['contacto'] : null;
        $datos['giro'] = $datos['tipo_cliente'] === 'Empresa' ? $datos['giro'] : null;
        ZonasAtencion::validar($datos, ['region', 'comuna', 'ciudad']);

        DB::transaction(fn (): Cliente => Cliente::create($datos));

        return redirect()
            ->route('clientes.index')
            ->with('success', 'Cliente creado con éxito.');
    }

    public function sugerencias(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'buscar' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        $clientes = $this->filtrarClientes(
            Cliente::query()->select('id_cliente', 'nombre', 'apellido', 'rut', 'correo'),
            trim($datos['buscar'])
        )
            ->orderBy('nombre')
            ->limit(8)
            ->get()
            ->map(fn (Cliente $cliente): array => [
                'id_cliente' => $cliente->id_cliente,
                'nombre' => $cliente->nombreCompleto(),
                'rut' => $cliente->rut_formateado,
                'correo' => $cliente->correo,
            ]);

        return response()->json($clientes);
    }

    public function buscarParaPos(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'buscar' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        $clientes = $this->filtrarClientes(
            Cliente::query()->select([
                'id_cliente',
                'rut',
                'nombre',
                'apellido',
                'contacto',
                'cargo',
                'razon_social',
                'giro',
                'correo',
                'telefono',
                'direccion',
                'region',
                'comuna',
                'ciudad',
            ]),
            trim($datos['buscar']),
        )
            ->orderBy('nombre')
            ->limit(8)
            ->get()
            ->map(fn (Cliente $cliente): array => [
                'id_cliente' => $cliente->id_cliente,
                'tipo_cliente' => filled($cliente->rut) ? 'Empresa' : 'Persona',
                'rut' => $cliente->rut_formateado,
                'nombre' => $cliente->nombre,
                'apellido' => $cliente->apellido,
                'nombre_completo' => $cliente->nombreCompleto(),
                'razon_social' => $cliente->razon_social,
                'contacto' => $cliente->contacto,
                'cargo' => $cliente->cargo,
                'giro' => $cliente->giro,
                'correo' => $cliente->correo,
                'telefono' => $cliente->telefono,
                'direccion' => $cliente->direccion,
                'region' => $cliente->region,
                'comuna' => $cliente->comuna,
                'ciudad' => $cliente->ciudad,
            ]);

        return response()->json($clientes);
    }

    private function filtrarClientes(Builder $query, string $buscar): Builder
    {
        $palabras = preg_split('/\s+/u', $buscar, -1, PREG_SPLIT_NO_EMPTY);

        foreach ($palabras as $palabra) {
            $rutNormalizado = strtoupper(
                preg_replace('/[^0-9kK]/', '', $palabra) ?? ''
            );
            $buscarRutNormalizado = preg_match('/[0-9]/', $palabra) === 1
                && $rutNormalizado !== '';

            $query->where(function (Builder $coincidencias) use ($palabra, $rutNormalizado, $buscarRutNormalizado): void {
                $coincidencias->where('nombre', 'like', '%'.$palabra.'%')
                    ->orWhere('apellido', 'like', '%'.$palabra.'%')
                    ->orWhere('correo', 'like', '%'.$palabra.'%')
                    ->orWhere('telefono', 'like', '%'.$palabra.'%')
                    ->orWhere('telefono_whatsapp', 'like', '%'.$palabra.'%')
                    ->orWhere('rut', 'like', '%'.$palabra.'%');

                if ($buscarRutNormalizado) {
                    $coincidencias->orWhereRaw(
                        "REPLACE(rut, '-', '') LIKE ?",
                        ['%'.$rutNormalizado.'%']
                    );
                }
            });
        }

        return $query;
    }

    public function buscarPorRut(Request $request): JsonResponse
    {
        $this->normalizarRutDeSolicitud($request);

        $datos = $request->validate([
            'rut' => [
                'required',
                'string',
                'max:20',
                new RutChileno,
            ],
        ]);

        $cliente = $this->buscarClientePorRut($datos['rut']);

        if (! $cliente) {
            return response()->json([
                'encontrado' => false,
            ]);
        }

        return response()->json([
            'encontrado' => true,
            'cliente' => [
                'nombre' => $cliente->nombre,
                'razon_social' => $cliente->razon_social,
                'contacto' => $cliente->contacto,
                'giro' => $cliente->giro,
                'correo' => $cliente->correo,
                'telefono' => $cliente->telefono,
                'direccion' => $cliente->direccion,
                'region' => $cliente->region,
                'comuna' => $cliente->comuna,
                'ciudad' => $cliente->ciudad,
            ],
        ]);
    }

    public function buscarParaCatalogo(Request $request): JsonResponse
    {
        $this->normalizarRutDeSolicitud($request);

        $datos = $request->validate([
            'rut' => [
                'required',
                'string',
                'max:20',
                new RutChileno,
            ],
        ]);

        $cliente = $this->buscarClientePorRut($datos['rut']);

        if (! $cliente) {
            return response()->json([
                'encontrado' => false,
            ]);
        }

        return response()->json([
            'encontrado' => true,
            'cliente' => [
                'nombre' => $cliente->nombre,
                'contacto' => $cliente->contacto,
                'correo' => $cliente->correo,
                'telefono' => $cliente->telefono,
                'direccion' => $cliente->direccion,
                'region' => $cliente->region,
                'comuna' => $cliente->comuna,
            ],
        ]);
    }

    private function normalizarRutDeSolicitud(Request $request): void
    {
        if ($request->has('rut')) {
            $request->merge(['rut' => Rut::normalizar((string) $request->input('rut'))]);
        }
    }

    private function buscarClientePorRut(string $rut): ?Cliente
    {
        return Cliente::query()
            ->where('rut', Rut::normalizar($rut))
            ->first();
    }

    public function historial(int $id)
    {
        $cliente = Cliente::findOrFail($id);

        $ventas = $cliente->ventas()
            ->with(['detalles.producto', 'user'])
            ->orderByDesc('fecha')
            ->orderByDesc('id_venta')
            ->paginate(10);

        $contactosAnteriores = DB::table('cliente_contactos_historial')
            ->where('id_cliente', $cliente->id_cliente)
            ->orderByDesc('id')
            ->get();
        $historialDatos = Auditoria::query()
            ->where('modelo', Cliente::class)
            ->where('modelo_id', $cliente->id_cliente)
            ->where('accion', 'editado')
            ->whereNotNull('datos_anteriores')
            ->orderByDesc('created_at')
            ->orderByDesc('id_auditoria')
            ->limit(100)
            ->get();

        return view(
            'clientes.historial',
            compact('cliente', 'ventas', 'contactosAnteriores', 'historialDatos')
        );
    }

    public function ventasPdf(int $id)
    {
        $cliente = Cliente::findOrFail($id);
        $ventas = $cliente->ventas()
            ->with('detalles.producto')
            ->orderByDesc('fecha')
            ->orderByDesc('id_venta')
            ->get();

        return Pdf::loadView('clientes.ventas-pdf', compact('cliente', 'ventas'))
            ->download('ventas-cliente-'.$cliente->id_cliente.'.pdf');
    }

    public function resumenVenta(int $id, int $ventaId, ResumenInternoVentaPdf $resumen)
    {
        $cliente = Cliente::findOrFail($id);

        return $resumen->descargar($cliente->ventas()->findOrFail($ventaId));
    }

    public function edit(int $id)
    {
        $cliente = Cliente::findOrFail($id);

        return view('clientes.edit', compact('cliente'));
    }

    public function update(Request $request, int $id)
    {
        $cliente = Cliente::findOrFail($id);
        $this->normalizarRutDeSolicitud($request);
        $request->merge([
            'nombre' => TextoPersona::normalizar($request->input('nombre')),
            'apellido' => TextoPersona::normalizar($request->input('apellido')),
            'contacto' => TextoPersona::normalizar($request->input('contacto')),
        ]);
        if (is_string($request->input('telefono'))) {
            $request->merge(['telefono' => TelefonoChileno::normalizar($request->input('telefono'))]);
        }

        $maximoNombre = filled($cliente->rut) ? 50 : 25;
        $datos = $request->validate([
            'rut' => [
                'nullable',
                'string',
                'max:20',
                new RutChileno,
                Rule::unique('clientes', 'rut')
                    ->ignore($cliente->id_cliente, 'id_cliente'),
            ],
            'nombre' => ['required', ...TextoPersona::reglas($maximoNombre)],
            'apellido' => ['nullable', ...TextoPersona::reglas(25)],
            'contacto' => ['nullable', ...TextoPersona::reglas(25)],
            'correo' => ['nullable', 'email', new CorreoConDominio, 'max:255'],
            'telefono' => ['nullable', 'string', 'regex:/^\+56[2-9][0-9]{8}$/'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($cliente, $datos): void {
            $cliente = Cliente::query()->whereKey($cliente->id_cliente)->lockForUpdate()->firstOrFail();
            $cliente->update($datos);
        });

        return redirect()
            ->route('clientes.index')
            ->with('success', 'Cliente actualizado con éxito.');
    }

    public function destroy(int $id)
    {
        $cliente = Cliente::findOrFail($id);
        $cliente->delete();

        return redirect()
            ->route('clientes.index')
            ->with('success', 'Cliente eliminado con éxito.');
    }
}
