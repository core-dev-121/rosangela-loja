"""Build integracao/Briefing-Integracao-Rosangela.pdf from briefing.md (reuses the policies' Markdown renderer)."""
import os
import sys

from playwright.sync_api import sync_playwright

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
sys.path.insert(0, os.path.join(ROOT, "politicas"))
from build import CHROME, to_html  # noqa: E402

CSS = """@page{size:A4}
body{font-family:Montserrat,Arial,sans-serif;font-size:10pt;line-height:1.55;color:#1A1714}
header{border-bottom:2px solid #E4A541;padding-bottom:10px;margin-bottom:14px}
header img{height:42px}
h1{font-family:Marcellus,Georgia,serif;font-weight:400;font-size:20pt;margin:12px 0 2px}
h1 + p{color:#6E655A;margin-top:0}
h2{font-family:Marcellus,Georgia,serif;font-weight:400;font-size:14.5pt;margin:20px 0 6px;break-after:avoid}
table{border-collapse:collapse;width:100%;margin:8px 0 12px;font-size:9pt;break-inside:avoid}
th{background:#F4EFE6;text-align:left}th,td{border:1px solid #E3DACB;padding:6px 8px;vertical-align:top}
ul,ol{padding-left:20px;margin:4px 0 10px}li{margin:3px 0}p{margin:6px 0}"""

if __name__ == "__main__":
    with open(os.path.join(HERE, "briefing.md"), encoding="utf-8") as f:
        body = to_html(f.read().splitlines())
    logo = "file:///" + os.path.join(ROOT, "logo-rosangela", "rosangela-logo-preto.svg").replace("\\", "/")
    body = body.replace("<h1>", f"<header><img src='{logo}'></header><h1>", 1)
    tmp = os.path.join(HERE, "_print.html")
    with open(tmp, "w", encoding="utf-8") as f:
        f.write("<!doctype html><html lang='pt-BR'><head><meta charset='utf-8'>"
                "<link href='https://fonts.googleapis.com/css2?family=Marcellus&family=Montserrat:wght@400;600&display=swap' rel='stylesheet'>"
                f"<style>{CSS}</style></head><body>{body}</body></html>")
    out = os.path.join(HERE, "Briefing-Integracao-Rosangela.pdf")
    with sync_playwright() as p:
        browser = p.chromium.launch(executable_path=CHROME)
        page = browser.new_page()
        page.goto("file:///" + tmp.replace("\\", "/"))
        page.wait_for_load_state("networkidle")
        page.wait_for_timeout(600)
        page.pdf(path=out, format="A4", print_background=True, display_header_footer=True,
                 header_template="<span></span>",
                 footer_template="<div style='font-size:8px;width:100%;text-align:center;color:#888'>Rosangela Óptica e Relojoaria · Integração · <span class='pageNumber'></span>/<span class='totalPages'></span></div>",
                 margin={"top": "16mm", "bottom": "18mm", "left": "17mm", "right": "17mm"})
        browser.close()
    os.remove(tmp)
    print("PDF:", out)
