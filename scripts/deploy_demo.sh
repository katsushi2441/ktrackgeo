#!/usr/bin/env bash
# デモの公開。https://proto.exbridge.jp/ktrackgeo/
#
# デモは鍵なしで開く（見られて困る内容が無いため）。設定は demo/ のものを使い、
# 配布物の ktrackgeo_config.php.example は触らない。
set -euo pipefail
cd "$(dirname "$0")/.."
set -a; . /home/kojima/work/aixec/.env; set +a
remote="/web/proto_exbridge_jp/ktrackgeo"
upload() {
  curl --fail --silent --show-error --ftp-create-dirs -T "$1" \
    "ftp://${FTP_USER}:${FTP_PASS}@${FTP_HOST}${remote}/${2}"
  echo "deployed: ${2}"
}
for f in ktrackgeo.php ktrackgeo_dashboard.php ktrackgeo_geo.php; do upload "public/$f" "$f"; done
upload demo/ktrackgeo_config.php ktrackgeo_config.php
upload demo/index.php            index.php
upload demo/.htaccess            .htaccess
upload public/ktg_data/.htaccess ktg_data/.htaccess
echo
echo "published: https://proto.exbridge.jp/ktrackgeo/"
# デモを検索に載せる（製品が出す noindex を、デモ用の head に置き換える）。配置し直すたびに要る
/usr/bin/python3 /home/kojima/work/proto_exbridge_jp/scripts/demo_index_head.py ktrackgeo
