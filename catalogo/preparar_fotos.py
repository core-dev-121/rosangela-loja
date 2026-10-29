"""Turn product photos from any source (AVIF, WebP, PNG, JPG; white or transparent background)
into the uniform JPEGs the importer expects: CODE-1.jpg, CODE-2.jpg...

Each photo is flattened on white, cropped to the product, scaled to a common size and centered on
a square white canvas, so the shop grid looks uniform and nothing is cut off by the square tiles.

Usage:
    python catalogo/preparar_fotos.py MAPA.json PASTA_ORIGEM PASTA_SAIDA

MAPA.json says which source file is which photo of which product, main photo first:
    {"81868": ["frente.avif", "lado.webp"], "81773": ["81773 a.jpg"]}
"""
import json
import os
import sys

from PIL import Image, ImageChops

SIZE = 1000          # final square, px
FILL = 0.88          # the product takes at most this share of the square
MAX_UPSCALE = 1.5    # small sources are enlarged at most this much (beyond that they just stay smaller)
MARGIN = 0.03        # extra white kept around the cropped product (soft shadows)


def prepare(path):
    src = Image.open(path).convert("RGBA")
    flat = Image.new("RGBA", src.size, "white")
    flat.alpha_composite(src)
    rgb = flat.convert("RGB")
    diff = ImageChops.difference(rgb, Image.new("RGB", rgb.size, "white")).convert("L").point(lambda v: 255 if v > 10 else 0)
    box = diff.getbbox() or (0, 0) + rgb.size
    pad = int(max(box[2] - box[0], box[3] - box[1]) * MARGIN)
    box = (max(0, box[0] - pad), max(0, box[1] - pad), min(rgb.width, box[2] + pad), min(rgb.height, box[3] + pad))
    crop = rgb.crop(box)
    scale = min(SIZE * FILL / crop.width, SIZE * FILL / crop.height, MAX_UPSCALE)
    crop = crop.resize((round(crop.width * scale), round(crop.height * scale)), Image.LANCZOS)
    canvas = Image.new("RGB", (SIZE, SIZE), "white")
    canvas.paste(crop, ((SIZE - crop.width) // 2, (SIZE - crop.height) // 2))
    return canvas


def main():
    if len(sys.argv) != 4:
        sys.exit(__doc__)
    mapa_path, origem, saida = sys.argv[1:]
    with open(mapa_path, encoding="utf-8") as f:
        mapa = json.load(f)
    os.makedirs(saida, exist_ok=True)
    total = 0
    for code, files in mapa.items():
        for n, name in enumerate(files, start=1):
            prepare(os.path.join(origem, name)).save(os.path.join(saida, f"{code}-{n}.jpg"), quality=88, optimize=True, progressive=True)
            total += 1
    print(f"{total} fotos em {saida}")


if __name__ == "__main__":
    main()
