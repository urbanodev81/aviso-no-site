<?php

namespace UrbanoDev\AvisoNoSite;

/** Quando o aviso volta para quem o fechou (o "não mostrar mais" vence as três). */
enum Frequencia: string
{
    /** Em toda visita (cada sessão do navegador). */
    case Sempre = 'sempre';
    /** Fechou, volta depois de `intervalo_horas`. */
    case Intervalo = 'intervalo';
    /** Uma vez por navegador (volta só se o texto mudar). */
    case UmaVez = 'uma_vez';

    public function rotulo(): string
    {
        return match ($this) {
            self::Sempre => 'Em toda visita',
            self::Intervalo => 'Fechou, volta depois de algumas horas',
            self::UmaVez => 'Uma vez só',
        };
    }
}
