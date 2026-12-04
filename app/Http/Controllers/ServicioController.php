<?php

namespace App\Http\Controllers;

use App\Models\SolicitudWeb;
use App\Models\User;
use App\Notifications\SolicitudWebRecibida;
use App\Rules\CorreoConDominio;
use App\Rules\RutChileno;
use App\Support\Rut;
use App\Support\TextoPersona;
use App\Support\ZonasAtencion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class ServicioController extends Controller
{
    public function store(Request $request)
    {
        $request->merge([
            'tipo_cliente' => $request->input('tipo_cliente', 'Persona'),
            'rut' => Rut::normalizar((string) $request->input('rut')),
            'nombre' => TextoPersona::normalizar($request->input('nombre')),
            'apellido' => TextoPersona::normalizar($request->input('apellido')),
            'contacto' => TextoPersona::normalizar($request->input('contacto')),
        ]);

        $maximoNombre = $request->input('tipo_cliente') === 'Empresa' ? 50 : 25;
        $data = $request->validate([
            'tipo_cliente' => ['required', 'in:Persona,Empresa'],
            'rut' => [
                Rule::requiredIf($request->input('tipo_cliente') === 'Empresa'),
                'nullable',
                'string',
                'max:20',
                new RutChileno,
            ],
            'nombre' => ['required', ...TextoPersona::reglas($maximoNombre)],
            'apellido' => [
                Rule::requiredIf($request->input('tipo_cliente') === 'Persona'),
                'nullable',
                ...TextoPersona::reglas(25),
            ],
            'giro' => [
                Rule::requiredIf($request->input('tipo_cliente') === 'Empresa'),
                'nullable',
                ...TextoPersona::reglas(100),
            ],
            'contacto' => [
                Rule::requiredIf($request->input('tipo_cliente') === 'Empresa'),
                'nullable',
                ...TextoPersona::reglas(25),
            ],
            'cargo' => ['nullable', ...TextoPersona::reglas(25)],
            'correo' => ['required', 'email', new CorreoConDominio, 'max:255'],
            'prefijo_telefono' => ['required', 'in:+56,+569'],
            'telefono' => ['required', 'regex:/^[0-9]{8,9}$/'],
            'direccion' => [
                Rule::requiredIf($request->input('tipo_cliente') === 'Empresa'),
                'nullable',
                'string',
                'max:255',
            ],
            'region' => ['required', 'string', 'max:100'],
            'comuna' => ['required', 'string', 'max:100'],
            'ciudad' => ['required', 'string', 'max:100'],
            'tipo_servicio' => ['required', 'in:Mantención,Reparación,Soldadura'],
            'descripcion_servicio' => ['required', 'string', 'min:10', 'max:3000'],
            'pagina_origen' => ['nullable', Rule::in(['home', 'catalogo'])],
        ], [
            'rut.required' => 'Escribe el RUT de la empresa.',
            'nombre.required' => 'Escribe el nombre o la razón social.',
            'apellido.required' => 'Escribe uno o más apellidos.',
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo electrónico válido.',
            'telefono.required' => 'Escribe tu teléfono chileno.',
            'telefono.regex' => 'El teléfono debe contener los dígitos nacionales.',
            'direccion.required' => 'Escribe la dirección de la empresa.',
            'region.required' => 'Selecciona una región de atención.',
            'comuna.required' => 'Selecciona una comuna de atención.',
            'ciudad.required' => 'Selecciona una ciudad de atención.',
            'tipo_servicio.required' => 'Selecciona el tipo de servicio.',
            'descripcion_servicio.required' => 'Describe el servicio que necesitas.',
            'descripcion_servicio.min' => 'Describe tu necesidad con al menos 10 caracteres.',
        ]);

        ZonasAtencion::validar($data, ['region', 'comuna', 'ciudad']);

        $telefono = $data['prefijo_telefono'].$data['telefono'];
        validator(['telefono' => $telefono], [
            'telefono' => ['regex:/^\+56[2-9][0-9]{8}$/'],
        ], ['telefono.regex' => 'Ingresa un teléfono chileno válido.'])->validate();

        $solicitud = DB::transaction(function () use ($data, $telefono): SolicitudWeb {
            $datosCliente = [
                'tipo_cliente' => $data['tipo_cliente'] ?? 'Persona',
                'rut' => $data['tipo_cliente'] === 'Empresa' ? $data['rut'] : null,
                'nombre' => $data['nombre'],
                'apellido' => $data['tipo_cliente'] === 'Persona' ? $data['apellido'] : null,
                'contacto' => $data['tipo_cliente'] === 'Empresa' ? $data['contacto'] : null,
                'giro' => $data['tipo_cliente'] === 'Empresa' ? ($data['giro'] ?? null) : null,
                'correo' => $data['correo'],
                'telefono' => $telefono,
                'direccion' => $data['tipo_cliente'] === 'Empresa' ? $data['direccion'] : null,
                'region' => $data['region'],
                'comuna' => $data['comuna'],
                'ciudad' => $data['ciudad'],
            ];

            return SolicitudWeb::create([
                'fecha' => now(),
                'estado' => 'Pendiente',
                'tipo_solicitud' => 'servicio',
                'tipo_servicio' => $data['tipo_servicio'],
                'descripcion_servicio' => $data['descripcion_servicio'],
                'id_cliente' => null,
                'datos_cliente' => $datosCliente,
                'contacto' => $datosCliente['contacto'],
                'cargo' => $data['tipo_cliente'] === 'Empresa' ? ($data['cargo'] ?? null) : null,
                'detalles_productos' => [],
            ]);
        });

        $destinatarios = User::whereIn('rol', ['Administrador', 'Vendedor'])->get()
            ->filter(fn (User $user): bool => $user->tienePermiso('cotizaciones.ver'));
        $fallosNotificacion = $destinatarios->isEmpty();
        if ($fallosNotificacion) {
            Log::warning('La solicitud de servicio quedó registrada sin destinatarios para el correo interno.', [
                'solicitud_id' => $solicitud->id_solicitud,
            ]);
        }
        $notificacion = new SolicitudWebRecibida($solicitud);
        foreach ($destinatarios as $user) {
            try {
                $user->notify($notificacion->afterCommit());
            } catch (\Throwable $exception) {
                $fallosNotificacion = true;
                Log::warning('No fue posible enviar el correo interno de la solicitud de servicio.', [
                    'solicitud_id' => $solicitud->id_solicitud,
                    'usuario_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $rutaOrigen = ($data['pagina_origen'] ?? 'home') === 'catalogo'
            ? 'catalogo.index'
            : 'home';

        if ($destinatarios->isEmpty()) {
            return redirect()->route($rutaOrigen)->with(
                'warning',
                'Tu solicitud quedó registrada, pero no hay destinatarios disponibles para avisar al equipo. Contacta a RESMAP.'
            );
        }

        return redirect()->route($rutaOrigen)->with(
            $fallosNotificacion ? 'warning' : 'success',
            $fallosNotificacion
                ? 'Tu solicitud quedó registrada, pero no se pudo enviar algún correo interno al equipo.'
                : 'Solicitud de servicio enviada. Te contactaremos pronto.'
        );
    }
}
