@extends('layout')
@section('title', 'Painel da empresa')
@section('content')
<h1>Painel da empresa</h1>
@if($editing)
    <div class="actions"><a href="/empresa">Voltar ao painel</a><a class="button secondary" href="/linhas/{{ $editing->id }}">Conferir mapa</a>
    @if(!$editing->published)
        <form action="/empresa/linhas/{{ $editing->id }}/publicar" method="post">@csrf<button>Publicar linha</button></form>
    @endif</div>
@endif
<section class="panel narrow">
    <h2>{{ $editing ? 'Editar linha' : 'Nova linha' }}</h2>
    @php($stopText = $editing ? implode("\n", array_map(fn($stop) => implode(' | ', [$stop['name'], $stop['lat'], $stop['lng'], $stop['risk']]).(($stop['terminal'] ?? false) ? ' | terminal' : '').(isset($stop['wait_risk']) ? ' | espera='.$stop['wait_risk'] : ''), json_decode($editing->stops, true))) : '')
    <form method="post" action="/empresa/linhas{{ $editing ? '/'.$editing->id : '' }}" class="stack">
        @csrf
        <label>Nome da linha<input name="name" maxlength="120" value="{{ old('name', $editing->name ?? '') }}" required></label>
        <label>Horários<input name="schedule" maxlength="180" value="{{ old('schedule', $editing->schedule ?? '') }}" placeholder="Seg a sex · 07:00, 12:30" required></label>
        <label>Paradas em ordem<textarea name="stops" rows="6" required aria-describedby="stop-help">{{ old('stops', $stopText) }}</textarea></label>
        <p id="stop-help" class="muted">Uma por linha: nome | latitude | longitude | risco do trecho seguinte. Use low, attention ou unknown. Acrescente “| terminal” no fim para indicar um terminal de integração.</p>
        <p class="muted">Para classificar o próprio ponto de espera, acrescente “| espera=low”, “| espera=attention” ou “| espera=unknown”.</p>
        <button>Calcular trajeto e salvar rascunho</button>
    </form>
</section>
@if(!$editing)
    <h2>Minhas linhas</h2>
    @forelse($lines as $line)
        <p><a href="/empresa/linhas/{{ $line->id }}">{{ $line->name }}</a> · {{ $line->published ? 'Publicada' : 'Rascunho' }}</p>
    @empty
        <p>Nenhuma linha cadastrada.</p>
    @endforelse
@endif
@endsection
