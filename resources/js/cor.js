/**
 * Texto legível sobre a cor do cliente (CORE §2 "quando a cor vem do banco"):
 * a cor chega de fora, então o texto se calcula pelo contraste real.
 */
function canal(c) {
    const s = c / 255;
    return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
}

export function luminancia(hex) {
    const m = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(String(hex ?? '').trim());
    if (!m) return null;
    let h = m[1];
    if (h.length === 3) h = h.split('').map((x) => x + x).join('');
    const n = parseInt(h, 16);
    return 0.2126 * canal((n >> 16) & 255) + 0.7152 * canal((n >> 8) & 255) + 0.0722 * canal(n & 255);
}

export function contraste(a, b) {
    const [l1, l2] = [luminancia(a), luminancia(b)];
    if (l1 === null || l2 === null) return 1;
    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
}

/** Branco ou tinta escura, o que der mais contraste sobre a cor. */
export function textoSobre(cor, escuro = '#0d1321', claro = '#ffffff') {
    return contraste(cor, claro) >= contraste(cor, escuro) ? claro : escuro;
}
