<?php

declare(strict_types=1);

namespace App\Domain\Avaliacao;

enum OrigemAlteracao: string
{
    case Api = 'api';
    case Sincronizacao = 'sincronizacao';
    /** Legado: registros antigos da extinta tela de conflitos (a auditoria é imutável). */
    case ResolucaoConflito = 'resolucao_conflito';
}
