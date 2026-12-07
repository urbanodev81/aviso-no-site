# Changelog

## [Não lançado]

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
