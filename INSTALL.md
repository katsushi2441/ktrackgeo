# 設置手順

**AIエージェント（Claude Code / Codex など）に、このファイルと `skills/` を渡してください。**
手順を読んで設置まで進めます。ご自身で進める場合は以下のとおりです。

## 1. ファイルを上げる

サイトと同じサーバーに、FTPで次を置きます。トップと同じ階層が最も簡単です。

```
ktrackgeo.php
ktrackgeo_dashboard.php
ktrackgeo_geo.php
ktg_data/.htaccess      ← 忘れるとログが外から読めます
```

## 2. 設定ファイルを作る

`ktrackgeo_config.php.example` を `ktrackgeo_config.php` にコピーして編集します。

**`KTG_OWN_HOSTS` は必ず設定してください。**入れないとサイト内の移動が
「外部からの流入」に混ざり、どこから来たのかが分からなくなります。

管理画面にパスワードを掛けるなら:

```
php scripts/make_password_hash.php 'パスワード'
```

出た文字列を `KTG_PASSWORD_HASH` に貼ります。空のままなら鍵なしで開きます。

## 3. 計測タグを入れる（人のアクセス）

各ページの `</head>` の直前。`example.co.jp` は自分のサイトに置き換えます。

```html
<script>(function(){var s=document.createElement('script');
s.src='https://example.co.jp/ktrackgeo.php?url='+encodeURIComponent(location.href)
+'&ref='+encodeURIComponent(document.referrer)+'&t='+encodeURIComponent(document.title);
document.head.appendChild(s)})();</script>
```

## 4. AIクローラーの計測を入れる

**手順3だけでは GPTBot や ClaudeBot は測れません。**クローラーは JavaScript を
実行しないためです。PHPのページなら、ファイルの**一番上**に入れます。

```php
<?php require_once __DIR__ . '/ktrackgeo.php'; ?>
```

静的HTMLのみのサイトでは、AIクローラーは測れません。

## 5. 確認

1. `https://（サイト）/ktrackgeo.php?dashboard=1` が開く
2. 自分でサイトを開くと、画面のページビューが増える
3. `https://（サイト）/ktg_data/` が **403 か 404**（中身が見えたら手順1をやり直す）

## つまずいたとき

| 症状 | 対処 |
|---|---|
| 画面が真っ白 | PHPを7.4以上にする（レンタルサーバーの設定画面） |
| 文字が化ける | `.htaccess` に `AddDefaultCharset UTF-8` |
| 数字が増えない | タグのURLを確認。開発者ツールで404が出ていないか |
| AIが0件のまま | 手順4が入っていない／静的HTMLのみ |
| 外部流入が多すぎる | `KTG_OWN_HOSTS` が未設定 |
