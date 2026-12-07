{{--
    O painel de avisos do visitante para sites Blade (D2 do ADR 0008).

    <x-aviso-no-site::painel site="wj" :cor="$corDaMarca" :logo="$urlDoLogo" :nome="$nome" />

    Sem aviso no ar não imprime nada: zero peso na página. Com aviso, os dados
    vão num <script type="application/json"> (não executa, cabe na CSP) e o
    painel é um módulo do próprio site, servido pela rota do pacote.

    `escopo`: o cliente dono do site. Nos sites pequenos é nulo (um site só).
    `avisos`: passe a lista pronta para não consultar de novo (testes, cache).
--}}
@props([
    'site',
    'escopo' => \UrbanoDev\AvisoNoSite\Escopo::atual(),
    'cor' => null,
    'logo' => null,
    'nome' => null,
    'avisos' => null,
])
@php
    $avisos ??= \UrbanoDev\AvisoNoSite\AvisosNoAr::paraOSite($escopo);
    $v = \UrbanoDev\AvisoNoSite\Http\ArquivoDoPainel::versao();
@endphp
@if (! empty($avisos))
<link rel="stylesheet" href="{{ route('aviso-no-site.arquivo', ['arquivo' => 'painel.css', 'v' => $v], false) }}">
<script type="application/json" id="aviso-no-site-dados">@json(array_values($avisos))</script>
<div id="aviso-no-site" hidden data-site="{{ $site }}" @if ($cor) data-cor="{{ $cor }}" @endif @if ($logo) data-logo="{{ $logo }}" @endif @if ($nome) data-nome="{{ $nome }}" @endif></div>
<script type="module" src="{{ route('aviso-no-site.arquivo', ['arquivo' => 'painel.js', 'v' => $v], false) }}"></script>
@endif
