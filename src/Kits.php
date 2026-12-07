<?php

namespace UrbanoDev\AvisoNoSite;

/**
 * O kit de datas: arte nossa (SVG em resources/js/artes) com a marca do
 * cliente por cima, e título e texto sugeridos. É adicional pago no USI
 * (`pode_usar_kit`); sem ele o cliente vê só a amostra.
 */
final class Kits
{
    /** @return array<string, array{nome: string, arte: string, descricao_da_arte: string, titulo: string, texto: string}> */
    public static function todos(): array
    {
        return (array) config('aviso-no-site.kits', []);
    }

    public static function existe(?string $slug): bool
    {
        return $slug !== null && array_key_exists($slug, self::todos());
    }

    /** @return ?array{nome: string, arte: string, descricao_da_arte: string, titulo: string, texto: string} */
    public static function kit(?string $slug): ?array
    {
        return self::existe($slug) ? self::todos()[$slug] : null;
    }

    public static function podeUsar(?string $escopo): bool
    {
        $classe = config('aviso-no-site.pode_usar_kit');

        return $classe === null || (bool) app($classe)($escopo);
    }

    /**
     * Para a tela do painel: o catálogo com a sugestão de texto.
     *
     * @return list<array{slug: string, nome: string, arte: string, descricao_da_arte: string, titulo: string, texto: string}>
     */
    public static function paraOPainel(): array
    {
        $lista = [];
        foreach (self::todos() as $slug => $kit) {
            $lista[] = ['slug' => $slug] + $kit;
        }

        return $lista;
    }
}
