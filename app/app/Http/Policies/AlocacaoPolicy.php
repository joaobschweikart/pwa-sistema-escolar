<?php

declare(strict_types=1);

namespace App\Http\Policies;

use App\Domain\Acesso\RegraAcesso;
use App\Infrastructure\Persistence\Models\Alocacao;
use App\Infrastructure\Persistence\Models\User;

/**
 * Disciplina de uma turma (diário).
 */
final readonly class AlocacaoPolicy
{
    public function __construct(private RegraAcesso $regra) {}

    public function view(User $user, Alocacao $alocacao): bool
    {
        return $this->regra->podeRegistrarDiario($user->escola_id, $alocacao->turma->escola_id);
    }

    /** Registrar aula, frequência, avaliações e notas: o gestor da escola da turma. */
    public function registrarDiario(User $user, Alocacao $alocacao): bool
    {
        return $this->view($user, $alocacao);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, Alocacao $alocacao): bool
    {
        return $this->regra->podeGerirEscola($user->escola_id, $alocacao->turma->escola_id);
    }
}
