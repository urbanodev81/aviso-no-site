<script setup>
/**
 * O painel que o visitante vê (ADR 0008 §2–§5). Os avisos no ar abrem juntos,
 * "1 de 3", na primeira página da visita. Fechar volta pela frequência do dono;
 * "Não mostrar mais" só volta se o texto mudar, com "Atualizado em".
 * A escolha fica no localStorage (regra.js); nada vai para o servidor.
 *
 * CORE §10: Teleport para o body, véu de verdade, Esc fecha, foco preso no
 * diálogo e devolvido ao fechar, rolagem do fundo travada. O sistema que monta
 * o painel cuida do "uma superfície por vez" pelos eventos `abriu`/`fechou`.
 *
 * `previa`: o painel do dono mostra como fica, sem ler nem gravar a memória.
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ArteDoKit from './ArteDoKit.vue';
import { textoSobre } from './cor.js';
import './painel.css';
import { criarMemoria } from './regra.js';

const props = defineProps({
    avisos: { type: Array, default: () => [] },
    /** Chave estável do site no navegador (host ou slug). */
    site: { type: String, required: true },
    cor: { type: String, default: '#1153A3' },
    logo: { type: String, default: null },
    nome: { type: String, default: '' },
    previa: { type: Boolean, default: false },
    /** Atraso para abrir (ms): deixa a página aparecer antes. */
    atraso: { type: Number, default: 500 },
});

const emit = defineEmits(['abriu', 'fechou']);

const lista = ref([]);
const indice = ref(0);
const aberto = ref(false);
const vistos = new Set();
const caixa = ref(null);
let memoria = null;
let focoAnterior = null;
let temporizador = null;

const atual = computed(() => lista.value[indice.value] ?? null);
const total = computed(() => lista.value.length);
const corTexto = computed(() => textoSobre(props.cor));
const idTitulo = `avs-titulo-${Math.random().toString(36).slice(2, 8)}`;

function dataCurta(iso) {
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', timeZone: 'America/Sao_Paulo' });
}

function linkExterno(link) {
    return /^https?:\/\//i.test(link) && !link.startsWith(window.location.origin);
}

function abrir() {
    if (lista.value.length === 0) return;
    focoAnterior = document.activeElement;
    indice.value = 0;
    aberto.value = true;
    document.documentElement.style.overflow = 'hidden';
    memoria?.abriuNestaVisita();
    emit('abriu');
    nextTick(() => caixa.value?.focus());
}

function fechar() {
    if (!aberto.value) return;
    if (!props.previa && memoria) {
        for (const id of vistos) {
            const aviso = lista.value.find((a) => a.id === id);
            if (aviso) memoria.viu(aviso);
        }
    }
    vistos.clear();
    aberto.value = false;
    document.documentElement.style.overflow = '';
    emit('fechou');
    nextTick(() => focoAnterior?.focus?.());
}

function naoMostrarMais() {
    const aviso = atual.value;
    if (!aviso) return;
    if (!props.previa) memoria?.dispensar(aviso);
    vistos.delete(aviso.id);
    lista.value = lista.value.filter((a) => a.id !== aviso.id);
    if (lista.value.length === 0) {
        fechar();
        return;
    }
    indice.value = Math.min(indice.value, lista.value.length - 1);
    nextTick(() => caixa.value?.focus());
}

function ir(passo) {
    const novo = indice.value + passo;
    if (novo >= 0 && novo < lista.value.length) indice.value = novo;
}

function teclado(e) {
    if (!aberto.value) return;
    if (e.key === 'Escape') {
        e.preventDefault();
        fechar();
        return;
    }
    if (e.key === 'Tab' && caixa.value) {
        const focaveis = [...caixa.value.querySelectorAll('a[href], button:not([disabled])')];
        if (focaveis.length === 0) return;
        const primeiro = focaveis[0];
        const ultimo = focaveis[focaveis.length - 1];
        if (e.shiftKey && (document.activeElement === primeiro || document.activeElement === caixa.value)) {
            e.preventDefault();
            ultimo.focus();
        } else if (!e.shiftKey && document.activeElement === ultimo) {
            e.preventDefault();
            primeiro.focus();
        }
    }
}

watch(atual, (a) => {
    if (a && aberto.value) vistos.add(a.id);
});
watch(aberto, (v) => {
    if (v && atual.value) vistos.add(atual.value.id);
});

function preparar() {
    if (props.previa) {
        lista.value = props.avisos.map((a) => ({ ...a, atualizado: Boolean(a.atualizado) }));
        return;
    }
    memoria = criarMemoria(props.site);
    lista.value = memoria.paraMostrar(props.avisos);
    memoria.limpar(props.avisos.map((a) => a.id));
}

onMounted(() => {
    document.addEventListener('keydown', teclado);
    preparar();
    if (lista.value.length > 0) {
        temporizador = window.setTimeout(abrir, props.previa ? 0 : props.atraso);
    }
});

onBeforeUnmount(() => {
    window.clearTimeout(temporizador);
    document.removeEventListener('keydown', teclado);
    if (aberto.value) document.documentElement.style.overflow = '';
});

defineExpose({ abrir, fechar });
</script>

<template>
    <Teleport to="body">
        <div v-if="aberto && atual" class="avs-veu" data-lenis-prevent @click.self="fechar">
            <div
                ref="caixa"
                class="avs-caixa"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="idTitulo"
                tabindex="-1"
                :style="{ '--avs-marca': cor, '--avs-marca-texto': corTexto }"
            >
                <div class="avs-topo">
                    <span class="avs-contagem" aria-live="polite">
                        <template v-if="total > 1">Aviso {{ indice + 1 }} de {{ total }}</template>
                        <template v-else>Aviso</template>
                    </span>
                    <button type="button" class="avs-x" aria-label="Fechar aviso" @click="fechar">
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                    </button>
                </div>

                <div class="avs-corpo">
                    <ArteDoKit v-if="atual.kit" :arte="atual.kit.arte" :alt="atual.kit.alt" :logo="logo" :nome="nome" :cor="cor" />
                    <img
                        v-else-if="atual.imagem"
                        :src="atual.imagem.url"
                        :alt="atual.imagem.alt"
                        :width="atual.imagem.largura || undefined"
                        :height="atual.imagem.altura || undefined"
                        class="avs-imagem"
                        decoding="async"
                    />

                    <p v-if="atual.atualizado" class="avs-atualizado">Atualizado em {{ dataCurta(atual.atualizado_em) }}</p>
                    <h2 :id="idTitulo" class="avs-titulo">{{ atual.titulo }}</h2>
                    <p class="avs-texto">{{ atual.texto }}</p>

                    <a
                        v-if="atual.botao"
                        :href="atual.botao.link"
                        class="avs-botao"
                        :target="linkExterno(atual.botao.link) ? '_blank' : undefined"
                        :rel="linkExterno(atual.botao.link) ? 'noopener noreferrer' : undefined"
                        @click="fechar"
                    >{{ atual.botao.rotulo }}</a>
                </div>

                <div class="avs-rodape">
                    <button type="button" class="avs-dispensar" @click="naoMostrarMais">Não mostrar mais</button>
                    <div class="avs-nav">
                        <template v-if="total > 1">
                            <button type="button" class="avs-seta" aria-label="Aviso anterior" :disabled="indice === 0" @click="ir(-1)">
                                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </button>
                            <button type="button" class="avs-seta" aria-label="Próximo aviso" :disabled="indice === total - 1" @click="ir(1)">
                                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </button>
                        </template>
                        <button type="button" class="avs-fechar" @click="fechar">Fechar</button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
