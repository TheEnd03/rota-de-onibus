@extends('layout')
@section('title', $line->name)
@push('head')
<link rel="stylesheet" href="/leaflet/leaflet.css">
<script defer src="/leaflet/leaflet.js"></script>
<script defer src="/map.js"></script>
@endpush
@section('content')
@php($risks = ['low' => 'Menor risco', 'attention' => 'Atenção', 'unknown' => 'Sem avaliação'])
<section class="hero">
    <a href="/">Todas as linhas</a>
    <h1>{{ $line->name }}</h1>
    <p>{{ $line->schedule }} · Horários fictícios</p>
</section>
<div class="map-layout">
    <section class="panel map-panel">
        <div id="map" aria-label="Mapa do itinerário em São Luís"></div>
        <div class="map-footer">
            <div class="actions"><button id="play" type="button">Pausar</button><button id="restart" type="button" class="secondary">Reiniciar</button><button id="fit" type="button" class="secondary">Enquadrar</button></div>
            <p id="trip-status">Preparando ônibus simulado…</p>
            @if(collect($stops)->contains('terminal', true))
                <p><span class="terminal-key" aria-hidden="true">T</span> Terminal de integração</p>
            @endif
            <div class="actions" aria-label="Legenda de risco simulado">
                @foreach(collect($stops)->slice(0, -1)->pluck('risk')->unique() as $risk)
                    <span class="risk {{ $risk }}">{{ $risks[$risk] }} (simulado)</span>
                @endforeach
            </div>
            <label for="eta-stop">Previsão para a parada</label>
            <select id="eta-stop" aria-describedby="stop-eta">
                @foreach($stops as $stop)
                    <option value="{{ $loop->index }}" @selected($loop->index === $selectedStop)>{{ $stop['name'] }}</option>
                @endforeach
            </select>
            <p id="stop-eta">Calculando previsão simulada…</p>
            <noscript>Ative o JavaScript para acompanhar o mapa.</noscript>
        </div>
    </section>
    <section class="panel stack">
        <h2>Paradas em ordem</h2>
        <ol class="stops">
            @foreach($stops as $stop)
                <li><strong>{{ $stop['name'] }}</strong>
                @if($stop['terminal'] ?? false)<span class="risk">Terminal de integração no itinerário</span>@endif
                @unless($loop->last)<span class="risk {{ $stop['risk'] }}">{{ $risks[$stop['risk']] }} no trecho seguinte</span>@endunless
                </li>
            @endforeach
        </ol>
        <p class="muted">Posição, previsão e segurança são simuladas.</p>
        @if(auth()->user()->role === 'student' && $line->published)
            <details id="emergency"><summary>Emergência simulada</summary>
                <form class="stack details-body" method="post" action="/linhas/{{ $line->id }}/chamado">@csrf
                    <p>O chamado será enviado à central de demonstração com a posição simulada do ônibus.</p>
                    <input name="lat" id="lat" type="hidden" value="{{ $geometry['points'][0][0] }}">
                    <input name="lng" id="lng" type="hidden" value="{{ $geometry['points'][0][1] }}">
                    <button class="danger">Confirmar chamado simulado</button>
                </form>
            </details>
        @endif
    </section>
</div>
<script type="application/json" id="trip-data">{!! json_encode($geometry, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection
