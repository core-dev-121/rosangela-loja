"""Build relatorio/Relatorio-Projeto-Rosangela.pdf from relatorio.md (reuses the policies' Markdown renderer).

Placeholders in the Markdown: [[PROGRESSO]] (progress bar) and [[TELAS]] (two screenshots from img/).
Set the percentage below.
"""
import os
import sys

from playwright.sync_api import sync_playwright

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
sys.path.insert(0, os.path.join(ROOT, "politicas"))
from build import CHROME, to_html  # noqa: E402

PERCENT = 80


def file_url(path):
    return "file:///" + path.replace("\\", "/")


PROGRESS = f"""<div class="progress">
  <div class="progress-head"><span>Andamento do projeto</span><b>{PERCENT}%</b></div>
  <div class="bar"><div style="width:{PERCENT}%"></div></div>
  <div class="progress-legend">Integração com o sistema da loja não incluída (orçada à parte).</div>
</div>"""

SCREENS = f"""<div class="screens">
  <figure><img src="{file_url(os.path.join(HERE, 'img', 'home-desktop.jpg'))}"><figcaption>Página inicial no computador</figcaption></figure>
  <figure class="phone"><img src="{file_url(os.path.join(HERE, 'img', 'produto-celular.jpg'))}"><figcaption>Página do produto no celular</figcaption></figure>
</div>"""

CSS = """@page{size:A4}
body{font-family:Montserrat,Arial,sans-serif;font-size:9.8pt;line-height:1.55;color:#1A1714}
header{border-bottom:2px solid #E4A541;padding-bottom:10px;margin-bottom:14px}
header img{height:42px}
h1{font-family:Marcellus,Georgia,serif;font-weight:400;font-size:19pt;margin:12px 0 2px;line-height:1.2}
h1 + p{color:#6E655A;margin-top:0}
h2{font-family:Marcellus,Georgia,serif;font-weight:400;font-size:14.5pt;margin:22px 0 6px;break-after:avoid;border-top:1px solid #E3DACB;padding-top:12px}
h3{font-size:10.2pt;margin:14px 0 4px;color:#9A6A1E;break-after:avoid}
table{border-collapse:collapse;width:100%;margin:8px 0 12px;font-size:9pt;break-inside:avoid}
th{background:#F4EFE6;text-align:left}th,td{border:1px solid #E3DACB;padding:6px 8px;vertical-align:top}
ul,ol{padding-left:20px;margin:4px 0 10px}li{margin:3px 0}p{margin:6px 0}
mark{background:none}
.progress{background:#0B0A09;color:#EDE6DA;padding:14px 18px;margin:12px 0 14px;border-radius:4px;break-inside:avoid}
.progress-head{display:flex;justify-content:space-between;align-items:baseline;font-size:10pt;letter-spacing:.06em;text-transform:uppercase}
.progress-head b{font-family:Marcellus,Georgia,serif;font-size:24pt;color:#E4A541;font-weight:400;letter-spacing:0}
.bar{height:10px;background:#3A342C;border-radius:5px;margin:8px 0 6px;overflow:hidden}
.bar div{height:100%;background:#E4A541}
.progress-legend{font-size:8.2pt;color:#A79E91}
.screens{display:flex;gap:14px;align-items:flex-start;margin:12px 0 4px;break-inside:avoid}
.screens figure{margin:0;flex:1}
.screens figure.phone{flex:0 0 26%}
.screens img{width:100%;border:1px solid #E3DACB;display:block}
.screens figcaption{font-size:8pt;color:#6E655A;text-align:center;margin-top:4px}"""

if __name__ == "__main__":
    with open(os.path.join(HERE, "relatorio.md"), encoding="utf-8") as f:
        md = f.read().replace("[[PROGRESSO]]", "%%PROGRESSO%%").replace("[[TELAS]]", "%%TELAS%%")
    body = to_html(md.splitlines())
    body = body.replace("<p>%%PROGRESSO%%</p>", PROGRESS).replace("<p>%%TELAS%%</p>", SCREENS)
    logo = file_url(os.path.join(ROOT, "logo-rosangela", "rosangela-logo-preto.svg"))
    body = body.replace("<h1>", f"<header><img src='{logo}'></header><h1>", 1)
    tmp = os.path.join(HERE, "_print.html")
    with open(tmp, "w", encoding="utf-8") as f:
        f.write("<!doctype html><html lang='pt-BR'><head><meta charset='utf-8'>"
                "<link href='https://fonts.googleapis.com/css2?family=Marcellus&family=Montserrat:wght@400;600&display=swap' rel='stylesheet'>"
                f"<style>{CSS}</style></head><body>{body}</body></html>")
    out = os.path.join(HERE, "Relatorio-Projeto-Rosangela.pdf")
    with sync_playwright() as p:
        browser = p.chromium.launch(executable_path=CHROME)
        page = browser.new_page()
        page.goto(file_url(tmp))
        page.wait_for_load_state("networkidle")
        page.wait_for_timeout(800)
        page.pdf(path=out, format="A4", print_background=True, display_header_footer=True,
                 header_template="<span></span>",
                 footer_template="<div style='font-size:8px;width:100%;text-align:center;color:#888'>Rosangela Óptica e Relojoaria · Relatório do projeto · <span class='pageNumber'></span>/<span class='totalPages'></span></div>",
                 margin={"top": "15mm", "bottom": "17mm", "left": "16mm", "right": "16mm"})
        browser.close()
    os.remove(tmp)
    print("PDF:", out)
