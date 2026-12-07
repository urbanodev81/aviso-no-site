<?php

namespace UrbanoDev\AvisoNoSite\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use UrbanoDev\AvisoNoSite\Http\ArquivoDoPainel;
use UrbanoDev\AvisoNoSite\Tests\TestCase;

/** D2: o componente Blade e a rota que serve o painel em JS puro. */
class SiteBladeTest extends TestCase
{
    public function test_sem_aviso_no_ar_o_componente_nao_imprime_nada(): void
    {
        $html = Blade::render('<x-aviso-no-site::painel site="wj" escopo="aurora" />');

        $this->assertSame('', trim($html), 'site sem aviso não carrega nem CSS nem JS');
    }

    public function test_com_aviso_imprime_os_dados_e_o_modulo(): void
    {
        $this->aviso('aurora', ['titulo' => 'Recesso </script><script>alert(1)</script>']);

        $html = Blade::render('<x-aviso-no-site::painel site="wj" escopo="aurora" cor="#C7373C" nome="Oficina &quot;WJ&quot;" />');

        $this->assertStringContainsString('<script type="application/json" id="aviso-no-site-dados">', $html);
        $this->assertStringContainsString('type="module" src="/_aviso-no-site/painel.js?v=', $html);
        $this->assertStringContainsString('href="/_aviso-no-site/painel.css?v=', $html);
        $this->assertStringContainsString('data-site="wj"', $html);
        $this->assertStringContainsString('data-cor="#C7373C"', $html);
        $this->assertStringNotContainsString('</script><script>alert', $html, 'o JSON não fecha a tag');

        preg_match('#<script type="application/json" id="aviso-no-site-dados">(.*?)</script>#s', $html, $m);
        $dados = json_decode($m[1], true);
        $this->assertSame('Recesso </script><script>alert(1)</script>', $dados[0]['titulo']);
    }

    public function test_so_os_avisos_do_proprio_site(): void
    {
        $this->aviso('garden', ['titulo' => 'Da Garden']);

        $this->assertSame('', trim(Blade::render('<x-aviso-no-site::painel site="aurora" escopo="aurora" />')));
    }

    public function test_rota_serve_os_arquivos_da_lista_com_o_tipo_certo(): void
    {
        $this->get('/_aviso-no-site/painel.js?v=1')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/javascript; charset=utf-8')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/_aviso-no-site/regra.js')->assertOk();
        $this->get('/_aviso-no-site/cor.js')->assertOk();
        $this->get('/_aviso-no-site/painel.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8');
        $this->get('/_aviso-no-site/artes/natal.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

        $resposta = $this->get('/_aviso-no-site/painel.js?v=abc');
        $this->assertStringContainsString('max-age=31536000', $resposta->headers->get('Cache-Control'));
    }

    public function test_rota_recusa_o_que_nao_esta_na_lista(): void
    {
        $this->get('/_aviso-no-site/PainelDeAvisos.vue')->assertNotFound();
        $this->get('/_aviso-no-site/outro.js')->assertNotFound();
        $this->get('/_aviso-no-site/..%2F..%2Fcomposer.json')->assertNotFound();
        $this->get('/_aviso-no-site/artes/../../../composer.js')->assertNotFound();
    }

    public function test_todo_arquivo_da_lista_existe(): void
    {
        foreach (array_keys(ArquivoDoPainel::ARQUIVOS) as $arquivo) {
            $this->assertFileExists(ArquivoDoPainel::caminho($arquivo));
        }
    }
}
