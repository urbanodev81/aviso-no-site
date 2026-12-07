<?php

namespace UrbanoDev\AvisoNoSite\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use UrbanoDev\AvisoNoSite\Acoes\GravarAviso;
use UrbanoDev\AvisoNoSite\Excecoes\AvisoRecusado;
use UrbanoDev\AvisoNoSite\Models\AvisoNoSite;
use UrbanoDev\AvisoNoSite\Tests\Fixtures\KitLiberado;
use UrbanoDev\AvisoNoSite\Tests\TestCase;
use UrbanoDev\Midia\Escopo;
use UrbanoDev\Midia\Models\MidiaUso;

class AvisoTest extends TestCase
{
    public function test_o_filtro_de_escopo_nao_deixa_um_site_ver_o_aviso_do_outro(): void
    {
        $this->aviso('aurora', ['titulo' => 'Da Aurora']);
        $this->aviso('garden', ['titulo' => 'Da Garden']);

        Escopo::resolverCom(fn () => 'aurora');
        $this->assertSame(['Da Aurora'], AvisoNoSite::query()->pluck('titulo')->all());

        Escopo::resolverCom(fn () => null);
        $this->assertSame(0, AvisoNoSite::query()->count(), 'sem cliente num sistema que exige: nenhuma linha');
    }

    public function test_sem_cliente_num_sistema_que_exige_nada_e_gravado(): void
    {
        $this->expectException(AvisoRecusado::class);
        $this->aviso(null);
    }

    public function test_a_versao_sobe_so_quando_o_que_o_visitante_le_muda(): void
    {
        $aviso = $this->aviso('aurora');
        $this->assertSame(1, $aviso->versao);

        $gravar = app(GravarAviso::class);
        $base = ['titulo' => 'Recesso', 'texto' => 'Fechados de 20/12 a 05/01.', 'ativo' => true, 'frequencia' => 'intervalo'];

        $this->travarRelogio('2026-12-10 12:00');
        $aviso = $gravar($aviso, $base + ['prioridade' => 5, 'inicio' => '2026-12-15T00:00', 'frequencia' => 'sempre'], 'aurora');
        $this->assertSame(1, $aviso->versao, 'período, prioridade e frequência não trazem o aviso de volta');

        $this->travarRelogio('2026-12-11 09:30');
        $aviso = $gravar($aviso, ['texto' => 'Fechados de 22/12 a 05/01.'] + $base, 'aurora');
        $this->assertSame(2, $aviso->versao);
        $this->assertSame('2026-12-11 09:30', $aviso->atualizado_em->format('Y-m-d H:i'));
    }

    public function test_no_ar_respeita_ligado_e_periodo_no_fuso_de_brasilia(): void
    {
        // 15/12 00:00 em Brasília = 15/12 03:00 UTC.
        $this->aviso('aurora', ['inicio' => '2026-12-15T00:00', 'fim' => '2026-12-20T00:00']);
        $this->aviso('aurora', ['titulo' => 'Desligado', 'ativo' => false]);

        $no = fn (string $utc) => AvisoNoSite::doCliente('aurora')->noAr(CarbonImmutable::parse($utc, 'UTC'))->pluck('titulo')->all();

        $this->assertSame([], $no('2026-12-15 02:59'));
        $this->assertSame(['Recesso'], $no('2026-12-15 03:00'));
        $this->assertSame([], $no('2026-12-20 03:00'), 'o fim não está incluído');
    }

    public function test_fim_antes_do_inicio_e_link_perigoso_sao_recusados(): void
    {
        $erros = $this->errosAo(fn () => $this->aviso('aurora', ['inicio' => '2026-12-20T00:00', 'fim' => '2026-12-19T00:00']));
        $this->assertArrayHasKey('fim', $erros);

        $erros = $this->errosAo(fn () => $this->aviso('aurora', ['botao_rotulo' => 'Clique', 'botao_link' => 'javascript:alert(1)']));
        $this->assertArrayHasKey('botao_link', $erros);

        $erros = $this->errosAo(fn () => $this->aviso('aurora', ['botao_rotulo' => 'Clique', 'botao_link' => '//outro.site']));
        $this->assertArrayHasKey('botao_link', $erros);

        $ok = $this->aviso('aurora', ['botao_rotulo' => 'Fale conosco', 'botao_link' => '/contato']);
        $this->assertSame('/contato', $ok->botao_link);
    }

    public function test_imagem_exige_descricao_vira_webp_e_registra_o_uso(): void
    {
        $erros = $this->errosAo(fn () => $this->aviso('aurora', [], $this->pngUpload()));
        $this->assertArrayHasKey('imagem_alt', $erros);

        $aviso = $this->aviso('aurora', ['imagem_alt' => 'Árvore de Natal na vitrine'], $this->pngUpload());

        $midia = $aviso->imagem();
        $this->assertNotNull($midia);
        $this->assertSame('aurora', $midia->escopo());
        $this->assertSame('image/webp', $midia->mime);
        $this->assertSame(1, MidiaUso::query()->where('usuario_id', (string) $aviso->id)->where('campo', 'imagem')->count());

        // Trocar a imagem sobe a versão.
        $versao = $aviso->versao;
        $aviso = app(GravarAviso::class)($aviso, ['titulo' => 'Recesso', 'texto' => 'Fechados de 20/12 a 05/01.', 'imagem_alt' => 'Outra', 'frequencia' => 'intervalo'], 'aurora', $this->pngUpload(900, 600));
        $this->assertSame($versao + 1, $aviso->versao);
        $this->assertSame(1, MidiaUso::query()->where('usuario_id', (string) $aviso->id)->count(), 'a imagem antiga foi solta');
    }

    public function test_kit_so_com_o_adicional_e_tira_a_imagem(): void
    {
        $erros = $this->errosAo(fn () => $this->aviso('aurora', ['kit' => 'natal']));
        $this->assertArrayHasKey('kit', $erros);

        KitLiberado::$clientes = ['aurora'];
        $aviso = $this->aviso('aurora', ['imagem_alt' => 'Foto'], $this->pngUpload());
        $aviso = app(GravarAviso::class)($aviso, ['titulo' => 'Feliz Natal', 'texto' => 'Boas festas.', 'kit' => 'natal', 'frequencia' => 'uma_vez'], 'aurora');

        $this->assertSame('natal', $aviso->kit);
        $this->assertNull($aviso->imagem_midia_id);
        $this->assertNull($aviso->imagem_alt);
        $this->assertSame(0, MidiaUso::query()->where('usuario_id', (string) $aviso->id)->count());
    }

    private function travarRelogio(string $quando): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse($quando, 'UTC'));
        Carbon::setTestNow(Carbon::parse($quando, 'UTC'));
    }

    /** @return array<string, list<string>> */
    private function errosAo(callable $fazer): array
    {
        try {
            $fazer();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('Esperava ValidationException.');
    }
}
