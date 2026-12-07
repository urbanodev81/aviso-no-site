<?php

namespace UrbanoDev\AvisoNoSite\Tests\Fixtures;

final class KitLiberado
{
    /** @var list<?string> */
    public static array $clientes = [];

    public function __invoke(?string $escopo): bool
    {
        return in_array($escopo, self::$clientes, true);
    }
}
