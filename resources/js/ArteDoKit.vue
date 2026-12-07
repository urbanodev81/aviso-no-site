<script setup>
/**
 * Arte do kit de datas com a marca do cliente por cima (ADR 0008 §10):
 * a ilustração é nossa e serve a todos; o logo, o nome e a cor do site
 * entram na faixa de baixo, que o desenho deixa calma de propósito.
 */
import { computed } from 'vue';
import { textoSobre } from './cor.js';
import './painel.css';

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
