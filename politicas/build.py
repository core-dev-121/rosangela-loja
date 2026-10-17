"""Build the policies PDF (for the client) and the site page HTML from politicas.md.

Usage: python build.py
"""
import html
import os
import re

from playwright.sync_api import sync_playwright

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
CHROME = r"C:\Program Files\Google\Chrome\Application\chrome.exe"
PAGE_SLUGS = {
    "Política de Trocas e Devoluções": "trocas",
    "Política de Entrega": "entrega",
    "Política de Privacidade": "privacidade",
}


def inline(t):
    t = html.escape(t, quote=False)
    t = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", t)
    return re.sub(r"\[([^\]]+)\]", r"<mark>[\1]</mark>", t)


def to_html(lines, min_heading=1):
    out, i = [], 0
    while i < len(lines):
        line = lines[i]
        if not line.strip():
            i += 1
            continue
        m = re.match(r"(#{1,3}) (.*)", line)
        if m:
            level = len(m.group(1))
            out.append(f"<h{level}>{inline(m.group(2))}</h{level}>")
            i += 1
            continue
        if line.startswith("|"):
            rows = []
            while i < len(lines) and lines[i].startswith("|"):
                rows.append([c.strip() for c in lines[i].strip("|").split("|")])
                i += 1
            head = "".join(f"<th>{inline(c)}</th>" for c in rows[0])
            body = "".join("<tr>" + "".join(f"<td>{inline(c)}</td>" for c in r) + "</tr>" for r in rows[2:])
            out.append(f"<table><thead><tr>{head}</tr></thead><tbody>{body}</tbody></table>")
            continue
        if re.match(r"(- |\d+\. )", line):
            tag = "ol" if line[0].isdigit() else "ul"
            items = []
            while i < len(lines) and re.match(r"(- |\d+\. )", lines[i]):
                items.append(re.sub(r"^(- |\d+\. )", "", lines[i]))
                i += 1
            out.append(f"<{tag}>" + "".join(f"<li>{inline(x)}</li>" for x in items) + f"</{tag}>")
            continue
        out.append(f"<p>{inline(line)}</p>")
        i += 1
    return "\n".join(out)


def build_site_pages(md):
    """One HTML file per policy for loja/setup/content (page title is the H1, so ### becomes ##)."""
    out_dir = os.path.join(ROOT, "loja", "setup", "content")
    for part in re.split(r"^## ", md, flags=re.M)[1:]:
        title, body = part.split("\n", 1)
        lines = [re.sub(r"^### ", "## ", l) for l in body.splitlines()]
        with open(os.path.join(out_dir, PAGE_SLUGS[title.strip()] + ".html"), "w", encoding="utf-8") as f:
            f.write(to_html(lines))


CSS = """@page{size:A4;margin:18mm 18mm 20mm}
body{font-family:Montserrat,Arial,sans-serif;font-size:10pt;line-height:1.55;color:#1A1714}
header{border-bottom:2px solid #E4A541;padding-bottom:10px;margin-bottom:16px}
header img{height:46px}
h1{font-family:Marcellus,Georgia,serif;font-weight:400;font-size:20pt;margin:12px 0 0}
h2{font-family:Marcellus,Georgia,serif;font-weight:400;font-size:16pt;margin:0 0 6px;padding-top:8px;break-before:page;break-after:avoid}
h3{font-size:10.5pt;margin:16px 0 4px;color:#9A6A1E;break-after:avoid}
table{border-collapse:collapse;width:100%;margin:8px 0 12px;font-size:9pt;break-inside:avoid}
th{background:#F4EFE6;text-align:left}th,td{border:1px solid #E3DACB;padding:6px 8px;vertical-align:top}
mark{background:#FCEFD3;padding:0 2px}ul,ol{padding-left:20px;margin:4px 0 10px}li{margin:2px 0}p{margin:6px 0}"""


def build_pdf(md):
    body = to_html(md.splitlines())
    logo = "file:///" + os.path.join(ROOT, "logo-rosangela", "rosangela-logo-preto.svg").replace("\\", "/")
    body = body.replace("<h1>", f"<header><img src='{logo}'><h1>", 1).replace("</h1>", "</h1></header>", 1)
    doc = (
        "<!doctype html><html lang='pt-BR'><head><meta charset='utf-8'>"
        "<link href='https://fonts.googleapis.com/css2?family=Marcellus&family=Montserrat:wght@400;600&display=swap' rel='stylesheet'>"
        f"<style>{CSS}</style></head><body>{body}</body></html>"
    )
    tmp = os.path.join(HERE, "_print.html")
    with open(tmp, "w", encoding="utf-8") as f:
        f.write(doc)
    pdf = os.path.join(HERE, "Politicas-Rosangela-Optica-e-Relojoaria.pdf")
    with sync_playwright() as p:
        browser = p.chromium.launch(executable_path=CHROME)
        page = browser.new_page()
        page.goto("file:///" + tmp.replace("\\", "/"))
        page.wait_for_load_state("networkidle")
        page.wait_for_timeout(600)
        page.pdf(
            path=pdf, format="A4", print_background=True, display_header_footer=True,
            header_template="<span></span>",
            footer_template="<div style='font-size:8px;width:100%;text-align:center;color:#888'>Rosangela Óptica e Relojoaria · <span class='pageNumber'></span>/<span class='totalPages'></span></div>",
            margin={"top": "18mm", "bottom": "20mm", "left": "18mm", "right": "18mm"},
        )
        browser.close()
    os.remove(tmp)
    return pdf


if __name__ == "__main__":
    with open(os.path.join(HERE, "politicas.md"), encoding="utf-8") as f:
        md = f.read()
    build_site_pages(md)
    print("PDF:", build_pdf(md))
