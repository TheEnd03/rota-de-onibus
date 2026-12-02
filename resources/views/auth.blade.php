@extends('layout')
@section('title', 'Acesso')
@section('content')
<section class="auth-grid">
    <div class="intro panel">
        <span class="eyebrow">SÃO LUÍS · MARANHÃO</span>
        <h1>Rota Estudantil</h1>
        <p>Consulte as linhas, acompanhe o ônibus simulado e acesse seus chamados em um só lugar.</p>
        <p class="muted">Use dados fictícios para testar o sistema.</p>
    </div>
    <section class="panel stack">
    @if($token)
        <h2>Redefinir senha</h2>
        <form class="stack" method="post" action="/redefinir">@csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>E-mail<input type="email" name="email" value="{{ old('email', $email) }}" required></label>
            <label>Nova senha<input type="password" name="password" minlength="10" required></label>
            <label>Confirme a senha<input type="password" name="password_confirmation" minlength="10" required></label>
            <button>Salvar senha</button>
        </form>
    @else
        <h2>Entrar</h2>
        <form class="stack" method="post" action="/entrar">@csrf
            <label>E-mail<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
            <label>Senha<input type="password" name="password" autocomplete="current-password" required></label>
            <button>Entrar</button>
        </form>
        <details @if(old('role')) open @endif><summary>Criar conta</summary>
            <form class="stack details-body" method="post" action="/cadastro">@csrf
                <label>Perfil<select name="role"><option value="student">Estudante</option><option value="company" @selected(old('role') === 'company')>Empresa</option></select></label>
                <label>Nome<input name="name" value="{{ old('name') }}" maxlength="120" required></label>
                <label>E-mail<input type="email" name="email" value="{{ old('email') }}" required></label>
                <label>Senha (mínimo de 10 caracteres)<input type="password" name="password" minlength="10" required></label>
                <label>Confirme a senha<input type="password" name="password_confirmation" minlength="10" required></label>
                <button>Cadastrar</button>
            </form>
        </details>
        <details><summary>Esqueci minha senha</summary>
            <form class="stack details-body" method="post" action="/recuperar">@csrf
                <label>E-mail<input type="email" name="email" required></label>
                <button>Solicitar redefinição</button>
            </form>
        </details>
    @endif
    </section>
</section>
@endsection
