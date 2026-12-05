<?php

declare(strict_types=1);

namespace App\Domain\Sincronizacao;

enum StatusOperacao: string
{
    case Processando = 'processando';
    case Aplicada = 'aplicada';
    /** LWW: havia uma alteração mais recente no servidor; a operação foi descartada. */
    case Descartada = 'descartada';
    case Rejeitada = 'rejeitada';
}
