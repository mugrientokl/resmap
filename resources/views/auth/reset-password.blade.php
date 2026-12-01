<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nueva contraseña | RESMAP</title>@vite('resources/css/app.css')<link rel="stylesheet" href="{{ asset('css/global-controls.css') }}"><link rel="stylesheet" href="{{ asset('css/fondo-sistema.css') }}"><script defer src="{{ asset('js/submission-loading.js') }}"></script></head>
<body class="resmap-background flex min-h-screen items-center justify-center px-6 text-[#241817]" style="--resmap-background-url: url('{{ $resmapBackgroundUrl }}')">
<main class="w-full max-w-md bg-white p-8 shadow-2xl sm:p-12">
    <a href="{{ route('login') }}" class="text-sm font-bold text-[#9f2f25]">← Volver al acceso</a>
    <h1 class="mt-10 text-3xl font-black">Nueva contraseña</h1>
    @if ($errors->any())
        <div class="mt-6 rounded-lg border-l-4 border-red-500 bg-red-50 p-4 text-sm text-red-800" role="alert" aria-live="assertive">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
    <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div><label for="email" class="block text-sm font-bold">Correo</label><input id="email" name="email" type="email" value="{{ old('email', $email) }}" required pattern="{{ \App\Rules\CorreoConDominio::PATRON }}" title="Ingresa un correo con dominio completo, por ejemplo nombre@ejemplo.cl" class="mt-2 w-full border border-gray-300 p-3"></div>
        <div><label for="password" class="block text-sm font-bold">Nueva contraseña</label><input id="password" name="password" type="password" required minlength="12" autocomplete="new-password" class="mt-2 w-full border border-gray-300 p-3"><p class="mt-1 text-sm text-gray-500">Usa al menos 12 caracteres; una frase larga es más fácil de recordar.</p></div>
        <div><label for="password_confirmation" class="block text-sm font-bold">Repetir contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" autocomplete="new-password" class="mt-2 w-full border border-gray-300 p-3"></div>
        <button class="w-full bg-[#b52f25] p-3 font-bold text-white">Cambiar contraseña</button>
    </form>
</main>
</body>
</html>
