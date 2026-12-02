@extends('layout')
@section('title', 'Lembretes de ônibus')
@section('content')
<section class="hero">
    <h1>Lembretes de ônibus</h1>
    <p>Escolha a linha, o horário de saída e com quanta antecedência quer receber o lembrete. Os horários seguem São Luís (MA), de segunda a sexta.</p>
    <p class="muted">Mantenha o app aberto no horário do alerta. O lembrete aparece no app e, quando autorizado e disponível, nas notificações do aparelho.</p>
    <button type="button" class="secondary" id="enable-trip-notifications" hidden>Ativar notificações no aparelho</button>
    <p id="trip-notification-status" role="status"></p>
</section>
<div class="cards">
@foreach(['outbound' => 'Ida para a escola', 'return' => 'Volta da escola'] as $direction => $label)
    @php($saved = $reminders->get($direction))
    @php($available = $saved && $lines->contains('id', $saved->line_id))
    <section class="panel stack">
        <h2>{{ $label }}</h2>
        @if($saved)
            <p>{{ $saved->line_name }} · saída às {{ $saved->departure }} · aviso {{ $saved->minutes_before }} min antes.</p>
            @unless($available)<p class="muted">Lembrete pausado enquanto a linha estiver indisponível.</p>@endunless
        @endif
        <form method="post" action="/lembretes/{{ $direction }}" class="stack">
            @csrf
            <label>Linha<select name="line_id" required>
                <option value="">Escolher linha</option>
                @foreach($lines as $line)<option value="{{ $line->id }}" @selected($saved && $saved->line_id === $line->id)>{{ $line->name }}</option>@endforeach
            </select></label>
            <label>Horário de saída<input type="time" name="departure" value="{{ $saved->departure ?? ($direction === 'outbound' ? '07:00' : '12:30') }}" required></label>
            <label>Minutos de antecedência<input type="number" name="minutes_before" min="0" max="120" value="{{ $saved->minutes_before ?? 10 }}" required></label>
            <button @disabled($lines->isEmpty())>Salvar lembrete</button>
        </form>
        @if($saved)
            <form method="post" action="/lembretes/{{ $direction }}">
                @csrf @method('DELETE')
                <button class="secondary">Remover lembrete</button>
            </form>
        @endif
    </section>
@endforeach
</div>
@endsection
