<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Recuperar contraseña | RESMAP</title>@vite('resources/css/app.css')<script defer src="{{ asset('js/notifications.js') }}"></script><script defer src="{{ asset('js/submission-loading.js') }}"></script>
<style>
    .login-card {
        background: linear-gradient(135deg, rgba(255, 255, 255, .72), rgba(255, 250, 248, .58));
        -webkit-backdrop-filter: blur(22px) saturate(125%);
        backdrop-filter: blur(22px) saturate(125%);
    }
    .login-heading::after {
        content: "";
        display: block;
        width: 5rem;
        height: 3px;
        margin: .6rem auto 0;
        border-radius: 9999px;
        background: #b52f25;
    }
    body.estilo-clasico .login-heading::after { display: none; }
    .login-field {
        appearance: none;
        -webkit-appearance: none;
        background: transparent !important;
        background-color: transparent !important;
        box-shadow: none !important;
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
        color-scheme: light;
    }
    .login-field:-webkit-autofill,
    .login-field:-webkit-autofill:hover,
    .login-field:-webkit-autofill:focus {
        -webkit-text-fill-color: #241817;
        -webkit-box-shadow: 0 0 0 1000px transparent inset !important;
        caret-color: #241817;
        transition: background-color 9999s ease-out !important;
    }
</style>
</head>
<body class="resmap-background estilo-{{ $resmapEstilo }} flex min-h-screen items-center justify-center px-4 py-8 text-[#241817]" style="--resmap-background-url: url('{{ $resmapBackgroundUrl }}')">
<main class="login-card w-full max-w-md rounded-[3rem] border border-white/70 px-7 py-10 shadow-[0_20px_60px_rgba(36,24,23,.25)] sm:rounded-[4rem] sm:px-12 sm:py-12">
    <div class="text-center">
        <img src="{{ $resmapLogoUrl }}" alt="RESMAP" class="mx-auto h-28 w-auto object-contain">
        <a href="{{ route('login') }}" class="mt-3 inline-flex items-center rounded-full border border-[#d9aaa3] px-5 py-2 text-sm font-bold text-[#8f241d] transition hover:bg-[#fffaf9]">← Volver al acceso</a>
        <h1 class="login-heading mt-6 text-3xl font-black">Recuperar contraseña</h1>
        <p class="mt-2 text-gray-500">Enviaremos un enlace al correo registrado.</p>
    </div>
    @if (session('status'))<div class="mt-6 rounded-lg border-l-4 border-[#b52f25] bg-[#fff7f5] p-4 text-sm text-[#721d18]" role="status" data-auto-dismiss>{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="mt-6 rounded-lg border-l-4 border-red-500 bg-red-50 p-4 text-sm text-red-800" role="alert" aria-live="assertive">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">@csrf
        <div><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus pattern="{{ \App\Rules\CorreoConDominio::PATRON }}" placeholder="Correo electrónico" title="Ingresa un correo con dominio completo, por ejemplo nombre@ejemplo.cl" class="login-field mt-2 w-full border border-[#b45e57]/60 p-3 outline-none transition focus:border-[#b52f25] focus:ring-2 focus:ring-[#f0aaa2]/50"></div>
        <button class="resmap-button resmap-button--primary w-full border border-[#b52f25] bg-[#b52f25] p-3 font-bold text-white shadow-[0_8px_22px_rgba(181,47,37,.18)] transition hover:bg-[#c7382f]" style="border-radius:9999px">Enviar enlace</button>
    </form>
</main>
</body>
</html>
