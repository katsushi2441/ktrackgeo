#!/usr/bin/env bash
# 配布用zipを作る。outputs/ktrackgeo-vwork-<日付>.zip
#
# GitHub には動くコードだけを置いている。このzipには、それに加えて
# 教材（vwork）と手順書を同梱する。
set -euo pipefail
cd "$(dirname "$0")/.."
NAME="ktrackgeo-vwork-$(date +%Y%m%d)"
OUT="outputs/$NAME"
rm -rf "$OUT" "outputs/${NAME}.zip"
mkdir -p "$OUT/public/ktg_data" "$OUT/scripts" "$OUT/skills"
for f in ktrackgeo.php ktrackgeo_dashboard.php ktrackgeo_geo.php ktrackgeo_bot_gate.php ktrackgeo_bot_prepend.php htaccess-bot-gate.example ktrackgeo_config.php.example; do
  cp "public/$f" "$OUT/public/$f"
done
cp public/ktg_data/.htaccess "$OUT/public/ktg_data/.htaccess"
cp scripts/make_password_hash.php scripts/check_ktrackgeo.php "$OUT/scripts/"
cp -r skills/* "$OUT/skills/"
cp -r docs "$OUT/docs"
[ -d vwork ] && cp -r vwork "$OUT/vwork"
cp AGENTS.md CLAUDE.md INSTALL.md SUPPORT.md README.md LICENSE "$OUT/"
( cd outputs && zip -qr "${NAME}.zip" "$NAME" )
echo "できました: outputs/${NAME}.zip"
unzip -l "outputs/${NAME}.zip" | tail -n +4 | head -30
