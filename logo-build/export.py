"""Export final logo files (SVG + PNG) into the workspace."""
import io
import json
import os
import sys

from PIL import Image, ImageDraw
from playwright.sync_api import sync_playwright

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import logo_gen as lg
from compare import CHROME

OUT = sys.argv[1]
GOLD = "#E4A541"
BLACK = "#141414"
os.makedirs(OUT, exist_ok=True)

params = {k: (tuple(v) if isinstance(v, list) else v) for k, v in json.load(open(os.path.join(lg.HERE, "best_params.json"))).items()}
params.update(name_stroke=5, mono_stroke=4)
parts = lg.build(params)


def shot(page, svg_text, w, h, bg=None):
    page.set_viewport_size({"width": w, "height": h})
    body_bg = bg or "transparent"
    tag = svg_text.replace("<svg ", f'<svg width="{w}" height="{h}" ', 1)
    page.set_content(f"<html><body style='margin:0;background:{body_bg}'>{tag}</body></html>")
    return Image.open(io.BytesIO(page.screenshot(clip={"x": 0, "y": 0, "width": w, "height": h}, omit_background=bg is None)))


with sync_playwright() as p:
    br = p.chromium.launch(executable_path=CHROME)
    page = br.new_page()

    # tight ink bounds of the lockup, measured from a big transparent render
    probe = shot(page, lg.svg(parts, view=(0, 0, 1700, 1480)), 1700 * 2, 1480 * 2)
    x0, y0, x1, y1 = probe.getchannel("A").getbbox()
    x0, y0, x1, y1 = x0 / 2, y0 / 2, x1 / 2, y1 / 2
    pad = 12
    lock = (x0 - pad, y0 - pad, (x1 - x0) + 2 * pad, (y1 - y0) + 2 * pad)
    lock_bg = (x0 - 110, y0 - 110, (x1 - x0) + 220, (y1 - y0) + 220)
    cx, cy = parts["ring"]["cx"], parts["ring"]["cy"]
    half = parts["ring"]["r"] + parts["ring"]["w"] / 2 + 8
    emb = (cx - half, cy - half, 2 * half, 2 * half)
    half_bg = half * 1.45
    emb_bg = (cx - half_bg, cy - half_bg, 2 * half_bg, 2 * half_bg)
    print("lockup view", [round(v, 1) for v in lock])

    files = {
        "rosangela-logo-dourado.svg": lg.svg(parts, color=GOLD, view=lock),
        "rosangela-logo-preto.svg": lg.svg(parts, color=BLACK, view=lock),
        "rosangela-logo-dourado-fundo-preto.svg": lg.svg(parts, color=GOLD, bg="#000000", view=lock_bg),
        "rosangela-emblema-dourado.svg": lg.svg(parts, color=GOLD, view=emb, only="emblem"),
        "rosangela-emblema-dourado-fundo-preto.svg": lg.svg(parts, color=GOLD, bg="#000000", view=emb_bg, only="emblem"),
    }
    for name, text in files.items():
        open(os.path.join(OUT, name), "w", encoding="utf-8").write(text)

    W = 3000
    def png(svg_name, width, height=None):
        text = files[svg_name]
        vb = [float(v) for v in text.split('viewBox="')[1].split('"')[0].split()]
        h = height or round(width * vb[3] / vb[2])
        img = shot(page, text, width, h)
        img.save(os.path.join(OUT, svg_name.replace(".svg", ".png")))
        return img

    logo_gold = png("rosangela-logo-dourado.svg", W)
    logo_black = png("rosangela-logo-preto.svg", W)
    logo_bg = png("rosangela-logo-dourado-fundo-preto.svg", W)
    png("rosangela-emblema-dourado.svg", 1024, 1024)
    emb_bg_img = png("rosangela-emblema-dourado-fundo-preto.svg", 1024, 1024)
    # vector PDFs for print shops
    for svg_name in ("rosangela-logo-dourado-fundo-preto.svg", "rosangela-logo-preto.svg", "rosangela-emblema-dourado-fundo-preto.svg"):
        text = files[svg_name]
        vb = [float(v) for v in text.split('viewBox="')[1].split('"')[0].split()]
        wmm = 200.0; hmm = wmm * vb[3] / vb[2]
        page.set_content(f"<html><head><style>@page{{size:{wmm}mm {hmm:.2f}mm;margin:0}}html,body{{margin:0}}svg{{display:block;width:{wmm}mm;height:{hmm:.2f}mm}}</style></head><body>{text}</body></html>")
        page.pdf(path=os.path.join(OUT, svg_name.replace(".svg", ".pdf")), width=f"{wmm}mm", height=f"{hmm:.2f}mm", print_background=True, page_ranges="1")
    br.close()

# preview sheet for the client
S = 2400
sheet = Image.new("RGB", (S, 1500), "#F4F0EA")
d = ImageDraw.Draw(sheet)
d.rectangle((0, 0, S, 820), fill="#000000")
g = logo_gold.copy(); g.thumbnail((1900, 1000), Image.LANCZOS)
sheet.paste(g, ((S - g.width) // 2, (820 - g.height) // 2), g)
b = logo_black.copy(); b.thumbnail((1250, 600), Image.LANCZOS)
sheet.paste(b, (120, 820 + (680 - b.height) // 2), b)
e = emb_bg_img.convert("RGB").resize((440, 440), Image.LANCZOS)
mask = Image.new("L", e.size, 0); ImageDraw.Draw(mask).ellipse((0, 0, 440, 440), fill=255)
sheet.paste(e, (S - 120 - 440 - 380, 820 + 120), mask)
e2 = emb_bg_img.convert("RGB").resize((160, 160), Image.LANCZOS)
sheet.paste(e2, (1975, 820 + 120 + 220 - 80))
e3 = emb_bg_img.convert("RGB").resize((48, 48), Image.LANCZOS)
sheet.paste(e3, (2195, 820 + 120 + 220 - 24))
sheet.save(os.path.join(OUT, "preview-logo-rosangela.png"))
print("done", sorted(os.listdir(OUT)))
