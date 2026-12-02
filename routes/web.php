<?php
use App\Http\Controllers\Portal;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [Portal::class, 'loginForm'])->name('login');
    Route::post('/entrar', [Portal::class, 'login'])->middleware('throttle:10,1,login');
    Route::post('/cadastro', [Portal::class, 'register'])->middleware('throttle:5,1,register');
    Route::post('/recuperar', [Portal::class, 'sendReset'])->middleware('throttle:5,1,recovery');
    Route::get('/redefinir/{token}', [Portal::class, 'resetForm'])->name('password.reset');
    Route::post('/redefinir', [Portal::class, 'reset'])->middleware('throttle:5,1,reset');
});
Route::middleware('auth')->group(function () {
    Route::get('/', [Portal::class, 'home']);
    Route::get('/paradas', [Portal::class, 'stops']);
    Route::get('/lembretes', [Portal::class, 'reminders']);
    Route::get('/lembretes/dados', [Portal::class, 'reminderData']);
    Route::post('/lembretes/{direction}', [Portal::class, 'saveReminder'])->whereIn('direction', ['outbound', 'return']);
    Route::delete('/lembretes/{direction}', [Portal::class, 'removeReminder'])->whereIn('direction', ['outbound', 'return']);
    Route::post('/sair', [Portal::class, 'logout']);
    Route::get('/linhas/{id}', [Portal::class, 'line'])->whereNumber('id');
    Route::post('/linhas/{id}/favorito', [Portal::class, 'favorite'])->whereNumber('id');
    Route::post('/linhas/{id}/chamado', [Portal::class, 'incident'])->whereNumber('id')->middleware('throttle:6,1,incident');
    Route::get('/chamados', [Portal::class, 'incidents']);
    Route::post('/chamados/{id}', [Portal::class, 'updateIncident'])->whereNumber('id');
    Route::get('/empresa', [Portal::class, 'company']);
    Route::get('/empresa/linhas/{id}', [Portal::class, 'edit'])->whereNumber('id');
    Route::post('/empresa/linhas/{id?}', [Portal::class, 'saveLine'])->whereNumber('id');
    Route::post('/empresa/linhas/{id}/publicar', [Portal::class, 'publish'])->whereNumber('id');
});
