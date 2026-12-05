<?php

declare(strict_types=1);

namespace App\Http\Policies;

use App\Infrastructure\Persistence\Models\Disciplina;
use App\Infrastructure\Persistence\Models\User;

/**
 * Disciplinas formam um catálogo comum da rede: qualquer gestor pode mantê-lo.
 */
final class DisciplinaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Disciplina $disciplina): bool
    {
        return true;
    }

    public function delete(User $user, Disciplina $disciplina): bool
    {
        return true;
    }
}
