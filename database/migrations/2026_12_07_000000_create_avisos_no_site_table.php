<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A mesma coluna do `midias`: a imagem e o aviso falam do mesmo cliente.
        $escopo = config('midia.escopo.coluna', 'escopo');

        Schema::create('avisos_no_site', function (Blueprint $table) use ($escopo) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string($escopo, 64)->nullable();

            $table->string('titulo', 120);
            $table->text('texto');
            $table->string('botao_rotulo', 60)->nullable();
            $table->string('botao_link', 500)->nullable();

            // Imagem enviada (Midia pública) OU arte do kit de datas, nunca as duas.
            $table->foreignId('imagem_midia_id')->nullable()->constrained('midias')->nullOnDelete();
            $table->string('imagem_alt', 300)->nullable();
            $table->string('kit', 40)->nullable();

            $table->boolean('ativo')->default(false);
            // UTC no banco; o painel escreve no fuso de `aviso-no-site.fuso`.
            $table->timestamp('inicio')->nullable();
            $table->timestamp('fim')->nullable();
            $table->string('frequencia', 20)->default('intervalo');
            $table->unsignedSmallInteger('intervalo_horas')->default(24);
            $table->smallInteger('prioridade')->default(0);

            // Sobem juntos, só quando o que o visitante lê muda (ADR 0008 §4).
            $table->unsignedInteger('versao')->default(1);
            $table->timestamp('atualizado_em')->nullable();

            $table->string('origem', 20)->default('cliente');
            $table->string('autor_id', 36)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index([$escopo, 'ativo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_no_site');
    }
};
