"""Coordinate-descent fit of logo parameters against the client's PNG, one element group at a time."""
import json
import os
import sys

from playwright.sync_api import sync_playwright

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import logo_gen as lg
from compare import CHROME, render, score, sheet, HERE

# (group, region scored, numeric knobs as (param, index or None))
GROUPS = [
    ("name", "name", [("name_box", 0), ("name_box", 1), ("name_box", 2), ("name_box", 3), ("name_stroke", None)]),
    ("sub", "sub", [("sub_box", 0), ("sub_box", 2), ("sub_stroke", None)]),
    ("mono", "monoR", [("mono_axis", None), ("mono_gap", None), ("mono_top", None), ("mono_h", None), ("mono_stroke", None)]),
    ("ring", "ring+mono", [("ring_c", 0), ("ring_c", 1), ("ring_r", None), ("ring_w", None)]),
    ("mark", "mark", [("mark_c", 0), ("mark_c", 1), ("mark_r", None)]),
]


def get(p, k, i):
    return p[k][i] if i is not None else p[k]


def put(p, k, i, v):
    q = dict(p)
    if i is None:
        q[k] = v
    else:
        t = list(q[k]); t[i] = v; q[k] = tuple(t)
    return q


def fit(page, params, region, knobs, steps=(6, 3, 1.5)):
    def cost(pp):
        return score(render(page, lg.svg(lg.build(pp), bg="#000")))[region]
    best = cost(params)
    for step in steps:
        improved = True
        while improved:
            improved = False
            for k, i in knobs:
                for sgn in (1, -1):
                    cand = put(params, k, i, round(max(0, get(params, k, i) + sgn * step) if k.endswith("stroke") else get(params, k, i) + sgn * step, 2))
                    c = cost(cand)
                    if c < best - 1e-3:
                        best, params, improved = c, cand, True
                        break
    return params, best


if __name__ == "__main__":
    params = dict(lg.DEFAULT)
    params.update({k: (tuple(v) if isinstance(v, list) else v) for k, v in json.load(open(os.path.join(HERE, 'best_params.json'))).items()})
    params['sub_box'] = (params['sub_box'][0], 790, params['sub_box'][2], 831)
    params['mark'] = 'dot'
    font_options = json.loads(sys.argv[1]) if len(sys.argv) > 1 else {}
    with sync_playwright() as p:
        br = p.chromium.launch(executable_path=CHROME)
        page = br.new_page()
        for group, region, knobs in GROUPS:
            key = {"name": "name_font", "sub": "sub_font", "mono": "mono_font"}.get(group)
            candidates = [params] if key not in font_options else [dict(params, **{key: tuple(f)}) for f in font_options[key]]
            results = [fit(page, c, region, knobs) for c in candidates]
            params, best = min(results, key=lambda r: r[1])
            print(group, round(best, 2), {k: params[k] for k, _ in knobs}, params.get(key) if key else "", "| options:", [round(r[1], 2) for r in results])
        img = render(page, lg.svg(lg.build(params), bg="#000"))
        print("FINAL", score(img))
        sheet(img, os.path.join(HERE, "cmp_opt.png"))
        json.dump({k: (list(v) if isinstance(v, tuple) else v) for k, v in params.items()}, open(os.path.join(HERE, "best_params.json"), "w"), indent=1)
        br.close()
