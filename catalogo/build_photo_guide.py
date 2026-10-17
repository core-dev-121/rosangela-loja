"""Build the one-page product photo guide (catalogo/Guia-de-Fotos-Rosangela.pdf)."""
import os

from playwright.sync_api import sync_playwright

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
CHROME = r"C:\Program Files\Google\Chrome\Application\chrome.exe"
LOGO = "file:///" + os.path.join(ROOT, "logo-rosangela", "rosangela-logo-preto.svg").replace("\\", "/")
PROD = "file:///" + os.path.join(ROOT, "loja", "setup", "images").replace("\\", "/")

HTML = f"""<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">
<link href="https://fonts.googleapis.com/css2?family=Marcellus&family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
<style>
@page {{ size: A4; margin: 14mm 15mm; }}
* {{ box-sizing: border-box; }}
body {{ font-family: Montserrat, Arial, sans-serif; font-size: 9.6pt; line-height: 1.45; color: #1A1714; margin: 0; }}
header {{ display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #E4A541; padding-bottom: 8px; margin-bottom: 12px; }}
header img {{ height: 40px; }}
h1 {{ font-family: Marcellus, Georgia, serif; font-weight: 400; font-size: 21pt; margin: 0; }}
.lead {{ color: #6E655A; margin: 2px 0 0; }}
.grid {{ display: grid; grid-template-columns: 1fr 1fr; gap: 8px 14px; }}
.box {{ border: 1px solid #E3DACB; padding: 8px 12px; break-inside: avoid; }}
.box h2 {{ font-size: 10.5pt; margin: 0 0 6px; color: #9A6A1E; display: flex; gap: 8px; align-items: center; }}
.n {{ background: #0B0A09; color: #E4A541; width: 20px; height: 20px; border-radius: 50%; display: inline-grid; place-items: center; font-size: 9pt; flex: none; }}
ul {{ margin: 0; padding-left: 16px; }} li {{ margin: 2px 0; }}
.do {{ color: #16804A; font-weight: 600; }} .dont {{ color: #A3322A; font-weight: 600; }}
.example {{ display: flex; gap: 10px; margin-top: 4px; }}
.example figure {{ margin: 0; flex: 1; text-align: center; font-size: 8pt; color: #6E655A; }}
.example .ph {{ height: 28mm; display: grid; place-items: center; margin-bottom: 4px; }}
.example .good {{ background: radial-gradient(circle at 50% 40%, #fff, #EFE8DC); }}
.example .bad {{ background: linear-gradient(135deg, #6b5b4a, #c9a27a 60%, #3f3a33); }}
.example .bad img {{ filter: sepia(.6) brightness(.75) blur(.6px); transform: rotate(-12deg) scale(.8); }}
.example figure {{ min-width: 0; }}
.example img {{ max-height: 23mm; max-width: 90%; width: auto; height: auto; }}
table {{ width: 100%; border-collapse: collapse; font-size: 9pt; }}
th, td {{ text-align: left; padding: 5px 6px; border-bottom: 1px solid #E3DACB; vertical-align: top; }}
th {{ width: 24%; font-weight: 600; }}
.full {{ grid-column: 1 / -1; }}
code {{ background: #F8F5EF; border: 1px solid #E3DACB; padding: 1px 5px; font-size: 9pt; }}
footer {{ margin-top: 10px; font-size: 8.5pt; color: #6E655A; text-align: center; }}
</style></head><body>
<header>
  <div><h1>Guia de Fotos dos Produtos</h1><p class="lead">Fotos boas com o celular, em poucos minutos por peça.</p></div>
  <img src="{LOGO}">
</header>
<div class="grid">
  <div class="box"><h2><span class="n">1</span>Fundo</h2>
    <ul><li>Uma cartolina ou folha <b>branca</b>, encostada na parede e curvada até a mesa, sem dobra no canto.</li>
    <li>Nada mais aparecendo na foto: sem balcão, caixas ou etiquetas de preço.</li></ul></div>
  <div class="box"><h2><span class="n">2</span>Luz</h2>
    <ul><li>Perto de uma <b>janela, de dia</b>, sem sol batendo direto na peça.</li>
    <li><span class="dont">Sem flash</span> e com a luz amarela do teto apagada.</li>
    <li>Peça com reflexo forte? Coloque uma folha branca do lado oposto à janela.</li></ul></div>
  <div class="box"><h2><span class="n">3</span>Celular</h2>
    <ul><li>Limpe a lente da câmera antes de começar.</li>
    <li>Use a câmera traseira, <b>sem zoom</b>: aproxime o celular.</li>
    <li>Toque na peça na tela para focar. Modo retrato desligado.</li></ul></div>
  <div class="box"><h2><span class="n">4</span>Peça</h2>
    <ul><li>Limpe com flanela: sem poeira e sem digitais.</li>
    <li>Relógios com os ponteiros em <b>10h10</b>, que é o padrão das marcas.</li>
    <li>Peça centralizada, ocupando a maior parte da foto.</li></ul></div>
  <div class="box full"><h2><span class="n">5</span>Quais fotos tirar (3 a 6 por produto)</h2>
    <table>
      <tr><th>Relógios</th><td>Frente · lateral com a coroa · fundo da caixa · fecho da pulseira · certificado e caixa · no pulso (opcional)</td></tr>
      <tr><th>Óculos solares</th><td>Frente · três quartos · lateral com a haste · fechado · no rosto (opcional)</td></tr>
      <tr><th>Joias e semijoias</th><td>Frente · detalhe de perto · fecho ou trava · no corpo, para dar noção de tamanho (opcional)</td></tr>
    </table></div>
  <div class="box"><h2><span class="n">6</span>Nome dos arquivos</h2>
    <p style="margin:0 0 6px">Use o <b>código do produto</b> da planilha, com o número da foto:</p>
    <p style="margin:0"><code>RC-3621-1.jpg</code> <code>RC-3621-2.jpg</code> <code>RC-3621-3.jpg</code></p>
    <p style="margin:6px 0 0">A foto <b>1</b> é a principal, a que aparece na vitrine.</p></div>
  <div class="box"><h2><span class="n">7</span>Como enviar</h2>
    <ul><li>Uma pasta no <b>Google Drive</b> compartilhada, ou um arquivo <b>.zip</b>.</li>
    <li><span class="dont">Não mande pelo WhatsApp</span>: ele reduz a qualidade das fotos.</li>
    <li>Pode enviar aos poucos, começando pelos mais vendidos.</li></ul></div>
  <div class="box full"><h2><span class="n">✓</span>Assim fica melhor</h2>
    <div class="example">
      <figure><div class="ph good"><img src="{PROD}/relogio-dourado.png"></div><span class="do">Fundo claro, luz de janela, peça centralizada</span></figure>
      <figure><div class="ph bad"><img src="{PROD}/relogio-dourado.png"></div><span class="dont">Fundo escuro, luz amarela, foto torta</span></figure>
      <figure><div class="ph good"><img src="{PROD}/oculos-dourado.png"></div><span class="do">Óculos de frente, lentes sem reflexo da janela</span></figure>
      <figure><div class="ph good"><img src="{PROD}/anel-solitario.png"></div><span class="do">Joia de perto, com o detalhe da pedra nítido</span></figure>
    </div></div>
</div>
<footer>Não precisa ficar perfeito: no site ajustamos enquadramento e brilho. Dúvidas? É só chamar.</footer>
</body></html>"""

if __name__ == "__main__":
    tmp = os.path.join(HERE, "_guide.html")
    with open(tmp, "w", encoding="utf-8") as f:
        f.write(HTML)
    out = os.path.join(HERE, "Guia-de-Fotos-Rosangela.pdf")
    with sync_playwright() as p:
        browser = p.chromium.launch(executable_path=CHROME)
        page = browser.new_page()
        page.goto("file:///" + tmp.replace("\\", "/"))
        page.wait_for_load_state("networkidle")
        page.wait_for_timeout(600)
        page.pdf(path=out, format="A4", print_background=True, margin={"top": "11mm", "bottom": "10mm", "left": "14mm", "right": "14mm"})
        browser.close()
    os.remove(tmp)
    print("PDF:", out)
