@extends('layout')
@section('title', 'Paradas de ônibus')
@section('content')
<section class="hero">
    <h1>Paradas de ônibus</h1>
    <p>Escolha onde você vai esperar para ver os ônibus que passam pelo ponto.</p>
</section>
<section class="panel narrow">
    <form method="get" action="/paradas" class="stack">
        <label>Parada
            <select name="parada" required>
                <option value="">Selecione uma parada</option>
                @foreach($stops as $key => $stop)
                    <option value="{{ $key }}" @selected($key === $selectedKey)>{{ $stop['name'] }}{{ $stop['terminal'] ? ' · Integração' : '' }}</option>
                @endforeach
            </select>
        </label>
        <button @disabled($stops->isEmpty())>Consultar linhas</button>
    </form>
</section>
@if($selected)
    <h2>{{ $selected['name'] }}</h2>
    <section class="notice {{ $selected['risk'] === 'attention' ? 'error' : '' }}" @if($selected['risk'] === 'attention') role="alert" @endif>
        @switch($selected['risk'])
            @case('attention')
                <strong>Atenção no ponto de espera</strong>
                <p>Esta parada está em uma área de atenção no cenário simulado.</p>
                <button id="enable-stop-notifications" type="button" class="secondary" hidden
                    data-stop="{{ $selectedKey }}" data-name="{{ $selected['name'] }}">Ativar aviso no aparelho</button>
                <p id="stop-notification-status" role="status"></p>
                @break
            @case('low')
                <strong>Menor risco no ponto de espera</strong>
                <p>Esta classificação faz parte da simulação.</p>
                @break
            @default
                <strong>Ponto de espera sem avaliação</strong>
                <p>Não há classificação de demonstração para esta parada.</p>
        @endswitch
        <p class="muted">Os avisos descrevem dados fictícios do projeto.</p>
    </section>
    <div class="cards">
    @foreach($selected['lines'] as $entry)
        @php($line = $entry['line'])
        <article class="panel line-card stack">
            <span class="eyebrow">{{ $line->operator }}</span>
            <h2>{{ $line->name }}</h2>
            <p>{{ $line->schedule }} · Horários fictícios</p>
            <a class="button" href="/linhas/{{ $line->id }}?parada={{ $entry['stopIndex'] }}">Ver previsão para esta parada</a>
        </article>
    @endforeach
    </div>
@elseif($selectedKey !== '')
    <p class="notice error" role="alert">A parada selecionada não está disponível.</p>
@endif
@endsection
