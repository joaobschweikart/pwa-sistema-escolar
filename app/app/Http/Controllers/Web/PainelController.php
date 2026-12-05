<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Infrastructure\Persistence\Models\Aluno;
use App\Infrastructure\Persistence\Models\AuditoriaNota;
use App\Infrastructure\Persistence\Models\Aula;
use App\Infrastructure\Persistence\Models\ConflitoNota;
use App\Infrastructure\Persistence\Models\Disciplina;
use App\Infrastructure\Persistence\Models\Turma;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PainelController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $usuario */
        $usuario = $request->user();

        $daEscola = fn (Builder $q) => $q->where('escola_id', $usuario->escola_id);
        $daTurmaDaEscola = fn (Builder $q) => $q->whereHas('alocacao.turma', fn (Builder $t) => $t->where('escola_id', $usuario->escola_id));

        return view('painel', [
            'indicadores' => [
                ['rotulo' => 'Turmas', 'valor' => $daEscola(Turma::query())->count(), 'rota' => route('gestao.turmas.index')],
                ['rotulo' => 'Alunos', 'valor' => $daEscola(Aluno::query())->count(), 'rota' => route('gestao.alunos.index')],
                ['rotulo' => 'Disciplinas', 'valor' => Disciplina::query()->count(), 'rota' => route('gestao.disciplinas.index')],
                ['rotulo' => 'Aulas registradas', 'valor' => $daTurmaDaEscola(Aula::query())->count(), 'rota' => route('diario.app')],
            ],
            'conflitosPendentes' => ConflitoNota::query()->visiveisPara($usuario)->where('status', 'pendente')->count(),
            'auditoria' => AuditoriaNota::query()
                ->whereHas('avaliacao.alocacao.turma', fn (Builder $t) => $t->where('escola_id', $usuario->escola_id))
                ->with(['usuario', 'avaliacao.alocacao.turma', 'matricula.aluno'])
                ->orderByDesc('ocorrido_em')
                ->limit(6)
                ->get(),
        ]);
    }
}
