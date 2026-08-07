# ktrackgeo — Kurage Track & GEO

**AIに読まれているかを、診断と実測の両方で確かめる。**

- **診断** — AIに読まれる状態になっているか（robots.txt・llms.txt・構造化データなど8観点）
- **実測** — 実際にAIが来たか（GPTBot・ClaudeBot・PerplexityBot などの訪問を記録）
- **解析** — 人のアクセス、流入元、よく見られたページ

デモ: <https://proto.exbridge.jp/ktrackgeo/>

## なぜ必要か

**Google Analytics はボットを除外します。**つまり、GPTBot や ClaudeBot が自社サイトを
どれだけ読んでいるかが、GA4 では**まったく見えません**。Search Console も検索の実績だけです。

AI検索経由の流入を気にしていても、測る道具がない。ここを埋めます。

あわせて「そもそも読める状態か」を診断するので、**直す → 測る → 効果を確かめる**が1つの画面で回ります。

## 特徴

- **データベース不要**（月ごとのテキストログに追記するだけ）
- **外部ライブラリ不要**（グラフは自前のSVG。CDNも読みません）
- **外部APIを呼びません**（自社サーバーで完結。データが外に出ません）
- **PHPが動く共有レンタルサーバーで動きます**（FTPで上げるだけ）
- **IPを保存しません**（訪問者の区別はソルト付きハッシュ）
- **MIT License** — 商用利用・改変・再配布・再販が自由です

## 計測の入り口は2つ

| | 拾えるもの | 置き方 |
|---|---|---|
| **JSタグ** | 人のアクセス | 静的HTMLでも使える |
| **PHP同梱** | 人＋**AIクローラー** | ページ先頭で `require_once` |

**AIクローラーを測るには PHP同梱が要ります。**クローラーは JavaScript を実行しないため、
タグ方式では原理的に拾えません。静的HTMLだけのサイトでは、AIの訪問は測れません。

## 構成

| ファイル | 役割 |
|---|---|
| `public/ktrackgeo.php` | 計測エンドポイント・PHP同梱・画面の入口 |
| `public/ktrackgeo_dashboard.php` | 画面 |
| `public/ktrackgeo_geo.php` | GEO診断（生成AIを使いません） |
| `public/ktrackgeo_config.php` | 設置する人が作る設定ファイル |

## 動作要件

- PHP 7.4 以上（8.x で確認済み。5.x でも動く構文で書いています）
- データベース不要 / Composer・npm 不要
- cron 不要

## 判定基準について

GEO診断の分類と重み付けは、[geo-optimizer-skill](https://github.com/Auriti-Labs/geo-optimizer-skill)（MIT）の
監査カテゴリと、Kurage GEO が採用している日本語向けの配点に合わせています。
