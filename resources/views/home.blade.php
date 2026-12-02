@extends('layout')
@section('title', 'Linhas')
@section('content')
<section class="hero">
    <span class="eyebrow">TRANSPORTE ESTUDANTIL · SÃO LUÍS</span>
    <h1>Linhas de ônibus</h1>
    <p>Consulte horários e paradas ou acompanhe uma viagem simulada.</p>
    <a class="button secondary" href="{{ $terminalsOnly ? '/' : '/?terminais=1' }}">{{ $terminalsOnly ? 'Mostrar todas as linhas' : 'Somente linhas com terminal' }}</a>
</section>
<div class="cards">
@forelse($lines as $line)
    <article class="panel line-card stack">
        <div><span class="eyebrow">{{ $line->operator }}</span><h2>{{ $line->name }}</h2></div>
        <p class="muted">{{ $line->schedule }}</p>
        <p class="muted">{{ $line->terminals->isNotEmpty() ? 'Passa por '.$line->terminals->implode(', ') : 'Sem terminal de integração cadastrado' }}</p>
        <div class="actions">
            <a class="button" href="/linhas/{{ $line->id }}">Ver linha</a>
            @if(auth()->user()->role === 'student')
                @php($saved = in_array($line->id, $favorites))
                <form method="post" action="/linhas/{{ $line->id }}/favorito">@csrf
                    <button class="secondary" name="save" value="{{ $saved ? 0 : 1 }}">{{ $saved ? 'Remover dos favoritos' : 'Favoritar' }}</button>
                </form>
            @endif
        </div>
    </article>
@empty
    <p>{{ $terminalsOnly ? 'Nenhuma linha publicada com terminal de integração.' : 'Nenhuma linha publicada.' }}</p>
@endforelse
</div>
@endsection
