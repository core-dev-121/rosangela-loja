"""Read the store's product spreadsheet, check it, and write produtos.json for loja/setup/import.php.

Usage:
    python importar.py Planilha.xlsx [--fotos PASTA] [--saida PASTA] [--incluir-exemplos]

Accepts the template (catalogo/Planilha-de-Produtos-Rosangela.xlsx) or a CSV/XLSX export whose
headers match one of the aliases below. Rows with the same "Código do modelo" become one product
with variations. Photos are matched by file name: CODIGO-1.jpg, CODIGO-2.jpg... (variation SKU or
model code). Problems are listed per spreadsheet line in relatorio.txt; rows with errors are skipped.
"""
import argparse
import csv
import json
import os
import re
import shutil
import sys
import unicodedata

from openpyxl import load_workbook

IMAGE_EXT = (".jpg", ".jpeg", ".png", ".webp")

# field -> accepted headers (compared without accents, case or "*")
ALIASES = {
    "sku": ["codigo (sku)", "codigo", "sku", "referencia", "ref", "cod", "cod. produto", "codigo do produto"],
    "name": ["nome do produto", "nome", "produto", "descricao do produto"],
    "category": ["categoria", "grupo", "departamento"],
    "subcategory": ["subcategoria", "subgrupo"],
    "brand": ["marca", "fabricante"],
    "price": ["preco (r$)", "preco", "preco de venda", "valor", "valor de venda", "preco venda"],
    "sale_price": ["preco promocional (r$)", "preco promocional", "promocao"],
    "stock": ["estoque", "quantidade", "qtd", "saldo", "estoque atual"],
    "gender": ["genero", "sexo"],
    "color": ["cor"],
    "dial": ["cor do mostrador", "mostrador"],
    "size": ["tamanho", "tam", "aro", "tamanho da caixa"],
    "material": ["material"],
    "lens_stone": ["lente / pedra", "lente", "pedra"],
    "model": ["codigo do modelo", "modelo", "codigo pai"],
    "warranty": ["garantia de fabrica", "garantia"],
    "weight": ["peso com embalagem (g)", "peso (g)", "peso"],
    "description": ["descricao"],
    "specs": ["especificacoes", "caracteristicas"],
    "featured": ["destaque na home?", "destaque"],
}

CATEGORIES = {
    "relogios": ("relogios", "Relógios"),
    "relogio": ("relogios", "Relógios"),
    "oculos solares": ("oculos-solares", "Óculos Solares"),
    "oculos": ("oculos-solares", "Óculos Solares"),
    "oculos de sol": ("oculos-solares", "Óculos Solares"),
    "joias": ("joias", "Joias"),
    "joia": ("joias", "Joias"),
    "semijoias": ("semijoias", "Semijoias"),
    "semijoia": ("semijoias", "Semijoias"),
    "semi joias": ("semijoias", "Semijoias"),
}
SUBCATEGORIES = {
    "relogios": {"masculinos": "relogios-masculinos", "masculino": "relogios-masculinos", "femininos": "relogios-femininos", "feminino": "relogios-femininos"},
    "oculos-solares": {"masculinos": "oculos-masculinos", "masculino": "oculos-masculinos", "femininos": "oculos-femininos", "feminino": "oculos-femininos"},
    "joias": {"aneis": "joias-aneis", "anel": "joias-aneis", "brincos": "joias-brincos", "brinco": "joias-brincos", "colares": "joias-colares", "colar": "joias-colares", "pulseiras": "joias-pulseiras", "pulseira": "joias-pulseiras"},
}
SUBCATEGORIES["semijoias"] = {k: v.replace("joias-", "semijoias-") for k, v in SUBCATEGORIES["joias"].items()}

# Example rows shipped in the template (skipped unless --incluir-exemplos).
EXAMPLE_SKUS = {"RC-3621-CH", "RC-3621-VD", "OC-1201", "SJ-0201"}


def plain(text):
    text = unicodedata.normalize("NFKD", str(text or "")).encode("ascii", "ignore").decode()
    return re.sub(r"\s+", " ", text.replace("*", "")).strip().lower()


def cell(value):
    if value is None:
        return ""
    if isinstance(value, float) and value.is_integer():
        return str(int(value))
    return str(value).strip()


def parse_money(value):
    """'1.890,00', '1,890,00', 'R$ 1890', '1890.5', 1890.0 -> number; '' -> None.

    The last separator is the decimal one when 1-2 digits follow it; every other separator
    is a thousands mark (so the common typo '3,435,81' reads as 3435.81).
    """
    if value in (None, ""):
        return None
    if isinstance(value, (int, float)):
        return float(value)
    text = re.sub(r"[^\d,.\-]", "", str(value))
    if not text:
        return None
    m = re.search(r"[.,](\d{1,2})$", text)
    if m:
        text = re.sub(r"[.,]", "", text[:m.start()]) + "." + m.group(1)
    else:
        text = re.sub(r"[.,]", "", text)
    return float(text)


def tidy(key, value, category):
    """Normalize attribute values so the shop filters don't split '57 MM', '57mm' and '57'."""
    value = re.sub(r"\s+", " ", value).strip(" .")
    if key == "size" and category in ("relogios", "oculos-solares"):
        m = re.fullmatch(r"(\d+(?:[.,]\d+)?)\s*(?:mm)?", value, re.I)
        if m:
            return m.group(1) + " mm"
    return value[:1].upper() + value[1:]


def parse_int(value):
    if value in (None, ""):
        return None
    if isinstance(value, (int, float)):
        return int(value)
    digits = re.sub(r"[^\d\-]", "", str(value))
    return int(digits) if digits else None


def read_rows(path):
    """Yield (line_number, {header: value}) from the 'Produtos' sheet (or first sheet) or a CSV."""
    if path.lower().endswith(".csv"):
        with open(path, encoding="utf-8-sig", newline="") as f:
            sample = f.read(4096)
            f.seek(0)
            dialect = csv.Sniffer().sniff(sample, delimiters=";,\t")
            reader = csv.reader(f, dialect)
            headers = next(reader)
            for i, row in enumerate(reader, start=2):
                yield i, dict(zip(headers, row))
        return
    wb = load_workbook(path, data_only=True, read_only=True)
    ws = wb["Produtos"] if "Produtos" in wb.sheetnames else wb.worksheets[0]
    rows = ws.iter_rows(values_only=True)
    headers = [cell(h) for h in next(rows)]
    for i, row in enumerate(rows, start=2):
        yield i, dict(zip(headers, row))


def map_headers(headers):
    lookup = {}
    for field, names in ALIASES.items():
        for h in headers:
            if plain(h) in names and field not in lookup.values():
                lookup[h] = field
                break
    return lookup


def find_images(folder, code):
    """Files named CODE.jpg or CODE-<n>.jpg, sorted by n."""
    if not folder or not code:
        return []
    found = []
    pattern = re.compile(r"^" + re.escape(code.lower()) + r"(?:[-_ ](\d+))?$")
    for name in os.listdir(folder):
        stem, ext = os.path.splitext(name)
        if ext.lower() not in IMAGE_EXT:
            continue
        m = pattern.match(stem.lower())
        if m:
            found.append((int(m.group(1) or 0), name))
    return [name for _, name in sorted(found)]


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("planilha")
    ap.add_argument("--fotos", help="pasta com as fotos (CODIGO-1.jpg...)")
    ap.add_argument("--saida", default="importacao", help="pasta de saída (produtos.json, fotos, relatorio.txt)")
    ap.add_argument("--incluir-exemplos", action="store_true", help="não pular as linhas de exemplo da planilha modelo")
    args = ap.parse_args()

    problems, rows, seen_sku = [], [], {}
    mapping = None
    for line, raw in read_rows(args.planilha):
        if mapping is None:
            mapping = map_headers(raw.keys())
            missing = [f for f in ("sku", "name", "price") if f not in mapping.values()]
            if missing:
                sys.exit("Colunas obrigatórias não encontradas: " + ", ".join(missing) + "\nCabeçalhos lidos: " + ", ".join(map(str, raw.keys())))
        r = {field: raw.get(h) for h, field in mapping.items()}
        if not any(cell(v) for v in r.values()):
            continue
        sku = cell(r.get("sku")).upper()
        if sku in EXAMPLE_SKUS and not args.incluir_exemplos:
            continue
        errs = []
        name = cell(r.get("name"))
        if not sku:
            errs.append("falta o Código (SKU)")
        if not name:
            errs.append("falta o Nome do produto")
        cat = CATEGORIES.get(plain(r.get("category")))
        if not cat:
            errs.append(f"categoria inválida: \"{cell(r.get('category'))}\" (use Relógios, Óculos Solares, Joias ou Semijoias)")
        sub_slug = None
        if cat and cell(r.get("subcategory")):
            sub_slug = SUBCATEGORIES[cat[0]].get(plain(r.get("subcategory")))
            if not sub_slug:
                errs.append(f"subcategoria \"{cell(r.get('subcategory'))}\" não existe em {cat[1]}")
        try:
            price = parse_money(r.get("price"))
            sale = parse_money(r.get("sale_price"))
        except ValueError:
            price, sale = None, None
            errs.append("preço com formato inválido")
        if not price or price <= 0:
            errs.append("falta o Preço")
        if sale is not None and price and sale >= price:
            errs.append("preço promocional precisa ser menor que o preço normal")
        stock = parse_int(r.get("stock"))
        if "stock" in mapping.values() and stock is None:
            errs.append("falta o Estoque")
        if sku in seen_sku:
            errs.append(f"código repetido (também na linha {seen_sku[sku]})")
        if errs:
            problems.append((line, sku or "?", errs))
            continue
        seen_sku[sku] = line
        attrs = {k: tidy(k, cell(r.get(k)), cat[0]) for k in ("gender", "color", "dial", "size", "material", "lens_stone") if cell(r.get(k))}
        if cat[0] == "oculos-solares" and "dial" in attrs:
            # Sunglasses have no dial: that column was used for the lens color, and
            # "Lente / Pedra" for the lens type (degradê, sólido...), shown as its own line.
            lens_type = attrs.pop("lens_stone", None)
            attrs["lens_stone"] = attrs.pop("dial")
            if lens_type:
                attrs["lens_type"] = lens_type
        warranty = cell(r.get("warranty"))
        if warranty.isdigit():
            warranty += " meses"
        rows.append({
            "line": line,
            "sku": sku,
            "name": name,
            "category": cat[0],
            "categories": [sub_slug or cat[0]],
            "brand": cell(r.get("brand")),
            "price": round(price, 2),
            "sale_price": round(sale, 2) if sale else None,
            "stock": stock,
            "attrs": attrs,
            "model": re.sub(r"\s+", " ", cell(r.get("model"))).upper(),
            "warranty": warranty,
            "weight_g": parse_int(r.get("weight")),
            "description": cell(r.get("description")),
            "specs": [s.strip() for s in re.split(r"[;\n]", cell(r.get("specs"))) if s.strip()],
            "featured": plain(r.get("featured")) in ("sim", "s", "x", "yes"),
        })

    # group variations by model code
    groups = {}
    for row in rows:
        groups.setdefault(row["model"] or row["sku"], []).append(row)

    os.makedirs(args.saida, exist_ok=True)
    photo_out = os.path.join(args.saida, "fotos")
    if args.fotos:
        os.makedirs(photo_out, exist_ok=True)
    used_photos, products, no_photo = set(), [], []

    def take(code):
        names = find_images(args.fotos, code)
        for n in names:
            if n not in used_photos:
                shutil.copy2(os.path.join(args.fotos, n), os.path.join(photo_out, n))
                used_photos.add(n)
        return names

    for code, items in groups.items():
        first = items[0]
        if len(items) == 1:
            # a model code on a single row is just the manufacturer's reference: simple product
            images = take(first["sku"]) or (take(first["model"]) if first["model"] else [])
            products.append({**first, "type": "simple", "images": images})
            if not images:
                no_photo.append(first["sku"])
            continue
        # attributes that change between the rows become the variation options; one left
        # blank on some rows but identical on the others is treated as the same for all
        keys = sorted({k for it in items for k in it["attrs"]})
        varying = [k for k in keys if len({it["attrs"][k] for it in items if k in it["attrs"]}) > 1]
        # options that change together on every row (frame color + lens color of the same model)
        # would let the customer pick combinations that don't exist: offer one choice, list the rest
        together = {}
        if len(varying) > 1 and all(len({it["attrs"].get(k, "") for it in items}) == len(items) for k in varying):
            keep = next(k for k in ("color", "dial", "size", "material", "lens_stone") if k in varying)
            together = {k: list(dict.fromkeys(it["attrs"][k] for it in items if k in it["attrs"])) for k in varying if k != keep}
            varying = [keep]
        for k in keys:
            if k not in varying and k not in together:
                value = next(it["attrs"][k] for it in items if k in it["attrs"])
                for it in items:
                    it["attrs"].setdefault(k, value)
        if not varying:
            problems.append((first["line"], code, [f"as linhas do modelo {code} não diferem em cor, tamanho, material ou lente/pedra"]))
            continue
        combos = {}
        for it in items:
            key = tuple(it["attrs"].get(k, "") for k in varying)
            if key in combos:
                problems.append((it["line"], it["sku"], [f"mesma combinação de opções que a linha {combos[key]} no modelo {code}"]))
            combos[key] = it["line"]
        parent_images = take(code)
        variations = []
        for it in items:
            v_images = take(it["sku"])
            variations.append({k: it[k] for k in ("sku", "price", "sale_price", "stock", "weight_g", "line")} | {"options": {k: it["attrs"].get(k, "") for k in varying}, "image": v_images[0] if v_images else None})
            parent_images += [n for n in v_images if n not in parent_images]
        if not parent_images:
            no_photo.append(code)
        fixed = {k: first["attrs"][k] for k in keys if k not in varying and k not in together and k in first["attrs"]} | together
        products.append({
            "type": "variable",
            "sku": code,
            "name": first["name"],
            "category": first["category"],
            "categories": sorted({c for it in items for c in it["categories"]}),
            "brand": first["brand"],
            "attrs": fixed,
            "variation_attrs": varying,
            "variations": variations,
            "warranty": first["warranty"],
            "description": first["description"],
            "specs": first["specs"],
            "featured": any(it["featured"] for it in items),
            "images": parent_images,
        })

    with open(os.path.join(args.saida, "produtos.json"), "w", encoding="utf-8") as f:
        json.dump({"products": products}, f, ensure_ascii=False, indent=1)

    unused = sorted(set(os.listdir(args.fotos)) - used_photos) if args.fotos else []
    report = [f"Produtos prontos para importar: {len(products)} ({sum(p['type'] == 'variable' for p in products)} com variações)",
              f"Linhas com problema (não importadas): {len(problems)}"]
    for line, sku, errs in problems:
        report.append(f"  linha {line} [{sku}]: " + "; ".join(errs))
    if args.fotos:
        report.append(f"Produtos sem foto: {len(no_photo)}" + (" — " + ", ".join(no_photo) if no_photo else ""))
        report.append(f"Fotos que não bateram com nenhum código: {len(unused)}" + (" — " + ", ".join(unused[:30]) if unused else ""))
    text = "\n".join(report)
    with open(os.path.join(args.saida, "relatorio.txt"), "w", encoding="utf-8") as f:
        f.write(text + "\n")
    print(text)


if __name__ == "__main__":
    main()
