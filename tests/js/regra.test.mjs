// node --test tests/js   (sem dependência: Node 20+)
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { criarMemoria, deveMostrar } from '../../resources/js/regra.js';

function armazem() {
    const m = new Map();
    return { getItem: (k) => (m.has(k) ? m.get(k) : null), setItem: (k, v) => m.set(k, String(v)), m };
}

const H = 3600 * 1000;
const aviso = (extra = {}) => ({ id: 'a1', versao: 1, frequencia: 'intervalo', intervalo_horas: 24, ...extra });

test('intervalo: fechou, volta depois das horas escolhidas', () => {
    assert.equal(deveMostrar(aviso(), undefined, 0), true);
    assert.equal(deveMostrar(aviso(), { v: 1, f: 0 }, 23 * H), false);
    assert.equal(deveMostrar(aviso(), { v: 1, f: 0 }, 24 * H), true);
});

test('sempre volta; uma_vez não volta', () => {
    assert.equal(deveMostrar(aviso({ frequencia: 'sempre' }), { v: 1, f: 0 }, 1), true);
    assert.equal(deveMostrar(aviso({ frequencia: 'uma_vez' }), { v: 1, f: 0 }, 999 * H), false);
});

test('"não mostrar mais" vence até o "sempre", e cai quando a versão sobe', () => {
    const r = { v: 1, d: true, f: 0 };
    assert.equal(deveMostrar(aviso({ frequencia: 'sempre' }), r, 1), false);
    assert.equal(deveMostrar(aviso({ frequencia: 'uma_vez', versao: 2 }), r, 1), true);
});

test('o painel abre só na primeira página da visita', () => {
    const local = armazem();
    const sessao = armazem();
    const mem = criarMemoria('aurora', { local, sessao, agora: () => 0 });
    const avisos = [aviso({ frequencia: 'sempre' })];

    assert.equal(mem.paraMostrar(avisos).length, 1);
    mem.abriuNestaVisita();
    assert.equal(mem.paraMostrar(avisos).length, 0, 'segunda página da mesma visita');

    const novaVisita = criarMemoria('aurora', { local, sessao: armazem(), agora: () => 0 });
    assert.equal(novaVisita.paraMostrar(avisos).length, 1, 'visita nova, frequência sempre');
});

test('dispensar e depois ver não desfaz a dispensa; versão nova mostra "atualizado"', () => {
    const local = armazem();
    let t = 0;
    const mem = () => criarMemoria('aurora', { local, sessao: armazem(), agora: () => t });

    mem().dispensar(aviso());
    mem().viu(aviso());
    t = 100 * H;
    assert.equal(mem().paraMostrar([aviso()]).length, 0);

    const [v2] = mem().paraMostrar([aviso({ versao: 2 })]);
    assert.equal(v2.atualizado, true);
});

test('cada site tem a sua chave', () => {
    const local = armazem();
    criarMemoria('aurora', { local, sessao: armazem(), agora: () => 0 }).dispensar(aviso());
    assert.equal(criarMemoria('garden', { local, sessao: armazem(), agora: () => 0 }).paraMostrar([aviso()]).length, 1);
});

test('storage quebrado não derruba nada', () => {
    const ruim = { getItem: () => { throw new Error('bloqueado'); }, setItem: () => { throw new Error('cheio'); } };
    const mem = criarMemoria('aurora', { local: ruim, sessao: ruim, agora: () => 0 });
    assert.equal(mem.paraMostrar([aviso()]).length, 1);
    mem.dispensar(aviso());
    mem.abriuNestaVisita();
});
