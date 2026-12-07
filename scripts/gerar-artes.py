#!/usr/bin/env python3
"""Gera as artes do kit de datas (resources/js/artes/*.svg).

Arte nossa, vetorial, sem foto de banco (ADR 0008 §10). O terço de baixo fica
calmo de propósito: o componente ArteDoKit.vue põe ali a faixa com o logo, o
nome e a cor do site do cliente. Determinístico (semente fixa): rodar de novo
dá o mesmo arquivo. Uso: python3 scripts/gerar-artes.py
"""
import math
import random
from pathlib import Path

L, A = 1200, 675
DESTINO = Path(__file__).resolve().parent.parent / 'resources' / 'js' / 'artes'


def svg(conteudo: str, titulo: str) -> str:
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {L} {A}" role="img" '
        f'preserveAspectRatio="xMidYMid slice"><title>{titulo}</title>{conteudo}</svg>\n'
    )


def ramo(x, y, ang, comp, rnd, cor_escura, cor_clara):
    """Ramo de pinheiro: um eixo e agulhas dos dois lados."""
    partes = []
    dx, dy = math.cos(ang), math.sin(ang)
    x2, y2 = x + dx * comp, y + dy * comp
    partes.append(f'<path d="M{x:.0f} {y:.0f}L{x2:.0f} {y2:.0f}" stroke="#3b2a1a" stroke-width="6" stroke-linecap="round"/>')
    passos = int(comp / 9)
    for i in range(2, passos):
        t = i / passos
        px, py = x + dx * comp * t, y + dy * comp * t
        tam = 46 * (1 - t * 0.55)
        for lado in (-1, 1):
            a2 = ang + lado * (0.95 + rnd.uniform(-0.12, 0.12))
            qx, qy = px + math.cos(a2) * tam, py + math.sin(a2) * tam
            cor = cor_escura if (i + (lado > 0)) % 2 else cor_clara
            partes.append(f'<path d="M{px:.0f} {py:.0f}L{qx:.0f} {qy:.0f}" stroke="{cor}" stroke-width="5" stroke-linecap="round"/>')
    return ''.join(partes)


def bola(x, y_fio, comp, raio, cor, brilho):
    y = y_fio + comp
    return (
        f'<path d="M{x} {y_fio}V{y - raio}" stroke="#e8d9a8" stroke-width="2" opacity=".8"/>'
        f'<rect x="{x - raio * .3:.0f}" y="{y - raio - 12:.0f}" width="{raio * .6:.0f}" height="14" rx="3" fill="#d9b45a"/>'
        f'<circle cx="{x}" cy="{y}" r="{raio}" fill="{cor}"/>'
        f'<circle cx="{x - raio * .35:.0f}" cy="{y - raio * .35:.0f}" r="{raio * .28:.0f}" fill="{brilho}" opacity=".55"/>'
        f'<path d="M{x - raio} {y}Q{x} {y + raio * .45:.0f} {x + raio} {y}" stroke="{brilho}" stroke-width="3" fill="none" opacity=".45"/>'
    )


def estrela(x, y, r, cor, opac=1.0):
    pts = []
    for i in range(10):
        rr = r if i % 2 == 0 else r * 0.42
        a = -math.pi / 2 + i * math.pi / 5
        pts.append(f'{x + math.cos(a) * rr:.1f},{y + math.sin(a) * rr:.1f}')
    return f'<polygon points="{" ".join(pts)}" fill="{cor}" opacity="{opac}"/>'


def natal() -> str:
    rnd = random.Random(1225)
    c = [
        '<defs><radialGradient id="f" cx="50%" cy="30%" r="80%">'
        '<stop offset="0" stop-color="#1f5a3d"/><stop offset=".6" stop-color="#123b28"/>'
        '<stop offset="1" stop-color="#0a2418"/></radialGradient></defs>',
        f'<rect width="{L}" height="{A}" fill="url(#f)"/>',
    ]
    # neve fina ao fundo
    for _ in range(140):
        x, y, r = rnd.uniform(0, L), rnd.uniform(0, A * 0.95), rnd.uniform(1.2, 3.4)
        c.append(f'<circle cx="{x:.0f}" cy="{y:.0f}" r="{r:.1f}" fill="#ffffff" opacity="{rnd.uniform(.25, .7):.2f}"/>')
    # ramos nos cantos de cima
    for x, y, ang, comp in [(-20, 40, 0.18, 420), (-30, 150, 0.05, 300), (L + 20, 30, math.pi - 0.2, 430), (L + 30, 160, math.pi - 0.04, 290)]:
        c.append(ramo(x, y, ang, comp, rnd, '#1d6b45', '#2f8a5b'))
    # bolas penduradas
    for x, comp, raio, cor, brilho in [
        (170, 120, 34, '#c8323a', '#ffd6d0'), (300, 70, 26, '#d9b45a', '#fff4cf'),
        (900, 80, 28, '#d9b45a', '#fff4cf'), (1030, 130, 36, '#c8323a', '#ffd6d0'),
        (600, 40, 22, '#e8eef2', '#ffffff'),
    ]:
        c.append(bola(x, 0, comp, raio, cor, brilho))
    # estrelas douradas
    for x, y, r in [(470, 120, 16), (740, 90, 20), (610, 210, 26), (380, 250, 10), (830, 240, 12)]:
        c.append(estrela(x, y, r, '#f2cf6b'))
    # faixa de chão nevado (base calma para a faixa da marca)
    c.append(f'<path d="M0 {A * .78:.0f}Q{L * .25:.0f} {A * .72:.0f} {L * .5:.0f} {A * .77:.0f}T{L} {A * .74:.0f}V{A}H0Z" fill="#0d2f1f" opacity=".75"/>')
    return svg(''.join(c), 'Natal')


def fogo(x, y, r, cor, rnd, raios=22):
    p = []
    for i in range(raios):
        a = i * 2 * math.pi / raios + rnd.uniform(-.05, .05)
        r1, r2 = r * rnd.uniform(.25, .35), r * rnd.uniform(.85, 1.05)
        p.append(
            f'<path d="M{x + math.cos(a) * r1:.0f} {y + math.sin(a) * r1:.0f}L{x + math.cos(a) * r2:.0f} {y + math.sin(a) * r2:.0f}" '
            f'stroke="{cor}" stroke-width="4" stroke-linecap="round"/>'
        )
        p.append(f'<circle cx="{x + math.cos(a) * (r2 + 10):.0f}" cy="{y + math.sin(a) * (r2 + 10):.0f}" r="3" fill="{cor}"/>')
    p.append(f'<circle cx="{x}" cy="{y}" r="{r * .12:.0f}" fill="#fff6dc"/>')
    return f'<g opacity=".95">{"".join(p)}</g>'


def ano_novo() -> str:
    rnd = random.Random(2027)
    c = [
        '<defs><linearGradient id="f" x1="0" y1="0" x2="0" y2="1">'
        '<stop offset="0" stop-color="#0b1633"/><stop offset=".7" stop-color="#16244d"/>'
        '<stop offset="1" stop-color="#1d2c58"/></linearGradient></defs>',
        f'<rect width="{L}" height="{A}" fill="url(#f)"/>',
    ]
    for _ in range(120):
        x, y = rnd.uniform(0, L), rnd.uniform(0, A * .7)
        c.append(f'<circle cx="{x:.0f}" cy="{y:.0f}" r="{rnd.uniform(.8, 2.2):.1f}" fill="#ffffff" opacity="{rnd.uniform(.3, .8):.2f}"/>')
    for x, y, r, cor in [(220, 170, 120, '#f2cf6b'), (610, 110, 90, '#ff8fb1'), (960, 190, 135, '#7fd6ff'), (430, 300, 60, '#ffffff'), (790, 320, 55, '#f2cf6b')]:
        # rastro subindo até o estouro
        c.append(f'<path d="M{x - 30} {A * .8:.0f}Q{x - 10} {(y + A) / 2:.0f} {x} {y + r * .3:.0f}" stroke="{cor}" stroke-width="2" fill="none" opacity=".35" stroke-dasharray="6 10"/>')
        c.append(fogo(x, y, r, cor, rnd))
    cores = ['#f2cf6b', '#ff8fb1', '#7fd6ff', '#ffffff', '#c9a6ff']
    for _ in range(90):
        x, y = rnd.uniform(0, L), rnd.uniform(A * .05, A * .75)
        w, h, rot = rnd.uniform(6, 14), rnd.uniform(3, 6), rnd.uniform(0, 180)
        c.append(f'<rect x="{x:.0f}" y="{y:.0f}" width="{w:.0f}" height="{h:.0f}" rx="1.5" fill="{rnd.choice(cores)}" opacity=".85" transform="rotate({rot:.0f} {x:.0f} {y:.0f})"/>')
    c.append(f'<path d="M0 {A * .8:.0f}H{L}V{A}H0Z" fill="#0b1633" opacity=".55"/>')
    return svg(''.join(c), 'Ano Novo')


if __name__ == '__main__':
    DESTINO.mkdir(parents=True, exist_ok=True)
    for nome, gerar in [('natal', natal), ('ano-novo', ano_novo)]:
        (DESTINO / f'{nome}.svg').write_text(gerar(), encoding='utf-8')
        print(f'{nome}.svg: {(DESTINO / f"{nome}.svg").stat().st_size // 1024} KB')
