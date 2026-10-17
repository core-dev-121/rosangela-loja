"""Build the product spreadsheet template the store fills in (catalogo/Planilha-de-Produtos-Rosangela.xlsx).

Columns map to loja/setup (categories, attributes) so the sheet can be imported into WooCommerce.
"""
import os

from openpyxl import Workbook
from openpyxl.comments import Comment
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter
from openpyxl.worksheet.datavalidation import DataValidation

HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(HERE, "Planilha-de-Produtos-Rosangela.xlsx")

FONT = "Arial"
BLACK, GOLD, CREAM, LINE, GREY = "0B0A09", "E4A541", "F8F5EF", "E3DACB", "8A8178"
thin = Side(style="thin", color=LINE)
BOX = Border(left=thin, right=thin, top=thin, bottom=thin)

# (header, width, required, help text, list name or None)
COLUMNS = [
    ("Código (SKU)", 14, True, "O mesmo código do sistema da loja. Cada cor ou tamanho tem o seu código.", None),
    ("Nome do produto", 34, True, "Como o cliente vai ver no site. Ex.: Relógio Clássico Dourado 36 mm", None),
    ("Categoria", 16, True, "Escolha na lista.", "categorias"),
    ("Subcategoria", 15, False, "Relógios e óculos: Masculinos ou Femininos. Joias e semijoias: Anéis, Brincos, Colares ou Pulseiras.", "subcategorias"),
    ("Marca", 14, False, "Ex.: Technos, Orient, Ray-Ban, Vivara...", None),
    ("Preço (R$)", 12, True, "Preço normal de venda. Só números: 1890,00", None),
    ("Preço promocional (R$)", 14, False, "Deixe vazio se não estiver em promoção.", None),
    ("Estoque", 9, True, "Quantidade disponível hoje.", None),
    ("Gênero", 11, False, "Escolha na lista.", "generos"),
    ("Cor", 12, False, "Cor principal da peça. Ex.: Dourado, Prateado, Rosé, Preto.", None),
    ("Cor do mostrador", 13, False, "Só para relógios.", None),
    ("Tamanho", 11, False, "Relógio: tamanho da caixa (36 mm). Anel: número do aro (16).", None),
    ("Material", 18, False, "Ex.: Aço inoxidável, Ouro 18k, Banho de ouro 18k, Prata 925, Acetato.", None),
    ("Lente / Pedra", 14, False, "Óculos: cor da lente. Joias: tipo de pedra (Zircônia, Sem pedra).", None),
    ("Código do modelo", 14, False, "Mesmo modelo em cores ou tamanhos diferentes? Repita aqui o mesmo código para todos. O site mostra como um produto só, com as opções.", None),
    ("Garantia de fábrica", 13, False, "Prazo da marca. Ex.: 12 meses. Deixe vazio se não tiver.", None),
    ("Peso com embalagem (g)", 13, False, "Usado para calcular o frete. Se não souber, deixe vazio que usamos um peso padrão.", None),
    ("Descrição", 46, False, "2 ou 3 frases sobre a peça. Pode deixar vazio que escrevemos a partir das especificações.", None),
    ("Especificações", 40, False, "Ex.: Movimento quartzo; Vidro mineral; Resistência à água 5 ATM; Proteção UV400.", None),
    ("Destaque na home?", 11, False, "Sim para aparecer em Destaques da loja.", "simnao"),
]

LISTS = {
    "categorias": ["Relógios", "Óculos Solares", "Joias", "Semijoias"],
    "subcategorias": ["Masculinos", "Femininos", "Anéis", "Brincos", "Colares", "Pulseiras"],
    "generos": ["Feminino", "Masculino", "Unissex"],
    "simnao": ["Sim", "Não"],
}

EXAMPLES = [
    ["RC-3621-CH", "Relógio Clássico Dourado 36 mm", "Relógios", "Femininos", "Marca X", 1890, None, 3, "Feminino", "Dourado", "Champagne", "36 mm", "Aço com banho dourado", None, "RC-3621", "12 meses", 350, "Clássico para usar todos os dias.", "Movimento quartzo; Vidro mineral; Resistência à água 5 ATM", "Sim"],
    ["RC-3621-VD", "Relógio Clássico Dourado 36 mm", "Relógios", "Femininos", "Marca X", 1990, None, 1, "Feminino", "Dourado", "Verde", "36 mm", "Aço com banho dourado", None, "RC-3621", "12 meses", 350, "Clássico para usar todos os dias.", "Movimento quartzo; Vidro mineral; Resistência à água 5 ATM", "Sim"],
    ["OC-1201", "Óculos Solar Quadrado Metal Dourado", "Óculos Solares", "Femininos", "Marca Y", 890, 790, 2, "Feminino", "Dourado", None, None, "Metal", "Marrom degradê", None, "12 meses", 250, None, "Proteção UV400; Acompanha estojo", "Não"],
    ["SJ-0201", "Colar Gota", "Semijoias", "Colares", None, 289, None, 5, "Feminino", "Dourado", None, None, "Banho de ouro 18k", "Sem pedra", None, None, 100, None, "Corrente 45 cm + extensor", "Não"],
]

wb = Workbook()

# ---------- Sheet 1: instructions ----------
ins = wb.active
ins.title = "Como preencher"
ins.sheet_view.showGridLines = False
ins.column_dimensions["A"].width = 3
ins.column_dimensions["B"].width = 100
rows = [
    ("Planilha de produtos — Rosangela Óptica e Relojoaria", Font(name=FONT, size=16, bold=True, color=BLACK)),
    ("Com ela cadastramos todos os produtos no site de uma vez, sem digitar um por um.", Font(name=FONT, size=11, color=GREY)),
    ("", None),
    ("Antes de começar", Font(name=FONT, size=12, bold=True, color="9A6A1E")),
    ("• Se o sistema da loja exportar uma planilha com código, nome, preço e estoque, mande essa exportação também. Assim vocês só completam o que faltar.", None),
    ("• Pode mandar aos poucos, começando pelos produtos mais vendidos. Não precisa ser tudo de uma vez.", None),
    ("", None),
    ("Como preencher a aba \"Produtos\"", Font(name=FONT, size=12, bold=True, color="9A6A1E")),
    ("• Uma linha por produto. Se o mesmo modelo tem cores ou tamanhos diferentes, uma linha para cada, com o mesmo \"Código do modelo\".", None),
    ("• Colunas com fundo amarelo são obrigatórias: Código, Nome, Categoria, Preço e Estoque. As outras ajudam nos filtros do site, mas podem ficar vazias.", None),
    ("• Passe o mouse no título de cada coluna para ver uma explicação e um exemplo.", None),
    ("• As 4 primeiras linhas, em cinza, são EXEMPLOS. Apague antes de enviar ou escreva por cima.", None),
    ("• Preço: só o número, sem \"R$\". Ex.: 1890 ou 1890,00.", None),
    ("", None),
    ("Fotos", Font(name=FONT, size=12, bold=True, color="9A6A1E")),
    ("• Salve as fotos com o código do produto no nome: RC-3621-1.jpg, RC-3621-2.jpg, RC-3621-3.jpg...", None),
    ("• Mande todas numa pasta do Google Drive ou num arquivo .zip. Veja o Guia de Fotos (PDF) para tirar fotos boas com o celular.", None),
    ("", None),
    ("Dúvidas? É só chamar.", Font(name=FONT, size=11, bold=True, color=BLACK)),
]
for i, (text, font) in enumerate(rows, start=2):
    c = ins.cell(row=i, column=2, value=text)
    c.font = font or Font(name=FONT, size=11, color=BLACK)
    c.alignment = Alignment(wrap_text=True, vertical="top")
    ins.row_dimensions[i].height = 30 if text.startswith("•") and len(text) > 95 else 20
ins.row_dimensions[2].height = 28

# ---------- Sheet 3: lists (hidden) ----------
lst = wb.create_sheet("Listas")
ranges = {}
for col, (name, values) in enumerate(LISTS.items(), start=1):
    lst.cell(row=1, column=col, value=name).font = Font(name=FONT, bold=True)
    for r, v in enumerate(values, start=2):
        lst.cell(row=r, column=col, value=v).font = Font(name=FONT)
    letter = get_column_letter(col)
    ranges[name] = f"Listas!${letter}$2:${letter}${len(values) + 1}"
lst.sheet_state = "hidden"

# ---------- Sheet 2: products ----------
ws = wb.create_sheet("Produtos", 1)
ws.freeze_panes = "C2"
ws.row_dimensions[1].height = 42
MAX_ROW = 1000
for col, (header, width, required, help_text, list_name) in enumerate(COLUMNS, start=1):
    letter = get_column_letter(col)
    ws.column_dimensions[letter].width = width
    c = ws.cell(row=1, column=col, value=header + (" *" if required else ""))
    c.font = Font(name=FONT, bold=True, size=10, color=BLACK if required else "FFFFFF")
    c.fill = PatternFill("solid", fgColor=GOLD if required else BLACK)
    c.alignment = Alignment(wrap_text=True, vertical="center", horizontal="center")
    c.border = BOX
    c.comment = Comment(help_text, "Rosangela")
    c.comment.width, c.comment.height = 260, 90
    if list_name:
        dv = DataValidation(type="list", formula1=f"={ranges[list_name]}", allow_blank=True,
                            showErrorMessage=True, errorTitle="Valor inválido", error="Escolha uma opção da lista.")
        ws.add_data_validation(dv)
        dv.add(f"{letter}2:{letter}{MAX_ROW}")

price_cols = {"F", "G"}
for r, row in enumerate(EXAMPLES, start=2):
    for col, value in enumerate(row, start=1):
        c = ws.cell(row=r, column=col, value=value)
        c.font = Font(name=FONT, size=10, italic=True, color=GREY)
        c.fill = PatternFill("solid", fgColor=CREAM)
for r in range(2, MAX_ROW + 1):
    for col in range(1, len(COLUMNS) + 1):
        c = ws.cell(row=r, column=col)
        c.border = BOX
        c.alignment = Alignment(vertical="top", wrap_text=col >= 18)
        if r > len(EXAMPLES) + 1:
            c.font = Font(name=FONT, size=10, color=BLACK)
        letter = get_column_letter(col)
        if letter in price_cols:
            c.number_format = '#,##0.00'
        if letter in ("H", "Q"):
            c.number_format = "0"

ws.cell(row=len(EXAMPLES) + 2, column=1).comment = Comment("Comece a preencher a partir desta linha (ou escreva por cima dos exemplos).", "Rosangela")

for ws_ in (ws, lst):
    ws_.sheet_properties.tabColor = GOLD if ws_ is ws else LINE
ins.sheet_properties.tabColor = BLACK
wb.active = 0
wb.save(OUT)
print("saved", OUT)
