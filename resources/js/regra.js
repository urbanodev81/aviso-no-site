/**
 * A regra do visitante (ADR 0008 §3–§5), sem framework: o componente Vue usa,
 * e o Blade dos sites pequenos (D2) vai usar a mesma.
 *
 * Tudo fica no navegador. Uma chave por site no localStorage:
 *
 *   aviso-no-site:<site> = { "<uuid>": { v: 2, d: true, f: 1765000000000 }, ... }
 *
 *   v  versão que o visitante viu
 *   d  "não mostrar mais" (vale só para a versão v)
 *   f  quando fechou ou viu por último (ms)
 *
 * E uma marca de "esta visita já viu o painel" no sessionStorage, para o
 * painel abrir só na primeira página da visita, qualquer que seja.
 * Nada vai para o servidor; não há cookie nem identificador.
 */

const PREFIXO = 'aviso-no-site:';

function lerJson(armazem, chave) {
    try {
        const bruto = armazem?.getItem(chave);
        const valor = bruto ? JSON.parse(bruto) : {};
        return valor && typeof valor === 'object' ? valor : {};
    } catch {
        return {};
    }
}

function gravarJson(armazem, chave, valor) {
    try {
        armazem?.setItem(chave, JSON.stringify(valor));
    } catch {
        /* storage cheio ou bloqueado: o aviso só volta a aparecer, nada quebra */
    }
}

/** O aviso sai para este visitante agora? */
export function deveMostrar(aviso, registro, agora = Date.now()) {
    if (registro && registro.v !== aviso.versao) {
        return true; // o texto mudou: volta até para quem tinha dispensado
    }
    if (registro?.d) {
        return false; // "não mostrar mais" vence a frequência do dono
    }
    if (typeof registro?.f !== 'number') {
        return true;
    }
    switch (aviso.frequencia) {
        case 'sempre':
            return true;
        case 'uma_vez':
            return false;
        default: {
            const horas = Number(aviso.intervalo_horas) > 0 ? Number(aviso.intervalo_horas) : 24;
            return agora - registro.f >= horas * 3600 * 1000;
        }
    }
}

/** Já tinha visto uma versão anterior? Então mostra "Atualizado em". */
export function foiAtualizado(aviso, registro) {
    return Boolean(registro && registro.v && registro.v < aviso.versao);
}

/**
 * @param {string} site  identificador estável do site (host, slug)
 * @param {{ local?: Storage, sessao?: Storage, agora?: () => number }} [opcoes]
 */
export function criarMemoria(site, opcoes = {}) {
    const local = opcoes.local ?? (typeof window !== 'undefined' ? window.localStorage : null);
    const sessao = opcoes.sessao ?? (typeof window !== 'undefined' ? window.sessionStorage : null);
    const agora = opcoes.agora ?? (() => Date.now());
    const chave = PREFIXO + site;
    const chaveDaVisita = `${chave}:visita`;

    const ler = () => lerJson(local, chave);

    function marcar(aviso, dispensar) {
        const todos = ler();
        todos[aviso.id] = { v: aviso.versao, d: Boolean(dispensar), f: agora() };
        gravarJson(local, chave, todos);
    }

    return {
        /** Os avisos que saem nesta página, já com `atualizado` (bool). */
        paraMostrar(avisos) {
            if (!Array.isArray(avisos) || avisos.length === 0) return [];
            let jaViuNestaVisita = false;
            try {
                jaViuNestaVisita = sessao?.getItem(chaveDaVisita) === '1';
            } catch {
                /* sem sessionStorage: trata como visita nova */
            }
            if (jaViuNestaVisita) return [];

            const registros = ler();
            const t = agora();
            return avisos
                .filter((a) => deveMostrar(a, registros[a.id], t))
                .map((a) => ({ ...a, atualizado: foiAtualizado(a, registros[a.id]) }));
        },

        /** O painel abriu nesta visita: não abre de novo nas próximas páginas. */
        abriuNestaVisita() {
            try {
                sessao?.setItem(chaveDaVisita, '1');
            } catch {
                /* ignora */
            }
        },

        /** Fechou (ou passou por ele no painel): volta conforme a frequência. */
        viu(aviso) {
            const atual = ler()[aviso.id];
            // Não desfaz um "não mostrar mais" da mesma versão.
            if (atual?.d && atual.v === aviso.versao) return;
            marcar(aviso, false);
        },

        /** "Não mostrar mais": só volta se o texto mudar. */
        dispensar(aviso) {
            marcar(aviso, true);
        },

        /** Apaga avisos que não existem mais (a chave não cresce para sempre). */
        limpar(idsNoAr) {
            const todos = ler();
            const manter = new Set(idsNoAr);
            let mudou = false;
            for (const id of Object.keys(todos)) {
                // Só limpa o que tem mais de 400 dias: um aviso pode sair do ar e voltar.
                if (!manter.has(id) && agora() - (todos[id]?.f ?? 0) > 400 * 86400 * 1000) {
                    delete todos[id];
                    mudou = true;
                }
            }
            if (mudou) gravarJson(local, chave, todos);
        },
    };
}
