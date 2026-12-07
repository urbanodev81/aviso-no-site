<?php

namespace UrbanoDev\AvisoNoSite;

use Illuminate\Database\Eloquent\Builder;
use UrbanoDev\AvisoNoSite\Excecoes\AvisoRecusado;
use UrbanoDev\Midia\Escopo as EscopoDaMidia;

/**
 * O cliente dono do aviso. A coluna e o resolvedor são os do `midia`; a
 * obrigatoriedade pode ser a daqui (`aviso-no-site.escopo.obrigatorio`).
 */
final class Escopo
{
    public const NOME_DO_FILTRO = 'aviso-no-site-escopo';

    public static function coluna(): string
    {
        return EscopoDaMidia::coluna();
    }

    public static function obrigatorio(): bool
    {
        return (bool) (config('aviso-no-site.escopo.obrigatorio') ?? EscopoDaMidia::obrigatorio());
    }

    public static function atual(): ?string
    {
        return EscopoDaMidia::atual();
    }

    /** O escopo dado, conferido; sem ele, num sistema que exige, recusa. */
    public static function conferir(?string $escopo): ?string
    {
        $escopo = $escopo === null ? null : trim($escopo);
        $escopo = $escopo === '' ? null : $escopo;

        if ($escopo === null && self::obrigatorio()) {
            throw new AvisoRecusado('Não foi possível identificar o site do aviso.');
        }

        if ($escopo !== null && mb_strlen($escopo) > 64) {
            throw new AvisoRecusado('Identificador de site inválido.');
        }

        return $escopo;
    }

    /** O filtro global: o cliente da requisição, ou nenhuma linha se ele é exigido e não há. */
    public static function filtrar(Builder $query): void
    {
        $escopo = self::atual();
        $coluna = $query->qualifyColumn(self::coluna());

        if ($escopo !== null) {
            $query->where($coluna, $escopo);
        } elseif (self::obrigatorio()) {
            $query->whereRaw('1 = 0');
        }
    }

    /** Filtro explícito por um cliente (nulo = os sem cliente, no site pequeno). */
    public static function de(Builder $query, ?string $escopo): Builder
    {
        $coluna = $query->qualifyColumn(self::coluna());

        return $escopo === null ? $query->whereNull($coluna) : $query->where($coluna, $escopo);
    }
}
