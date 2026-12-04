<?php

namespace App\Providers;

use App\Listeners\RegistrarEventoAutenticacion;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use App\Observers\AuditoriaObserver;
use App\Observers\ClienteContactoObserver;
use App\Services\Facturacion\FacturacionSimulada;
use App\Services\Facturacion\ProveedorFacturacion;
use App\Services\RegistroActividad;
use App\Support\ConfiguracionSistema;
use App\Support\ZonasAtencion;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RegistroActividad::class);
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view): void {
            $usuario = auth()->user();
            $cantidadStockCritico = $usuario?->tienePermiso('productos.ver')
                ? Producto::query()
                    ->where('activo', true)
                    ->whereColumn('stock', '<=', 'stock_critico')
                    ->count()
                : 0;

            $view->with([
                'zonasAtencion' => ZonasAtencion::disponibles(),
                'cantidadStockCritico' => $cantidadStockCritico,
            ]);
        });

        View::composer('*', function ($view): void {
            $usuario = auth()->user();
            $esAccesoInterno = $usuario !== null;
            $view->with([
                'resmapEstilo' => ConfiguracionSistema::estiloActivo(),
                'resmapBackgroundUrl' => ConfiguracionSistema::fondoUrl(),
                'resmapLogoUrl' => ConfiguracionSistema::logoUrl(),
                'resmapFontSizePx' => $esAccesoInterno
                    ? ConfiguracionSistema::fuenteRaizPx($usuario)
                    : 16,
            ]);
        });

        if (! $this->app->runningInConsole()) {
            $origenActual = request()->getSchemeAndHttpHost();
            URL::forceRootUrl($origenActual);
            URL::forceScheme(request()->getScheme());
        }

        $this->app->bind(ProveedorFacturacion::class, FacturacionSimulada::class);

        foreach (array_keys(config('actividad.modelos')) as $modelo) {
            $modelo::observe(AuditoriaObserver::class);
        }

        Cliente::observe(ClienteContactoObserver::class);

        Gate::define('ver-actividad', fn (User $usuario): bool => $usuario->rol === 'Administrador');

        Event::listen(Login::class, [RegistrarEventoAutenticacion::class, 'login']);
        Event::listen(Logout::class, [RegistrarEventoAutenticacion::class, 'logout']);
        Event::listen(PasswordReset::class, [RegistrarEventoAutenticacion::class, 'passwordReset']);
    }
}
