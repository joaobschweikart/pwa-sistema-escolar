<?php

declare(strict_types=1);

namespace App\Http\Policies;

use App\Domain\Acesso\RegraAcesso;
use App\Infrastructure\Persistence\Models\Turma;
use App\Infrastructure\Persistence\Models\User;

final readonly class TurmaPolicy
{
    public function __construct(private RegraAcesso $regra) {}

    public function viewAny(User $user): bool
    {
        return true;
    }

    /** O gestor vê as turmas da sua escola. */
    public function view(User $user, Turma $turma): bool
    {
        return $this->regra->podeGerirEscola($user->escola_id, $turma->escola_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Turma $turma): bool
    {
        return $this->regra->podeGerirEscola($user->escola_id, $turma->escola_id);
    }

    public function delete(User $user, Turma $turma): bool
    {
        return $this->update($user, $turma);
    }
}
