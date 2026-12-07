<?php

namespace UrbanoDev\AvisoNoSite\Tests\Feature;

use UrbanoDev\AvisoNoSite\AvisosNoAr;
use UrbanoDev\AvisoNoSite\Models\AvisoNoSite;
use UrbanoDev\AvisoNoSite\Origem;
use UrbanoDev\AvisoNoSite\Tests\Fixtures\KitLiberado;
use UrbanoDev\AvisoNoSite\Tests\TestCase;

class NoSiteTest extends TestCase
{
    public function test_entrega_so_os_no_ar_do_site_na_ordem_de_prioridade(): void
    {
        $this->aviso('aurora', ['titulo' => 'Baixa', 'prioridade' => 1]);
        $this->aviso('aurora', ['titulo' => 'Alta', 'prioridade' => 9, 'botao_rotulo' => 'Contato', 'botao_link' => '/contato']);
        $this->aviso('aurora', ['titulo' => 'Desligado', 'ativo' => false]);
        $this->aviso('garden', ['titulo' => 'De outro site']);

        $avisos = AvisosNoAr::paraOSite('aurora');

        $this->assertSame(['Alta', 'Baixa'], array_column($avisos, 'titulo'));
        $this->assertSame(['rotulo' => 'Contato', 'link' => '/contato'], $avisos[0]['botao']);
        $this->assertNull($avisos[1]['botao']);
        $this->assertSame(
            ['id', 'versao', 'titulo', 'texto', 'botao', 'imagem', 'kit', 'frequencia', 'intervalo_horas', 'atualizado_em'],
            array_keys($avisos[0]),
            'nada além do que o painel do visitante precisa',
        );
    }

    public function test_kit_sem_adicional_sai_sem_a_arte_mas_o_nosso_sai_com(): void
    {
        KitLiberado::$clientes = ['aurora'];
        $this->aviso('aurora', ['kit' => 'natal']);
        $this->aviso('garden', ['kit' => 'ano-novo'], null, Origem::Socrates);

        $this->assertSame('natal', AvisosNoAr::paraOSite('aurora')[0]['kit']['slug']);

        KitLiberado::$clientes = [];
        $this->assertNull(AvisosNoAr::paraOSite('aurora')[0]['kit'], 'adicional vencido: o recado fica, a arte sai');
        $this->assertSame('ano-novo', AvisosNoAr::paraOSite('garden')[0]['kit']['slug'], 'o gravado por nós sai com a arte');
    }

    public function test_imagem_de_outro_cliente_nunca_sai(): void
    {
        $aviso = $this->aviso('aurora', ['imagem_alt' => 'Vitrine'], $this->pngUpload());
        $this->assertNotNull(AvisosNoAr::paraOSite('aurora')[0]['imagem']['url']);

        // Alguém aponta o aviso da Garden para a imagem da Aurora, direto no banco.
        $outro = $this->aviso('garden');
        AvisoNoSite::semEscopo()->whereKey($outro->id)->update(['imagem_midia_id' => $aviso->imagem_midia_id, 'imagem_alt' => 'x']);

        $this->assertNull(AvisosNoAr::paraOSite('garden')[0]['imagem']);
    }
}
