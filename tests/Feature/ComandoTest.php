<?php

namespace UrbanoDev\AvisoNoSite\Tests\Feature;

use UrbanoDev\AvisoNoSite\Models\AvisoNoSite;
use UrbanoDev\AvisoNoSite\Tests\TestCase;

class ComandoTest extends TestCase
{
    public function test_sem_executar_so_simula(): void
    {
        $this->artisan('aviso-no-site:gravar', ['--escopo' => 'aurora', '--titulo' => 'Recesso', '--texto' => 'Fechados.'])
            ->expectsOutputToContain('Simulação')
            ->assertSuccessful();

        $this->assertSame(0, AvisoNoSite::semEscopo()->count());
    }

    public function test_cria_altera_desliga_e_lista(): void
    {
        $this->artisan('aviso-no-site:gravar', [
            '--escopo' => 'aurora', '--titulo' => 'Recesso', '--texto' => 'Fechados de 20/12 a 05/01.',
            '--inicio' => '2026-12-15 00:00', '--fim' => '2027-01-06 00:00', '--ativo' => true,
            '--da-urbano' => true, '--executar' => true,
        ])->assertSuccessful();

        $aviso = AvisoNoSite::doCliente('aurora')->sole();
        $this->assertTrue($aviso->ativo);
        $this->assertSame('socrates', $aviso->origem->value);
        $this->assertSame('2026-12-15 03:00', $aviso->inicio->format('Y-m-d H:i'));

        $this->artisan('aviso-no-site:gravar', ['--escopo' => 'aurora', '--aviso' => $aviso->uuid, '--desligar' => true, '--executar' => true])
            ->assertSuccessful();
        $aviso->refresh();
        $this->assertFalse($aviso->ativo);
        $this->assertSame(1, $aviso->versao, 'desligar não muda a versão');
        $this->assertSame('2026-12-15 03:00', $aviso->inicio->format('Y-m-d H:i'), 'o período se mantém ao alterar');

        $this->artisan('aviso-no-site:gravar', ['--escopo' => 'aurora', '--listar' => true])
            ->expectsOutputToContain('desligado')
            ->assertSuccessful();
    }

    public function test_aviso_de_outro_site_nao_e_encontrado(): void
    {
        $aviso = $this->aviso('garden');

        $this->artisan('aviso-no-site:gravar', ['--escopo' => 'aurora', '--aviso' => $aviso->uuid, '--desligar' => true, '--executar' => true])
            ->assertFailed();
    }
}
