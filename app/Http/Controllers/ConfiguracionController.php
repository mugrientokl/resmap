<?php

namespace App\Http\Controllers;

use App\Support\ConfiguracionSistema;
use App\Support\ZonasAtencion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ConfiguracionController extends Controller
{
    public function actualizarEstilo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'estilo' => ['required', 'string', 'in:moderno,clasico'],
        ]);

        DB::table('configuraciones')->updateOrInsert(
            ['clave' => 'estilo_sistema'],
            ['valor' => $validated['estilo']],
        );

        return back()->with('success', 'El estilo visual del sistema fue actualizado.');
    }

    public function index(): View
    {
        $seccion = request('seccion', 'ajustes-visuales');
        if (! in_array($seccion, ['ajustes-visuales', 'notificaciones', 'zonas', 'precios'], true)) {
            $seccion = 'ajustes-visuales';
        }

        return view('configuracion.index', [
            'estiloActivo' => $this->estiloActivo(),
            'fondos' => $this->fondos(),
            'fondoActivo' => $this->fondoActivo(),
            'logos' => $this->logos(),
            'logoActivo' => $this->logoActivo(),
            'tamanoFuente' => $this->tamanoFuente(),
            'notificaciones' => $this->configuracionNotificaciones(),
            'zonas' => ZonasAtencion::disponibles(),
            'porcentajeGanancia' => ConfiguracionSistema::porcentajeGanancia(),
            'porcentajeIva' => ConfiguracionSistema::porcentajeIva(),
            'seccion' => $seccion,
        ]);
    }

    public function actualizarPrecios(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'porcentaje_ganancia' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'porcentaje_iva' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'porcentaje_ganancia.required' => 'Ingresa el porcentaje de ganancia.',
            'porcentaje_ganancia.max' => 'La ganancia no puede superar 999,99%.',
            'porcentaje_iva.required' => 'Ingresa el porcentaje de IVA.',
            'porcentaje_iva.max' => 'El IVA no puede superar 100%.',
        ]);

        $autorizacion = $request->session()->pull('configuracion_precios_autorizada');
        $ganancia = number_format((float) $validated['porcentaje_ganancia'], 2, '.', '');
        $iva = number_format((float) $validated['porcentaje_iva'], 2, '.', '');
        abort_unless(
            is_array($autorizacion)
                && ($autorizacion['usuario_id'] ?? null) === $request->user()->id
                && ($autorizacion['porcentaje_ganancia'] ?? null) === $ganancia
                && ($autorizacion['porcentaje_iva'] ?? null) === $iva
                && ($autorizacion['expira_at'] ?? 0) >= now()->timestamp,
            403,
            'Debes confirmar tu clave antes de guardar la configuración de precios.'
        );

        DB::table('configuraciones')->updateOrInsert(
            ['clave' => 'precio_porcentaje_ganancia'],
            ['valor' => $ganancia],
        );
        DB::table('configuraciones')->updateOrInsert(
            ['clave' => 'precio_porcentaje_iva'],
            ['valor' => $iva],
        );

        return redirect()->route('configuracion.index', ['seccion' => 'precios'])
            ->with('success', 'La configuración de ganancia e IVA fue actualizada.');
    }

    public function autorizarPrecios(Request $request)
    {
        $datos = $request->validate([
            'password' => ['required', 'string'],
            'porcentaje_ganancia' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'porcentaje_iva' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        if (! Hash::check($datos['password'], $request->user()->password)) {
            return response()->json([
                'message' => 'La clave ingresada no es correcta.',
                'errors' => ['password' => ['La clave ingresada no es correcta.']],
            ], 422);
        }

        $request->session()->put('configuracion_precios_autorizada', [
            'usuario_id' => $request->user()->id,
            'porcentaje_ganancia' => number_format((float) $datos['porcentaje_ganancia'], 2, '.', ''),
            'porcentaje_iva' => number_format((float) $datos['porcentaje_iva'], 2, '.', ''),
            'expira_at' => now()->addMinutes(5)->timestamp,
        ]);

        return response()->json(['message' => 'Clave confirmada. Pulsa Guardar configuración nuevamente para continuar.']);
    }

    public function agregarZona(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'region' => ['required', 'string', 'max:100'],
            'comuna' => ['required', 'string', 'max:100'],
            'ciudad' => ['required', 'string', 'max:100', Rule::unique('zonas_atencion')->where(fn ($query) => $query
                ->where('region', $request->input('region'))
                ->where('comuna', $request->input('comuna')))],
        ], [
            'region.required' => 'Selecciona una región.',
            'comuna.required' => 'Selecciona una comuna.',
            'ciudad.required' => 'Escribe una ciudad o localidad.',
            'ciudad.unique' => 'Esta zona de atención ya está habilitada.',
        ]);

        DB::table('zonas_atencion')->insert($datos);

        return redirect()->route('configuracion.index', ['seccion' => 'zonas'])->with('success', 'Zona de atención agregada.');
    }

    public function eliminarZona(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'region' => ['required', 'string'],
            'comuna' => ['required', 'string'],
            'ciudad' => ['required', 'string'],
        ]);

        $eliminadas = DB::table('zonas_atencion')->where($datos)->delete();
        abort_if($eliminadas === 0, 404);

        return redirect()->route('configuracion.index', ['seccion' => 'zonas'])->with('success', 'Zona de atención eliminada.');
    }

    public function actualizarLogo(Request $request): RedirectResponse
    {
        $idsValidos = collect($this->logos())->pluck('id')->all();
        $validated = $request->validate([
            'logo' => ['required', 'string', 'in:'.implode(',', $idsValidos)],
        ]);

        DB::table('configuraciones')->updateOrInsert(
            ['clave' => 'logo_sistema'],
            ['valor' => $validated['logo']],
        );

        return back()->with('success', 'El logo del sistema fue actualizado.');
    }

    public function subirLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $archivo = $request->file('logo');
        if (! $archivo instanceof UploadedFile) {
            return back()->with('error', 'No se pudo leer el logo.');
        }

        $id = (string) Str::uuid();
        $nombre = 'logos-personalizados/'.$id.'.webp';
        $imagen = $this->crearImagenWebp($archivo);
        if ($imagen === null) {
            return back()->with('error', 'El logo no pudo convertirse a WebP.');
        }

        Storage::disk('public')->put($nombre, $imagen);
        DB::table('configuraciones')->insert([
            'clave' => 'logo_personalizado:'.$id,
            'valor' => $nombre,
        ]);
        DB::table('configuraciones')->updateOrInsert(
            ['clave' => 'logo_sistema'],
            ['valor' => 'personalizado:'.$id],
        );

        return back()->with('success', 'El logo personalizado fue agregado y activado.');
    }

    public function actualizarFuente(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tamano_fuente' => ['required', 'string', 'in:pequena,mediana,grande'],
        ]);

        $request->user()->update(['tamano_fuente' => $validated['tamano_fuente']]);

        return back()->with('success', 'El tamaño de fuente fue actualizado.');
    }

    public function actualizarNotificaciones(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notificaciones' => ['nullable', 'array'],
            'notificaciones.*' => ['string', 'in:solicitudes,cotizaciones'],
        ]);

        $activas = $validated['notificaciones'] ?? [];
        foreach (['solicitudes', 'cotizaciones'] as $tipo) {
            DB::table('configuraciones')->updateOrInsert(
                ['clave' => 'notificacion_'.$tipo],
                ['valor' => in_array($tipo, $activas, true) ? '1' : '0'],
            );
        }

        return back()->with('success', 'La configuración de notificaciones fue actualizada.');
    }

    public function actualizarFondo(Request $request): RedirectResponse
    {
        $idsValidos = collect($this->fondos())->pluck('id')->all();
        $validated = $request->validate([
            'fondo' => ['required', 'string', 'in:'.implode(',', $idsValidos)],
        ], [
            'fondo.required' => 'Selecciona un fondo.',
            'fondo.in' => 'El fondo seleccionado no está disponible.',
        ]);

        DB::table('configuraciones')->updateOrInsert(
            ['clave' => 'fondo_sistema'],
            ['valor' => $validated['fondo']],
        );

        return back()->with('success', 'El fondo del sistema fue actualizado.');
    }

    public function subirFondo(Request $request): RedirectResponse
    {
        $request->validate([
            'fondo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'fondo.required' => 'Selecciona una imagen.',
            'fondo.mimes' => 'La imagen debe estar en formato JPG, PNG o WebP.',
            'fondo.max' => 'La imagen no puede superar los 10 MB.',
        ]);

        $archivo = $request->file('fondo');
        if (! $archivo instanceof UploadedFile) {
            return back()->with('error', 'No se pudo leer la imagen.');
        }

        $id = (string) Str::uuid();
        $nombre = 'fondos-personalizados/'.$id.'.webp';
        $imagen = $this->crearImagenWebp($archivo);

        if ($imagen === null) {
            return back()->with('error', 'La imagen no pudo convertirse a WebP.');
        }

        Storage::disk('public')->put($nombre, $imagen);
        DB::table('configuraciones')->insert([
            'clave' => 'fondo_personalizado:'.$id,
            'valor' => $nombre,
        ]);

        return back()->with('success', 'El fondo personalizado fue agregado.');
    }

    public function eliminarFondo(string $id): RedirectResponse
    {
        if (str_starts_with($id, 'personalizado:')) {
            $uuid = substr($id, strlen('personalizado:'));
        } elseif (preg_match('/^[a-f0-9-]{36}$/i', $id)) {
            $uuid = $id;
        } else {
            $uuid = null;
        }

        if ($uuid !== null) {
            abort_unless(preg_match('/^[a-f0-9-]{36}$/i', $uuid), 404);

            $clave = 'fondo_personalizado:'.$uuid;
            $ruta = DB::table('configuraciones')->where('clave', $clave)->value('valor');
            abort_if(! is_string($ruta), 404);

            $valorSeleccionado = 'personalizado:'.$uuid;
            DB::table('configuraciones')->where('clave', 'fondo_sistema')->where('valor', $valorSeleccionado)->delete();
            DB::table('configuraciones')->where('clave', $clave)->delete();
            Storage::disk('public')->delete($ruta);
        } else {
            abort_unless(in_array($id, ['fondo-1', 'fondo-2', 'fondo-3', 'fondo-4'], true), 404);
            DB::table('configuraciones')->updateOrInsert(
                ['clave' => 'fondo_oculto:'.$id],
                ['valor' => '1'],
            );
            DB::table('configuraciones')->where('clave', 'fondo_sistema')->where('valor', $id)->delete();
        }

        $activo = DB::table('configuraciones')->where('clave', 'fondo_sistema')->value('valor');
        if (! is_string($activo) || ! collect($this->fondos())->contains('id', $activo)) {
            $visible = collect($this->fondos())->first();
            DB::table('configuraciones')->updateOrInsert(
                ['clave' => 'fondo_sistema'],
                ['valor' => $visible['id'] ?? 'fondo-1'],
            );
        }

        return back()->with('success', 'El fondo personalizado fue eliminado.');
    }

    public function eliminarLogo(string $id): RedirectResponse
    {
        if (str_starts_with($id, 'personalizado:')) {
            $uuid = substr($id, strlen('personalizado:'));
        } elseif (preg_match('/^[a-f0-9-]{36}$/i', $id)) {
            $uuid = $id;
        } else {
            $uuid = null;
        }

        if ($uuid !== null) {
            abort_unless(preg_match('/^[a-f0-9-]{36}$/i', $uuid), 404);

            $clave = 'logo_personalizado:'.$uuid;
            $ruta = DB::table('configuraciones')->where('clave', $clave)->value('valor');
            abort_if(! is_string($ruta), 404);

            $valorSeleccionado = 'personalizado:'.$uuid;
            DB::table('configuraciones')->where('clave', 'logo_sistema')->where('valor', $valorSeleccionado)->delete();
            DB::table('configuraciones')->where('clave', $clave)->delete();
            Storage::disk('public')->delete($ruta);
        } else {
            abort_unless(in_array($id, ['logo-renovado', 'logo-sin-fondo', 'logo-resmap-2', 'logo-repuestos-electricos'], true), 404);
            DB::table('configuraciones')->updateOrInsert(
                ['clave' => 'logo_oculto:'.$id],
                ['valor' => '1'],
            );
            DB::table('configuraciones')->where('clave', 'logo_sistema')->where('valor', $id)->delete();
        }

        $activo = DB::table('configuraciones')->where('clave', 'logo_sistema')->value('valor');
        if (! is_string($activo) || ! collect($this->logos())->contains('id', $activo)) {
            $visible = collect($this->logos())->first();
            DB::table('configuraciones')->updateOrInsert(
                ['clave' => 'logo_sistema'],
                ['valor' => $visible['id'] ?? 'logo-renovado'],
            );
        }

        return back()->with('success', 'El logo personalizado fue eliminado.');
    }

    private function fondos(): array
    {
        $fondos = [
            ['id' => 'fondo-1', 'nombre' => 'Fondo 1', 'url' => asset('images/fondo-1.webp')],
            ['id' => 'fondo-2', 'nombre' => 'Fondo 2', 'url' => asset('images/fondo-2.webp')],
            ['id' => 'fondo-3', 'nombre' => 'Fondo 3', 'url' => asset('images/fondo-3.webp')],
            ['id' => 'fondo-4', 'nombre' => 'Fondo 4', 'url' => asset('images/fondo-4.webp')],
        ];
        $fondos = array_values(array_filter($fondos, fn (array $fondo): bool => DB::table('configuraciones')->where('clave', 'fondo_oculto:'.$fondo['id'])->value('valor') !== '1'
        ));

        $personalizados = DB::table('configuraciones')
            ->where('clave', 'like', 'fondo_personalizado:%')
            ->orderBy('clave')
            ->get();

        $numero = 1;
        foreach ($personalizados as $personalizado) {
            $id = substr($personalizado->clave, strlen('fondo_personalizado:'));
            $fondos[] = [
                'id' => 'personalizado:'.$id,
                'nombre' => 'Fondo personalizado '.$numero,
                'url' => url('/storage/'.$personalizado->valor),
            ];
            $numero++;
        }

        return $fondos;
    }

    private function fondoActivo(): string
    {
        $id = DB::table('configuraciones')->where('clave', 'fondo_sistema')->value('valor');

        return is_string($id) && collect($this->fondos())->contains('id', $id)
            ? $id
            : 'fondo-1';
    }

    private function estiloActivo(): string
    {
        $valor = DB::table('configuraciones')->where('clave', 'estilo_sistema')->value('valor');

        return in_array($valor, ['moderno', 'clasico'], true) ? (string) $valor : 'moderno';
    }

    private function logos(): array
    {
        $logos = [
            ['id' => 'logo-renovado', 'nombre' => 'Logo renovado', 'url' => asset('images/resmap-logo-renovado.png')],
            ['id' => 'logo-sin-fondo', 'nombre' => 'Logo transparente', 'url' => asset('images/resmap sin fondo.png')],
            ['id' => 'logo-resmap-2', 'nombre' => 'RESMAP Logo 2', 'url' => asset('images/resmap-logo-2.png')],
            ['id' => 'logo-repuestos-electricos', 'nombre' => 'RESMAP Repuestos Eléctricos', 'url' => asset('images/resmap-repuestos-electricos.png')],
        ];
        $logos = array_values(array_filter($logos, fn (array $logo): bool => DB::table('configuraciones')->where('clave', 'logo_oculto:'.$logo['id'])->value('valor') !== '1'
        ));

        $personalizados = DB::table('configuraciones')
            ->where('clave', 'like', 'logo_personalizado:%')
            ->orderBy('clave')
            ->get();

        foreach ($personalizados as $personalizado) {
            $id = substr($personalizado->clave, strlen('logo_personalizado:'));
            $logos[] = [
                'id' => 'personalizado:'.$id,
                'nombre' => 'Logo personalizado',
                'url' => url('/storage/'.$personalizado->valor),
            ];
        }

        return $logos;
    }

    private function logoActivo(): string
    {
        $id = DB::table('configuraciones')->where('clave', 'logo_sistema')->value('valor');

        return is_string($id) && collect($this->logos())->contains('id', $id)
            ? $id
            : 'logo-renovado';
    }

    private function tamanoFuente(): string
    {
        $valor = auth()->user()?->tamano_fuente;

        return in_array($valor, ['pequena', 'mediana', 'grande'], true)
            ? (string) $valor
            : 'mediana';
    }

    private function configuracionNotificaciones(): array
    {
        $tipos = [
            'solicitudes' => 'Solicitudes y servicios web',
            'cotizaciones' => 'Cotizaciones pendientes',
        ];

        foreach ($tipos as $tipo => $nombre) {
            $valor = DB::table('configuraciones')->where('clave', 'notificacion_'.$tipo)->value('valor');
            $tipos[$tipo] = [
                'nombre' => $nombre,
                'activo' => $valor === null || $valor === '1',
            ];
        }

        return $tipos;
    }

    private function crearImagenWebp(UploadedFile $archivo): ?string
    {
        $tipo = (string) $archivo->getMimeType();
        $ruta = $archivo->getRealPath();

        $imagen = match ($tipo) {
            'image/jpeg' => imagecreatefromjpeg($ruta),
            'image/png' => imagecreatefrompng($ruta),
            'image/webp' => imagecreatefromwebp($ruta),
            default => null,
        };

        if (! $imagen instanceof \GdImage) {
            return null;
        }

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        if ($ancho > 1920) {
            $nuevoAncho = 1920;
            $nuevoAlto = (int) round($alto * $nuevoAncho / $ancho);
            $redimensionada = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
            imagealphablending($redimensionada, false);
            imagesavealpha($redimensionada, true);
            imagecopyresampled($redimensionada, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
            imagedestroy($imagen);
            $imagen = $redimensionada;
        }

        ob_start();
        $convertida = imagewebp($imagen, null, 82);
        $contenido = ob_get_clean();
        imagedestroy($imagen);

        return $convertida ? $contenido : null;
    }
}
