<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#103d38">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Rota Estudantil') · Rota Estudantil</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icon-192.png">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="stylesheet" href="/app.css">
    @stack('head')
    <script defer src="/app.js"></script>
    @auth
        @if(auth()->user()->role === 'student') <script defer src="/reminders.js"></script> @endif
    @endauth
</head>
<body>
<header class="top"><div class="top-inner">
    <a class="brand" href="/"><img src="/icon-192.png" width="35" height="35" alt=""> Rota Estudantil</a>
    @auth
        <nav aria-label="Menu principal">
            @if(auth()->user()->role !== 'guard') <a href="/">Linhas</a> @endif
            @if(auth()->user()->role !== 'company') <a href="/chamados">Chamados</a> @endif
            @if(auth()->user()->role === 'student') <a href="/lembretes">Lembretes</a> @endif
            @if(auth()->user()->role === 'student') <a href="/paradas">Paradas</a> @endif
            @if(auth()->user()->role === 'company') <a href="/empresa">Empresa</a> @endif
            <form method="post" action="/sair">@csrf <button class="quiet">Sair</button></form>
        </nav>
    @endauth
</div></header>
<main class="shell">
    <div id="trip-alerts" aria-live="polite"></div>
    @if(session('notice')) <div class="notice" role="status">{{ session('notice') }}</div> @endif
    @if($errors->any())
        <div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
<footer class="shell footer">
    <details id="install-help"><summary>Adicionar à tela inicial</summary>
        <p>No iPhone, abra no Safari e use Compartilhar → Adicionar à Tela de Início. No Android, abra o menu do Chrome e procure Instalar app ou Adicionar à tela inicial.</p>
        <button type="button" id="install-button" hidden>Instalar Rota Estudantil</button>
    </details>
    <p>São Luís, MA · Dados de demonstração</p>
</footer>
</body>
</html>
