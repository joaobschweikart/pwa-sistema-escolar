<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Simplificação: o sistema passa a ter um único perfil, o gestor da escola, que também registra o diário
 * (inclusive offline). Saem os papéis "admin" e "professor":
 *  - usuários existentes viram gestores (sem escola: recebem a primeira escola);
 *  - a alocação deixa de ter professor e vira "disciplina da turma" (turma + disciplina);
 *  - o conflito de nota guarda o usuário que propôs o valor (usuario_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        $primeiraEscola = DB::table('escolas')->min('id');
        if ($primeiraEscola !== null) {
            DB::table('users')->whereNull('escola_id')->update(['escola_id' => $primeiraEscola]);
        }
        DB::table('users')->where('papel', '!=', 'gestor')->update(['papel' => 'gestor']);

        Schema::table('alocacoes', function (Blueprint $table) {
            $table->dropForeign(['professor_id']);
            $table->dropIndex(['professor_id']);
            $table->dropColumn('professor_id');
        });

        Schema::table('conflitos_nota', function (Blueprint $table) {
            $table->renameColumn('professor_id', 'usuario_id');
        });
    }

    public function down(): void
    {
        Schema::table('conflitos_nota', function (Blueprint $table) {
            $table->renameColumn('usuario_id', 'professor_id');
        });

        Schema::table('alocacoes', function (Blueprint $table) {
            $table->foreignId('professor_id')->nullable()->constrained('users')->restrictOnDelete();
        });
    }
};
