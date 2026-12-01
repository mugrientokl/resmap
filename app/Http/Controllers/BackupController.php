<?php

namespace App\Http\Controllers;

use App\Services\RegistroActividad;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupController extends Controller
{
    public function index(): View
    {
        $backups = collect(Storage::disk('local')->allFiles('backups'))
            ->sortDesc()
            ->map(fn (string $path): array => [
                'name' => basename($path),
                'path' => $path,
                'size' => Storage::disk('local')->size($path),
                'date' => Storage::disk('local')->lastModified($path),
            ]);

        return view('backups.index', compact('backups'));
    }

    public function createManual(Request $request): RedirectResponse
    {
        $hoy = now()->format('Y-m-d');
        $yaCreadoHoy = collect(Storage::disk('local')->allFiles('backups'))
            ->filter(fn (string $path): bool => str_ends_with($path, '.zip')
                && str_contains(basename($path), '-manual-'))
            ->contains(function (string $path) use ($hoy): bool {
                $fechaArchivo = now()->setTimestamp(Storage::disk('local')->lastModified($path))->format('Y-m-d');

                return $fechaArchivo === $hoy;
            });

        if ($yaCreadoHoy) {
            return redirect()
                ->route('backups.index')
                ->with('warning', 'Ya se creó un backup manual hoy. Puedes crear otro mañana.');
        }

        try {
            $exitCode = Artisan::call('app:backup-database', ['--manual' => true]);
        } catch (Throwable $exception) {
            Log::error('Falló la creación manual de backup.', ['exception' => $exception]);
            app(RegistroActividad::class)->evento(
                categoria: 'sistema',
                accion: 'backup_creado',
                descripcion: 'Falló la creación manual de backup.',
                modelo: 'Backup',
                resultado: 'fallo',
            );

            return redirect()->route('backups.index')->with('error', 'No se pudo crear el backup.');
        }

        app(RegistroActividad::class)->evento(
            categoria: 'sistema',
            accion: 'backup_creado',
            descripcion: 'Creó un backup manual.',
            modelo: 'Backup',
            resultado: $exitCode === 0 ? 'exito' : 'fallo',
        );

        return $exitCode === 0
            ? redirect()->route('backups.index')->with('success', 'Backup creado correctamente.')
            : redirect()->route('backups.index')->with('error', 'El backup terminó con un error.');
    }

    public function restore(Request $request, string $filename): RedirectResponse
    {
        $request->validate([
            'confirmation' => ['required', 'in:RESTAURAR'],
        ]);

        abort_unless(preg_match('/^database-(?:baseline-)?(?:manual-)?[0-9_-]+\.zip$/', $filename), 404);

        $path = 'backups/'.$filename;
        abort_unless(Storage::disk('local')->exists($path), 404);

        $actividad = app(RegistroActividad::class);

        try {
            $exitCode = Artisan::call('app:restore-database-backup', [
                'filename' => $filename,
                '--force' => true,
            ]);
        } catch (Throwable $exception) {
            $actividad->evento('sistema', 'backup_restaurado', "Falló la restauración del backup {$filename}", 'Backup', resultado: 'fallo');
            Log::error('Falló la restauración desde la pantalla de backups.', [
                'filename' => $filename,
                'exception' => $exception,
            ]);

            return redirect()
                ->route('backups.index')
                ->with('error', 'No se pudo completar la restauración. La base puede no haber cambiado si el fallo ocurrió antes de iniciar la importación. Revisa el registro del sistema.');
        }

        $actividad->evento('sistema', 'backup_restaurado', "Restauró el backup {$filename}", 'Backup', resultado: $exitCode === 0 ? 'exito' : 'fallo');

        if ($exitCode !== 0) {
            return redirect()
                ->route('backups.index')
                ->with('error', 'La restauración terminó con un error. La base podría haber quedado parcialmente restaurada; revisa el registro del sistema y el backup preventivo.');
        }

        return redirect()
            ->route('backups.index')
            ->with('success', 'Backup restaurado correctamente. Se creó una copia preventiva del estado anterior.');
    }

    public function download(string $filename): StreamedResponse
    {
        abort_unless(preg_match('/^database-(?:baseline-)?(?:manual-)?[0-9_-]+\.(?:zip|json|sql|sqlite)$/', $filename), 404);

        $path = 'backups/'.$filename;
        abort_unless(Storage::disk('local')->exists($path), 404);

        $stream = Storage::disk('local')->readStream($path);

        if (! is_resource($stream)) {
            throw new RuntimeException('No se pudo leer el archivo de backup solicitado.');
        }

        app(RegistroActividad::class)->evento('exportacion', 'backup_descargado', "Descargó el backup {$filename}", 'Backup');

        return response()->streamDownload(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, $filename);
    }
}
