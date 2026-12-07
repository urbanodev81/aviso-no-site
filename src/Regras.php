<?php

namespace UrbanoDev\AvisoNoSite;

use Illuminate\Validation\Rule;

/**
 * A validação do aviso, uma só para o painel, o comando e o Sócrates.
 * Datas chegam no fuso de `aviso-no-site.fuso` (o `datetime-local` da tela,
 * "2026-12-20T18:00") ou em ISO com fuso.
 */
final class Regras
{
    /** http(s), mailto:, tel: ou caminho do próprio site ("/contato"). Nunca javascript:. */
    public const LINK = '/^(https?:\/\/[^\s<>"]+|mailto:[^\s<>"]+|tel:\+?[0-9 ()\-]+|\/(?!\/)[^\s<>"]*)$/i';

    /** @return array<string, mixed> */
    public static function regras(): array
    {
        $l = (array) config('aviso-no-site.limites');

        return [
            'titulo' => ['required', 'string', 'max:'.($l['titulo'] ?? 80)],
            'texto' => ['required', 'string', 'max:'.($l['texto'] ?? 600)],
            'botao_rotulo' => ['nullable', 'string', 'max:'.($l['botao_rotulo'] ?? 40), 'required_with:botao_link'],
            'botao_link' => ['nullable', 'string', 'max:500', 'regex:'.self::LINK, 'required_with:botao_rotulo'],
            'imagem_alt' => ['nullable', 'string', 'max:'.($l['imagem_alt'] ?? 200)],
            'kit' => ['nullable', 'string', Rule::in(array_keys(Kits::todos()))],
            'ativo' => ['boolean'],
            'inicio' => ['nullable', 'date'],
            'fim' => ['nullable', 'date'],
            'frequencia' => ['required', Rule::enum(Frequencia::class)],
            'intervalo_horas' => ['nullable', 'integer', 'min:1', 'max:'.($l['intervalo_horas_max'] ?? 720)],
            'prioridade' => ['nullable', 'integer', 'min:-100', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public static function mensagens(): array
    {
        return [
            'botao_link.regex' => 'Use um endereço que comece com https://, mailto:, tel: ou "/" (página do próprio site).',
            'botao_rotulo.required_with' => 'Dê um texto ao botão, ou apague o link.',
            'botao_link.required_with' => 'Informe para onde o botão leva, ou apague o texto dele.',
            'fim.after' => 'O fim precisa ser depois do início.',
            'kit.in' => 'Essa arte do kit de datas não existe.',
        ];
    }

    /** @return array<string, string> */
    public static function atributos(): array
    {
        return [
            'titulo' => 'título', 'texto' => 'texto', 'botao_rotulo' => 'texto do botão',
            'botao_link' => 'link do botão', 'imagem_alt' => 'descrição da imagem', 'kit' => 'arte',
            'inicio' => 'início', 'fim' => 'fim', 'frequencia' => 'frequência',
            'intervalo_horas' => 'intervalo', 'prioridade' => 'prioridade',
        ];
    }
}
