"""Placeholder product illustrations for the store mockup (replaced by real photos later)."""
import math
import os
import re
import sys

OUT = sys.argv[1]
EMBLEM_SRC = os.path.join(OUT, "emblema-dourado.svg")

METALS = {
    "gold": ["#FBE3A1", "#E4B04E", "#A8741F", "#F1CD7A", "#B9852C"],
    "silver": ["#FFFFFF", "#D3D6DA", "#8E949B", "#EEF0F2", "#A3A8AE"],
    "rose": ["#FCE0D2", "#E0A58A", "#A86A52", "#F2C3AE", "#B97A61"],
}


def metal_defs(m, gid):
    c = METALS[m]
    return f"""<linearGradient id="{gid}" x1="0" y1="0" x2="1" y2="1">
  <stop offset="0" stop-color="{c[0]}"/><stop offset=".35" stop-color="{c[1]}"/>
  <stop offset=".6" stop-color="{c[2]}"/><stop offset=".85" stop-color="{c[3]}"/><stop offset="1" stop-color="{c[4]}"/></linearGradient>"""


def shadow(cx, cy, rx, ry, op=0.18):
    return f"""<radialGradient id="sh"><stop offset="0" stop-color="#000" stop-opacity="{op}"/><stop offset="1" stop-color="#000" stop-opacity="0"/></radialGradient>
<ellipse cx="{cx}" cy="{cy}" rx="{rx}" ry="{ry}" fill="url(#sh)"/>"""


def svg(body, view="0 0 400 400"):
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{view}">{body}</svg>\n'


def watch(metal, dial_a, dial_b, mark, view="0 0 400 400"):
    d = [f"<defs>{metal_defs(metal, 'm')}"
         f"<radialGradient id='dial' cx='.4' cy='.35' r='.8'><stop offset='0' stop-color='{dial_a}'/><stop offset='1' stop-color='{dial_b}'/></radialGradient>"
         "<linearGradient id='glass' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='#fff' stop-opacity='.35'/><stop offset='.45' stop-color='#fff' stop-opacity='0'/></linearGradient></defs>"]
    d.append(shadow(206, 382, 120, 12))
    # bracelet links
    for y0, y1, sgn in ((14, 118, -1), (282, 386, 1)):
        d.append(f"<path d='M150 {y0}H250L{258 if sgn<0 else 250} {y1}H{142 if sgn<0 else 150}Z' fill='url(#m)'/>")
        n = 6
        for i in range(1, n):
            y = y0 + (y1 - y0) * i / n
            d.append(f"<line x1='146' y1='{y:.0f}' x2='254' y2='{y:.0f}' stroke='{METALS[metal][2]}' stroke-opacity='.55' stroke-width='2'/>")
        d.append(f"<line x1='183' y1='{y0}' x2='183' y2='{y1}' stroke='{METALS[metal][2]}' stroke-opacity='.4' stroke-width='2'/>")
        d.append(f"<line x1='217' y1='{y0}' x2='217' y2='{y1}' stroke='{METALS[metal][2]}' stroke-opacity='.4' stroke-width='2'/>")
    # lugs + case
    d.append("<rect x='138' y='100' width='124' height='200' rx='30' fill='url(#m)'/>")
    d.append("<rect x='300' y='186' width='16' height='28' rx='4' fill='url(#m)'/>")
    d.append("<circle cx='200' cy='200' r='108' fill='url(#m)'/>")
    d.append(f"<circle cx='200' cy='200' r='96' fill='none' stroke='{METALS[metal][2]}' stroke-width='3' stroke-opacity='.6'/>")
    d.append("<circle cx='200' cy='200' r='90' fill='url(#dial)'/>")
    for i in range(60):
        a = math.radians(i * 6)
        r0, r1, w = (72, 84, 0) if i % 5 else (66, 84, 1)
        if i % 5 == 0:
            continue
        x0, y0 = 200 + r0 * math.sin(a) + 0, 200 - r0 * math.cos(a)
        r0 = 80
        x0, y0 = 200 + r0 * math.sin(a), 200 - r0 * math.cos(a)
        x1, y1 = 200 + 84 * math.sin(a), 200 - 84 * math.cos(a)
        d.append(f"<line x1='{x0:.1f}' y1='{y0:.1f}' x2='{x1:.1f}' y2='{y1:.1f}' stroke='{mark}' stroke-opacity='.45' stroke-width='1.2'/>")
    for h in range(12):
        if h == 3:
            continue
        ang = h * 30
        wdt = 7 if h == 0 else 5
        hgt = 20 if h in (0, 6, 9) else 15
        d.append(f"<rect x='{200 - wdt/2}' y='{200 - 82}' width='{wdt}' height='{hgt}' fill='url(#m)' transform='rotate({ang} 200 200)'/>")
    d.append(f"<rect x='255' y='191' width='24' height='18' rx='2' fill='#fff' stroke='url(#m)' stroke-width='2.5'/><text x='267' y='205' font-family='Montserrat,Arial' font-size='12' font-weight='600' text-anchor='middle' fill='#222'>16</text>")
    d.append(f"<circle cx='200' cy='245' r='17' fill='none' stroke='{mark}' stroke-opacity='.35' stroke-width='1.5'/>")
    d.append(f"<line x1='200' y1='245' x2='200' y2='233' stroke='{mark}' stroke-width='1.5'/>")
    # hands at 10:10
    d.append("<path d='M200 206L196 200L200 142L204 200Z' fill='url(#m)' stroke='#00000033' stroke-width='.6' transform='rotate(-58 200 200)'/>")
    d.append("<path d='M200 208L197 200L200 124L203 200Z' fill='url(#m)' stroke='#00000033' stroke-width='.6' transform='rotate(58 200 200)'/>")
    d.append(f"<line x1='200' y1='222' x2='200' y2='130' stroke='#B23A2A' stroke-width='1.4' transform='rotate(196 200 200)'/>")
    d.append("<circle cx='200' cy='200' r='5' fill='url(#m)'/>")
    d.append("<circle cx='200' cy='200' r='90' fill='url(#glass)'/>")
    return svg("".join(d), view)


def sunglasses(frame_metal, lens_a, lens_b):
    d = [f"<defs>{metal_defs(frame_metal, 'm')}<linearGradient id='lens' x1='0' y1='0' x2='0' y2='1'><stop offset='0' stop-color='{lens_a}'/><stop offset='1' stop-color='{lens_b}'/></linearGradient>"
         "<linearGradient id='hl' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='#fff' stop-opacity='.4'/><stop offset='.5' stop-color='#fff' stop-opacity='0'/></linearGradient></defs>"]
    d.append(shadow(200, 300, 170, 12, .14))
    lens = "M{x} 150 h108 q14 0 14 14 v52 q0 46 -46 46 h-44 q-46 0 -46 -46 v-52 q0 -14 14 -14z"
    for x in (52, 226):
        p = lens.format(x=x)
        d.append(f"<path d='{p}' fill='url(#lens)' stroke='url(#m)' stroke-width='7'/>")
        d.append(f"<path d='{p}' fill='url(#hl)'/>")
    d.append("<path d='M174 166 Q200 150 226 166' fill='none' stroke='url(#m)' stroke-width='6'/>")
    d.append("<path d='M38 160 L18 150 M362 160 L382 150' stroke='url(#m)' stroke-width='8' stroke-linecap='round'/>")
    return svg("".join(d))


def ring():
    d = [f"<defs>{metal_defs('gold', 'm')}<linearGradient id='gem' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='#ffffff'/><stop offset='.5' stop-color='#dfe9f3'/><stop offset='1' stop-color='#a9bccf'/></linearGradient></defs>"]
    d.append(shadow(200, 352, 120, 12))
    d.append("<ellipse cx='200' cy='262' rx='112' ry='76' fill='none' stroke='url(#m)' stroke-width='22'/>")
    d.append("<ellipse cx='200' cy='262' rx='98' ry='64' fill='none' stroke='#00000022' stroke-width='3'/>")
    d.append("<path d='M176 196 L170 168 M224 196 L230 168 M190 196 L188 160 M210 196 L212 160' stroke='url(#m)' stroke-width='6' stroke-linecap='round'/>")
    d.append("<path d='M152 150 L176 122 H224 L248 150 L200 214 Z' fill='url(#gem)' stroke='#9fb1c4' stroke-width='1.5'/>")
    d.append("<path d='M152 150 H248 M176 122 L188 150 L200 122 L212 150 L224 122 M188 150 L200 214 L212 150' fill='none' stroke='#9fb1c4' stroke-width='1.2'/>")
    d.append("<path d='M166 138 L176 126' stroke='#fff' stroke-width='3' stroke-linecap='round' opacity='.9'/>")
    return svg("".join(d))


def necklace():
    d = [f"<defs>{metal_defs('gold', 'm')}</defs>"]
    d.append(shadow(200, 372, 70, 8))
    d.append("<path d='M70 20 Q90 230 200 268 Q310 230 330 20' fill='none' stroke='url(#m)' stroke-width='5' stroke-dasharray='7 4' stroke-linecap='round'/>")
    d.append("<circle cx='200' cy='272' r='7' fill='none' stroke='url(#m)' stroke-width='4'/>")
    d.append("<path d='M200 282 C186 300 168 330 176 350 C182 366 218 366 224 350 C232 330 214 300 200 282Z' fill='url(#m)'/>")
    d.append("<path d='M192 306 C184 320 180 334 184 344' stroke='#fff' stroke-opacity='.6' stroke-width='3' fill='none' stroke-linecap='round'/>")
    return svg("".join(d))


def earrings():
    d = [f"<defs>{metal_defs('gold', 'm')}</defs>"]
    d.append(shadow(200, 360, 150, 10))
    for cx in (118, 282):
        d.append(f"<circle cx='{cx}' cy='126' r='11' fill='url(#m)'/>")
        d.append(f"<circle cx='{cx}' cy='214' r='76' fill='none' stroke='url(#m)' stroke-width='13'/>")
        d.append(f"<path d='M{cx-54} {214-54} A76 76 0 0 1 {cx+17} 140' fill='none' stroke='#fff' stroke-opacity='.5' stroke-width='4' stroke-linecap='round'/>")
    return svg("".join(d))


def bracelet():
    d = [f"<defs>{metal_defs('silver', 'm')}{metal_defs('gold', 'g')}</defs>"]
    d.append(shadow(200, 330, 150, 12))
    d.append("<ellipse cx='200' cy='220' rx='140' ry='80' fill='none' stroke='url(#m)' stroke-width='16'/>")
    for i in range(13):
        a = math.radians(200 + i * 11.5)
        x, y = 200 + 140 * math.cos(a), 220 - 80 * math.sin(a)
        d.append(f"<circle cx='{x:.1f}' cy='{y:.1f}' r='7' fill='#ffffff' stroke='url(#g)' stroke-width='2.5'/>")
    return svg("".join(d))


def emblem_group(transform, color="#E4A541"):
    s = open(EMBLEM_SRC, encoding="utf-8").read()
    inner = re.search(r"</title>(.*)</svg>", s, re.S).group(1).replace("#E4A541", color)
    return f"<g transform='{transform}'>{inner}</g>"


def certificate():
    d = ["<defs><linearGradient id='paper' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='#FFFDF8'/><stop offset='1' stop-color='#F1E9DA'/></linearGradient></defs>"]
    d.append(shadow(200, 352, 150, 10))
    d.append("<rect x='60' y='60' width='280' height='280' rx='6' fill='url(#paper)' stroke='#D9C6A2' stroke-width='2' transform='rotate(-4 200 200)'/>")
    g = ["<rect x='76' y='76' width='248' height='248' fill='none' stroke='#C9A15A' stroke-width='1.5'/>"]
    g.append(emblem_group("translate(200 128) scale(.24) translate(-259 -737)", "#B98A3A"))
    g.append("<text x='200' y='190' font-family='Marcellus,Georgia,serif' font-size='17' text-anchor='middle' fill='#2A2218' letter-spacing='1'>Certificado de</text>")
    g.append("<text x='200' y='212' font-family='Marcellus,Georgia,serif' font-size='17' text-anchor='middle' fill='#2A2218' letter-spacing='1'>Autenticidade</text>")
    for i, y in enumerate((240, 258, 276)):
        g.append(f"<line x1='110' y1='{y}' x2='290' y2='{y}' stroke='#CDBB98' stroke-width='1.2'/>")
    g.append("<text x='110' y='236' font-family='Montserrat,Arial' font-size='8' fill='#8A7350' letter-spacing='1'>Nº DE SÉRIE</text>")
    g.append("<circle cx='270' cy='298' r='14' fill='#B98A3A' opacity='.85'/>")
    d.append(f"<g transform='rotate(-4 200 200)'>{''.join(g)}</g>")
    return svg("".join(d))


def giftbox():
    d = ["<defs><linearGradient id='box' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='#2A2724'/><stop offset='1' stop-color='#0D0C0B'/></linearGradient>"
         "<linearGradient id='lid' x1='0' y1='0' x2='0' y2='1'><stop offset='0' stop-color='#34302C'/><stop offset='1' stop-color='#1A1816'/></linearGradient></defs>"]
    d.append(shadow(200, 340, 150, 12))
    d.append("<path d='M70 170 L200 214 L330 170 L330 300 L200 344 L70 300Z' fill='url(#box)'/>")
    d.append("<path d='M200 214 L200 344' stroke='#000' stroke-opacity='.5' stroke-width='2'/>")
    d.append("<path d='M60 150 L200 104 L340 150 L200 196Z' fill='url(#lid)'/>")
    d.append("<path d='M60 150 L200 196 L340 150 L340 172 L200 218 L60 172Z' fill='#151311'/>")
    d.append(emblem_group("translate(200 150) scale(.26 .15) translate(-259 -737)"))
    return svg("".join(d))


files = {
    "relogio-dourado.svg": watch("gold", "#FBF3E2", "#E8D3A8", "#5A4320"),
    "relogio-dourado-detalhe.svg": watch("gold", "#FBF3E2", "#E8D3A8", "#5A4320", view="95 95 210 210"),
    "relogio-dourado-pulseira.svg": watch("gold", "#FBF3E2", "#E8D3A8", "#5A4320", view="110 230 180 180"),
    "relogio-prata.svg": watch("silver", "#2B3440", "#0F141B", "#E9EDF2"),
    "relogio-rose.svg": watch("rose", "#FFFFFF", "#EFE7E2", "#6B4B3E"),
    "relogio-verde.svg": watch("gold", "#1F4A3A", "#0E2A20", "#F3E3B5"),
    "oculos-dourado.svg": sunglasses("gold", "#6B4630", "#2A1A12"),
    "oculos-preto.svg": sunglasses("silver", "#3A3F45", "#0E1013"),
    "anel-solitario.svg": ring(),
    "colar-gota.svg": necklace(),
    "brinco-argola.svg": earrings(),
    "pulseira-zirconia.svg": bracelet(),
    "certificado.svg": certificate(),
    "embalagem.svg": giftbox(),
}
for name, text in files.items():
    open(os.path.join(OUT, name), "w", encoding="utf-8").write(text)
print(len(files), "files")
