<?php

declare(strict_types=1);

namespace App\Domain\Acesso;

/**
 * Políticas de acesso do domínio (independentes do framework). Há um único perfil, o gestor, e o acesso é
 * sempre restrito à escola dele: cadastros, diário e auditoria.
 */
final class RegraAcesso
{
    public function podeGerirEscola(?int $escolaDoUsuario, int $escola): bool
    {
        return $escolaDoUsuario !== null && $escolaDoUsuario === $escola;
    }

    /** Aula, frequência, avaliações e notas: qualquer gestor da escola da turma. */
    public function podeRegistrarDiario(?int $escolaDoUsuario, ?int $escolaDaAlocacao): bool
    {
        return $escolaDaAlocacao !== null && $this->podeGerirEscola($escolaDoUsuario, $escolaDaAlocacao);
    }
}
