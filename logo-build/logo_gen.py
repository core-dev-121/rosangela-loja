"""Vector rebuild of the Rosangela Óptica e Relojoaria logo.

Units: 1 px of the client's 170x148 PNG = 10 SVG units.
"""
import math
import os
from functools import lru_cache

from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.boundsPen import BoundsPen
from fontTools.varLib.instancer import instantiateVariableFont

HERE = os.path.dirname(os.path.abspath(__file__))
FONTS = os.path.join(HERE, "fonts")


@lru_cache(maxsize=None)
def load_font(name, wght=None):
    f = TTFont(os.path.join(FONTS, name))
    if wght is not None and "fvar" in f:
        f = instantiateVariableFont(f, {"wght": wght})
    return f


def _run(font, text, scale, tracking, x0, baseline, pen_factory):
    cmap = font.getBestCmap()
    gs = font.getGlyphSet()
    hmtx = font["hmtx"]
    x = x0
    for ch in text:
        gname = cmap[ord(ch)]
        pen = pen_factory(gs)
        gs[gname].draw(TransformPen(pen, (scale, 0, 0, -scale, x, baseline)))
        yield ch, pen
        x += hmtx[gname][0] * scale + tracking


def run_bounds(font, text, scale, tracking, x0=0.0, baseline=0.0):
    xs0, ys0, xs1, ys1 = [], [], [], []
    for ch, pen in _run(font, text, scale, tracking, x0, baseline, lambda gs: BoundsPen(gs)):
        if pen.bounds:
            b = pen.bounds
            xs0.append(b[0]); ys0.append(b[1]); xs1.append(b[2]); ys1.append(b[3])
    return min(xs0), min(ys0), max(xs1), max(ys1)


def run_path(font, text, scale, tracking, x0, baseline):
    parts = []
    for ch, pen in _run(font, text, scale, tracking, x0, baseline, lambda gs: SVGPathPen(gs, ntos=lambda v: f"{v:.1f}".rstrip("0").rstrip("."))):
        d = pen.getCommands()
        if d:
            parts.append(d)
    return "".join(parts)


def fit_text(font, text, box, fit_text_for_height=None):
    """Scale/track `text` so its ink fills box=(left, top, right, bottom)."""
    left, top, right, bottom = box
    ref = fit_text_for_height or text
    _, y0, _, y1 = run_bounds(font, ref, 1.0, 0.0)
    scale = (bottom - top) / (y1 - y0)
    # width with zero tracking at this scale, then solve tracking
    bx0, _, bx1, _ = run_bounds(font, text, scale, 0.0)
    n = len(text)
    tracking = ((right - left) - (bx1 - bx0)) / (n - 1)
    bx0, by0, bx1, by1 = run_bounds(font, ref, scale, tracking)
    x0 = left - bx0
    baseline = top - by0
    return run_path(font, text, scale, tracking, x0, baseline), dict(scale=scale, tracking=tracking)


def glyph_path(font, ch, height, anchor, mirror=False):
    """One glyph scaled to ink `height`; anchor=('left'|'right', x, top_y)."""
    cmap = font.getBestCmap()
    gname = cmap[ord(ch)]
    gs = font.getGlyphSet()
    bp = BoundsPen(gs)
    gs[gname].draw(bp)
    gx0, gy0, gx1, gy1 = bp.bounds
    s = height / (gy1 - gy0)
    side, ax, top = anchor
    sx = -s if mirror else s
    # after transform: x' = sx*x + dx ; y' = -s*y + dy
    dy = top + s * gy1
    ink_left_if_dx0 = min(sx * gx0, sx * gx1)
    ink_right_if_dx0 = max(sx * gx0, sx * gx1)
    dx = (ax - ink_left_if_dx0) if side == "left" else (ax - ink_right_if_dx0)
    pen = SVGPathPen(gs, ntos=lambda v: f"{v:.1f}".rstrip("0").rstrip("."))
    gs[gname].draw(TransformPen(pen, (sx, 0, 0, -s, dx, dy)))
    return pen.getCommands()


def sparkle_path(cx, cy, r, waist=0.32):
    """Four-point sparkle with concave sides (quadratic curves)."""
    pts = [(cx, cy - r), (cx + r, cy), (cx, cy + r), (cx - r, cy)]
    w = r * waist
    ctrl = [(cx + w, cy - w), (cx + w, cy + w), (cx - w, cy + w), (cx - w, cy - w)]
    d = f"M{pts[0][0]:.1f} {pts[0][1]:.1f}"
    for i in range(4):
        c = ctrl[i]; p = pts[(i + 1) % 4]
        d += f"Q{c[0]:.1f} {c[1]:.1f} {p[0]:.1f} {p[1]:.1f}"
    return d + "Z"


DEFAULT = dict(
    name_font=("Marcellus-Regular.ttf", None),
    name_box=(468, 640, 1541, 744),
    sub_font=("Cinzel-VF.ttf", 600),
    sub_box=(585, 790, 1428, 831),
    ring_c=(259, 737), ring_r=108, ring_w=13.7,
    mono_font=("Marcellus-Regular.ttf", None),
    mono_axis=259, mono_gap=6, mono_top=712, mono_h=71.5,
    mark="dot", mark_c=(258.3, 682.8), mark_r=19.5,
    name_stroke=0, sub_stroke=0, mono_stroke=0,
)


def build(p=None):
    """Returns dict of SVG path strings for each element (in original-px*10 units)."""
    q = dict(DEFAULT); q.update(p or {})
    nf = load_font(*q["name_font"]); sf = load_font(*q["sub_font"]); mf = load_font(*q["mono_font"])
    name_d, name_info = fit_text(nf, "ROSANGELA", q["name_box"])
    sub_d, sub_info = fit_text(sf, "ÓPTICA E RELOJOARIA", q["sub_box"], fit_text_for_height="OPTICA E RELOJOARIA")
    ax, g = q["mono_axis"], q["mono_gap"]
    r_right = glyph_path(mf, "R", q["mono_h"], ("left", ax + g / 2, q["mono_top"]))
    r_left = glyph_path(mf, "R", q["mono_h"], ("right", ax - g / 2, q["mono_top"]), mirror=True)
    cx, cy = q["mark_c"]
    if q["mark"] == "dot":
        mark_d = f"M{cx - q['mark_r']:.1f} {cy:.1f}a{q['mark_r']:.1f} {q['mark_r']:.1f} 0 1 0 {2 * q['mark_r']:.1f} 0a{q['mark_r']:.1f} {q['mark_r']:.1f} 0 1 0 {-2 * q['mark_r']:.1f} 0Z"
    elif q["mark"] == "diamond":
        r = q["mark_r"]
        mark_d = f"M{cx:.1f} {cy - r:.1f}L{cx + r:.1f} {cy:.1f}L{cx:.1f} {cy + r:.1f}L{cx - r:.1f} {cy:.1f}Z"
    else:
        mark_d = sparkle_path(cx, cy, q["mark_r"], q.get("waist", 0.32))
    return dict(q=q, name=name_d, sub=sub_d, mono=r_left + r_right, mark=mark_d,
                ring=dict(cx=q["ring_c"][0], cy=q["ring_c"][1], r=q["ring_r"], w=q["ring_w"]),
                info=dict(name=name_info, sub=sub_info))


def svg(parts, color="#E3A33F", bg=None, view=None, title="Rosangela Óptica e Relojoaria", only=None):
    """only: None (full lockup) | 'emblem' (ring + monogram + mark)."""
    view = view or (0, 0, 1700, 1480)
    vb = " ".join(f"{v:g}" for v in view)
    ring = parts["ring"]
    els = []
    if bg:
        els.append(f'<rect x="{view[0]:g}" y="{view[1]:g}" width="{view[2]:g}" height="{view[3]:g}" fill="{bg}"/>')
    els.append(f'<circle cx="{ring["cx"]:g}" cy="{ring["cy"]:g}" r="{ring["r"]:g}" fill="none" stroke="{color}" stroke-width="{ring["w"]:g}"/>')
    q = parts["q"]
    def st(w):
        return f' stroke="{color}" stroke-width="{w:g}" stroke-linejoin="miter" stroke-miterlimit="3"' if w and w > 0 else ""
    els.append(f'<path fill="{color}"{st(q["mono_stroke"])} d="{parts["mono"]}"/>')
    els.append(f'<path fill="{color}" d="{parts["mark"]}"/>')
    if only != "emblem":
        els.append(f'<path fill="{color}"{st(q["name_stroke"])} d="{parts["name"]}"/>')
        els.append(f'<path fill="{color}"{st(q["sub_stroke"])} d="{parts["sub"]}"/>')
    body = "\n  ".join(els)
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{vb}" role="img" aria-label="{title}">\n'
            f'  <title>{title}</title>\n  {body}\n</svg>\n')
