<?php

namespace UrbanoDev\AvisoNoSite\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use UrbanoDev\AvisoNoSite\Escopo;
use UrbanoDev\AvisoNoSite\Frequencia;
use UrbanoDev\AvisoNoSite\Origem;
use UrbanoDev\Midia\Concerns\UsaMidias;
use UrbanoDev\Midia\Models\Midia;

/**
 * Um aviso do site (ADR 0008). Toda consulta vem filtrada pelo escopo da
 * requisição (o do `midia`); a equipe que olha um site escolhido usa
 * `AvisoNoSite::doCliente($escopo)`.
 *
 * A `versao` e o `atualizado_em` sobem juntos, e só quando muda o que o
 * visitante lê (título, texto, botão, imagem, kit). Mexer no período, na
 * frequência ou na prioridade não traz o aviso de volta para quem o dispensou.
 *
 * @property int $id
 * @property string $uuid
 * @property string $titulo
 * @property string $texto
 * @property ?string $botao_rotulo
 * @property ?string $botao_link
 * @property ?int $imagem_midia_id
 * @property ?string $imagem_alt
 * @property ?string $kit
 * @property bool $ativo
 * @property ?CarbonInterface $inicio
 * @property ?CarbonInterface $fim
 * @property Frequencia $frequencia
 * @property int $intervalo_horas
 * @property int $prioridade
 * @property int $versao
 * @property ?CarbonInterface $atualizado_em
 * @property Origem $origem
 */
class AvisoNoSite extends Model
{
    use SoftDeletes;
    use UsaMidias;

    /** O que o visitante lê: mudou, sobe a versão. */
    public const CAMPOS_DO_CONTEUDO = ['titulo', 'texto', 'botao_rotulo', 'botao_link', 'imagem_midia_id', 'kit'];

    protected $table = 'avisos_no_site';

    protected $guarded = ['id', 'versao', 'atualizado_em'];

    protected $casts = [
        'ativo' => 'boolean',
        'inicio' => 'datetime',
        'fim' => 'datetime',
        'atualizado_em' => 'datetime',
        'frequencia' => Frequencia::class,
        'origem' => Origem::class,
        'intervalo_horas' => 'integer',
        'prioridade' => 'integer',
        'versao' => 'integer',
    ];

    protected $attributes = [
        'versao' => 1,
        'frequencia' => 'intervalo',
        'intervalo_horas' => 24,
        'prioridade' => 0,
        'origem' => 'cliente',
        'ativo' => false,
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(Escopo::NOME_DO_FILTRO, fn (Builder $q) => Escopo::filtrar($q));

        static::creating(function (self $aviso) {
            $aviso->uuid ??= (string) Str::uuid7();
            $coluna = Escopo::coluna();

            if (! array_key_exists($coluna, $aviso->getAttributes())) {
                $aviso->setAttribute($coluna, Escopo::conferir(Escopo::atual()));
            }

            $aviso->atualizado_em ??= now();
        });

        static::updating(function (self $aviso) {
            if ($aviso->isDirty(self::CAMPOS_DO_CONTEUDO)) {
                $aviso->versao = (int) $aviso->getOriginal('versao') + 1;
                $aviso->atualizado_em = now();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** Os de um cliente escolhido (a equipe, o comando), sem depender da requisição. */
    public static function doCliente(?string $escopo): Builder
    {
        return Escopo::de(static::query()->withoutGlobalScope(Escopo::NOME_DO_FILTRO), Escopo::conferir($escopo));
    }

    /** Sem filtro nenhum: só tarefa do sistema, nunca tela. */
    public static function semEscopo(): Builder
    {
        return static::query()->withoutGlobalScope(Escopo::NOME_DO_FILTRO);
    }

    public function escopo(): ?string
    {
        return $this->getAttribute(Escopo::coluna());
    }

    /** Ligado e dentro do período (início incluído, fim excluído). */
    public function scopeNoAr(Builder $query, ?CarbonInterface $agora = null): Builder
    {
        $agora ??= now();

        return $query->where('ativo', true)
            ->where(fn (Builder $q) => $q->whereNull('inicio')->orWhere('inicio', '<=', $agora))
            ->where(fn (Builder $q) => $q->whereNull('fim')->orWhere('fim', '>', $agora));
    }

    public function scopeNaOrdem(Builder $query): Builder
    {
        return $query->orderByDesc('prioridade')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function estaNoAr(?CarbonInterface $agora = null): bool
    {
        $agora ??= now();

        return $this->ativo
            && ($this->inicio === null || $this->inicio->lte($agora))
            && ($this->fim === null || $this->fim->gt($agora));
    }

    /** "no ar", "agendado", "encerrado" ou "desligado": o rótulo do painel. */
    public function situacao(?CarbonInterface $agora = null): string
    {
        $agora ??= now();

        return match (true) {
            ! $this->ativo => 'desligado',
            $this->fim !== null && $this->fim->lte($agora) => 'encerrado',
            $this->inicio !== null && $this->inicio->gt($agora) => 'agendado',
            default => 'no_ar',
        };
    }

    /** A imagem, sem o filtro do `midia` (o escopo é conferido em `imagem()`). */
    public function midiaDaImagem(): BelongsTo
    {
        return $this->belongsTo(Midia::class, 'imagem_midia_id')->withoutGlobalScope('midia-escopo');
    }

    /** A imagem, só se existe, é pública, está fora da quarentena e é do mesmo cliente. */
    public function imagem(): ?Midia
    {
        $midia = $this->midiaDaImagem;

        return $midia !== null && ! $midia->privado && ! $midia->emQuarentena() && $midia->escopo() === $this->escopo()
            ? $midia
            : null;
    }

    public function rotuloParaMidia(string $campo): string
    {
        return 'Aviso no site: '.$this->titulo;
    }
}
