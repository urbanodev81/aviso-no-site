# Changelog

## [Não lançado]

### Corrigido (v0.2.1)
- Em site com rolagem suave (Lenis), a rodinha rolava a página por trás do painel aberto. O véu
  leva `data-lenis-prevent` (no Vue e no JS puro). Achado na WJ.

### Adicionado (v0.2.0, D2: sites Blade)
- Painel do visitante em JS puro (`resources/js/painel.js`), com a mesma regra (`regra.js`) e o
  mesmo visual do componente Vue, para os sites que não passam por build. Cabe na CSP estrita.
- Componente `<x-aviso-no-site::painel>`: sem aviso no ar não imprime nada; com aviso, dados em JSON
  que não executa, CSS e módulo.
- Rota `/_aviso-no-site/{arquivo}` que serve o painel da pasta do pacote (lista fechada, cache longo
  com `?v=`). Desliga com `AVISO_NO_SITE_ROTA_DOS_ARQUIVOS=false`.

### Alterado (v0.2.0)
- O CSS do painel e da arte saiu dos `.vue` para `resources/js/painel.css`, importado pelos dois
  componentes: um visual só para Vue e Blade. Os nomes de classe (`avs-`) não mudaram.

### Adicionado
- **v0.1.0:** aviso no site para o visitante (ADR 0008 do Sócrates, pendência 293). Tabela
  `avisos_no_site` com escopo do `midia`, vários avisos por site, período no fuso do dono,
  frequência (`sempre`, `intervalo`, `uma_vez`), prioridade, `versao` que sobe só quando o
  texto, o botão, a imagem ou o kit mudam, e origem (`cliente` ou `socrates`).
- `GravarAviso`: único caminho de gravação, com `Regras` compartilhadas. Link do botão só
  `https://`, `mailto:`, `tel:` ou caminho do próprio site. Imagem regravada em webp pelo
  `midia`, com descrição obrigatória, e uso registrado (`UsaMidias`).
- `AvisosNoAr::paraOSite()`: os avisos no ar, na ordem, sem nada que identifique o visitante.
  Arte do kit some quando o adicional vence (o recado continua).
- Kit de datas: artes SVG de Natal e Ano Novo (gerador em `scripts/gerar-artes.py`) com a
  marca do site por cima (`ArteDoKit.vue`), e o gancho `pode_usar_kit`.
- `PainelDeAvisos.vue` (CORE §10) e `regra.js`: "Fechar", "Não mostrar mais" e "Atualizado
  em", com a memória só no `localStorage` e a marca de visita no `sessionStorage`.
- Comando `aviso-no-site:gravar` (simula sem `--executar`; `--listar`, `--desligar`, `--da-urbano`).
