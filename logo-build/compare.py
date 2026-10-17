"""Render candidate logos at the original 170x148 size and score them against the client's PNG."""
import io
import json
import os
import sys

from PIL import Image, ImageChops
from playwright.sync_api import sync_playwright

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import logo_gen as lg

HERE = os.path.dirname(os.path.abspath(__file__))
CHROME = r"C:\Program Files\Google\Chrome\Application\chrome.exe"
ORIG = Image.open(os.path.join(HERE, "client_image.png")).convert("L")
REGIONS = {"name": (44, 60, 158, 77), "sub": (54, 76, 148, 86), "ring+mono": (12, 60, 40, 88), "mark": (22, 64, 30, 71), "monoR": (18, 70, 34, 80)}


def render(page, svg_text, w=170, h=148, scale=1):
    page.set_viewport_size({"width": w, "height": h})
    html = f"<html><body style='margin:0;background:#000'><div style='width:{w}px;height:{h}px'>{svg_text.replace('<svg ', f'<svg width=\"{w}\" height=\"{h}\" ', 1)}</div></body></html>"
    page.set_content(html)
    return Image.open(io.BytesIO(page.screenshot(clip={"x": 0, "y": 0, "width": w, "height": h})))


def score(img):
    g = img.convert("L")
    out = {}
    for k, box in REGIONS.items():
        a = ORIG.crop(box); b = g.crop(box)
        diff = ImageChops.difference(a, b)
        out[k] = round(sum(diff.getdata()) / (a.width * a.height), 2)
    return out


def sheet(img, path, box=(8, 56, 162, 92), z=6):
    a = Image.open(os.path.join(HERE, "client_image.png")).convert("RGB").crop(box); b = img.convert("RGB").crop(box)
    d = ImageChops.difference(a, b)
    W, H = a.width * z, a.height * z
    s = Image.new("RGB", (W, H * 3 + 8), (40, 40, 40))
    for i, im in enumerate((a, b, d)):
        s.paste(im.resize((W, H), Image.NEAREST), (0, i * (H + 4)))
    s.save(path)


if __name__ == "__main__":
    variants = json.loads(sys.argv[1]) if len(sys.argv) > 1 else {"base": {}}
    with sync_playwright() as p:
        br = p.chromium.launch(executable_path=CHROME)
        page = br.new_page()
        for name, params in variants.items():
            parts = lg.build(params)
            img = render(page, lg.svg(parts, bg="#000"))
            sc = score(img)
            print(name, sc, "total", round(sum(sc.values()), 2), {k: {kk: round(vv, 2) for kk, vv in v.items()} for k, v in parts["info"].items()})
            sheet(img, os.path.join(HERE, f"cmp_{name}.png"))
        br.close()
