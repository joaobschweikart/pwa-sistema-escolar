<?php

declare(strict_types=1);

namespace App\Http\Policies;

use App\Infrastructure\Persistence\Models\User;

/**
 * O gestor gerencia os usuários (outros gestores) da sua escola.
 */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, User $alvo): bool
    {
        return $alvo->escola_id !== null && $alvo->escola_id === $user->escola_id;
    }

    public function delete(User $user, User $alvo): bool
    {
        return $user->id !== $alvo->id && $this->update($user, $alvo);
    }
}
