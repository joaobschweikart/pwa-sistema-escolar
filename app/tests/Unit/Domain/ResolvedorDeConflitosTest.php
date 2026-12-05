<?php

use App\Domain\Avaliacao\Nota;
use App\Domain\Sincronizacao\Decisao;
use App\Domain\Sincronizacao\ResolvedorDeConflitos;

$r = new ResolvedorDeConflitos;
$t = fn (string $hora) => new DateTimeImmutable("2026-11-20 {$hora}");

it('aplica quando não houve alteração concorrente', function () use ($r, $t) {
    expect($r->ultimaEscritaVence(3, 3, $t('08:00'), $t('09:00')))->toBe(Decisao::Aplicar);
});

it('LWW: com alteração concorrente, vence a escrita mais recente no dispositivo', function () use ($r, $t) {
    expect($r->ultimaEscritaVence(1, 2, $t('10:00'), $t('09:00')))->toBe(Decisao::Aplicar)
        ->and($r->ultimaEscritaVence(1, 2, $t('08:00'), $t('09:00')))->toBe(Decisao::Descartar);
});

it('nota: sem alteração concorrente aplica', function () use ($r, $t) {
    expect($r->nota(2, 2, new Nota(5), new Nota(7), $t('08:00'), $t('09:00')))->toBe(Decisao::Aplicar);
});

it('nota: com alteração concorrente, vence a mais recente (last-write-wins)', function () use ($r, $t) {
    expect($r->nota(1, 2, new Nota(5), new Nota(7), $t('10:00'), $t('09:00')))->toBe(Decisao::Aplicar)
        ->and($r->nota(1, 2, new Nota(5), new Nota(7), $t('08:00'), $t('09:00')))->toBe(Decisao::Descartar);
});

it('nota: mesmo valor não altera nada', function () use ($r, $t) {
    expect($r->nota(1, 4, new Nota(7.5), new Nota(7.5), $t('08:00'), $t('09:00')))->toBe(Decisao::SemAlteracao);
});
