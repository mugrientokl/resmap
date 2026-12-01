<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Recuperar contraseña | RESMAP</title>@vite('resources/css/app.css')<link rel="stylesheet" href="{{ asset('css/global-controls.css') }}?v=20261130-1846"><link rel="stylesheet" href="{{ asset('css/fondo-sistema.css') }}?v=20261130-1846"><script defer src="{{ asset('js/notifications.js') }}"></script><script defer src="{{ asset('js/submission-loading.js') }}"></script>
<style>
    .password-recovery-card {
        background: linear-gradient(135deg, rgba(255, 255, 255, .72), rgba(255, 250, 248, .58));
        -webkit-backdrop-filter: blur(22px) saturate(125%);
        backdrop-filter: blur(22px) saturate(125%);
    }
    .password-recovery-email {
        appearance: none;
        -webkit-appearance: none;
        background: transparent !important;
        background-color: transparent !important;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
        color-scheme: light;
    }
    .password-recovery-email:-webkit-autofill,
    .password-recovery-email:-webkit-autofill:hover,
    .password-recovery-email:-webkit-autofill:focus {
        -webkit-text-fill-color: #241817;
        -webkit-box-shadow: 0 0 0 1000px transparent inset !important;
        caret-color: #241817;
        transition: background-color 9999s ease-out !important;
    }
</style>
</head>
<body class="resmap-background flex min-h-screen items-center justify-center px-6 text-[#241817]" style="--resmap-background-url: url('{{ $resmapBackgroundUrl }}')">
<main class="password-recovery-card w-full max-w-md border border-white/70 p-8 shadow-2xl sm:p-12">
    <a href="{{ route('login') }}" class="text-sm font-bold text-[#9f2f25]">← Volver al acceso</a>
    <h1 class="mt-10 text-3xl font-black">Recuperar contraseña</h1>
    <p class="mt-2 text-gray-500">Enviaremos un enlace al correo registrado.</p>
    @if (session('status'))<div class="mt-6 rounded-lg border-l-4 border-[#b52f25] bg-[#fff7f5] p-4 text-sm text-[#721d18]" role="status" data-auto-dismiss>{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="mt-6 rounded-lg border-l-4 border-red-500 bg-red-50 p-4 text-sm text-red-800" role="alert" aria-live="assertive">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">@csrf
        <div><label for="email" class="block text-sm font-bold">Correo</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus pattern="{{ \App\Rules\CorreoConDominio::PATRON }}" title="Ingresa un correo con dominio completo, por ejemplo nombre@ejemplo.cl" class="password-recovery-email mt-2 w-full border border-gray-300 p-3"></div>
        <button class="w-full bg-[#b52f25] p-3 font-bold text-white">Enviar enlace</button>
    </form>
</main>
</body>
</html>
