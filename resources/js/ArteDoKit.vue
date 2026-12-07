<script setup>
/**
 * Arte do kit de datas com a marca do cliente por cima (ADR 0008 §10):
 * a ilustração é nossa e serve a todos; o logo, o nome e a cor do site
 * entram na faixa de baixo, que o desenho deixa calma de propósito.
 */
import { computed } from 'vue';
import { textoSobre } from './cor.js';

const ARTES = {
    natal: new URL('./artes/natal.svg', import.meta.url).href,
    'ano-novo': new URL('./artes/ano-novo.svg', import.meta.url).href,
};

const props = defineProps({
    arte: { type: String, required: true },
    alt: { type: String, default: '' },
    logo: { type: String, default: null },
    nome: { type: String, default: '' },
    cor: { type: String, default: '#1153A3' },
    /** Selo "Amostra" por cima (cliente sem o adicional, no painel). */
    amostra: { type: Boolean, default: false },
});

const url = computed(() => ARTES[props.arte] ?? null);
const corTexto = computed(() => textoSobre(props.cor));
</script>

<template>
    <figure v-if="url" class="avs-arte" :style="{ '--avs-marca': cor, '--avs-marca-texto': corTexto }">
        <img :src="url" :alt="alt" class="avs-arte-fundo" width="1200" height="675" decoding="async" />
        <figcaption v-if="logo || nome" class="avs-arte-faixa">
            <span v-if="logo" class="avs-arte-logo"><img :src="logo" alt="" /></span>
            <span v-if="nome" class="avs-arte-nome">{{ nome }}</span>
        </figcaption>
        <span v-if="amostra" class="avs-arte-amostra">Amostra</span>
    </figure>
</template>

<style scoped>
.avs-arte {
    /* A faixa escala com a largura da arte: miniatura no painel ou painel do visitante. */
    container-type: inline-size;
    position: relative;
    margin: 0;
    aspect-ratio: 16 / 9;
    overflow: hidden;
    border-radius: 12px;
    background: #0d1321;
}
.avs-arte-fundo {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.avs-arte-faixa {
    position: absolute;
    left: clamp(6px, 2.5cqi, 12px);
    right: clamp(6px, 2.5cqi, 12px);
    bottom: clamp(6px, 2.5cqi, 12px);
    display: flex;
    align-items: center;
    gap: clamp(6px, 2.5cqi, 12px);
    min-height: clamp(28px, 10cqi, 48px);
    padding: clamp(4px, 1.6cqi, 8px) clamp(8px, 3.2cqi, 16px) clamp(4px, 1.6cqi, 8px) clamp(4px, 1.6cqi, 8px);
    border-radius: 10px;
    background: var(--avs-marca);
    color: var(--avs-marca-texto);
    box-shadow: 0 6px 20px rgb(0 0 0 / 0.25);
}
.avs-arte-logo {
    display: grid;
    place-items: center;
    flex: none;
    width: clamp(22px, 8.4cqi, 40px);
    height: clamp(22px, 8.4cqi, 40px);
    border-radius: 8px;
    background: #ffffff;
    overflow: hidden;
}
.avs-arte-logo img {
    max-width: 85%;
    max-height: 85%;
    object-fit: contain;
}
.avs-arte-nome {
    font-weight: 700;
    font-size: clamp(11px, 3.2cqi, 15px);
    line-height: 1.25;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.avs-arte-amostra {
    position: absolute;
    top: 12px;
    right: 12px;
    padding: 4px 10px;
    border-radius: 9999px;
    background: rgb(0 0 0 / 0.65);
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
</style>
