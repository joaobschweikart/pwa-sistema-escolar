<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\Acesso\Contracts\VinculoRepository;
use App\Domain\Acesso\RegraAcesso;
use App\Domain\Shared\Exceptions\AcessoNegado;
use App\Domain\Shared\Exceptions\RegistroNaoEncontrado;

/**
 * Garante que só o gestor da escola da turma registra o diário dela.
 */
final readonly class VerificaVinculo
{
    public function __construct(
        private VinculoRepository $vinculos,
        private RegraAcesso $regra,
    ) {}

    public function garantirRegistroDiario(ContextoUsuario $usuario, int $alocacaoId): void
    {
        $escola = $this->vinculos->escolaDaAlocacao($alocacaoId);

        if ($escola === null) {
            throw new RegistroNaoEncontrado('Turma/disciplina não encontrada.');
        }

        if (! $this->regra->podeRegistrarDiario($usuario->escolaId, $escola)) {
            throw new AcessoNegado('Esta turma não pertence à sua escola.');
        }
    }
}
