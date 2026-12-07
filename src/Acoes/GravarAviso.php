<?php

namespace UrbanoDev\AvisoNoSite\Acoes;

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use UrbanoDev\AvisoNoSite\Escopo;
use UrbanoDev\AvisoNoSite\Frequencia;
use UrbanoDev\AvisoNoSite\Kits;
use UrbanoDev\AvisoNoSite\Models\AvisoNoSite;
use UrbanoDev\AvisoNoSite\Origem;
use UrbanoDev\AvisoNoSite\Regras;
use UrbanoDev\Midia\Acoes\GuardarImagem;
use UrbanoDev\Midia\Escopo as EscopoDaMidia;
use UrbanoDev\Midia\Excecoes\ImagemRecusada;

/**
 * Cria ou altera um aviso. É o único caminho de gravação: o painel, o comando
 * `aviso-no-site:gravar` e (na D3) o Sócrates passam por aqui, com as mesmas
 * regras. Recusa com ValidationException (erros por campo, prontos para a tela).
 *
 * Imagem: `$imagem` nova substitui; `remover_imagem` tira; escolher um kit
 * também tira a imagem (é uma OU outra). Com imagem, a descrição é obrigatória.
 */
final class GravarAviso
{
    public function __construct(private GuardarImagem $guardarImagem) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public function __invoke(
        ?AvisoNoSite $aviso,
        array $dados,
        ?string $escopo,
        ?UploadedFile $imagem = null,
        Origem $origem = Origem::Cliente,
        int|string|null $autorId = null,
    ): AvisoNoSite {
        $escopo = Escopo::conferir($escopo);

        if ($aviso !== null && $aviso->escopo() !== $escopo) {
            // Nunca deveria chegar aqui (o binding já filtra), mas falha fechado.
            throw ValidationException::withMessages(['titulo' => 'Este aviso é de outro site.']);
        }

        $dados['frequencia'] ??= Frequencia::Intervalo->value;
        $validos = Validator::make($dados, Regras::regras(), Regras::mensagens(), Regras::atributos())->validate();

        $inicio = $this->data($validos['inicio'] ?? null);
        $fim = $this->data($validos['fim'] ?? null);
        if ($inicio !== null && $fim !== null && $fim->lte($inicio)) {
            throw ValidationException::withMessages(['fim' => 'O fim precisa ser depois do início.']);
        }

        $kit = $validos['kit'] ?? null;
        $kitMudou = $kit !== null && $kit !== $aviso?->kit;
        if ($kitMudou && $origem === Origem::Cliente && ! Kits::podeUsar($escopo)) {
            throw ValidationException::withMessages(['kit' => 'As artes do kit de datas são um adicional. Contrate para usar no seu site.']);
        }

        $removerImagem = (bool) ($dados['remover_imagem'] ?? false) || $kit !== null;
        $ficaComImagem = $imagem !== null || ($aviso?->imagem_midia_id !== null && ! $removerImagem);
        $alt = trim((string) ($validos['imagem_alt'] ?? ''));
        if ($ficaComImagem && $alt === '') {
            throw ValidationException::withMessages(['imagem_alt' => 'Descreva a imagem em poucas palavras (quem não enxerga ouve essa descrição).']);
        }
        if ($imagem !== null && $kit !== null) {
            throw ValidationException::withMessages(['imagem' => 'Escolha uma arte do kit ou envie uma imagem, não as duas.']);
        }

        $novaMidia = null;
        if ($imagem !== null) {
            try {
                $novaMidia = EscopoDaMidia::durante($escopo, fn () => ($this->guardarImagem)(
                    $imagem,
                    perfil: (string) config('aviso-no-site.perfil_da_imagem', 'foto'),
                    colecao: (string) config('aviso-no-site.colecao_da_imagem', 'aviso-no-site'),
                    userId: $autorId,
                    descricao: $alt,
                ));
            } catch (ImagemRecusada $e) {
                throw ValidationException::withMessages(['imagem' => $e->getMessage()]);
            }
        }

        $atributos = [
            'titulo' => trim($validos['titulo']),
            'texto' => trim($validos['texto']),
            'botao_rotulo' => $this->ouNulo($validos['botao_rotulo'] ?? null),
            'botao_link' => $this->ouNulo($validos['botao_link'] ?? null),
            'kit' => $kit,
            'imagem_alt' => $ficaComImagem ? $alt : null,
            'ativo' => (bool) ($validos['ativo'] ?? false),
            'inicio' => $inicio,
            'fim' => $fim,
            'frequencia' => $validos['frequencia'],
            'intervalo_horas' => (int) ($validos['intervalo_horas'] ?? 24),
            'prioridade' => (int) ($validos['prioridade'] ?? 0),
        ];

        if ($novaMidia !== null) {
            $atributos['imagem_midia_id'] = $novaMidia->id;
        } elseif ($removerImagem) {
            $atributos['imagem_midia_id'] = null;
        }

        return DB::transaction(function () use ($aviso, $atributos, $escopo, $origem, $autorId) {
            if ($aviso === null) {
                $aviso = new AvisoNoSite;
                $aviso->setAttribute(Escopo::coluna(), $escopo);
                $aviso->origem = $origem;
                $aviso->autor_id = $autorId === null ? null : (string) $autorId;
            }

            $aviso->fill($atributos)->save();

            EscopoDaMidia::durante($escopo, fn () => $aviso->sincronizarMidias(
                'imagem',
                [$aviso->midiaDaImagem()->first()?->uuid],
            ));

            return $aviso->refresh();
        });
    }

    /** "2026-12-20T18:00" no fuso do dono, ou ISO com fuso → UTC. */
    private function data(mixed $valor): ?CarbonImmutable
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        $fuso = (string) config('aviso-no-site.fuso', 'America/Sao_Paulo');

        return CarbonImmutable::parse((string) $valor, $fuso)->utc();
    }

    private function ouNulo(mixed $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }
}
