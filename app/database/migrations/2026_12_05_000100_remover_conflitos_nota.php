<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A fila de conflitos de nota foi retirada: alterações concorrentes de nota passam a seguir
 * last-write-wins, como aula e frequência (toda alteração continua na auditoria de notas).
 * Resultados antigos de sincronização com status "conflito" viram "descartada".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('sync_operacoes')->where('status', 'conflito')->update([
            'status' => 'descartada',
            'resultado' => DB::raw("json_set(resultado, '$.status', 'descartada')"),
        ]);
        Schema::dropIfExists('conflitos_nota');
    }

    public function down(): void
    {
        Schema::create('conflitos_nota', function (Blueprint $table) {
            $table->id();
            $table->uuid('operacao_uuid')->unique();
            $table->foreignId('avaliacao_id')->constrained('avaliacoes')->cascadeOnDelete();
            $table->foreignId('matricula_id')->constrained('matriculas')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->decimal('valor_servidor', 4, 2);
            $table->decimal('valor_proposto', 4, 2);
            $table->unsignedInteger('versao_base');
            $table->unsignedInteger('versao_servidor');
            $table->dateTime('proposto_em', 3);
            $table->string('status', 20)->default('pendente')->index();
            $table->string('resolucao', 30)->nullable();
            $table->foreignId('resolvido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolvido_em')->nullable();
            $table->timestamps();
        });
    }
};
