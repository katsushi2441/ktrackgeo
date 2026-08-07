<?php
// Kurage Track & GEO の動作確認。ネットワークを使う項目は分けてある。
//
// 重点は3つ。
//   ・計測でボットを捨てていないこと（捨てるとAIが来たかが永久に分からない）
//   ・人とボットを取り違えないこと
//   ・GEO診断が決定的であること（同じ入力なら同じ点。ぶれると信用されない）
//
// 実行: php scripts/check_ktrackgeo.php

$tmp = sys_get_temp_dir() . '/ktrackgeo-' . getmypid();
@mkdir($tmp, 0700, true);
define('KTG_LOG_DIR', $tmp);
define('KTG_PASSWORD_HASH', '');
define('KTG_OWN_HOSTS', 'example.co.jp');
define('KTG_TITLE', 'テスト');
define('KTG_CACHE_SECONDS', 0);   // 集計の検証中に古い結果を掴まないよう無効化

require_once __DIR__ . '/../public/ktrackgeo.php';
require_once __DIR__ . '/../public/ktrackgeo_geo.php';

$failures = 0;
function check($label, $actual, $expected) {
    global $failures;
    $ok = $actual === $expected;
    if (!$ok) { $failures++; }
    printf("%s %s (期待 %s / 実際 %s)\n", $ok ? 'ok  ' : 'NG  ', $label,
        var_export($expected, true), var_export($actual, true));
}

/* ============================================================
 * 1. 相手の判別
 *
 * ここを間違えると、AIの訪問を人のPVに混ぜたり、逆に人をボットとして
 * 捨てたりする。どちらも数字が意味を失う。
 * ========================================================== */
$cases = array(
    array('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) AppleWebKit/605.1.15 Safari', 'human', 'スマートフォン'),
    array('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0', 'human', 'パソコン'),
    array('Mozilla/5.0 (iPad; CPU OS 17_0) AppleWebKit/605.1.15', 'human', 'タブレット'),
    array('Mozilla/5.0 AppleWebKit/537.36 (compatible; GPTBot/1.2; +https://openai.com/gptbot)', 'ai', 'GPTBot (OpenAI)'),
    array('Mozilla/5.0 (compatible; ClaudeBot/1.0; +claudebot@anthropic.com)', 'ai', 'ClaudeBot (Anthropic)'),
    array('Mozilla/5.0 (compatible; PerplexityBot/1.0)', 'ai', 'PerplexityBot'),
    array('Mozilla/5.0 (compatible; OAI-SearchBot/1.0)', 'ai', 'OAI-SearchBot (ChatGPT検索)'),
    array('CCBot/2.0 (https://commoncrawl.org/faq/)', 'ai', 'CCBot (Common Crawl)'),
    array('Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', 'search', 'Googlebot'),
    array('Mozilla/5.0 (compatible; bingbot/2.0)', 'search', 'Bingbot'),
    array('curl/8.0.1', 'bot', 'curl/8.0.1'),
    array('', 'bot', '(UAなし)'),
);
foreach ($cases as $c) {
    list($ua, $kind, $label) = $c;
    list($k, $l) = ktg_classify_ua($ua);
    check('判別: ' . mb_strimwidth($ua, 0, 34, '…', 'UTF-8'), $k, $kind);
    check('  表示名', $l, $label);
}

/* ============================================================
 * 2. ログの読み書き
 * ========================================================== */
$log = KTG_LOG_DIR . '/access-' . date('Y-m') . '.log';
$rows = array(
    array('人',   'https://example.co.jp/a', 'https://t.co/x',            'Mozilla/5.0 (iPhone) Safari'),
    array('人',   'https://example.co.jp/b', 'https://example.co.jp/a',   'Mozilla/5.0 (iPhone) Safari'),
    array('人2',  'https://example.co.jp/a', '',                          'Mozilla/5.0 (Windows NT 10.0) Chrome/120'),
    array('AI',   'https://example.co.jp/a', '',                          'GPTBot/1.2'),
    array('検索', 'https://example.co.jp/a', '',                          'Googlebot/2.1'),
);
$lines = '';
foreach ($rows as $i => $r) {
    $lines .= date('Y-m-d H:i:s', time() - (count($rows) - $i) * 60)
            . ' | ' . $r[0] . ' | ' . $r[1] . ' | ' . $r[2] . ' | ' . $r[3] . " | \n";
}
file_put_contents($log, $lines);

$a = ktg_aggregate(null);
check('人のPVだけ数える',        array_sum($a['per_day']), 3);
check('AIの訪問を数える',        array_sum($a['ai']), 1);
check('検索エンジンを数える',    array_sum($a['search']), 1);
check('ボットを人に混ぜない',    $a['kinds']['human'], 3);
check('訪問者を重複させない',    count($a['visitors']), 2);

// 参照元は訪問の入口だけ。サイト内の移動を混ぜると外部流入が埋もれる
check('外部からの流入は1件',     array_sum($a['refs']), 1);
check('流入元の表示',            array_keys($a['refs']), array('X (Twitter)'));
check('サイト内の移動は別勘定',  $a['internal'], 0);   // 同一訪問内なので入口にならない
check('参照元なしを数える',      $a['direct'] >= 1, true);

/* ============================================================
 * 3. GEO診断が決定的であること
 *
 * 生成AIを使っていないので、同じHTMLなら何度でも同じ点になる。
 * ここがぶれると「直したのに下がった」が起き、誰も信用しなくなる。
 * ========================================================== */
$good = '<!doctype html><html lang="ja"><head><meta charset="utf-8">'
      . '<title>サンプル株式会社 | 業務システムの内製化</title>'
      . '<meta name="description" content="業務システムの内製化を支援します。設計から実装まで。">'
      . '<link rel="canonical" href="https://example.co.jp/">'
      . '<meta property="og:title" content="サンプル株式会社"><meta property="og:description" content="内製化支援">'
      . '<meta property="og:image" content="https://example.co.jp/ogp.png">'
      . '<script type="application/ld+json">{"@type":"Organization","name":"サンプル株式会社",'
      . '"address":"愛知県","sameAs":["https://x.com/sample"]}</script>'
      . '<script type="application/ld+json">{"@type":"WebSite","dateModified":"2026-08-07"}</script>'
      . '<script type="application/ld+json">{"@type":"FAQPage"}</script>'
      . '</head><body><h1>業務システムの内製化</h1><h2>進め方</h2><h3>費用</h3>'
      . '<ul><li>設計 100万円</li><li>実装 200万円</li></ul>'
      . '<p>' . str_repeat('当社は業務システムの内製化を支援しています。', 40) . '</p>'
      . '<a href="/contact">お問い合わせ</a><a href="/about">会社概要</a></body></html>';

$m1 = ktg_geo_check_meta($good, 'https://example.co.jp/');
$m2 = ktg_geo_check_meta($good, 'https://example.co.jp/');
check('メタ判定は決定的',     $m1, $m2);
check('タイトルを拾う',       $m1['has_title'], true);
check('説明文を拾う',         $m1['has_description'], true);
check('canonicalを拾う',      $m1['has_canonical'], true);
check('OGPを拾う',            $m1['has_og_image'], true);
check('noindexは無い',        $m1['noindex'], false);

$sc = ktg_geo_check_schema($good);
check('Organizationを拾う',   $sc['has_organization'], true);
check('WebSiteを拾う',        $sc['has_website'], true);
check('FAQPageを拾う',        $sc['has_faq'], true);
check('sameAsを拾う',         $sc['has_sameas'], true);

$co = ktg_geo_check_content($good);
check('H1を拾う',             $co['has_h1'], true);
check('見出しの階層を見る',   $co['has_heading_hierarchy'], true);
check('箇条書きを見る',       $co['has_lists_or_tables'], true);
check('語数が300以上',        $co['word_count'] >= 300, true);

$si = ktg_geo_check_signals($good);
check('lang属性を拾う',       $si['lang_value'], 'ja');
check('更新日を拾う',         $si['freshness_date'], '2026-08-07');

// noindex のページは meta を0点にする（検索避けは意図的なので減点しても意味がない）
$noidx = str_replace('<link rel="canonical"',
    '<meta name="robots" content="noindex"><link rel="canonical"', $good);
$mn = ktg_geo_check_meta($noidx, 'https://example.co.jp/');
check('noindexを検出',        $mn['noindex'], true);

// 何も無いページ
$bare = '<html><body>test</body></html>';
$mb = ktg_geo_check_meta($bare, 'https://example.co.jp/');
check('空でも落ちない',       $mb['has_title'], false);
check('空でも語数は0以上',    ktg_geo_check_content($bare)['word_count'] >= 0, true);

/* 採点が同じ入力で同じになること */
$mk = function ($html) {
    return array(
        'robots' => array('found' => true, 'citation_bots_ok' => true, 'bots_blocked' => array(),
                          'bots_allowed' => array(), 'bots_missing' => array()),
        'llms' => array('found' => true, 'has_title' => true, 'has_summary' => true, 'has_links' => true),
        'schema' => ktg_geo_check_schema($html),
        'meta' => ktg_geo_check_meta($html, 'https://example.co.jp/'),
        'content' => ktg_geo_check_content($html),
        'signals' => ktg_geo_check_signals($html),
        'ai_discovery' => array('endpoints_found' => 3, 'has_well_known_ai' => false),
        'brand_entity' => array('brand_name_consistent' => true, 'has_contact_info' => true,
                                'has_about_link' => true, 'has_sameas' => true),
    );
};
$s1 = ktg_geo_score($mk($good));
$s2 = ktg_geo_score($mk($good));
check('採点は決定的',         $s1, $s2);
check('整ったページは高得点',  $s1['score'] >= 80, true);
check('判定は good',          $s1['band'], 'good');

// AIクローラーを拒否していたら、他が満点でも robots は0点
$blocked = $mk($good);
$blocked['robots'] = array('found' => true, 'citation_bots_ok' => false,
                           'bots_blocked' => array('GPTBot'), 'bots_allowed' => array(), 'bots_missing' => array());
check('拒否していたらrobotsは0', ktg_geo_score($blocked)['categories']['robots'], 0);
check('拒否は総合点にも効く',    ktg_geo_score($blocked)['score'] < $s1['score'], true);

$rec = ktg_geo_recommendations($blocked);
check('拒否を最初に指摘する',   strpos($rec[0], 'robots.txt') !== false, true);

/* 後片付け */
foreach (glob($tmp . '/*') as $f) { @unlink($f); }
@rmdir($tmp);

echo $failures === 0 ? "\nすべて期待どおり\n" : "\n{$failures} 件が期待と違う\n";
exit($failures === 0 ? 0 : 1);
