<?php

use App\Infrastructure\Persistence\Models\Disciplina;
use App\Infrastructure\Persistence\Models\User;
use Tests\Support\Cenario;

it('faz login e abre o painel; o diário é o app shell offline', function () {
    $c = Cenario::criar();

    $this->post('/login', ['email' => $c->gestor->email, 'password' => 'password'])->assertRedirect('/painel');
    $this->get('/painel')->assertOk()->assertSee('Aulas registradas');
    $this->get('/diario')->assertOk()->assertHeader('X-DEM-Shell', '1')->assertSee('diario(', false);
    $this->get('/professor')->assertRedirect('/diario');
});

it('recusa login inválido e de usuário inativo', function () {
    $u = User::factory()->create(['ativo' => false]);

    $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('emite token da PWA para o diário e revoga no logout', function () {
    $c = Cenario::criar();

    $this->actingAs($c->colega)->postJson('/pwa/token')->assertOk()->assertJsonStructure(['token', 'expira_em']);
    expect($c->colega->tokens()->count())->toBe(1);

    $this->post('/logout')->assertRedirect('/login');
    expect($c->colega->tokens()->count())->toBe(0);
    $this->assertGuest();
});

it('não oferece recuperação de senha por e-mail (redefinição é feita pelo gestor)', function () {
    $this->get('/login')->assertOk()->assertDontSee('esqueci-senha');
    $this->get('/esqueci-senha')->assertNotFound();
});

it('não tem mais a fila de conflitos de nota', function () {
    $c = Cenario::criar();
    $this->actingAs($c->gestor)->get('/gestao/conflitos')->assertNotFound();
    $this->get('/painel')->assertOk()->assertDontSee('Conflitos');
});

it('renderiza as telas para o gestor', function (string $url) {
    $c = Cenario::criar();
    $this->actingAs($c->gestor)->get($url)->assertOk();
})->with(['/painel', '/diario', '/gestao/escolas', '/gestao/disciplinas', '/gestao/disciplinas/create', '/gestao/usuarios', '/gestao/usuarios/create', '/gestao/turmas', '/gestao/turmas/create', '/gestao/alunos', '/gestao/auditoria']);

it('gestor gerencia turma, matrícula e disciplinas da própria escola', function () {
    $c = Cenario::criar(1);
    $this->actingAs($c->gestor);

    $this->get("/gestao/turmas/{$c->turma->id}")->assertOk()->assertSee($c->turma->nome);
    $this->get("/gestao/diario/{$c->alocacao->id}")->assertOk()->assertSee('Boletim');
    $this->post('/gestao/turmas', ['nome' => '9º ano C', 'serie' => '9º ano', 'turno' => 'vespertino', 'ano_letivo' => 2026])->assertRedirect();
    $this->assertDatabaseHas('turmas', ['nome' => '9º ano C', 'escola_id' => $c->escola->id]);

    $disciplina = Disciplina::factory()->create();
    $this->post("/gestao/turmas/{$c->turma->id}/alocacoes", ['disciplina_id' => $disciplina->id])->assertRedirect();
    $this->assertDatabaseHas('alocacoes', ['turma_id' => $c->turma->id, 'disciplina_id' => $disciplina->id]);

    $this->get('/gestao/escolas/create')->assertForbidden();
});

it('gestor cadastra outros gestores somente na própria escola', function () {
    $c = Cenario::criar();
    $outra = Cenario::criar();

    $this->actingAs($c->gestor)->post('/gestao/usuarios', [
        'name' => 'Novo Gestor', 'email' => 'novo@dem.local', 'papel' => 'admin', 'escola_id' => $outra->escola->id, 'password' => 'senha1234', 'ativo' => 1,
    ])->assertRedirect();

    $this->assertDatabaseHas('users', ['email' => 'novo@dem.local', 'escola_id' => $c->escola->id, 'papel' => 'gestor']);
    $this->get("/gestao/usuarios/{$outra->gestor->id}/edit")->assertForbidden();
    $this->get("/gestao/usuarios/{$c->colega->id}/edit")->assertOk();
});
