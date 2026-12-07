<?php

namespace UrbanoDev\AvisoNoSite\Http;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serve os arquivos do painel em JS puro direto da pasta do pacote, para os
 * sites que não passam por build (D2). Rota em vez de `vendor:publish`: não há
 * passo de deploy para esquecer, e o arquivo servido é sempre o da versão
 * pinada no composer.
 *
 * Lista fechada: nada fora dela sai, nem com `..`.
 */
final class ArquivoDoPainel
{
    public const ARQUIVOS = [
        'painel.js' => 'text/javascript; charset=utf-8',
        'regra.js' => 'text/javascript; charset=utf-8',
        'cor.js' => 'text/javascript; charset=utf-8',
        'painel.css' => 'text/css; charset=utf-8',
        'artes/natal.svg' => 'image/svg+xml',
        'artes/ano-novo.svg' => 'image/svg+xml',
    ];

    public static function caminho(string $arquivo): string
    {
        return dirname(__DIR__, 2).'/resources/js/'.$arquivo;
    }

    /** Para o `?v=` do componente: muda quando o pacote muda. */
    public static function versao(): string
    {
        $mtime = 0;
        foreach (array_keys(self::ARQUIVOS) as $arquivo) {
            $mtime = max($mtime, (int) @filemtime(self::caminho($arquivo)));
        }

        return substr(md5((string) $mtime), 0, 10);
    }

    public function __invoke(string $arquivo): BinaryFileResponse
    {
        abort_unless(isset(self::ARQUIVOS[$arquivo]), 404);

        $resposta = new BinaryFileResponse(self::caminho($arquivo), 200, [
            'Content-Type' => self::ARQUIVOS[$arquivo],
            'X-Content-Type-Options' => 'nosniff',
        ], true, null, false, true);

        // Com `?v=` o endereço muda a cada versão: pode guardar por um ano.
        $resposta->setPublic();
        $resposta->setMaxAge(request()->has('v') ? 31536000 : 3600);

        return $resposta;
    }
}
