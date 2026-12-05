<?php

use App\Http\Controllers\Web\AutenticacaoController;
use App\Http\Controllers\Web\DiarioAppController;
use App\Http\Controllers\Web\Gestao\AlunoController;
use App\Http\Controllers\Web\Gestao\AuditoriaController;
use App\Http\Controllers\Web\Gestao\ConflitoController;
use App\Http\Controllers\Web\Gestao\DiarioController;
use App\Http\Controllers\Web\Gestao\DisciplinaController;
use App\Http\Controllers\Web\Gestao\EscolaController;
use App\Http\Controllers\Web\Gestao\TurmaController;
use App\Http\Controllers\Web\Gestao\UsuarioController;
use App\Http\Controllers\Web\PainelController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/painel');

Route::middleware('guest')->group(function () {
    Route::get('login', [AutenticacaoController::class, 'formulario'])->name('login');
    Route::post('login', [AutenticacaoController::class, 'entrar'])->middleware('throttle:login');
});

Route::post('logout', [AutenticacaoController::class, 'sair'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('painel', PainelController::class)->name('painel');

    // Diário (app shell da PWA, que também abre offline)
    Route::get('diario', DiarioAppController::class)->middleware('shell.offline')->name('diario.app');
    Route::redirect('professor', '/diario');
    Route::post('pwa/token', [AutenticacaoController::class, 'tokenPwa'])->name('pwa.token');

    Route::prefix('gestao')->name('gestao.')->group(function () {
        Route::resource('escolas', EscolaController::class)->except('show');
        Route::resource('disciplinas', DisciplinaController::class)->except('show');
        Route::resource('usuarios', UsuarioController::class)->except('show');
        Route::resource('alunos', AlunoController::class)->except('show');
        Route::resource('turmas', TurmaController::class);
        Route::post('turmas/{turma}/matriculas', [TurmaController::class, 'matricular'])->name('turmas.matricular');
        Route::patch('matriculas/{matricula}', [TurmaController::class, 'alterarMatricula'])->name('matriculas.update');
        Route::post('turmas/{turma}/alocacoes', [TurmaController::class, 'vincular'])->name('turmas.vincular');
        Route::delete('alocacoes/{alocacao}', [TurmaController::class, 'desvincular'])->name('alocacoes.destroy');
        Route::get('diario/{alocacao}', DiarioController::class)->name('diario.show');
        Route::get('conflitos', [ConflitoController::class, 'index'])->name('conflitos.index');
        Route::post('conflitos/{conflito}/resolver', [ConflitoController::class, 'resolver'])->name('conflitos.resolver');
        Route::get('auditoria', AuditoriaController::class)->name('auditoria.index');
    });
});
