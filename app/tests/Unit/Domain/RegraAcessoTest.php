<?php

use App\Domain\Acesso\RegraAcesso;
use App\Domain\Shared\Papel;

$regra = new RegraAcesso;

it('gestor registra o diário somente das turmas da própria escola', function () use ($regra) {
    expect($regra->podeRegistrarDiario(1, 1))->toBeTrue()
        ->and($regra->podeRegistrarDiario(1, 2))->toBeFalse()
        ->and($regra->podeRegistrarDiario(null, 1))->toBeFalse()
        ->and($regra->podeRegistrarDiario(1, null))->toBeFalse();
});

it('gestor só gere a própria escola', function () use ($regra) {
    expect($regra->podeGerirEscola(1, 1))->toBeTrue()
        ->and($regra->podeGerirEscola(1, 2))->toBeFalse()
        ->and($regra->podeGerirEscola(null, 2))->toBeFalse();
});

it('o sistema tem um único perfil: gestor', function () {
    expect(Papel::cases())->toBe([Papel::Gestor])
        ->and(Papel::Gestor->rotulo())->toBe('Gestor Escolar');
});
