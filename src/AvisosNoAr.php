<?php

namespace UrbanoDev\AvisoNoSite;

use Carbon\CarbonInterface;
use UrbanoDev\AvisoNoSite\Models\AvisoNoSite;

/**
 * O que o site entrega ao visitante: os avisos no ar agora, na ordem, só com o
 * que o painel do visitante precisa. Nada aqui identifica quem visita; a
 * escolha de fechar ou dispensar fica no navegador (ADR 0008 §5).
 */
final class AvisosNoAr
{
    /**
     * @return list<array{
     *     id: string, versao: int, titulo: string, texto: string,
     *     botao: ?array{rotulo: string, link: string},
     *     imagem: ?array{url: string, alt: string, largura: ?int, altura: ?int},
     *     kit: ?array{slug: string, arte: string, alt: string},
     *     frequencia: string, intervalo_horas: int, atualizado_em: string
     * }>
     */
    public static function paraOSite(?string $escopo, ?CarbonInterface $agora = null): array
    {
        $avisos = AvisoNoSite::doCliente($escopo)
            ->noAr($agora)
            ->naOrdem()
            ->with('midiaDaImagem')
            ->limit(10)
            ->get();

        if ($avisos->isEmpty()) {
            return [];
        }

        $podeUsarKit = null;

        return $avisos->map(function (AvisoNoSite $aviso) use ($escopo, &$podeUsarKit) {
            $kit = Kits::kit($aviso->kit);
            if ($kit !== null && $aviso->origem !== Origem::Socrates) {
                // Adicional vencido: o aviso continua, sem a arte.
                $podeUsarKit ??= Kits::podeUsar($escopo);
                $kit = $podeUsarKit ? $kit : null;
            }

            $midia = $aviso->imagem();

            return [
                'id' => $aviso->uuid,
                'versao' => $aviso->versao,
                'titulo' => $aviso->titulo,
                'texto' => $aviso->texto,
                'botao' => $aviso->botao_rotulo && $aviso->botao_link
                    ? ['rotulo' => $aviso->botao_rotulo, 'link' => $aviso->botao_link]
                    : null,
                'imagem' => $midia === null ? null : [
                    'url' => $midia->url(),
                    'alt' => (string) $aviso->imagem_alt,
                    'largura' => $midia->largura,
                    'altura' => $midia->altura,
                ],
                'kit' => $kit === null ? null : [
                    'slug' => (string) $aviso->kit,
                    'arte' => $kit['arte'],
                    'alt' => $kit['descricao_da_arte'],
                ],
                'frequencia' => $aviso->frequencia->value,
                'intervalo_horas' => $aviso->intervalo_horas,
                'atualizado_em' => ($aviso->atualizado_em ?? $aviso->updated_at)->toIso8601String(),
            ];
        })->values()->all();
    }
}
