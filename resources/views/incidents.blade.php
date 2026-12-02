@extends('layout')
@section('title', 'Chamados')
@section('content')
@php($isGuard = auth()->user()->role === 'guard')
<section class="hero">
    <span class="eyebrow">ATENDIMENTO SIMULADO</span>
    <h1>{{ $isGuard ? 'Central de chamados' : 'Meus chamados' }}</h1>
    <a class="button secondary" href="/chamados">Atualizar chamados</a>
</section>
<div class="cards">
@forelse($incidents as $incident)
    <article class="panel stack">
        <div class="actions"><span class="pill">{{ $statuses[$incident->status] }}</span></div>
        <h2>{{ $incident->line_name }}</h2>
        <p>Protocolo <code>{{ $incident->protocol }}</code></p>
        <p class="muted">{{ \Illuminate\Support\Carbon::parse($incident->created_at, 'UTC')->timezone('America/Fortaleza')->format('d/m/Y H:i') }}</p>
        @if($isGuard)
            @php($position = json_decode($incident->position, true))
            <a href="https://www.openstreetmap.org/?mlat={{ $position[0] }}&mlon={{ $position[1] }}#map=17/{{ $position[0] }}/{{ $position[1] }}" target="_blank" rel="noopener">Ver posição simulada</a>
            @if(isset($next[$incident->status]))
                <form method="post" action="/chamados/{{ $incident->id }}">@csrf
                    <button name="status" value="{{ $next[$incident->status] }}">{{ $statuses[$next[$incident->status]] }}</button>
                </form>
            @endif
        @endif
    </article>
@empty
    <p>Nenhum chamado simulado.</p>
@endforelse
</div>
@endsection
