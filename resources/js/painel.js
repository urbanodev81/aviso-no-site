/**
 * O painel do visitante em JS puro, para os sites que não passam por build
 * (sites Blade: WJ, Girls, Duo, base da Imobiliária). Faz o mesmo que o
 * PainelDeAvisos.vue, com a MESMA regra (regra.js) e o MESMO CSS (painel.css).
 *
 * Quem monta é o componente Blade `<x-aviso-no-site::painel>`, que imprime:
 *
 *   <script type="application/json" id="aviso-no-site-dados">[...]</script>
 *   <div id="aviso-no-site" data-site=".." data-cor=".." data-logo=".." data-nome=".."></div>
 *   <script type="module" src="/_aviso-no-site/painel.js?v=.."></script>
 *
 * Sem `innerHTML` com dado do aviso: todo texto entra por `textContent`. Sem
 * `eval`, sem estilo inline em atributo: cabe na CSP estrita dos sites
 * (`script-src 'self'`, sem `unsafe-inline` no estilo; `style.setProperty` é
 * CSSOM e a CSP não barra).
 *
 * CORE §10: véu de verdade, Esc fecha, foco preso e devolvido, rolagem do
 * fundo travada, role="dialog". "Uma superfície por vez": o painel dispara
 * `aviso-no-site:abriu` / `aviso-no-site:fechou` no document.
 */
import { textoSobre } from './cor.js';
import { criarMemoria } from './regra.js';

const ARTES = {
    natal: new URL('./artes/natal.svg', import.meta.url).href,
    'ano-novo': new URL('./artes/ano-novo.svg', import.meta.url).href,
};

const SVG = 'http://www.w3.org/2000/svg';

function el(tag, classe, texto) {
    const n = document.createElement(tag);
    if (classe) n.className = classe;
    if (texto !== undefined && texto !== null) n.textContent = texto;
    return n;
}

function icone(caminho, preenchido = false) {
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('width', '20');
    svg.setAttribute('height', '20');
    svg.setAttribute('aria-hidden', 'true');
    const p = document.createElementNS(SVG, 'path');
    p.setAttribute('d', caminho);
    p.setAttribute('stroke', 'currentColor');
    p.setAttribute('stroke-width', '2');
    p.setAttribute('stroke-linecap', 'round');
    p.setAttribute('stroke-linejoin', 'round');
    p.setAttribute('fill', preenchido ? 'currentColor' : 'none');
    svg.appendChild(p);
    return svg;
}

function botao(classe, rotulo, aoClicar, aria) {
    const b = el('button', classe, typeof rotulo === 'string' ? rotulo : null);
    b.type = 'button';
    if (typeof rotulo !== 'string' && rotulo) b.appendChild(rotulo);
    if (aria) b.setAttribute('aria-label', aria);
    b.addEventListener('click', aoClicar);
    return b;
}

function dataCurta(iso) {
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', timeZone: 'America/Sao_Paulo' });
}

function linkExterno(link) {
    return /^https?:\/\//i.test(link) && !link.startsWith(window.location.origin);
}

function marca(n, cor) {
    n.style.setProperty('--avs-marca', cor);
    n.style.setProperty('--avs-marca-texto', textoSobre(cor));
}

function arte(kit, { logo, nome, cor }) {
    const url = ARTES[kit.arte];
    if (!url) return null;
    const fig = el('figure', 'avs-arte');
    marca(fig, cor);
    const img = el('img', 'avs-arte-fundo');
    img.src = url;
    img.alt = kit.alt || '';
    img.width = 1200;
    img.height = 675;
    img.decoding = 'async';
    fig.appendChild(img);
    if (logo || nome) {
        const faixa = el('figcaption', 'avs-arte-faixa');
        if (logo) {
            const caixa = el('span', 'avs-arte-logo');
            const l = el('img');
            l.src = logo;
            l.alt = '';
            caixa.appendChild(l);
            faixa.appendChild(caixa);
        }
        if (nome) faixa.appendChild(el('span', 'avs-arte-nome', nome));
        fig.appendChild(faixa);
    }
    return fig;
}

/**
 * @param {Array} avisos   o que `AvisosNoAr::paraOSite()` entregou
 * @param {{ site: string, cor?: string, logo?: string|null, nome?: string, atraso?: number }} opcoes
 */
export function montarPainel(avisos, opcoes) {
    const cor = opcoes.cor || '#1153A3';
    const memoria = criarMemoria(opcoes.site);
    let lista = memoria.paraMostrar(avisos);
    memoria.limpar((avisos || []).map((a) => a.id));
    if (lista.length === 0) return null;

    let indice = 0;
    let veu = null;
    let caixa = null;
    let focoAnterior = null;
    const vistos = new Set();
    const idTitulo = `avs-titulo-${Math.random().toString(36).slice(2, 8)}`;

    function desenhar() {
        const atual = lista[indice];
        const total = lista.length;
        vistos.add(atual.id);
        caixa.replaceChildren();

        const topo = el('div', 'avs-topo');
        const contagem = el('span', 'avs-contagem', total > 1 ? `Aviso ${indice + 1} de ${total}` : 'Aviso');
        contagem.setAttribute('aria-live', 'polite');
        topo.append(contagem, botao('avs-x', icone('M6 6l12 12M18 6L6 18'), fechar, 'Fechar aviso'));

        const corpo = el('div', 'avs-corpo');
        if (atual.kit) {
            const a = arte(atual.kit, { logo: opcoes.logo, nome: opcoes.nome, cor });
            if (a) corpo.appendChild(a);
        } else if (atual.imagem) {
            const img = el('img', 'avs-imagem');
            img.src = atual.imagem.url;
            img.alt = atual.imagem.alt || '';
            if (atual.imagem.largura) img.width = atual.imagem.largura;
            if (atual.imagem.altura) img.height = atual.imagem.altura;
            img.decoding = 'async';
            corpo.appendChild(img);
        }
        if (atual.atualizado) corpo.appendChild(el('p', 'avs-atualizado', `Atualizado em ${dataCurta(atual.atualizado_em)}`));
        const titulo = el('h2', 'avs-titulo', atual.titulo);
        titulo.id = idTitulo;
        corpo.append(titulo, el('p', 'avs-texto', atual.texto));
        if (atual.botao) {
            const a = el('a', 'avs-botao', atual.botao.rotulo);
            a.href = atual.botao.link;
            if (linkExterno(atual.botao.link)) {
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
            }
            a.addEventListener('click', fechar);
            corpo.appendChild(a);
        }

        const rodape = el('div', 'avs-rodape');
        const nav = el('div', 'avs-nav');
        if (total > 1) {
            const ant = botao('avs-seta', icone('M15 6l-6 6 6 6'), () => ir(-1), 'Aviso anterior');
            const prox = botao('avs-seta', icone('M9 6l6 6-6 6'), () => ir(1), 'Próximo aviso');
            ant.disabled = indice === 0;
            prox.disabled = indice === total - 1;
            nav.append(ant, prox);
        }
        nav.appendChild(botao('avs-fechar', 'Fechar', fechar));
        rodape.append(botao('avs-dispensar', 'Não mostrar mais', naoMostrarMais), nav);

        caixa.append(topo, corpo, rodape);
    }

    function abrir() {
        focoAnterior = document.activeElement;
        veu = el('div', 'avs-veu');
        // Site com rolagem suave (Lenis, como a WJ): sem isto a rodinha rola a
        // página por trás do véu, porque o Lenis não respeita o overflow travado.
        veu.setAttribute('data-lenis-prevent', '');
        veu.addEventListener('click', (e) => {
            if (e.target === veu) fechar();
        });
        caixa = el('div', 'avs-caixa');
        caixa.setAttribute('role', 'dialog');
        caixa.setAttribute('aria-modal', 'true');
        caixa.setAttribute('aria-labelledby', idTitulo);
        caixa.tabIndex = -1;
        marca(caixa, cor);
        veu.appendChild(caixa);
        desenhar();
        document.body.appendChild(veu);
        document.documentElement.style.overflow = 'hidden';
        document.addEventListener('keydown', teclado);
        memoria.abriuNestaVisita();
        document.dispatchEvent(new CustomEvent('aviso-no-site:abriu'));
        caixa.focus();
    }

    function fechar() {
        if (!veu) return;
        for (const id of vistos) {
            const aviso = lista.find((a) => a.id === id);
            if (aviso) memoria.viu(aviso);
        }
        vistos.clear();
        document.removeEventListener('keydown', teclado);
        veu.remove();
        veu = null;
        caixa = null;
        document.documentElement.style.overflow = '';
        document.dispatchEvent(new CustomEvent('aviso-no-site:fechou'));
        focoAnterior?.focus?.();
    }

    function naoMostrarMais() {
        const aviso = lista[indice];
        memoria.dispensar(aviso);
        vistos.delete(aviso.id);
        lista = lista.filter((a) => a.id !== aviso.id);
        if (lista.length === 0) {
            fechar();
            return;
        }
        indice = Math.min(indice, lista.length - 1);
        desenhar();
        caixa.focus();
    }

    function ir(passo) {
        const novo = indice + passo;
        if (novo < 0 || novo >= lista.length) return;
        indice = novo;
        desenhar();
        // A seta clicada foi redesenhada: o foco volta para a seta do mesmo lado.
        const setas = caixa.querySelectorAll('.avs-seta');
        const alvo = setas[passo < 0 ? 0 : 1];
        (alvo && !alvo.disabled ? alvo : caixa).focus();
    }

    function teclado(e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            fechar();
            return;
        }
        if (e.key === 'Tab' && caixa) {
            const focaveis = [...caixa.querySelectorAll('a[href], button:not([disabled])')];
            if (focaveis.length === 0) return;
            const primeiro = focaveis[0];
            const ultimo = focaveis[focaveis.length - 1];
            if (e.shiftKey && (document.activeElement === primeiro || document.activeElement === caixa)) {
                e.preventDefault();
                ultimo.focus();
            } else if (!e.shiftKey && document.activeElement === ultimo) {
                e.preventDefault();
                primeiro.focus();
            }
        }
    }

    const temporizador = window.setTimeout(abrir, opcoes.atraso ?? 500);

    return {
        abrir,
        fechar,
        cancelar: () => window.clearTimeout(temporizador),
    };
}

/** Monta sozinho a partir do que o componente Blade imprimiu. */
function montarDaPagina() {
    const raiz = document.getElementById('aviso-no-site');
    const dados = document.getElementById('aviso-no-site-dados');
    if (!raiz || !dados) return;
    let avisos = [];
    try {
        avisos = JSON.parse(dados.textContent || '[]');
    } catch {
        return;
    }
    montarPainel(avisos, {
        site: raiz.dataset.site || window.location.host,
        cor: raiz.dataset.cor || undefined,
        logo: raiz.dataset.logo || null,
        nome: raiz.dataset.nome || '',
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', montarDaPagina, { once: true });
    } else {
        montarDaPagina();
    }
}
