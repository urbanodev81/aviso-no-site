# urbanodev/aviso-no-site

O recado que abre para o **visitante** do site: "estaremos fechados de 20/12 a 05/01",
mudança de endereço, horário de fim de ano. Decidido no ADR 0008 do Sócrates (pendência 293).

- **Vários avisos por site, num painel só** ("Aviso 1 de 3"), em ordem de prioridade.
- **O dono escolhe**: ligado/desligado, período opcional (fuso de Brasília) e quando o aviso
  volta para quem já viu (`sempre` a cada visita, `intervalo` de N horas, `uma_vez`).
- **O visitante escolhe**: "Fechar" (volta pela frequência) ou "Não mostrar mais" (só volta
  se o texto mudar, com "Atualizado em DD/MM").
- **LGPD**: a escolha do visitante fica só no `localStorage` do navegador. Nada vai para o
  servidor; não há cookie nem identificador.
- **Imagem opcional** (enviada pelo cliente, regravada em webp pelo `urbanodev/midia`, com
  descrição obrigatória) **ou uma arte do kit de datas** (Natal, Ano Novo: SVG nosso com o
  nome, o logo e a cor do site por cima).

Não confundir com os avisos ao operador e à equipe (284, ADR 0006).

## Instalar num sistema

```jsonc
// composer.json do sistema: os DOIS repositórios (o composer não herda o do pacote)
"repositories": [
    { "type": "vcs", "url": "https://github.com/urbanodev81/midia" },
    { "type": "vcs", "url": "https://github.com/urbanodev81/aviso-no-site" }
],
"require": { "urbanodev/midia": "0.2.4", "urbanodev/aviso-no-site": "0.2.0" }   // versão exata
```

```bash
php artisan migrate        # midias (se ainda não tinha) + avisos_no_site
```

Banco por tenant (stancl): `AVISO_NO_SITE_CARREGAR_MIGRATIONS=false` e
`php artisan vendor:publish --tag=aviso-no-site-migrations`, movendo para `database/migrations/tenant`.

### Escopo (de quem é o site)

A coluna e o resolvedor são os do `midia` (`midia.escopo`): a imagem do aviso é uma Midia, e
os dois têm que concordar sobre quem é o cliente. Com `midia.escopo.obrigatorio`, sem cliente
nada é gravado e nenhuma linha é lida.

| Sistema | Escopo |
|---|---|
| USI | `tenant_id` (a imobiliária) |
| Site pequeno (WJ, Girls, Duo…) | nenhum: `resolver` nulo |

### Config

`php artisan vendor:publish --tag=aviso-no-site-config` e mude só o que precisa:

- `fuso`: em que fuso o dono escreve início e fim (o banco guarda UTC);
- `pode_usar_kit`: classe `__invoke(?string $escopo): bool`. Nula = todos podem. No USI é o
  adicional `kit-de-datas`. Sem permissão, o cliente não grava arte do kit e o site mostra o
  aviso sem a arte. O aviso gravado por nós (origem `socrates`) sai sempre com a arte;
- `kits`: as datas (nome, arte, descrição da arte, título e texto sugeridos).

## Usar

### Gravar (painel, comando e, na D3, o Sócrates)

Tudo passa por `GravarAviso`, com as mesmas regras (`Regras`):

```php
use UrbanoDev\AvisoNoSite\Acoes\GravarAviso;
use UrbanoDev\AvisoNoSite\Origem;

$aviso = app(GravarAviso::class)(
    $avisoOuNull,                 // null cria
    $request->except('imagem'),   // titulo, texto, botao_rotulo, botao_link, kit, imagem_alt,
                                  // ativo, inicio, fim, frequencia, intervalo_horas, prioridade,
                                  // remover_imagem
    $escopo,                      // o cliente (explícito)
    $request->file('imagem'),     // opcional
    Origem::Cliente,              // quem está agindo
    $request->user()->id,
);
```

Recusa com `ValidationException` (erros por campo). A `versao` sobe só quando muda o que o
visitante lê (título, texto, botão, imagem, kit). Mexer em período, frequência ou prioridade
não traz o aviso de volta para quem o dispensou.

### Entregar ao site

```php
use UrbanoDev\AvisoNoSite\AvisosNoAr;

AvisosNoAr::paraOSite($escopo);   // os no ar agora, na ordem, só o que o painel precisa
```

### Painel do visitante (Vue, sem npm)

```js
import PainelDeAvisos from '../../vendor/urbanodev/aviso-no-site/resources/js/PainelDeAvisos.vue';
```

```vue
<PainelDeAvisos :avisos="avisos" site="slug-do-site" :cor="corDaMarca" :logo="urlDoLogo" :nome="nomeDoSite"
    @abriu="..." @fechou="..." />
```

Monte **uma vez**, fora do layout que remonta a cada página (no USI, na raiz do `app.js`): ele
abre na primeira página da visita, qualquer que seja. Segue o CORE §10: Teleport, véu, Esc,
foco preso e devolvido, rolagem travada. Os eventos `abriu`/`fechou` servem para o registro de
"uma superfície por vez" do sistema. `previa` mostra sem ler nem gravar a memória (a tela do dono).

Cores: o texto sobre `cor` é calculado pelo contraste (`cor.js`). O fundo e o texto da caixa vêm
de `--aviso-fundo`, `--aviso-texto`, `--aviso-suave` e `--aviso-linha`, com claro e escuro
prontos (classe `.dark` no `<html>`). O empilhamento é `--aviso-z` (padrão 1000).

A regra do visitante (`regra.js`) não depende de framework: o painel dos sites Blade usa a mesma.
O CSS mora em `resources/js/painel.css`, um arquivo só para o Vue e para o Blade.

### Painel do visitante em site Blade (sem build)

```blade
{{-- no fim do <body> do layout do site --}}
<x-aviso-no-site::painel site="wj" cor="#C7373C" :logo="asset('logo.png')" :nome="config('app.name')" />
```

Sem aviso no ar, o componente não imprime nada. Com aviso, imprime os dados num
`<script type="application/json">`, o `painel.css` e o módulo `painel.js` (JS puro, sem `eval`, sem
`innerHTML` com dado do aviso), que o pacote serve pela rota `/_aviso-no-site/{arquivo}` (lista
fechada, `?v=` muda com a versão, cache de um ano). Nada de `vendor:publish` no deploy. Cabe numa CSP
com `script-src 'self'`; a imagem do aviso vem do disco do `midia` (`img-src 'self'` basta no disco
público local).

`escopo` cai em `Escopo::atual()` (nulo nos sites pequenos). As cores do site entram pelas variáveis
`--aviso-fundo`, `--aviso-texto`, `--aviso-suave`, `--aviso-linha` e `--aviso-z`, no CSS do próprio
site, nos dois temas. O painel avisa o resto da página pelos eventos `aviso-no-site:abriu` e
`aviso-no-site:fechou` no `document`.

Sistema só com Vue pode desligar a rota: `AVISO_NO_SITE_ROTA_DOS_ARQUIVOS=false`.

### Sem IA e sem tela

```bash
php artisan aviso-no-site:gravar --escopo=aurora --listar
php artisan aviso-no-site:gravar --escopo=aurora --titulo="Recesso" \
    --texto="Fechados de 20/12 a 05/01." --inicio="2026-12-15 00:00" --fim="2027-01-06 00:00" --ativo
#   (só mostra; repita com --executar para gravar)
php artisan aviso-no-site:gravar --escopo=aurora --aviso=<uuid> --desligar --executar
```

`--da-urbano` grava como aviso nosso (origem `socrates`, "criado pela Urbano Dev" no painel).

## Artes do kit

`scripts/gerar-artes.py` gera `resources/js/artes/*.svg` (Python puro, sem dependência,
semente fixa). O terço de baixo fica calmo para a faixa da marca. Data nova: uma função no
script, uma entrada em `config('aviso-no-site.kits')` e uma linha no mapa de `ArteDoKit.vue`.

## Testes

```bash
./scripts/testar.sh          # PHP em SQLite e em Postgres descartável (só precisa de Docker)
node --test tests/js/regra.test.mjs   # a regra do visitante
```
