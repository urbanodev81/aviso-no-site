<?php

namespace UrbanoDev\AvisoNoSite\Console;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use UrbanoDev\AvisoNoSite\Acoes\GravarAviso;
use UrbanoDev\AvisoNoSite\Excecoes\AvisoRecusado;
use UrbanoDev\AvisoNoSite\Models\AvisoNoSite;
use UrbanoDev\AvisoNoSite\Origem;

/**
 * O caminho sem IA e sem tela (ADR 0008 §8). Sem --executar só mostra o que
 * faria. Exemplos:
 *
 *   php artisan aviso-no-site:gravar --escopo=aurora --titulo="Recesso" \
 *       --texto="Fechados de 20/12 a 05/01." --inicio="2026-12-15 00:00" \
 *       --fim="2026-01-06 00:00" --ativo --executar
 *
 *   php artisan aviso-no-site:gravar --escopo=aurora --listar
 *   php artisan aviso-no-site:gravar --escopo=aurora --aviso=<uuid> --desligar --executar
 */
class Gravar extends Command
{
    protected $signature = 'aviso-no-site:gravar
        {--escopo= : O site (no USI, o id da imobiliária). Vazio no site pequeno}
        {--listar : Só lista os avisos do site}
        {--aviso= : uuid do aviso a alterar (sem ele, cria um novo)}
        {--titulo=} {--texto=}
        {--botao-rotulo=} {--botao-link=}
        {--kit= : natal, ano-novo...}
        {--inicio= : "AAAA-MM-DD HH:MM", no fuso de Brasília}
        {--fim= : "AAAA-MM-DD HH:MM", no fuso de Brasília}
        {--frequencia= : sempre | intervalo | uma_vez}
        {--horas= : intervalo em horas, com frequencia=intervalo}
        {--prioridade=}
        {--ativo : Liga o aviso}
        {--desligar : Desliga o aviso}
        {--da-urbano : Grava como aviso nosso (origem socrates)}
        {--executar : Grava de verdade (sem isto, só mostra)}';

    protected $description = 'Cria, altera ou lista os avisos que o visitante vê no site (simula sem --executar)';

    public function handle(GravarAviso $gravar): int
    {
        $escopo = $this->option('escopo') ?: null;

        try {
            if ($this->option('listar')) {
                return $this->listar($escopo);
            }

            $aviso = null;
            if ($uuid = $this->option('aviso')) {
                $aviso = AvisoNoSite::doCliente($escopo)->where('uuid', $uuid)->first();
                if ($aviso === null) {
                    $this->error("Aviso {$uuid} não encontrado neste site.");

                    return self::FAILURE;
                }
            }

            $dados = $this->dados($aviso);

            $this->table(['Campo', 'Valor'], collect($dados)->map(fn ($v, $k) => [$k, is_bool($v) ? ($v ? 'sim' : 'não') : (string) $v])->values()->all());

            if (! $this->option('executar')) {
                $this->warn('Simulação: nada foi gravado. Repita com --executar.');

                return self::SUCCESS;
            }

            $origem = $this->option('da-urbano') ? Origem::Socrates : ($aviso?->origem ?? Origem::Cliente);
            $salvo = $gravar($aviso, $dados, $escopo, null, $origem);
            $this->info(($aviso ? 'Alterado' : 'Criado').": {$salvo->uuid} (versão {$salvo->versao}, {$salvo->situacao()}).");

            return self::SUCCESS;
        } catch (ValidationException $e) {
            foreach ($e->errors() as $campo => $msgs) {
                $this->error("{$campo}: ".implode(' ', $msgs));
            }
        } catch (AvisoRecusado $e) {
            $this->error($e->getMessage());
        }

        return self::FAILURE;
    }

    /** @return array<string, mixed> */
    private function dados(?AvisoNoSite $aviso): array
    {
        $fuso = (string) config('aviso-no-site.fuso', 'America/Sao_Paulo');
        $data = fn ($d) => $d?->copy()->setTimezone($fuso)->format('Y-m-d H:i');

        $dados = [
            'titulo' => $aviso?->titulo, 'texto' => $aviso?->texto,
            'botao_rotulo' => $aviso?->botao_rotulo, 'botao_link' => $aviso?->botao_link,
            'kit' => $aviso?->kit, 'imagem_alt' => $aviso?->imagem_alt,
            'inicio' => $data($aviso?->inicio), 'fim' => $data($aviso?->fim),
            'frequencia' => $aviso?->frequencia->value ?? 'intervalo',
            'intervalo_horas' => $aviso?->intervalo_horas ?? 24,
            'prioridade' => $aviso?->prioridade ?? 0,
            'ativo' => $aviso?->ativo ?? false,
        ];

        $mapa = [
            'titulo' => 'titulo', 'texto' => 'texto', 'botao-rotulo' => 'botao_rotulo',
            'botao-link' => 'botao_link', 'kit' => 'kit', 'inicio' => 'inicio', 'fim' => 'fim',
            'frequencia' => 'frequencia', 'horas' => 'intervalo_horas', 'prioridade' => 'prioridade',
        ];
        foreach ($mapa as $opcao => $campo) {
            if ($this->option($opcao) !== null) {
                $dados[$campo] = $this->option($opcao);
            }
        }

        if ($this->option('ativo')) {
            $dados['ativo'] = true;
        }
        if ($this->option('desligar')) {
            $dados['ativo'] = false;
        }

        return $dados;
    }

    private function listar(?string $escopo): int
    {
        $avisos = AvisoNoSite::doCliente($escopo)->naOrdem()->get();

        if ($avisos->isEmpty()) {
            $this->info('Nenhum aviso neste site.');

            return self::SUCCESS;
        }

        $fuso = (string) config('aviso-no-site.fuso', 'America/Sao_Paulo');
        $this->table(
            ['uuid', 'Título', 'Situação', 'Início', 'Fim', 'Frequência', 'Versão', 'Origem'],
            $avisos->map(fn (AvisoNoSite $a) => [
                $a->uuid, $a->titulo, $a->situacao(),
                $a->inicio?->copy()->setTimezone($fuso)->format('d/m/Y H:i') ?? '—',
                $a->fim?->copy()->setTimezone($fuso)->format('d/m/Y H:i') ?? '—',
                $a->frequencia->value.($a->frequencia->value === 'intervalo' ? " ({$a->intervalo_horas}h)" : ''),
                $a->versao, $a->origem->value,
            ])->all(),
        );

        return self::SUCCESS;
    }
}
