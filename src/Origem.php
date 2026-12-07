<?php

namespace UrbanoDev\AvisoNoSite;

/** Quem criou o aviso. O do Sócrates é um registro próprio: não apaga o do cliente. */
enum Origem: string
{
    case Cliente = 'cliente';
    case Socrates = 'socrates';
}
