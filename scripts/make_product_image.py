#!/usr/bin/env python3
"""kappstore 出品用の商品画像(1200x750 / 16:10)。

一覧はカード表示で aspect-ratio 16/10。実画面を使い、
「何ができるか」が一目で分かる形にする。

前提: outputs/live-dash.png（デモの画面）を撮っておく
実行: python3 scripts/make_product_image.py
"""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont

FONT   = "/usr/share/fonts/opentype/noto/NotoSansCJK-Black.ttc"
FONT_R = "/usr/share/fonts/opentype/noto/NotoSansCJK-Regular.ttc"

W, H = 1200, 750
FOAM, PANEL, ABYSS, MUTED = "#f5fbfb", "#e7f3f2", "#12202f", "#55697a"
TEAL, TEAL_DEEP, GOLD = "#12a99f", "#0a726b", "#c98a1e"

ROOT = Path(__file__).resolve().parent.parent
SHOT = ROOT / "outputs" / "live-dash.png"
OUT  = ROOT / "outputs" / "ktrackgeo-product.png"

img = Image.new("RGB", (W, H), FOAM)
dr = ImageDraw.Draw(img)
dr.rectangle([(0, 0), (W, 8)], fill=TEAL)

f_eyebrow = ImageFont.truetype(FONT, 20)
f_title   = ImageFont.truetype(FONT, 44)
f_lead    = ImageFont.truetype(FONT_R, 22)
f_chip    = ImageFont.truetype(FONT, 19)

dr.text((56, 44), "TRACK & GEO", font=f_eyebrow, fill=TEAL_DEEP)
dr.text((56, 78), "AIに読まれているか、", font=f_title, fill=ABYSS)
dr.text((56, 132), "測れていますか。", font=f_title, fill=ABYSS)
dr.text((56, 200),
        "Google Analytics はボットを除外します。つまり GPTBot や",
        font=f_lead, fill=MUTED)
dr.text((56, 232),
        "ClaudeBot の訪問は、GA4 では見えません。", font=f_lead, fill=MUTED)

# 3つの機能をチップで
chips = [("診断", "読まれる状態か"), ("実測", "実際に来たか"), ("解析", "人の流入も")]
x = 56
for title, sub in chips:
    w = 168
    dr.rounded_rectangle([(x, 286), (x + w, 344)], radius=10, fill=PANEL, outline="#cde5e2")
    dr.text((x + 18, 296), title, font=f_chip, fill=TEAL_DEEP)
    dr.text((x + 18, 320), sub, font=ImageFont.truetype(FONT_R, 15), fill=MUTED)
    x += w + 14

# 画面の写真（右下に寄せる）
if SHOT.exists():
    shot = Image.open(SHOT).convert("RGB")
    tw = 700
    th = int(shot.height * tw / shot.width)
    shot = shot.resize((tw, th), Image.LANCZOS)
    box_y = 378
    shot = shot.crop((0, 0, tw, min(th, H - box_y - 20)))
    img.paste(shot, (W - tw - 40, box_y))
    dr.rectangle([(W - tw - 41, box_y - 1), (W - 39, box_y + shot.height)], outline="#cde5e2")

dr.text((56, 690), "DB不要 / 外部API不要 / FTPで置くだけ / MIT License",
        font=ImageFont.truetype(FONT_R, 17), fill=MUTED)

img.save(OUT, quality=92)
print("できました:", OUT)
