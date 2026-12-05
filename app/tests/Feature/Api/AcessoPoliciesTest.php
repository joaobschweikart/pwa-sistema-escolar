<?php

use App\Infrastructure\Persistence\Models\Aula;
use App\Infrastructure\Persistence\Models\Nota;
use Illuminate\Support\Str;
use Tests\Support\Cenario;

it('gestor NÃO acessa turma de outra escola (API)', function () {
    $minha = Cenario::criar();
    $alheia = Cenario::criar();
    comoApi($minha->gestor);

    $this->getJson("/api/v1/turmas/{$alheia->turma->id}")->assertForbidden();
    $this->getJson("/api/v1/turmas/{$alheia->turma->id}/alunos")->assertForbidden();
    $this->getJson("/api/v1/alocacoes/{$alheia->alocacao->id}")->assertForbidden();
    $this->getJson("/api/v1/alocacoes/{$alheia->alocacao->id}/aulas")->assertForbidden();
    $this->getJson("/api/v1/alocacoes/{$alheia->alocacao->id}/boletim")->assertForbidden();
    $this->getJson("/api/v1/avaliacoes/{$alheia->avaliacao->id}/notas")->assertForbidden();
    $this->postJson("/api/v1/alocacoes/{$alheia->alocacao->id}/aulas", ['data' => '2026-11-20', 'conteudo' => 'X'])->assertForbidden();
    $this->postJson("/api/v1/alocacoes/{$alheia->alocacao->id}/avaliacoes", ['titulo' => 'X', 'data' => '2026-11-20', 'periodo' => 1, 'peso' => 1])->assertForbidden();
    $this->putJson("/api/v1/avaliacoes/{$alheia->avaliacao->id}/notas", ['notas' => [['matricula_id' => $alheia->matriculas[0]->id, 'valor' => 10]]])->assertForbidden();
    $this->getJson("/api/v1/escolas/{$alheia->escola->id}")->assertForbidden();

    $this->getJson("/api/v1/turmas/{$minha->turma->id}")->assertOk();
    $this->getJson("/api/v1/alocacoes/{$minha->alocacao->id}/boletim")->assertOk();
    expect(Nota::query()->count())->toBe(0);
});

it('gestor NÃO lança diário de outra escola via sincronização', function () {
    $minha = Cenario::criar();
    $alheia = Cenario::criar();
    comoApi($minha->gestor);

    $this->postJson('/api/v1/sync', ['operacoes' => [
        operacao('aula.registrar', ['aula_id' => (string) Str::uuid(), 'alocacao_id' => $alheia->alocacao->id, 'data' => '2026-11-20', 'conteudo' => 'Invasão']),
        operacao('nota.lancar', ['avaliacao_id' => $alheia->avaliacao->id, 'matricula_id' => $alheia->matriculas[0]->id, 'valor' => 10]),
        operacao('nota.lancar', ['avaliacao_id' => $minha->avaliacao->id, 'matricula_id' => $alheia->matriculas[0]->id, 'valor' => 10]),
    ]])
        ->assertOk()
        ->assertJsonPath('resultados.0.status', 'rejeitada')
        ->assertJsonPath('resultados.1.status', 'rejeitada')
        ->assertJsonPath('resultados.2.status', 'rejeitada')
        ->assertJsonPath('resumo.rejeitadas', 3);

    expect(Aula::query()->count())->toBe(0)->and(Nota::query()->count())->toBe(0);
});

it('listas e dados offline mostram todas as turmas da escola e nenhuma de outra', function () {
    $minha = Cenario::criar();
    $mesmaEscola = Cenario::criar(escola: $minha->escola);
    Cenario::criar();
    comoApi($minha->gestor);

    $this->getJson('/api/v1/escolas')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/turmas')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/alocacoes')->assertOk()->assertJsonCount(2, 'data');
    $ids = collect($this->getJson('/api/v1/offline/dados')->assertOk()->assertJsonCount(2, 'alocacoes')->json('alocacoes'))->pluck('id');
    expect($ids->all())->toEqualCanonicalizing([$minha->alocacao->id, $mesmaEscola->alocacao->id]);
});

it('qualquer gestor da escola registra o diário de qualquer turma dela', function () {
    $c = Cenario::criar();
    comoApi($c->gestor);

    $this->postJson("/api/v1/alocacoes/{$c->alocacao->id}/aulas", ['data' => '2026-11-20', 'conteudo' => 'Frações'])->assertCreated();
    expect(Aula::query()->count())->toBe(1);
});

it('ninguém cadastra escolas (perfil único de gestor)', function () {
    $c = Cenario::criar();
    comoApi($c->gestor);

    $this->postJson('/api/v1/escolas', ['municipio_id' => $c->escola->municipio_id, 'nome' => 'EMEF Nova'])->assertForbidden();
});

it('gestor NÃO acessa turma, diário nem conflitos de outra escola (web)', function () {
    $minha = Cenario::criar();
    $alheia = Cenario::criar();

    $this->actingAs($minha->gestor)->get("/gestao/turmas/{$alheia->turma->id}")->assertForbidden();
    $this->get("/gestao/diario/{$alheia->alocacao->id}")->assertForbidden();
    $this->get("/gestao/turmas/{$minha->turma->id}")->assertOk();
});
